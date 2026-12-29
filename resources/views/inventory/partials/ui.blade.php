{{-- The tabs and windows shared by the everyday stock pages. --}}
@php
    $ivUser = auth()->user();
    $ivLocation = array_filter(['location_id' => $ivLocationId ?? null]);
    $ivTabs = array_filter([
        ['inventory.index', 'المخزون', $ivUser->can('inventory.view')],
        ['inventory.shopping', 'قائمة الشراء', $ivUser->can('inventory.view')],
        ['procurement.receive', 'استلام بضاعة', \App\Http\Controllers\Procurement\QuickReceiptController::allows($ivUser)],
        ['inventory.entry', 'الجرد', $ivUser->can('inventory.count')],
        ['inventory.prepared', 'التحضير', \App\Http\Controllers\Inventory\PreparedMaterialController::allows($ivUser)],
        ['inventory.menu', 'خصم المنيو وتكلفته', \App\Http\Controllers\Inventory\MenuDeductionController::allows($ivUser)],
        ['inventory.usage', 'استهلاك المواد', \App\Http\Controllers\Inventory\MenuDeductionController::allows($ivUser)],
        ['inventory.movements', 'الحركات', $ivUser->can('inventory.view')],
        ['inventory.expiry.index', 'الصلاحية', $ivUser->can('inventory.view')],
    ], fn (array $tab): bool => $tab[2] && \Illuminate\Support\Facades\Route::has($tab[0]));
@endphp
@include('partials.iv-style')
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
        <a href="{{ route($name, $ivLocation) }}" @if(request()->routeIs(['inventory.expiry.index' => 'inventory.expiry.*', 'inventory.menu' => 'inventory.menu*', 'inventory.prepared' => 'inventory.prepared*'][$name] ?? $name)) aria-current="page" @endif>{{ $label }}</a>
    @endforeach
</nav>
<script>
(() => { const nav = document.currentScript.previousElementSibling, on = nav.querySelector('[aria-current]');
    if (on) nav.scrollLeft += on.getBoundingClientRect().left - nav.getBoundingClientRect().left - (nav.clientWidth - on.clientWidth) / 2; })();
</script>
