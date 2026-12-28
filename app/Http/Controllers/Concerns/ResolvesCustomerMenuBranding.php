<?php

namespace App\Http\Controllers\Concerns;

use App\Enums\RestaurantServiceType;
use App\Models\Category;
use App\Models\Location;
use App\Models\LocationPaymentAccount;
use App\Models\PaymentMethod;
use App\Models\RestaurantMenuItem;
use App\Models\RestaurantTable;
use App\Models\SystemSetting;
use App\Support\DishPhoto;
use App\Support\PublicImageUrl;
use App\Support\CustomerMenuLanguage;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\Schema;

/**
 * Single source of truth for the customer-menu branding/theme tokens and
 * the shared menu/category queries.
 *
 * Every public customer-menu controller (the menu page, products page,
 * product page, cart page, checkout page, favorites page, my-orders,
 * track...) must resolve $branding/$theme through this trait so a change
 * in the admin "Customer menu branding" settings instantly reflects on
 * every page instead of only the ones a developer remembered to update.
 */
trait ResolvesCustomerMenuBranding
{
    /**
     * Branding identity: name, tagline, logo, favicon, branch info.
     */
    protected function branding(?Location $location = null): array
    {
        $name = (string) SystemSetting::get('system_name', 'حلويات دهب');
        $nameEn = (string) SystemSetting::get('system_name_en', 'Dahab Sweets');
        $tagline = (string) SystemSetting::get('brand_tagline_ar', '');
        $taglineEn = (string) SystemSetting::get('brand_tagline_en', '');

        $logo = SystemSetting::assetUrl('brand_logo');
        $logoSmall = SystemSetting::assetUrl('brand_logo_small');
        $favicon = SystemSetting::assetUrl('brand_favicon') ?: $logo ?: $logoSmall;

        // Safe fallbacks: if only one logo is configured, use it in both places.
        $logo = $logo ?: $logoSmall;
        $logoSmall = $logoSmall ?: $logo;

        return [
            'name' => CustomerMenuLanguage::isEnglish() ? ($nameEn ?: $name) : $name,
            'name_en' => $nameEn,
            'tagline' => CustomerMenuLanguage::isEnglish() ? ($taglineEn ?: $tagline) : $tagline,
            'tagline_en' => $taglineEn,

            'logo' => $logo,
            'logo_small' => $logoSmall,
            'favicon' => $favicon,

            'branch_name' => $location?->name,
            'branch_phone' => $location?->phone,
            'branch_address' => $location?->address,
        ];
    }

