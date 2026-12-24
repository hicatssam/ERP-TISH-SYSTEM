<?php

namespace App\Http\Controllers\Inventory;

use App\Http\Controllers\Controller;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;
use Illuminate\View\View;
use App\Services\Inventory\InventoryService;
use Illuminate\Validation\ValidationException;

class OpeningStockController extends Controller
{
    public function index(Request $request): View
    {
        $user = $request->user();
        // A branch user only ever sees the branch they belong to.
        $locationId = $user->isAdmin()
            ? $request->integer('location_id')
            : (int) $user->primaryLocation()?->id;
        abort_unless($user->isAdmin() || $locationId > 0, 403);
        $q = trim((string) $request->input('q', ''));
        $dateFrom = (string) $request->input('date_from', '');
        $dateTo = (string) $request->input('date_to', '');

        $baseQuery = DB::table('stock_movements as sm')
            ->join('products as p', 'p.id', '=', 'sm.product_id')
            ->join('locations as l', 'l.id', '=', 'sm.location_id')
            ->leftJoin('inventory_batches as ib', 'ib.id', '=', 'sm.inventory_batch_id')
            ->where('sm.reason', 'opening_stock')
            ->when($locationId > 0, fn ($query) => $query->where('sm.location_id', $locationId))
            ->when($dateFrom !== '', fn ($query) => $query->whereDate('sm.created_at', '>=', $dateFrom))
            ->when($dateTo !== '', fn ($query) => $query->whereDate('sm.created_at', '<=', $dateTo))
            ->when($q !== '', function ($query) use ($q) {
                $query->where(function ($sub) use ($q) {
                    $sub->where('p.name', 'like', "%{$q}%")
                        ->orWhere('p.name_ar', 'like', "%{$q}%")
                        ->orWhere('p.sku', 'like', "%{$q}%")
                        ->orWhere('ib.batch_number', 'like', "%{$q}%")
                        ->orWhere('sm.idempotency_key', 'like', "%{$q}%");
                });
            });

        $stats = (clone $baseQuery)
            ->selectRaw('COUNT(*) as movements_count')
            ->selectRaw('COALESCE(SUM(sm.quantity), 0) as total_qty')
            ->selectRaw('COALESCE(SUM(COALESCE(sm.base_total_cost, sm.total_cost, 0)), 0) as total_cost')
            ->selectRaw('COUNT(DISTINCT sm.inventory_batch_id) as batches_count')
            ->first();

        $expiredBatchesCount = DB::table('inventory_batches as ib')
            ->whereExists(function ($query) {
                $query->selectRaw('1')
                    ->from('stock_movements as osm')
                    ->whereColumn('osm.inventory_batch_id', 'ib.id')
                    ->where('osm.reason', 'opening_stock');
            })
            ->whereNotNull('ib.expiry_date')
            ->whereDate('ib.expiry_date', '<', now()->toDateString())
            ->where('ib.available_quantity', '>', 0)
            ->when($locationId > 0, fn ($query) => $query->where('ib.location_id', $locationId))
            ->count();

        $movements = (clone $baseQuery)
            ->select([
                'sm.id',
                'sm.location_id',
                'sm.product_id',
                'sm.quantity',
                'sm.balance_before',
                'sm.balance_after',
                'sm.unit_cost',
                'sm.base_unit_cost',
                'sm.total_cost',
                'sm.base_total_cost',
                'sm.note',
                'sm.idempotency_key',
                'sm.created_at',
                'sm.inventory_batch_id',
                'l.name as location_name',
                'p.name as product_name',
                'p.name_ar as product_name_ar',
                'p.sku as product_sku',
                'p.unit as product_unit',
                'ib.batch_number',
                'ib.manufacturing_date',
                'ib.expiry_date',
                'ib.available_quantity',
            ])
            ->orderByDesc('sm.id')
            ->paginate(25)
            ->withQueryString();

        $locations = DB::table('locations')
            ->when(! $user->isAdmin(), fn ($query) => $query->where('id', $locationId))
            ->orderBy('name')->get(['id', 'name']);

        return view('inventory.opening-stock.index', [
            'movements' => $movements,
            'locations' => $locations,
            'stats' => $stats,
            'expiredBatchesCount' => $expiredBatchesCount,
            'filters' => [
                'location_id' => $locationId,
                'q' => $q,
                'date_from' => $dateFrom,
                'date_to' => $dateTo,
            ],
        ]);
    }
    public function create(): View|RedirectResponse
    {
        // This form can only save drafts. The entry page also posts them.
        if (auth()->user()->can('inventory.count')) {
            return redirect()->route('inventory.entry');
        }

        $locations = DB::table('locations')->orderBy('name')->get(['id', 'name']);
        $products = DB::table('products')
            ->whereNull('deleted_at')
            ->orderByRaw("COALESCE(NULLIF(name_ar, ''), name) ASC")
            ->where('is_active', true)
            ->get([
                'id', 'name', 'name_ar', 'sku', 'unit',
                'is_active', 'tracks_batch', 'tracks_expiry'
            ]);

        $defaultCurrencyId = (int) (DB::table('currencies')
            ->where('code', 'ILS')
            ->value('id') ?? 1);

        return view('inventory.opening-stock.create', [
            'locations' => $locations,
            'products' => $products,
            'defaultCurrencyId' => $defaultCurrencyId,
            'openingToken' => (string) Str::uuid(),
        ]);
    }


