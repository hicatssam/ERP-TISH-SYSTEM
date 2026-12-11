<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class TishMealPushDelivery extends Model
{
    protected $fillable = [
        'subscription_id',
        'service_date',
        'meal_period',
        'event_type',
        'status',
        'http_status',
        'sent_at',
    ];

    protected function casts(): array
    {
        return [
            'service_date' => 'date',
            'sent_at' => 'datetime',
        ];
    }

    public function subscription()
    {
        return $this->belongsTo(
            TishMealPushSubscription::class,
            'subscription_id'
        );
    }
}
