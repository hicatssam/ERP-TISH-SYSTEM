@extends('layouts.app')
@section('title','المخزون الحالي')
@section('content')

{{-- TISH-CURRENT-STOCK-V18 --}}

@php
    $labels = [
        'available'=>'متوفر',
        'out'=>'نافد',
        'low'=>'مخزون منخفض',
        'expired'=>'منتهي الصلاحية',
        'undated'=>'صلاحية غير معروفة',
        'mismatch'=>'اختلاف رصيد الدفعات',
    ];

    $kinds = [
        'all'=>'كل أنواع المواد',
        'raw'=>'مواد خام',
        'semi'=>'نصف مصنعة',
        'finished'=>'منتجات جاهزة',
        'supply'=>'مستلزمات',
    ];

    $fmt = fn($n)=>rtrim(
        rtrim(number_format((float)$n,3,'.',','),'0'),
        '.'
    );
@endphp

<style>
.tiv{
    --iv-green:#39795b;
    --iv-red:#b65d55;
    --iv-amber:#b18a42;
    display:flex;
    flex-direction:column;
    gap:16px;
    direction:rtl;
}

.tiv h1,.tiv h2,.tiv p{margin:0}

.tiv-header{
    display:flex;
    flex-wrap:wrap;
    justify-content:space-between;
    align-items:center;
    gap:16px;
}

.tiv h1{
    font-size:1.6rem;
    font-weight:850;
}

.tiv-muted{
    color:var(--text-muted);
    font-size:.78rem;
}

.tiv-actions{
    display:flex;
    flex-wrap:wrap;
    align-items:center;
    gap:8px;
}

.tiv-grid{
    display:grid;
    grid-template-columns:repeat(4,minmax(0,1fr));
    gap:12px;
}

.tiv-kpi{
    display:block;
    padding:17px;
    background:var(--surface);
    border:1px solid var(--border);
    border-radius:12px;
    color:inherit;
    text-decoration:none;
}

.tiv-kpi strong{
    display:block;
    margin-top:9px;
    font-size:1.8rem;
    font-variant-numeric:tabular-nums;
}

.tiv-panel{
    background:var(--surface);
    border:1px solid var(--border);
    border-radius:12px;
    overflow:hidden;
}

.tiv-toolbar{
    display:flex;
    align-items:end;
    flex-wrap:wrap;
    padding:16px;
    gap:10px;
    border-bottom:1px solid var(--border);
}

.tiv-toolbar label{
    display:flex;
    flex-direction:column;
    gap:6px;
    font-size:.78rem;
}

.tiv-search{
    flex:1;
    min-width:200px;
}

.tiv-tabs{
    display:flex;
    gap:7px;
    flex-wrap:wrap;
    padding:12px 16px;
    border-bottom:1px solid var(--border);
}

.tiv-tab{
    border:1px solid var(--border);
    border-radius:7px;
    padding:7px 11px;
    text-decoration:none;
    color:inherit;
    font-size:.77rem;
}

.tiv-tab.active{
    background:rgba(57,121,91,.12);
    border-color:var(--iv-green);
    color:var(--iv-green);
    font-weight:700;
}

.tiv-table{
    width:100%;
    border-collapse:collapse;
    white-space:nowrap;
}

.tiv-table th,.tiv-table td{
    padding:12px 11px;
    border-bottom:1px solid var(--border);
    text-align:right;
}

.tiv-table th{
    background:var(--surface);
    font-size:.75rem;
    color:var(--text-muted);
}

.tiv-product{
    min-width:185px;
}

.tiv-product strong{
    display:block;
    font-size:.88rem;
}

.tiv-product small{
    display:block;
    margin-top:5px;
    color:var(--text-muted);
    font-size:.7rem;
}

.tiv-number{
    font-variant-numeric:tabular-nums;
    font-weight:650;
}

.tiv-green{color:var(--iv-green)}
.tiv-red{color:var(--iv-red)}
.tiv-amber{color:var(--iv-amber)}

.tiv-status{
    display:inline-flex;
    align-items:center;
    padding:5px 9px;
    border-radius:6px;
    font-size:.71rem;
    font-weight:700;
    background:rgba(128,128,128,.08);
}

.tiv-status::before{
    content:'';
    width:6px;
    height:6px;
    background:currentColor;
    border-radius:50%;
    margin-inline-end:6px;
}

