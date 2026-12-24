<?php

namespace App\Support;

/** The Arabic name of a product's stock unit. */
class StockUnit
{
    private const LABELS = [
        'kg' => 'كغ', 'g' => 'غرام', 'gram' => 'غرام', 'piece' => 'قطعة', 'liter' => 'لتر', 'ml' => 'مل',
        'pack' => 'عبوة', 'carton' => 'كرتونة', 'box' => 'علبة', 'cup' => 'كوب', 'dish' => 'طبق',
    ];

    public static function label(?string $unit): string
    {
        return self::LABELS[strtolower((string) $unit)] ?? (string) $unit;
    }
}
