<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

/** One offer on one phone. */
class TishOfferDelivery extends Model
{
    protected $fillable = ['run_id', 'subscription_id', 'open_token', 'status', 'http_status', 'opened_at'];

    protected $hidden = ['open_token'];

    protected function casts(): array
    {
        return ['opened_at' => 'datetime'];
    }

    public function run(): BelongsTo
    {
        return $this->belongsTo(TishOfferRun::class, 'run_id');
    }
}
