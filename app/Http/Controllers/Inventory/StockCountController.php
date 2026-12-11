<?php

namespace App\Http\Controllers\Inventory;

use App\Enums\StockCountStatus;
use App\Http\Controllers\Controller;
use App\Http\Requests\Inventory\StoreStockCountRequest;
use App\Http\Requests\Inventory\UpdateStockCountRequest;
use App\Models\Inventory;
use App\Models\Product;
use App\Models\Location;
use App\Models\LocationProduct;
use App\Models\StockCount;
use App\Models\StockCountItem;
use App\Services\ActivityLogger;
use App\Services\Inventory\InventoryService;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;
use Illuminate\View\View;

class StockCountController extends Controller
{
    public function __construct(private readonly InventoryService $inventory)
    {
    }

    public function index(): View
    {
        $user = Auth::user();
        $this->authorize('viewAny', StockCount::class);
        $query = StockCount::query()->with(['location', 'creator']);

        if (! $user->isAdmin()) {
            $query->where('location_id', $user->primaryLocation()?->id);
        }

        return view('inventory.stock-counts.index', ['stockCounts' => $query->latest()->paginate(20)]);
    }

    public function create(): View
    {
        $this->authorize('create', StockCount::class);
        $user = Auth::user();
        $locations = $user->isAdmin()
            ? Location::query()->active()->orderBy('name')->get()
            : collect([$user->primaryLocation()])->filter();

        return view('inventory.stock-counts.create', compact('locations'));
    }

    public function store(StoreStockCountRequest $request): RedirectResponse
    {
        $this->authorize('create', StockCount::class);
        $user = $request->user();
        $locationId = $request->integer('location_id');
        abort_unless($user->isAdmin() || $user->primaryLocation()?->id === $locationId, 403);

        $stockCount = DB::transaction(function () use ($request, $user, $locationId) {
            $stockCount = StockCount::query()->create([
                'location_id' => $locationId,
                'status' => StockCountStatus::InProgress,
                'created_by' => $user->id,
                'notes' => $request->validated('notes'),
            ]);

            $inventories = Inventory::query()
                ->where('location_id', $locationId)
                ->get()
                ->keyBy('product_id');
            $productIds = LocationProduct::query()
                ->where('location_id', $locationId)
                ->pluck('product_id')
                ->merge($inventories->keys())
                ->unique()
                ->values();

            foreach ($productIds as $productId) {
                $stockCount->items()->create([
                    'product_id' => $productId,
                    'system_quantity' => $inventories->get($productId)?->quantity ?? 0,
                ]);
            }

            ActivityLogger::log(
                userId: $user->id,
                action: 'stock_count.created',
                module: 'inventory',
                recordType: 'stock_counts',
                recordId: $stockCount->id,
                oldValues: null,
                newValues: ['location_id' => $stockCount->location_id, 'status' => StockCountStatus::InProgress->value],
                metadata: ['items_prepopulated' => $productIds->count()],
            );

            return $stockCount;
        });

        return redirect()->route('stock-counts.show', $stockCount)
            ->with('success', 'تم بدء جرد المخزون.');
    }

    public function show(StockCount $stockCount): View
    {
        $this->authorize('view', $stockCount);

        $stockCount->load([
            'location', 'items.product.category',
            'creator', 'approvedBy',
        ]);

        $batchReview = DB::table('inventory_batches')
            ->where('location_id', $stockCount->location_id)
            ->whereIn('product_id', $stockCount->items->pluck('product_id'))
            ->where('available_quantity', '>', 0)
            ->orderBy('expiry_date')
            ->get()
            ->groupBy('product_id');

        return view('inventory.stock-counts.show', [
            'stockCount' => $stockCount,
            'batchReview' => $batchReview,
        ]);
    }

    public function edit(StockCount $stockCount): View|RedirectResponse
    {
        $this->authorize('update', $stockCount);

        if ($this->statusValue($stockCount) !== StockCountStatus::InProgress->value) {
            return back()->with('error', 'لا يمكن تعديل هذا الجرد.');
        }

        return view('inventory.stock-counts.edit', [
            'stockCount' => $stockCount->load(['location', 'items.product']),
        ]);
    }

