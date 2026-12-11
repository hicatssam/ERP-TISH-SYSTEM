<?php

namespace App\Support;

use Carbon\CarbonImmutable;
use DateTimeInterface;

final class BusinessTime
{
    public static function timezone(): string
    {
        return ArabicDate::timezone();
    }

    public static function now(): CarbonImmutable
    {
        return CarbonImmutable::now(self::timezone());
    }

    public static function today(): string
    {
        return self::now()->toDateString();
    }

    public static function dayBounds(string $date): array
    {
        $local = CarbonImmutable::parse(
            $date,
            self::timezone()
        )->startOfDay();

        return [
            $local->utc(),
            $local->addDay()->utc(),
        ];
    }

    public static function nextDate(string $date): string
    {
        return CarbonImmutable::parse(
            $date,
            self::timezone()
        )->addDay()->toDateString();
    }

    public static function fromLocal(
        string $value
    ): CarbonImmutable {
        return CarbonImmutable::parse(
            $value,
            self::timezone()
        )->utc();
    }

    public static function localDate(
        DateTimeInterface $value
    ): string {
        return CarbonImmutable::instance($value)
            ->setTimezone(self::timezone())
            ->toDateString();
    }

    public static function local(
        DateTimeInterface $value
    ): CarbonImmutable {
        return CarbonImmutable::instance($value)
            ->setTimezone(self::timezone());
    }
}
