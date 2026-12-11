<?php

namespace App\Services\Restaurant;

use App\Models\SystemSetting;
use Carbon\CarbonImmutable;
use Illuminate\Validation\ValidationException;

final class MealScheduleService
{
    public const PERIODS = ['breakfast', 'lunch'];
    public const TIMEZONE = 'Asia/Gaza';

    public function key(int $locationId): string
    {
        return 'tish_meal_schedule_v1_'.$locationId;
    }

    public function settings(int $locationId): array
    {
        $stored = json_decode((string) SystemSetting::get($this->key($locationId), '{}'), true);
        $stored = is_array($stored) ? $stored : [];
        $result = [];
        foreach (self::PERIODS as $period) {
            $row = $stored[$period] ?? [];
            $row = is_array($row) ? $row : [];
            $defaults = $period === 'breakfast' ? ['08:00','11:00'] : ['12:00','16:00'];
            $start = $row['start'] ?? $defaults[0];
            $end = $row['end'] ?? $defaults[1];
            $valid = is_string($start) && is_string($end)
                && preg_match('/^(?:[01]\d|2[0-3]):[0-5]\d$/D', $start)
                && preg_match('/^(?:[01]\d|2[0-3]):[0-5]\d$/D', $end) && $start < $end;
            $result[$period] = [
                'enabled' => $valid && (bool) ($row['enabled'] ?? false),
                'start' => $valid ? $start : $defaults[0],
                'end' => $valid ? $end : $defaults[1],
                'days' => array_values(array_intersect(
                    range(1, 7),
                    array_map('intval', array_key_exists('days', $row)
                        ? (is_array($row['days']) ? $row['days'] : [])
                        : range(1, 7))
                )),
                'product_ids' => array_values(array_unique(array_filter(array_map('intval', is_array($row['product_ids'] ?? null) ? $row['product_ids'] : []), fn ($id) => $id > 0))),
            ];
        }
        return $result;
    }

    public function snapshot(int $locationId, ?CarbonImmutable $at = null): array
    {
        $now = ($at ?? CarbonImmutable::now(self::TIMEZONE))->setTimezone(self::TIMEZONE);
        $settings = $this->settings($locationId);
        $windows = [];
        $assignments = [];
        foreach ($settings as $period => $row) {
            // TISH-WEEKLY-MEALS-V29127371
            // ISO weekdays: Monday=1, Friday=5, Sunday=7.
            $days = $row['days'];

            $enabled = $row['enabled'] && count($days) > 0;

            $serviceDay = in_array(
                (int) $now->format('N'), $days, true
            );

            $start = $now->startOfDay()
                ->setTimeFromTimeString($row['start']);

            $end = $now->startOfDay()
                ->setTimeFromTimeString($row['end']);

            $state = !$enabled
                ? 'disabled'
                : (!$serviceDay
                    ? 'ended'
                    : ($now < $start
                        ? 'upcoming'
                        : ($now < $end ? 'open' : 'ended')));

            $nextStart = null;

            if ($enabled) {
                for ($offset = 0; $offset <= 7; $offset++) {
                    $candidate = $now->startOfDay()
                        ->addDays($offset)
                        ->setTimeFromTimeString($row['start']);

                    if (
                        in_array((int) $candidate->format('N'), $days, true)
                        && $candidate > $now
                    ) {
                        $nextStart = $candidate;
                        break;
                    }
                }
            }

            $arabicDays = [
                1 => 'الاثنين',
                2 => 'الثلاثاء',
                3 => 'الأربعاء',
                4 => 'الخميس',
                5 => 'الجمعة',
                6 => 'السبت',
                7 => 'الأحد',
            ];

            // No active time window on holidays.
            // This also protects existing product countdown consumers.
            if (!$serviceDay) {
                $start = $now->startOfDay();
                $end = $start;
            }
            $windows[$period] = [
                'state' => $state, 'enabled' => $enabled,
                'days' => $days,
                'service_day' => $serviceDay,
                'day_ends_ms' => $now->startOfDay()->addDay()->getTimestamp() * 1000,
                'start' => $row['start'], 'end' => $row['end'],
                'starts_ms' => $start->getTimestamp() * 1000,
                'ends_ms' => $end->getTimestamp() * 1000,
                'next_start_ms' => $nextStart
                    ? $nextStart->getTimestamp() * 1000 : null,
                'next_start_date' => $nextStart?->toDateString(),
                'next_start_day_ar' => $nextStart
                    ? $arabicDays[(int) $nextStart->format('N')] : null,
                'next_start_day_en' => $nextStart?->format('l'),
                'count' => count($row['product_ids']),
            ];
            foreach ($row['product_ids'] as $id) $assignments[$id] = $period;
        }
        return [
            'server_ms' => $now->getTimestamp() * 1000 + (int) $now->format('v'),
            'windows' => $windows, 'assignments' => $assignments,
            'revision' => hash('sha256', json_encode([$settings, $windows], JSON_THROW_ON_ERROR)),
        ];
    }

    public function publicStatus(int $locationId): array
    {
        $snapshot = $this->snapshot($locationId);
        unset($snapshot['assignments']);
        return $snapshot;
    }

    public function assertOrderable(int $locationId, array $productIds): void
    {
        $snapshot = $this->snapshot($locationId);
        foreach ($productIds as $id) {
            $period = $snapshot['assignments'][(int) $id] ?? null;
            if ($period && $snapshot['windows'][$period]['state'] !== 'open') {
                $meal = $period === 'breakfast' ? 'الفطور' : 'الغداء';
                $window = $snapshot['windows'][$period];
                $message = $window['state'] === 'disabled'
                    ? "وجبات {$meal} غير متاحة حاليًا."
                    : (!$window['service_day']
                        ? "وجبات {$meal} غير متاحة اليوم. الموعد القادم يوم {$window['next_start_day_ar']} الساعة {$window['start']}."
                        : "وجبات {$meal} متاحة فقط من {$window['start']} إلى {$window['end']} بتوقيت غزة. راجع السلة قبل الدفع.");
                throw ValidationException::withMessages(['items' => $message]);
            }
        }
    }
}
