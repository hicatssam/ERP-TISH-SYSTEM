@extends('layouts.app')
@section('title','مركز جرد المخزون')
@section('content')

{{-- TISH-STOCK-COUNT-CENTER-V17 --}}

@php

    $reviewStatus = $stockCount->status instanceof \BackedEnum
        ? $stockCount->status->value
        : $stockCount->status;

    $editable = $reviewStatus === 'in_progress';

        $approvalRows = $stockCount->items->map(
        function ($item) {

            $product = $item->product;

            $actual = (float)$item->actual_quantity;
            $system = (float)$item->system_quantity;

            $review = json_decode(
                $item->batch_review ?? 'null',
                true
            );

            $ready = false;
            $reason = 'بانتظار المراجعة';

            if (!$product) {
                $reason = 'المادة غير موجودة';
            } elseif ($item->actual_quantity === null) {
                $reason = 'لم يتم إدخال الجرد';
            } elseif (
                $product->tracks_batch ||
                $product->tracks_expiry
            ) {

                if ($actual == 0 && $system == 0) {
                    $ready = true;
                } elseif (!$review) {
                    $reason = 'بيانات الدفعات مطلوبة';
                } elseif (
                    (int)($review['product_id'] ?? 0)
                        === (int)$product->id
                    && abs(
                        (float)($review['actual_quantity'] ?? -1)
                        - $actual
                    ) <= 0.0005
                    && isset(
                        $review['existing_batches'],
                        $review['new_batches']
                    )
                ) {
                    $ready = true;
                } else {
                    $reason = 'أعد مراجعة الدفعات';
                }

            } elseif ($actual > $system) {

                if (
                    ($review['type'] ?? null)
                        === 'untracked_cost'
                    && (float)($review['unit_cost'] ?? 0) > 0
                    && abs(
                        (float)($review['actual_quantity'] ?? -1)
                        - $actual
                    ) <= 0.0005
                ) {
                    $ready = true;
                } else {
                    $reason = 'تكلفة الوحدة مطلوبة';
                }

            } else {
                $ready = true;
            }

            return [
                'item' => $item,
                'ready' => $ready,
                'reason' => $ready
                    ? 'جاهز مبدئياً'
                    : $reason,
            ];
        }
    );

    $readyCount = $approvalRows
        ->where('ready',true)->count();



    $total = $approvalRows->count();

    $batchPending = $approvalRows->filter(
        fn($r)=>!$r['ready'] &&
            $r['item']->product &&
            ($r['item']->product->tracks_batch ||
             $r['item']->product->tracks_expiry) &&
            $r['item']->actual_quantity !== null
    )->count();

    $costPending = $approvalRows->where(
        'reason','تكلفة الوحدة مطلوبة'
    )->count();

    $uncounted = $stockCount->items
        ->whereNull('actual_quantity')->count();

    $percentage = $total
        ? round($readyCount/$total*100,1)
        : 0;

    $units = [
        'kg'=>'كغ',
        'piece'=>'قطعة',
        'liter'=>'لتر',
        'gram'=>'غرام',
        'pack'=>'عبوة',
        'carton'=>'كرتونة',
        'box'=>'علبة',
        'cup'=>'كوب',
        'dish'=>'طبق',
    ];

    $number = fn($value)=>
        $value === null
            ? '—'
            : rtrim(rtrim(number_format((float)$value,3,'.',','),'0'),'.');

@endphp

<style>
.tsc{
    --sc-green:#39795b;
    --sc-red:#b65d55;
    --sc-amber:#b18a42;
    direction:rtl;
}

.tsc-header{
    display:flex;
    align-items:center;
    justify-content:space-between;
    flex-wrap:wrap;
    gap:18px;
    margin-bottom:20px;
}

.tsc-title{
    font-size:1.6rem;
    font-weight:800;
    margin:0 0 6px;
}

.tsc-muted{
    color:var(--text-muted);
    font-size:.84rem;
}

.tsc-actions{
    display:flex;
    gap:8px;
    flex-wrap:wrap;
    align-items:center;
}

.tsc-kpis{
    display:grid;
    grid-template-columns:repeat(4,minmax(0,1fr));
    gap:14px;
    margin-bottom:18px;
}

.tsc-kpi{
    background:var(--card-bg,var(--surface,transparent));
    border:1px solid var(--border);
    border-radius:12px;
    padding:18px;
}

