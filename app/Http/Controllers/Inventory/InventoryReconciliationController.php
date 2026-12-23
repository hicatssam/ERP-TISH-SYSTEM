<?php

namespace App\Http\Controllers\Inventory;

use App\Http\Controllers\Controller;
use Illuminate\Http\Request;
use App\Services\Inventory\InventoryReconciliationReviewService;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;

class InventoryReconciliationController extends Controller
{
    private function access(Request $request): void
    {
        abort_unless(
            $request->user()->isAdmin() &&
            $request->user()->can('inventory.count'),
            403
        );
    }

    public function index(Request $request)
    {
        $this->access($request);

        $documents = DB::table('inventory_reconciliations')
            ->where('location_id', 1)
            ->orderByDesc('id')
            ->get();

        $document = $request->filled('document')
            ? $documents->firstWhere(
                'id', (int) $request->query('document')
            )
            : $documents->firstWhere('status', 'draft');

        if ($request->filled('document') && !$document) {
            abort(404);
        }

        $items = collect();

        if ($document) {
            $items = DB::table(
                'inventory_reconciliation_items as i'
            )
                ->join('products as p', 'p.id', '=', 'i.product_id')
                ->where('i.reconciliation_id', $document->id)
                ->leftJoin('units as u', 'u.id', '=', 'p.unit_id')
                ->select(
                    'i.*',
                    'p.name',
                    'p.name_ar',
                    'p.unit',
                    'p.tracks_batch',
                    'p.tracks_expiry',
                    'u.name_ar as unit_name',
                    'u.allow_decimal',
                    'u.precision as unit_precision'
                )
                ->orderBy('p.name_ar')
                ->get();
        }

        return view(
            'inventory.reconciliation.index',
            [
                'documents' => $documents,
                'document' => $document,
                'items' => $items,
                'review' => $document
                    ? app(InventoryReconciliationReviewService::class)
                        ->review($document->id)
                    : null,
            ]
        );
    }

    public function store(Request $request)
    {
        $this->access($request);

        $plan = json_decode(
            file_get_contents(
                storage_path(
                    'app/private/reconciliation-candidates.json'
                )
            ),
            true,
            512,
            JSON_THROW_ON_ERROR
        );

        abort_unless((int) $plan['location_id'] === 1, 422);

        $id = DB::transaction(function () use ($request, $plan) {
            DB::table('locations')
                ->where('id', 1)
                ->lockForUpdate()
                ->firstOrFail();

            $existing = DB::table('inventory_reconciliations')
                ->where('location_id', 1)
                ->where('status', 'draft')
                ->first();

            if ($existing) {
                return $existing->id;
            }

            $ids = collect($plan['items'])
                ->pluck('product_id')
                ->merge(
                    DB::table('inventories')
                        ->where('location_id', 1)
                        ->pluck('product_id')
                )
                ->unique()
                ->sort()
                ->values();

            $id = DB::table('inventory_reconciliations')
                ->insertGetId([
                    'token' => (string) Str::uuid(),
                    'location_id' => 1,
                    'created_by' => $request->user()->id,
                    'status' => 'draft',
                    'revision' => 1,
                    'created_at' => now(),
                    'updated_at' => now(),
                ]);

            foreach ($ids as $pid) {
                $product = DB::table('products')
                    ->where('id', $pid)
                    ->first();

                if (!$product) {
                    continue;
                }

                $inventory = DB::table('inventories')
                    ->where('location_id', 1)
                    ->where('product_id', $pid)
                    ->first();

                $deferred = app(\App\Services\Inventory\ReconciliationDeferredService::class)->pendingQuantity(1,(int)$pid);

                DB::table('inventory_reconciliation_items')
                    ->insert([
                        'reconciliation_id' => $id,
                        'product_id' => $pid,
                        'book_quantity' =>
                            $inventory->quantity ?? 0,
                        'book_unit_cost' =>
                            $inventory->unit_cost ?? 0,
                        'deferred_quantity' => $deferred,
                        'status' => 'not_counted',
                        'revision' => 1,
                        'created_at' => now(),
                        'updated_at' => now(),
                    ]);
            }

            return $id;
        });

        return redirect()->route(
            'inventory.reconciliation.index',
            ['document' => $id]
        );
    }

