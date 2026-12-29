@extends('layouts.app')
@section('title', $dish ? 'وصفة '.$dish->displayName() : 'خلطة '.($product->name_ar ?: $product->name))
@section('page-title', $dish ? 'وصفة صنف' : 'خلطة مادة')

@push('styles')
<style>
.dr{display:grid;gap:14px;max-width:820px}
.dr-pick{position:relative}
.dr-list{position:absolute;inset-inline:0;top:100%;z-index:20;margin-top:4px;padding:6px;border:1px solid var(--border);border-radius:12px;background:var(--surface);box-shadow:0 14px 34px rgba(0,0,0,.16)}
.dr-list button{display:flex;justify-content:space-between;gap:12px;width:100%;min-height:44px;align-items:center;padding:0 12px;border:0;border-radius:8px;background:none;color:inherit;font:inherit;text-align:start;cursor:pointer}
.dr-list button:hover,.dr-list button:focus-visible{background:rgba(138,21,56,.08)}
.dr-row{display:grid;grid-template-columns:minmax(0,1fr) 110px 92px 92px 90px 44px;gap:8px;align-items:center;padding:9px 14px;border-bottom:1px solid var(--border)}
.dr-row .form-input,.dr-row .form-select{min-height:44px;width:100%}
.dr-row>b{overflow-wrap:anywhere}
.dr-x{min-width:44px;min-height:44px;border:0;background:none;color:var(--text-muted);font-size:1.3rem;cursor:pointer}
.dr-heads{color:var(--text-muted);font-size:.78rem;min-height:0}
.dr-foot{display:flex;flex-wrap:wrap;gap:10px;align-items:center;justify-content:space-between;padding:14px}
.dr-foot strong{font-size:1.25rem}
@media (max-width:720px){.dr-heads{display:none}.dr-row{grid-template-columns:minmax(0,1fr) 84px 76px 44px}.dr-row>b{grid-column:1/-2}.dr-row [data-waste]{grid-column:3}.dr-row [data-qty]{grid-column:1;grid-row:2}.dr-row [data-unit]{grid-column:2;grid-row:2}
 .dr-row [data-waste]{grid-row:2}.dr-row [data-line]{grid-column:1/-1;grid-row:3}.dr-row .dr-x{grid-column:-2;grid-row:1}.dr-row [data-line]:empty{display:none}}
</style>
@endpush

@section('content')
@include('inventory.partials.ui', ['ivLocationId' => $dish?->location_id ?? $location->id])
<div class="iv dr">
    <div class="iv-head"><div><h1>{{ $dish?->displayName() ?? ($product->name_ar ?: $product->name) }}</h1><p>{{ $dish ? 'مواد صنف واحد. بعد الحفظ، تُخصم من المخزون مع كل عملية بيع.' : 'مواد خلطة كاملة والكمية الناتجة عنها. بعد ذلك يتم كل تحضير بخطوة واحدة.' }}</p></div>
        <a class="btn btn-ghost" href="{{ $dish ? route('inventory.menu', ['location_id' => $dish->location_id]) : route('inventory.prepared', ['location_id' => $location->id]) }}">{{ $dish ? 'كل الأصناف' : 'كل التحضيرات' }}</a></div>

    @if($errors->any())<div class="alert alert-danger" role="alert">{{ $errors->first() }}</div>@endif

    @if($dish && $product->activeVariants->isNotEmpty())
        <nav class="iv-chips" aria-label="الحجم">
            <a class="iv-chip" href="{{ route('inventory.menu.recipe', $dish) }}" @if(! $size) aria-current="page" @endif>كل الأحجام</a>
            @foreach($product->activeVariants as $variant)<a class="iv-chip" href="{{ route('inventory.menu.recipe', [$dish, 'size' => $variant->id]) }}" @if($size?->id === $variant->id) aria-current="page" @endif>{{ $variant->displayName() }}</a>@endforeach
        </nav>
    @endif

    <form method="POST" action="{{ $dish ? route('inventory.menu.recipe.save', $dish) : route('inventory.prepared.recipe.save', $product) }}" class="iv-panel" style="overflow:visible" data-confirm-bypass="1" id="dishRecipe">
        @csrf @method('PUT')
        @if($dish)<input type="hidden" name="size" value="{{ $size?->id }}">
        @else<input type="hidden" name="location_id" value="{{ $location->id }}">
        <label class="iv-row" style="padding:14px;border-bottom:1px solid var(--border)"><strong>الكمية الناتجة</strong><input class="form-input" style="width:120px;min-height:46px" type="number" name="yield" min="0.001" step="any" inputmode="decimal" required value="{{ old('yield', $yield) }}"><span>{{ $unit }}</span></label>@endif
        <div class="iv-row" style="padding:14px;border-bottom:1px solid var(--border)">
            <div class="dr-pick" style="flex:2 1 240px"><input class="form-input" type="search" id="drSearch" placeholder="ابحث عن مادة وأضفها" autocomplete="off" aria-label="أضف مادة" style="min-height:46px"><div class="dr-list" hidden></div></div>
            @if($copies->isNotEmpty())
            <select class="form-select" id="drCopy" aria-label="انسخ من صنف آخر" style="flex:1 1 180px;min-height:46px"><option value="">{{ $dish ? 'انسخ من صنف آخر' : 'انسخ من خلطة أخرى' }}</option>
                @foreach($copies as $copy)<option value="{{ $copy['id'] }}">{{ $copy['name'] }}</option>@endforeach
            </select>
            @endif
        </div>
        <div class="dr-row dr-heads" aria-hidden="true"><span>المادة</span><span>الكمية</span><span>الوحدة</span><span>هدر %</span><span>{{ $sees ? 'التكلفة' : '' }}</span><span></span></div>
        <div id="drRows"></div>
        <p class="iv-empty" id="drNone">{{ $dish ? 'أضف الخبز واللحم والصوص والعلبة، وكل ما يخرج مع الصنف.' : 'أضف كل مواد الخلطة.' }}</p>
        <div class="dr-foot">
            <div aria-live="polite">@if($sees)<strong class="iv-num" id="drCost"></strong> <span class="iv-muted" id="drShare"></span>@endif</div>
            <div class="iv-row"><button class="btn {{ $dish ? 'btn-outline' : 'btn-gold' }}" name="next" value="0">حفظ</button>@if($dish)<button class="btn btn-gold" name="next" value="1">حفظ والصنف التالي</button>@endif</div>
        </div>
    </form>
