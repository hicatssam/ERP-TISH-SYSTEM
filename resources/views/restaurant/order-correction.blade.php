<!DOCTYPE html>
<html lang="ar" dir="rtl">
<head>
    <meta charset="UTF-8">
    <meta name="viewport"
          content="width=device-width, initial-scale=1">
    <title>متابعة الطلب | TISH</title>

    <style>
        *{box-sizing:border-box}
        body{
            margin:0;
            padding:22px;
            font-family:Arial,sans-serif;
            background:#f8f4f5;
            color:#38232c;
        }
        .wrap{max-width:680px;margin:auto}
        .panel{
            padding:18px;
            margin-bottom:12px;
            border:1px solid #e8dce0;
            border-radius:13px;
            background:#fff;
        }
        h1{font-size:21px;margin:0 0 10px}
        .tish-amend-item{border-bottom:1px solid #e8dce0}
        .tish-amend-item summary{display:flex;justify-content:space-between;align-items:center;gap:10px;min-height:52px;cursor:pointer;font-weight:700}
        .tish-amend-item summary::before{content:'▾';color:#97143c}
        .tish-amend-item summary span{flex:1}
        h2{font-size:16px;margin:0 0 12px}
        .muted{color:#85737b;font-size:12px}
        .grid{
            display:grid;
            grid-template-columns:repeat(2,minmax(0,1fr));
            gap:8px;
        }
        label{
            display:block;
            font-size:13px;
            font-weight:700;
            margin:12px 0 6px;
        }
        input:not([type=checkbox]),select,textarea{
            width:100%;
            padding:11px;
            font:inherit;
            border:1px solid #e1d4d9;
            border-radius:8px;
            background:#fff;
        }
        textarea{resize:vertical}
        .btn{
            display:inline-flex;
            justify-content:center;
            align-items:center;
            padding:12px;
            border:1px solid #98143c;
            border-radius:8px;
            background:#98143c;
            color:#fff;
            font:inherit;
            font-size:13px;
            font-weight:700;
            text-decoration:none;
            cursor:pointer;
        }
        .outline{background:#fff;color:#98143c}
        .full{width:100%;margin-top:12px}
        .row{
            display:flex;
            align-items:center;
            justify-content:space-between;
            gap:10px;
            padding:9px 0;
            border-bottom:1px solid #eee;
        }
        .notice{
            background:#eff8f1;
            color:#176536;
            padding:12px;
            border-radius:8px;
            font-size:13px;
            line-height:1.7;
        }
        .error{background:#fff0f0;color:#a52032}
        .receipt{
            width:72mm;
            max-width:100%;
            padding:4mm;
            margin:0 auto 16px;
            border:1px solid #ddd;
            background:#fff;
            color:#111;
            font-size:12px;
            line-height:1.6;
            overflow-wrap:anywhere;
        }
        .receipt h2{text-align:center;font-size:18px}
        .receipt strong{font-size:14px}
        .receipt hr{border:0;border-top:1px dashed #333}
        @media print{
            @page{size:80mm auto;margin:0}
            body{background:#fff;padding:0;margin:0}
            .no-print{display:none!important}
            .receipt{
                margin:0 auto;
                border:0;
                padding:2mm;
                width:72mm;
                max-width:100%;
            }
        }

/* TISH-POS-CORRECTION-UX-V5084 */
@media screen{
 body.tish5084{background:#f6f3f4;padding:14px;color:#38232c;font-family:system-ui,-apple-system,"Segoe UI",Arial,sans-serif;font-size:14px}
 .tish5084 .wrap{max-width:1040px}
 .tish5084 .panel{padding:16px 20px;margin-bottom:12px;border-radius:13px;box-shadow:0 2px 8px #38232c08}
 .tish5084 h1{font-size:20px;line-height:1.5;margin:0}
 .tish5084 h2{font-size:17px;line-height:1.5}
 .tish5084 .muted{font-size:12px;color:#74616a;line-height:1.7}
 .tish5084 .btn{min-height:38px;padding:9px 14px;font-size:13px;transition:background .15s ease}
 .tish5084 .btn:focus-visible,.tish5084 button:focus-visible,.tish5084 input:focus-visible,.tish5084 textarea:focus-visible,.tish5084 select:focus-visible{outline:2px solid #98143c;outline-offset:2px}
 .tish5084 .btn.outline:hover{background:#fff2f6}
 .tish5084 .btn:not(.outline):hover:not(:disabled){background:#79102e}
 .tish5084 .btn:disabled{opacity:.55;cursor:not-allowed}
 .tish5084 label{font-size:13px;margin:8px 0 5px}
 .tish5084 input:not([type=checkbox]),.tish5084 textarea,.tish5084 select{font-size:14px;padding:10px 12px;border-color:#ded4d9;border-radius:8px}
 .tish5084 input::placeholder,.tish5084 textarea::placeholder{color:#9a8992}
 .tish5084 .tish5084-nav{display:flex;gap:8px;flex-wrap:wrap;margin-top:10px}
 .tish5084 .tish5084-nav .btn{flex:1 1 160px}
 .tish5084 .tish5084-tabs{display:flex;gap:6px;padding:5px;background:#eee6e9;border:1px solid #e5dce0;border-radius:11px;margin:0 0 12px}
 .tish5084 .tish5084-tabs button{flex:1;min-height:40px;border:0;background:transparent;color:#64525c;font:inherit;font-weight:650;border-radius:8px;cursor:pointer}
 .tish5084 .tish5084-tabs button[aria-pressed=true]{background:#fff;color:#98143c;box-shadow:0 1px 5px #39232e15}
 .tish5084 .tish5084-fields{display:grid;grid-template-columns:repeat(2,minmax(0,1fr));gap:8px 14px}
 .tish5084 .tish5084-fields .tish5084-span{grid-column:1/-1}
 .tish5084 .tish5084-save{display:flex;align-items:center;justify-content:space-between;gap:12px;flex-wrap:wrap;margin-top:12px;padding-top:12px;border-top:1px solid #eee4e8}
 .tish5084 .tish5084-save .btn{min-width:185px}
 .tish5084 .tish-amend-form{padding:12px!important;background:#fdfbfc}
 .tish5084 [hidden]{display:none!important}
 @media(max-width:650px){
   body.tish5084{padding:8px}
   .tish5084 .panel{padding:12px}
   .tish5084 .tish5084-fields{grid-template-columns:1fr}
   .tish5084 .tish5084-save .btn{width:100%}
   .tish5084 .tish5084-tabs button{font-size:12px}
 }
 @media(prefers-reduced-motion:reduce){.tish5084 .btn{transition:none}}
}

    </style>

<style id="tish-order-management-ux-v50963">

/* TISH-ORDER-MANAGEMENT-UX-V50963 */

:root {
    --om-brand:#98143c;
    --om-text:#292027;
    --om-muted:#756b70;
    --om-border:#e8dce1;
    --om-soft:#f9f5f7;
}

body.tish50963-management {
    background:#f5f2f4!important;
    color:var(--om-text)!important;
    font-size:14px!important;
    line-height:1.6;
}

.tish50963-management .panel {
    background:#fff!important;
    border:1px solid var(--om-border)!important;
    border-radius:13px!important;
    padding:16px!important;
    margin-bottom:10px!important;
    box-shadow:0 2px 8px #30202906!important;
    min-width:0;
}

.tish50963-management .panel h1 {
    font-size:20px!important;
    font-weight:850!important;
    margin:0 0 10px!important;
}

.tish50963-management .panel h2 {
    font-size:17px!important;
    font-weight:800!important;
    margin:0 0 8px!important;
}

.tish50963-management .muted {
    font-size:12px!important;
    line-height:1.6!important;
    color:var(--om-muted)!important;
}

.tish50963-management .panel p {
    margin-top:6px;
    margin-bottom:8px;
}

/* Tabs */

.tish50963-management .tish5084-tabs:not([hidden]) {
    display:grid!important;
    grid-auto-flow:column;
    grid-auto-columns:minmax(0,1fr);
    gap:5px!important;
    padding:5px!important;
    margin:10px 0!important;
    border:1px solid var(--om-border);
    border-radius:12px!important;
    background:#ebe4e8!important;
}

.tish50963-management .tish5084-tabs button:not([hidden]) {
    display:flex!important;
    flex-direction:row;
    align-items:center;
    justify-content:center;
    min-height:40px!important;
    border:0!important;
    border-radius:8px!important;
    font-size:13px!important;
    font-weight:750!important;
    color:var(--om-brand)!important;
    background:transparent!important;
    padding:8px 5px!important;
    gap:4px;
}

.tish50963-management .tish5084-tabs
button[aria-pressed="true"] {
    background:var(--om-brand)!important;
    color:#fff!important;
    box-shadow:0 2px 5px #98143c20!important;
}

.tish50963-management
.tish5084-tabs button svg {
    width:19px;
    height:19px;
    flex-shrink:0;
}

/* Fields and form layout */

.tish50963-management .tish5084-fields {
    gap:10px!important;
}

.tish50963-management .panel label {
    font-size:13px!important;
    font-weight:700!important;
    margin-bottom:5px!important;
}

.tish50963-management .panel input:not(
    [type="checkbox"],[type="radio"],[type="hidden"],
    [type="range"],[type="file"],[type="submit"],
    [type="button"]
),
.tish50963-management .panel select,
.tish50963-management .panel textarea {
    min-height:42px!important;
    padding:9px 11px!important;
    border:1px solid #ded4d9!important;
    border-radius:8px!important;
    background:#fff!important;
    color:var(--om-text)!important;
    font-family:inherit!important;
    font-size:14px!important;
    box-sizing:border-box!important;
    max-width:100%;
}

.tish50963-management .panel textarea {
    min-height:65px!important;
    resize:vertical;
}

.tish50963-management input:focus-visible,
.tish50963-management textarea:focus-visible,
.tish50963-management select:focus-visible {
    outline:2px solid #98143c!important;
    outline-offset:1px;
}

.tish50963-management .btn {
    min-height:39px!important;
    border-radius:8px!important;
    font-family:inherit!important;
    font-size:13px!important;
    font-weight:750!important;
    padding:8px 14px!important;
    box-shadow:none!important;
}

.tish50963-management .btn.outline {
    background:white!important;
    color:var(--om-brand)!important;
    border:1px solid #cf9dad!important;
}

.tish50963-management .btn:disabled {
    opacity:.45!important;
    cursor:not-allowed!important;
}

.tish50963-management .tish5084-save {
    margin-top:12px!important;
    padding-top:12px!important;
    border-top:1px solid #eee5e9!important;
    gap:10px!important;
}

/* Registered customer card */

.tish50963-linked-customer {
    display:flex;
    align-items:center;
    gap:12px;
    padding:12px;
    background:#faf5f7;
    border:1px solid #efdee5;
    border-radius:10px;
}

.tish50963-linked-icon {
    width:48px;
    height:48px;
    flex:0 0 48px;
    border-radius:12px;
    background:#f0dfe6;
    color:#98143c;
    display:grid;
    place-items:center;
}

.tish50963-linked-name {
    font-size:17px;
    font-weight:800;
}

/* Customer picker */

#tish50941-picker {
    padding:14px!important;
}

#tish50941-picker [hidden] {
    display:none!important;
}

.tish50941-search-row {
    display:flex!important;
    align-items:stretch!important;
    gap:8px!important;
}

#tishPosCustomerQuery {
    flex:1;
    min-width:0;
}

#rbQuickCustomerOpen {
    flex-shrink:0;
    white-space:nowrap;
    background:#98143c!important;
    color:#fff!important;
}

#rbCustomerSelect {
    width:100%!important;
}

#tishPosCustomerCount {
    font-size:12px;
    color:var(--om-muted);
}

#tishPosCustomerCount:empty {
    display:none;
}

#tishPosCustomerResults {
    max-height:180px!important;
    overflow:auto;
    gap:5px!important;
}

#tishPosCustomerResults button {
    padding:9px 12px!important;
    border-radius:8px!important;
    font-size:13px!important;
}

#tish50941-selected {
    margin:8px 0!important;
    padding:8px 10px!important;
    background:#f6f1f3!important;
    border-radius:8px!important;
    font-size:13px!important;
}

#tish50941-link {
    min-height:42px!important;
    background:#98143c!important;
    color:white!important;
}

.tish50941-dialog {
    width:min(680px,100%)!important;
    max-height:90vh!important;
    padding:18px!important;
    border-radius:14px!important;
    overflow:auto;
}

.tish50941-dialog .tish5084-fields {
    gap:10px!important;
}

/* Items and delivery sections */

.tish50963-management
[data-tish5084-section="items"] table,

.tish50963-management
[data-tish5084-section="delivery"] table {
    width:100%!important;
    border-collapse:separate!important;
    border-spacing:0;
    font-size:13px!important;
}

.tish50963-management .panel th {
    background:#f4edf1!important;
    color:#98143c!important;
    padding:10px 8px!important;
    font-weight:800!important;
}

.tish50963-management .panel td {
    padding:10px 8px!important;
    border-bottom:1px solid #eee6ea!important;
    vertical-align:middle;
}

.tish50963-management .panel
input[type="checkbox"] {
    accent-color:#98143c;
    width:17px;
    height:17px;
}

.tish50963-management .panel
input[type="radio"] {
    accent-color:#98143c;
}

/* Manual customer details */

.tish50963-manual-summary {
    cursor:pointer;
    font-weight:750;
    font-size:14px;
    color:#98143c;
    padding:8px 0;
}

.tish50963-management
[data-tish5084-section][hidden] {
    display:none!important;
}

@media(max-width:600px) {
    .tish50963-management .panel {
        padding:12px!important;
    }

    .tish50963-management .tish5084-fields {
        grid-template-columns:1fr!important;
    }

    .tish50963-management
    .tish5084-tabs button {
        font-size:11px!important;
    }

    .tish50963-management .tish5084-save {
        flex-wrap:wrap!important;
    }

    #tish50941-link {
        width:100%!important;
    }

    .tish50963-management .panel {
        overflow-wrap:anywhere;
    }
}

</style>


<style id="tish-unified-customer-v50971">

/* TISH-UNIFIED-CUSTOMER-UX-V50971 */

[data-v50971-manual-hidden="1"] {
    display:none!important;
}

#tish50941-customer-form {
    gap:10px!important;
}

#tish50941-customer-form input,
#tish50941-customer-form select {
    min-height:44px!important;
    border-radius:9px!important;
    font-size:14px!important;
}

#rbQuickCustomerOpen {
    min-height:44px!important;
    padding:0 15px!important;
    border-radius:9px!important;
    background:#98143c!important;
    color:#fff!important;
    font-weight:750!important;
}

#tish50941-link {
    width:100%!important;
    min-height:44px!important;
    border-radius:9px!important;
    font-weight:750!important;
}

#rbQuickCustomerModal[hidden] {
    display:none!important;
}

#rbQuickCustomerModal:not([hidden]) {
    position:fixed!important;
    inset:0!important;
    z-index:99999!important;
    display:flex!important;
    align-items:center!important;
    justify-content:center!important;
    padding:16px!important;
    background:rgba(30,15,22,.48)!important;
    box-sizing:border-box!important;
}

#rbQuickCustomerModal [role="dialog"],
#rbQuickCustomerModal .rb-quick-customer-dialog {
    position:relative!important;
    width:min(390px,100%)!important;
    max-width:390px!important;
    max-height:90vh!important;
    height:auto!important;
    overflow:auto!important;
    background:#fff!important;
    border-radius:15px!important;
    box-shadow:0 18px 65px rgba(0,0,0,.22)!important;
}

#rbQuickCustomerModal
[data-v50971-extra-field="1"] {
    display:none!important;
}

#rbQuickCustomerModal h2 {
    font-size:18px!important;
    font-weight:800!important;
}