    public function update(UpdateStockCountRequest $request, StockCount $stockCount): RedirectResponse
    {
        $this->authorize('update', $stockCount);

        if ($this->statusValue($stockCount) !== StockCountStatus::InProgress->value) {
            return back()->with('error', 'لا يمكن تعديل هذا الجرد.');
        }


        // TISH-STOCK-COUNT-CENTER-V17

        if ($request->has('add_count_product_id')) {

            $this->authorize('update', $stockCount);

            $data = $request->validate([
                'add_count_product_id' =>
                    ['required','integer','min:1'],

                'add_count_actual_quantity' =>
                    ['required','numeric','min:0','max:999999999'],
            ]);

            DB::transaction(function () use ($stockCount,$data) {

                $count = StockCount::query()
                    ->lockForUpdate()
                    ->findOrFail($stockCount->id);

                if ($this->statusValue($count) !== 'in_progress') {

                    throw ValidationException::withMessages([
                        'product'=>'لا يمكن إضافة مواد إلى جرد مغلق.',
                    ]);
                }

                $product = Product::query()
                    ->findOrFail(
                        (int)$data['add_count_product_id']
                    );

                $linked = DB::table('location_products')
                    ->where('location_id',$count->location_id)
                    ->where('product_id',$product->id)
                    ->exists();

                $inventory = Inventory::query()
                    ->where('location_id',$count->location_id)
                    ->where('product_id',$product->id)
                    ->lockForUpdate()
                    ->first();

                if (!$linked && !$inventory) {

                    throw ValidationException::withMessages([
                        'product'=>'المادة غير مرتبطة بهذا الموقع.',
                    ]);
                }

                if ($count->items()
                    ->where('product_id',$product->id)
                    ->exists()) {

                    throw ValidationException::withMessages([
                        'product'=>'المادة موجودة بالفعل في مستند الجرد.',
                    ]);
                }

                $actual = round(
                    (float)$data['add_count_actual_quantity'],3
                );

                if ($product->unit === 'piece' &&
                    abs($actual-round($actual))>0.00001) {

                    throw ValidationException::withMessages([
                        'product'=>'عدد القطع يجب أن يكون عدداً صحيحاً.',
                    ]);
                }

                $count->items()->create([
                    'product_id'=>$product->id,
                    'system_quantity'=>
                        (float)($inventory?->quantity ?? 0),
                    'actual_quantity'=>$actual,
                    'note'=>'إضافة مادة من مركز الجرد',
                ]);
            });

            return redirect()
                ->route('stock-counts.show',$stockCount)
                ->with('success','تمت إضافة المادة إلى مسودة الجرد.');
        }

        // TISH-SUPPLY-COST-V2.2.1
        
        // TISH-STOCK-COUNT-BULK-V18
        if ($request->has('supply_costs')) {

            $this->authorize('update', $stockCount);

            $validated = $request->validate([
                'supply_costs' => ['required','array','max:250'],
                'supply_costs.*' => [
                    'nullable','numeric','gt:0',
                    'max:999999999','decimal:0,4',
                ],
            ]);

            $costs = array_filter(
                $validated['supply_costs'],
                fn ($value) => $value !== null && $value !== ''
            );

            if (!$costs) {
                throw ValidationException::withMessages([
                    'supply_costs' => 'أدخل تكلفة مادة واحدة على الأقل.',
                ]);
            }

            DB::transaction(function () use (
                $costs, $request, $stockCount
            ) {

                $count = StockCount::query()
                    ->lockForUpdate()
                    ->findOrFail($stockCount->id);

                $this->authorize('update', $count);

                foreach ($costs as $itemId => $cost) {

                    if (!ctype_digit((string)$itemId) ||
                        (int)$itemId < 1) {

                        throw ValidationException::withMessages([
                            'supply_costs' => 'معرف المادة غير صحيح.',
                        ]);
                    }

                    $item = StockCountItem::query()
                        ->where('stock_count_id', $count->id)
                        ->findOrFail((int)$itemId);

                    $single = $request->duplicate(null, [
                        'supply_item_id' => $item->id,
                        'supply_unit_cost' => $cost,
                    ]);

                    $single->setUserResolver(
                        $request->getUserResolver()
                    );

                    try {
                        $this->saveSupplyCost(
                            $single, $count, true
                        );
                    } catch (ValidationException $e) {

                        throw ValidationException::withMessages([
                            'supply_costs' =>
                                'المادة رقم '.$item->product_id.
                                ': '.implode('، ', $e->validator
                                    ->errors()->all()),
                        ]);
                    }
                }
            });

            return redirect()
                ->route('stock-counts.show', $stockCount)
                ->with(
                    'success',
                    'تم حفظ تكاليف '.count($costs).
                    ' مادة. يمكنك الآن تحديد المواد واعتمادها.'
                );
        }

        if ($request->has('supply_item_id')) {
            return $this->saveSupplyCost($request, $stockCount);
        }

        if ($request->has('batch_item_id')) {
            return $this->saveBatchReview($request, $stockCount);
        }

        DB::transaction(function () use ($request, $stockCount) {

            $stockCount = StockCount::query()
                ->lockForUpdate()
                ->findOrFail($stockCount->id);

            if ($this->statusValue($stockCount)
                !== StockCountStatus::InProgress->value) {
                throw ValidationException::withMessages([
                    'status' => 'الجرد غير قابل للتعديل.',
                ]);
            }

            foreach ($request->validated('items', []) as $itemId => $data) {
                StockCountItem::query()
                    ->whereKey($itemId)
                    ->where('stock_count_id', $stockCount->id)
                    ->update(['actual_quantity' => array_key_exists(
                        'actual_quantity', $data
                    )
                        ? $data['actual_quantity']
                        : ($data['counted_quantity'] ?? null)]);
            }
        });

        return back()->with('success', 'تم حفظ الكميات الفعلية.');
    }

