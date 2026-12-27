<?php

namespace App\Http\Controllers\Customer;

use App\Http\Controllers\Concerns\ResolvesCustomerMenuBranding;
use App\Http\Controllers\Controller;
use App\Models\Location;
use App\Models\Order;
use App\Models\OrderItem;
use App\Support\MenuSuggestions;
use App\Support\TishLinkedProductsV5087;
use Illuminate\Http\Request;
use Illuminate\Support\Collection;
use Illuminate\View\View;

/**
 * The cart has no server-side storage on the public menu (no customer
 * login), so this controller only needs to hand the branded shell plus
 * the live product catalog to the page — the cart contents themselves
 * live in the browser's localStorage under `dahab_cart_{location_code}`,
 * exactly like the main menu page and the checkout page.
 */
class CartController extends Controller
{
    use ResolvesCustomerMenuBranding;

    public function index(Request $request, Location $location): View
    {
        abort_unless((bool) $location->is_active && $location->isBranch(), 404);
        $menuItems = $this->menuItemsFor($location);

        return view('customer-menu.cart.cart', [
            'location' => $location,
            'menuItems' => $menuItems,
            'again' => $this->earlierOrder($request, $location),
            'suggest' => $this->suggestions($menuItems),
            'branding' => $this->branding($location),
            'theme' => $this->theme(),
        ]);
    }

    /**
     * What an earlier order held, to be put in the basket again. Only its secret
     * link opens it, and only the choices are sent: names and prices come from
     * today's menu.
     */
    private function earlierOrder(Request $request, Location $location): ?array
    {
        $token = $request->query('again');
        if (! is_string($token) || ! preg_match('/^[A-Za-z0-9_-]{20,80}$/D', $token)) return null;

        return Order::query()->where('order_source', 'customer_menu')->where('location_id', $location->id)
            ->where('public_token', $token)->with('items.modifiers')->first()
            ?->items->filter(fn (OrderItem $item): bool => (bool) $item->product_id)->map(fn (OrderItem $item): array => [
                'id' => (int) $item->product_id,
                'name' => (string) $item->product_name,
                'quantity' => max(1, min(50, (int) $item->quantity)),
                'options' => [
                    'variantId' => $item->product_variant_id ? (int) $item->product_variant_id : null,
                    'modifiers' => $item->modifiers->map(fn ($modifier): array => [
                        'modifier_id' => (int) $modifier->modifier_id, 'quantity' => (int) $modifier->quantity,
                    ])->values()->all(),
                ],
            ])->values()->all();
    }

    /** The manager's rules for what goes with each item, and what was taken off it. */
    private function suggestions(Collection $menuItems): array
    {
        return [
            'sections' => (object) MenuSuggestions::forItems($menuItems),
            'withheld' => (object) TishLinkedProductsV5087::withheld($menuItems->pluck('product_id')->map(fn ($id): int => (int) $id)->unique()->all()),
        ];
    }
}
