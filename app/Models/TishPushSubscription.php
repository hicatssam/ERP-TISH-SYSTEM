<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class TishPushSubscription extends Model
{
    protected $fillable = [
        'order_id', 'endpoint', 'endpoint_hash', 'p256dh', 'auth_secret', 'last_state', 'feedback_asked_at',
    ];

    protected function casts(): array
    {
        return [
            'endpoint' => 'encrypted',
            'p256dh' => 'encrypted',
            'auth_secret' => 'encrypted',
            'feedback_asked_at' => 'datetime',
        ];
    }

    public function order(): \Illuminate\Database\Eloquent\Relations\BelongsTo
    {
        return $this->belongsTo(Order::class);
    }
}