</div>
<script>
(() => {
    const materials = new Map(@json($materials).map((one) => [one.id, one])), copies = @json($copies), price = @json($price), batch = @json(! $dish), sees = @json($sees);
    // Kitchens weigh in grams while the stock is in kilos.
    const small = {kg: ['غرام', 1000], liter: ['مل', 1000]};
    const form = document.getElementById('dishRecipe'), rows = document.getElementById('drRows'), search = document.getElementById('drSearch'), list = form.querySelector('.dr-list');
    const clean = (text) => text.toLowerCase().replace(/[أإآ]/g, 'ا').replace(/ة/g, 'ه').replace(/ى/g, 'ي').replace(/[\u064B-\u0652]/g, '');
    const round = (number, digits) => Number(number.toFixed(digits));
    let changed = false;

    const total = () => {
        let sum = 0, missing = [];
        document.getElementById('drNone').hidden = rows.children.length > 0;
        rows.querySelectorAll('.dr-row').forEach((row) => {
            const material = materials.get(Number(row.dataset.id)), factor = Number(row.querySelector('[data-unit]').value);
            const base = round(Number(row.querySelector('[data-qty]').value) / factor, 3);
            row.querySelector('[data-base]').value = base || '';
            if (!sees) return;
            const cost = base * (1 + Number(row.querySelector('[data-waste]').value || 0) / 100) * material.cost;
            row.querySelector('[data-line]').textContent = material.cost > 0 ? '₪' + round(cost, 2) : 'بلا سعر';
            sum += cost;
            if (!(material.cost > 0)) missing.push(material.name);
        });
        if (!sees) return;
        document.getElementById('drCost').textContent = rows.children.length ? '₪' + round(sum, 2) : '';
        document.getElementById('drShare').textContent = !rows.children.length ? '' : missing.length ? `ناقص سعر: ${missing.slice(0, 3).join('، ')}` : price > 0 ? `${Math.round(sum / price * 100)}% من سعر البيع ₪${round(price, 2)}` : Number(form.elements.yield?.value) > 0 ? `₪${round(sum / Number(form.elements.yield.value), 2)} لكل ${@json($unit ?? '')}` : '';
    };
    const add = (id, quantity = null, waste = 0) => {
        const material = materials.get(Number(id));
        if (!material) return;
        const there = rows.querySelector(`[data-id="${material.id}"]`);
        if (there) return there.querySelector('[data-qty]').focus();
        // A dish is weighed in grams, a whole mix in kilos.
        const row = document.createElement('div'), factor = small[material.code] ? small[material.code][1] : 1;
        const shown = (quantity === null ? !batch : quantity < 1) ? factor : 1;
        row.className = 'dr-row';
        row.dataset.id = material.id;
        row.innerHTML = `<b></b><input class="form-input" type="number" min="0" step="any" inputmode="decimal" data-qty required aria-label="الكمية"><select class="form-select" data-unit aria-label="الوحدة"></select>
            <input class="form-input" type="number" min="0" max="100" step="any" inputmode="decimal" data-waste placeholder="هدر %" aria-label="هدر %"><span class="iv-muted" data-line></span>
            <button type="button" class="dr-x" aria-label="حذف">×</button><input type="hidden" data-id><input type="hidden" data-base>`;
        row.querySelector('b').textContent = material.name + (material.stopped ? ' (موقوفة)' : '');
        const unit = row.querySelector('[data-unit]');
        if (factor !== 1) unit.add(new Option(small[material.code][0], factor));
        unit.add(new Option(material.unit, 1));
        unit.value = shown;
        row.querySelector('[data-qty]').value = quantity === null ? '' : round(quantity * shown, 3);
        row.querySelector('[data-waste]').value = waste || '';
        const key = `items[${material.id}]`;
        row.querySelector('[data-id]').name = `${key}[ingredient_product_id]`;
        row.querySelector('[data-id]').value = material.id;
        row.querySelector('[data-base]').name = `${key}[quantity]`;
        row.querySelector('[data-waste]').name = `${key}[expected_waste_percent]`;
        // The same quantity in the other unit, not a thousand times more of it.
        unit.dataset.was = unit.value;
        unit.addEventListener('change', () => { const input = row.querySelector('[data-qty]'); if (input.value) input.value = round(Number(input.value) / Number(unit.dataset.was) * Number(unit.value), 3); unit.dataset.was = unit.value; total(); });
        row.querySelector('.dr-x').addEventListener('click', () => { row.remove(); changed = true; total(); });
        rows.append(row);
        total();
        return row;
    };
    const find = () => {
        const words = clean(search.value.trim()).split(/\s+/).filter(Boolean);
        list.replaceChildren(...(words.length ? [...materials.values()].filter((one) => !one.stopped && words.every((word) => clean(one.name).includes(word))).slice(0, 8) : []).map((one) => {
            const button = document.createElement('button'), unit = document.createElement('span');
            button.type = 'button'; button.dataset.add = one.id; button.textContent = one.name; unit.className = 'iv-muted'; unit.textContent = one.unit; button.append(unit);
            return button;
        }));
        if (words.length && !list.children.length) { const none = document.createElement('p'); none.className = 'iv-muted'; none.style.padding = '10px'; none.textContent = 'لا توجد مادة بهذا الاسم.'; list.append(none); }
        list.hidden = !list.children.length;
    };
    const choose = (id) => { search.value = ''; find(); changed = true; add(id)?.querySelector('[data-qty]').focus(); };
    search.addEventListener('input', find);
    search.addEventListener('keydown', (event) => { if (event.key === 'Enter') { event.preventDefault(); const first = list.querySelector('[data-add]'); if (first) choose(first.dataset.add); } else if (event.key === 'Escape') { search.value = ''; find(); } });
    list.addEventListener('click', (event) => { const button = event.target.closest('[data-add]'); if (button) choose(button.dataset.add); });
    document.addEventListener('click', (event) => { if (!event.target.closest('.dr-pick')) list.hidden = true; });
    document.getElementById('drCopy')?.addEventListener('change', (event) => {
        const copy = copies.find((one) => one.id === Number(event.target.value));
        event.target.value = '';
        if (!copy || (rows.children.length && !confirm(`تبديل المواد المكتوبة بمواد «${copy.name}»؟`))) return;
        rows.replaceChildren();
        copy.items.forEach((item) => add(item.id, item.quantity, item.waste));
        changed = true;
    });
    form.elements.yield?.addEventListener('input', () => { changed = true; total(); });
    rows.addEventListener('input', () => { changed = true; total(); });
    rows.addEventListener('keydown', (event) => { if (event.key === 'Enter') { event.preventDefault(); search.focus(); } });
    form.addEventListener('submit', (event) => { if (!rows.children.length) { event.preventDefault(); search.focus(); return; } total(); changed = false; });
    addEventListener('beforeunload', (event) => { if (changed) event.preventDefault(); });

    const typed = @json(array_values(old('items', [])));
    (typed.length ? typed.map((item) => ({id: Number(item.ingredient_product_id), quantity: Number(item.quantity), waste: Number(item.expected_waste_percent || 0)})) : @json($items))
        .forEach((item) => add(item.id, item.quantity, item.waste));
    total();
    if (!rows.children.length) search.focus();
})();
</script>
@endsection
