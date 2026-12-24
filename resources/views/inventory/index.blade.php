@extends('layouts.app')
@section('title','المخزون الحالي')
@section('content')
@if($errors->any())
    <div class="alert alert-error" role="alert" style="margin-bottom:1rem">
        @foreach(array_unique($errors->all()) as $error)<div>{{ $error }}</div>@endforeach
    </div>
@endif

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

            @if(\App\Http\Controllers\Procurement\QuickReceiptController::allows(auth()->user()))
                <a class="btn btn-gold" href="{{ route('procurement.receive') }}">استلام بضاعة</a>
            @endif

            @can('inventory.count')
                <a class="btn btn-outline"
                   href="{{ route('inventory.entry', array_filter(['location_id' => $location?->id])) }}">
                    إدخال وجرد المخزون
                </a>
            @endcan

            <a class="btn btn-outline" href="{{ route('inventory.movements') }}">حركات المخزون</a>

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

        
<div class="tish-v11-tools">

    <button type="button"
            class="btn btn-outline"
            data-tish-export>
        تصدير الصفحة CSV
    </button>

    <button type="button"
            class="btn btn-outline"
            data-tish-print>
        طباعة الصفحة
    </button>

</div>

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
                'negative'=>'رصيد سالب',
                'unknown_cost'=>'تكلفة ناقصة',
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

                @php
                    $canWriteOff = auth()->user()->isAdmin() || auth()->user()->can('inventory.adjust');
                @endphp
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

                        <td class="tiv-number {{ $row['on_hand']<0?'tiv-red':'' }}">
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

                            @if($canWriteOff && $row['on_hand'] > 0)
                                <button type="button"
                                    class="btn btn-ghost btn-sm"
                                    data-write-off="{{ $row['product_id'] }}"
                                    data-location="{{ $row['location_id'] }}"
                                    data-name="{{ $row['name'] }}"
                                    data-unit="{{ $row['unit'] }}"
                                    data-max="{{ $row['on_hand'] }}">
                                    هدر / تلف
                                </button>
                            @endif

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


<style>
/* TISH-INVENTORY-V11 */






.tish-v11-tools {
    display:flex;
    align-items:center;
    flex-wrap:wrap;
    gap:8px;
    margin:14px 0;
}

.tish-v11-tools .btn {
    min-height:36px;
    border-radius:8px;
    padding:7px 13px;
    cursor:pointer;
}

#tivV18 .tiv-stock-scroll {
    max-height:70vh;
    overflow:auto!important;
    border:1px solid #e5dce0;
    border-radius:10px;
}

#tivV18 .tiv-stock-main > thead > tr > th {
    position:sticky;
    top:0;
    z-index:4;
    background:#881337!important;
    color:white!important;
    padding:12px 9px!important;
    white-space:nowrap;
}

#tivV18 .tiv-stock-main > tbody > tr:not(.tiv-details):hover {
    background:#fff4f7;
}

#tivV18 .tiv-stock-main > tbody > tr > td {
    padding:11px 9px!important;
}

#tivV18 .tiv-number {
    font-variant-numeric:tabular-nums;
    font-weight:600;
}

#tivV18 .tiv-product strong {
    font-size:14px;
    font-weight:750;
}

#tivV18 .tiv-tabs {
    display:flex;
    flex-wrap:wrap;
    gap:7px;
    padding:10px 0;
}

#tivV18 .tiv-tab {
    padding:8px 12px;
    border-radius:8px;
    font-size:12px;
}

#tivV18 .tiv-tab.active {
    background:#881337!important;
    color:white!important;
    border-color:#881337!important;
}

#tivV18 input,
#tivV18 select {
    min-height:36px;
    border-radius:8px;
}

.tish-opening-v11-table {
    border-collapse:separate;
    border-spacing:0;
}

.tish-opening-v11-table > thead > tr > th {
    background:#881337!important;
    color:white!important;
    white-space:nowrap;
    padding:12px 8px!important;
}

.tish-opening-v11-table > tbody > tr > td {
    padding:12px 8px!important;
}

.tish-opening-v11-table > tbody > tr:hover {
    background:#fff4f7;
}

.tish-v11-reference {
    max-width:220px;
    overflow-wrap:anywhere;
}

.tish-v11-reference summary {
    cursor:pointer;
    color:#881337;
    font-size:12px;
    font-weight:600;
}

.tish-v11-units {
    font-size:15px!important;
    line-height:1.6!important;
    white-space:normal!important;
}

@media(max-width:900px) {
}

@media(max-width:480px) {
}

@media print {
    .tish-v11-tools,
    #tivV18 form,
    #tivV18 .tiv-tabs,
    #tivV18 .tiv-footer,
    [data-inv-toggle] {
        display:none!important;
    }

    #tivV18 .tiv-stock-scroll {
        max-height:none!important;
        overflow:visible!important;
    }

    table {
        font-size:10px!important;
    }

    tr {
        break-inside:avoid;
    }
}
</style>