.tiv-details td{
    background:rgba(128,128,128,.035);
    white-space:normal;
}

.tiv-batches{
    border:1px solid var(--border);
    border-radius:8px;
    padding:14px;
}

.tiv-meta{
    display:flex;
    flex-wrap:wrap;
    gap:18px;
    margin:12px 0;
}

.tiv-footer{
    padding:14px;
    border-top:1px solid var(--border);
    display:flex;
    flex-wrap:wrap;
    gap:12px;
    align-items:center;
    justify-content:space-between;
}

.tiv-alert{
    border:1px solid var(--border);
    border-inline-start:4px solid var(--iv-amber);
    border-radius:8px;
    padding:14px;
}

.tiv [hidden]{display:none!important}

@media(max-width:1000px){
    .tiv-grid{
        grid-template-columns:repeat(2,minmax(0,1fr));
    }
}

@media(max-width:540px){
    .tiv-grid{gap:8px}
    .tiv-kpi{padding:12px}
    .tiv-kpi strong{font-size:1.35rem}
    .tiv h1{font-size:1.3rem}
}

/* TISH-INVENTORY-UI-V19 */

/* Keep the inventory layout within available width */
.tiv,
.tiv-panel,
.tiv-grid,
.tiv-toolbar,
.tiv-tabs {
    min-width: 0;
    max-width: 100%;
    box-sizing: border-box;
}

.tiv {
    width: 100%;
    gap: 12px;
}

/* Compact summary cards */
.tiv-grid {
    gap: 10px;
}

.tiv-kpi {
    min-width: 0;
    padding: 12px 14px;
}

.tiv-kpi strong {
    margin-top: 5px;
    font-size: 1.55rem;
}

/* Compact filters */
.tiv-toolbar {
    padding: 12px;
    gap: 8px;
    align-items: flex-end;
}

.tiv-toolbar label {
    min-width: 0;
    gap: 4px;
    font-size: .75rem;
}

.tiv-toolbar input:not([type="checkbox"]):not([type="radio"]),
.tiv-toolbar select {
    min-width: 0;
    max-width: 100%;
    height: 42px !important;
    min-height: 42px !important;
    padding-block: 6px !important;
    font-size: .82rem;
}

.tiv-toolbar button {
    min-height: 40px;
}

.tiv-search {
    flex: 1 1 180px;
    min-width: 150px;
}

/* Stock filter tabs */
.tiv-tabs {
    padding: 10px 12px;
    gap: 6px;
}

.tiv-tab {
    padding: 6px 9px;
    font-size: .75rem;
}

.tiv-tab.active[href*="stock=out"],
.tiv-tab.active[href*="stock=expired"] {
    color: var(--iv-red);
    background: rgba(182,93,85,.09);
    border-color: var(--iv-red);
}

.tiv-tab.active[href*="stock=low"] {
    color: var(--iv-amber);
    background: rgba(177,138,66,.10);
    border-color: var(--iv-amber);
}

/* Main stock table: scroll instead of clipping */
.tiv .tiv-stock-scroll {
    display: block;
    width: 100%;
    max-width: 100%;
    min-width: 0;
    overflow-x: auto !important;
    overscroll-behavior-x: contain;
    scrollbar-width: auto;
    scrollbar-color: var(--iv-red) var(--surface);
    direction: rtl;
}

.tiv-stock-scroll::-webkit-scrollbar {
    height: 10px;
}

.tiv-stock-scroll::-webkit-scrollbar-thumb {
    background: #b65d55;
    border-radius: 8px;
}

.tiv .tiv-stock-main {
    width: 100%;
    min-width: 960px;
    border-collapse: separate;
    border-spacing: 0;
    table-layout: auto;
}

/* Compact cells without removing columns */
.tiv-stock-main > thead > tr > th,
.tiv-stock-main > tbody > tr > td {
    padding: 9px 7px;
    vertical-align: middle;
    font-size: .79rem;
}

.tiv-stock-main > thead > tr > th {
    white-space: normal;
    font-size: .72rem;
    line-height: 1.4;
    font-weight: 750;
}

/* Product and branch names can wrap */
.tiv-stock-main > tbody > tr:not(.tiv-details) > td:first-child,
.tiv-stock-main > tbody > tr:not(.tiv-details) > td:nth-child(2) {
    white-space: normal;
}

