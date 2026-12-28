<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

/** One try of a customer to pay an order from a wallet. Holds no code and no full phone number. */
class WalletPayment extends Model
{
    public const STARTING = 'starting';
    public const CODE_SENT = 'code_sent';
    /** The charge was asked for and its answer is not known yet: nothing else may be charged meanwhile. */
    public const CHECKING = 'checking';
    public const PAID = 'paid';
    public const FAILED = 'failed';

    protected $fillable = ['uuid', 'order_id', 'location_id', 'payment_method_id', 'amount', 'phone_hint', 'status', 'provider_reference',
        'wrong_codes', 'reason', 'code_sent_at', 'charged_at', 'paid_at', 'payment_id'];

    protected function casts(): array
    {
        return ['amount' => 'decimal:2', 'wrong_codes' => 'integer', 'code_sent_at' => 'datetime', 'charged_at' => 'datetime', 'paid_at' => 'datetime'];
    }

    public function order(): BelongsTo
    {
        return $this->belongsTo(Order::class);
    }

    public function payment(): BelongsTo
    {
        return $this->belongsTo(Payment::class);
    }
}
