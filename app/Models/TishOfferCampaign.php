<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

/** An offer the restaurant sends to its customers' phones, once or every week. */
class TishOfferCampaign extends Model
{
    protected $fillable = [
        'location_id', 'created_by', 'product_id', 'title_ar', 'body_ar', 'title_en', 'body_en', 'image',
        'schedule', 'send_at', 'weekday', 'send_time', 'ends_on', 'status',
    ];

    protected function casts(): array
    {
        return ['send_at' => 'immutable_datetime', 'ends_on' => 'immutable_date', 'weekday' => 'integer'];
    }

    public function location(): BelongsTo
    {
        return $this->belongsTo(Location::class);
    }

    public function product(): BelongsTo
    {
        return $this->belongsTo(Product::class);
    }

    public function runs(): HasMany
    {
        return $this->hasMany(TishOfferRun::class, 'campaign_id');
    }
}
