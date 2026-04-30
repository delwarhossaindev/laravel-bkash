<?php

namespace Delwarhossaindev\Bkash\Facades;

use Illuminate\Support\Facades\Facade;

/**
 * @method static array  createPayment(string $amount, string $invoiceNumber, string $payerReference = ' ')
 * @method static array  executePayment(string $paymentId)
 * @method static array  queryPayment(string $paymentId)
 * @method static array  refund(string $paymentId, string $trxId, string $amount, string $reason = 'Customer request')
 * @method static array  searchTransaction(string $trxId)
 * @method static string refreshToken()
 *
 * @see \Delwarhossaindev\Bkash\Bkash
 */
class Bkash extends Facade
{
    protected static function getFacadeAccessor(): string
    {
        return \Delwarhossaindev\Bkash\Bkash::class;
    }
}
