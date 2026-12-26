<?php

namespace App\Support;

use Carbon\CarbonImmutable;
use DateTimeInterface;
use DateTimeZone;
use Illuminate\Contracts\Database\Query\Expression;
use Illuminate\Database\Eloquent\Builder as EloquentBuilder;
use Illuminate\Database\Eloquent\Relations\Relation;
use Illuminate\Database\Query\Builder;
use Illuminate\Support\Facades\DB;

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

    /** Keeps what happened on the restaurant's days from one date to another; either may be left out. */
    public static function betweenDays(Builder|EloquentBuilder|Relation $query, string|Expression $column, ?string $from, ?string $to): void
    {
        if (filled($from)) {
            $query->where($column, '>=', self::dayBounds($from)[0]);
        }
        if (filled($to)) {
            $query->where($column, '<', self::dayBounds($to)[1]);
        }
    }

    /**
     * The restaurant's day, month or year of a stored moment, for grouping in the database.
     * The two dates bound the clock changes that can fall inside the data.
     */
    public static function localSql(string $column, DateTimeInterface $from, DateTimeInterface $to, string $period = 'day'): string
    {
        $zone = new DateTimeZone(self::timezone());
        $seconds = (string) $zone->getOffset($from);
        $cases = '';
        foreach (array_reverse(array_slice($zone->getTransitions($from->getTimestamp(), $to->getTimestamp()) ?: [], 1)) as $change) {
            $cases .= " WHEN {$column} >= '".gmdate('Y-m-d H:i:s', $change['ts'])."' THEN {$change['offset']}";
        }
        $seconds = $cases === '' ? $seconds : "(CASE{$cases} ELSE {$seconds} END)";
        $format = ['day' => '%Y-%m-%d', 'month' => '%Y-%m', 'year' => '%Y'][$period];

        return DB::connection()->getDriverName() === 'sqlite'
            ? "strftime('{$format}', datetime({$column}, printf('%+d seconds', {$seconds})))"
            : "DATE_FORMAT(TIMESTAMPADD(SECOND, {$seconds}, {$column}), '{$format}')";
    }

    /** When the restaurant's month began. */
    public static function monthStart(): CarbonImmutable
    {
        return self::now()->startOfMonth()->utc();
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