    /**
     * Visual theme tokens (colors, radius, grid columns, hero...).
     *
     * Keys match Admin\SettingsController exactly, and are the ones every
     * customer-menu Blade view reads through `--menu-*` CSS variables.
     */
    protected function theme(): array
    {
        // The current V4 settings screen uses the *_color keys. The legacy
        // keys remain valid fallbacks for installations upgraded in place.
        $setting = static fn (string $key, string $legacy, mixed $default): mixed =>
            SystemSetting::get($key, SystemSetting::get($legacy, $default));

        $primary = (string) $setting('customer_menu_primary_color', 'customer_menu_primary', '#B0003A');
        $accent = (string) $setting('customer_menu_accent_color', 'customer_menu_accent', '#D8124B');
        $background = (string) $setting('customer_menu_background_color', 'customer_menu_background', '#FBFAF8');
        $surface = (string) $setting('customer_menu_surface_color', 'customer_menu_surface', '#FFFFFF');
        $text = (string) $setting('customer_menu_text_color', 'customer_menu_text', '#17151A');
        $muted = (string) $setting('customer_menu_muted_color', 'customer_menu_muted', '#858087');

        // Follow the client's identity across every menu page; legacy menu colors
        // remain the fallback when a client color has not been configured.
        $useClientColors = (bool) SystemSetting::get('customer_menu_use_client_colors', true);
        $clientColor = static function (string $key, string $fallback) use ($useClientColors): string {
            $value = $useClientColors ? SystemSetting::get($key) : null;
            return is_string($value) && preg_match('/^#[0-9a-fA-F]{6}$/', $value) ? $value : $fallback;
        };
        $primary = $clientColor('theme_primary', $primary);
        $accent = $clientColor('theme_accent', $accent);
        $background = $clientColor('theme_background', $background);
        $surface = $clientColor('theme_surface', $surface);
        $text = $clientColor('theme_text', $text);
        $muted = $clientColor('theme_text_muted', $muted);

        $rgb = sscanf($primary, '#%02x%02x%02x');
        $channels = array_map(static function ($channel): float {
            $channel = ((int) $channel) / 255;
            return $channel <= .04045 ? $channel / 12.92 : (($channel + .055) / 1.055) ** 2.4;
        }, $rgb ?: [139, 18, 56]);
        $luminance = .2126 * ($channels[0] ?? 0) + .7152 * ($channels[1] ?? 0) + .0722 * ($channels[2] ?? 0);

        $radius = max(0, min(40, (int) SystemSetting::get('customer_menu_radius', 22)));
        $columns = max(2, min(5, (int) SystemSetting::get('customer_menu_columns', 3)));
        $heroHeight = max(220, min(720, (int) SystemSetting::get('customer_menu_hero_height', 430)));
        $showHero = (bool) SystemSetting::get('customer_menu_show_hero', true);

        $cover = SystemSetting::assetUrl('customer_menu_cover_image')
            ?: SystemSetting::assetUrl('customer_menu_cover');

        // Existing installations upload the masthead through this legacy field.
        // An explicitly cleared dedicated header disables that fallback.
        $headerValue = SystemSetting::get('customer_menu_header_image');
        $headerImage = $headerValue === null
            ? SystemSetting::assetUrl('customer_menu_cover_image')
            : SystemSetting::assetUrl('customer_menu_header_image');

        $shadow = match ((string) SystemSetting::get('customer_menu_product_card_shadow', 'soft')) {
            'none' => 'none',
            'deep' => '0 18px 44px rgba(27, 19, 22, .16)',
            default => '0 10px 28px rgba(27, 19, 22, .08)',
        };

        return [
            'use_client_colors' => $useClientColors,
            'header_image' => $headerImage,
            'header_image_srcset' => PublicImageUrl::srcset($headerImage),
            'header_height' => max(240, min(600, (int) SystemSetting::get('customer_menu_header_height', 340))),
            'header_overlay' => max(0, min(85, (int) SystemSetting::get('customer_menu_header_overlay', 15))),
            'header_position' => in_array(SystemSetting::get('customer_menu_header_position', 'center'), ['center', 'top', 'bottom', 'left', 'right'], true)
                ? SystemSetting::get('customer_menu_header_position', 'center') : 'center',
            'category_visual' => SystemSetting::get('customer_menu_category_visual', 'icons'),
            'primary' => $primary,
            'on_primary' => $luminance > .179 ? '#000000' : '#FFFFFF',
            'accent' => $accent,
            'background' => $background,
            'surface' => $surface,
            'text' => $text,
            'muted' => $muted,
            'border' => $clientColor('theme_border', (string) SystemSetting::get('customer_menu_border_color', '#EDE8E6')),
            'radius' => $radius,
            'columns' => $columns,
            'hero_height' => $heroHeight,
            'show_hero' => $showHero,
            'cover' => $cover,
            'cover_overlay' => max(0, min(90, (int) SystemSetting::get('customer_menu_cover_overlay', 48))),
            'content_width' => max(360, min(1700, (int) SystemSetting::get('customer_menu_content_width', 980))),
            'section_gap' => max(20, min(100, (int) SystemSetting::get('customer_menu_section_gap', 34))),
            'card_radius' => max(0, min(40, (int) SystemSetting::get('customer_menu_product_card_radius', 18))),
            'card_shadow' => $shadow,
            'card_image_ratio' => (string) SystemSetting::get('customer_menu_card_image_ratio', '4-3'),
            'image_fit' => (string) SystemSetting::get('customer_menu_image_fit', 'cover'),
            'font_family' => (string) SystemSetting::get('customer_menu_font_family', 'Tajawal'),
            'nav_style' => (string) SystemSetting::get('customer_menu_nav_style', 'solid'),
            'title' => (string) SystemSetting::get('customer_menu_title', ''),
            'subtitle' => (string) SystemSetting::get('customer_menu_subtitle', ''),
            'show_search' => (bool) SystemSetting::get('customer_menu_show_search', true),
            'show_categories' => (bool) SystemSetting::get('customer_menu_show_categories', true),
            'show_descriptions' => (bool) SystemSetting::get('customer_menu_show_descriptions', true),
            'show_featured' => (bool) SystemSetting::get('customer_menu_show_featured', true),
            'featured_title' => (string) SystemSetting::get('customer_menu_featured_title', 'الأكثر طلباً'),
            'featured_limit' => max(2, min(8, (int) SystemSetting::get('customer_menu_featured_limit', 4))),

            // Compatibility aliases for older customer-menu views.
            'heroHeight' => $heroHeight,
            'showHero' => $showHero,
        ];
    }