.tsc-kpi strong{
    display:block;
    font-size:1.9rem;
    font-weight:800;
    margin-top:8px;
    font-variant-numeric:tabular-nums;
}

.tsc-progress{
    height:8px;
    border-radius:8px;
    background:rgba(128,128,128,.14);
    overflow:hidden;
    margin-top:12px;
}

.tsc-progress > div{
    height:100%;
    background:var(--sc-green);
    border-radius:8px;
}

.tsc-toolbar{
    padding:16px;
    display:flex;
    flex-wrap:wrap;
    align-items:center;
    gap:10px;
    border-bottom:1px solid var(--border);
}

.tsc-search{
    flex:1;
    min-width:210px;
}

.tsc-filters{
    display:flex;
    gap:6px;
    flex-wrap:wrap;
}

.tsc-filter{
    border:1px solid var(--border);
    padding:7px 12px;
    border-radius:8px;
    background:transparent;
    color:inherit;
    cursor:pointer;
    font:inherit;
    font-size:.8rem;
}

.tsc-filter.active{
    background:rgba(57,121,91,.12);
    border-color:var(--sc-green);
    color:var(--sc-green);
    font-weight:700;
}

.tsc-table{
    width:100%;
    border-collapse:collapse;
    white-space:nowrap;
}

.tsc-table thead th{
    background:var(--card-bg,var(--surface,#f8f8f8));
    font-size:.78rem;
    position:sticky;
    top:0;
    z-index:1;
}

.tsc-table th,
.tsc-table td{
    padding:13px 11px;
    border-bottom:1px solid var(--border);
    text-align:right;
}

.tsc-table .tsc-product{
    min-width:210px;
}

.tsc-product strong{
    display:block;
    font-size:.9rem;
}

.tsc-product small{
    display:block;
    color:var(--text-muted);
    font-size:.72rem;
    margin-top:4px;
}

.tsc-num{
    font-variant-numeric:tabular-nums;
    font-weight:600;
}

.tsc-positive{color:var(--sc-green);}
.tsc-negative{color:var(--sc-red);}

.tsc-status{
    display:inline-flex;
    align-items:center;
    gap:6px;
    border-radius:6px;
    font-size:.73rem;
    font-weight:700;
    padding:5px 9px;
}

.tsc-status::before{
    content:'';
    width:6px;
    height:6px;
    background:currentColor;
    border-radius:50%;
}

.tsc-ready{
    color:var(--sc-green);
    background:rgba(57,121,91,.10);
}

.tsc-pending{
    color:var(--sc-amber);
    background:rgba(177,138,66,.10);
}

.tsc-detail > td{
    padding:16px;
    white-space:normal;
    background:rgba(128,128,128,.035);
}

.tsc-detail-box{
    border:1px solid var(--border);
    border-radius:10px;
    padding:18px;
}

.tsc-detail-head{
    display:flex;
    align-items:center;
    justify-content:space-between;
    margin-bottom:14px;
}

.tsc-edit{
    display:flex;
    gap:12px;
    align-items:end;
    flex-wrap:wrap;
    margin-bottom:18px;
}

.tsc-edit label{
    display:flex;
    flex-direction:column;
    gap:6px;
    font-size:.8rem;
}

.tish-batch-meta{
    display:flex;
    flex-wrap:wrap;
    gap:16px;
    margin:12px 0;
    font-size:.85rem;
}

.tsc-bottom{
    display:flex;
    justify-content:space-between;
    align-items:center;
    flex-wrap:wrap;
    gap:12px;
    padding:16px;
    border-top:1px solid var(--border);
}

.tsc-add-panel{
    padding:18px;
    border:1px solid var(--border);
    border-radius:12px;
    margin-bottom:18px;
}

.tsc-add-panel summary{
    cursor:pointer;
    font-weight:700;
}

.tsc-error{
    border:1px solid rgba(182,93,85,.3);
    background:rgba(182,93,85,.06);
    padding:14px;
    border-radius:8px;
    color:var(--sc-red);
    margin-bottom:14px;
}

.tsc [hidden]{
    display:none !important;
}

@media(max-width:1000px){
    .tsc-kpis{
        grid-template-columns:repeat(2,minmax(0,1fr));
    }
}

@media(max-width:540px){
    .tsc-kpis{gap:8px;}
    .tsc-kpi{padding:12px;}
    .tsc-kpi strong{font-size:1.45rem;}
    .tsc-title{font-size:1.3rem;}
    .tsc-toolbar{padding:12px;}
}
</style>

<div class="tsc" id="tscV17">
    @include('inventory.stock-counts.bulk-cost-review')


    <div class="tsc-header">
        <div>
            <div class="tsc-muted">المخزون / جرد المخزون</div>

            <h1 class="tsc-title">مركز جرد المخزون</h1>

            <div class="tsc-muted">
                {{ $stockCount->location?->name }}
                · جرد #{{ $stockCount->id }}
                · {{ $stockCount->created_at->format('Y-m-d') }}
            </div>
        </div>

        <div class="tsc-actions">

            <span class="tsc-status {{ $editable ? 'tsc-pending' : 'tsc-ready' }}">
                {{ $editable ? 'قيد الجرد' : $reviewStatus }}
            </span>

            @if($editable)
                @can('update',$stockCount)

                    <a class="btn btn-outline btn-sm"
                       href="{{ route('stock-counts.edit',$stockCount) }}">
                        إدخال الكميات بالجملة
                    </a>

                @endcan
            @endif

            <a href="{{ route('stock-counts.index') }}"
               class="btn btn-ghost btn-sm">
                رجوع
            </a>
        </div>
    </div>

    @if(session('success'))
        <div class="card" style="padding:14px;margin-bottom:14px;color:var(--sc-green)">
            {{ session('success') }}
        </div>
    @endif

    @if($errors->any())
        <div class="tsc-error">
            @foreach($errors->all() as $message)
                <div>{{ $message }}</div>
            @endforeach
        </div>
    @endif

    <div class="tsc-kpis">

        <div class="tsc-kpi">
            <span class="tsc-muted">إجمالي المواد</span>
            <strong>{{ $total }}</strong>
            <small class="tsc-muted">
                غير مجرودة: {{ $uncounted }}
            </small>
        </div>

        <div class="tsc-kpi">
            <span class="tsc-muted">جاهزة مبدئياً</span>
            <strong class="tsc-positive">{{ $readyCount }}</strong>
            <small class="tsc-muted">
                {{ $percentage }}% اكتمال
            </small>

            <div class="tsc-progress">
                <div style="width:{{ $percentage }}%"></div>
            </div>
        </div>

        <div class="tsc-kpi">
            <span class="tsc-muted">تحتاج مراجعة الدفعات</span>
            <strong>{{ $batchPending }}</strong>
            <small class="tsc-muted">الكميات والصلاحية</small>
        </div>

        <div class="tsc-kpi">
            <span class="tsc-muted">تحتاج تكلفة الوحدة</span>
            <strong>{{ $costPending }}</strong>
            <small class="tsc-muted">المستلزمات والمواد غير المتتبعة</small>
        </div>

    </div>

    @if($editable)
    @can('update',$stockCount)

    @php

        $existingProductIds = $stockCount->items
            ->pluck('product_id')->all();

        $missingProducts = \App\Models\Product::query()
            ->whereNotIn('id',$existingProductIds)
            ->where(function($q) use($stockCount){

                $q->whereIn('id',
                    \Illuminate\Support\Facades\DB::table('location_products')
                        ->where('location_id',$stockCount->location_id)
                        ->select('product_id')
                )->orWhereIn('id',
                    \Illuminate\Support\Facades\DB::table('inventories')
                        ->where('location_id',$stockCount->location_id)
                        ->select('product_id')
                );
            })
            ->orderBy('name_ar')
            ->get(['id','name','name_ar','sku','unit']);

    @endphp

    <details class="tsc-add-panel"
        @if(old('add_count_product_id')) open @endif>

        <summary>+ إضافة مادة إلى مستند الجرد</summary>

        <form method="POST"
              action="{{ route('stock-counts.update',$stockCount) }}"
              class="tsc-edit"
              style="margin:16px 0 0">

            @csrf
            @method('PUT')

            <label style="flex:1;min-width:210px">
                المادة

                <select name="add_count_product_id"
                        class="form-input" required>

                    <option value="">اختر المادة</option>

                    @foreach($missingProducts as $product)

                        <option value="{{ $product->id }}"
                            @selected(old('add_count_product_id') == $product->id)>

                            {{ $product->name_ar ?: $product->name }}
                            · {{ $units[$product->unit] ?? $product->unit }}
                            · #{{ $product->id }}

                        </option>

                    @endforeach

                </select>
            </label>

            <label>
                الكمية الفعلية

                <input type="number"
                       name="add_count_actual_quantity"
                       class="form-input"
                       min="0"
                       step="0.001"
                       value="{{ old('add_count_actual_quantity') }}"
                       required>
            </label>

            <button class="btn btn-gold" type="submit">
                إضافة إلى الجرد
            </button>

        </form>

        <p class="tsc-muted" style="margin-top:10px">
            إضافة المادة لا تؤدي إلى زيادة المخزون قبل الاعتماد.
        </p>

    </details>

    @endcan
    @endif

    @if($editable)
    @can('approve',$stockCount)

        <form id="tscApprovalForm"
              method="POST"
              action="{{ route('stock-counts.approve',$stockCount) }}">
            @csrf
        </form>

    @endcan
    @endif

    <div class="card">

        <div class="tsc-toolbar">

            <input id="tscSearch"
                   class="form-input tsc-search"
                   placeholder="ابحث بالاسم أو SKU أو الباركود..."
                   type="search">

            <div class="tsc-filters">

                <button type="button" data-filter="all"
                    class="tsc-filter active">
                    الكل {{ $total }}
                </button>

                <button type="button" data-filter="ready"
                    class="tsc-filter">
                    جاهزة {{ $readyCount }}
                </button>

                <button type="button" data-filter="batch"
                    class="tsc-filter">
                    الدفعات {{ $batchPending }}
                </button>

                <button type="button" data-filter="cost"
                    class="tsc-filter">
                    التكاليف {{ $costPending }}
                </button>

                <button type="button" data-filter="uncounted"
                    class="tsc-filter">
                    غير مجرودة {{ $uncounted }}
                </button>

                <button type="button" data-filter="variance"
                    class="tsc-filter">
                    الفروقات
                </button>

            </div>

        </div>

        <div class="table-wrap">

            <table class="tsc-table">

                <thead>
                    <tr>

                        @if($editable)
                        @can('approve',$stockCount)
                        <th>
                            <input type="checkbox"
                                   id="tscSelectAll"
                                   aria-label="تحديد المواد الجاهزة الظاهرة">
                        </th>
                        @endcan
                        @endif

                        <th>المادة</th>
                        <th>الوحدة</th>
                        <th>الدفتري</th>
                        <th>الفعلي</th>
                        <th>الفارق</th>
                        <th>الحالة</th>
                        <th>الإجراء</th>

                    </tr>
                </thead>

                <tbody>

                @foreach($approvalRows as $row)

                    @php

                        $item = $row['item'];
                        $product = $item->product;

                        $tracked = $product &&
                            ($product->tracks_batch ||
                             $product->tracks_expiry);

                        $actual = $item->actual_quantity;
                        $system = $item->system_quantity;

                        $diff = $actual === null
                            ? null
                            : round((float)$actual-(float)$system,3);

                        $kind = $actual === null
                            ? 'uncounted'
                            : ($row['ready']
                                ? 'ready'
                                : ($tracked ? 'batch' : 'cost'));

                        $batches = $product
                            ? $batchReview->get($product->id,collect())
                            : collect();

                        $valid = $batches->filter(
                            function($batch) use($product){

                                if (!$batch->expiry_date) {
                                    return !$product->tracks_expiry;
                                }

                                return \Illuminate\Support\Carbon::parse(
                                    $batch->expiry_date
                                )->toDateString() >= today()->toDateString();
                            }
                        )->sum('available_quantity');

                        $open = (string)old('batch_item_id') === (string)$item->id
                            || (string)old('supply_item_id') === (string)$item->id
                            || old('items.'.$item->id.'.actual_quantity') !== null;

                    @endphp

                    <tr data-sc-row="{{ $item->id }}"
                        data-kind="{{ $kind }}"
                        data-variance="{{ $diff !== null && abs($diff)>0.0005 ? '1':'0' }}"
                        data-search="{{ $product?->name_ar }} {{ $product?->name }} {{ $product?->sku }} {{ $product?->barcode }} {{ $product?->id }}">

                        @if($editable)
                        @can('approve',$stockCount)
                        <td>

                            <input type="checkbox"
                                name="partial_items[]"
                                value="{{ $item->id }}"
                                form="tscApprovalForm"
                                data-sc-check
                                @disabled(!$row['ready'])>

                        </td>
                        @endcan
                        @endif

                        <td class="tsc-product">

                            <strong>
                                {{ $product?->name_ar ?: ($product?->name ?? 'مادة غير موجودة') }}
                            </strong>

                            <small>
                                #{{ $item->product_id }}
                                @if($product?->sku)
                                    · {{ $product->sku }}
                                @endif
                            </small>

                        </td>

                        <td>
                            {{ $units[$product?->unit] ?? $product?->unit ?? '—' }}
                        </td>

                        <td class="tsc-num">{{ $number($system) }}</td>

                        <td class="tsc-num">{{ $number($actual) }}</td>

                        <td class="tsc-num {{ $diff>0 ? 'tsc-positive' : ($diff<0 ? 'tsc-negative' : '') }}">

                            {{ $diff>0 ? '+' : '' }}{{ $number($diff) }}

                        </td>

                        <td>

                            <span class="tsc-status {{ $row['ready'] ? 'tsc-ready':'tsc-pending' }}">

                                {{ $editable ? $row['reason'] : 'جرد مغلق' }}

                            </span>

                        </td>

                        <td>

                            <button type="button"
                                    class="btn btn-outline btn-sm"
                                    data-sc-toggle="{{ $item->id }}"
                                    aria-expanded="{{ $open ? 'true':'false' }}">

                                {{ $editable ? 'مراجعة' : 'تفاصيل' }}

                            </button>

                        </td>

                    </tr>

                    <tr class="tsc-detail"
                        data-sc-detail="{{ $item->id }}"
                        @if(!$open) hidden @endif>

                        <td colspan="8">

                            <div class="tsc-detail-box">

                                <div class="tsc-detail-head">

                                    <strong>
                                        {{ $product?->name_ar ?: $product?->name }}
                                    </strong>

                                    <button type="button"
                                            class="btn btn-ghost btn-sm"
                                            data-sc-toggle="{{ $item->id }}">
                                        إغلاق
                                    </button>

                                </div>

                                @if($editable && $product)
                                @can('update',$stockCount)

                                <form method="POST"
                                      action="{{ route('stock-counts.update',$stockCount) }}"
                                      class="tsc-edit">

                                    @csrf
                                    @method('PUT')

                                    <label>

                                        تعديل الكمية الفعلية

                                        <input type="number"
                                            name="items[{{ $item->id }}][actual_quantity]"
                                            class="form-input"
                                            min="0"
                                            step="{{ $product->unit==='piece' ? '1':'0.001' }}"
                                            value="{{ old('items.'.$item->id.'.actual_quantity',$actual) }}"
                                            required>

                                    </label>

                                    <button type="submit"
                                            class="btn btn-gold btn-sm">
                                        حفظ الكمية
                                    </button>

                                </form>

                                @endcan
                                @endif

                                @if($tracked && $editable)

                                                    <div class="tish-batch-meta">
                    <span>
                        الدفتري:
                        <strong>{{ $item->system_quantity }}</strong>
                    </span>
                    <span>
                        الفعلي:
                        <strong>{{ $item->actual_quantity ?? 'غير مجرود' }}</strong>
                    </span>
                    <span>
                        الصالح حسب الدفعات:
                        <strong>{{ $valid }}</strong>
                    </span>
                    <span>
                        الوحدة:
                        {{ $product->unit }}
                    </span>
                </div>

                <div class="table-wrap">
                    <table class="data-table">
                        <thead>
                            <tr>
                                <th>رقم الدفعة</th>
                                <th>الرصيد</th>
                                <th>الإنتاج</th>
                                <th>الصلاحية</th>
                                <th>تكلفة الوحدة الأساسية</th>
                                <th>الحالة</th>
                            </tr>
                        </thead>
                        <tbody>
                        @forelse($batches as $batch)
                            @php
                                $expired = $batch->expiry_date &&
                                    $batch->expiry_date < today()->toDateString();

                                $unknown = $product->tracks_expiry &&
                                    !$batch->expiry_date;
                            @endphp
                            <tr>
                                <td>{{ $batch->batch_number ?? '—' }}</td>
                                <td>{{ $batch->available_quantity }}</td>
                                <td>{{ $batch->manufacturing_date ?? '—' }}</td>
                                <td>{{ $batch->expiry_date ?? 'غير محدد' }}</td>
                                <td>{{ $batch->base_unit_cost }}</td>
                                <td>
                                    @if($expired)
                                        <span style="color:var(--error)">
                                            منتهية الصلاحية
                                        </span>
                                    @elseif($unknown)
                                        <span style="color:var(--warning)">
                                            صلاحية غير معروفة
                                        </span>
                                    @else
                                        <span style="color:var(--success)">
                                            صالحة حسب التاريخ
                                        </span>
                                    @endif
                                </td>
                            </tr>
                        @empty
                            <tr>
                                <td colspan="6" style="text-align:center">
                                    لا توجد دفعات مسجلة لهذه المادة.
                                </td>
                            </tr>
                        @endforelse
                        </tbody>
                    </table>
                </div>
                @can('update', $stockCount)
                    @include('inventory.stock-counts.batch-form')
                @endcan


                                @elseif(
                                    $editable &&
                                    $product &&
                                    $actual !== null &&
                                    $diff>0
                                )

                                    @can('update',$stockCount)

                                    @php

                                        $costReview=json_decode(
                                            $item->batch_review ?? 'null',true
                                        );

                                        $difference=$diff;

                                        $savedCost=
                                            ($costReview['type'] ?? null)==='untracked_cost'
                                            ? ($costReview['unit_cost'] ?? '')
                                            : '';

                                        $activeError=(string)old('supply_item_id')
                                            ===(string)$item->id;

                                    @endphp

                                                <form method="POST"
                  action="{{ route('stock-counts.update', $stockCount) }}"
                  style="border:1px solid var(--border);
                         border-radius:10px;
                         padding:14px;margin-bottom:12px">

                @csrf
                @method('PUT')

                <input type="hidden"
                       name="supply_item_id"
                       value="{{ $item->id }}">

                <strong>
                    {{ $item->product->name_ar ?: $item->product->name }}
                </strong>

                <div style="display:flex;gap:16px;
                            flex-wrap:wrap;margin:12px 0">

                    <span>
                        الكمية الدفترية:
                        {{ $item->system_quantity }}
                    </span>

                    <span>
                        الكمية الفعلية:
                        {{ $item->actual_quantity }}
                    </span>

                    <span>
                        الزيادة:
                        +{{ $difference }}
                    </span>

                    <span>
                        الوحدة:
                        {{ $item->product->unit }}
                    </span>

                </div>

                <div style="display:flex;gap:12px;
                            align-items:end;flex-wrap:wrap">

                    <label>
                        <small>تكلفة وحدة التخزين الأساسية</small>

                        <input type="number"
                               class="form-input"
                               name="supply_unit_cost"
                               value="{{ $activeError ? old('supply_unit_cost') : $savedCost }}"
                               min="0.0001"
                               step="0.0001"
                               required>
                    </label>

                    <button type="submit"
                            class="btn btn-gold btn-sm">
                        حفظ التكلفة
                    </button>

                </div>

                @if($savedCost !== '')
                    <p style="color:var(--success);margin-top:10px">
                        تكلفة الوحدة المحفوظة:
                        {{ number_format((float)$savedCost,4) }}
                    </p>
                @endif

                @if($activeError)
                    @foreach($errors->all() as $message)
                        <p style="color:var(--error)">
                            {{ $message }}
                        </p>
                    @endforeach
                @endif

            </form>

                                    @endcan

                                @else

                                    <p class="tsc-muted">
                                        لا توجد بيانات إضافية مطلوبة هنا.
                                    </p>

                                @endif

                            </div>

                        </td>

                    </tr>

                @endforeach

                </tbody>

            </table>

            <div id="tscEmpty" hidden
                 style="padding:30px;text-align:center"
                 class="tsc-muted">
                لا توجد مواد تطابق البحث.
            </div>

        </div>

        <div class="tsc-bottom">

            <span class="tsc-muted" id="tscVisibleCount">
                عرض {{ $total }} مادة
            </span>

            @if($editable)
            @can('approve',$stockCount)

                <div class="tsc-actions">

                    <span id="tscSelectedCount"
                          class="tsc-muted">
                        لم يتم تحديد مواد
                    </span>

                    <button type="submit"
                            id="tscApprove"
                            form="tscApprovalForm"
                            class="btn btn-gold"
                            disabled>
                        اعتماد المواد المحددة
                    </button>

                </div>

            @endcan
            @endif

        </div>

    </div>

    @if($editable)

        <p class="tsc-muted" style="margin:14px 0">
            حفظ الكميات أو الدفعات لا يغير المخزون.
            اعتماد المواد المحددة فقط يسجل حركات التسوية
            بعد التحقق النهائي من الأرصدة والصلاحية.
        </p>

    @endif

</div>

<script>
(function(){

    const root=document.getElementById('tscV17');

    if(!root)return;

    const rows=[...root.querySelectorAll('[data-sc-row]')];

    const details=new Map(
        [...root.querySelectorAll('[data-sc-detail]')]
            .map(el=>[el.dataset.scDetail,el])
    );

    const checks=[...root.querySelectorAll('[data-sc-check]')];

    const search=root.querySelector('#tscSearch');

    const selectAll=root.querySelector('#tscSelectAll');

    let filter='all';

    function sync(){

        const selected=checks.filter(
            el=>el.checked&&!el.disabled
        ).length;

        const label=root.querySelector('#tscSelectedCount');

        if(label)label.textContent=selected
            ? 'تم تحديد '+selected+' مادة'
            : 'لم يتم تحديد مواد';

        const approve=root.querySelector('#tscApprove');

        if(approve)approve.disabled=selected===0;

        const visible=checks.filter(
            el=>!el.disabled&&!el.closest('tr').hidden
        );

        if(selectAll){

            selectAll.checked=visible.length>0 &&
                visible.every(el=>el.checked);

            selectAll.indeterminate=visible.some(
                el=>el.checked
            )&&!selectAll.checked;

        }
    }

    function apply(){

        const query=search.value.trim().toLowerCase();

        let count=0;

        rows.forEach(row=>{

            const matchSearch=
                (row.dataset.search||'')
                    .toLowerCase().includes(query);

            const matchFilter=filter==='all'
                ||row.dataset.kind===filter
                ||(filter==='variance'&&row.dataset.variance==='1');

            const visible=matchSearch&&matchFilter;

            row.hidden=!visible;

            if(visible)count++;

            if(!visible){

                const detail=details.get(row.dataset.scRow);

                if(detail)detail.hidden=true;

                const toggle=row.querySelector('[data-sc-toggle]');

                if(toggle)toggle.setAttribute('aria-expanded','false');

                const check=row.querySelector('[data-sc-check]');

                if(check)check.checked=false;
            }
        });

        root.querySelector('#tscVisibleCount').textContent=
            'عرض '+count+' من '+rows.length+' مادة';

        root.querySelector('#tscEmpty').hidden=count!==0;

        sync();
    }

    search.addEventListener('input',apply);

    root.querySelectorAll('[data-filter]').forEach(button=>{

        button.addEventListener('click',()=>{

            filter=button.dataset.filter;

            root.querySelectorAll('[data-filter]')
                .forEach(el=>el.classList.toggle(
                    'active',el===button
                ));

            apply();
        });
    });

    root.querySelectorAll('[data-sc-toggle]').forEach(button=>{

        button.addEventListener('click',()=>{

            const id=button.dataset.scToggle;

            const detail=details.get(id);

            if(!detail)return;

            const open=detail.hidden;

            detail.hidden=!open;

            const row=rows.find(el=>el.dataset.scRow===id);

            row?.querySelector('[data-sc-toggle]')
                ?.setAttribute('aria-expanded',String(open));
        });
    });

    selectAll?.addEventListener('change',()=>{

        checks.forEach(el=>{

            if(!el.disabled&&!el.closest('tr').hidden){
                el.checked=selectAll.checked;
            }
        });

        sync();
    });

    checks.forEach(
        el=>el.addEventListener('change',sync)
    );

    const approval=root.querySelector('#tscApprovalForm');

    approval?.addEventListener('submit',event=>{

        const selected=checks.filter(
            el=>el.checked&&!el.disabled
        ).length;

        if(!selected||!confirm(
            'اعتماد '+selected+' مادة وتسجيل التسويات المخزنية؟'
        )){

            event.preventDefault();
        }
    });

    sync();

})();
</script>

@endsection
