<?php

namespace Delwarhossaindev\Bkash\Events;

use Delwarhossaindev\Bkash\Models\BkashPayment;
use Illuminate\Foundation\Events\Dispatchable;
use Illuminate\Queue\SerializesModels;

class PaymentCompleted
{
    use Dispatchable, SerializesModels;

    public BkashPayment $payment;
    public array        $response;

    public function __construct(BkashPayment $payment, array $response)
    {
        $this->payment  = $payment;
        $this->response = $response;
    }
}