    /**
     * Every product available at this location, in the shape every
     * customer-menu page expects (grid cards, product page, cart rows...).
     */
    protected function menuItemsFor(Location $location): Collection
    {
        $cutouts = app(\App\Services\Restaurant\MenuCutoutService::class);
        $mealSchedule = app(\App\Services\Restaurant\MealScheduleService::class)->snapshot((int) $location->id);
        $showUnavailable = (bool) SystemSetting::get('customer_menu_show_unavailable', false);

        $categoryColumns = ['id', 'name', 'name_ar'];

        if (Schema::hasColumn('categories', 'icon_key')) {
            $categoryColumns[] = 'icon_key';
        }

        if (Schema::hasColumn('categories', 'icon_color')) {
            $categoryColumns[] = 'icon_color';
        }

        $menuQuery = RestaurantMenuItem::query()
            ->forQr((int) $location->id)
            ->whereHas('product', fn ($query) => $query->active())
            ->with([
                'product.category' => fn ($query) => $query->select($categoryColumns),
                'product.locationProducts' => fn ($query) => $query
                    ->where('location_id', $location->id),
                'product.activeVariants' => fn ($query) => $query
                    ->with(['size:id,name,name_ar', 'color:id,name,name_ar'])
                    ->orderBy('sort_order'),
                'product.modifierGroupLinks' => fn ($query) => $query
                    ->where('is_active', true)
                    ->with(['group' => fn ($q) => $q->where('is_active', true)->with([
                        'modifiers' => fn ($mq) => $mq->where('is_active', true),
                    ])]),
            ])
            ->orderBy('sort_order')
            ->orderBy('id');

        if (! $showUnavailable) {
            $menuQuery->whereHas(
                'product.locationProducts',
                fn ($query) => $query
                    ->where('location_id', $location->id)
                    ->where('is_available', true)
            );
        }

        $showNew = \App\Http\Controllers\Restaurant\MenuNewItemsController::shown();

        return $menuQuery
            ->get()
            ->map(function (RestaurantMenuItem $menuItem) use ($location, $cutouts, $mealSchedule, $showNew): array {
                $product = $menuItem->product;
                $meal = $mealSchedule['assignments'][(int) $menuItem->product_id] ?? null;
                $mealWindow = $meal ? $mealSchedule['windows'][$meal] : null;
                $mealClosed = $mealWindow !== null && $mealWindow['state'] !== 'open';
                $locationProduct = $product?->locationProducts->first();
                // The relation is already eager-loaded and scoped to this branch.
                // Reuse its price rather than executing a query per product/variant.
                $effectivePrice = (float) ($locationProduct?->local_selling_price ?? $product->base_selling_price);

                $variants = $product->isVariantProduct()
                    ? $product->activeVariants
                        ->map(fn ($variant): array => [
                            'id' => (int) $variant->id,
                            'name' => CustomerMenuLanguage::isEnglish()
                                ? CustomerMenuLanguage::englishName($variant->name, $variant->size?->name, $variant->color?->name)
                                : $variant->displayName(),
                            'price' => $variant->selling_price !== null
                                ? (float) $variant->selling_price
                                : $effectivePrice,
                            'is_default' => (bool) $variant->is_default,
                            'image' => $this->assetFromPath($variant->image),
                            'cutout_image' => $cutouts->cutoutUrl($variant->image),
                        ])
                        ->values()
                        ->all()
                    : [];

                // Variant photos live in a separate admin screen/folder
                // (product-variants/...) from the base product photo
                // (products/...). If nobody uploaded a photo on the base
                // product itself, fall back to the default variant's photo
                // (or the first variant that has one) so the card still
                // shows something instead of the letter placeholder.
                $fallbackVariantImage = collect($variants)
                    ->sortByDesc('is_default')
                    ->pluck('image')
                    ->filter()
                    ->first();

                $modifierGroups = collect($product->modifierGroupLinks ?? [])
                    ->filter(fn ($link) => $link->group !== null)
                    ->map(function ($link): array {
                        $group = $link->group;
                        $required = $link->is_required_override ?? (bool) $group->is_required;
                        $min = $link->min_selections_override ?? (int) $group->min_selections;
                        $max = $link->max_selections_override ?? $group->max_selections;

                        if ($required && $min < 1) {
                            $min = 1;
                        }

                        if ($group->selection_type === \App\Enums\ModifierSelectionType::Single) {
                            $max = 1;
                        }

                        return [
                            'variant_id' => $link->product_variant_id ? (int) $link->product_variant_id : null,
                            'id' => (int) $group->id,
                            'name' => CustomerMenuLanguage::name($group->name, $group->name_ar),
                            'selection_type' => $group->selection_type->value,
                            'required' => $required,
                            'min' => $min,
                            'max' => $max,
                            'modifiers' => $group->modifiers
                                ->map(fn ($modifier): array => [
                                    'id' => (int) $modifier->id,
                                    // TISH-ADDON-CONSISTENCY-V5081
                                    'addon_category' => in_array($modifier->configuration['tish_addon_category']??null,['addon','sauce'],true) ? $modifier->configuration['tish_addon_category'] : null,
                                    'name' => CustomerMenuLanguage::name($modifier->name, $modifier->name_ar),
                                    'price_delta' => (float) $modifier->price_delta,
                                    // TISH-MENU-ADDON-IMAGES-V26
                                    'image_url' => self::tishPublicModifierImage($modifier),

                                    'allow_quantity' => (bool) $modifier->allow_quantity,
                                    'max_quantity' => max(1, (int) $modifier->max_quantity),
                                    'is_default' => (bool) $modifier->is_default,
                                ])
                                ->values()
                                ->all(),
                        ];
                    })
                    ->values()
                    ->all();

                $allModifierGroups = collect($modifierGroups);
                $variants = collect($variants)->map(function (array $variant) use ($allModifierGroups): array {
                    $variant['modifier_groups'] = $allModifierGroups
                        ->filter(fn (array $group) => $group['variant_id'] === null
                            || $group['variant_id'] === $variant['id'])
                        ->sortBy(fn (array $group) => $group['variant_id'] === null ? 1 : 0)
                        ->unique('id')->values()->all();
                    return $variant;
                })->all();
                $modifierGroups = $allModifierGroups->whereNull('variant_id')->unique('id')->values()->all();

                // Match the exact source used by the existing public menu.
                $cutoutSource = ($product->image ?? null)
                    ?: $menuItem->image
                    ?: $product->activeVariants->sortByDesc('is_default')->pluck('image')->filter()->first();

                $image = $this->assetFromPath(
                    // Prefer the photo uploaded on the product itself
                    // (the Products screen you use day-to-day). Only
                    // fall back to the QR-menu item's own image (a
                    // separate, rarely-touched upload in the Restaurant
                    // Menu screen) if the product has no photo at all —
                    // otherwise a placeholder set there once would
                    // permanently hide every real photo you upload later.
                    ($product->image ?? null)
                    ?: $menuItem->image
                ) ?: $fallbackVariantImage;

                return [
                    'menu_item_id' => (int) $menuItem->id,
                    'product_id' => (int) $product->id,
                    'name' => CustomerMenuLanguage::isEnglish()
                        ? CustomerMenuLanguage::englishName($menuItem->display_name, $product->name, $menuItem->displayName())
                        : $menuItem->displayName(),
                    'description' => trim((string) ($menuItem->effectiveDescription() ?? '')),
                    // Both languages, so either one finds the item.
                    'search_text' => collect([
                        $product->name, $product->name_ar,
                        $menuItem->display_name, $menuItem->display_name_ar,
                        $product->category?->name, $product->category?->name_ar,
                    ])->filter()->unique()->implode(' '),
                    'image' => $image,
                    'image_srcset' => $imageSrcset = PublicImageUrl::srcset($image),
                    'image_small' => PublicImageUrl::small($image, $imageSrcset),
                    'cutout_image' => $cutouts->cutoutUrl($cutoutSource),
                    'category_id' => $product->category?->id,
                    'category' => CustomerMenuLanguage::name($product->category?->name, $product->category?->name_ar) ?: (CustomerMenuLanguage::isEnglish() ? 'Other' : 'أخرى'),
                    'category_icon' => $product->category?->icon_key
                        ?: $this->guessCategoryIcon(
                            $product->category?->name_ar ?: $product->category?->name ?: 'أخرى'
                        ),
                    'category_icon_color' => $product->category?->icon_color ?: '#111111',
                    'sku' => $product->sku,
                    'price' => $effectivePrice,
                    'prep_time_minutes' => $product->prep_time_minutes !== null ? (int) $product->prep_time_minutes : null,
                    'available' => (bool) ($locationProduct?->is_available ?? false),
                    'is_new' => $showNew && $menuItem->isNew(),
                    'meal_period' => $meal,
                    'meal_closed' => $mealClosed,
                    'meal_ends_ms' => $mealWindow['ends_ms'] ?? null,
                    'meal_window' => $mealWindow,
                    'meal_server_ms' => $mealSchedule['server_ms'],
                    'delivery_available' => (bool) $menuItem->show_in_delivery,
                    'is_variant_product' => (bool) $product->isVariantProduct(),
                    'variants' => $variants,
                    'modifier_groups' => $modifierGroups,
                    'requires_choices' => ((bool) $product->isVariantProduct() && count($variants) > 0)
                        || collect($modifierGroups)->contains('required', true),
                ];
            })
            // Orderable now, then later today or another day, then sold out.
            // The sort is stable: the admin's order remains inside each group.
            ->sortBy(fn (array $item): int => ! $item['available'] ? 2 : ($item['meal_closed'] ? 1 : 0))
            ->values()
            ->pipe(function (Collection $items): Collection {
                $photos = DishPhoto::looks($items->pluck('image_small'));

                return $items->map(fn (array $item): array => $item + ['photo' => $item['cutout_image'] ? null : ($photos[$item['image_small']] ?? null)]);
            });
    }

