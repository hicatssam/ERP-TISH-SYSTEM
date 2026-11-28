<?php

namespace App\Support;

use App\Models\SystemSetting;
use Carbon\CarbonInterface;
use Carbon\CarbonImmutable;
use DateTimeInterface;

class ArabicDate
{
    private const DAYS = [
        0 => 'الأحد',
        1 => 'الاثنين',
        2 => 'الثلاثاء',
        3 => 'الأربعاء',
        4 => 'الخميس',
        5 => 'الجمعة',
        6 => 'السبت',
    ];

    private const MONTHS = [
        1 => 'يناير',
        2 => 'فبراير',
        3 => 'مارس',
        4 => 'أبريل',
        5 => 'مايو',
        6 => 'يونيو',
        7 => 'يوليو',
        8 => 'أغسطس',
        9 => 'سبتمبر',
        10 => 'أكتوبر',
        11 => 'نوفمبر',
        12 => 'ديسمبر',
    ];

    public static function date(
        mixed $value,
        bool $relativeDay = true
    ): string {
        $date = self::parse($value);

        if (! $date) {
            return self::fallback($value);
        }

        return self::formatDate(
            $date,
            $relativeDay
        );
    }

    public static function time(
        mixed $value
    ): string {
        $date = self::parse($value);

        if (! $date) {
            return self::fallback($value);
        }

        $hour = $date->hour;
        $hour12 = $hour % 12;

        if ($hour12 === 0) {
            $hour12 = 12;
        }

        return sprintf(
            '%d:%02d %s',
            $hour12,
            $date->minute,
            $hour < 12 ? 'صباحًا' : 'مساءً'
        );
    }

    public static function dateTime(
        mixed $value,
        bool $relativeDay = true,
        bool $includeYear = true
    ): string {
        $date = self::parse($value);

        if (! $date) {
            return self::fallback($value);
        }

        $dayLabel = self::dayLabel(
            $date,
            $relativeDay
        );

        $datePart = $includeYear
            ? sprintf(
                '%d %s %d',
                $date->day,
                self::MONTHS[$date->month],
                $date->year
            )
            : sprintf(
                '%d %s',
                $date->day,
                self::MONTHS[$date->month]
            );

        return sprintf(
            '%s، %s · %s',
            $dayLabel,
            $datePart,
            self::time($date)
        );
    }

    /**
     * Format a date field together with an optional separate time field.
     *
     * Useful for operational records that store delivery date and delivery
     * time in two columns. Date-only records remain date-only.
     */
    public static function dateWithOptionalTime(
        mixed $dateValue,
        mixed $timeValue = null,
        bool $relativeDay = true
    ): string {
        $date = self::parse($dateValue);

        if (! $date) {
            return self::fallback($dateValue);
        }

        $time = trim((string) ($timeValue ?? ''));

        if ($time === '') {
            /*
             * Date-only fields must follow exactly the same presentation
             * policy as ArabicDate::date(). Keeping one path prevents a
             * delivery date from losing اليوم / غدًا / أمس labels merely
             * because it came from a date+optional-time pair.
             */
            return self::formatDate(
                $date,
                $relativeDay
            );
        }

        if (
            ! preg_match(
                '/^(\d{1,2}):(\d{2})(?::\d{2})?$/',
                $time,
                $matches
            )
        ) {
            return self::formatDate(
                $date,
                $relativeDay
            );
        }

        $hour = (int) $matches[1];
        $minute = (int) $matches[2];

        if (
            $hour < 0
            || $hour > 23
            || $minute < 0
            || $minute > 59
        ) {
            return self::formatDate(
                $date,
                $relativeDay
            );
        }

        $date = $date->setTime(
            $hour,
            $minute
        );

        return $relativeDay
            ? self::compactDateTime($date)
            : self::dateTime(
                $date,
                false
            );
    }

