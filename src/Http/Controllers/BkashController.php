<?php

namespace Delwarhossaindev\Bkash\Http\Controllers;

use Delwarhossaindev\Bkash\Bkash;
use Delwarhossaindev\Bkash\Events\PaymentCancelled;
use Delwarhossaindev\Bkash\Events\PaymentCompleted;
use Delwarhossaindev\Bkash\Events\PaymentFailed;
use Delwarhossaindev\Bkash\Exceptions\BkashException;
use Delwarhossaindev\Bkash\Models\BkashPayment;
use Illuminate\Http\Request;
use Illuminate\Routing\Controller;

class BkashController extends Controller
{
    protected Bkash $bkash;

    public function __construct(Bkash $bkash)
    {
        $this->bkash = $bkash;
    }

    /**
     * bKash redirects here after user completes (or cancels) payment.
     * Query params: paymentID, status, apiVersion
     */
    public function callback(Request $request)
    {
        $paymentId = $request->query('paymentID');
        $status    = $request->query('status');

        if (!$paymentId) {
            return $this->redirectOrJson('failed', ['message' => 'Invalid callback: missing paymentID.']);
        }

        if ($status === 'cancel') {
            $this->savePaymentRecord($paymentId, 'Cancelled');
            PaymentCancelled::dispatch($paymentId);
            return $this->redirectOrJson('cancelled', ['paymentID' => $paymentId]);
        }

        if ($status === 'failure') {
            $this->savePaymentRecord($paymentId, 'Failed');
            PaymentFailed::dispatch($paymentId, 'Payment failed on bKash.');
            return $this->redirectOrJson('failed', ['paymentID' => $paymentId]);
        }

        if ($status === 'success') {
            return $this->handleSuccess($paymentId, $request);
        }

        return $this->redirectOrJson('failed', ['message' => 'Unknown status: ' . $status]);
    }

    protected function handleSuccess(string $paymentId, Request $request)
    {
        try {
            $response = $this->bkash->executePayment($paymentId);
        } catch (BkashException $e) {
            $this->savePaymentRecord($paymentId, 'Failed');
            PaymentFailed::dispatch($paymentId, $e->getMessage());
            return $this->redirectOrJson('failed', ['message' => $e->getMessage()]);
        }

        if (($response['transactionStatus'] ?? '') !== 'Completed') {
            $this->savePaymentRecord($paymentId, 'Failed');
            PaymentFailed::dispatch($paymentId, $response['statusMessage'] ?? 'Execute returned non-Completed status.');
            return $this->redirectOrJson('failed', $response);
        }

        $payment = $this->saveCompletedPayment($response);

        PaymentCompleted::dispatch($payment, $response);

        return $this->redirectOrJson('success', [
            'paymentID' => $paymentId,
            'trxID'     => $response['trxID'] ?? null,
            'amount'    => $response['amount'] ?? null,
        ]);
    }

    protected function saveCompletedPayment(array $response): BkashPayment
    {
        /** @var BkashPayment $payment */
        $payment = BkashPayment::firstOrNew([
            'payment_id' => $response['paymentID'],
        ]);

        $payment->trx_id           = $response['trxID'] ?? null;
        $payment->invoice_number   = $response['merchantInvoiceNumber'] ?? '';
        $payment->amount           = $response['amount'] ?? 0;
        $payment->currency         = $response['currency'] ?? 'BDT';
        $payment->intent           = $response['intent'] ?? 'sale';
        $payment->payer_reference  = $response['payerReference'] ?? null;
        $payment->status           = 'Completed';
        $payment->execute_response = $response;
        $payment->paid_at          = now();
        $payment->save();

        return $payment;
    }

    protected function savePaymentRecord(string $paymentId, string $status): void
    {
        if (!config('bkash.store_in_db', true)) {
            return;
        }

        try {
            $response = $this->bkash->queryPayment($paymentId);

            /** @var BkashPayment $payment */
            $payment = BkashPayment::firstOrNew(['payment_id' => $paymentId]);
            $payment->trx_id          = $response['trxID'] ?? $payment->trx_id;
            $payment->invoice_number  = $response['merchantInvoiceNumber'] ?? $payment->invoice_number ?? '';
            $payment->amount          = $response['amount'] ?? $payment->amount ?? 0;
            $payment->currency        = $response['currency'] ?? $payment->currency ?? 'BDT';
            $payment->intent          = $response['intent'] ?? $payment->intent ?? 'sale';
            $payment->payer_reference = $response['payerReference'] ?? $payment->payer_reference;
            $payment->status          = $status;
            $payment->save();
        } catch (BkashException $e) {
            BkashPayment::where('payment_id', $paymentId)->update(['status' => $status]);
        }
    }

    protected function redirectOrJson(string $result, array $data = [])
    {
        $redirectUrls = config('bkash.redirect');

        if (request()->expectsJson()) {
            $statusCode = $result === 'success' ? 200 : 422;
            return response()->json(array_merge(['result' => $result], $data), $statusCode);
        }

        $url = match ($result) {
            'success'   => $redirectUrls['success'],
            'cancelled' => $redirectUrls['cancelled'],
            default     => $redirectUrls['failed'],
        };

        return redirect($url)->with('bkash', array_merge(['result' => $result], $data));
    }
}
