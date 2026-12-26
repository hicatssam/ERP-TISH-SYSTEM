@extends('layouts.app')
@section('title', 'جرد المخزون')
@section('page-title', 'جرد المخزون')

@push('styles')
<style>
.se-tools{display:grid;gap:10px;padding:12px}
.se-progress{height:6px;border-radius:9px;background:rgba(128,128,128,.18);overflow:hidden}
.se-progress i{display:block;width:0;height:100%;border-radius:9px;background:var(--iv-good);transition:width .2s}
.se-table .se-category th{position:sticky;top:var(--topbar-h,60px);z-index:2;background:var(--surface);color:var(--text);font-size:.92rem}
.se-table input{width:100%;max-width:130px;min-height:44px}
.se-table input[type=date]{max-width:160px}
.se-table small{display:block;color:var(--text-muted);font-size:.76rem}
.se-table tr.is-edited{background:rgba(35,122,87,.07)}
.se-table tr.is-problem{background:rgba(190,40,40,.09)}
.se-count{display:flex;gap:6px;align-items:center}
.se-same{flex:0 0 auto;min-height:44px;padding:0 12px;border:1px solid var(--border);border-radius:10px;background:var(--surface);color:var(--text-mid);font:inherit;font-size:.82rem;cursor:pointer}
.is-edited .se-same{display:none}
.se-diff{font-weight:700;white-space:nowrap}
.se-diff.up{color:var(--iv-good)}.se-diff.down{color:var(--iv-bad)}
.se-date{display:grid;gap:4px}
.se-problem{color:var(--iv-bad);font-weight:600}
.se-bar{position:sticky;bottom:0;z-index:5;display:flex;flex-wrap:wrap;gap:10px;align-items:center;justify-content:space-between;padding:12px 14px;border:1px solid var(--border);border-radius:14px;background:var(--surface);box-shadow:0 -4px 18px rgba(0,0,0,.08)}
.se-bar .form-input{flex:1 1 200px;min-width:0}
[data-se-row][hidden],.se-category[hidden],.se-table small[hidden]{display:none}
@media (max-width:720px){
  .se-table thead{display:none}
  .se-table tr[data-se-row]{display:grid;grid-template-columns:minmax(0,1fr) auto auto;gap:4px 10px;align-items:center;padding:9px 12px;border-bottom:1px solid var(--border)}
  .iv .se-table tr[data-se-row] td{padding:0;border:0}
  .se-table .se-category{display:block}.se-table .se-category th{display:block}
  .se-table td.se-system{grid-column:1;grid-row:2}
  .se-table td:first-child{grid-column:1;grid-row:1}
  .se-table td.se-shelf{grid-column:3;grid-row:1/3}
  .se-table td.se-change{grid-column:2;grid-row:1/3}
  .se-shelf input{width:88px}
  .is-edited .se-shelf input{width:88px}
  /* The cost is asked for only when the count adds stock or none was ever recorded. */
  .se-table td.se-cost{display:none}
  .se-table tr.needs-cost td.se-cost{display:grid;grid-column:1/-1;grid-template-columns:auto 1fr;gap:4px 10px;align-items:center}
  .se-table td.se-cost::before{content:'تكلفة الوحدة ₪ (اختياري)';font-size:.82rem}
  .se-table td.se-cost input{max-width:none}
  .se-table td.se-cost .se-date{grid-column:1/-1}
  .se-bar .form-input{flex-basis:100%}
  .se-bar .btn-gold{flex:1 1 auto}
}
@media print{
  .se-tools,.se-bar,.se-same{display:none!important}
  .se-table{font-size:12px}.se-table input{border:0;border-bottom:1px solid #333;color:transparent}
  .se-table th:nth-child(4),.se-table td:nth-child(4),.se-table th:nth-child(5),.se-table td:nth-child(5){display:none}
}
</style>
@endpush

@php $shelf = $rows->where('dish', false); @endphp

@section('content')
@if($errors->any())
    <div class="alert alert-error" role="alert">
        @foreach(array_unique($errors->all()) as $error)<div>{{ $error }}</div>@endforeach
    </div>
@endif
@include('inventory.partials.ui', ['ivLocationId' => $location->id])
<div class="iv">
<div class="iv-head">
    <div>
        <h1>الجرد وإدخال الكميات</h1>
        <p class="iv-noprint">عدّ الموجود على الرف واكتبه. المادة التي تتركها فارغة لا تتغير، والسعر اختياري.</p>
    </div>
    <div class="iv-row iv-noprint">
        @foreach($drafts as $draft)
            <button type="button" class="btn btn-outline" data-se-draft="{{ route('inventory.opening-stock.drafts.show', $draft->token) }}">
                فتح مسودة {{ \App\Support\TishDisplayTime::format($draft->updated_at, 'm/d H:i') }}
            </button>
        @endforeach
        @if($canDate)<a class="btn btn-outline" href="{{ route('inventory.expiry.materials') }}">أي مواد لها تاريخ انتهاء؟</a>@endif
        <button type="button" class="btn btn-outline" onclick="window.print()">طباعة ورقة جرد</button>
    </div>
</div>

<div class="iv-panel se-tools">
    <div class="iv-row">
        @if($locations->count() > 1)
            <select class="form-select" style="width:auto" aria-label="الموقع" onchange="location.href='{{ route('inventory.entry') }}?location_id='+this.value">
                @foreach($locations as $option)
                    <option value="{{ $option->id }}" @selected($option->id === $location->id)>{{ $option->name }}</option>
                @endforeach
            </select>
        @endif
        <input type="search" class="form-input iv-search" id="seSearch" placeholder="ابحث عن مادة" aria-label="ابحث عن مادة">
    </div>
    <div class="iv-chips" role="group" aria-label="المواد المعروضة">
        <button type="button" class="iv-chip" data-se-filter="all" aria-pressed="true">الكل <b>{{ $shelf->count() }}</b></button>
        <button type="button" class="iv-chip" data-se-filter="left" aria-pressed="false">لم تُجرد <b id="seLeft">{{ $shelf->count() }}</b></button>
        <button type="button" class="iv-chip" data-se-filter="edited" aria-pressed="false">كتبتها <b id="seTyped">0</b></button>
        <button type="button" class="iv-chip" data-se-filter="empty" aria-pressed="false">بلا رصيد <b>{{ $shelf->where('quantity', '<=', 0)->count() }}</b></button>
        @if($shelf->where('repair', true)->isNotEmpty())<button type="button" class="iv-chip" data-se-filter="repair" aria-pressed="false">صلاحيتها تحتاج ضبط <b>{{ $shelf->where('repair', true)->count() }}</b></button>@endif
        @if($rows->count() > $shelf->count())<button type="button" class="iv-chip" data-se-filter="dish" aria-pressed="false" title="وجبات تُحضّر عند الطلب، ولا تُعدّ على الرف">وجبات المنيو <b>{{ $rows->count() - $shelf->count() }}</b></button>@endif
        <button type="button" class="iv-chip" data-se-filter="cost" aria-pressed="false">بلا تكلفة <b>{{ $shelf->where('cost', '<=', 0)->count() }}</b></button>
    </div>
    <div class="se-progress" role="progressbar" aria-label="تقدم الجرد" aria-valuemin="0" aria-valuemax="{{ $shelf->count() }}" id="seProgress"><i></i></div>
</div>

<div class="alert alert-success" id="seDone" role="status" hidden></div>
<div class="alert alert-error" id="seError" role="alert" hidden></div>

<div class="iv-panel"><table class="iv-table se-table" id="seTable">
    <thead><tr><th>المادة</th><th>في النظام</th><th>الموجود على الرف</th><th>الفرق</th><th>تكلفة الوحدة ₪ (اختياري)</th></tr></thead>
    <tbody>
    @foreach($rows->groupBy('category') as $category => $items)
        <tr class="se-category"><th colspan="5">{{ $category }}</th></tr>
        @foreach($items as $row)
            <tr data-se-row @if($row['dish']) data-dish hidden @endif data-id="{{ $row['id'] }}" data-name="{{ $row['name'] }} {{ $row['sku'] }}"
                data-quantity="{{ $row['quantity'] }}" data-pending="{{ $row['pending'] }}" data-cost="{{ $row['cost'] }}"
                @if($row['repair']) data-repair data-dated="{{ $row['dated'] }}" @endif>
                <td><strong>{{ $row['name'] }}</strong><span class="se-problem" data-se-problem></span></td>
                <td class="se-system">
                    <span dir="ltr" data-se-quantity>{{ rtrim(rtrim(number_format($row['quantity'], 3, '.', ''), '0'), '.') }}</span> <span class="iv-muted">{{ $row['unit'] }}<span class="iv-only-phone"> في النظام</span></span>
                    <small data-se-pending @if($row['pending'] <= 0) hidden @endif>باع الكاشير منها <span dir="ltr">{{ rtrim(rtrim(number_format($row['pending'], 3, '.', ''), '0'), '.') }}</span> ولم تُخصم بعد</small>
                    @if($row['repair'])<small>تواريخ صلاحيتها ناقصة أو لا تطابق الرصيد، والجرد يضبطها</small>@endif
                </td>
                <td class="se-shelf"><div class="se-count"><input class="form-input" type="number" min="0" step="{{ $row['whole'] ? '1' : '0.001' }}" inputmode="decimal" data-se-actual aria-label="الموجود على الرف من {{ $row['name'] }}">
                    @if($row['quantity'] > 0 && $row['pending'] <= 0)<button type="button" class="se-same" data-se-same>مطابق</button>@endif</div></td>
                <td class="se-change"><span class="se-diff" dir="ltr" data-se-diff></span></td>
                <td class="se-cost">
                    <input class="form-input" type="number" min="0" step="0.0001" inputmode="decimal" data-se-cost value="{{ $row['cost'] > 0 ? $row['cost'] : '' }}" aria-label="تكلفة وحدة {{ $row['name'] }}">
                    @if($row['expiry'])
                        <div class="se-date" data-se-expiry hidden>
                            <label><small>{{ $row['repair'] ? 'تاريخ انتهاء الموجود' : 'انتهاء الكمية الزائدة' }}</small><input class="form-input" type="date" min="{{ now()->addDay()->toDateString() }}"></label>
                            @if($canDate)<button type="button" class="iv-nodate" data-dated="0" data-id="{{ $row['id'] }}" data-name="{{ $row['name'] }}">بلا تاريخ انتهاء</button>@endif
                        </div>
                    @endif
                </td>
            </tr>
        @endforeach
    @endforeach
    </tbody>
</table></div>
@if($rows->isEmpty())
    <div class="iv-panel iv-empty">لا توجد مواد خام مفعّلة. أضف المواد من كتالوج المنتجات أولاً.</div>
@endif

<div class="se-bar">
    <strong id="seCount" aria-live="polite">لم تكتب أي كمية بعد</strong>
    <input class="form-input" id="seNote" maxlength="500" placeholder="ملاحظة (اختياري)" aria-label="ملاحظة">
    <button type="button" class="btn btn-ghost" id="seClear" hidden>مسح ما كتبته</button>
    <button type="button" class="btn btn-gold" id="seSave" disabled>حفظ الجرد</button>
</div>
</div>
@endsection

@push('scripts')
<script>
(() => {
    const locationId = {{ $location->id }};
    const storeUrl = @json(route('inventory.entry.store'));
    const draftKey = 'tish-stock-entry-{{ auth()->id() }}-' + locationId;
    const rows = [...document.querySelectorAll('[data-se-row]')];
    // Dishes made to order are not on the shelf: out of the list and its progress, but never lost.
    const shelf = rows.filter((row) => !('dish' in row.dataset));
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
        label.textContent = !isEdited ? '' : Math.abs(difference) < 0.0005 ? 'مطابق' : (difference > 0 ? '+' : '') + show(difference);
        label.className = 'se-diff' + (difference > 0.0005 ? ' up' : difference < -0.0005 ? ' down' : '');
        const expiry = part(row, 'expiry');
        // With batches to put right, a date is needed for whatever no dated batch covers.
        if (expiry) expiry.hidden = 'repair' in row.dataset
            ? !isEdited || actual(row) - Number(row.dataset.dated) <= 0.0005 : difference <= 0.0005;
        row.classList.toggle('needs-cost', difference > 0.0005 || (isEdited && actual(row) > 0 && Number(row.dataset.cost) <= 0));
    }

    function summary() {
        const count = rows.filter(edited).length;
        const done = shelf.filter(edited).length;
        $('seCount').textContent = count ? `جُردت ${done} من ${shelf.length} مادة` + (count > done ? `، و${count - done} من الوجبات` : '') : 'لم تكتب أي كمية بعد';
        $('seLeft').textContent = shelf.length - done;
        $('seTyped').textContent = count;
        $('seProgress').setAttribute('aria-valuenow', done);
        $('seProgress').firstElementChild.style.width = (shelf.length ? done / shelf.length * 100 : 0) + '%';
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
            const dish = 'dish' in row.dataset;
            const matches = filter === 'dish' ? dish
                : dish ? edited(row) || (filter === 'all' && words !== '')
                : filter === 'all'
                || (filter === 'empty' && Number(row.dataset.quantity) <= 0)
                || (filter === 'cost' && Number(row.dataset.cost) <= 0)
                || (filter === 'repair' && 'repair' in row.dataset)
                || (filter === 'edited' && edited(row))
                || (filter === 'left' && !edited(row));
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
        button.textContent = 'حفظ الجرد';
        summary();
    }

    document.addEventListener('tish:dated', (event) => {
        const row = byId.get(String(event.detail.id));
        part(row, 'expiry')?.remove();
        delete row.dataset.repair;
        problem(row, '');
        paint(row); remember();
    });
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
    $('seTable').addEventListener('click', (event) => {
        if (!event.target.closest('[data-se-same]')) return;
        const row = event.target.closest('[data-se-row]');
        part(row, 'actual').value = Number(row.dataset.quantity);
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
    summary(); apply();
})();
</script>
@endpush