.tiv-stock-main .tiv-product {
    min-width: 145px;
    max-width: 220px;
}

.tiv-stock-main .tiv-product strong {
    font-size: .82rem;
    line-height: 1.5;
}

.tiv-stock-main .tiv-product small {
    font-size: .66rem;
    margin-top: 3px;
    overflow-wrap: anywhere;
}

.tiv-stock-main .tiv-product img {
    width: 42px !important;
    height: 42px !important;
    object-fit: cover;
    border-radius: 8px;
}

.tiv-stock-main .tiv-number {
    font-size: .82rem;
}

/* Sticky product and details columns */
@media (min-width: 700px) {

    .tiv-stock-main > thead > tr > th:first-child,
    .tiv-stock-main > tbody > tr:not(.tiv-details) >
    td:first-child:not([colspan]) {
        position: sticky;
        right: 0;
        z-index: 2;
        background: var(--surface);
        box-shadow: -4px 0 8px rgba(0,0,0,.035);
    }

    .tiv-stock-main > thead > tr > th:last-child,
    .tiv-stock-main > tbody > tr:not(.tiv-details) >
    td:last-child:not([colspan]) {
        position: sticky;
        left: 0;
        z-index: 2;
        background: var(--surface);
        box-shadow: 4px 0 8px rgba(0,0,0,.035);
    }

    .tiv-stock-main > thead > tr > th:first-child,
    .tiv-stock-main > thead > tr > th:last-child {
        z-index: 3;
    }
}

