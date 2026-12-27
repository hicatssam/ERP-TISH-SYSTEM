<?php

namespace App\Support;

use App\Models\SystemSetting;
use Carbon\CarbonImmutable;

/**
 * When the restaurant itself is open, told to the customer before they fill a
 * basket. It only informs: whether an order is accepted is decided elsewhere.
 * Until the manager switches it on, the menu shows nothing.
 */
final class MenuHours
{
    public const DAYS = [6 => 'السبت', 7 => 'الأحد', 1 => 'الاثنين', 2 => 'الثلاثاء', 3 => 'الأربعاء', 4 => 'الخميس', 5 => 'الجمعة'];

    private static function key(int $locationId): string
    {
        return 'tish_menu_hours_v1_'.$locationId;
    }

    /** @return array{on: bool, days: array<int, array{open: bool, start: string, end: string}>} */
    public static function settings(int $locationId): array
    {
        $saved = json_decode((string) SystemSetting::get(self::key($locationId), ''), true) ?: [];
        $days = [];
        foreach (array_keys(self::DAYS) as $day) {
            $days[$day] = ($saved['days'][$day] ?? []) + ['open' => true, 'start' => '09:00', 'end' => '23:00'];
        }

        return ['on' => (bool) ($saved['on'] ?? false), 'days' => $days];
    }

    public static function save(int $locationId, array $settings): void
    {
        SystemSetting::set(self::key($locationId), json_encode($settings, JSON_THROW_ON_ERROR));
    }

    /**
     * Null when the manager has not switched it on, or every day is closed.
     *
     * @return array{open: bool, text: string, change_ms: int, after: string}|null
     */
    public static function status(int $locationId): ?array
    {
        $settings = self::settings($locationId);
        $windows = $settings['on'] ? self::windows($settings['days']) : [];
        $now = MenuSeason::now();
        $current = collect($windows)->first(fn (array $row): bool => $row[1] > $now);
        if (! $current) return null;

        $open = $current[0] <= $now;
        $next = $open ? collect($windows)->first(fn (array $row): bool => $row[0] >= $current[1]) : $current;
        $change = $open ? $current[1] : $current[0];

        return [
            'open' => $open,
            'text' => $open ? self::openText($current[1], $now) : self::closedText($current[0], $now),
            // The page that stays open says the other thing by itself at that moment.
            'change_ms' => (int) max(0, $now->diffInMilliseconds($change)),
            'after' => $open ? ($next ? self::closedText($next[0], $change) : '') : self::openText($current[1], $change),
        ];
    }

    /** Opening periods around today, in order; ones that touch each other are one period. */
    private static function windows(array $days): array
    {
        $today = MenuSeason::now()->startOfDay();
        $windows = [];
        // Yesterday counts too: a restaurant open until 2 a.m. is still in yesterday's hours.
        for ($offset = -1; $offset <= 8; $offset++) {
            $date = $today->addDays($offset);
            $row = $days[$date->isoWeekday()];
            if (! $row['open']) continue;
            $start = $date->setTimeFromTimeString($row['start']);
            $end = $date->setTimeFromTimeString($row['end']);
            if ($end <= $start) $end = $date->addDay()->setTimeFromTimeString($row['end']);
            $last = array_key_last($windows);
            if ($last !== null && $windows[$last][1] >= $start) $windows[$last][1] = max($windows[$last][1], $end);
            else $windows[] = [$start, $end];
        }

        return $windows;
    }

    private static function openText(CarbonImmutable $end, CarbonImmutable $from): string
    {
        $english = CustomerMenuLanguage::isEnglish();
        // Open around the clock: there is no closing time worth telling.
        if ($from->diffInHours($end) >= 24) return $english ? 'Open now' : 'فاتحين هلا';

        return ($english ? 'Open now, until ' : 'فاتحين هلا لغاية ').self::clock($end);
    }

    private static function closedText(CarbonImmutable $start, CarbonImmutable $from): string
    {
        $english = CustomerMenuLanguage::isEnglish();
        $day = match ((int) $from->startOfDay()->diffInDays($start->startOfDay())) {
            0 => '',
            1 => $english ? 'tomorrow ' : 'بكرا ',
            default => $english ? $start->format('l').' ' : self::DAYS[$start->isoWeekday()].' ',
        };

        return $english ? 'Closed now, opens '.$day.'at '.self::clock($start) : 'مسكّرين هلا، بنفتح '.$day.'الساعة '.self::clock($start);
    }

    private static function clock(CarbonImmutable $time): string
    {
        $period = CustomerMenuLanguage::isEnglish() ? $time->format('A') : ($time->hour >= 12 ? 'م' : 'ص');

        return $time->format($time->minute ? 'g:i' : 'g').' '.$period;
    }
}