    public function approve(Request $request, StockCount $stockCount): RedirectResponse
    {
        $this->authorize('approve', $stockCount);

        // TISH-INVENTORY-V3
        if ($request->has('partial_items')) {
            return $this->approveSelectedItems(
                $request,
                $stockCount
            );
        }


        DB::transaction(function () use ($stockCount, $request) {
            $stockCount = StockCount::query()->with('items')->lockForUpdate()->findOrFail($stockCount->id);
            if ($this->statusValue($stockCount) !== StockCountStatus::InProgress->value) {
                throw ValidationException::withMessages([
                    'status' => 'لا يمكن اعتماد هذا الجرد.',
                ]);
            }


            if ($stockCount->items->isEmpty()) {
                throw ValidationException::withMessages([
                    'items' => 'مستند الجرد لا يحتوي على أصناف.',
                ]);
            }

            if ($stockCount->items->contains(fn (StockCountItem $item): bool => $item->actual_quantity === null)) {
                throw ValidationException::withMessages([
                    'items' => 'أدخل الكمية الفعلية لكل الأصناف قبل اعتماد الجرد.',
                ]);
            }

            // Lock the current balances before comparing them to the count snapshot.
            // Any movement after the snapshot requires a fresh physical count.
            $currentBalances = Inventory::query()
                ->where('location_id', $stockCount->location_id)
                ->whereIn('product_id', $stockCount->items->pluck('product_id'))
                ->orderBy('product_id')
                ->lockForUpdate()
                ->get()
                ->keyBy('product_id');

            foreach ($stockCount->items as $item) {
                $currentQuantity = (float) ($currentBalances->get($item->product_id)?->quantity ?? 0);
                if (abs($currentQuantity - (float) $item->system_quantity) > 0.0005) {
                    throw ValidationException::withMessages([
                        'items' => 'تغير رصيد أحد الأصناف منذ بدء الجرد. يجب بدء جرد جديد ومطابقة الكميات قبل الاعتماد.',
                    ]);
                }
            }



            // TISH-STOCK-COUNT-APPROVAL-V2.2
            $adjustments = 0;

            foreach ($stockCount->items->sortBy('product_id') as $item) {

                $product = Product::query()
                    ->findOrFail($item->product_id);

                $target = (float)$item->actual_quantity;
                $current = (float)$item->system_quantity;

                if ($target < 0 ||
                    ($product->unit === 'piece' &&
                     floor($target) !== $target)) {
                    throw ValidationException::withMessages([
                        'items' => 'كمية غير صحيحة: '.
                            $product->name_ar,
                    ]);
                }

                if ($product->tracks_batch ||
                    $product->tracks_expiry) {

                    $changed = $this->reconcileCountBatches(
                        $stockCount,
                        $item,
                        $product,
                        (int)$request->user()->id
                    );

                    if ($changed) {
                        $adjustments++;
                    }

                    continue;
                }

                if (abs($target - $current) <= 0.0005) {
                    continue;
                }


                if ($target > $current) {

                    $balance = Inventory::query()
                        ->where('location_id',$stockCount->location_id)
                        ->where('product_id',$product->id)
                        ->lockForUpdate()
                        ->first();

                    $costReview = json_decode(
                        $item->batch_review ?? 'null',
                        true,
                        512,
                        JSON_THROW_ON_ERROR
                    );

                    $cost = (float)($costReview['unit_cost'] ?? 0);

                    $validReview =
                        ($costReview['type'] ?? null)
                            === 'untracked_cost'
                        && (int)($costReview['product_id'] ?? 0)
                            === (int)$product->id
                        && abs(
                            (float)($costReview['actual_quantity'] ?? -1)
                            - $target
                        ) <= 0.0005
                        && abs(
                            (float)($costReview['snapshot_quantity'] ?? -1)
                            - (float)($balance?->quantity ?? 0)
                        ) <= 0.0005
                        && abs(
                            (float)($costReview['snapshot_unit_cost'] ?? -1)
                            - (float)($balance?->unit_cost ?? 0)
                        ) <= 0.00005
                        && ($costReview['snapshot_updated_at'] ?? null)
                            === $balance?->getRawOriginal('updated_at')
                        && $cost > 0;

                    if (!$validReview) {
                        throw ValidationException::withMessages([
                            'items' => 'احفظ تكلفة الزيادة للمادة '.
                                $product->name_ar.
                                ' قبل اعتماد الجرد.',
                        ]);
                    }

                    if ((float)($balance?->reserved_quantity ?? 0) > 0 ||
                        (float)($balance?->damaged_quantity ?? 0) > 0 ||
                        (float)($balance?->in_transit_quantity ?? 0) > 0) {
                        throw ValidationException::withMessages([
                            'items' => 'توجد كميات تحتاج إلى مراجعة: '.
                                $product->name_ar,
                        ]);
                    }

                    if (DB::table('inventory_batches')
                        ->where('location_id',$stockCount->location_id)
                        ->where('product_id',$product->id)
                        ->where('available_quantity','>',0)
                        ->exists()) {
                        throw ValidationException::withMessages([
                            'items' => 'توجد دفعات مرتبطة بمادة غير متتبعة: '.
                                $product->name_ar,
                        ]);
                    }

                    $this->inventory->increase(
                        locationId: $stockCount->location_id,
                        productId: $product->id,
                        quantity: round($target-$current,3),
                        reason:
                            \App\Enums\MovementReason::StockCountAdjustment,
                        userId: $request->user()->id,
                        referenceType: 'stock_counts',
                        referenceId: $stockCount->id,
                        unitCost: number_format($cost,4,'.',''),
                        idempotencyKey:
                            "sc:{$stockCount->id}:{$item->id}:supply-in",
                        movementType:
                            \App\Enums\MovementType::Adjustment,
                        note: 'تسوية زيادة مستلزمات ضمن الجرد',
                    );

                    $finalQuantity = Inventory::query()
                        ->where('location_id',$stockCount->location_id)
                        ->where('product_id',$product->id)
                        ->value('quantity');

                    if (abs(
                        (float)$finalQuantity-$target
                    ) > 0.0005) {
                        throw ValidationException::withMessages([
                            'items' => 'فشل التحقق النهائي من الرصيد.',
                        ]);
                    }

                    $adjustments++;
                    continue;
                }

                $this->inventory->setOnHandQuantity(
                    locationId: $stockCount->location_id,
                    productId: $item->product_id,
                    targetQuantity: $target,
                    userId: $request->user()->id,
                    referenceType: 'stock_counts',
                    referenceId: $stockCount->id,
                    idempotencyKey:
                        "stock-count:{$stockCount->id}:{$item->id}",
                    note: "اعتماد جرد رقم {$stockCount->id}",
                );

                $adjustments++;
            }

            $stockCount->update([
                'status' => StockCountStatus::Approved,
                'approved_by' => $request->user()->id,
                'approved_at' => now(),
            ]);

            ActivityLogger::log(
                userId: $request->user()->id,
                action: 'stock_count.approved',
                module: 'inventory',
                recordType: 'stock_counts',
                recordId: $stockCount->id,
                oldValues: ['status' => StockCountStatus::InProgress->value],
                newValues: ['status' => StockCountStatus::Approved->value],
                metadata: ['location_id' => $stockCount->location_id, 'adjustments_made' => $adjustments],
            );
        });

        return redirect()->route('stock-counts.show', $stockCount)
            ->with('success', 'تم اعتماد الجرد وتسجيل كل فروق المخزون في السجل.');
    }