#rbQuickCustomerModal label {
    display:block;
    font-size:13px!important;
    font-weight:700!important;
    margin-bottom:5px!important;
}

#rbQuickCustomerName,
#rbQuickCustomerPhone {
    width:100%!important;
    height:44px!important;
    border-radius:9px!important;
    box-sizing:border-box!important;
}

#rbQuickCustomerSave {
    min-height:42px!important;
    background:#98143c!important;
    color:white!important;
    border-radius:9px!important;
    font-weight:750!important;
}

#rbQuickCustomerSave:disabled {
    opacity:.5!important;
}

#rbQuickCustomerError:not([hidden]) {
    color:#b42336!important;
    background:#fff1f2!important;
    border-radius:7px!important;
    padding:8px!important;
    font-size:12px!important;
}

.tish50941-selected:empty,
.tish50941-selected[data-v50971-empty="1"] {
    display:none!important;
}

</style>

<style>
@media screen {
    .tish-order-header {
        display:grid;grid-template-columns:1.2fr 1fr auto auto;
        gap:10px 20px;align-items:center;overflow-wrap:anywhere
    }
    .tish50963-management .tish-order-header h1 {font-size:16px!important;margin:0!important}
    .tish-order-price bdi {display:block;font-size:20px;font-weight:800;color:#98143c}
    .tish-order-links summary {cursor:pointer;color:#98143c;font-weight:750;padding:8px}
    .tish-order-links[open] {grid-column:1/-1}
    .tish-order-links[open] summary {padding-block:0}
    .tish-amend-heading {display:flex;align-items:center;gap:8px;justify-content:space-between;flex-wrap:wrap;margin-bottom:8px}
    .tish50963-management .panel .tish-amend-heading h2 {margin:0!important}
    #tish-line-search {max-width:280px}
    .tish-amend-item {scroll-margin-top:12px}
    .tish-amend-item summary {min-height:46px;padding:6px 4px}
    .tish-amend-item summary small {display:block;font-weight:500}
    .tish-amend-item summary:hover,.tish-amend-item[open] summary {background:#fcf3f6;color:#891237}
    .tish-amend-item[open] summary::before {content:'▴'}
    .tish-line-qty {border-radius:6px;background:#f2eaed;padding:3px 8px;white-space:nowrap}
    .tish-amend-quantity {display:grid;grid-template-columns:auto minmax(64px,130px) auto auto;gap:7px;justify-content:start}
    .tish-amend-quantity input {min-width:0}
    @media(max-width:720px) {
        .tish-order-header {grid-template-columns:minmax(0,1fr) auto;gap:6px}
        .tish-order-price {grid-row:1;grid-column:2}
        .tish-order-price bdi {font-size:16px}
        .tish5084-tabs button svg {display:none}
    }
    @media(max-width:460px) {
        .tish-amend-quantity {grid-template-columns:auto minmax(0,1fr) auto}
        .tish-amend-quantity [data-amend-remove] {grid-column:1/-1}
        #tish-line-search {max-width:none}
    }
}
</style>
</head>
<body @if(!$ticket) class="tish50963-management tish5084" @endif>
<div class="wrap">

@if($ticket)

    @php
        $saved = $ticket->new_values;
        $metadata = $ticket->metadata;
        $time = $ticket->created_at?->copy()->timezone('Asia/Gaza');
    @endphp

    <div class="panel no-print">
        <h1>تم تسجيل متابعة الصنف</h1>

        <p class="notice">
            هذه ورقة متابعة للتسليم وليست فاتورة أو طلب تحضير جديد.
        </p>

        <div class="grid">
            <button type="button"
                    class="btn"
                    onclick="window.print()">
                طباعة ورقة المتابعة
            </button>

            <a class="btn outline"
               href="{{ route('orders.delivery-correction', $order) }}">
                العودة للتفاصيل
            </a>
        </div>
    </div>

    <div class="receipt">
        <h2>TISH Restaurant</h2>
        <strong>متابعة صنف لم يصل للعميل</strong>

        <hr>

        <div>رقم المتابعة: #{{ $ticket->id }}</div>
        <div>الطلب: {{ $order->order_number }}</div>

        @if($order->invoice)
            <div>الفاتورة: {{ $order->invoice->invoice_number }}</div>
        @endif

        @if($time)
            <div>
                {{ $time->format('d/m/Y') }}
                —
                <bdi data-date-format="off">{{ $time->format('g:i') }}</bdi>
                {{ $time->format('A') === 'AM' ? 'صباحًا' : 'مساءً' }}
            </div>
        @endif

        <hr>

        <strong>
            {{ $saved['product_name'] }}
            × {{ (float) $saved['quantity'] }}
        </strong>

        @if(!empty($saved['variant']))
            <div>{{ $saved['variant'] }}</div>
        @endif

        @foreach($saved['modifiers'] ?? [] as $modifier)
            <div>
                + {{ $modifier['name'] }}
                × {{ (float) $modifier['quantity'] }}
            </div>
        @endforeach

        @if(!empty($saved['kitchen_notes']))
            <div>ملاحظة الصنف: {{ $saved['kitchen_notes'] }}</div>
        @endif

        <hr>

        <div>السبب: {{ $metadata['reason'] }}</div>
        <div>الموظف: {{ $ticket->user?->name ?? '—' }}</div>

        <hr>

        <strong>مبلغ إضافي: ₪0.00</strong>

        <p>
            تسليم الصنف المحضّر سابقًا فقط.
            لا يُعاد التحضير تلقائيًا.
        </p>
    </div>

@else

    @php
        $tish5084At=$order->created_at?->copy()->timezone('Asia/Gaza');
    @endphp
    <header class="panel tish-order-header">
        <div>
            <h1>طلب <bdi dir="ltr">{{ $order->order_number }}</bdi></h1>
            <div class="muted" data-date-format="off">
                @if($tish5084At)
                    <bdi dir="ltr">{{ $tish5084At->format('d/m/Y · g:i') }}</bdi>
                    {{ $tish5084At->format('A')==='AM'?'صباحًا':'مساءً' }} · غزة
                @endif
            </div>
        </div>
        <div>
            <strong>{{ $order->customer?->name ?: $order->guest_name ?: 'عميل غير محدد' }}</strong>
            <div class="muted">{{ $order->payment_arrangement?->label() ?? '—' }}</div>
        </div>
        <div class="tish-order-price">
            <small>إجمالي الفاتورة</small>
            <bdi dir="ltr">{{ number_format((float)$order->total_amount,2) }} ₪</bdi>
        </div>
        <details class="tish-order-links">
            <summary>خيارات الطلب</summary>
            <div class="tish5084-nav">
                @can('restaurant_pos.use')
                    <a class="btn outline" href="{{ route('restaurant.pos.index', ['location_id'=>$order->location_id]) }}">العودة للكاشير</a>
                @endcan
                @can('update', $order)
                    <a class="btn outline" href="{{ route('orders.edit', $order) }}">تعديل بيانات وكميات الطلب</a>
                @endcan
                @can('view', $order)
                    <a class="btn outline" href="{{ route('orders.show', $order) }}">إدارة الطلب والمدفوعات</a>
                @endcan
            </div>
            <p class="muted">تعتمد خيارات التعديل والإلغاء على صلاحياتك وحالة التحضير والدفع.</p>
        </details>
    </header>

    @if($errors->any())
        <div class="panel notice error" role="alert">
            @foreach($errors->all() as $message)
                <div>{{ $message }}</div>
            @endforeach
        </div>
    @endif




    <nav class="tish5084-tabs" id="tish5084-tabs" aria-label="أقسام إدارة الطلب"
         data-initial="{{ old('guest_name')!==null ? 'customer' : (old('operation')==='amend' ? 'items' : (old('order_item_id')!==null ? 'delivery' : (request('section')==='items' ? 'items' : 'customer'))) }}" hidden>
        <button type="button" data-section="customer" aria-pressed="false"><svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.7" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><circle cx="12" cy="8" r="3"/><path d="M5 21v-2a7 7 0 0 1 14 0v2"/></svg>بيانات العميل</button>
        <button type="button" data-section="items" aria-pressed="false"><svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.7" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><path d="M8 6h13M8 12h13M8 18h13M3 6h1M3 12h1M3 18h1"/></svg>الأصناف والتعديلات</button>
        <button type="button" data-section="delivery" aria-pressed="false"><svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.7" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><path d="M3 5h12v12H3zM15 9h4l3 4v4h-7"/><circle cx="7" cy="19" r="2"/><circle cx="18" cy="19" r="2"/></svg>متابعة التسليم</button>
    </nav>

    
{{-- TISH-CUSTOMER-PICKER-V50941 --}}

@if(\App\Http\Controllers\Restaurant\TishOrderCustomerDetailsController::canAttach(auth()->user(),$order))

<div class="panel" data-tish5084-section="customer"
     id="tish50941-picker">

    @php
        $tish50941Customers = \App\Models\Customer::query()
            ->accessibleBy(auth()->user())
            ->availableAt((int)$order->location_id)
            ->orderBy('name')
            ->get(['id','name','phone']);
    @endphp

    <h2>ربط الطلب بحساب عميل</h2>

    <p class="muted">
        اختر من العملاء المسجلين أو أضف عميلاً جديداً.
    </p>

    <form method="POST"
          id="tish50941-customer-form"
          data-location="{{ $order->location_id }}"
          data-quick-url="{{ route('restaurant.pos.customers.quick-store') }}"
          action="{{ route('orders.guest-details.update',$order) }}">

        @csrf

        <input type="hidden"
               name="customer_operation" value="attach">

        <input type="hidden"
               name="customer_snapshot"
               value="{{ \App\Http\Controllers\Restaurant\TishOrderCustomerDetailsController::snapshot($order) }}">

        <div id="tishPosCustomerSearch" hidden>

            <label for="tishPosCustomerQuery">
                البحث عن عميل
            </label>

            <div class="tish50941-search-row">

                <input type="search"
                       id="tishPosCustomerQuery"
                       placeholder="اسم العميل أو رقم الجوال..."
                       autocomplete="off">

                @if(auth()->user()->can('customers.create')
                    && auth()->user()->can('restaurant_pos.customers.create'))

                    <button type="button" class="btn"
                            id="rbQuickCustomerOpen">
                        + عميل جديد
                    </button>

                @endif

            </div>

            <small id="tishPosCustomerCount"></small>

            <div id="tishPosCustomerResults" hidden></div>

        </div>

        <label for="rbCustomerSelect">
            العميل المسجل
        </label>

        <select id="rbCustomerSelect"
                name="customer_id" required>

            <option value="" disabled selected>
                اختر عميلاً
            </option>

            @foreach($tish50941Customers as $customer)
                <option value="{{ $customer->id }}"
                    @selected((string)old('customer_id') === (string)$customer->id)>
                    {{ $customer->name }}{{ $customer->phone ? ' — '.$customer->phone : '' }}
                </option>
            @endforeach

        </select>

        <p id="tish50941-selected"
           class="tish50941-selected"></p>

        <div class="tish5084-save">

            <span class="muted">
                لا يتم تغيير قيمة الطلب أو تسجيل دفعة جديدة.
            </span>

            <button type="submit"
                    class="btn"
                    id="tish50941-link" disabled>
                ربط العميل وحفظ الطلب
            </button>

        </div>

    </form>

    @if(auth()->user()->can('customers.create')
        && auth()->user()->can('restaurant_pos.customers.create'))

    <div id="rbQuickCustomerModal"
         class="tish50941-modal"
         hidden aria-hidden="true">

        <div class="tish50941-dialog"
             role="dialog"
             aria-modal="true"
             aria-labelledby="rbQuickCustomerTitle">

            <div class="tish50941-head">
                <h2 id="rbQuickCustomerTitle">
                    إضافة عميل جديد
                </h2>
                <button type="button" class="btn outline"
                        data-close-quick-customer>إغلاق</button>
            </div>

            <div class="tish5084-fields">

                <div>
                    <label>نوع العميل *</label>
                    <select id="rbQuickCustomerType">
                        <option value="individual">فرد</option>
                        <option value="institution">مؤسسة</option>
                        <option value="company">شركة</option>
                        <option value="government">جهة حكومية</option>
                    </select>
                </div>

                <div>
                    <label>اسم العميل / الجهة *</label>
                    <input id="rbQuickCustomerName" maxlength="150">
                </div>

                <div>
                    <label>رقم الجوال</label>
                    <input id="rbQuickCustomerPhone"
                           type="tel" maxlength="20">
                </div>

                <div>
                    <label>هاتف بديل</label>
                    <input id="rbQuickCustomerSecondaryPhone"
                           type="tel" maxlength="20">
                </div>

                <div data-quick-institution hidden>
                    <label>الشخص المسؤول</label>
                    <input id="rbQuickCustomerContactPerson"
                           maxlength="150">
                </div>

                <div data-quick-institution hidden>
                    <label>الرقم الضريبي / التعريفي</label>
                    <input id="rbQuickCustomerTaxNumber"
                           maxlength="100">
                </div>

                <div class="tish5084-span">
                    <label>العنوان</label>
                    <input id="rbQuickCustomerAddress"
                           maxlength="500">
                </div>

                <div class="tish5084-span">
                    <label>ملاحظات</label>
                    <textarea id="rbQuickCustomerNotes"
                              rows="2"></textarea>
                </div>

            </div>

            <p class="muted">
                نطاق العميل: الفرع الحالي
            </p>

            <p id="rbQuickCustomerError"
               role="alert" hidden
               style="color:#a12036"></p>

            <div class="tish5084-save">

                <button type="button" class="btn outline"
                        data-close-quick-customer>
                    إلغاء
                </button>

                <button type="button" class="btn"
                        id="rbQuickCustomerSave">
                    حفظ العميل
                </button>

            </div>

        </div>
    </div>

    @endif

</div>

<style>
#tish50941-picker [hidden] {
    display:none!important;
}
.tish50941-search-row {
    display:flex;
    gap:10px;
    align-items:center;
}
.tish50941-search-row input {
    flex:1;
    min-width:0;
}
#tishPosCustomerResults {
    display:grid;
    gap:5px;
    max-height:230px;
    overflow:auto;
    margin:8px 0;
}
#tishPosCustomerResults button {
    text-align:start;
    padding:11px;
    border:1px solid #e7ddd5;
    background:#fff;
    border-radius:8px;
    color:#252525;
    cursor:pointer;
}
#tishPosCustomerResults button:hover {
    background:#fff4e9;
}
#tish50941-picker select {
    width:100%;
    padding:11px;
    border:1px solid #ddd;
    border-radius:8px;
    background:#fff;
}
.tish50941-selected {
    padding:10px;
    background:#f7f3ec;
    border-radius:8px;
}
.tish50941-modal {
    position:fixed;
    inset:0;
    z-index:99999;
    background:rgba(20,12,8,.55);
    display:grid;
    place-items:center;
    padding:14px;
}
.tish50941-dialog {
    width:min(680px,100%);
    max-height:90vh;
    overflow:auto;
    background:white;
    padding:18px;
    border-radius:14px;
    box-shadow:0 12px 40px #0003;
}
.tish50941-head {
    display:flex;
    justify-content:space-between;
    align-items:center;
    margin-bottom:12px;
}


