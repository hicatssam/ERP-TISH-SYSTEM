{{-- TISH-STOCK-COUNT-BULK-V18 --}}

@can('update', $stockCount)

@php
    $bulkStatus = $stockCount->status instanceof \BackedEnum
        ? $stockCount->status->value
        : (string)$stockCount->status;

    $bulkSupplies = $stockCount->items->filter(function ($row) {
        $p = $row->product;

        return $p
            && !$p->tracks_batch
            && !$p->tracks_expiry
            && $row->actual_quantity !== null
            && (float)$row->actual_quantity >
               (float)$row->system_quantity + 0.0005;
    });

    $bulkMissingBatches = $stockCount->items->filter(
        function ($row) {
            $p = $row->product;

            return $p
                && ($p->tracks_batch || $p->tracks_expiry)
                && (
                    (float)$row->actual_quantity > 0
                    || (float)$row->system_quantity > 0
                )
                && !$row->batch_review;
        }
    );

    $bulkInactive = $stockCount->items->filter(
        fn ($row) => $row->product && !$row->product->is_active
    );

    $bulkHints = collect();

    if ($bulkSupplies->isNotEmpty()) {
        $bulkHints = \Illuminate\Support\Facades\DB::table(
            'stock_movements'
        )
        ->whereIn('id', function ($query) use (
            $bulkSupplies, $stockCount
        ) {
            $query->selectRaw('MAX(id)')
                ->from('stock_movements')
                ->where('location_id', $stockCount->location_id)
                ->whereIn('product_id',
                    $bulkSupplies->pluck('product_id'))
                ->where('reason', 'purchase_receipt')
                ->where('base_unit_cost', '>', 0)
                ->whereColumn('balance_after', '>', 'balance_before')
                ->groupBy('product_id');
        })
        ->get()
        ->keyBy('product_id');
    }
@endphp

@if($bulkStatus === 'in_progress')

<style>
.tsc-bulk{
    background:var(--surface);
    border:1px solid var(--border);
    border-radius:12px;
    padding:16px;
    margin-bottom:16px;
}
.tsc-bulk-summary{
    display:grid;
    grid-template-columns:repeat(3,minmax(0,1fr));
    gap:10px;
    margin:12px 0;
}
.tsc-bulk-stat{
    border:1px solid var(--border);
    border-radius:8px;
    padding:12px;
    min-width:0;
}
.tsc-bulk-stat strong{
    display:block;
    font-size:1.5rem;
}
.tsc-bulk-table{
    width:100%;
    border-collapse:collapse;
}
.tsc-bulk-table td,.tsc-bulk-table th{
    padding:10px;
    border-bottom:1px solid var(--border);
    text-align:right;
}
.tsc-bulk-table input{
    min-width:95px;
    width:110px;
}
.tsc-bulk-scroll{
    max-width:100%;
    overflow-x:auto;
}
@media(max-width:600px){
    .tsc-bulk-summary{grid-template-columns:1fr}
}
</style>

<section class="tsc-bulk">

    <h2>استكمال بيانات الجرد والترحيل</h2>

    <p class="tsc-muted">
        الكميات محفوظة في مستند الجرد.
        لا يتم تعديل المخزون حتى اعتماد المواد.
    </p>

    <div class="tsc-bulk-summary">

        <div class="tsc-bulk-stat">
            الكميات المدخلة
            <strong style="color:var(--success)">
                {{ $stockCount->items
                    ->whereNotNull('actual_quantity')->count() }}
            </strong>
        </div>

        <div class="tsc-bulk-stat">
            مواد بلا مراجعة دفعات
            <strong style="color:var(--error)">
                {{ $bulkMissingBatches->count() }}
            </strong>
        </div>

        <div class="tsc-bulk-stat">
            مواد غير مفعلة
            <strong>{{ $bulkInactive->count() }}</strong>
        </div>

    </div>

    @if($bulkMissingBatches->isNotEmpty())
        <details style="margin:12px 0">
            <summary>
                المواد التي تحتاج حفظ مراجعة الدفعات
            </summary>

            @foreach($bulkMissingBatches as $row)
                <div style="padding:6px">
                    {{ $row->product->name_ar
                        ?: $row->product->name }}
                    —
                    {{ $row->actual_quantity }}
                    {{ $row->product->unit }}
                </div>
            @endforeach

        </details>
    @endif

    @if($bulkSupplies->isNotEmpty())

    <h3>حفظ تكاليف المستلزمات جماعياً</h3>

    <form method="POST"
          action="{{ route('stock-counts.update', $stockCount) }}">

        @csrf
        @method('PUT')

        <div class="tsc-bulk-scroll">

        <table class="tsc-bulk-table">
            <thead>
                <tr>
                    <th>المادة</th>
                    <th>فرق الجرد</th>
                    <th>آخر تكلفة شراء</th>
                    <th>التكلفة المدخلة</th>
                </tr>
            </thead>

            <tbody>
            @foreach($bulkSupplies as $row)

                @php
                    $saved = json_decode(
                        $row->batch_review ?? 'null', true
                    ) ?: [];

                    $hint = $bulkHints->get($row->product_id);
                @endphp

                <tr>
                    <td>
                        <strong>
                            {{ $row->product->name_ar
                                ?: $row->product->name }}
                        </strong>

                        @if(!$row->product->is_active)
                            <small style="display:block;color:var(--error)">
                                مادة غير مفعلة
                            </small>
                        @endif

                        @if(($saved['type'] ?? '') === 'untracked_cost')
                            <small style="display:block;color:var(--success)">
                                تكلفة محفوظة: {{ $saved['unit_cost'] }}
                            </small>
                        @endif
                    </td>

                    <td>
                        {{ round(
                            (float)$row->actual_quantity -
                            (float)$row->system_quantity, 3
                        ) }}
                        {{ $row->product->unit }}
                    </td>

                    <td>
                        @if($hint)
                            {{ $hint->base_unit_cost }}
                            <small style="display:block">
                                {{ $hint->created_at }}
                            </small>
                        @else
                            لا يوجد مرجع
                        @endif
                    </td>

                    <td>
                        <input type="number"
                               class="form-input"
                               name="supply_costs[{{ $row->id }}]"
                               min="0.0001"
                               step="0.0001"
                               value="{{ old('supply_costs.'.$row->id) }}"
                               placeholder="تكلفة الوحدة">
                    </td>
                </tr>

            @endforeach
            </tbody>
        </table>

        </div>

        <p class="tsc-muted" style="margin:12px 0">
            تكلفة الشراء السابقة للاستئناس فقط.
            أدخل التكلفة الفعلية لوحدة التخزين الأساسية.
            اترك الحقل فارغاً إذا لم ترغب بتعديله.
        </p>

        @error('supply_costs')
            <p style="color:var(--error)">{{ $message }}</p>
        @enderror

        <button class="btn btn-gold" type="submit">
            حفظ التكاليف جماعياً
        </button>

    </form>

    @endif

</section>

@endif
@endcan
