<?php

declare(strict_types=1);

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use LogicException;

final class PosHospitalityCancellation extends Model
{
    protected $table = 'pos_hospitality_cancellations';

    public $timestamps = false;

    protected $guarded = ['id'];

    protected $casts = [
        'created_at' => 'datetime',
    ];

    protected static function booted(): void
    {
        static::updating(function (): void {
            throw new LogicException(
                'Hospitality cancellation records are immutable.'
            );
        });

        static::deleting(function (): void {
            throw new LogicException(
                'Hospitality cancellation records cannot be deleted.'
            );
        });
    }
}