</style>

<script>

(() => {

    const form = document.getElementById(
        'tish50941-customer-form'
    );

    if (!form) return;

    const customerSelect = document.getElementById(
        'rbCustomerSelect'
    );

    const locationId = Number(form.dataset.location);
    const quickCustomerUrl = form.dataset.quickUrl;

// TISH-POS-CUSTOMER-SEARCH-V2925
    (() => {
        const wrap = document.getElementById('tishPosCustomerSearch');
        const query = document.getElementById('tishPosCustomerQuery');
        const results = document.getElementById('tishPosCustomerResults');
        const count = document.getElementById('tishPosCustomerCount');
        if (!wrap || !query || !results || !count || !customerSelect) return;
        const normalize = value => String(value || '').normalize('NFKC').toLowerCase()
            .replace(/[٠-٩]/g, c => String(c.charCodeAt(0) - 0x660))
            .replace(/[۰-۹]/g, c => String(c.charCodeAt(0) - 0x6f0))
            .replace(/[\u064b-\u065f\u0670\u0640]/g, '')
            .replace(/[أإآٱ]/g, 'ا').replace(/ى/g, 'ي').replace(/\s+/g, ' ').trim();
        const digits = value => normalize(value).replace(/\D/g, '');
        function clear() {
            query.value = '';
            results.replaceChildren();
            results.hidden = true;
            count.textContent = '';
        }
        function choose(option) {
            if (option.disabled || option.parentElement?.disabled) return;
            customerSelect.value = option.value;
            customerSelect.dispatchEvent(new Event('change', {bubbles:true}));
            clear();
            customerSelect.focus({preventScroll:true});
        }
        function render() {
            const search = normalize(query.value);
            results.replaceChildren();
            if (!search) { results.hidden = true; count.textContent = ''; return; }
            const phoneSearch = /^[+\d\s().-]+$/.test(search) && digits(search).length > 0;
            const words = search.split(' ');
            const matches = Array.from(customerSelect.options).filter(option => {
                if (option.disabled || option.parentElement?.disabled) return false;
                const label = normalize(option.textContent);
                if (phoneSearch) return digits(label).includes(digits(search));
                return words.every(word => label.includes(word));
            });
            count.textContent = matches.length
                ? 'تم العثور على ' + matches.length + ' عميل' + (matches.length > 12 ? ' — أول 12 نتيجة، ضيّق البحث' : '')
                : 'لا توجد نتائج مطابقة. يمكنك تعديل البحث أو إضافة عميل جديد إن كانت لديك الصلاحية.';
            const fragment = document.createDocumentFragment();
            for (const option of matches.slice(0,12)) {
                const button = document.createElement('button');
                button.type = 'button';
                button.className = 'tish-customer-result';
                button.textContent = option.textContent.trim();
                button.addEventListener('click', () => choose(option));
                fragment.appendChild(button);
            }
            results.appendChild(fragment);
            results.hidden = matches.length === 0;
        }
        query.addEventListener('input', render);
        query.addEventListener('keydown', event => {
            if (event.isComposing) return;
            if (event.key === 'Enter') {
                event.preventDefault(); event.stopPropagation();
                results.querySelector('button')?.click();
            } else if (event.key === 'ArrowDown' && !results.hidden) {
                event.preventDefault(); results.querySelector('button')?.focus();
            } else if (event.key === 'Escape' && query.value) {
                event.preventDefault(); event.stopPropagation(); clear();
            }
        });
        results.addEventListener('keydown', event => {
            const buttons = [...results.querySelectorAll('button')];
            const index = buttons.indexOf(document.activeElement);
            if (event.key === 'ArrowDown' || event.key === 'ArrowUp') {
                event.preventDefault();
                const next = index + (event.key === 'ArrowDown' ? 1 : -1);
                if (next < 0) query.focus();
                else buttons[Math.min(next, buttons.length - 1)]?.focus();
            }
        });
        customerSelect.addEventListener('change', clear);
        const modal = document.getElementById('rbCheckoutModal');
        if (modal) new MutationObserver(() => { if (modal.hidden) clear(); })
            .observe(modal, {attributes:true,attributeFilter:['hidden']});
        wrap.hidden = false;
    })();

    const quickCustomerModal = document.getElementById('rbQuickCustomerModal');
    const quickCustomerOpen = document.getElementById('rbQuickCustomerOpen');
    const quickCustomerSave = document.getElementById('rbQuickCustomerSave');
    const quickCustomerName = document.getElementById('rbQuickCustomerName');
    const quickCustomerPhone = document.getElementById('rbQuickCustomerPhone');
    const quickCustomerError = document.getElementById('rbQuickCustomerError');
    const quickCustomerType = document.getElementById('rbQuickCustomerType');
    const quickCustomerScope = document.getElementById('rbQuickCustomerScope');
    const quickCustomerAllowCredit = document.getElementById('rbQuickCustomerAllowCredit');
    let quickCustomerSaving = false;

    function quickValue(id) {
        return document.getElementById(id)?.value?.trim() || '';
    }
    function syncQuickCustomerFields() {
        const isInstitution = quickCustomerType?.value !== 'individual';
        quickCustomerModal.querySelectorAll('[data-quick-institution]').forEach(el => {
            el.hidden = !isInstitution;
        });
        if (!isInstitution) {
            if (quickCustomerScope) quickCustomerScope.value = 'branch';
            if (quickCustomerAllowCredit) quickCustomerAllowCredit.checked = false;
        }
        const selected = isInstitution && quickCustomerScope?.value === 'selected';
        const locationGroup = document.getElementById('rbQuickCustomerLocations');
        if (locationGroup) locationGroup.hidden = !selected;
        const creditFields = document.getElementById('rbQuickCustomerCreditFields');
        if (creditFields) creditFields.hidden = !(isInstitution && quickCustomerAllowCredit?.checked);
    }
    quickCustomerType?.addEventListener('change', syncQuickCustomerFields);
    quickCustomerScope?.addEventListener('change', syncQuickCustomerFields);
    quickCustomerAllowCredit?.addEventListener('change', syncQuickCustomerFields);

    function closeQuickCustomer() {
        if (!quickCustomerModal || quickCustomerSaving) return;
        quickCustomerModal.hidden = true;
        quickCustomerModal.setAttribute('aria-hidden', 'true');
        quickCustomerModal.classList.remove('rb-quick-customer-visible');
        quickCustomerOpen?.focus();
    }
    quickCustomerOpen?.addEventListener('click', () => {
        quickCustomerModal.querySelectorAll('input:not([type="checkbox"]),textarea').forEach(field => {
            field.value = '';
        });
        quickCustomerModal.querySelectorAll('input[type="checkbox"]').forEach(field => {
            field.checked = false;
        });
        quickCustomerName.value = '';
        quickCustomerPhone.value = '';
        quickCustomerType.value = 'individual';
        if (quickCustomerScope) quickCustomerScope.value = 'branch';
        const terms = document.getElementById('rbQuickCustomerPaymentTerms');
        if (terms) terms.value = '0';
        const cycle = document.getElementById('rbQuickCustomerBillingCycle');
        if (cycle) cycle.value = 'immediate';
        syncQuickCustomerFields();
        quickCustomerError.hidden = true;
        quickCustomerError.textContent = '';
        quickCustomerModal.hidden = false;
        quickCustomerModal.setAttribute('aria-hidden', 'false');
        quickCustomerModal.classList.add('rb-quick-customer-visible');
        quickCustomerName.focus();
    });
    quickCustomerModal?.querySelectorAll('[data-close-quick-customer]').forEach(button => {
        button.addEventListener('click', closeQuickCustomer);
    });
    quickCustomerSave?.addEventListener('click', async () => {
        if (quickCustomerSaving || !quickCustomerUrl) return;
        const name = quickCustomerName.value.trim();
        const phone = quickCustomerPhone.value.trim();
        if (!name) {
            quickCustomerError.textContent = 'أدخل اسم العميل.';
            quickCustomerError.hidden = false;
            quickCustomerName.focus();
            return;
        }
        quickCustomerSaving = true;
        quickCustomerSave.disabled = true;
        quickCustomerSave.textContent = 'جارٍ الحفظ...';
        quickCustomerError.hidden = true;
        try {
            const response = await fetch(quickCustomerUrl, {
                method: 'POST',
                credentials: 'same-origin',
                headers: {
                    'Accept': 'application/json',
                    'Content-Type': 'application/json',
                    'X-CSRF-TOKEN': document.querySelector('meta[name="csrf-token"]')?.content || form.querySelector('[name="_token"]').value,
                },
                body: JSON.stringify({
                    name, phone: phone || null, location_id: locationId,
                    customer_type: quickCustomerType.value,
                    secondary_phone: quickValue('rbQuickCustomerSecondaryPhone') || null,
                    contact_person: quickCustomerType.value !== 'individual'
                        ? quickValue('rbQuickCustomerContactPerson') || null : null,
                    tax_number: quickCustomerType.value !== 'individual'
                        ? quickValue('rbQuickCustomerTaxNumber') || null : null,
                    address: quickValue('rbQuickCustomerAddress') || null,
                    notes: quickValue('rbQuickCustomerNotes') || null,
                    scope: quickCustomerType.value !== 'individual'
                        ? (quickCustomerScope?.value || 'branch') : 'branch',
                    location_ids: quickCustomerScope?.value === 'selected'
                        && quickCustomerType.value !== 'individual'
                        ? [...quickCustomerModal.querySelectorAll('[data-quick-location]:checked')]
                            .map(field => Number(field.value)) : [],
                    allow_credit: quickCustomerType.value !== 'individual'
                        && Boolean(quickCustomerAllowCredit?.checked),
                    ...(quickCustomerAllowCredit?.checked && quickCustomerType.value !== 'individual' ? {
                        credit_limit: quickValue('rbQuickCustomerCreditLimit') || null,
                        billing_cycle: quickValue('rbQuickCustomerBillingCycle') || 'immediate',
                        payment_terms_days: Number(quickValue('rbQuickCustomerPaymentTerms') || 0),
                    } : {}),
                }),
            });
            const data = await response.json();
            if (!response.ok) {
                const firstError = Object.values(data.errors || {}).flat()[0];
                throw new Error(firstError || data.message || 'تعذر حفظ العميل.');
            }
            const customer = data.customer;
            const option = new Option(customer.name + (customer.phone ? ' — ' + customer.phone : ''), String(customer.id), true, true);
            customerSelect.add(option);
            customerSelect.value = String(customer.id);
            customerSelect.dispatchEvent(new Event('change', {bubbles:true}));
            closeQuickCustomerAfterSave();
        } catch (error) {
            quickCustomerError.textContent = error.message || 'تعذر حفظ العميل.';
            quickCustomerError.hidden = false;
        } finally {
            quickCustomerSaving = false;
            quickCustomerSave.disabled = false;
            quickCustomerSave.textContent = 'حفظ العميل';
        }
    });
    function closeQuickCustomerAfterSave() {
        quickCustomerModal.hidden = true;
        quickCustomerModal.setAttribute('aria-hidden', 'true');
        quickCustomerModal.classList.remove('rb-quick-customer-visible');
        customerSelect.focus();
    }

    

    customerSelect.addEventListener('change', () => {

        const option=customerSelect.selectedOptions[0];
        const preview=document.getElementById(
            'tish50941-selected'
        );

        preview.textContent=customerSelect.value
            ? option.textContent.trim()
            : 'لم يتم اختيار عميل';

        document.getElementById(
            'tish50941-link'
        ).disabled=!customerSelect.value;

    });

    customerSelect.dispatchEvent(
        new Event('change',{bubbles:true})
    );

})();