    public function destroy(StockCount $stockCount): RedirectResponse
    {
        $this->authorize('delete', $stockCount);


        DB::transaction(function () use ($stockCount) {

            $locked = StockCount::query()
                ->lockForUpdate()
                ->findOrFail($stockCount->id);

            $this->authorize('delete',$locked);

            if ($this->statusValue($locked)
                === StockCountStatus::Approved->value) {

                throw ValidationException::withMessages([
                    'status' => 'لا يمكن حذف جرد معتمد.',
                ]);
            }

            $locked->delete();
        });

        return redirect()->route('stock-counts.index')->with('success', 'تم حذف مسودة الجرد.');
    }


    // TISH-BATCH-INPUT-V2.1.1
    private function saveBatchReview(
        Request $request,
        StockCount $stockCount
    ): RedirectResponse {
        $this->authorize('update', $stockCount);

        $data = $request->validate([
            'batch_item_id' => ['required','integer'],

            'existing_batches' => ['nullable','array'],

            'existing_batches.*' => [
                'required','numeric','min:0',
                'max:999999999','decimal:0,3',
            ],

            'new_batches' => [
                'nullable','array','max:20',
            ],

            'new_batches.*' => [
                'array:batch_number,quantity,manufacturing_date,expiry_date,unit_cost',
            ],

            'new_batches.*.batch_number' => [
                'nullable','string','max:100',
            ],

            'new_batches.*.quantity' => [
                'nullable','numeric','gt:0',
                'max:999999999','decimal:0,3',
            ],

            'new_batches.*.manufacturing_date' => [
                'nullable','date_format:Y-m-d',
            ],

            'new_batches.*.expiry_date' => [
                'nullable','date_format:Y-m-d',
            ],

            'new_batches.*.unit_cost' => [
                'nullable','numeric','gt:0',
                'max:999999999','decimal:0,4',
            ],
        ]);

        DB::transaction(function () use (
            $data, $stockCount, $request
        ) {
            $count = StockCount::query()
                ->lockForUpdate()
                ->findOrFail($stockCount->id);

            $fail = static function (string $message): void {
                throw ValidationException::withMessages([
                    'batch_review' => $message,
                ]);
            };

            if ($this->statusValue($count)
                !== StockCountStatus::InProgress->value) {
                $fail('الجرد غير قابل للتعديل.');
            }

            $item = StockCountItem::query()
                ->where('stock_count_id', $count->id)
                ->lockForUpdate()
                ->findOrFail($data['batch_item_id']);

            $product = Product::query()
                ->findOrFail($item->product_id);

            if (!$product->tracks_batch &&
                !$product->tracks_expiry) {
                $fail('المادة لا تتبع الدفعات.');
            }

            if ($item->actual_quantity === null) {
                $fail('أدخل الكمية الفعلية أولاً.');
            }

            $inventory = Inventory::query()
                ->where('location_id', $count->location_id)
                ->where('product_id', $product->id)
                ->lockForUpdate()
                ->first();

            $current = (float)($inventory?->quantity ?? 0);

            if (abs($current -
                (float)$item->system_quantity) > 0.0005) {
                $fail('تغير رصيد المادة منذ بدء الجرد.');
            }

            if ((float)($inventory?->reserved_quantity ?? 0) > 0) {
                $fail('توجد كمية محجوزة لهذه المادة.');
            }

            $batches = DB::table('inventory_batches')
                ->where('location_id', $count->location_id)
                ->where('product_id', $product->id)
                ->where('available_quantity', '>', 0)
                ->orderBy('id')
                ->lockForUpdate()
                ->get()
                ->keyBy('id');

            if (abs(
                (float)$batches->sum('available_quantity')
                - $current
            ) > 0.0005) {
                $fail('الرصيد لا يتطابق مع مجموع الدفعات.');
            }

            $existing = $data['existing_batches'] ?? [];
            $new = $data['new_batches'] ?? [];

            if (count($existing) !== $batches->count()) {
                $fail('تغيرت الدفعات. أعد تحميل الصفحة.');
            }

            $total = 0;
            $savedExisting = [];
            $savedNew = [];
            $references = [];

            foreach ($batches as $batchId => $batch) {

                if (!array_key_exists($batchId, $existing)) {
                    $fail('بيانات الدفعات الحالية غير مكتملة.');
                }

                $qty = (float)$existing[$batchId];

                if ($qty > (float)$batch->available_quantity) {
                    $fail('الزيادة تتطلب تسجيل دفعة جديدة.');
                }

                if ($product->unit === 'piece' &&
                    floor($qty) !== $qty) {
                    $fail('الكمية يجب أن تكون عدداً صحيحاً.');
                }

                $savedExisting[] = [
                    'batch_id' => (int)$batchId,
                    'snapshot_quantity' =>
                        (float)$batch->available_quantity,
                    'snapshot_updated_at' => $batch->updated_at,
                    'batch_number' => $batch->batch_number,
                    'expiry_date' => $batch->expiry_date,
                    'base_unit_cost' => $batch->base_unit_cost,
                    'actual_quantity' => $qty,
                ];

                $total += $qty;
            }

            foreach ($new as $row) {

                if (!collect($row)->contains(
                    fn ($value) =>
                        $value !== null && $value !== ''
                )) {
                    continue;
                }

                $number = trim($row['batch_number'] ?? '');
                $qty = (float)($row['quantity'] ?? 0);
                $cost = (float)($row['unit_cost'] ?? 0);
                $manufactured = $row['manufacturing_date'] ?? null;
                $expiry = $row['expiry_date'] ?? null;

                if ($number === '' || $qty <= 0 || $cost <= 0) {
                    $fail('أدخل رقم الدفعة والكمية والتكلفة.');
                }

                if ($product->tracks_expiry && !$expiry) {
                    $fail('تاريخ الصلاحية مطلوب.');
                }

                if ($manufactured &&
                    $manufactured > today()->toDateString()) {
                    $fail('تاريخ الإنتاج مستقبلي.');
                }

                if ($manufactured && $expiry &&
                    $expiry < $manufactured) {
                    $fail('الصلاحية تسبق تاريخ الإنتاج.');
                }

                if ($product->unit === 'piece' &&
                    floor($qty) !== $qty) {
                    $fail('الكمية يجب أن تكون عدداً صحيحاً.');
                }

                $normalized = mb_strtolower($number);

                if (isset($references[$normalized])) {
                    $fail('رقم الدفعة الجديدة مكرر.');
                }

                if (DB::table('inventory_batches')
                    ->where('location_id', $count->location_id)
                    ->where('product_id', $product->id)
                    ->where('batch_number', $number)
                    ->exists()) {
                    $fail('رقم الدفعة موجود بالفعل.');
                }

                $references[$normalized] = true;

                $savedNew[] = [
                    'batch_number' => $number,
                    'quantity' => $qty,
                    'manufacturing_date' => $manufactured,
                    'expiry_date' => $expiry,
                    'unit_cost' => $cost,
                ];

                $total += $qty;
            }

            if (abs($total -
                (float)$item->actual_quantity) > 0.0005) {
                $fail(
                    'مجموع الدفعات '.$total.
                    ' لا يطابق كمية الجرد '.
                    $item->actual_quantity
                );
            }

            DB::table('stock_count_items')
                ->where('id', $item->id)
                ->update([
                    'batch_review' => json_encode([
                        'product_id' => $product->id,
                        'actual_quantity' =>
                            (float)$item->actual_quantity,
                        'existing_batches' => $savedExisting,
                        'new_batches' => $savedNew,
                        'saved_by' => $request->user()->id,
                        'saved_at' => now()->toDateTimeString(),
                    ], JSON_THROW_ON_ERROR),
                    'updated_at' => now(),
                ]);
        });

        return redirect()
            ->route('stock-counts.show', $stockCount)
            ->with('success', 'تم حفظ مسودة دفعات المادة.');
    }


