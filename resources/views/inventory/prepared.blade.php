@extends('layouts.app')
@section('title', 'التحضير')
@section('page-title', 'التحضير')

@push('styles')
<style>
.pr-grid{display:grid;grid-template-columns:repeat(auto-fill,minmax(290px,1fr));gap:14px;align-items:start}
.pr-card{display:grid;gap:10px;padding:14px}
.pr-card header{display:flex;gap:10px;align-items:flex-start;justify-content:space-between}
.pr-card h2{font-size:1.05rem;font-weight:800;overflow-wrap:anywhere}
.pr-make{display:grid;grid-template-columns:minmax(0,1fr) auto;gap:8px;align-items:center}
.pr-make .form-input{min-height:46px}
.pr-needs{display:grid;gap:3px;font-size:.84rem;color:var(--text-mid)}
.pr-needs span{display:flex;gap:10px;justify-content:space-between}
.pr-new{display:flex;flex-wrap:wrap;gap:8px;align-items:center;padding:14px}
.pr-new .form-select{flex:1 1 200px;min-height:46px}
</style>
@endpush

@section('content')
@include('inventory.partials.ui', ['ivLocationId' => $location->id])
<div class="iv">
    <div class="iv-head"><div><h1>التحضير</h1><p>الصوص والعجينة وكل ما يُحضَّر داخل المطعم. اكتب الكمية التي تم تحضيرها، وتُخصم موادها تلقائيًا.</p></div>
        @if($locations->count() > 1)
            <select class="form-select" style="width:auto" aria-label="الفرع" onchange="location.href='{{ route('inventory.prepared') }}?location_id='+this.value">
                @foreach($locations as $option)<option value="{{ $option->id }}" @selected($option->id === $location->id)>{{ $option->name }}</option>@endforeach
            </select>
        @endif
    </div>
    @if($errors->any())<div class="alert alert-danger" role="alert">{{ $errors->first() }}</div>@endif

    <div class="pr-grid">
        @foreach($rows as $row)
            @php $mine = (int) old('product_id') === $row['id']; @endphp
            <form class="iv-panel pr-card" method="POST" action="{{ route('inventory.prepared.store') }}" data-made="{{ json_encode($row) }}" data-confirm-bypass="1">
                @csrf
                <input type="hidden" name="product_id" value="{{ $row['id'] }}"><input type="hidden" name="location_id" value="{{ $location->id }}"><input type="hidden" name="token" value="{{ $token }}">
                <header><div><h2>{{ $row['name'] }}</h2><span class="{{ $row['quantity'] <= 0 ? 'iv-bad' : 'iv-muted' }}">المتوفر: <span class="iv-num">{{ \App\Support\SmartNumber::format($row['quantity'], 3) }}</span> {{ $row['unit'] }}</span></div>
                    @if($writes)<a class="btn btn-ghost btn-sm" href="{{ route('inventory.prepared.recipe', ['product' => $row['id'], 'location_id' => $location->id]) }}">الخلطة</a>@endif</header>
                <div class="pr-make"><input class="form-input" type="number" name="quantity" min="0.001" step="any" inputmode="decimal" required value="{{ $mine ? old('quantity') : \App\Support\SmartNumber::format($row['yield'], 3) }}" aria-label="الكمية التي تم تحضيرها من {{ $row['name'] }}"><span>{{ $row['unit'] }}</span></div>
                <div class="pr-needs" data-needs></div>
                <button class="btn btn-gold">تسجيل التحضير</button>
            </form>
        @endforeach
    </div>
    @if($rows->isEmpty())<div class="iv-panel iv-empty"><strong>لا توجد خلطات بعد</strong>{{ $writes ? 'اختر المادة في الأسفل واكتب خلطتها مرة واحدة.' : 'يكتب المدير الخلطة أول مرة.' }}</div>@endif

    @if($writes && $others->isNotEmpty())
        <div class="iv-panel pr-new"><strong>هل تحضّرون مادة أخرى؟</strong>
            <select class="form-select" aria-label="المادة" onchange="if (this.value) location.href = this.value"><option value="">اختر المادة لكتابة خلطتها</option>
                @foreach($others as $material)<option value="{{ route('inventory.prepared.recipe', ['product' => $material->id, 'location_id' => $location->id]) }}">{{ $material->name_ar ?: $material->name }}</option>@endforeach
            </select></div>
    @endif

    @if($made->isNotEmpty())
        <section class="iv-panel"><table class="iv-table"><thead><tr><th>آخر التحضيرات</th><th>الكمية</th><th>المستخدم والوقت</th></tr></thead><tbody>
            @foreach($made as $order)<tr><td><strong>{{ $order->product?->name_ar ?: $order->product?->name }}</strong></td><td><span class="iv-num">{{ \App\Support\SmartNumber::format($order->actual_output_quantity, 3) }}</span> {{ \App\Support\StockUnit::label($order->product?->unit) }}</td>
                <td class="iv-muted">{{ $order->creator?->displayName() }}، {{ \App\Support\BusinessTime::local($order->completed_at)->format('d/m H:i') }}</td></tr>@endforeach
        </tbody></table></section>
    @endif
</div>
<script>
document.querySelectorAll('[data-made]').forEach((form) => {
    const row = JSON.parse(form.dataset.made), needs = form.querySelector('[data-needs]'), input = form.elements.quantity, button = form.querySelector('button');
    const number = (value) => String(Number(value.toFixed(3)));
    const show = () => {
        const times = Number(input.value || 0) / row.yield;
        needs.replaceChildren(...row.items.map((item) => {
            const line = document.createElement('span'), name = document.createElement('b'), amount = document.createElement('span'), need = Number((item.need * times).toFixed(3));
            name.textContent = item.name;
            amount.textContent = `${number(need)} ${item.unit}` + (need > item.free ? `، والموجود ${number(item.free)}` : '');
            if (need > item.free) line.className = 'iv-bad';
            line.append(name, amount);
            return line;
        }));
    };
    input.addEventListener('input', show);
    form.addEventListener('submit', () => { button.disabled = true; });
    addEventListener('pageshow', () => { button.disabled = false; });
    show();
});
</script>
@endsection