</script>

@endif


{{-- TISH-POS-GUEST-DETAILS-V5083 --}}
    @if(\App\Http\Controllers\Restaurant\TishOrderCustomerDetailsController::allowed(auth()->user(),$order))
        <div class="panel" id="tish-guest-details" data-tish5084-section="customer">
            <h2>تعديل بيانات العميل</h2>
            <p class="muted">لتصحيح الاسم والهاتف والعنوان للطلب غير المرتبط بحساب عميل. لا تتغير قيمة الفاتورة أو الذمة المالية.</p>
            <form method="POST" action="{{ route('orders.guest-details.update',$order) }}">
                @csrf
                <input type="hidden" name="customer_snapshot" value="{{ \App\Http\Controllers\Restaurant\TishOrderCustomerDetailsController::snapshot($order) }}">
                <div class="tish5084-fields"><div>
                <label for="guest5083-name">اسم العميل</label>
                <input id="guest5083-name" name="guest_name" maxlength="150" required value="{{ old('guest_name',$order->guest_name) }}">
                </div><div>
                <label for="guest5083-phone">رقم الهاتف (اختياري)</label>
                <input id="guest5083-phone" name="guest_phone" type="tel" maxlength="30" value="{{ old('guest_phone',$order->guest_phone) }}">
                </div><div class="tish5084-span">
                <label for="guest5083-address">عنوان التوصيل (اختياري)</label>
                <textarea id="guest5083-address" name="delivery_address" rows="2" maxlength="255">{{ old('delivery_address',$order->delivery_address) }}</textarea>
                </div></div>
                <div class="tish5084-save"><span class="muted">تعديل بيانات التواصل فقط، دون تغيير المدفوعات.</span><button type="submit" class="btn">حفظ بيانات العميل</button></div>
            </form>
        </div>
    @elseif($order->customer_id !== null)
        <div class="panel" data-tish5084-section="customer">
            <h2>العميل المرتبط بالطلب</h2>
            