    /**
     * Active catalog categories, following the Categories screen in the ERP
     * rather than being derived from whatever happens to be on the menu.
     */
    protected function categoriesFor(?Location $location = null): Collection
    {
        $categoryColumns = ['id', 'name', 'name_ar', 'sort_order'];

        foreach (['slug', 'image', 'icon_key', 'icon_color'] as $column) {
            if (Schema::hasColumn('categories', $column)) {
                $categoryColumns[] = $column;
            }
        }

        $showUnavailable = (bool) SystemSetting::get('customer_menu_show_unavailable', false);

        return Category::query()
            ->where('is_active', true)
            ->when($location, function ($query) use ($location, $showUnavailable): void {
                $query->whereHas('products', function ($productQuery) use ($location, $showUnavailable): void {
                    $productQuery
                        ->where('is_active', true)
                        ->whereHas('restaurantMenuItems', fn ($menuQuery) => $menuQuery
                            ->where('location_id', (int) $location->id)
                            ->where('is_active', true)
                            ->where('show_in_qr', true));

                    if (! $showUnavailable) {
                        $productQuery->whereHas('locationProducts', fn ($locationQuery) => $locationQuery
                            ->where('location_id', (int) $location->id)
                            ->where('is_available', true));
                    }
                });
            })
            ->orderBy('sort_order')
            ->orderByRaw("COALESCE(NULLIF(name_ar, ''), name)")
            ->get($categoryColumns)
            ->map(function (Category $category): array {
                $name = CustomerMenuLanguage::name($category->name, $category->name_ar);

                return [
                    'id' => $category->id,
                    'name' => $name,
                    'name_ar' => $category->name_ar,
                    'name_en' => $category->name,
                    'slug' => $category->slug ?? null,
                    'image' => $this->assetFromPath($category->image ?? null),
                    'icon_key' => $category->icon_key ?? $this->guessCategoryIcon($name),
                    'icon_color' => $category->icon_color ?? '#C98516',
                ];
            })
            ->values();
    }