    private function reconcileCountBatches(
        StockCount $count,
        StockCountItem $item,
        Product $product,
        int $userId
    ): bool {

        $fail = static function (string $message) use ($product): void {
            throw ValidationException::withMessages([
                'items' => ($product->name_ar ?: $product->name)
                    .': '.$message,
            ]);
        };

        $equal = static fn ($a,$b): bool =>
            abs((float)$a - (float)$b) <= 0.0005;

        $locationId = (int)$count->location_id;
        $productId = (int)$product->id;

        $target = (float)$item->actual_quantity;

        $inventory = Inventory::query()
            ->where('location_id',$locationId)
            ->where('product_id',$productId)
            ->lockForUpdate()
            ->first();

        $current = (float)($inventory?->quantity ?? 0);

        if (!$equal($current,$item->system_quantity)) {
            $fail('تغير الرصيد منذ بدء الجرد.');
        }

        $batches = DB::table('inventory_batches')
            ->where('location_id',$locationId)
            ->where('product_id',$productId)
            ->where('available_quantity','>',0)
            ->orderBy('id')
            ->lockForUpdate()
            ->get()
            ->keyBy('id');

        if (!$equal(
            $current,
            $batches->sum('available_quantity')
        )) {
            $fail('الرصيد الدفتري لا يطابق مجموع الدفعات.');
        }

        $review = json_decode(
            $item->batch_review ?? 'null',
            true,
            512,
            JSON_THROW_ON_ERROR
        );

        if (!$review) {

            if ($equal($target,0) &&
                $equal($current,0)) {
                return false;
            }

            $fail('احفظ بيانات تسوية الدفعات أولاً.');
        }

        if ((int)($review['product_id'] ?? 0) !== $productId ||
            !$equal($review['actual_quantity'] ?? -1,$target)) {
            $fail('تغيرت بيانات الجرد. أعد مراجعة الدفعات.');
        }

        if ((float)($inventory?->reserved_quantity ?? 0) > 0 ||
            (float)($inventory?->in_transit_quantity ?? 0) > 0 ||
            (float)($inventory?->damaged_quantity ?? 0) > 0) {
            $fail('توجد كميات محجوزة أو تالفة أو قيد النقل.');
        }

        $existing = collect($review['existing_batches'] ?? []);
        $new = collect($review['new_batches'] ?? []);

        if ($existing->count() !== $batches->count() ||
            $existing->pluck('batch_id')->unique()->count()
                !== $existing->count()) {
            $fail('تغيرت قائمة الدفعات.');
        }

        $total = 0;
        $changed = false;
        $references = [];

        foreach ($existing as $row) {

            $batch = $batches->get((int)$row['batch_id']);

            if (!$batch ||
                !$equal(
                    $batch->available_quantity,
                    $row['snapshot_quantity']
                ) ||
                (string)$batch->updated_at !==
                    (string)$row['snapshot_updated_at'] ||
                $batch->expiry_date !== $row['expiry_date'] ||
                $batch->batch_number !== $row['batch_number'] ||
                (string)$batch->base_unit_cost !==
                    (string)$row['base_unit_cost']) {
                $fail('تغيرت إحدى الدفعات منذ حفظ المراجعة.');
            }

            $qty = (float)$row['actual_quantity'];

            if ($qty < 0 ||
                $qty > (float)$batch->available_quantity ||
                ($product->unit === 'piece' &&
                 floor($qty) !== $qty)) {
                $fail('كمية الدفعة الحالية غير صحيحة.');
            }

            $total += $qty;
        }

        foreach ($new as $row) {

            $qty = (float)($row['quantity'] ?? 0);
            $cost = (float)($row['unit_cost'] ?? 0);
            $number = trim($row['batch_number'] ?? '');
            $expiry = $row['expiry_date'] ?? null;
            $manufactured = $row['manufacturing_date'] ?? null;

            if ($qty <= 0 || $cost <= 0 || $number === '' ||
                ($product->unit === 'piece' &&
                 floor($qty) !== $qty)) {
                $fail('بيانات الدفعة الجديدة غير صحيحة.');
            }

            foreach ([$expiry,$manufactured] as $date) {

                if ($date === null) {
                    continue;
                }

                $parsed = \DateTimeImmutable::createFromFormat(
                    '!Y-m-d',$date
                );

                if (!$parsed ||
                    $parsed->format('Y-m-d') !== $date) {
                    $fail('تاريخ الدفعة غير صحيح.');
                }
            }

            if ($product->tracks_expiry && !$expiry) {
                $fail('تاريخ الصلاحية مطلوب.');
            }

            if ($manufactured &&
                $manufactured > today()->toDateString()) {
                $fail('تاريخ الإنتاج مستقبلي.');
            }

            if ($manufactured && $expiry &&
                $expiry < $manufactured) {
                $fail('تاريخ الصلاحية يسبق الإنتاج.');
            }

            $key = mb_strtolower($number);

            if (isset($references[$key]) ||
                DB::table('inventory_batches')
                    ->where('location_id',$locationId)
                    ->where('product_id',$productId)
                    ->where('batch_number',$number)
                    ->exists()) {
                $fail('رقم الدفعة الجديدة مكرر.');
            }

            $references[$key] = true;
            $total += $qty;
        }

        if (!$equal($total,$target)) {
            $fail('مجموع الدفعات لا يساوي كمية الجرد.');
        }

        // Decrease old batches without deleting their history.

        foreach ($existing as $row) {

            $batchId = (int)$row['batch_id'];
            $batch = $batches->get($batchId);

            $difference = round(
                (float)$batch->available_quantity
                - (float)$row['actual_quantity'],
                3
            );

            if ($difference <= 0) {
                continue;
            }

            $this->inventory->decrease(
                locationId: $locationId,
                productId: $productId,
                quantity: $difference,
                reason: \App\Enums\MovementReason::StockCountAdjustment,
                userId: $userId,
                referenceType: 'stock_counts',
                referenceId: $count->id,
                idempotencyKey:
                    "sc:{$count->id}:{$item->id}:out:{$batchId}",
                movementType: \App\Enums\MovementType::Adjustment,
                note: 'تسوية نقص دفعة ضمن الجرد',
                unitCost: (string)$batch->unit_cost,
                currencyId: $batch->currency_id,
                inventoryBatchId: $batchId,
            );

            DB::table('inventory_batches')
                ->where('id',$batchId)
                ->update([
                    'available_quantity' =>
                        $row['actual_quantity'],
                    'updated_at' => now(),
                ]);

            $changed = true;
        }

        // Record physical opening batches.

        foreach ($new->values() as $index => $row) {

            $qty = (float)$row['quantity'];

            $cost = number_format(
                (float)$row['unit_cost'],4,'.',''
            );

            $batchId = DB::table('inventory_batches')
                ->insertGetId([
                    'product_id' => $productId,
                    'location_id' => $locationId,
                    'batch_number' => $row['batch_number'],
                    'manufacturing_date' =>
                        $row['manufacturing_date'] ?? null,
                    'expiry_date' =>
                        $row['expiry_date'] ?? null,
                    'received_quantity' => $qty,
                    'available_quantity' => $qty,
                    'unit_cost' => $cost,
                    'base_unit_cost' => $cost,
                    'goods_receipt_item_id' => null,
                    'production_batch_id' => null,
                    'currency_id' => null,
                    'created_at' => now(),
                    'updated_at' => now(),
                ]);

            $this->inventory->increase(
                locationId: $locationId,
                productId: $productId,
                quantity: $qty,
                reason: \App\Enums\MovementReason::StockCountAdjustment,
                userId: $userId,
                referenceType: 'stock_counts',
                referenceId: $count->id,
                unitCost: $cost,
                inventoryBatchId: $batchId,
                idempotencyKey:
                    "sc:{$count->id}:{$item->id}:in:{$index}",
                movementType: \App\Enums\MovementType::Adjustment,
                note: 'إضافة دفعة فعلية ضمن اعتماد الجرد',
            );

            $changed = true;
        }

        // Final consistency verification.

        $final = Inventory::query()
            ->where('location_id',$locationId)
            ->where('product_id',$productId)
            ->lockForUpdate()
            ->first();

        $batchTotal = DB::table('inventory_batches')
            ->where('location_id',$locationId)
            ->where('product_id',$productId)
            ->sum('available_quantity');

        if (!$equal($final?->quantity ?? 0,$target) ||
            !$equal($batchTotal,$target)) {
            $fail('فشل التحقق النهائي من الأرصدة.');
        }

        return $changed;
    }


