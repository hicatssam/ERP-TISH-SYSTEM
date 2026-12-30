<?php

namespace App\Http\Controllers\Restaurant;

use App\Http\Controllers\Controller;
use App\Models\RestaurantMenuItem;
use App\Services\Restaurant\RestaurantContextService;
use App\Support\BusinessTime;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;

class TakeawayDailyReportController extends Controller
{
    public function __construct(
        private readonly RestaurantContextService $context,
    ) {
    }

    public function index(Request $request)
    {
        return view('restaurant.takeaway-report.index', $this->reportData($request));
    }

    public function reportData(Request $request): array
    {
        $location = $this->context->resolveLocation(
            $request->user(),
            $request->integer('location_id') ?: null
        );

        $locations = $this->context->selectableLocations($request->user());

        $date = $request->input('date', BusinessTime::today());

        validator(
            ['date' => $date],
            ['date' => ['required', 'date_format:Y-m-d', 'before_or_equal:'.BusinessTime::today()]]
        )->validate();

        [$start, $end] = BusinessTime::dayBounds($date);

        /*
         * Accounting rule:
         * 1) Keep configured Take Away menu items visible even with zero sales.
         * 2) Automatically include every product actually sold through a
         *    Take Away order for the selected branch/day, even if the menu
         *    flag was not configured yet.
         */
        $configuredMenuItems = RestaurantMenuItem::query()
            ->forLocation($location->id)
            ->where('is_takeaway_item', true)
            ->with([
                'product:id,name,name_ar,sku,base_selling_price',
                'product.locationProducts' => fn ($query) =>
                    $query->where('location_id', $location->id),
            ])
            ->orderBy('sort_order')
            ->orderBy('id')
            ->get();

        $sales = DB::table('order_items')
            ->join('orders', 'orders.id', '=', 'order_items.order_id')
            ->leftJoin('products', 'products.id', '=', 'order_items.product_id')
            ->where('orders.location_id', $location->id)
            ->whereNull('orders.deleted_at')
            ->where('orders.restaurant_service_type', 'takeaway')
            ->whereIn('orders.status', ['confirmed', 'completed'])
            ->where(function ($query) use ($start, $end): void {
                $query
                    ->where(function ($confirmed) use ($start, $end): void {
                        $confirmed
                            ->whereNotNull('orders.confirmed_at')
                            ->where('orders.confirmed_at', '>=', $start)
                            ->where('orders.confirmed_at', '<', $end);
                    })
                    ->orWhere(function ($legacy) use ($start, $end): void {
                        $legacy
                            ->whereNull('orders.confirmed_at')
                            ->where('orders.created_at', '>=', $start)
                            ->where('orders.created_at', '<', $end);
                    });
            })
            ;
        $ordersCount = (clone $sales)->distinct()->count('orders.id');
        $sales = $sales->groupBy(
                'order_items.product_id',
                'products.name',
                'products.name_ar',
                'products.sku',
                'products.base_selling_price'
            )
            ->selectRaw('
                order_items.product_id,
                MAX(products.name) as product_name,
                MAX(products.name_ar) as product_name_ar,
                MAX(products.sku) as sku,
                MAX(products.base_selling_price) as base_selling_price,
                SUM(order_items.quantity) as sold_quantity,
                SUM(CASE WHEN orders.subtotal > 0 THEN order_items.line_total * 1.0 * orders.total_amount / orders.subtotal ELSE 0 END) as sales_total,
                COUNT(DISTINCT order_items.order_id) as orders_count
            ')
            ->get()
            ->keyBy('product_id');

        $configuredByProduct = $configuredMenuItems
            ->keyBy('product_id');

        $productIds = $configuredMenuItems
            ->pluck('product_id')
            ->merge($sales->keys())
            ->filter()
            ->map(fn ($id) => (int) $id)
            ->unique()
            ->values();

        $locationPrices = $productIds->isEmpty()
            ? collect()
            : DB::table('location_products')
                ->where('location_id', $location->id)
                ->whereIn('product_id', $productIds)
                ->pluck('local_selling_price', 'product_id');

        $rows = $productIds->map(function (int $productId) use (
            $configuredByProduct,
            $sales,
            $locationPrices
        ): array {
            $menuItem = $configuredByProduct->get($productId);
            $sale = $sales->get($productId);

            $name = $menuItem?->displayName()
                ?: ($sale?->product_name_ar ?: $sale?->product_name)
                ?: 'منتج Take Away';

            return [
                'menu_item' => $menuItem,
                'product' => $menuItem?->product,
                'name' => $name,
                'sku' => $menuItem?->product?->sku ?: ($sale?->sku ?? null),
                'unit_price' => (float) (
                    $locationPrices->get($productId)
                    ?? $menuItem?->product?->base_selling_price
                    ?? $sale?->base_selling_price
                    ?? 0
                ),
                'sold_quantity' => (float) ($sale?->sold_quantity ?? 0),
                'sales_total' => (float) ($sale?->sales_total ?? 0),
                'orders_count' => (int) ($sale?->orders_count ?? 0),
                'auto_included' => $menuItem === null && $sale !== null,
            ];
        })->sortByDesc(function (array $row): array {
            return [
                $row['sold_quantity'] > 0 ? 1 : 0,
                $row['sold_quantity'],
            ];
        })->values();

        $totals = [
            'products' => $rows->count(),
            'sold_quantity' => $rows->sum('sold_quantity'),
            'sales_total' => $rows->sum('sales_total'),
            'orders_count' => $ordersCount,
        ];

        return compact(
            'location',
            'locations',
            'date',
            'rows',
            'totals',
        );
    }
}
