<?php

namespace App\Support;

use App\Models\Product;

/**
 * The short moving picture of a dish, shown inside the round disc of its page.
 *
 * It is a silent video of a few seconds: the same movement as a GIF at a small part of
 * its size. Some are ready with the system, the rest are uploaded in the product page.
 */
final class DishMotion
{
    private const READY = 'assets/menu-motion/';

    public const UPLOADS = 'product-motions/';

    /** Ready file => what the panel calls it, and the dish names that take it by themselves. */
    private const LIBRARY = [
        'smash-burger' => ['سماش برجر', ['double smash burger', 'smash burger', 'سماش برجر']],
        'caramelized-onion-burger' => ['كرملايز برجر', ['caramelized burger', 'caramelized onion burger', 'كرملايز برجر']],
        'jr' => ['جونيور تش', ['jr tish', 'tish jr', 'جونيور تش']],
        'mix-cheese-burger' => ['مكس تشيز برجر', ['mixed cheeseburger', 'mix cheese burger', 'مكس تشيز برجر']],
        'texas-burger' => ['تكساس برجر', ['texas burger', 'تكساس برجر']],
        'grilled-chicken-burger' => ['جريل تشكن برجر', ['grilled chicken burger', 'جريل تشكن برجر']],
        'buffalo-chicken' => ['بافلو تشكن برجر', ['buffalo chicken burger', 'بافلو تشكن برجر']],
        'crispy-chicken' => ['كرسبي تشكن برجر', ['crispy chicken burger', 'كرسبي تشكن برجر']],
        'west-house-sandwich' => ['ويست هاوس ساندوتش', ['west house sandwich', 'ويست هاوس ساندوتش']],
        'athena-toast' => ['أثينا', ['athena', 'athena toast', 'أثينا']],
        'golden-omelet' => ['جولدن أومليت', ['golden omelet', 'جولدن اومليت']],
        'catchy-tuna-baguette' => ['كاتشي تونا باغيت', ['catchy tuna baguette', 'كاتشي تونا باغيت']],
        'london-baguette' => ['لندن باجيت', ['london bageat', 'london baguette', 'لندن باجيت']],
        'baladi-bite' => ['لقمة بلدي', ['baladi bite', 'لقمة بلدي']],
        'bbq-burger' => ['باربكيو برجر', []],
        'chicken-cheddar-slaw' => ['دجاج وشيدر وكول سلو', []],
        'tuna-baguette' => ['باغيت تونا', []],
        'chicken-baguette' => ['باغيت دجاج', []],
        'cheese-olive-roll' => ['رول جبنة وزيتون', []],
        'spinach-omelet' => ['أومليت سبانخ', []],
        'herb-baguette' => ['باغيت أعشاب', []],
        'omelet-baguette' => ['باغيت أومليت', []],
        'grilled-cheese-olives' => ['جبنة مشوية وزيتون', []],
        'olive-walnut-baguette' => ['باغيت زيتون وجوز', []],
        'labneh-zaatar' => ['لبنة وزعتر', []],
    ];

    /** What the customer's page plays, or null for the still picture only. */
    public static function url(?Product $product): ?string
    {
        return $product?->motion_enabled ? self::address($product->motion) : null;
    }

    public static function address(?string $path): ?string
    {
        return match (true) {
            blank($path) => null,
            self::isReady($path) => is_file(public_path($path)) ? asset($path) : null,
            default => asset('storage/'.$path),
        };
    }

    /** A ready one belongs to the system: it may serve several dishes and is never deleted. */
    public static function isReady(?string $path): bool
    {
        return str_starts_with((string) $path, self::READY);
    }

    public static function readyPath(string $key): ?string
    {
        return isset(self::LIBRARY[$key]) ? self::READY.$key.'.mp4' : null;
    }

    /** @return array<string, string> key => name, for the list in the product page */
    public static function choices(): array
    {
        return array_map(fn (array $entry): string => $entry[0], self::LIBRARY);
    }

    /** The ready motion of the dish with exactly this name. */
    public static function suggest(?string ...$names): ?string
    {
        $names = array_filter(array_map(self::plain(...), $names));
        foreach (self::LIBRARY as $key => [, $dishes]) {
            if (array_intersect($names, array_map(self::plain(...), $dishes))) {
                return self::readyPath($key);
            }
        }

        return null;
    }

    private static function plain(?string $name): string
    {
        return mb_strtolower(trim((string) preg_replace('/\s+/u', ' ', strtr((string) $name, ['أ' => 'ا', 'إ' => 'ا', 'آ' => 'ا']))));
    }
}