    public function update(Request $request, int $item)
    {
        $this->access($request);

        $data = $request->validate([
            'actual_quantity' =>
                'nullable|numeric|min:0|max:999999999|decimal:0,3',
            'verified_unit_cost' =>
                'nullable|numeric|min:0|max:999999999|decimal:0,4',
            'revision' => 'required|integer|min:1',
            'notes' => 'nullable|string|max:1000',
        ]);

        $documentId = DB::transaction(
            function () use ($request, $item, $data) {
                $initial = DB::table(
                    'inventory_reconciliation_items'
                )->where('id', $item)->first();

                abort_unless($initial, 404);

                $document = DB::table(
                    'inventory_reconciliations'
                )
                    ->where('id', $initial->reconciliation_id)
                    ->lockForUpdate()
                    ->first();

                abort_unless(
                    $document &&
                    (int) $document->location_id === 1 &&
                    $document->status === 'draft',
                    409
                );

                $row = DB::table(
                    'inventory_reconciliation_items'
                )
                    ->where('id', $item)
                    ->lockForUpdate()
                    ->first();

            // TISH V3942 POSTED GUARD
            abort_if($row && $row->status === 'posted', 409,
                'تم ترحيل هذه المادة ولا يمكن تعديلها.');


                abort_unless(
                    (int) $row->revision === (int) $data['revision'],
                    409,
                    'تم تعديل المادة. أعد تحميل الصفحة.'
                );

                $actual = $data['actual_quantity'] ?? null;

                
            // TISH V371 COUNT GUARD

            $countItem = DB::table(
                'inventory_reconciliation_items'
            )->where('id', $item)
             ->lockForUpdate()
             ->firstOrFail();

            // TISH V3942 POSTED GUARD
            abort_if($countItem && $countItem->status === 'posted', 409,
                'تم ترحيل هذه المادة ولا يمكن تعديلها.');


            $product = DB::table('products as p')
                ->leftJoin('units as u', 'u.id', '=', 'p.unit_id')
                ->where('p.id', $countItem->product_id)
                ->select(
                    'p.*',
                    'u.allow_decimal',
                    'u.precision as count_precision'
                )
                ->firstOrFail();

            $incoming = request()->input('actual_quantity');
            $incomingCost = request()->input('verified_unit_cost');

            $actualChanged =
                ($incoming === null) !==
                ($countItem->actual_quantity === null);

            if (
                $incoming !== null &&
                $countItem->actual_quantity !== null
            ) {
                $actualChanged = bccomp(
                    (string) $incoming,
                    (string) $countItem->actual_quantity,
                    3
                ) !== 0;
            }

            $costChanged =
                ($incomingCost === null) !==
                ($countItem->verified_unit_cost === null);

            if (
                $incomingCost !== null &&
                $countItem->verified_unit_cost !== null
            ) {
                $costChanged = bccomp(
                    (string) $incomingCost,
                    (string) $countItem->verified_unit_cost,
                    4
                ) !== 0;
            }

            if (
                ($product->tracks_batch || $product->tracks_expiry)
                && ($actualChanged || $costChanged)
            ) {
                throw \Illuminate\Validation\ValidationException
                    ::withMessages([
                        'actual_quantity' =>
                            'يجب تعديل هذه المادة من محرر الدفعات.'
                    ]);
            }

            if ($incoming !== null) {
                $precision = $product->allow_decimal === null
                    ? 3
                    : (
                        $product->allow_decimal
                        ? min(3, (int) $product->count_precision)
                        : 0
                    );

                if (
                    bccomp(
                        (string) $incoming,
                        bcadd((string) $incoming, '0', $precision),
                        3
                    ) !== 0
                ) {
                    throw \Illuminate\Validation\ValidationException
                        ::withMessages([
                            'actual_quantity' =>
                                'الكمية لا تتوافق مع دقة وحدة القياس.'
                        ]);
                }
            }

            
            // TISH V391 RECOUNT

            $recount = $request->boolean('recount');

            if (
                $recount &&
                (
                    $incoming === null ||
                    $product->tracks_batch ||
                    $product->tracks_expiry
                )
            ) {
                throw \Illuminate\Validation\ValidationException
                    ::withMessages([
                        'actual_quantity' =>
                            'أدخل الكمية الفعلية أو استخدم محرر الدفعات.'
                    ]);
            }

            $refreshCount = $actualChanged || $recount;

            $snapshotFields = [];

            if (
                !$product->tracks_batch &&
                !$product->tracks_expiry &&
                $refreshCount
            ) {
                if ($incoming === null) {
                    $snapshotFields = [
                        'movement_watermark' => null,
                        'batch_snapshot' => null,
                        'deferred_snapshot' => null,
                    ];
                } else {
                    $location = DB::table(
                        'inventory_reconciliations'
                    )->where('id', $countItem->reconciliation_id)
                     ->value('location_id');

                    $live = DB::table('inventories')
                        ->where('location_id', $location)
                        ->where('product_id', $product->id)
                        ->lockForUpdate()
                        ->first();

                    $pending = DB::table(
                        'order_inventory_consumptions'
                    )->where('location_id', $location)
                     ->where('stock_product_id', $product->id)
                     ->where('inventory_mode', 'pos_deferred')
                     ->whereNull('restored_at')
                     ->orderBy('id')
                     ->get();

                    $snapshotFields = [
                        'book_quantity' => $live->quantity ?? 0,
                        'book_unit_cost' => $live->unit_cost ?? 0,
                        'movement_watermark' => DB::table(
                            'stock_movements'
                        )->where('location_id', $location)
                         ->where('product_id', $product->id)
                         ->max('id') ?? 0,
                        'batch_snapshot' => json_encode(
                            ['inventory' => $live],
                            JSON_THROW_ON_ERROR
                        ),
                        'deferred_snapshot' => json_encode(
                            $pending,
                            JSON_THROW_ON_ERROR
                        ),
                        'deferred_quantity' =>
                            app(\App\Services\Inventory\ReconciliationDeferredService::class)->pendingQuantity((int)$location,(int)$product->id),
                    ];
                }
            }

DB::table('inventory_reconciliation_items')
                    ->where('id', $item)
                    ->update([
                ...$snapshotFields,
                        'actual_quantity' => $actual,
                        'verified_unit_cost' =>
                            $data['verified_unit_cost'] ?? null,
                        'notes' => $data['notes'] ?? null,
                        'counted_at' => $refreshCount ? ($incoming !== null ? now() : null) : $countItem->counted_at,
                        'counted_by' => $actual === null
                            ? null
                            : ($refreshCount
                                ? $request->user()->id
                                : $countItem->counted_by),
                        'status' => $actual !== null
                            ? 'counted' : 'not_counted',
                        'revision' => $row->revision + 1,
                        'updated_at' => now(),
                    ]);

                return $document->id;
            }
        );

        return redirect()->route(
            'inventory.reconciliation.index',
            ['document' => $documentId]
        )->with('saved', 'تم حفظ المادة كمسودة.');
    }
}
