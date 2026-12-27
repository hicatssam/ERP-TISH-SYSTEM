<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

/** What a customer thought of one order from the menu. */
class TishOrderFeedback extends Model
{
    protected $table = 'tish_order_feedback';

    protected $fillable = ['order_id', 'location_id', 'rating', 'reasons', 'note'];

    protected function casts(): array
    {
        return ['rating' => 'integer', 'reasons' => 'array'];
    }

    public function order(): BelongsTo
    {
        return $this->belongsTo(Order::class);
    }
}
