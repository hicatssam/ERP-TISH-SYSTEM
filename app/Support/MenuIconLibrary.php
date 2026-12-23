<?php

namespace App\Support;

final class MenuIconLibrary
{
    /**
     * Central icon catalog.
     * The key is stored in DB, the label is only for the admin picker.
     */
    public static function options(): array
    {
        return [
            'tish-all' => 'TISH · الكل',
            'tish-beef-burger' => 'TISH · برجر لحم',
            'tish-chicken-burger' => 'TISH · برجر دجاج',
            'tish-veggie-burger' => 'TISH · برجر نباتي',
            'tish-fries' => 'TISH · الفرايز',
            'tish-appetizers' => 'TISH · المقبلات',
            'tish-sauces' => 'TISH · الصوصات',
            'tish-cold-drinks' => 'TISH · المشروبات الباردة',
            'custom' => 'صورة مرفوعة',
            'none' => 'بدون صورة',

            'burger' => 'برغر',
            'pizza' => 'بيتزا',
            'coffee' => 'قهوة',
            'cake' => 'كيك',
            'croissant' => 'مخبوزات',
            'donut' => 'دونات',
            'icecream' => 'آيس كريم',
            'drink' => 'مشروبات',
            'juice' => 'عصائر',
            'fries' => 'بطاطا',
            'chicken' => 'دجاج',
            'salad' => 'سلطات',
            'sandwich' => 'ساندويتش',
            'chocolate' => 'شوكولاتة',
            'gift' => 'هدايا',
            'dessert' => 'حلويات',
            'tea' => 'شاي',
            'breakfast' => 'فطور',
            'sauce' => 'صوصات',
            'appetizer' => 'مقبلات',
            'cold-drink' => 'مشروبات باردة',
            'utensils' => 'أدوات طعام',
            'sparkles' => 'أخرى',
        ];
    }

    public static function fontAwesome(?string $key): string
    {
        return [
            'burger' => 'fa-burger', 'pizza' => 'fa-pizza-slice',
            'coffee' => 'fa-mug-hot', 'cake' => 'fa-cake-candles',
            'croissant' => 'fa-bread-slice', 'donut' => 'fa-cookie-bite',
            'icecream' => 'fa-ice-cream', 'drink' => 'fa-bottle-water',
            'juice' => 'fa-glass-water', 'fries' => 'fa-box',
            'chicken' => 'fa-drumstick-bite', 'salad' => 'fa-bowl-food',
            'sandwich' => 'fa-burger', 'chocolate' => 'fa-cookie',
            'gift' => 'fa-gift', 'dessert' => 'fa-cookie-bite',
            'tea' => 'fa-mug-saucer', 'breakfast' => 'fa-egg',
            'sauce' => 'fa-jar', 'appetizer' => 'fa-bowl-rice',
            'cold-drink' => 'fa-glass-water', 'utensils' => 'fa-utensils',
            'sparkles' => 'fa-wand-magic-sparkles',
        ][$key ?? ''] ?? 'fa-wand-magic-sparkles';
    }

    public static function artwork(?string $key): ?string
    {
        return match ($key) {
            'tish-all' => (is_file(public_path("assets/tish-category-icons/01-tish-all.webp")) ? "assets/tish-category-icons/01-tish-all.webp" : "'assets/tish-category-icons/01-tish-all.png'"),
            'tish-beef-burger' => (is_file(public_path("assets/tish-category-icons/02-tish-beef-burger.webp")) ? "assets/tish-category-icons/02-tish-beef-burger.webp" : "'assets/tish-category-icons/02-tish-beef-burger.png'"),
            'tish-chicken-burger' => (is_file(public_path("assets/tish-category-icons/03-tish-chicken-burger.webp")) ? "assets/tish-category-icons/03-tish-chicken-burger.webp" : "'assets/tish-category-icons/03-tish-chicken-burger.png'"),
            'tish-veggie-burger' => (is_file(public_path("assets/tish-category-icons/04-tish-veggie-burger.webp")) ? "assets/tish-category-icons/04-tish-veggie-burger.webp" : "'assets/tish-category-icons/04-tish-veggie-burger.png'"),
            'tish-fries' => (is_file(public_path("assets/tish-category-icons/05-tish-fries.webp")) ? "assets/tish-category-icons/05-tish-fries.webp" : "'assets/tish-category-icons/05-tish-fries.png'"),
            'tish-appetizers' => (is_file(public_path("assets/tish-category-icons/06-tish-appetizers.webp")) ? "assets/tish-category-icons/06-tish-appetizers.webp" : "'assets/tish-category-icons/06-tish-appetizers.png'"),
            'tish-sauces' => (is_file(public_path("assets/tish-category-icons/07-tish-sauces.webp")) ? "assets/tish-category-icons/07-tish-sauces.webp" : "'assets/tish-category-icons/07-tish-sauces.png'"),
            'tish-cold-drinks' => (is_file(public_path("assets/tish-category-icons/08-tish-cold-drinks.webp")) ? "assets/tish-category-icons/08-tish-cold-drinks.webp" : "'assets/tish-category-icons/08-tish-cold-drinks.png'"),
            default => null,
        };
    }

    /** Only original image assets, uploaded image and no-image options for category editing. */
    public static function imageOptions(): array
    {
        return array_filter(self::options(), fn ($label, $key) =>
            self::artwork($key) !== null || in_array($key, ['custom', 'none'], true),
            ARRAY_FILTER_USE_BOTH);
    }

    public static function keys(): array
    {
        return array_keys(self::options());
    }

    public static function label(?string $key): string
    {
        return self::options()[$key ?? ''] ?? 'أخرى';
    }
}
