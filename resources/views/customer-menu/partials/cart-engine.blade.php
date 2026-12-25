{{--
    Shared cart + favorites engine.

    There is no customer login on the public menu, so the cart and the
    favorites list both live in the browser's localStorage, keyed by this
    branch's code. Every page (menu, products, product, cart, checkout,
    favorites) includes this partial so they all read/write the *same*
    storage keys and never drift out of sync with each other.

    Cart lines are keyed by product + variant + modifier combination (not
    just product id), so "small cake" and "large cake", or "cake with extra
    chocolate" vs "cake plain", are kept as separate, correctly-priced
    lines instead of being merged together.
--}}
@include('customer-menu.partials.js', ['script' => 'view-cart-engine', 'pageKey' => 'engine', 'pageData' => [
    'products' => $menuItems ?? [],
    'english' => \App\Support\CustomerMenuLanguage::isEnglish(),
    'mealStatus' => app(\App\Services\Restaurant\MealScheduleService::class)->publicStatus((int) $location->id),
    'mealStatusUrl' => route('customer-menu.meal-schedules', $location->code, false),
    'location' => $location->code,
    'table' => $selectedTable ?? null,
    'leaveTable' => request()->boolean('leave_table') && !request()->query->has('qr'),
    'currency' => app(\App\Services\PrintThemeService::class)->settings()['currency_symbol'],
    'webpProducts' => collect(glob(storage_path("app/public/products-webp/*.webp")) ?: [])
        ->map(fn($f) => pathinfo($f, PATHINFO_FILENAME))
        ->flip()
        ->all(),
]])
<div class="toast" id="toast" role="status" aria-live="polite" @unless(request()->routeIs('customer-menu.cart')) data-cart-url="{{ route('customer-menu.cart', $location->code) }}" @endunless></div>


{{-- TISH-LIVE-AVAILABILITY-V1 --}}
<script src="{{ asset('assets/js/customer-menu/live-product-availability-v1.js') }}?v=4" defer></script>

@include('customer-menu.partials.visitor-push')