    /**
     * Branch-enabled payment methods in the exact shape used by both the
     * checkout page and its refresh endpoint. Rendering this server-side
     * prevents a temporary API/cache problem from leaving checkout stuck.
     */
    protected function paymentOptionsFor(Location $location): Collection
    {
        return PaymentMethod::query()
            ->where('is_active', true)
            ->whereHas('locationPaymentMethods', function ($query) use ($location): void {
                $query
                    ->where('location_id', (int) $location->id)
                    ->where('is_active', true);
            })
            ->orderBy('sort_order')
            ->orderBy('id')
            ->get()
            ->map(function (PaymentMethod $method) use ($location): array {
                $accounts = LocationPaymentAccount::query()
                    ->where('location_id', (int) $location->id)
                    ->where('payment_method_id', (int) $method->id)
                    ->where('is_active', true)
                    ->orderBy('sort_order')
                    ->orderBy('id')
                    ->get()
                    ->map(fn (LocationPaymentAccount $account): array => [
                        'id' => (int) $account->id,
                        'name' => (string) $account->name,
                        'provider_name' => $account->provider_name,
                        'account_holder_name' => $account->account_holder_name,
                        'account_number' => $account->account_number,
                        'iban' => $account->iban,
                        'phone_number' => $account->phone_number,
                        'instructions' => $account->instructions,
                    ])
                    ->values();

                return [
                    'id' => (int) $method->id,
                    'name' => (string) ($method->name_ar ?: $method->name),
                    'code' => (string) $method->code,
                    'type' => (string) $method->type,
                    'logo' => $this->assetFromPath(
                        (string) ($method->logo ?: ($method->logo_path ?? ''))
                    ),
                    'requires_verification' => (bool) $method->requires_verification,
                    'requires_reference' => (bool) $method->requires_reference,
                    'accounts' => $accounts->all(),
                ];
            })
            ->values();
    }

