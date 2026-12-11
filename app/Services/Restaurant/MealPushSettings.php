<?php

namespace App\Services\Restaurant;

use App\Models\SystemSetting;

final class MealPushSettings
{
    public const EVENTS = [
        'breakfast_opening',
        'breakfast_closing',
        'lunch_opening',
        'lunch_closing',
    ];

    public function key(int $locationId): string
    {
        return 'tish_meal_push_settings_v1_'.$locationId;
    }

    public function get(int $locationId): array
    {
        $stored = json_decode(
            (string) SystemSetting::get(
                $this->key($locationId), '{}'
            ), true
        );

        $defaults = [
            'enabled' => false,
            'reminder_minutes' => 30,
            'events' => [],
        ];

        foreach (self::EVENTS as $event) {
            $defaults['events'][$event] = [
                'enabled' => true,
                'title_ar' => '',
                'body_ar' => '',
                'title_en' => '',
                'body_en' => '',
            ];
        }

        return array_replace_recursive(
            $defaults,
            is_array($stored) ? $stored : []
        );
    }

    public function save(int $locationId, array $data): void
    {
        SystemSetting::set(
            $this->key($locationId),
            json_encode($data, JSON_THROW_ON_ERROR)
        );
    }
}