    private function saveSupplyCost(
        Request $request,
        StockCount $stockCount, bool $bulk = false): ?RedirectResponse {

        $this->authorize('update', $stockCount);

        $data = $request->validate([
            'supply_item_id' => ['required','integer'],
            'supply_unit_cost' => [
                'required','numeric','gt:0',
                'max:999999999','decimal:0,4',
            ],
        ]);

        DB::transaction(function () use (
            $data,$stockCount,$request
        ) {

            $count = StockCount::query()
                ->lockForUpdate()
                ->findOrFail($stockCount->id);

            $fail = static function (string $message): void {
                throw ValidationException::withMessages([
                    'supply_cost' => $message,
                ]);
            };

            if ($this->statusValue($count)
                !== StockCountStatus::InProgress->value) {
                $fail('الجرد غير قابل للتعديل.');
            }

            $item = StockCountItem::query()
                ->where('stock_count_id',$count->id)
                ->lockForUpdate()
                ->findOrFail($data['supply_item_id']);

            $product = Product::query()
                ->findOrFail($item->product_id);

            if ($product->tracks_batch ||
                $product->tracks_expiry) {
                $fail('يجب استخدام تسوية الدفعات لهذه المادة.');
            }

            $inventory = Inventory::query()
                ->where('location_id',$count->location_id)
                ->where('product_id',$product->id)
                ->lockForUpdate()
                ->first();

            $current = (float)($inventory?->quantity ?? 0);

            if (abs(
                $current - (float)$item->system_quantity
            ) > 0.0005) {
                $fail('تغير الرصيد منذ بدء الجرد.');
            }

            if ($item->actual_quantity === null ||
                (float)$item->actual_quantity <= $current) {
                $fail('لا توجد زيادة مخزنية تحتاج إلى تكلفة.');
            }

            if ((float)($inventory?->reserved_quantity ?? 0) > 0 ||
                (float)($inventory?->damaged_quantity ?? 0) > 0 ||
                (float)($inventory?->in_transit_quantity ?? 0) > 0) {
                $fail('توجد كميات تحتاج إلى مراجعة.');
            }

            DB::table('stock_count_items')
                ->where('id',$item->id)
                ->update([
                    'batch_review' => json_encode([
                        'type' => 'untracked_cost',
                        'product_id' => $product->id,
                        'actual_quantity' =>
                            (float)$item->actual_quantity,
                        'snapshot_quantity' => $current,
                        'snapshot_unit_cost' =>
                            (float)($inventory?->unit_cost ?? 0),
                        'snapshot_updated_at' =>
                            $inventory?->getRawOriginal('updated_at'),
                        'unit_cost' =>
                            (float)$data['supply_unit_cost'],
                        'saved_by' => $request->user()->id,
                        'saved_at' => now()->toDateTimeString(),
                    ],JSON_THROW_ON_ERROR),
                    'updated_at' => now(),
                ]);

        });

        if ($bulk) { return null; }
        return redirect()
            ->route('stock-counts.show',$stockCount)
            ->with('success','تم حفظ تكلفة الزيادة المخزنية.');
    }


