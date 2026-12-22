<?php

declare(strict_types=1);

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use LogicException;

final class PosHospitalityEvent extends Model
{
    protected $table = 'pos_hospitality_events';

    public $timestamps = false;

    protected $guarded = ['id'];

    protected $casts = [
        'metadata' => 'array',
        'created_at' => 'datetime',
        'gross_before_cents' => 'integer',
        'gross_after_cents' => 'integer',
        'hospitality_before_cents' => 'integer',
        'hospitality_after_cents' => 'integer',
        'net_before_cents' => 'integer',
        'net_after_cents' => 'integer',
    ];

    protected static function booted(): void
    {
        static::updating(function (): void {
            throw new LogicException(
                'Hospitality audit events cannot be updated.'
            );
        });

        static::deleting(function (): void {
            throw new LogicException(
                'Hospitality audit events cannot be deleted.'
            );
        });
    }

    public function order(): BelongsTo
    {
        return $this->belongsTo(Order::class);
    }

    public function invoice(): BelongsTo
    {
        return $this->belongsTo(Invoice::class);
    }

    public function orderItem(): BelongsTo
    {
        return $this->belongsTo(OrderItem::class);
    }

    public function actor(): BelongsTo
    {
        return $this->belongsTo(
            User::class, 'actor_id'
        );
    }
}
