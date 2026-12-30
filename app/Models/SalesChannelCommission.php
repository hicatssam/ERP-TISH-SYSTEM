<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class SalesChannelCommission extends Model
{
    protected $fillable = ['sales_channel_id', 'location_id', 'order_id', 'amount', 'entry_date', 'created_by'];

    protected function casts(): array
    {
        return ['amount' => 'decimal:2', 'entry_date' => 'date'];
    }

    public function order(): BelongsTo { return $this->belongsTo(Order::class)->withTrashed(); }
    public function location(): BelongsTo { return $this->belongsTo(Location::class); }
}
