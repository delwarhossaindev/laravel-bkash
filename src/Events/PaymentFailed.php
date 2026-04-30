<?php

namespace Delwarhossaindev\Bkash\Events;

use Illuminate\Foundation\Events\Dispatchable;
use Illuminate\Queue\SerializesModels;

class PaymentFailed
{
    use Dispatchable, SerializesModels;

    public string $paymentId;
    public string $reason;

    public function __construct(string $paymentId, string $reason = 'Payment failed')
    {
        $this->paymentId = $paymentId;
        $this->reason    = $reason;
    }
}
