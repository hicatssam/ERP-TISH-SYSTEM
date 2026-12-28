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
.qr-lines .form-select{width:100%;min-height:42px;margin-top:4px}
.qr-lines [hidden]{display:none}
.qr-lines small[data-rise]{opacity:1;font-weight:700}
.qr-lines .iv-bad{color:#b3261e}.qr-lines .iv-good{color:#1f7a4d}
.qr-end{display:flex;flex-wrap:wrap;gap:1rem;align-items:center;justify-content:space-between;margin-top:1rem}
.qr-total{font-size:1.35rem;font-weight:800}
.qr-pay{display:flex;flex-wrap:wrap;gap:.5rem}
.qr-pay label{display:flex;align-items:center;gap:.5rem;min-height:44px;padding:0 1rem;border:1px solid var(--border);border-radius:10px;cursor:pointer}
.qr-pay label:has(input:checked){border-color:var(--burgundy,#8a1538);box-shadow:inset 0 0 0 1px var(--burgundy,#8a1538)}
[data-receive][hidden],#dsForm[hidden],#qrForm[hidden]{display:none}
.ds-hint{margin:0 0 1rem}.ds-list{display:grid;gap:.75rem}
.ds-row{display:grid;grid-template-columns:minmax(150px,1.4fr) minmax(120px,1fr) minmax(120px,1fr) minmax(110px,.8fr);gap:.75rem;align-items:end;padding-bottom:.75rem;border-bottom:1px solid var(--border)}
.ds-row small{display:block;opacity:.8}.ds-row input{width:100%;min-height:46px}
.ds-name{align-self:center}.ds-after{align-self:center;font-weight:700;color:#1f7a4d}
@media (max-width:720px){
  .ds-row{grid-template-columns:1fr 1fr}.ds-name{grid-column:1/-1;display:flex;justify-content:space-between;gap:1rem}
  .ds-after{grid-column:1/-1}.ds-after:empty{display:none}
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

@if($drinks->isNotEmpty())
    <div class="qr-pay" role="radiogroup" aria-label="ماذا وصل" style="margin-bottom:1rem">
        <label><input type="radio" name="receive_kind" value="qrForm" @checked(! $drinksOpen)> بضاعة من مورد</label>
        <label><input type="radio" name="receive_kind" value="dsForm" @checked($drinksOpen)> مشروبات بالكمية</label>
    </div>
    @include('procurement.partials.drink-supply')
@endif

<form method="POST" action="{{ route('procurement.receive.store') }}" id="qrForm" autocomplete="off" data-confirm-bypass="1" @if($drinksOpen) hidden @endif>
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
        <td data-label="الكمية"><input class="form-input" type="number" min="0" step="0.001" inputmode="decimal" data-field="quantity" aria-label="الكمية"><select class="form-select" data-field="unit" aria-label="الوحدة" hidden></select><input type="hidden" data-field="factor"><small data-unit></small>
            @if($canSetUp)<button type="button" class="iv-link" data-pack-edit hidden>بالكرتونة؟</button>@endif</td>
        <td data-label="سعر الوحدة ₪"><input class="form-input" type="number" min="0" step="0.0001" inputmode="decimal" data-field="unit_price" aria-label="سعر الوحدة"><small data-each></small><small data-rise role="status" hidden></small></td>
        <td data-label="المجموع ₪"><input class="form-input" type="number" min="0" step="0.01" inputmode="decimal" data-total aria-label="المجموع"></td>
        <td><div data-expiry hidden><label><small>تاريخ الانتهاء</small><input class="form-input" type="date" data-field="expiry_date"></label>
            @if($canSetUp)<button type="button" class="iv-nodate" data-dated="0">بلا تاريخ انتهاء</button>@endif</div><button type="button" class="btn btn-ghost" data-remove>حذف</button></td>
    </tr>
</template>
@endsection

@push('scripts')
@if($drinks->isNotEmpty())
<script>
(() => {
    const form = document.getElementById('dsForm');
    document.querySelectorAll('[name=receive_kind]').forEach((choice) => choice.addEventListener('change', () => {
        ['qrForm', 'dsForm'].forEach((id) => { document.getElementById(id).hidden = id !== choice.value; });
    }));
    const after = (input) => {
        const came = Number(input.value);
        input.closest('.ds-row').querySelector('.ds-after').textContent = came > 0 ? `يصير ${Number((Number(input.dataset.came) + came).toFixed(3))}` : '';
    };
    form.querySelectorAll('[data-came]').forEach((input) => { after(input); input.addEventListener('input', () => after(input)); });
    form.addEventListener('submit', () => {
        const save = document.getElementById('dsSave');
        save.disabled = true;
        save.textContent = 'جاري الحفظ…';
    });
})();
</script>
@endif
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

    const show = (value, digits = 3) => String(Number(Number(value).toFixed(digits)));

    // Loose, in the package it is counted in, or in the one this supplier sells.
    function units(product, known) {
        const all = [{key: 'base', factor: 1, name: product.unit}];
        if (product.pack) all.push({key: 'pack', factor: product.pack.size, name: product.pack.name});
        if (known && !all.some((unit) => unit.factor === known.factor)) all.push({key: 'link', factor: known.factor, name: known.unit || 'عبوة'});
        return all;
    }
    const unit = (line) => {
        const product = byId.get(field(line, 'product_id').value);
        return product && units(product, link(line)).find((one) => one.key === field(line, 'unit').value);
    };

    // The choice follows what this supplier sold last time, until somebody chooses.
    function choices(line, wanted) {
        const product = byId.get(field(line, 'product_id').value);
        const known = link(line);
        const all = product ? units(product, known) : [];
        const select = field(line, 'unit');
        const usual = all.find((one) => one.factor === (known?.factor ?? 1))?.key;
        select.replaceChildren(...all.map((one) => new Option(one.factor === 1 ? one.name : `${one.name} (${show(one.factor)} ${product.unit})`, one.key)));
        select.value = all.some((one) => one.key === wanted) ? wanted : usual ?? '';
        select.hidden = all.length < 2;
        field(line, 'factor').value = unit(line)?.factor ?? '';
    }

    // What the quantity and the price mean in the stock unit.
    function each(line) {
        const product = byId.get(field(line, 'product_id').value);
        const factor = unit(line)?.factor ?? 1;
        const quantity = Number(field(line, 'quantity').value), price = Number(field(line, 'unit_price').value);
        line.querySelector('small[data-unit]').textContent = !product ? '' : factor === 1 ? (field(line, 'unit').hidden ? product.unit : '')
            : quantity > 0 ? `= ${show(quantity * factor)} ${product.unit}` : '';
        line.querySelector('[data-each]').textContent = product && factor !== 1 && price > 0 ? `₪${show(price / factor, 4)} لل${product.unit}` : '';
        compare(line, product, price / factor, factor);
    }

    // Against the last purchase from anyone. A price many times away is a wrong unit more often than a dear supplier.
    function compare(line, product, price, factor) {
        const box = line.querySelector('[data-rise]');
        const last = product?.last;
        const percent = last && price > 0 ? Math.round((price - last.price) / last.price * 1000) / 10 : 0;
        const wrong = last && price > 0 && (price > last.price * 3 || price < last.price / 3);
        box.hidden = !wrong && Math.abs(percent) < {{ \App\Services\Procurement\PurchasePriceService::RISE_PERCENT }};
        box.className = wrong || percent > 0 ? 'iv-bad' : 'iv-good';
        box.textContent = box.hidden ? '' : wrong ? `بعيد عن آخر شراء ₪${show(last.price * factor, 4)}. تأكد من السعر والوحدة`
            : `${percent > 0 ? 'أغلى' : 'أرخص'} ${Math.abs(percent)}%، آخر شراء ₪${show(last.price * factor, 4)}`;
        box.title = last ? `${last.supplier}، ${last.day}` : '';
    }

    function describe(line, setPrice) {
        const product = byId.get(field(line, 'product_id').value);
        const known = link(line);
        const factor = unit(line)?.factor ?? 1;
        line.querySelector('[data-info]').textContent = !product ? (line.querySelector('[data-name]').value ? 'اختر المادة من القائمة' : '')
            : known ? `آخر سعر من المورد ₪${show(known.price / known.factor * factor, 4)}` : product.cost > 0 ? `التكلفة الحالية ₪${show(product.cost * factor, 4)}` : '';
        const pack = line.querySelector('[data-pack-edit]');
        if (pack) pack.hidden = !product || !!product.pack;
        if (pack && product) Object.assign(pack.dataset, {id: product.id, name: product.name, unit: product.unit});
        line.querySelector('[data-expiry]').hidden = !product?.expiry;
        field(line, 'expiry_date').required = !!product?.expiry;
        const undated = line.querySelector('[data-dated]');
        if (undated && product) Object.assign(undated.dataset, {id: product.id, name: product.name});
        // The supplier's last price, until somebody writes the one on the paper.
        const price = field(line, 'unit_price');
        if (setPrice && (!price.value || price.value === line.dataset.auto)) {
            price.value = line.dataset.auto = product && known ? show(known.price / known.factor * factor, 4) : '';
        }
        // A quantity from the shopping list is in stock units until somebody types over it.
        if (line.dataset.need) {
            const step = unit(line)?.key === 'pack' ? 1 : 1000;   // nobody delivers half a carton
            field(line, 'quantity').value = String(Math.ceil(line.dataset.need / factor * step - 1e-6) / step);
        }
        each(line);
    }

    function sum(line) {
        const value = Number(field(line, 'quantity').value) * Number(field(line, 'unit_price').value);
        line.querySelector('[data-total]').value = value ? value.toFixed(2) : '';
        each(line);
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
        choices(line, values.unit ?? (values.quantity && byId.get(String(values.product_id))?.pack ? 'pack' : undefined));
        describe(line, false);
        sum(line);
        return line;
    }

    $('qrLines').addEventListener('input', (event) => {
        const line = event.target.closest('tr');
        if (event.target.matches('[data-field=unit]')) {
            // What was typed from the paper stays as typed; only the suggested price follows the unit.
            field(line, 'factor').value = unit(line).factor;
            describe(line, true);
            sum(line);
            return;
        }
        delete line.dataset.need;
        if (event.target.matches('[data-name]')) {
            field(line, 'product_id').value = byName.get(event.target.value.trim())?.id ?? '';
            choices(line);
            describe(line, true);
            sum(line);
        } else if (event.target.matches('[data-total]')) {
            const quantity = Number(field(line, 'quantity').value);
            if (quantity > 0) field(line, 'unit_price').value = String(Math.round(Number(event.target.value) / quantity * 10000) / 10000);
            each(line);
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
    document.addEventListener('tish:pack', (event) => {
        const product = byId.get(String(event.detail.id));
        product.pack = event.detail.pack;
        [...$('qrLines').children].filter((line) => field(line, 'product_id').value === String(product.id)).forEach((line) => {
            choices(line, 'pack');
            describe(line, true);
            sum(line);
        });
    });
    $('qrAdd').addEventListener('click', () => add().querySelector('[data-name]').focus());

    function supplier(event) {
        document.querySelectorAll('[data-new-supplier]').forEach((box) => { box.hidden = $('qrSupplier').value !== ''; });
        [...$('qrLines').children].forEach((line) => { choices(line, event ? undefined : field(line, 'unit').value); describe(line, true); sum(line); });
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
