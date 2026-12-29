{{-- Cold drinks that came, by quantity alone. Empty lines are left as they are. --}}
<form method="POST" action="{{ route('procurement.receive.drinks') }}" id="dsForm" autocomplete="off" data-confirm-bypass="1" @if(! $drinksOpen) hidden @endif>
    @csrf
    <input type="hidden" name="token" value="{{ $token }}">
    <input type="hidden" name="location_id" value="{{ $drinksLocation->id }}">
    <div class="card"><div class="card-body">
        <p class="ds-hint">اكتب عدد الحبات المستلمة من كل مشروب، وتُضاف إلى الموجود. السعر اختياري، والمشروب الذي لم يصل يبقى فارغاً.
            @if($locations->count() > 1)<b>يدخل إلى: {{ $drinksLocation->name }}</b>@endif</p>
        <div class="ds-list">
            @foreach($drinks as $drink)
                <div class="ds-row">
                    <div class="ds-name"><b>{{ $drink['name'] }}</b><small>الموجود <span dir="ltr">{{ \App\Support\StockUnit::number($drink['quantity']) }}</span></small></div>
                    <label><small>عدد الحبات المستلمة</small>
                        <input class="form-input" type="number" min="1" max="99999" step="1" inputmode="numeric" name="drinks[{{ $drink['id'] }}][quantity]" value="{{ old('drinks.'.$drink['id'].'.quantity') }}" data-came="{{ $drink['quantity'] }}"></label>
                    <label><small>سعر الحبة ₪ (اختياري)</small>
                        <input class="form-input" type="number" min="0" step="0.0001" inputmode="decimal" name="drinks[{{ $drink['id'] }}][unit_price]" value="{{ old('drinks.'.$drink['id'].'.unit_price') }}"
                            @if($drink['cost'] > 0) placeholder="الآن {{ \App\Support\StockUnit::number($drink['cost']) }}" @endif></label>
                    <small class="ds-after" aria-live="polite"></small>
                </div>
            @endforeach
        </div>
        <div class="qr-end">
            <input class="form-input" name="note" maxlength="500" placeholder="ملاحظة (اختياري)" aria-label="ملاحظة" value="{{ $drinksOpen ? old('note') : '' }}" style="flex:1 1 220px">
            <button class="btn btn-gold" type="submit" id="dsSave">حفظ التوريد</button>
        </div>
    </div></div>
</form>
