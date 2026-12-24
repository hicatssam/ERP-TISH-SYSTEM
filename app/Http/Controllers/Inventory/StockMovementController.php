<?php

namespace App\Http\Controllers\Inventory;

use App\Enums\MovementReason;
use App\Http\Controllers\Controller;
use App\Models\Location;
use App\Models\Order;
use App\Models\Product;
use App\Models\StockMovement;
use App\Support\BusinessTime;
use Illuminate\Http\Request;
use Illuminate\Validation\Rule;
use Illuminate\View\View;

class StockMovementController extends Controller
{
    /** The questions people ask, each covering the old and the current reasons. */
    private const GROUPS = [
        'sale' => ['بيع', [MovementReason::Order, MovementReason::OrderSale]],
        'receipt' => ['استلام', [MovementReason::PurchaseReceipt, MovementReason::StockReceived, MovementReason::StockRequestReceipt]],
        'waste' => ['هدر وتلف', [MovementReason::Waste, MovementReason::Damaged, MovementReason::Damage, MovementReason::Expired, MovementReason::InternalUse]],
        'count' => ['جرد وتعديل', [MovementReason::StockCountAdjustment, MovementReason::OpeningStock, MovementReason::ManualAdjustment,
            MovementReason::AdjustmentIn, MovementReason::AdjustmentOut, MovementReason::Correction]],
        'back' => ['إلغاء ومردود', [MovementReason::OrderCancellation, MovementReason::SaleReturn, MovementReason::Return, MovementReason::PurchaseReturn]],
    ];

    public function index(Request $request): View
    {
        $user = $request->user();
        $locations = $user->isAdmin() ? Location::active()->orderBy('name')->get() : collect([$user->primaryLocation()])->filter();
        $filters = $request->validate([
            'q' => ['nullable', 'string', 'max:150'],
            'product_id' => ['nullable', 'integer'],
            'location_id' => ['nullable', 'integer'],
            'group' => ['nullable', Rule::in(array_keys(self::GROUPS))],
            'reason' => ['nullable', Rule::enum(MovementReason::class)],
            'date_from' => ['nullable', 'date_format:Y-m-d'],
            'date_to' => ['nullable', 'date_format:Y-m-d'],
        ]);
        $search = trim($filters['q'] ?? '');

        $movements = StockMovement::query()->with(['location', 'product', 'creator'])
            ->whereIn('location_id', $locations->pluck('id'))
            ->when($filters['location_id'] ?? null, fn ($query, $id) => $query->where('location_id', $id))
            ->when($filters['product_id'] ?? null, fn ($query, $id) => $query->where('product_id', $id))
            ->when($search !== '', fn ($query) => $query->whereIn('product_id', Product::withTrashed()->select('id')
                ->where(fn ($product) => $product->where('name_ar', 'like', "%{$search}%")->orWhere('name', 'like', "%{$search}%")
                    ->orWhere('sku', 'like', "%{$search}%")->orWhere('barcode', $search))))
            ->when($filters['group'] ?? null, fn ($query, $group) => $query->whereIn('reason', self::GROUPS[$group][1]))
            ->when($filters['reason'] ?? null, fn ($query, $reason) => $query->where('reason', $reason))
            // A day is the restaurant's day, not the server's.
            ->when($filters['date_from'] ?? null, fn ($query, $day) => $query->where('created_at', '>=', BusinessTime::dayBounds($day)[0]))
            ->when($filters['date_to'] ?? null, fn ($query, $day) => $query->where('created_at', '<', BusinessTime::dayBounds($day)[1]))
            ->latest('created_at')->latest('id')->simplePaginate(50)->withQueryString();

        return view('inventory.movements', [
            'movements' => $movements,
            'locations' => $locations,
            'filters' => $filters,
            'groups' => array_map(fn (array $group): string => $group[0], self::GROUPS),
            'product' => isset($filters['product_id']) ? Product::withTrashed()->find($filters['product_id']) : null,
            'orders' => Order::query()->whereIn('id', $movements->where('reference_type', 'orders')->pluck('reference_id')->unique())
                ->pluck('order_number', 'id'),
        ]);
    }
}
