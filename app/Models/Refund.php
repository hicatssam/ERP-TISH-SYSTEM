<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class Refund extends Model
{
    /** Starts the reason of a reversal that only moved a payment to its right method: nothing went back to the customer. */
    public const METHOD_CORRECTION = 'تصحيح طريقة الدفع:';

    protected $fillable = [
        'payment_id', 'order_type', 'order_id',
        'payment_method_id', 'source_payment_account_id', 'request_token', 'amount', 'reason',
        'processed_by', 'processed_at',
    ];

    protected function casts(): array
    {
        return [
            'amount'       => 'decimal:2',
            'processed_at' => 'datetime',
        ];
    }

    public function scopeReturnedToCustomer(\Illuminate\Database\Eloquent\Builder $query): void
    {
        $query->where('reason', 'not like', self::METHOD_CORRECTION.'%');
    }

    public function movedMethod(): bool
    {
        return str_starts_with((string) $this->reason, self::METHOD_CORRECTION);
    }

    public function payment(): \Illuminate\Database\Eloquent\Relations\BelongsTo
    {
        return $this->belongsTo(Payment::class);
    }

    public function paymentMethod(): \Illuminate\Database\Eloquent\Relations\BelongsTo
    {
        return $this->belongsTo(PaymentMethod::class);
    }

    public function sourcePaymentAccount(): \Illuminate\Database\Eloquent\Relations\BelongsTo
    {
        return $this->belongsTo(LocationPaymentAccount::class, 'source_payment_account_id');
    }

    public function processedBy(): \Illuminate\Database\Eloquent\Relations\BelongsTo
    {
        return $this->belongsTo(User::class, 'processed_by');
    }
}
