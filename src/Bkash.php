<?php

namespace Delwarhossaindev\Bkash;

use Delwarhossaindev\Bkash\Exceptions\BkashException;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\Http;

class Bkash
{
    protected string $baseUrl;
    protected string $tokenUrl;
    protected string $appKey;
    protected string $appSecret;
    protected string $username;
    protected string $password;

    public function __construct()
    {
        $sandbox = config('bkash.sandbox', true);

        $this->baseUrl  = $sandbox
            ? 'https://tokenized.sandbox.bka.sh/v1.2.0-beta/tokenized/checkout/'
            : 'https://tokenized.pay.bka.sh/v1.2.0-beta/tokenized/checkout/';

        $this->tokenUrl = $sandbox
            ? 'https://tokenized.sandbox.bka.sh/v1.2.0-beta/token/grant'
            : 'https://tokenized.pay.bka.sh/v1.2.0-beta/token/grant';

        $this->appKey    = config('bkash.app_key');
        $this->appSecret = config('bkash.app_secret');
        $this->username  = config('bkash.username');
        $this->password  = config('bkash.password');
    }

    // -------------------------------------------------------------------------
    // Token
    // -------------------------------------------------------------------------

    protected function getToken(): string
    {
        $cacheKey = config('bkash.token_cache_key', 'bkash_access_token');

        return Cache::remember($cacheKey, 3300, function () {
            $response = Http::withHeaders([
                'username'     => $this->username,
                'password'     => $this->password,
                'Content-Type' => 'application/json',
            ])->post($this->tokenUrl, [
                'app_key'    => $this->appKey,
                'app_secret' => $this->appSecret,
            ])->json();

            if (($response['statusCode'] ?? '') !== '0000') {
                throw new BkashException(
                    $response['statusMessage'] ?? 'bKash token grant failed.',
                    $response
                );
            }

            return $response['id_token'];
        });
    }

    public function refreshToken(): string
    {
        Cache::forget(config('bkash.token_cache_key', 'bkash_access_token'));
        return $this->getToken();
    }

    // -------------------------------------------------------------------------
    // Core HTTP
    // -------------------------------------------------------------------------

    protected function post(string $endpoint, array $data): array
    {
        $response = Http::withHeaders([
            'Authorization' => $this->getToken(),
            'X-APP-Key'     => $this->appKey,
            'Content-Type'  => 'application/json',
        ])->post($this->baseUrl . $endpoint, $data)->json();

        if (!is_array($response)) {
            throw new BkashException('Invalid response from bKash API.');
        }

        return $response;
    }

    // -------------------------------------------------------------------------
    // Payment APIs
    // -------------------------------------------------------------------------

    /**
     * Create a bKash payment and get the redirect URL.
     *
     * @param  string  $amount          Payment amount (e.g. "100.00")
     * @param  string  $invoiceNumber   Your unique order/invoice number
     * @param  string  $payerReference  Optional customer reference (phone etc)
     * @return array   Contains 'bkashURL' to redirect the user
     * @throws BkashException
     */
    public function createPayment(string $amount, string $invoiceNumber, string $payerReference = ' '): array
    {
        $response = $this->post('create', [
            'mode'                  => '0011',
            'payerReference'        => $payerReference,
            'callbackURL'           => url(config('bkash.callback_url')),
            'amount'                => $amount,
            'currency'              => config('bkash.currency', 'BDT'),
            'intent'                => config('bkash.intent', 'sale'),
            'merchantInvoiceNumber' => $invoiceNumber,
        ]);

        if (($response['statusCode'] ?? '') !== '0000') {
            throw new BkashException(
                $response['statusMessage'] ?? 'Payment creation failed.',
                $response
            );
        }

        return $response;
    }

    /**
     * Execute a payment after user completes payment on bKash.
     * Call this in your callback handler when status === 'success'.
     *
     * @throws BkashException
     */
    public function executePayment(string $paymentId): array
    {
        $response = $this->post('execute', [
            'paymentID' => $paymentId,
        ]);

        if (($response['statusCode'] ?? '') !== '0000') {
            throw new BkashException(
                $response['statusMessage'] ?? 'Payment execution failed.',
                $response
            );
        }

        return $response;
    }

    /**
     * Query the status of a payment.
     *
     * @throws BkashException
     */
    public function queryPayment(string $paymentId): array
    {
        $response = $this->post('query', [
            'paymentID' => $paymentId,
        ]);

        if (($response['statusCode'] ?? '') !== '0000') {
            throw new BkashException(
                $response['statusMessage'] ?? 'Payment query failed.',
                $response
            );
        }

        return $response;
    }

    /**
     * Refund a completed payment (full or partial).
     *
     * @param  string  $paymentId  bKash paymentID
     * @param  string  $trxId      bKash trxID
     * @param  string  $amount     Amount to refund
     * @param  string  $reason     Reason for refund
     * @throws BkashException
     */
    public function refund(string $paymentId, string $trxId, string $amount, string $reason = 'Customer request'): array
    {
        $response = $this->post('payment/refund', [
            'paymentID' => $paymentId,
            'trxID'     => $trxId,
            'amount'    => $amount,
            'reason'    => $reason,
            'sku'       => 'refund',
        ]);

        if (($response['statusCode'] ?? '') !== '0000') {
            throw new BkashException(
                $response['statusMessage'] ?? 'Refund failed.',
                $response
            );
        }

        return $response;
    }

    /**
     * Search for a transaction by bKash trxID.
     *
     * @throws BkashException
     */
    public function searchTransaction(string $trxId): array
    {
        $response = $this->post('search/transaction', [
            'trxID' => $trxId,
        ]);

        if (($response['statusCode'] ?? '') !== '0000') {
            throw new BkashException(
                $response['statusMessage'] ?? 'Transaction search failed.',
                $response
            );
        }

        return $response;
    }
}
