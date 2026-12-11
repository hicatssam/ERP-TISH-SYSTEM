<?php

namespace App\Support;

use Carbon\CarbonImmutable;
use DateTimeInterface;

final class TishDisplayTime
{
    // TISH-GLOBAL-TIME-V38.1.1

    public static function format(
        ?DateTimeInterface $value,
        string $format = 'd/m/Y H:i'
    ): ?string {

        if ($value === null) {
            return null;
        }

        $date = CarbonImmutable::instance($value)
            ->setTimezone('Asia/Gaza');

        $period = $date->format('A') === 'AM'
            ? 'صباحًا'
            : 'مساءً';

        $format = str_replace(
            ['Y-m-d','Y/m/d','d-m-Y'],
            ['d/m/Y','d/m/Y','d/m/Y'],
            $format
        );

        $format = str_replace('H','g',$format);

        return $date->format($format).' '.$period;
    }
}
