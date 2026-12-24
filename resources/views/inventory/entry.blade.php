@extends('layouts.app')
@section('title', 'إدخال وجرد المخزون')
@section('page-title', 'إدخال وجرد المخزون')

@push('styles')
<style>
.se-head{display:flex;flex-wrap:wrap;gap:.75rem;align-items:end;justify-content:space-between;margin-bottom:1rem}
.se-head h1{margin:0}
.se-tools{display:flex;flex-wrap:wrap;gap:.5rem;align-items:center;margin-bottom:.75rem}
.se-tools input[type=search]{flex:1 1 220px;min-width:0}
.se-tools .form-select{width:auto;max-width:100%}
.se-chip{min-height:40px;padding:0 .9rem;border:1px solid var(--border);border-radius:999px;background:var(--surface);cursor:pointer;font:inherit}
.se-chip[aria-pressed=true]{background:var(--burgundy,#8a1538);border-color:transparent;color:#fff}
.se-table{width:100%;border-collapse:collapse;background:var(--surface)}
.se-table th,.se-table td{padding:.5rem .6rem;border-bottom:1px solid var(--border);text-align:start;vertical-align:middle}
.se-table .se-category th{background:var(--surface-2,#f7eef1);font-size:.85rem}
.se-table input{width:100%;max-width:130px;min-height:42px}
.se-table input[type=date]{max-width:160px}
.se-table small{display:block;opacity:.7}
.se-table tr.is-edited{background:rgba(35,122,87,.08)}
.se-table tr.is-problem{background:rgba(190,40,40,.09)}
.se-diff{font-weight:700;white-space:nowrap}
.se-diff.up{color:#1f7a4d}.se-diff.down{color:#b3261e}
.se-problem{color:#b3261e;font-weight:600}
.se-bar{position:sticky;bottom:0;z-index:5;display:flex;flex-wrap:wrap;gap:.75rem;align-items:center;justify-content:space-between;margin-top:1rem;padding:.75rem 1rem;border:1px solid var(--border);border-radius:12px;background:var(--surface);box-shadow:0 -4px 18px rgba(0,0,0,.08)}
.se-bar input{flex:1 1 200px;min-width:0}
[data-se-row][hidden],.se-category[hidden],.se-table small[hidden],#seError[hidden],#seDone[hidden]{display:none}
@media (max-width:720px){
  .se-table thead{display:none}
  .se-table tr[data-se-row]{display:grid;grid-template-columns:1fr 1fr;gap:.35rem .75rem;padding:.75rem;border-bottom:1px solid var(--border)}
  .se-table tr[data-se-row] td{padding:0;border:0}
  .se-table tr[data-se-row] td:first-child{grid-column:1/-1}
  .se-table tr[data-se-row] td[data-label]::before{content:attr(data-label);display:block;font-size:.75rem;opacity:.7}
  .se-table .se-category{display:block}.se-table .se-category th{display:block}
  .se-table input{max-width:none}
}
@media print{
  .sidebar,.topbar,.se-tools,.se-bar,.se-head .action-btns,.se-hint,.tish-mobile-nav{display:none!important}
  .se-table{font-size:12px}.se-table input{border:0;border-bottom:1px solid #333;color:transparent}
  .se-table th:nth-child(4),.se-table td:nth-child(4),.se-table th:nth-child(5),.se-table td:nth-child(5){display:none}
}
</style>
@endpush

@section('content')
@if($errors->any())
    <div class="alert alert-error" role="alert" style="margin-bottom:1rem">
        @foreach(array_unique($errors->all()) as $error)<div>{{ $error }}</div>@endforeach
    </div>
@endif
<div class="se-head">
    <div>
        <h1 class="page-heading">إدخال وجرد المخزون</h1>
        <p class="page-subheading se-hint">اكتب الكمية الموجودة فعلياً على الرف فقط. النظام يحسب الفرق ويسجّله. المادة التي تتركها فارغة لا تتغير.</p>
    </div>
    <div class="action-btns">
        @foreach($drafts as $draft)
            <button type="button" class="btn btn-outline" data-se-draft="{{ route('inventory.opening-stock.drafts.show', $draft->token) }}">
                فتح مسودة {{ \App\Support\TishDisplayTime::format($draft->updated_at, 'm/d H:i') }}
            </button>
        @endforeach
        <button type="button" class="btn btn-ghost" onclick="window.print()">طباعة ورقة جرد</button>
        <a class="btn btn-ghost" href="{{ route('inventory.movements') }}">السجل</a>
    </div>
</div>

<div class="se-tools">
    @if($locations->count() > 1)
        <select class="form-select" aria-label="الموقع" onchange="location.href='{{ route('inventory.entry') }}?location_id='+this.value">
            @foreach($locations as $option)
                <option value="{{ $option->id }}" @selected($option->id === $location->id)>{{ $option->name }}</option>
            @endforeach
        </select>
    @endif
    <input type="search" class="form-input" id="seSearch" placeholder="ابحث عن مادة" aria-label="ابحث عن مادة">
    <button type="button" class="se-chip" data-se-filter="all" aria-pressed="true">الكل {{ $rows->count() }}</button>
    <button type="button" class="se-chip" data-se-filter="empty" aria-pressed="false">بلا رصيد {{ $rows->where('quantity', '<=', 0)->count() }}</button>
    <button type="button" class="se-chip" data-se-filter="cost" aria-pressed="false">بلا تكلفة {{ $rows->where('cost', '<=', 0)->count() }}</button>
    <button type="button" class="se-chip" data-se-filter="edited" aria-pressed="false">التي كتبتها</button>
</div>

<div class="alert alert-success" id="seDone" role="status" hidden></div>
<div class="alert alert-error" id="seError" role="alert" hidden></div>

<table class="se-table" id="seTable">
    <thead><tr><th>المادة</th><th>في النظام</th><th>الموجود فعلياً</th><th>الفرق</th><th>تكلفة الوحدة ₪</th></tr></thead>
    <tbody>
    @foreach($rows->groupBy('category') as $category => $items)
        <tr class="se-category"><th colspan="5">{{ $category }}</th></tr>
        @foreach($items as $row)
            <tr data-se-row data-id="{{ $row['id'] }}" data-name="{{ $row['name'] }} {{ $row['sku'] }}"
                data-quantity="{{ $row['quantity'] }}" data-pending="{{ $row['pending'] }}" data-cost="{{ $row['cost'] }}">
                <td><strong>{{ $row['name'] }}</strong><small>{{ $row['unit'] }}</small><span class="se-problem" data-se-problem></span></td>
                <td data-label="في النظام">
                    <span dir="ltr" data-se-quantity>{{ rtrim(rtrim(number_format($row['quantity'], 3, '.', ''), '0'), '.') }}</span>
                    <small data-se-pending @if($row['pending'] <= 0) hidden @endif>باع الكاشير منها <span dir="ltr">{{ rtrim(rtrim(number_format($row['pending'], 3, '.', ''), '0'), '.') }}</span> ولم تُخصم بعد</small>
                </td>
                <td data-label="الموجود فعلياً"><input class="form-input" type="number" min="0" step="{{ $row['whole'] ? '1' : '0.001' }}" inputmode="decimal" data-se-actual aria-label="الموجود فعلياً من {{ $row['name'] }}"></td>
                <td data-label="الفرق"><span class="se-diff" dir="ltr" data-se-diff>—</span></td>
                <td data-label="تكلفة الوحدة ₪">
                    <input class="form-input" type="number" min="0" step="0.0001" inputmode="decimal" data-se-cost value="{{ $row['cost'] > 0 ? $row['cost'] : '' }}" aria-label="تكلفة وحدة {{ $row['name'] }}">
                    @if($row['expiry'])
                        <label data-se-expiry hidden><small>انتهاء الكمية الزائدة</small><input class="form-input" type="date" min="{{ now()->addDay()->toDateString() }}"></label>
                    @endif
                </td>
            </tr>
        @endforeach
    @endforeach
    </tbody>
</table>
@if($rows->isEmpty())
    <div class="card"><div class="card-body">لا توجد مواد خام مفعّلة. أضف المواد من كتالوج المنتجات أولاً.</div></div>
@endif

<div class="se-bar">
    <strong id="seCount" aria-live="polite">لم تكتب أي كمية بعد</strong>
    <input class="form-input" id="seNote" maxlength="500" placeholder="ملاحظة (اختياري)" aria-label="ملاحظة">
    <button type="button" class="btn btn-ghost" id="seClear" hidden>مسح ما كتبته</button>
    <button type="button" class="btn btn-gold" id="seSave" disabled>حفظ وتحديث المخزون</button>
</div>
@endsection

@push('scripts')
<script>
(() => {
    const locationId = {{ $location->id }};
    const storeUrl = @json(route('inventory.entry.store'));
    const draftKey = 'tish-stock-entry-{{ auth()->id() }}-' + locationId;
    const rows = [...document.querySelectorAll('[data-se-row]')];
    const byId = new Map(rows.map((row) => [row.dataset.id, row]));
    const $ = (id) => document.getElementById(id);
    const part = (row, name) => row.querySelector(`[data-se-${name}]`);
    const show = (value) => String(Math.round(value * 1000) / 1000);
    let filter = 'all';

    // A cost alone counts too: it completes a balance that never had one.
    const costOnly = (row) => part(row, 'actual').value === '' && Number(row.dataset.cost) <= 0
        && Number(row.dataset.quantity) > 0 && Number(part(row, 'cost').value) > 0;
    const edited = (row) => part(row, 'actual').value !== '' || costOnly(row);
    const actual = (row) => costOnly(row) ? Number(row.dataset.quantity) : Number(part(row, 'actual').value);

    function paint(row) {
        const isEdited = edited(row);
        const difference = isEdited ? actual(row) - Number(row.dataset.quantity) : 0;
        const label = part(row, 'diff');
        row.classList.toggle('is-edited', isEdited);
        label.textContent = !isEdited ? '—' : Math.abs(difference) < 0.0005 ? 'مطابق' : (difference > 0 ? '+' : '') + show(difference);
        label.className = 'se-diff' + (difference > 0.0005 ? ' up' : difference < -0.0005 ? ' down' : '');
        const expiry = part(row, 'expiry');
        if (expiry) expiry.hidden = difference <= 0.0005;
    }

    function summary() {
        const count = rows.filter(edited).length;
        $('seCount').textContent = count ? `ستُحفظ ${count} مادة` : 'لم تكتب أي كمية بعد';
        $('seSave').disabled = !count;
        $('seClear').hidden = !count;
    }

    function remember() {
        const values = Object.fromEntries(rows.filter(edited).map((row) => [row.dataset.id,
            [part(row, 'actual').value, part(row, 'cost').value, part(row, 'expiry')?.querySelector('input').value || '']]));
        try { localStorage.setItem(draftKey, JSON.stringify(values)); } catch (error) { /* private window */ }
    }

    function fill(id, quantity, cost, expiry) {
        const row = byId.get(String(id));
        if (!row) return false;
        if (quantity !== null && quantity !== undefined && quantity !== '') part(row, 'actual').value = quantity;
        if (Number(cost) > 0) part(row, 'cost').value = cost;
        if (expiry && part(row, 'expiry')) part(row, 'expiry').querySelector('input').value = expiry;
        paint(row);
        return true;
    }

    function apply() {
        const words = $('seSearch').value.trim().toLowerCase();
        rows.forEach((row) => {
            const matches = filter === 'all'
                || (filter === 'empty' && Number(row.dataset.quantity) <= 0)
                || (filter === 'cost' && Number(row.dataset.cost) <= 0)
                || (filter === 'edited' && edited(row));
            row.hidden = !matches || (words !== '' && !row.dataset.name.toLowerCase().includes(words));
        });
        document.querySelectorAll('.se-category').forEach((heading) => {
            let next = heading.nextElementSibling;
            heading.hidden = true;
            while (next && !next.classList.contains('se-category')) {
                if (!next.hidden) heading.hidden = false;
                next = next.nextElementSibling;
            }
        });
    }

    function problem(row, message) {
        row.classList.toggle('is-problem', !!message);
        part(row, 'problem').textContent = message || '';
    }

    function fail(message) {
        $('seError').textContent = message;
        $('seError').hidden = !message;
        if (message) (document.querySelector('.is-problem:not([hidden])') || $('seError')).scrollIntoView({block: 'center'});
    }

    async function save() {
        const chosen = rows.filter(edited);
        const button = $('seSave');
        rows.forEach((row) => problem(row, ''));
        const missing = chosen.filter((row) => actual(row) > Number(row.dataset.quantity) && actual(row) > 0 && !(Number(part(row, 'cost').value) > 0));
        if (missing.length) {
            missing.forEach((row) => problem(row, 'اكتب تكلفة الوحدة'));
            $('seSearch').value = ''; filter = 'all'; pressed(); apply();
            return fail(`${missing.length} مادة تحتاج تكلفة الوحدة قبل الحفظ.`);
        }
        fail('');
        button.disabled = true;
        button.textContent = 'جاري الحفظ…';
        try {
            const response = await fetch(storeUrl, {
                method: 'POST',
                headers: {'Content-Type': 'application/json', 'Accept': 'application/json', 'X-CSRF-TOKEN': @json(csrf_token())},
                body: JSON.stringify({
                    location_id: locationId,
                    note: $('seNote').value || null,
                    items: chosen.map((row) => ({
                        product_id: Number(row.dataset.id),
                        actual_quantity: actual(row),
                        seen_quantity: Number(row.dataset.quantity),
                        seen_pending: Number(row.dataset.pending),
                        unit_cost: part(row, 'cost').value || null,
                        expiry_date: part(row, 'expiry')?.querySelector('input').value || null,
                    })),
                }),
            });
            const data = await response.json().catch(() => ({}));
            if (response.ok) {
                localStorage.removeItem(draftKey);
                // Kept here, not in the session: the header's background checks may use a session notice up first.
                sessionStorage.setItem(draftKey, data.message);
                location.reload();
                return;
            }
            if (response.status === 409) {
                data.changed.forEach((change) => {
                    const row = byId.get(String(change.product_id));
                    row.dataset.quantity = change.quantity;
                    row.dataset.pending = change.pending;
                    part(row, 'quantity').textContent = show(change.quantity);
                    part(row, 'pending').hidden = change.pending <= 0;
                    part(row, 'pending').querySelector('span').textContent = show(change.pending);
                    paint(row);
                    problem(row, 'تغيّر رصيدها الآن');
                });
                fail('بيعت أو دخلت كميات من المواد المعلّمة أثناء الإدخال. تأكد من عددها على الرف ثم اضغط حفظ مرة ثانية.');
            } else if (response.status === 422) {
                const messages = Object.entries(data.errors || {});
                messages.forEach(([field, texts]) => {
                    const index = field.match(/^items\.(\d+)/);
                    if (index && chosen[index[1]]) problem(chosen[index[1]], texts[0]);
                });
                fail(messages.map(([, texts]) => texts[0]).slice(0, 3).join(' — ') || 'راجع الكميات ثم أعد الحفظ.');
            } else {
                fail(response.status === 419 ? 'انتهت الجلسة. حدّث الصفحة؛ ما كتبته محفوظ على هذا الجهاز.' : data.message || 'تعذر الحفظ ولم يتغير أي رصيد. حاول مرة ثانية.');
            }
        } catch (error) {
            fail('لا يوجد اتصال. ما كتبته محفوظ على هذا الجهاز. حدّث الصفحة وتأكد من الأرصدة قبل إعادة الحفظ.');
        }
        button.textContent = 'حفظ وتحديث المخزون';
        summary();
    }

    const chips = [...document.querySelectorAll('[data-se-filter]')];
    const pressed = () => chips.forEach((chip) => chip.setAttribute('aria-pressed', String(chip.dataset.seFilter === filter)));
    chips.forEach((chip) => chip.addEventListener('click', () => { filter = chip.dataset.seFilter; pressed(); apply(); }));
    $('seSearch').addEventListener('input', apply);
    $('seSave').addEventListener('click', save);
    $('seClear').addEventListener('click', () => {
        if (!confirm('مسح كل ما كتبته في هذه الصفحة؟')) return;
        localStorage.removeItem(draftKey);
        location.reload();
    });
    $('seTable').addEventListener('input', (event) => {
        const row = event.target.closest('[data-se-row]');
        if (!row) return;
        problem(row, '');
        paint(row); summary(); remember();
    });
    // Enter goes to the next material, so a counted sheet can be typed without the mouse.
    $('seTable').addEventListener('keydown', (event) => {
        if (event.key !== 'Enter' || !event.target.matches('input')) return;
        event.preventDefault();
        const visible = rows.filter((row) => !row.hidden);
        const next = visible[visible.indexOf(event.target.closest('[data-se-row]')) + 1];
        if (next) part(next, 'actual').focus();
    });
    // The wheel must scroll the list, never change a typed quantity.
    $('seTable').addEventListener('wheel', () => document.activeElement?.matches?.('input[type=number]') && document.activeElement.blur(), {passive: true});
    document.querySelectorAll('[data-se-draft]').forEach((button) => button.addEventListener('click', async () => {
        const response = await fetch(button.dataset.seDraft, {headers: {Accept: 'application/json'}});
        if (!response.ok) return fail('تعذر فتح المسودة.');
        const items = (await response.json()).payload.items || [];
        const filled = items.filter((item) => item.product_id && fill(item.product_id, item.quantity, item.unit_cost, item.expiry_date)).length;
        summary(); remember();
        fail(filled < items.length ? `فُتحت ${filled} مادة من ${items.length}. الباقي غير مفعّل أو غير محدد.` : '');
    }));

    try {
        Object.entries(JSON.parse(localStorage.getItem(draftKey) || '{}')).forEach(([id, values]) => fill(id, ...values));
    } catch (error) { localStorage.removeItem(draftKey); }
    const done = sessionStorage.getItem(draftKey);
    if (done) {
        sessionStorage.removeItem(draftKey);
        $('seDone').textContent = done;
        $('seDone').hidden = false;
        window.scrollTo(0, 0);
    }
    summary();
})();
</script>
@endpush