<script>
(function(){
    const isOpening =
        location.pathname.replace(/\/+$/,'') === '/opening-stock';

    const root = document.getElementById('tivV18');

    const table = isOpening
        ? document.querySelector('.tish-opening-v11-table')
        : root?.querySelector('.tiv-stock-main');

    if(!table) return;

    function safeCSV(value){
        let text = String(value ?? '')
            .replace(/\s+/g,' ')
            .trim();

        // Protect spreadsheet users from formula injection.
        if(/^[=+@\-]/.test(text)){
            if(!/^-?\d+(\.\d+)?$/.test(text)){
                text = "'" + text;
            }
        }

        return '"' + text.replace(/"/g,'""') + '"';
    }

    function exportPage(){
        const lines = [];

        Array.from(table.rows).forEach(row=>{
            if(row.hidden ||
               row.classList.contains('tiv-details')){
                return;
            }

            const cells = Array.from(row.cells);

            if(!cells.length) return;

            lines.push(
                cells.map(cell=>
                    safeCSV(cell.textContent)
                ).join(',')
            );
        });

        const blob = new Blob(
            ['\uFEFF'+lines.join('\r\n')],
            {type:'text/csv;charset=utf-8;'}
        );

        const url = URL.createObjectURL(blob);
        const link = document.createElement('a');

        link.href=url;
        link.download=(
            isOpening?'opening-stock':'current-stock'
        )+'-'+new Date().toISOString().slice(0,10)+'.csv';

        document.body.appendChild(link);
        link.click();
        link.remove();

        setTimeout(()=>URL.revokeObjectURL(url),1000);
    }

    document.querySelectorAll('[data-tish-export]')
        .forEach(button=>{
            button.addEventListener('click',exportPage);
        });

    document.querySelectorAll('[data-tish-print]')
        .forEach(button=>{
            button.addEventListener('click',()=>window.print());
        });
})();
</script>

@if($canWriteOff)
<dialog class="tiv-write-off" id="writeOff">
    <form method="POST" action="{{ route('inventory.adjust') }}" data-confirm-bypass="1">
        @csrf
        <input type="hidden" name="token" value="{{ \Illuminate\Support\Str::uuid() }}">
        <input type="hidden" name="location_id">
        <input type="hidden" name="product_id">
        <h2>إخراج من المخزون: <span data-name></span></h2>
        <label class="form-label" for="writeOffQuantity">الكمية (<span data-unit></span>)</label>
        <input class="form-input" id="writeOffQuantity" name="quantity" type="number" min="0.001" step="0.001" inputmode="decimal" required>
        <small>الموجود <span dir="ltr" data-max></span></small>
        <fieldset class="tiv-reasons">
            <legend class="form-label">السبب</legend>
            @foreach(\App\Services\Inventory\StockEntryService::WRITE_OFF_REASONS as $reason)
                <label><input type="radio" name="reason" value="{{ $reason->value }}" @checked($loop->first)> {{ $reason->label() }}</label>
            @endforeach
        </fieldset>
        <input class="form-input" name="note" maxlength="255" placeholder="ملاحظة (اختياري)" aria-label="ملاحظة">
        <div class="tiv-actions">
            <button type="submit" class="btn btn-gold">إخراج الكمية</button>
            <button type="button" class="btn btn-ghost" data-close>رجوع</button>
        </div>
    </form>
</dialog>
<style>
.tiv-write-off{margin:auto;width:min(430px,calc(100vw - 2rem));padding:1.25rem;border:0;border-radius:14px;background:var(--surface);color:inherit}
.tiv-write-off::backdrop{background:rgba(20,8,12,.55)}
.tiv-write-off form{display:grid;gap:.7rem}
.tiv-write-off h2{margin:0;font-size:1.1rem}
.tiv-write-off .tiv-reasons{display:grid;grid-template-columns:1fr 1fr;gap:.4rem;margin:0;padding:0;border:0}
.tiv-write-off .tiv-reasons label{display:flex;gap:.5rem;align-items:center;min-height:44px;padding:0 .75rem;border:1px solid var(--border);border-radius:10px}
</style>
<script>
(() => {
    const dialog = document.getElementById('writeOff');
    const form = dialog.querySelector('form');
    document.addEventListener('click', (event) => {
        const button = event.target.closest('[data-write-off]');
        if (!button) return;
        form.elements.product_id.value = button.dataset.writeOff;
        form.elements.location_id.value = button.dataset.location;
        form.elements.quantity.value = '';
        form.elements.quantity.max = button.dataset.max;
        ['name', 'unit', 'max'].forEach((key) => { dialog.querySelector(`[data-${key}]`).textContent = button.dataset[key]; });
        dialog.showModal();
        form.elements.quantity.focus();
    });
    dialog.querySelector('[data-close]').addEventListener('click', () => dialog.close());
    form.addEventListener('submit', () => { form.querySelector('[type=submit]').disabled = true; });
})();
</script>
@endif
@endsection