    /**
     * Active tables for the "dine-in" flow — shared by the menu page,
     * checkout page, and the /tables JSON endpoint.
     */
    protected function tableOptions(Location $location): Collection
    {
        return RestaurantTable::query()
            ->forLocation((int) $location->id)
            ->active()
            ->with([
                'area:id,name',
                'activeSession',
            ])
            ->orderBy('area_id')
            ->orderBy('sort_order')
            ->orderBy('name')
            ->get()
            ->map(function (RestaurantTable $table): array {
                $occupied = $table->activeSession !== null;

                return [
                    'id' => (int) $table->id,
                    'code' => (string) ($table->code ?? ''),
                    'name' => (string) $table->displayName(),
                    'area' => (string) ($table->area?->name ?? ''),
                    'capacity' => (int) ($table->capacity ?? 0),
                    'status' => $occupied ? 'occupied' : 'available',
                    'available' => ! $occupied,
                    'status_label' => $occupied ? 'مشغولة' : 'متاحة',
                    'occupied_since' => $table->activeSession?->opened_at?->toIso8601String(),
                ];
            })
            ->values();
    }

    protected function resolveSelectedTable(Collection $tables, string $table): ?array
    {
        $table = trim($table);

        if ($table === '') {
            return null;
        }

        $selected = $tables->first(function (array $candidate) use ($table): bool {
            return (string) $candidate['id'] === $table
                || strcasecmp((string) $candidate['code'], $table) === 0;
        });

        if (! is_array($selected) || ! ($selected['available'] ?? false)) {
            return null;
        }

        return $selected;
    }

