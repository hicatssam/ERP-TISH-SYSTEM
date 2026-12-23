<?php

namespace App\Http\Controllers\Inventory;

use App\Http\Controllers\Controller;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;

class ReconciliationBatchController extends Controller
{
    private function access(Request $request): void
    {
        abort_unless(
            $request->user()->isAdmin() &&
            $request->user()->can('inventory.count'),
            403
        );
    }

    private function item(int $id)
    {
        return DB::table('inventory_reconciliation_items as i')
            ->join(
                'inventory_reconciliations as r',
                'r.id',
                '=',
                'i.reconciliation_id'
            )
            ->join('products as p', 'p.id', '=', 'i.product_id')
            ->leftJoin('units as u', 'u.id', '=', 'p.unit_id')
            ->where('i.id', $id)
            ->where('r.location_id', 1)
            ->select(
                'i.*',
                'r.location_id',
                'r.status as document_status',
                'p.name',
                'p.name_ar',
                'p.unit',
                'p.tracks_batch',
                'p.tracks_expiry',
                'u.allow_decimal',
                'u.precision as unit_precision',
                'u.name_ar as unit_name'
            )
            ->firstOrFail();
    }

    public function show(Request $request, int $item)
    {
        $this->access($request);

        $row = $this->item($item);

        abort_unless(
            $row->tracks_batch || $row->tracks_expiry,
            422
        );

        $existing = DB::table('inventory_batches')
            ->where('location_id', $row->location_id)
            ->where('product_id', $row->product_id)
            ->where('available_quantity', '>', 0)
            ->orderBy('expiry_date')
            ->get();

        $saved = DB::table('inventory_reconciliation_batches')
            ->where('reconciliation_item_id', $item)
            ->orderBy('id')
            ->get();

        return view(
            'inventory.reconciliation.batches',
            compact('row', 'existing', 'saved')
        );
    }