<div class="tish50963-linked-customer">
    <div class="tish50963-linked-icon">
        <svg width="25" height="25"
             viewBox="0 0 24 24" fill="none"
             stroke="currentColor" stroke-width="1.7"
             aria-hidden="true">
            <circle cx="12" cy="7" r="3"/>
            <path d="M5 21v-2a7 7 0 0 1 14 0v2"/>
        </svg>
    </div>
    <div>
        <small class="muted">العميل المسجل</small>
        <div class="tish50963-linked-name">
            {{ $order->customer?->name ?: 'عميل مسجل' }}
        </div>
    </div>
</div>

            <p class="muted">تغيير الحساب المرتبط بالفاتورة يحتاج إجراءً محاسبيًا منفصلًا.</p>
        </div>
    @endif

    {{-- TISH-ORDER-AMENDMENT-V39.9 --}}

    @if(session('success'))
        <div class="panel notice">
            {{ session('success') }}
        </div>
    @endif

    @if(auth()->user()->isAdmin()
        || auth()->user()->checkPermissionTo(
            'restaurant_orders.amend','web'
        ))

    @php
        $amendPaid = (float)($order->invoice?->paid_amount ?? 0);
        $amendTotal = (float)$order->total_amount;
        // Served in full: the item goes back and the order completes with it.
        $amendReturn = \App\Services\Restaurant\TishOrderAmendmentService::returnOptions($order, auth()->user());

        $amendHistory = \App\Models\ActivityLog::query()
            ->where('action','restaurant.order.amended')
            ->where('record_type','orders')
            ->where('record_id',$order->id)
            ->with('user')
            ->latest('id')
            ->get();
    @endphp

    <div class="panel" id="tish-order-amendment" data-tish5084-section="items">
        <div class="tish-amend-heading">
            <h2>تعديل الكميات</h2>
            <input hidden type="search" id="tish-line-search" placeholder="ابحث باسم الصنف أو الإضافة"
                   autocomplete="off" aria-label="ابحث باسم الصنف أو الإضافة">
        </div>
        <p id="tish-line-empty" role="status" hidden>لا يوجد صنف مطابق. جرّب اسمًا آخر.</p>

        <div class="notice">
            @if($amendReturn['blocked'] ?? null)
                {{ $amendReturn['blocked'] }}
            @else
                اختر صنفًا لتقليل كميته أو إلغائه من نفس الفاتورة.
                @if($amendReturn['completes'] ?? false)
                    بعد الحفظ يكتمل الطلب، وأي إضافة بعدها تكون بطلب جديد.
                @endif
            @endif
        </div>

        @foreach($order->items as $item)

            @if((float)$item->quantity <= 0)
                <div class="row" data-amend-line style="opacity:.65">
                    <span>{{ $item->product_name }}</span>
                    <strong>ملغى — ₪0.00</strong>
                </div>
                @continue
            @endif

            <details class="tish-amend-item" data-amend-line id="tish-amend-{{ $item->id }}"
                     @if((string)old('amend_item_id')===(string)$item->id) open @endif>
            <summary>
                <b class="tish-line-qty"><bdi dir="ltr">× {{ (float)$item->quantity }}</bdi></b>
                <span>
                    {{ $item->product_name }}
                    @if($item->variant_name_snapshot)
                        <small class="muted">{{ $item->variant_name_snapshot }}</small>
                    @endif
                    @foreach($item->modifiers as $modifier)
                        <small class="muted">+ {{ $modifier->modifier_name_snapshot }}</small>
                    @endforeach
                </span>
                <bdi dir="ltr">{{ number_format((float)$item->line_total,2) }} ₪</bdi>
            </summary>
            <form method="POST"
                  class="tish-amend-form"
                  data-total="{{ $amendTotal }}"
                  data-paid="{{ $amendPaid }}"
                  data-quantity="{{ $item->quantity }}"
                  data-line="{{ $item->line_total }}"
                  action="{{ route('orders.delivery-correction',$order) }}"
                  style="margin-top:12px;padding:14px;border:1px solid #e8dce0;border-radius:10px">

                @csrf

                <input type="hidden" name="operation" value="amend">
                <input type="hidden" name="complete_order" value="{{ ($amendReturn['completes'] ?? false) ? 1 : 0 }}">

                <input type="hidden" name="amend_key"
                       value="{{ (string)\Illuminate\Support\Str::uuid() }}">

                <input type="hidden" name="amend_item_id"
                       value="{{ $item->id }}">

                <input type="hidden" name="expected_quantity"
                       value="{{ $item->quantity }}">

                <input type="hidden" name="expected_total"
                       value="{{ $order->total_amount }}">

                <input type="hidden" name="expected_refund"
                       value="0">

                <label for="amend-qty-{{ $item->id }}">الكمية الجديدة</label>
                <div class="tish-amend-quantity">
                    <button type="button"
                            class="btn outline"
                            aria-label="تقليل الكمية" data-amend-step="-1">−</button>

                    <input name="new_quantity" id="amend-qty-{{ $item->id }}"
                           type="number"
                           min="0"
                           max="{{ $item->quantity }}"
                           step="0.001"
                           value="{{ $item->quantity }}"
                           required
                           style="text-align:center">

                    <button type="button"
                            class="btn outline"
                            aria-label="زيادة الكمية" data-amend-step="1">+</button>

                    <button type="button"
                            class="btn outline"
                            data-amend-remove>
                        إلغاء الصنف
                    </button>
                </div>

                <label for="amend-prep-{{ $item->id }}">حالة التحضير</label>
                <select name="amend_preparation" id="amend-prep-{{ $item->id }}" required>
                    @if($order->statusValue()==='confirmed' && ! $amendReturn)
                        <option value="queued">
                            لم يتم التحضير — إلغاء كامل
                        </option>
                    @else
                        <option value="prepared">
                            تم التحضير — الاحتفاظ بالتكلفة
                        </option>
                    @endif
                </select>

                <label for="amend-reason-{{ $item->id }}">سبب التعديل</label>
                <textarea name="amend_reason" id="amend-reason-{{ $item->id }}"
                          rows="2"
                          minlength="8"
                          maxlength="500"
                          required>الصنف لم يصل للزبون.</textarea>

                <div class="row">
                    <span>المبلغ المخصوم</span>
                    <strong data-amend-reduction>₪0.00</strong>
                </div>

                <div class="row">
                    <span>إجمالي الطلب الجديد</span>
                    <strong data-amend-total>
                        ₪{{ number_format($amendTotal,2) }}
                    </strong>
                </div>

                <div data-amend-refund-box
                     hidden
                     style="padding:10px;background:#fff0f0;border-radius:8px">

                    <strong>
                        مبلغ الاسترداد:
                        <span data-amend-refund>₪0.00</span>
                    </strong>

                    <p class="muted">
                        يتطلب صلاحية الاسترداد، ودفعة نقدية واحدة.
                    </p>

                    @if(auth()->user()->isAdmin()
                        || auth()->user()->can('payments.refund'))

                        <label>
                            <input type="checkbox"
                                   name="refund_cash_confirmed"
                                   value="1">

                            أؤكد إعادة فرق المبلغ نقدًا للزبون.
                        </label>

                    @else

                        <p>اطلب من المسؤول المخول إتمام التسوية.</p>

                    @endif
                </div>

                <label>
                    <input type="checkbox"
                           name="amend_confirmed"
                           value="1"
                           required>

                    أؤكد تعديل كمية الصنف وقيمة الفاتورة.
                </label>

                <button type="submit"
                        class="btn full"
                        disabled>
                    حفظ التعديل وتحديث الفاتورة
                </button>

            </form>
            </details>

        @endforeach

    </div>

    <div class="panel" data-tish5084-section="items">

        <h2>سجل تعديلات الفاتورة</h2>

        @forelse($amendHistory as $entry)

            <div class="row">

                <div>
                    <strong>
                        {{ $entry->old_values['product_name'] ?? 'صنف' }}
                    </strong>

                    <p>
                        {{ $entry->old_values['quantity'] ?? 0 }}
                        ←
                        {{ $entry->new_values['quantity'] ?? 0 }}
                    </p>

                    <div class="muted">
                        {{ $entry->metadata['reason'] ?? '' }}
                    </div>

                    <div class="muted">
                        {{ $entry->user?->name ?? ('#'.$entry->user_id) }}
                        —
                        {{ $entry->created_at?->copy()->timezone('Asia/Gaza')->format('d/m/Y g:i').' '.($entry->created_at?->copy()->timezone('Asia/Gaza')->format('A')==='AM'?'صباحًا':'مساءً') }}
                    </div>
                </div>

                <strong>
                    −₪{{ number_format((float)($entry->new_values['reduction'] ?? 0),2) }}
                </strong>
            </div>

        @empty

            <p class="muted">لا توجد تعديلات مالية مسجلة.</p>

        @endforelse

    </div>

    <script>
    (() => {
        document.querySelectorAll('.tish-amend-form').forEach(form => {

            const quantity = form.querySelector('[name="new_quantity"]');
            const refund = form.querySelector('[name="expected_refund"]');
            const refundBox = form.querySelector('[data-amend-refund-box]');
            const refundCheck = form.querySelector('[name="refund_cash_confirmed"]');
            const submit = form.querySelector('[type="submit"]');

            const oldQty = Number(form.dataset.quantity);
            const oldTotal = Number(form.dataset.total);
            const oldLine = Number(form.dataset.line);
            const paid = Number(form.dataset.paid);

            const round = n => Math.round((n + Number.EPSILON)*100)/100;

            const money = n => '₪'+n.toFixed(2);

            function update() {
                const q = Math.max(
                    0,
                    Math.min(oldQty,Number(quantity.value)||0)
                );

                const reduction = round(
                    oldLine-round(oldLine*q/oldQty)
                );

                const total = round(oldTotal-reduction);

                const excess = round(
                    Math.max(0,paid-total)
                );

                form.querySelector('[data-amend-reduction]')
                    .textContent = money(reduction);

                form.querySelector('[data-amend-total]')
                    .textContent = money(total);

                form.querySelector('[data-amend-refund]')
                    .textContent = money(excess);

                refund.value = excess.toFixed(2);

                refundBox.hidden = excess <= 0;

                if (refundCheck) {
                    refundCheck.required = excess > 0;

                    if(excess <= 0) refundCheck.checked = false;
                }

                submit.disabled =
                    q >= oldQty
                    || total <= 0
                    || reduction <= 0
                    || (excess > 0 && !refundCheck);
            }

            quantity.addEventListener('input',update);

            form.querySelectorAll('[data-amend-step]')
                .forEach(button => {
                    button.addEventListener('click',() => {
                        quantity.value = Math.max(
                            0,Math.min(
                                oldQty,
                                Number(quantity.value)
                                    + Number(button.dataset.amendStep)
                            )
                        );
                        quantity.dispatchEvent(new Event('input',{bubbles:true}));
                    });
                });

            form.querySelector('[data-amend-remove]')
                .addEventListener('click',()=>{
                    quantity.value = 0;
                    quantity.dispatchEvent(new Event('input',{bubbles:true}));
                });

            form.addEventListener('submit',event=>{
                if (!form.checkValidity()) {
                    event.preventDefault();
                    return;
                }

                submit.disabled = true;
                submit.textContent = 'جاري حفظ التعديل...';
            });

            update();
        });
    })();
    </script>

    @endif

    <div class="panel" data-tish5084-section="delivery">

        <h2>صنف لم يصل للزبون</h2>

        <div class="notice">
            استخدم هذا الخيار إذا كان الصنف محضّرًا بالفعل
            ونُسي تسليمه. لن تتغير الفاتورة أو الكمية المخزنية.
        </div>

        <form method="POST"
              action="{{ route('orders.delivery-correction', $order) }}">

            @csrf

            <input type="hidden"
                   name="request_key"
                   value="{{ old('request_key', (string) \Illuminate\Support\Str::uuid()) }}">

            <label for="order_item_id">الصنف</label>

            <select required id="order_item_id" name="order_item_id">

                <option value="">اختر الصنف</option>

                @foreach($order->items as $item)

                    @continue((float)$item->quantity <= 0)

                    <option value="{{ $item->id }}"
                            @selected(old('order_item_id') == $item->id)>

                        {{ $item->product_name }}
                        @if($item->variant_name_snapshot)
                            — {{ $item->variant_name_snapshot }}
                        @endif
                        × {{ (float)$item->quantity }}

                    </option>

                @endforeach

            </select>

            <label for="quantity">الكمية التي لم تصل</label>

            <input type="number"
                   name="quantity"
                   id="quantity"
                   min="0.001"
                   step="0.001"
                   value="{{ old('quantity',1) }}"
                   required>

            <label for="reason">سبب المتابعة</label>

            <textarea id="reason"
                      name="reason"
                      rows="3"
                      minlength="8"
                      maxlength="500"
                      required>{{ old('reason','تم تحضير الصنف ونُسي تسليمه للزبون.') }}</textarea>

            <label style="display:flex;gap:8px;align-items:start;line-height:1.6">

                <input type="checkbox"
                       name="already_prepared"
                       value="1"
                       required>

                أؤكد أن الصنف محضّر بالفعل ولا يحتاج
                إلى إعادة تحضير أو خصم مخزون جديد.

            </label>

            <button type="submit" class="btn full">
                تسجيل المتابعة وتجهيز ورقة الطباعة
            </button>

        </form>
    </div>

    <div class="panel" data-tish5084-section="delivery">
        <h2>سجل متابعات التسليم</h2>

        @forelse($history as $entry)

            @php
                $values=$entry->new_values;
                $date=$entry->created_at?->copy()->timezone('Asia/Gaza');
            @endphp

            <div class="row">
                <div>
                    <strong>
                        {{ $values['product_name'] ?? 'صنف' }}
                        × {{ (float)($values['quantity'] ?? 0) }}
                    </strong>

                    <p class="muted">
                        {{ $entry->user?->name ?? '—' }}

                        @if($date)
                            · {{ $date->format('d/m/Y g:i') }}
                            {{ $date->format('A') === 'AM' ? 'صباحًا' : 'مساءً' }}
                        @endif
                    </p>

                    <div class="muted">
                        {{ $entry->metadata['reason'] ?? '' }}
                    </div>
                </div>

                <a class="btn outline"
                   href="{{ route('orders.delivery-correction', [
                       'order'=>$order,
                       'ticket'=>$entry->id
                   ]) }}">
                    طباعة
                </a>
            </div>

        @empty

            <p class="muted">لا توجد متابعات مسجلة لهذا الطلب.</p>

        @endforelse
    </div>