    /**
     * Shared by the menu page, cart, and checkout so every page offers the
     * exact same dine-in/takeaway/delivery choices.
     */
    protected function serviceOptions(): array
    {
        return collect([
            [
                'value' => RestaurantServiceType::DineIn->value,
                'label' => RestaurantServiceType::DineIn->label(),
                'enabled' => (bool) SystemSetting::get('customer_menu_allow_dine_in', true),
            ],
            [
                'value' => RestaurantServiceType::Takeaway->value,
                'label' => RestaurantServiceType::Takeaway->label(),
                'enabled' => (bool) SystemSetting::get('customer_menu_allow_takeaway', true),
            ],
            [
                'value' => RestaurantServiceType::Outdoor->value,
                'label' => RestaurantServiceType::Outdoor->label(),
                'enabled' => (bool) SystemSetting::get('customer_menu_allow_outdoor', false),
            ],
            [
                'value' => RestaurantServiceType::Delivery->value,
                'label' => RestaurantServiceType::Delivery->label(),
                'enabled' => (bool) SystemSetting::get('customer_menu_allow_delivery', false),
            ],
        ])
            ->where('enabled', true)
            ->values()
            ->all();
    }

    /**
     * Active promotional banners for this branch (global ones + ones
     * scoped specifically to it), ready for the home page's rotator.
     */
    protected function bannersFor(Location $location): Collection
    {
        // Two existing admin screens publish banners: menu_banners (restaurant)
        // and banners (general "إعلانات المنيو"). Both must reach the public
        // branch menu, respecting active dates and location visibility.
        $restaurantBanners = \App\Models\MenuBanner::query()
            ->visibleFor((int) $location->id)
            ->get()
            ->map(fn ($banner): array => [
                'id' => 'menu-'.$banner->id,
                'image' => $this->assetFromPath($banner->image),
                'title' => CustomerMenuLanguage::isEnglish() ? ($banner->title_en ?: $banner->title) : $banner->title,
                'subtitle' => CustomerMenuLanguage::isEnglish() ? ($banner->subtitle_en ?: $banner->subtitle) : $banner->subtitle,
                'badge_text' => CustomerMenuLanguage::isEnglish() ? ($banner->badge_text_en ?: $banner->badge_text) : $banner->badge_text,
                // This screen has no field for a button, so none is shown. The banner itself is the link.
                'cta_text' => null,
                'link_url' => $banner->link_url,
                'sort_order' => (int) $banner->sort_order,
            ]);

        $generalBanners = \App\Models\Banner::query()
            ->activeNow()
            ->forLocation((int) $location->id)
            ->orderBy('sort_order')
            ->orderBy('id')
            ->get()
            ->map(fn ($banner): array => [
                'id' => 'general-'.$banner->id,
                'artwork_only' => str_starts_with((string) $banner->image, 'banners/tish-paper-campaign/'),
                'image' => $this->generalBannerImage($banner->image),
                'title' => $banner->title,
                'subtitle' => $banner->subtitle,
                'badge_text' => $banner->kicker,
                'cta_text' => $banner->cta_text,
                'link_url' => $banner->cta_link,
                'sort_order' => (int) $banner->sort_order,
            ]);

        return $restaurantBanners
            ->concat($generalBanners)
            ->filter(fn (array $banner) => filled($banner['image']))
            ->sortBy('sort_order')
            ->map(fn (array $banner): array => $banner + ['image_srcset' => PublicImageUrl::srcset($banner['image'])])
            ->values();
    }

    /**
     * Shared knobs for the "estimated prep time" feature: how long an
     * item takes when no per-product time is set, and how much each
     * order already ahead in the kitchen queue adds to the wait.
     */
    protected function etaSettings(): array
    {
        return [
            'default_prep_minutes' => max(1, (int) SystemSetting::get('customer_menu_default_prep_minutes', 12)),
            'queue_minutes_per_order' => max(0, (int) SystemSetting::get('customer_menu_queue_minutes_per_order', 4)),
        ];
    }