    public function update(Request $request, int $item)
    {
        $this->access($request);

        $data = $request->validate([
            'revision' => 'required|integer|min:1',
            'batches' => 'present|array|max:100',
            'batches.*.existing_batch_id' =>
                'nullable|integer|min:1',
            'batches.*.batch_number' =>
                'required|string|max:100',
            'batches.*.actual_quantity' =>
                'required|numeric|min:0|max:999999999|decimal:0,3',
            'batches.*.verified_unit_cost' =>
                'nullable|numeric|min:0|max:999999999|decimal:0,4',
            'batches.*.manufacturing_date' =>
                'nullable|date_format:Y-m-d|before_or_equal:today',
            'batches.*.expiry_date' =>
                'nullable|date_format:Y-m-d',
            'batches.*.notes' =>
                'nullable|string|max:1000',
        ]);

        $documentId = DB::transaction(
            function () use ($request, $item, $data) {
                $initial = $this->item($item);

                $document = DB::table('inventory_reconciliations')
                    ->where('id', $initial->reconciliation_id)
                    ->lockForUpdate()
                    ->firstOrFail();

                abort_unless(
                    $document->status === 'draft' &&
                    (int) $document->location_id === 1,
                    409
                );

                $locked = DB::table('inventory_reconciliation_items')
                    ->where('id', $item)
                    ->lockForUpdate()
                    ->firstOrFail();

            // TISH V3942 POSTED GUARD
            abort_if($locked && $locked->status === 'posted', 409,
                'تم ترحيل هذه المادة ولا يمكن تعديلها.');


                abort_unless(
                    (int) $locked->revision ===
                    (int) $data['revision'],
                    409,
                    'تم تعديل المادة. أعد تحميل الصفحة.'
                );

                $row = $this->item($item);

                abort_unless(
                    $row->tracks_batch || $row->tracks_expiry,
                    422
                );

                $inventory = DB::table('inventories')
                    ->where('location_id', $row->location_id)
                    ->where('product_id', $row->product_id)
                    ->lockForUpdate()
                    ->first();

                $liveBatches = DB::table('inventory_batches')
                    ->where('location_id', $row->location_id)
                    ->where('product_id', $row->product_id)
                    ->orderBy('id')
                    ->lockForUpdate()
                    ->get();

                $byId = $liveBatches->keyBy('id');

                
                if (empty($data['batches'])) {
                    throw ValidationException::withMessages([
                        'batches' =>
                            'سجل دفعة واحدة على الأقل، حتى عند الجرد بصفر.'
                    ]);
                }

                $total = '0';
                $value = '0';
                $completeCost = true;
                $seen = [];
                $records = [];

                foreach ($data['batches'] as $batch) {
                    $qty = (string) $batch['actual_quantity'];
                    $cost = $batch['verified_unit_cost'] ?? null;
                    $existingId = $batch['existing_batch_id'] ?? null;

                    $fail = function ($message) {
                        throw ValidationException::withMessages([
                            'batches' => $message
                        ]);
                    };

                    if (
                        $row->allow_decimal !== null &&
                        !(bool) $row->allow_decimal &&
                        bccomp($qty, (string) (int) $qty, 3) !== 0
                    ) {
                        $fail('هذه المادة لا تقبل الكسور.');
                    }

                    if ($existingId) {
                        $old = $byId->get($existingId);

                        if (!$old || isset($seen[$existingId])) {
                            $fail('دفعة غير صالحة أو مكررة.');
                        }

                        $seen[$existingId] = true;
                    }

                    
                    $precision = $row->allow_decimal === null
                        ? 3
                        : (
                            $row->allow_decimal
                            ? min(3, (int) $row->unit_precision)
                            : 0
                        );

                    if (
                        bccomp(
                            $qty,
                            bcadd($qty, '0', $precision),
                            3
                        ) !== 0
                    ) {
                        $fail('الكمية لا تتوافق مع دقة الوحدة.');
                    }

                    if (
                        bccomp($qty, '0', 3) > 0 &&
                        trim($batch['batch_number']) === ''
                    ) {
                        $fail('رقم الدفعة مطلوب.');
                    }

                    $mfg = $batch['manufacturing_date'] ?? null;
                    $expiry = $batch['expiry_date'] ?? null;

                    if ($mfg && $expiry && $expiry < $mfg) {
                        $fail('تاريخ الصلاحية يسبق تاريخ الإنتاج.');
                    }

                    $condition = 'verified';

                    if (bccomp($qty, '0', 3) > 0) {
                        if ($row->tracks_expiry && !$expiry) {
                            $condition = 'unknown_expiry';
                        } elseif (
                            $expiry &&
                            $expiry < now()->toDateString()
                        ) {
                            $condition = 'expired';
                        }

                        if (
                            $cost === null ||
                            bccomp((string) $cost, '0', 4) <= 0
                        ) {
                            $completeCost = false;
                        }
                    }

                    $total = bcadd($total, $qty, 3);

                    $value = bcadd(
                        $value,
                        bcmul($qty, (string) ($cost ?? 0), 7),
                        7
                    );

                    $records[] = [
                        'reconciliation_item_id' => $item,
                        'existing_batch_id' => $existingId,
                        'batch_number' => trim($batch['batch_number']),
                        'actual_quantity' => $qty,
                        'verified_unit_cost' => $cost,
                        'manufacturing_date' => $mfg,
                        'expiry_date' => $expiry,
                        'condition' => $condition,
                        'notes' => $batch['notes'] ?? null,
                        'created_at' => now(),
                        'updated_at' => now(),
                    ];
                }

                $deferred = DB::table('order_inventory_consumptions')
                    ->where('location_id', $row->location_id)
                    ->where('stock_product_id', $row->product_id)
                    ->where('inventory_mode', 'pos_deferred')
                    ->whereNull('restored_at')
                    ->orderBy('id')
                    ->get();

                $watermark = DB::table('stock_movements')
                    ->where('location_id', $row->location_id)
                    ->where('product_id', $row->product_id)
                    ->max('id');

                DB::table('inventory_reconciliation_batches')
                    ->where('reconciliation_item_id', $item)
                    ->delete();

                if ($records) {
                    DB::table('inventory_reconciliation_batches')
                        ->insert($records);
                }

                DB::table('inventory_reconciliation_items')
                    ->where('id', $item)
                    ->update([
                        'actual_quantity' => $total,
                        'verified_unit_cost' =>
                            $completeCost &&
                            bccomp($total, '0', 3) > 0
                                ? bcdiv($value, $total, 4)
                                : null,
                        'book_quantity' => $inventory->quantity ?? 0,
                        'book_unit_cost' => $inventory->unit_cost ?? 0,
                        'counted_at' => now(),
                        'counted_by' => $request->user()->id,
                        'movement_watermark' => $watermark ?? 0,
                        'batch_snapshot' => json_encode(
                            $liveBatches,
                            JSON_THROW_ON_ERROR
                        ),
                        'deferred_snapshot' => json_encode(
                            $deferred,
                            JSON_THROW_ON_ERROR
                        ),
                        'deferred_quantity' =>
                            app(\App\Services\Inventory\ReconciliationDeferredService::class)->pendingQuantity((int)$row->location_id,(int)$row->product_id),
                        'status' => 'counted',
                        'revision' => $locked->revision + 1,
                        'updated_at' => now(),
                    ]);

                return $document->id;
            }
        );

        return redirect()->route(
            'inventory.reconciliation.index',
            ['document' => $documentId]
        )->with('saved', 'تم حفظ الدفعات كمسودة.');
    }
}
