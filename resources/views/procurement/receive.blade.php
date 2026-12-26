@extends('layouts.app')
@section('title', 'استلام بضاعة')
@section('page-title', 'استلام بضاعة')

@push('styles')
<style>
.qr-grid{display:grid;grid-template-columns:repeat(auto-fit,minmax(210px,1fr));gap:1rem}
.qr-lines{width:100%;border-collapse:collapse}
.qr-lines th,.qr-lines td{padding:.45rem .5rem;border-bottom:1px solid var(--border);text-align:start;vertical-align:top}
.qr-lines input{min-height:42px;width:100%}
.qr-lines .qr-product{min-width:220px}
.qr-lines td:not(.qr-product){min-width:110px}
.qr-lines small{display:block;min-height:1.1em;opacity:.75}
.qr-end{display:flex;flex-wrap:wrap;gap:1rem;align-items:center;justify-content:space-between;margin-top:1rem}
.qr-total{font-size:1.35rem;font-weight:800}
.qr-pay{display:flex;flex-wrap:wrap;gap:.5rem}
.qr-pay label{display:flex;align-items:center;gap:.5rem;min-height:44px;padding:0 1rem;border:1px solid var(--border);border-radius:10px;cursor:pointer}
.qr-pay label:has(input:checked){border-color:var(--burgundy,#8a1538);box-shadow:inset 0 0 0 1px var(--burgundy,#8a1538)}
@media (max-width:720px){
  .qr-lines thead{display:none}
  .qr-lines tr{display:grid;grid-template-columns:1fr 1fr;gap:.35rem .75rem;padding:.75rem 0;border-bottom:1px solid var(--border)}
  .qr-lines td,.qr-lines td:not(.qr-product){padding:0;border:0;min-width:0}
  .qr-lines .qr-product{grid-column:1/-1;min-width:0}
  .qr-lines td[data-label]::before{content:attr(data-label);display:block;font-size:.75rem;opacity:.7}
  .qr-end .btn{flex:1 1 100%}
}
</style>
@endpush

@section('content')
@include('inventory.partials.ui')
<div class="page-header">
    <h1 class="page-heading">استلام بضاعة من مورد</h1>
    <p class="page-subheading">اكتب ما وصل كما في فاتورة المورد. بحفظة واحدة تدخل الكمية إلى المخزون وتُسجَّل الفاتورة.</p>
</div>
@if($errors->any())
    <div class="alert alert-error" role="alert" style="margin-bottom:1rem">
        @foreach(array_unique($errors->all()) as $error)<div>{{ $error }}</div>@endforeach
    </div>
@endif

<form method="POST" action="{{ route('procurement.receive.store') }}" id="qrForm" autocomplete="off" data-confirm-bypass="1">
    @csrf
    <input type="hidden" name="token" value="{{ $token }}">
    <div class="card"><div class="card-body qr-grid">
        <div class="form-group">
            <label class="form-label" for="qrSupplier">المورد</label>
            <select class="form-select" name="supplier_id" id="qrSupplier">
                <option value="">{{ $canAddSupplier ? '+ مورد جديد' : 'اختر المورد' }}</option>
                @foreach($suppliers as $supplier)
                    <option value="{{ $supplier->id }}" @selected((string) old('supplier_id') === (string) $supplier->id)>{{ $supplier->name }}</option>
                @endforeach
            </select>
        </div>
        @if($canAddSupplier)
            <div class="form-group" data-new-supplier>
                <label class="form-label" for="qrNewName">اسم المورد الجديد</label>
                <input class="form-input" id="qrNewName" name="new_supplier_name" maxlength="255" value="{{ old('new_supplier_name') }}">
            </div>
            <div class="form-group" data-new-supplier>
                <label class="form-label" for="qrNewPhone">هاتفه (اختياري)</label>
                <input class="form-input" id="qrNewPhone" name="new_supplier_phone" maxlength="30" dir="ltr" value="{{ old('new_supplier_phone') }}">
            </div>
        @endif
        @if($locations->count() > 1)
            <div class="form-group">
                <label class="form-label" for="qrLocation">يدخل إلى</label>
                <select class="form-select" name="location_id" id="qrLocation">
                    @foreach($locations as $location)
                        <option value="{{ $location->id }}" @selected($locationId === $location->id)>{{ $location->name }}</option>
                    @endforeach
                </select>
            </div>
        @else
            <input type="hidden" name="location_id" value="{{ $locations->first()?->id }}">
        @endif
        <div class="form-group">
            <label class="form-label" for="qrInvoice">رقم فاتورة المورد (اختياري)</label>
            <input class="form-input" id="qrInvoice" name="invoice_number" maxlength="80" value="{{ old('invoice_number') }}">
        </div>
    </div></div>

    <div class="card" style="margin-top:1rem"><div class="card-body">
        <table class="qr-lines">
            <thead><tr><th>المادة</th><th>الكمية</th><th>سعر الوحدة ₪</th><th>المجموع ₪</th><th></th></tr></thead>
            <tbody id="qrLines"></tbody>
        </table>
        <button type="button" class="btn btn-outline" id="qrAdd" style="margin-top:.75rem">+ مادة</button>
        <datalist id="qrProducts">@foreach($products as $product)<option value="{{ $product['name'] }}"></option>@endforeach</datalist>
    </div></div>

    <div class="card" style="margin-top:1rem"><div class="card-body">
        <input class="form-input" name="note" maxlength="500" placeholder="ملاحظة (اختياري)" aria-label="ملاحظة" value="{{ old('note') }}">
        <div class="qr-end">
            <div class="qr-pay" role="radiogroup" aria-label="الدفع">
                <label><input type="radio" name="paid_cash" value="0" @checked(! old('paid_cash'))> على الحساب</label>
                @if($canPay)<label><input type="radio" name="paid_cash" value="1" @checked(old('paid_cash'))> دُفعت نقداً من الصندوق</label>@endif
            </div>
            <span class="qr-total">الإجمالي <span dir="ltr" id="qrTotal">₪0.00</span></span>
            <button class="btn btn-gold" type="submit" id="qrSave">حفظ وإدخال إلى المخزون</button>
        </div>
    </div></div>
</form>

<template id="qrLine">
    <tr>
        <td class="qr-product"><input class="form-input" list="qrProducts" placeholder="اكتب اسم المادة" data-name aria-label="المادة"><input type="hidden" data-field="product_id"><small data-info></small></td>
        <td data-label="الكمية"><input class="form-input" type="number" min="0" step="0.001" inputmode="decimal" data-field="quantity" aria-label="الكمية"><small data-unit></small></td>
        <td data-label="سعر الوحدة ₪"><input class="form-input" type="number" min="0" step="0.0001" inputmode="decimal" data-field="unit_price" aria-label="سعر الوحدة"></td>
        <td data-label="المجموع ₪"><input class="form-input" type="number" min="0" step="0.01" inputmode="decimal" data-total aria-label="المجموع"></td>
        <td><div data-expiry hidden><label><small>تاريخ الانتهاء</small><input class="form-input" type="date" data-field="expiry_date"></label>
            @if(\App\Services\Inventory\MaterialDatesService::allows(auth()->user()))<button type="button" class="iv-nodate" data-dated="0">بلا تاريخ انتهاء</button>@endif</div><button type="button" class="btn btn-ghost" data-remove>حذف</button></td>
    </tr>
</template>
@endsection

@push('scripts')
<script>
(() => {
    const products = @json($products);
    const links = @json($links);
    const old = @json(array_values((array) old('items', [])));
    const byName = new Map(products.map((product) => [product.name, product]));
    const byId = new Map(products.map((product) => [String(product.id), product]));
    const $ = (id) => document.getElementById(id);
    const field = (line, name) => line.querySelector(`[data-field="${name}"]`);
    const need = @json((object) $need);
    let next = 0;

    const link = (line) => links[$('qrSupplier').value]?.[field(line, 'product_id').value];

    function total() {
        const sum = [...$('qrLines').children].reduce((all, line) => all + Math.round(Number(field(line, 'quantity').value) * Number(field(line, 'unit_price').value) * 100) / 100, 0);
        $('qrTotal').textContent = '₪' + sum.toFixed(2);
    }

    // Quantities are in the package this supplier sells in, when one is known.
    function describe(line, setPrice) {
        const product = byId.get(field(line, 'product_id').value);
        const known = link(line);
        line.querySelector('[data-unit]').textContent = !product ? '' : known && known.factor !== 1
            ? `${known.unit || 'عبوة'} = ${known.factor} ${product.unit}` : product.unit;
        line.querySelector('[data-info]').textContent = !product ? (line.querySelector('[data-name]').value ? 'اختر المادة من القائمة' : '')
            : known ? `آخر سعر من المورد ₪${known.price}` : product.cost > 0 ? `التكلفة الحالية ₪${product.cost}` : '';
        line.querySelector('[data-expiry]').hidden = !product?.expiry;
        field(line, 'expiry_date').required = !!product?.expiry;
        const undated = line.querySelector('[data-dated]');
        if (undated && product) Object.assign(undated.dataset, {id: product.id, name: product.name});
        if (setPrice && product && known && !field(line, 'unit_price').value) field(line, 'unit_price').value = known.price;
        // A quantity from the shopping list is in stock units until somebody types over it.
        if (line.dataset.need) field(line, 'quantity').value = String(Math.ceil(line.dataset.need / (known?.factor || 1) * 1000 - 1e-6) / 1000);
    }

    function sum(line) {
        const value = Number(field(line, 'quantity').value) * Number(field(line, 'unit_price').value);
        line.querySelector('[data-total]').value = value ? value.toFixed(2) : '';
        total();
    }

    function add(values = {}) {
        const line = $('qrLine').content.firstElementChild.cloneNode(true);
        line.querySelectorAll('[data-field]').forEach((input) => {
            input.name = `items[${next}][${input.dataset.field}]`;
            input.value = values[input.dataset.field] ?? '';
        });
        next += 1;
        line.querySelector('[data-name]').value = byId.get(String(values.product_id ?? ''))?.name ?? '';
        $('qrLines').append(line);
        describe(line, false);
        sum(line);
        return line;
    }

    $('qrLines').addEventListener('input', (event) => {
        const line = event.target.closest('tr');
        delete line.dataset.need;
        if (event.target.matches('[data-name]')) {
            field(line, 'product_id').value = byName.get(event.target.value.trim())?.id ?? '';
            describe(line, true);
            sum(line);
        } else if (event.target.matches('[data-total]')) {
            const quantity = Number(field(line, 'quantity').value);
            if (quantity > 0) field(line, 'unit_price').value = String(Math.round(Number(event.target.value) / quantity * 10000) / 10000);
            total();
        } else {
            sum(line);
        }
    });
    $('qrLines').addEventListener('click', (event) => {
        if (!event.target.closest('[data-remove]')) return;
        event.target.closest('tr').remove();
        if (!$('qrLines').children.length) add();
        total();
    });
    $('qrLines').addEventListener('keydown', (event) => {
        if (event.key !== 'Enter') return;
        event.preventDefault();
        add().querySelector('[data-name]').focus();
    });
    document.addEventListener('tish:dated', (event) => {
        byId.get(String(event.detail.id)).expiry = false;
        [...$('qrLines').children].filter((line) => field(line, 'product_id').value === String(event.detail.id)).forEach((line) => {
            field(line, 'expiry_date').value = '';
            describe(line, false);
        });
    });
    $('qrAdd').addEventListener('click', () => add().querySelector('[data-name]').focus());

    function supplier() {
        document.querySelectorAll('[data-new-supplier]').forEach((box) => { box.hidden = $('qrSupplier').value !== ''; });
        [...$('qrLines').children].forEach((line) => { describe(line, true); if (line.dataset.need) sum(line); });
    }
    $('qrSupplier').addEventListener('change', supplier);
    $('qrForm').addEventListener('submit', (event) => {
        // An untouched last line is not an error.
        [...$('qrLines').children].forEach((line) => {
            if ($('qrLines').children.length > 1 && !line.querySelector('[data-name]').value && !field(line, 'quantity').value) line.remove();
        });
        if ($('qrSupplier').value !== '' && $('qrNewName')) $('qrNewName').value = '';
        const wrong = [...$('qrLines').children].find((line) => !field(line, 'product_id').value);
        if (wrong) {
            event.preventDefault();
            describe(wrong, false);
            wrong.querySelector('[data-name]').focus();
            return;
        }
        $('qrSave').disabled = true;
        $('qrSave').textContent = 'جاري الحفظ…';
    });
    window.addEventListener('pageshow', (event) => { if (event.persisted) location.reload(); });

    const wanted = old.length ? [] : Object.keys(need).filter((id) => byId.has(id));
    wanted.forEach((id) => { const line = add({product_id: id, quantity: need[id] ?? ''}); if (need[id]) line.dataset.need = need[id]; });
    if (!wanted.length) (old.length ? old : [{}]).forEach((values) => add(values));
    supplier();
})();
</script>
@endpush