@endif

</div>

<script>
(()=> {
  const nav=document.getElementById('tish5084-tabs');
  if(!nav)return;
  const sections=[...document.querySelectorAll('[data-tish5084-section]')];
  const buttons=[...nav.querySelectorAll('button[data-section]')];
  const available=new Set(sections.map(p=>p.dataset.tish5084Section));
  function show(key){
    if(!available.has(key))return;
    sections.forEach(p=>{p.hidden=p.dataset.tish5084Section!==key;});
    buttons.forEach(b=>b.setAttribute('aria-pressed',String(b.dataset.section===key)));
  }
  buttons.forEach(b=>{
    b.hidden=!available.has(b.dataset.section);
    b.addEventListener('click',()=>show(b.dataset.section));
  });
  const first=available.has(nav.dataset.initial)?nav.dataset.initial:available.values().next().value;
  if(first){nav.hidden=false;show(first);}
  // A link from the hall only opens a line already rendered for this user.
  const amendment=document.getElementById('tish-order-amendment');
  if(amendment){
    const lines=[...amendment.querySelectorAll('[data-amend-line]')];
    const search=document.getElementById('tish-line-search');
    const empty=document.getElementById('tish-line-empty');
    if(lines.length>4){
      search.hidden=false;
      const names=lines.map(line=>(line.querySelector('summary') || line).textContent.toLowerCase());
      search.addEventListener('input',()=>{
        const query=search.value.trim().toLowerCase();
        lines.forEach((line,i)=>{line.hidden=!names[i].includes(query);});
        empty.hidden=lines.some(line=>!line.hidden);
      });
    }
    if(first==='items' && /^#tish-amend-[0-9]+$/.test(location.hash)
        && !document.querySelector('.panel.error[role="alert"]') && !amendment.querySelector('details[open]')){
      const target=lines.find(line=>line.id===location.hash.slice(1));
      if(target){
        target.open=true;
        target.querySelector('summary').focus({preventScroll:true});
        target.scrollIntoView({block:'start'});
      }
    }
  }
  const form=document.querySelector('#tish-guest-details form');
  if(form)form.addEventListener('submit',e=>{
    if(!form.checkValidity())return;
    if(form.dataset.submitting==='1'){e.preventDefault();return;}
    form.dataset.submitting='1';
    const b=form.querySelector('button[type=submit]');
    if(b){b.disabled=true;b.textContent='جاري الحفظ...';}
  });
})();
</script>