    private function approveSelectedItems(
        Request $request,
        StockCount $stockCount
    ): RedirectResponse {

        $this->authorize('approve', $stockCount);

        $data = $request->validate([
            'partial_items' => [
                'required','array','min:1',
            ],
            'partial_items.*' => [
                'required','integer','distinct',
            ],
        ]);

        DB::transaction(function () use (
            $data,$request,$stockCount
        ) {

            $parent = StockCount::query()
                ->lockForUpdate()
                ->findOrFail($stockCount->id);

            $this->authorize('approve',$parent);

            if ($this->statusValue($parent)
                !== StockCountStatus::InProgress->value) {

                throw ValidationException::withMessages([
                    'items' => 'الجرد غير قابل للاعتماد.',
                ]);
            }

            $allItems = StockCountItem::query()
                ->where('stock_count_id',$parent->id)
                ->orderBy('id')
                ->lockForUpdate()
                ->get();

            $selectedIds = collect($data['partial_items'])
                ->map(fn ($id) => (int)$id)
                ->values();

            $selected = $allItems->filter(
                fn ($item) =>
                    $selectedIds->contains((int)$item->id)
            );

            if ($selected->count()
                !== $selectedIds->count()) {

                throw ValidationException::withMessages([
                    'items' => 'توجد أصناف خارج مستند الجرد.',
                ]);
            }

            if ($selected->contains(
                fn ($item) => $item->actual_quantity === null
            )) {
                throw ValidationException::withMessages([
                    'items' => 'توجد أصناف غير مجرودة.',
                ]);
            }

            $approvalRequest = $request->duplicate();

            $approvalRequest->request->remove(
                'partial_items'
            );

            $approvalRequest->query->remove(
                'partial_items'
            );

            $approvalRequest->setUserResolver(
                $request->getUserResolver()
            );

            // If every remaining item is selected,
            // approve the original document normally.

            if ($selected->count() === $allItems->count()) {

                $this->approve(
                    $approvalRequest,
                    $parent
                );

                return;
            }

            // Create a separate approval document.
            // Move selected count rows, never copy them.

            $child = StockCount::query()->create([
                'location_id' => $parent->location_id,
                'status' => StockCountStatus::InProgress,
                'created_by' => $request->user()->id,
                'notes' =>
                    "اعتماد جزئي من الجرد رقم {$parent->id}",
            ]);

            StockCountItem::query()
                ->where('stock_count_id',$parent->id)
                ->whereIn('id',$selectedIds->all())
                ->update([
                    'stock_count_id' => $child->id,
                    'updated_at' => now(),
                ]);

            $this->approve(
                $approvalRequest,
                $child
            );

            ActivityLogger::log(
                userId: $request->user()->id,
                action: 'stock_count.partial_approval',
                module: 'inventory',
                recordType: 'stock_counts',
                recordId: $parent->id,
                oldValues: null,
                newValues: [
                    'approved_count_id' => $child->id,
                    'approved_items' => $selectedIds->all(),
                ],
                metadata: [
                    'location_id' => $parent->location_id,
                    'remaining_items' =>
                        $allItems->count()
                        - $selected->count(),
                ],
            );

        });

        return redirect()
            ->route('stock-counts.show',$stockCount)
            ->with(
                'success',
                'تم اعتماد الأصناف المحددة بنجاح.'
            );
    }

    private function statusValue(StockCount $stockCount): string
    {
        return $stockCount->status instanceof \BackedEnum
            ? $stockCount->status->value
            : (string) $stockCount->status;
    }
}