/* Hover state */
.tiv-stock-main > tbody > tr:not(.tiv-details):hover > td {
    background: color-mix(
        in srgb,
        var(--theme-primary, #881337) 3%,
        var(--surface)
    );
}

/* Expanded batch details stay readable */
.tiv-details .table-wrap {
    max-width: 100%;
    overflow-x: auto;
}

.tiv-status {
    font-size: .69rem;
    padding: 4px 7px;
}

.tiv-footer {
    padding: 10px 12px;
}

@media (max-width: 699px) {
    .tiv-stock-main {
        min-width: 940px !important;
    }

    .tiv-toolbar label {
        flex: 1 1 125px;
    }

    .tiv-search {
        flex: 1 1 100%;
    }

    .tiv-grid {
        grid-template-columns: repeat(2,minmax(0,1fr));
    }

    .tiv-tabs {
        overflow-x: auto;
        flex-wrap: nowrap;
    }

    .tiv-tab {
        flex-shrink: 0;
    }
}

@media (min-width: 1600px) {
    .tiv-stock-main > thead > tr > th,
    .tiv-stock-main > tbody > tr > td {
        padding: 11px 10px;
    }
}

/* END TISH-INVENTORY-UI-V19 */

</style>

<div class="tiv" id="tivV18">

    <div class="tiv-header">

        <div>
            <div class="tiv-muted">
                المخزون / المخزون الحالي
            </div>

            <h1>مركز المخزون الحالي</h1>

            <p class="tiv-muted" style="margin-top:6px">

                {{ $showAllLocations
                    ? 'جميع المواقع والفروع'
                    : ($location?->name ?? '—') }}

                · الرصيد الفعلي المسجل بالنظام

            </p>
        </div>

        <div class="tiv-actions">

            @if(\Illuminate\Support\Facades\Route::has('stock-counts.index'))

                <a class="btn btn-outline btn-sm"
                   href="{{ route('stock-counts.index') }}">
                    جرد المخزون
                </a>

            @endif

            <a class="btn btn-gold btn-sm"
               href="{{ request()->fullUrl() }}">
                تحديث الأرصدة
            </a>

        </div>

    </div>

    <div class="tiv-grid">

        <div class="tiv-kpi">

            <span class="tiv-muted">
                القيمة الدفترية المسجلة
            </span>

            <strong>
                ₪{{ number_format($summary['value'],2) }}
            </strong>

            <small class="tiv-muted">
                تشمل الأرصدة غير الصالحة المسجلة
            </small>

        </div>

        <a class="tiv-kpi"
           href="{{ request()->fullUrlWithQuery(['stock'=>'available','page'=>1]) }}">

            <span class="tiv-muted">مواد متوفرة</span>

            <strong class="tiv-green">
                {{ $summary['available'] }}
            </strong>

            <small class="tiv-muted">
                لها رصيد صالح ومتاح
            </small>

        </a>

        <a class="tiv-kpi"
           href="{{ request()->fullUrlWithQuery(['stock'=>'out','page'=>1]) }}">

            <span class="tiv-muted">مواد غير متوفرة</span>

            <strong class="tiv-red">
                {{ $summary['out'] }}
            </strong>

            <small class="tiv-muted">
                المتاح للاستخدام يساوي صفر
            </small>

        </a>

        <a class="tiv-kpi"
           href="{{ request()->fullUrlWithQuery(['stock'=>'expired','page'=>1]) }}">

            <span class="tiv-muted">
                مواد لها دفعات منتهية
            </span>

            <strong class="tiv-amber">
                {{ $summary['expired'] }}
            </strong>

            <small class="tiv-muted">
                لا تدخل في الرصيد الصالح
            </small>

        </a>

    </div>

    @if(
        $summary['unknown_cost'] ||
        $summary['mismatch'] ||
        $summary['undated']
    )

        <div class="tiv-alert">

            <strong>تنبيهات تحتاج المراجعة</strong>

            <div class="tiv-meta">

                @if($summary['unknown_cost'])

                    <span>
                        مواد برصيد موجب دون تكلفة موجبة:
                        {{ $summary['unknown_cost'] }}
                    </span>

                @endif

                @if($summary['mismatch'])

                    <span class="tiv-red">
                        اختلاف رصيد الدفعات:
                        {{ $summary['mismatch'] }}
                    </span>

                @endif

                @if($summary['undated'])

                    <span>
                        صلاحية غير معروفة:
                        {{ $summary['undated'] }}
                    </span>

                @endif

            </div>

            <p class="tiv-muted">
                القيمة الدفترية لا تمثل قيمة نهائية مكتملة
                عندما توجد أرصدة دون تكلفة.
            </p>

        </div>

    @endif

    <div class="tiv-panel">

        <form method="GET" class="tiv-toolbar">

            @if(auth()->user()?->isAdmin())

                <label>

                    الموقع

                    <select name="location_id" class="form-input">

                        <option value="">جميع المواقع</option>

                        @foreach($locations as $loc)

                            <option value="{{ $loc->id }}"
                                @selected($location?->id == $loc->id)>

                                {{ $loc->name }}

                            </option>

                        @endforeach

                    </select>

                </label>

            @endif

            <label class="tiv-search">

                البحث

                <input name="q"
                       class="form-input"
                       value="{{ $search }}"
                       placeholder="اسم المادة، SKU، باركود">

            </label>

            <label>

                نوع المادة

                <select name="kind" class="form-input">

                    @foreach($kinds as $value=>$label)

                        <option value="{{ $value }}"
                            @selected($kind===$value)>

                            {{ $label }}

                        </option>

                    @endforeach

                </select>

            </label>

            <label>

                الفئة

                <select name="category_id" class="form-input">

                    <option value="">كل الفئات</option>

                    @foreach($categories as $id=>$name)

                        @if($id)

                            <option value="{{ $id }}"
                                @selected($categoryId==(int)$id)>

                                {{ $name }}

                            </option>

                        @endif

                    @endforeach

                </select>

            </label>

            <label>

                الترتيب

                <select name="sort" class="form-input">

                    <option value="name"
                        @selected($sort==='name')>
                        الاسم
                    </option>

                    <option value="alerts"
                        @selected($sort==='alerts')>
                        التنبيهات أولاً
                    </option>

                    <option value="value_desc"
                        @selected($sort==='value_desc')>
                        القيمة الأعلى
                    </option>

                    <option value="available_desc"
                        @selected($sort==='available_desc')>
                        الكمية الأعلى
                    </option>

                </select>

            </label>

            <label>

                عدد النتائج

                <select name="per_page" class="form-input">

                    @foreach([30,50,100] as $n)

                        <option value="{{ $n }}"
                            @selected($perPage===$n)>

                            {{ $n }}

                        </option>

                    @endforeach

                </select>

            </label>

            <input type="hidden"
                   name="stock"
                   value="{{ $state }}">

            <label style="flex-direction:row;align-items:center">

                <input type="checkbox"
                       name="include_inactive"
                       value="1"
                       @checked(request()->boolean('include_inactive'))>

                المواد غير المفعلة

            </label>

            <button type="submit" class="btn btn-gold">
                تطبيق
            </button>

            <a class="btn btn-ghost"
               href="{{ route('inventory.index') }}">
                مسح الفلاتر
            </a>

        </form>

        <div class="tiv-tabs">

            @foreach([
                'all'=>'الكل',
                'available'=>'متوفر',
                'out'=>'غير متوفر',
                'low'=>'منخفض',
                'expired'=>'منتهي',
                'undated'=>'بدون صلاحية',
                'mismatch'=>'اختلاف الدفعات',
                'missing'=>'بلا سجل مخزون',
            ] as $value=>$label)

                <a class="tiv-tab {{ $state===$value?'active':'' }}"
                   href="{{ request()->fullUrlWithQuery(['stock'=>$value,'page'=>1]) }}">

                    {{ $label }}

                    {{ $summary[$value==='all'?'total':$value] ?? 0 }}

                </a>

            @endforeach

        </div>

        <div class="table-wrap tiv-stock-scroll">

            <table class="tiv-table tiv-stock-main">

                <thead>

                    <tr>

                        <th>المادة</th>

                        @if($showAllLocations)
                            <th>الموقع</th>
                        @endif

                        <th>الوحدة</th>
                        <th>الرصيد الدفتري</th>
                        <th>المتاح</th>
                        <th>المحجوز</th>
                        <th>المنتهي</th>
                        <th>تكلفة الوحدة</th>
                        <th>قيمة الرصيد</th>
                        <th>الحالة</th>
                        <th>التفاصيل</th>

                    </tr>

                </thead>

                <tbody>

                @forelse($paginator as $row)

                    @php

                        $key = $row['location_id']
                            .':'.$row['product_id'];

                        $batches = $batchMap->get(
                            $key,collect()
                        );

                        $statusClass = match($row['state']){

                            'available'=>'tiv-green',
                            'low','undated'=>'tiv-amber',

                            default=>'tiv-red',
                        };

                    @endphp

                    <tr>

                        <td class="tiv-product">

                            <strong>{{ $row['name'] }}</strong>

                            <small>
                                #{{ $row['product_id'] }}
                                · {{ $row['category'] }}
                            </small>

                            @if($row['sku'])
                                <small>{{ $row['sku'] }}</small>
                            @endif

                            @unless($row['active'])
                                <small>غير مفعل</small>
                            @endunless

                        </td>

                        @if($showAllLocations)
                            <td>{{ $row['location'] }}</td>
                        @endif

                        <td>{{ $row['unit'] }}</td>

                        <td class="tiv-number">
                            {{ $fmt($row['on_hand']) }}
                        </td>

                        <td class="tiv-number {{ $row['available']>0?'tiv-green':'tiv-red' }}">
                            {{ $fmt($row['available']) }}
                        </td>

                        <td class="tiv-number">
                            {{ $fmt($row['reserved']) }}
                        </td>

                        <td class="tiv-number {{ $row['expired']>0?'tiv-red':'' }}">
                            {{ $fmt($row['expired']) }}
                        </td>

                        <td class="tiv-number">
                            {{ $row['cost']>0
                                ? '₪'.$fmt($row['cost'])
                                : '—' }}
                        </td>

                        <td class="tiv-number">
                            {{ $row['on_hand']>0 && $row['cost']<=0
                                ? 'غير مكتملة'
                                : '₪'.number_format($row['value'],2) }}
                        </td>

                        <td>

                            <span class="tiv-status {{ $statusClass }}">
                                {{ $labels[$row['state']] }}
                            </span>

                            @unless($row['has_inventory'])
                                <small class="tiv-muted" style="display:block">
                                    بلا سجل مخزون
                                </small>
                            @endunless

                        </td>

                        <td>

                            <button type="button"
                                class="btn btn-outline btn-sm"
                                data-inv-toggle="{{ $key }}"
                                aria-expanded="false">

                                عرض التفاصيل

                            </button>

                        </td>

                    </tr>

                    <tr class="tiv-details"
                        data-inv-detail="{{ $key }}"
                        hidden>

                        <td colspan="{{ $showAllLocations?11:10 }}">

                            <div class="tiv-batches">

                                <strong>{{ $row['name'] }}</strong>

                                <div class="tiv-meta">

                                    <span>
                                        النوع:
                                        {{ $kinds[$row['kind']] }}
                                    </span>

                                    <span>
                                        الحد الأدنى:
                                        {{ $fmt($row['minimum']) }}
                                    </span>

                                    <span>
                                        تالف:
                                        {{ $fmt($row['damaged']) }}
                                    </span>

                                    <span>
                                        قيد النقل:
                                        {{ $fmt($row['in_transit']) }}
                                    </span>

                                    <span>
                                        صلاحية غير معروفة:
                                        {{ $fmt($row['undated']) }}
                                    </span>

                                </div>

                                @if($row['batch_mismatch'])

                                    <p class="tiv-red">
                                        الرصيد غير مطابق للدفعات.
                                        يلزم إجراء تسوية مخزنية.
                                    </p>

                                @endif

                                @if($row['tracked'])

                                    <div class="table-wrap">

                                        <table class="tiv-table">

                                            <thead>
                                                <tr>
                                                    <th>رقم الدفعة</th>
                                                    <th>الرصيد</th>
                                                    <th>الإنتاج</th>
                                                    <th>الصلاحية</th>
                                                    <th>تكلفة الوحدة</th>
                                                    <th>الحالة</th>
                                                </tr>
                                            </thead>

                                            <tbody>

                                            @forelse($batches as $batch)

                                                @php

                                                    $expired =
                                                        $batch->expiry_date &&
                                                        \Illuminate\Support\Carbon::parse(
                                                            $batch->expiry_date
                                                        )->toDateString() <
                                                        today()->toDateString();

                                                @endphp

                                                <tr>

                                                    <td>{{ $batch->batch_number }}</td>

                                                    <td>{{ $fmt($batch->available_quantity) }}</td>

                                                    <td>{{ $batch->manufacturing_date ?? '—' }}</td>

                                                    <td>{{ $batch->expiry_date ?? 'غير محدد' }}</td>

                                                    <td>₪{{ $fmt($batch->base_unit_cost) }}</td>

                                                    <td class="{{ $expired?'tiv-red':'tiv-muted' }}">

                                                        {{ $expired
                                                            ? 'منتهية'
                                                            : ($batch->expiry_date
                                                                ? 'صالحة حسب التاريخ'
                                                                : 'بدون تاريخ صلاحية') }}

                                                    </td>

                                                </tr>

                                            @empty

                                                <tr>
                                                    <td colspan="6">
                                                        لا توجد دفعات برصيد موجب.
                                                    </td>
                                                </tr>

                                            @endforelse

                                            </tbody>

                                        </table>

                                    </div>

                                @else

                                    <p class="tiv-muted">
                                        المادة لا تتبع نظام الدفعات.
                                    </p>

                                @endif

                            </div>

                        </td>

                    </tr>

                @empty

                    <tr>

                        <td colspan="{{ $showAllLocations?11:10 }}"
                            style="padding:35px;text-align:center">

                            لا توجد مواد تطابق الفلاتر.

                        </td>

                    </tr>

                @endforelse

                </tbody>

            </table>

        </div>

        <div class="tiv-footer">

            <span class="tiv-muted">

                عرض {{ $paginator->firstItem() ?? 0 }}
                – {{ $paginator->lastItem() ?? 0 }}

                من {{ $paginator->total() }} مادة/موقع

            </span>

            {{ $paginator->links() }}

        </div>

    </div>

    <p class="tiv-muted">

        المتاح المخزني محسوب من محرك الصلاحية والدفعات
        بعد استبعاد الكميات غير الصالحة والمحجوزة.
        لا تعني الكمية المتاحة بالضرورة أن المنتج منشور للبيع.
        تعديل المخزون يتم من خلال المستندات المعتمدة.

    </p>

</div>

<script>
(function(){

    const root=document.getElementById('tivV18');

    if(!root)return;

    const details=new Map(
        [...root.querySelectorAll('[data-inv-detail]')]
            .map(el=>[el.dataset.invDetail,el])
    );

    root.querySelectorAll('[data-inv-toggle]')
        .forEach(button=>{

            button.addEventListener('click',()=>{

                const row=details.get(
                    button.dataset.invToggle
                );

                if(!row)return;

                const open=row.hidden;

                row.hidden=!open;

                button.setAttribute(
                    'aria-expanded',String(open)
                );

                button.textContent=open
                    ?'إغلاق التفاصيل'
                    :'عرض التفاصيل';

            });

        });

})();
</script>

@endsection
