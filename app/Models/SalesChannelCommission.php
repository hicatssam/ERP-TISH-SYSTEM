<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

/** One movement on a channel's account: above zero the restaurant owes it more, below zero less. */
class SalesChannelCommission extends Model
{
    public const COMMISSION = 'commission';
    public const COLLECTION = 'collection';
    public const ADJUSTMENT = 'adjustment';

    protected $fillable = ['sales_channel_id', 'location_id', 'order_id', 'amount', 'entry_date', 'created_by',
        'kind', 'note', 'request_key', 'sales_ledger_entry_id'];

    protected $attributes = ['kind' => self::COMMISSION];

    protected function casts(): array
    {
        return ['amount' => 'decimal:2', 'entry_date' => 'date'];
    }

    public function order(): BelongsTo { return $this->belongsTo(Order::class)->withTrashed(); }
    public function location(): BelongsTo { return $this->belongsTo(Location::class); }
}
