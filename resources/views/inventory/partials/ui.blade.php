{{-- The look and the tabs shared by the everyday stock pages. --}}
@php
    $ivUser = auth()->user();
    $ivLocation = array_filter(['location_id' => $ivLocationId ?? null]);
    $ivTabs = array_filter([
        ['inventory.index', 'المخزون', $ivUser->can('inventory.view')],
        ['inventory.shopping', 'قائمة الشراء', $ivUser->can('inventory.view')],
        ['procurement.receive', 'استلام بضاعة', \App\Http\Controllers\Procurement\QuickReceiptController::allows($ivUser)],
        ['inventory.entry', 'الجرد', $ivUser->can('inventory.count')],
        ['inventory.menu', 'خصم المنيو', \App\Http\Controllers\Inventory\MenuDeductionController::allows($ivUser)],
        ['inventory.movements', 'الحركات', $ivUser->can('inventory.view')],
        ['inventory.expiry.index', 'الصلاحية', $ivUser->can('inventory.view')],
    ], fn (array $tab): bool => $tab[2] && \Illuminate\Support\Facades\Route::has($tab[0]));
@endphp
@once
<style>
.iv{--iv-main:var(--theme-primary,#8a1538);--iv-good:#1f7a4d;--iv-warn:#8a5a00;--iv-bad:#b3261e;display:grid;grid-template-columns:minmax(0,1fr);gap:14px}
.iv *{box-sizing:border-box}
.iv [hidden]{display:none!important}
.iv h1,.iv h2,.iv p{margin:0}
.iv-nav{display:flex;gap:4px;overflow-x:auto;scrollbar-width:none;margin-bottom:14px;padding:4px;border:1px solid var(--border);border-radius:14px;background:var(--surface)}
.iv-nav::-webkit-scrollbar{display:none}
.iv-nav a{flex:1 0 auto;display:grid;place-items:center;min-height:42px;padding:0 14px;border-radius:10px;color:var(--text-mid);font-weight:700;font-size:.88rem;text-decoration:none;white-space:nowrap}
.iv-nav a:hover{background:rgba(138,21,56,.06)}
.iv-nav a[aria-current]{background:var(--theme-primary,#8a1538);color:#fff}
.iv-head{display:flex;flex-wrap:wrap;gap:10px;align-items:center;justify-content:space-between}
.iv-head h1{font-size:1.35rem;font-weight:800}
.iv-head p,.iv-muted{color:var(--text-muted);font-size:.82rem}
.iv-row{display:flex;flex-wrap:wrap;gap:8px;align-items:center}
.iv-good{color:var(--iv-good)}.iv-warn{color:var(--iv-warn)}.iv-bad{color:var(--iv-bad)}
.iv-num{direction:ltr;unicode-bidi:isolate;font-variant-numeric:tabular-nums}
.iv-stats{display:grid;grid-template-columns:repeat(4,minmax(0,1fr));gap:10px}
.iv-stat{display:grid;gap:2px;padding:12px 14px;border:1px solid var(--border);border-radius:14px;background:var(--surface);color:inherit;text-decoration:none}
a.iv-stat:hover,a.iv-stat:focus-visible{border-color:var(--iv-main)}
.iv-stat strong{font-size:1.45rem;line-height:1.3;font-weight:800}
.iv-stat span{font-size:.8rem;color:var(--text-muted)}
.iv-panel{border:1px solid var(--border);border-radius:14px;background:var(--surface);overflow:clip}
.iv-search{flex:1 1 260px;min-width:0;min-height:46px}
.iv-chips{display:flex;gap:6px;overflow-x:auto;scrollbar-width:none;padding:2px 0}
.iv-chips::-webkit-scrollbar{display:none}
.iv-chip{flex:0 0 auto;display:inline-flex;gap:6px;align-items:center;min-height:40px;padding:0 14px;border:1px solid var(--border);border-radius:999px;background:var(--surface);color:inherit;font:inherit;font-size:.85rem;text-decoration:none;cursor:pointer}
.iv-chip b{font-variant-numeric:tabular-nums}
.iv-chip[aria-current],.iv-chip[aria-pressed=true]{background:var(--iv-main);border-color:var(--iv-main);color:#fff}
.iv-table{width:100%;border-collapse:collapse}
.iv-table th{padding:10px 12px;border-bottom:1px solid var(--border);background:rgba(138,21,56,.05);color:var(--text-mid);font-size:.78rem;font-weight:700;text-align:start;white-space:nowrap}
.iv-table td{padding:10px 12px;border-bottom:1px solid var(--border);vertical-align:middle;text-align:start}
.iv-table tr:last-child td{border-bottom:0}
.iv-item{display:flex;gap:10px;align-items:center;min-width:0}
.iv-item strong{display:block;font-size:.95rem;line-height:1.45}
.iv-item small{color:var(--text-muted);font-size:.76rem}
.iv-pic{flex:0 0 42px;width:42px;height:42px;display:grid;place-items:center;border-radius:10px;background:rgba(138,21,56,.08);color:var(--iv-main);font-weight:800;object-fit:cover}
.iv-left strong{font-size:1.1rem}
.iv-bar{display:block;width:96px;height:5px;margin-top:5px;border-radius:9px;background:rgba(128,128,128,.18);overflow:hidden}
.iv-bar i{display:block;height:100%;border-radius:9px;background:currentColor}
.iv-tag{display:inline-block;padding:3px 10px;border-radius:999px;background:rgba(31,122,77,.1);color:var(--iv-good);font-size:.76rem;font-weight:700;white-space:nowrap}
.iv-tag.iv-warn{background:rgba(180,120,0,.13);color:var(--iv-warn)}.iv-tag.iv-bad{background:rgba(179,38,30,.1);color:var(--iv-bad)}
.iv-empty{padding:42px 16px;text-align:center;color:var(--text-muted)}
.iv-empty strong{display:block;margin-bottom:4px;color:var(--text);font-size:1.02rem}
.iv-nodate{min-height:36px;padding:0 10px;border:1px dashed var(--border);border-radius:10px;background:none;color:var(--text-mid);font:inherit;font-size:.78rem;cursor:pointer;justify-self:start}
.iv-dialog{width:min(400px,calc(100vw - 32px));margin:auto;padding:18px;border:0;border-radius:16px;background:var(--surface);color:inherit;box-shadow:0 18px 60px rgba(0,0,0,.3)}
.iv-dialog::backdrop{background:rgba(20,8,12,.5)}
.iv-dialog h2{font-size:1.1rem;font-weight:800}
.iv-dialog .form-select{width:auto;min-height:46px}.iv-dialog input{width:110px;min-height:46px}
.iv-link{padding:4px 0;border:0;background:none;color:var(--text-muted);font:inherit;font-size:.76rem;cursor:pointer}
.iv-link:hover,.iv-link:focus-visible{color:var(--iv-main,#8a1538);text-decoration:underline;text-underline-offset:3px}
.iv-more{position:relative}
.iv-more summary{list-style:none;cursor:pointer}
.iv-more summary::-webkit-details-marker{display:none}
.iv-menu{position:absolute;inset-inline-end:0;z-index:30;display:grid;min-width:210px;margin-top:6px;padding:6px;border:1px solid var(--border);border-radius:12px;background:var(--surface);box-shadow:0 14px 34px rgba(0,0,0,.16)}
.iv-menu>*{display:flex;align-items:center;min-height:44px;padding:0 12px;border:0;border-radius:8px;background:none;color:inherit;font:inherit;font-size:.9rem;text-align:start;text-decoration:none;cursor:pointer}
.iv-menu>*:hover{background:rgba(138,21,56,.06)}
@media (min-width:721px){.iv-only-phone{display:none!important}}
@media (max-width:720px){
  .iv-stats{grid-template-columns:repeat(2,minmax(0,1fr));gap:8px}
  .iv-stat{padding:10px 12px}.iv-stat strong{font-size:1.2rem}
  .iv-head h1{font-size:1.15rem}
  .iv-nav{margin-inline:-2px}
  .iv-nav a{padding:0 12px}
}
@media print{.iv-nav,.iv-noprint,.sidebar,.topbar,.tish-mobile-nav{display:none!important}}
</style>
@endonce
@if(\App\Services\Inventory\MaterialDatesService::allows($ivUser))
<script>
// Cups and bags have no expiry date: say so once, where the date is asked for.
document.addEventListener('click', async (event) => {
    const button = event.target.closest('[data-dated]');
    if (!button) return;
    const dated = button.dataset.dated === '1';
    if (!dated && !confirm(`«${button.dataset.name}» بلا تاريخ انتهاء؟ لن يُطلب تاريخها بعد الآن.`)) return;
    button.disabled = true;
    const data = await fetch(`{{ url('inventory/expiry/materials') }}/${button.dataset.id}`, {method: 'PUT', body: JSON.stringify({dated}),
        headers: {'Content-Type': 'application/json', Accept: 'application/json', 'X-CSRF-TOKEN': @json(csrf_token())}})
        .then(async (response) => ({ok: response.ok, ...await response.json()})).catch(() => ({}));
    button.disabled = false;
    if (!data.ok) return alert(data.message || 'لا يوجد اتصال، ولم يتغير شيء. حاول مرة ثانية.');
    document.dispatchEvent(new CustomEvent('tish:dated', {detail: {id: button.dataset.id, dated, message: data.message}}));
});
</script>
<dialog class="iv-dialog" id="ivPack" aria-labelledby="ivPackName"><form class="iv" method="dialog">
    <h2 id="ivPackName"></h2>
    <p class="iv-muted">كيف تكون على الرف؟ بعدها تعدّ العبوات، والنظام يحسب الكمية.</p>
    <div class="iv-row"><select class="form-select" name="unit" aria-label="نوع العبوة">
        @foreach(\App\Support\StockUnit::packs() as $code => $label)<option value="{{ $code }}">{{ $label }}</option>@endforeach
    </select> فيها <input class="form-input" name="size" type="number" min="0" step="any" inputmode="decimal" aria-label="كم في العبوة"> <span data-unit></span></div>
    <p class="iv-bad" role="alert" data-error></p>
    <div class="iv-row"><button type="submit" class="btn btn-gold">حفظ</button><button type="button" class="btn btn-outline" data-loose>بلا عبوة</button>
        <button type="button" class="btn btn-ghost" data-cancel>إلغاء</button></div>
</form></dialog>
<script>
// Count and receive by the carton: a button with [data-pack-edit] opens this for its material.
(() => {
    const dialog = document.getElementById('ivPack'), form = dialog.querySelector('form'), error = form.querySelector('[data-error]');
    let id;
    document.addEventListener('click', (event) => {
        const button = event.target.closest('[data-pack-edit]');
        if (!button) return;
        id = button.dataset.id;
        form.querySelector('h2').textContent = button.dataset.name;
        form.querySelector('[data-unit]').textContent = button.dataset.unit;
        form.querySelector('[data-loose]').hidden = !button.dataset.size;
        form.elements.unit.value = button.dataset.code || 'carton';
        form.elements.size.value = button.dataset.size || '';
        error.textContent = '';
        dialog.showModal();
        form.elements.size.focus();
    });
    async function save(size) {
        const data = await fetch(`{{ url('inventory/items') }}/${id}/pack`, {method: 'PUT', body: JSON.stringify({unit: form.elements.unit.value, size}),
            headers: {'Content-Type': 'application/json', Accept: 'application/json', 'X-CSRF-TOKEN': @json(csrf_token())}})
            .then(async (response) => ({ok: response.ok, ...await response.json()})).catch(() => ({}));
        if (!data.ok) { error.textContent = Object.values(data.errors || {})[0]?.[0] || data.message || 'لا يوجد اتصال، ولم يتغير شيء. حاول مرة ثانية.'; return; }
        dialog.close();
        document.dispatchEvent(new CustomEvent('tish:pack', {detail: {id, pack: data.pack, message: data.message}}));
    }
    form.addEventListener('submit', (event) => {
        event.preventDefault();
        if (form.elements.size.value) save(form.elements.size.value); else error.textContent = 'اكتب كم فيها.';
    });
    form.querySelector('[data-loose]').addEventListener('click', () => save(null));
    form.querySelector('[data-cancel]').addEventListener('click', () => dialog.close());
})();
</script>
@endif
<nav class="iv-nav" aria-label="أقسام المخزون">
    @foreach($ivTabs as [$name, $label])
        <a href="{{ route($name, $ivLocation) }}" @if(request()->routeIs($name === 'inventory.expiry.index' ? 'inventory.expiry.*' : $name)) aria-current="page" @endif>{{ $label }}</a>
    @endforeach
</nav>
<script>
(() => { const nav = document.currentScript.previousElementSibling, on = nav.querySelector('[aria-current]');
    if (on) nav.scrollLeft += on.getBoundingClientRect().left - nav.getBoundingClientRect().left - (nav.clientWidth - on.clientWidth) / 2; })();
</script>