<script id="tish-unified-customer-js-v50971">
(() => {

    'use strict';

    function initializeV50971() {

        const form = document.getElementById(
            'tish50941-customer-form'
        );

        const modal = document.getElementById(
            'rbQuickCustomerModal'
        );

        const select = document.getElementById(
            'rbCustomerSelect'
        );

        if (!form || !modal || !select) return;

        const manual = document.getElementById(
            'tish-guest-details'
        );

        if (manual) {

            manual.dataset.v50971ManualHidden = '1';
        }

        const name = document.getElementById(
            'rbQuickCustomerName'
        );

        const phone = document.getElementById(
            'rbQuickCustomerPhone'
        );

        const type = document.getElementById(
            'rbQuickCustomerType'
        );

        const save = document.getElementById(
            'rbQuickCustomerSave'
        );

        const open = document.getElementById(
            'rbQuickCustomerOpen'
        );

        const error = document.getElementById(
            'rbQuickCustomerError'
        );

        if (!name || !phone || !type || !save) return;

        function simplifyPopup() {

            type.value = 'individual';

            name.required = true;
            name.placeholder = 'أدخل اسم العميل';
            name.autocomplete = 'name';

            phone.required = false;
            phone.removeAttribute('required');
            phone.type = 'tel';
            phone.autocomplete = 'tel';
            phone.placeholder = 'رقم الجوال (اختياري)';

            const allowed = new Set([
                'rbQuickCustomerName',
                'rbQuickCustomerPhone'
            ]);

            modal.querySelectorAll(
                'input,select,textarea'
            ).forEach(field => {

                if (allowed.has(field.id)) return;

                if (field.type === 'hidden') return;

                const group = field.closest(
                    '.rb-field,.field,.form-group'
                ) || field.parentElement;

                if (
                    group &&
                    modal.contains(group) &&
                    !group.contains(name) &&
                    !group.contains(phone) &&
                    !group.contains(save)
                ) {
                    group.dataset.v50971ExtraField = '1';
                } else {
                    field.style.display = 'none';

                    modal.querySelectorAll('label')
                        .forEach(label => {
                            if (label.htmlFor === field.id) {
                                label.style.display = 'none';
                            }
                        });
                }
            });

            modal.querySelectorAll(
                '[data-quick-institution]'
            ).forEach(el => {
                if (!el.contains(name) &&
                    !el.contains(phone)) {

                    el.dataset.v50971ExtraField = '1';
                }
            });

            const nameLabel = modal.querySelector(
                'label[for="rbQuickCustomerName"]'
            );

            const phoneLabel = modal.querySelector(
                'label[for="rbQuickCustomerPhone"]'
            );

            if (nameLabel) {
                nameLabel.textContent = 'اسم العميل *';
            }

            if (phoneLabel) {
                phoneLabel.textContent =
                    'رقم الجوال (اختياري)';
            }

            save.textContent = 'إضافة العميل واختياره';

            const heading = modal.querySelector('h2');

            if (heading) {
                heading.textContent = 'إضافة عميل جديد';
            }
        }

        simplifyPopup();

        // Keep native creation and selection handlers.

        open?.addEventListener('click', () => {

            simplifyPopup();

            requestAnimationFrame(() => {
                if (!modal.hidden) name.focus();
            });
        });

        save.addEventListener('click', event => {

            if (!name.value.trim()) {

                event.preventDefault();
                event.stopImmediatePropagation();

                if (error) {
                    error.textContent =
                        'يرجى إدخال اسم العميل.';
                    error.hidden = false;
                }

                name.focus();
            }

        },true);

        name.addEventListener('input', () => {
            if (error && name.value.trim()) {
                error.hidden = true;
            }
        });

        modal.addEventListener('keydown', event => {

            if (
                event.key === 'Enter' &&
                !event.isComposing &&
                [name,phone].includes(event.target)
            ) {
                event.preventDefault();

                if (!save.disabled) save.click();
            }
        });

        const preview = document.querySelector(
            '.tish50941-selected'
        );

        function syncSelectedV50971() {

            if (preview) {
                preview.dataset.v50971Empty =
                    select.value ? '0' : '1';
            }
        }

        select.addEventListener(
            'change',syncSelectedV50971
        );

        new MutationObserver(
            syncSelectedV50971
        ).observe(select,{
            childList:true,
            subtree:true
        });

        syncSelectedV50971();

        const link = document.getElementById(
            'tish50941-link'
        );

        if (link) {
            link.textContent =
                'حفظ العميل وربطه بالطلب';
        }

    }

    if (document.readyState === 'loading') {
        document.addEventListener(
            'DOMContentLoaded',
            initializeV50971,
            {once:true}
        );
    } else {
        initializeV50971();
    }

})();
</script>

</body>
</html>