    // TISH-INVENTORY-V1
    public function store(
        Request $request,
        InventoryService $inventoryService
    ): RedirectResponse {
        abort(403, 'الترحيل المباشر معطل مؤقتاً. احفظ كمسودة.');

        $validated = $request->validate([
            'location_id' => [
                'required','integer','exists:locations,id'
            ],
            'opening_token' => ['required','uuid'],
            'opening_date' => [
                'required','date_format:Y-m-d',
                'before_or_equal:today'
            ],
            'exchange_rate' => [
                'nullable','numeric','in:1'
            ],
            'note' => ['nullable','string','max:1000'],
            'items' => ['required','array','min:1','max:100'],
            'items.*.product_id' => [
                'required','integer','exists:products,id'
            ],
            'items.*.quantity' => [
                'required','numeric','min:0.001',
                'max:999999','decimal:0,3'
            ],
            'items.*.unit_cost' => [
                'required','numeric','min:0',
                'max:999999','decimal:0,4'
            ],
            'items.*.batch_number' => [
                'nullable','string','max:100'
            ],
            'items.*.manufacturing_date' => [
                'nullable','date_format:Y-m-d',
                'before_or_equal:today'
            ],
            'items.*.expiry_date' => [
                'nullable','date_format:Y-m-d',
                'after_or_equal:today'
            ],
        ]);

        $userId = (int) $request->user()?->id;
        abort_unless($userId > 0, 403);

        $locationId = (int) $validated['location_id'];

        $actor = $request->user();

        abort_unless(
            $actor && (
                $actor->isAdmin() ||
                $locationId === (int) $actor->primaryLocation()?->id
            ),
            403
        );

        $currencyId = DB::table('currencies')
            ->where('code', 'ILS')->value('id');

        if (!$currencyId) {
            throw ValidationException::withMessages([
                'currency' => 'عملة الشيكل غير معرفة.'
            ]);
        }

        $batchRef = 'OPEN-V1-' . $validated['opening_token'];

        DB::transaction(function () use (
            $validated, $inventoryService, $userId,
            $locationId, $currencyId, $batchRef
        ) {
            // Serialize opening-stock submissions per location.
            DB::table('locations')
                ->where('id', $locationId)
                ->lockForUpdate()
                ->first();

            $prefix = "opening_stock:{$batchRef}:";

            if (DB::table('stock_movements')
                ->where('idempotency_key', 'like', $prefix . '%')
                ->exists()) {
                throw ValidationException::withMessages([
                    'items' => 'تم تسجيل هذا النموذج سابقاً.'
                ]);
            }

            foreach ($validated['items'] as $idx => $row) {
                $productId = (int) $row['product_id'];
                $qty = round((float) $row['quantity'], 3);
                $cost = round((float) $row['unit_cost'], 4);

                $product = DB::table('products')
                    ->where('id', $productId)
                    ->whereNull('deleted_at')
                    ->where('is_active', true)
                    ->first();

                if (!$product) {
                    throw ValidationException::withMessages([
                        "items.$idx.product_id" =>
                            'المنتج غير متاح أو غير نشط.'
                    ]);
                }

                $tracked = (bool) (
                    $product->tracks_batch ||
                    $product->tracks_expiry
                );

                $batchNumber = trim(
                    (string) ($row['batch_number'] ?? '')
                );

                $mfg = $row['manufacturing_date'] ?? null;
                $expiry = $row['expiry_date'] ?? null;

                if ($product->tracks_expiry && !$expiry) {
                    throw ValidationException::withMessages([
                        "items.$idx.expiry_date" =>
                            'تاريخ الانتهاء إلزامي لهذا المنتج.'
                    ]);
                }

                if ($mfg && $expiry && $expiry < $mfg) {
                    throw ValidationException::withMessages([
                        "items.$idx.expiry_date" =>
                            'الانتهاء يسبق تاريخ الإنتاج.'
                    ]);
                }

                if ($mfg && $mfg > $validated['opening_date']) {
                    throw ValidationException::withMessages([
                        "items.$idx.manufacturing_date" =>
                            'الإنتاج أحدث من التاريخ الافتتاحي.'
                    ]);
                }

                $batchId = null;

                if ($tracked) {
                    $inv = DB::table('inventories')
                        ->where('location_id', $locationId)
                        ->where('product_id', $productId)
                        ->lockForUpdate()
                        ->first();

                    $existingQty = (float) ($inv->quantity ?? 0);

                    $batchQty = (float) DB::table('inventory_batches')
                        ->where('location_id', $locationId)
                        ->where('product_id', $productId)
                        ->sum('available_quantity');

                    if (abs($existingQty - $batchQty) > 0.0005
                        || $existingQty < 0) {
                        throw ValidationException::withMessages([
                            "items.$idx.quantity" =>
                                'رصيد الدفعات يحتاج إلى تسوية أولاً.'
                        ]);
                    }

                    $batchId = DB::table('inventory_batches')
                        ->insertGetId([
                            'goods_receipt_item_id' => null,
                            'product_id' => $productId,
                            'location_id' => $locationId,
                            'batch_number' => $batchNumber
                                ?: $batchRef . '-' . $idx,
                            'manufacturing_date' => $mfg,
                            'expiry_date' => $expiry,
                            'received_quantity' => $qty,
                            'available_quantity' => $qty,
                            'unit_cost' => $cost,
                            'base_unit_cost' => $cost,
                            'currency_id' => $currencyId,
                            'created_at' => now(),
                            'updated_at' => now(),
                        ]);
                } elseif ($batchNumber || $mfg || $expiry) {
                    throw ValidationException::withMessages([
                        "items.$idx.batch_number" =>
                            'المنتج لا يتتبع الدفعات أو الصلاحية.'
                    ]);
                }

                $note = trim(
                    (string) ($validated['note'] ?? '')
                );

                $note .= ' | تاريخ الرصيد: '
                    . $validated['opening_date'];

                $inventoryService->increase(
                    locationId: $locationId,
                    productId: $productId,
                    quantity: $qty,
                    reason: 'opening_stock',
                    userId: $userId,
                    referenceType: 'opening_stock',
                    referenceId: $batchId,
                    unitCost: number_format($cost, 4, '.', ''),
                    currencyId: (int) $currencyId,
                    exchangeRate: '1',
                    inventoryBatchId: $batchId,
                    idempotencyKey: $prefix
                        . $locationId . ':' . $productId . ':' . $idx,
                    note: $note,
                );
            }
        });

        return redirect()
            ->route('inventory.opening-stock.index')
            ->with('success', 'تم تسجيل المخزون الافتتاحي بنجاح.');
    }
}