    /**
     * How many orders are still active (not yet completed/cancelled) at
     * this branch right now — i.e. how many are "ahead" in the kitchen.
     */
    protected function activeQueueCount(Location $location, ?int $excludeOrderId = null): int
    {
        return \App\Models\Order::query()
            ->where('location_id', $location->id)
            ->whereIn('status', ['draft', 'confirmed'])
            // TISH-KITCHEN-QUEUE-V9
            ->whereExists(function ($query) {
                $query->selectRaw('1')
                    ->from('kitchen_tickets')
                    ->whereColumn(
                        'kitchen_tickets.order_id',
                        'orders.id'
                    )
                    ->whereColumn(
                        'kitchen_tickets.location_id',
                        'orders.location_id'
                    )
                    ->whereIn(
                        'kitchen_tickets.status',
                        ['queued', 'preparing']
                    );
            })
            ->when($excludeOrderId, fn ($query) => $query->where('id', '!=', $excludeOrderId))
            ->count();
    }

    protected function guessCategoryIcon(?string $text): string
    {
        $text = mb_strtolower(trim((string) $text));

        return match (true) {
            str_contains($text, 'ميلك'), str_contains($text, 'milkshake'), str_contains($text, 'صوص'), str_contains($text, 'sauce') => 'drink',
            str_contains($text, 'مقبلات'), str_contains($text, 'appetizer') => 'salad',
            str_contains($text, 'برغر'), str_contains($text, 'برجر'), str_contains($text, 'burger') => 'burger',
            str_contains($text, 'بيتزا'), str_contains($text, 'pizza') => 'pizza',
            str_contains($text, 'قهوة'), str_contains($text, 'coffee'), str_contains($text, 'كافيه') => 'coffee',
            str_contains($text, 'كيك'), str_contains($text, 'جاتوه'), str_contains($text, 'cake') => 'cake',
            str_contains($text, 'كرواسون'), str_contains($text, 'مخبوز'), str_contains($text, 'croissant') => 'croissant',
            str_contains($text, 'دونات'), str_contains($text, 'donut') => 'donut',
            str_contains($text, 'ايس كريم'), str_contains($text, 'آيس كريم'), str_contains($text, 'ice') => 'icecream',
            str_contains($text, 'عصير'), str_contains($text, 'juice') => 'juice',
            str_contains($text, 'مشروب'), str_contains($text, 'drink') => 'drink',
            str_contains($text, 'بطاط'), str_contains($text, 'fries') => 'fries',
            str_contains($text, 'دجاج'), str_contains($text, 'chicken') => 'chicken',
            str_contains($text, 'سلط'), str_contains($text, 'salad') => 'salad',
            str_contains($text, 'ساند'), str_contains($text, 'sandwich') => 'sandwich',
            str_contains($text, 'شوكولات'), str_contains($text, 'chocolate') => 'chocolate',
            str_contains($text, 'شاي'), str_contains($text, 'tea') => 'tea',
            str_contains($text, 'فطور'), str_contains($text, 'breakfast') => 'breakfast',
            str_contains($text, 'هدية'), str_contains($text, 'هدايا'), str_contains($text, 'gift') => 'gift',
            str_contains($text, 'حلويات'), str_contains($text, 'حلو'), str_contains($text, 'dessert') => 'dessert',
            default => 'sparkles',
        };
    }

    private function generalBannerImage(?string $path): ?string
    {
        if (str_starts_with((string) $path, 'banners/tish-paper-campaign/')) {
            $artwork = 'assets/tish-paper/campaign/'.basename($path);

            if ($url = $this->assetFromPath($artwork)) {
                return $url;
            }
        }

        return $this->assetFromPath($path);
    }

    protected function assetFromPath(?string $path): ?string
    {
        return PublicImageUrl::url($path);
    }


    private static function tishPublicModifierImage(
        \App\Models\Modifier $modifier
    ): ?string {

        $cfg = $modifier->configuration ?? [];

        if (!is_array($cfg)) {
            return null;
        }

        $paths = [
            $cfg['tish_central_image'] ?? null,
            $cfg['tish_builder_layer']['image'] ?? null,
        ];

        foreach ($paths as $path) {

            if (!is_string($path)) {
                continue;
            }

            if (!preg_match(
                '~^/assets/tish-paper/builder/[a-zA-Z0-9_-]+\.(png|webp|jpg|jpeg)$~D',
                $path
            )) {
                continue;
            }

            if (!is_file(
                public_path(ltrim($path,'/'))
            )) {
                continue;
            }

            return asset(ltrim($path,'/'));
        }

        return null;
    }

}
