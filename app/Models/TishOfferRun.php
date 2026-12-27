<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

/** One sending of an offer, on one day. */
class TishOfferRun extends Model
{
    protected $fillable = ['campaign_id', 'location_id', 'run_date', 'due_at', 'status', 'reason', 'targeted', 'sent'];

    protected function casts(): array
    {
        return ['run_date' => 'immutable_date', 'due_at' => 'immutable_datetime'];
    }

    public function campaign(): BelongsTo
    {
        return $this->belongsTo(TishOfferCampaign::class, 'campaign_id');
    }

    public function deliveries(): HasMany
    {
        return $this->hasMany(TishOfferDelivery::class, 'run_id');
    }
}
