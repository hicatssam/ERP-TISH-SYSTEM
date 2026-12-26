<?php

namespace App\Support;

/** The Arabic name of a product's stock unit, and of the package it comes in. */
class StockUnit
{
    /** What a material may lie on the shelf in, the usual one first. */
    public const PACKS = ['carton', 'bundle', 'bag', 'packet', 'box', 'pack', 'jar', 'bucket', 'roll', 'tray'];

    private const LABELS = [
        'kg' => 'كغ', 'g' => 'غرام', 'gram' => 'غرام', 'piece' => 'قطعة', 'liter' => 'لتر', 'ml' => 'مل',
        'pack' => 'عبوة', 'carton' => 'كرتونة', 'box' => 'علبة', 'cup' => 'كوب', 'dish' => 'طبق',
        'bundle' => 'ربطة', 'bag' => 'كيس', 'packet' => 'باكيت', 'jar' => 'مرطبان', 'bucket' => 'سطل', 'roll' => 'رول', 'tray' => 'طبق',
    ];

    public static function label(?string $unit): string
    {
        return self::LABELS[strtolower((string) $unit)] ?? (string) $unit;
    }

    /** @return array<string, string> code => name, for a list to choose from */
    public static function packs(): array
    {
        return array_combine(self::PACKS, array_map(self::label(...), self::PACKS));
    }

    /**
     * «4 كرتونة و12 قطعة», or nothing when there is not one whole package.
     *
     * @param array{code:string, name:string, size:float}|null $pack
     */
    public static function inPacks(float $quantity, ?array $pack, string $unit): string
    {
        $packs = $pack ? (int) floor(round($quantity / $pack['size'], 6)) : 0;
        if ($packs < 1) {
            return '';
        }
        $loose = round($quantity - $packs * $pack['size'], 3);

        return "{$packs} {$pack['name']}".($loose > 0 ? ' و'.self::number($loose).' '.$unit : '');
    }

    public static function number(float $value): string
    {
        return rtrim(rtrim(number_format($value, 3, '.', ''), '0'), '.');
    }
}
