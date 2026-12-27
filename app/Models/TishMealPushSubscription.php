<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class TishMealPushSubscription extends Model
{
    protected $fillable = [
        'location_id',
        'endpoint_hash',
        'endpoint',
        'p256dh',
        'auth_secret',
        'language',
        'is_active',
        'consented_at',
        'offers_consented_at',
        'unsubscribed_at',
    ];

    protected $hidden = [
        'endpoint',
        'endpoint_hash',
        'p256dh',
        'auth_secret',
    ];

    protected function casts(): array
    {
        return [
            'endpoint' => 'encrypted',
            'p256dh' => 'encrypted',
            'auth_secret' => 'encrypted',
            'is_active' => 'boolean',
            'consented_at' => 'datetime',
            'offers_consented_at' => 'datetime',
            'unsubscribed_at' => 'datetime',
        ];
    }

    public function location()
    {
        return $this->belongsTo(Location::class);
    }

    public function deliveries()
    {
        return $this->hasMany(
            TishMealPushDelivery::class,
            'subscription_id'
        );
    }
}
