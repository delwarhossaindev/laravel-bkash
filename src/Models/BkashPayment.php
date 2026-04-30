<?php

namespace Delwarhossaindev\Bkash\Models;

use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\MorphTo;

class BkashPayment extends Model
{
    protected $guarded = [];

    protected $casts = [
        'create_response'  => 'array',
        'execute_response' => 'array',
        'refund_response'  => 'array',
        'paid_at'          => 'datetime',
    ];

    public function getTable(): string
    {
        return config('bkash.table_name', 'bkash_payments');
    }

    public function payable(): MorphTo
    {
        return $this->morphTo();
    }

    // ----- Helpers -----

    public function isCompleted(): bool
    {
        return $this->status === 'Completed';
    }

    public function isFailed(): bool
    {
        return $this->status === 'Failed';
    }

    public function isCancelled(): bool
    {
        return $this->status === 'Cancelled';
    }

    public function isRefunded(): bool
    {
        return $this->status === 'Refunded';
    }

    // ----- Scopes -----

    public function scopeCompleted(Builder $query): Builder
    {
        return $query->where('status', 'Completed');
    }

    public function scopeFailed(Builder $query): Builder
    {
        return $query->where('status', 'Failed');
    }

    public function scopeCancelled(Builder $query): Builder
    {
        return $query->where('status', 'Cancelled');
    }

    public function scopeForInvoice(Builder $query, string $invoiceNumber): Builder
    {
        return $query->where('invoice_number', $invoiceNumber);
    }
}