    public static function compactDateTime(
        mixed $value
    ): string {
        $date = self::parse($value);

        if (! $date) {
            return self::fallback($value);
        }

        $today = self::now()
            ->startOfDay();

        $target = $date->startOfDay();

        $dayDiff = (int) round(
            $today->diffInDays(
                $target,
                false
            )
        );

        if ($dayDiff === 0) {
            return sprintf(
                'اليوم، %s · %s',
                self::DAYS[$date->dayOfWeek],
                self::time($date)
            );
        }

        if ($dayDiff === 1) {
            return sprintf(
                'غدًا، %s · %s',
                self::DAYS[$date->dayOfWeek],
                self::time($date)
            );
        }

        if ($dayDiff === -1) {
            return sprintf(
                'أمس، %s · %s',
                self::DAYS[$date->dayOfWeek],
                self::time($date)
            );
        }

        return sprintf(
            '%s، %d %s %d · %s',
            self::DAYS[$date->dayOfWeek],
            $date->day,
            self::MONTHS[$date->month],
            $date->year,
            self::time($date)
        );
    }

    public static function timezone(): string
    {
        try {
            $timezone = (string) SystemSetting::get(
                'timezone',
                config(
                    'app.timezone',
                    'Asia/Jerusalem'
                )
            );

            if (
                $timezone !== ''
                && in_array(
                    $timezone,
                    timezone_identifiers_list(),
                    true
                )
            ) {
                return $timezone;
            }
        } catch (\Throwable) {
            // The settings table may not exist during early migrations/tests.
        }

        $fallback = (string) config(
            'app.timezone',
            'Asia/Jerusalem'
        );

        return in_array(
            $fallback,
            timezone_identifiers_list(),
            true
        )
            ? $fallback
            : 'Asia/Jerusalem';
    }

    /** Presentation timezone is independent of the database/application clock. */
    public static function displayTimezone(): string
    {
        try {
            $zone = (string) SystemSetting::get('display_timezone', self::timezone());
            if (in_array($zone, timezone_identifiers_list(), true)) return $zone;
        } catch (\Throwable) {
            // Early migration/bootstrap.
        }
        return self::timezone();
    }

    private static function parse(
        mixed $value
    ): ?CarbonImmutable {
        if ($value === null || $value === '') {
            return null;
        }

        try {
            if ($value instanceof CarbonInterface) {
                return CarbonImmutable::instance(
                    $value
                )->setTimezone(
                    self::displayTimezone()
                );
            }

            if ($value instanceof DateTimeInterface) {
                return CarbonImmutable::instance(
                    $value
                )->setTimezone(
                    self::displayTimezone()
                );
            }

            $text = (string) $value;
            // Date-only and time-only inputs describe a calendar value, not an instant.
            $sourceZone = preg_match('/^\d{4}-\d{2}-\d{2}[ T]\d{1,2}:\d{2}/', $text)
                ? self::timezone() : self::displayTimezone();
            return CarbonImmutable::parse(
                $text,
                $sourceZone
            )->setTimezone(
                self::displayTimezone()
            );
        } catch (\Throwable) {
            return null;
        }
    }

    private static function now(): CarbonImmutable
    {
        return CarbonImmutable::now(
            self::displayTimezone()
        );
    }

    private static function dayLabel(
        CarbonImmutable $date,
        bool $relativeDay
    ): string {
        if ($relativeDay) {
            $today = self::now()
                ->startOfDay();

            $target = $date->startOfDay();

            $dayDiff = (int) round(
                $today->diffInDays(
                    $target,
                    false
                )
            );

            if ($dayDiff === 0) {
                return 'اليوم، '
                    . self::DAYS[
                        $date->dayOfWeek
                    ];
            }

            if ($dayDiff === 1) {
                return 'غدًا، '
                    . self::DAYS[
                        $date->dayOfWeek
                    ];
            }

            if ($dayDiff === -1) {
                return 'أمس، '
                    . self::DAYS[
                        $date->dayOfWeek
                    ];
            }
        }

        return self::DAYS[
            $date->dayOfWeek
        ];
    }

    private static function formatDate(
        CarbonImmutable $date,
        bool $relativeDay
    ): string {
        $dayLabel = self::dayLabel(
            $date,
            $relativeDay
        );

        return sprintf(
            '%s، %d %s %d',
            $dayLabel,
            $date->day,
            self::MONTHS[$date->month],
            $date->year
        );
    }

    private static function fallback(
        mixed $value
    ): string {
        if ($value === null || $value === '') {
            return '—';
        }

        if (is_scalar($value)) {
            return (string) $value;
        }

        return '—';
    }
}
