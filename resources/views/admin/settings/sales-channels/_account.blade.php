@php
    $money = fn ($amount): string => '₪'.\App\Support\SmartNumber::format((float) $amount, 2);
    $balance = round((float) $balances->sum('balance'), 2);
    $sums = ['due' => 'العمولات', 'collected' => 'قبضته القناة من الزبائن', 'adjusted' => 'تسويات', 'paid' => 'دفعنا للقناة', 'received' => 'قبضنا من القناة'];
    $toPay = $locations->filter(fn ($location) => $balances[$location->id]['balance'] > 0);
    $toReceive = $locations->filter(fn ($location) => $balances[$location->id]['balance'] < 0);
    $canOpenVouchers = auth()->user()->can('accounting.books.view');
@endphp
<div class="card sca" id="channel-account">
    <div class="card-header"><span class="card-title">حساب القناة</span><a class="btn btn-ghost btn-sm" href="{{ route('settings.sales-channels.statement', $salesChannel) }}">كشف الحساب</a></div>
    <div class="card-body">
        @if($errors->any())<div class="sca-error" role="alert">{{ $errors->first() }}</div>@endif
        <div class="sca-sums">
            <div class="is-main"><small>{{ $balance < 0 ? 'الباقي لك عند القناة' : 'الباقي عليك للقناة' }}</small><strong>{{ $money(abs($balance)) }}</strong></div>
            @foreach($sums as $key => $label)
                @continue($key !== 'due' && abs((float) $balances->sum($key)) < 0.005)
                <div><small>{{ $label }}</small><strong><bdi>{{ $money($balances->sum($key)) }}</bdi></strong></div>
            @endforeach
        </div>
        @if($due)
            <p @class(['sca-due', 'is-late' => $due['late']])>
                {{ $due['amount'] > 0 ? 'مستحق عليك للقناة' : 'مستحق لك من القناة' }} <strong>{{ $money(abs($due['amount'])) }}</strong>
                عن الفترة حتى {{ $due['until'] }} — {{ $due['late'] ? 'متأخر منذ' : 'موعده' }} {{ $due['on'] }}
            </p>
        @endif
        @if($locations->count() > 1 && ($toPay->isNotEmpty() || $toReceive->isNotEmpty()))
            <p class="sca-hint">@foreach($toPay->concat($toReceive) as $location){{ $location->name }}: {{ $balances[$location->id]['balance'] > 0 ? 'عليك' : 'لك' }} {{ $money(abs($balances[$location->id]['balance'])) }}@if(! $loop->last) · @endif @endforeach</p>
        @endif

        @if($canPay)
            @foreach(['pay' => $toPay, 'receive' => $toReceive] as $direction => $places)
                @continue($places->isEmpty())
                @php($mine = old('direction', $direction) === $direction)
                <form method="POST" action="{{ route('settings.sales-channels.pay', $salesChannel) }}" enctype="multipart/form-data" class="sca-form">
                    @csrf
                    <input type="hidden" name="request_key" value="{{ \Illuminate\Support\Str::uuid() }}">
                    <input type="hidden" name="direction" value="{{ $direction }}">
                    @if($places->count() > 1)
                        <label>الفرع<select name="location_id" class="form-select" required>@foreach($places as $location)<option value="{{ $location->id }}" @selected($mine && (int) old('location_id') === $location->id)>{{ $location->name }}</option>@endforeach</select></label>
                    @else
                        <input type="hidden" name="location_id" value="{{ $places->first()->id }}">
                    @endif
                    <label>{{ $direction === 'pay' ? 'المبلغ المدفوع للقناة' : 'المبلغ المقبوض من القناة' }}<input name="amount" type="number" inputmode="decimal" step="0.01" min="0.01" class="form-input" value="{{ $mine && old('amount') ? old('amount') : \App\Support\SmartNumber::format(abs($balances[$places->first()->id]['balance']), 2, '.', '') }}" required></label>
                    <label>الطريقة<select name="payment_method_id" class="form-select" required>@foreach($paymentMethods as $method)<option value="{{ $method->id }}" @selected($mine && (int) old('payment_method_id') === $method->id)>{{ $method->name_ar ?: $method->name }}</option>@endforeach</select></label>
                    <label>رقم المرجع<input name="external_reference" class="form-input" maxlength="120" value="{{ $mine ? old('external_reference') : '' }}" placeholder="للحوالات"></label>
                    <label>ملاحظة<input name="note" class="form-input" maxlength="300" value="{{ $mine ? old('note') : '' }}"></label>
                    <label>إثبات<input name="payment_proof" type="file" class="form-input" accept=".jpg,.jpeg,.png,.webp,.pdf"></label>
                    <button class="btn btn-gold">{{ $direction === 'pay' ? 'تسجيل الدفع للقناة' : 'تسجيل القبض من القناة' }}</button>
                </form>
            @endforeach

            <details class="sca-adjust" @if(old('side')) open @endif>
                <summary>تسوية على الحساب</summary>
                <p class="sca-hint">لغرامة أو تعويض أو رصيد سابق متفق عليه. تغيّر الرصيد فقط، ولا تدخل الصندوق ولا البنك.</p>
                <form method="POST" action="{{ route('settings.sales-channels.adjust', $salesChannel) }}" class="sca-form">
                    @csrf
                    <input type="hidden" name="request_key" value="{{ \Illuminate\Support\Str::uuid() }}">
                    @if($locations->count() > 1)
                        <label>الفرع<select name="location_id" class="form-select" required>@foreach($locations as $location)<option value="{{ $location->id }}" @selected((int) old('location_id') === $location->id)>{{ $location->name }}</option>@endforeach</select></label>
                    @else
                        <input type="hidden" name="location_id" value="{{ $locations->first()?->id }}">
                    @endif
                    <label>لصالح مين؟<select name="side" class="form-select" required><option value="us" @selected(old('side') === 'us')>لصالح المطعم</option><option value="channel" @selected(old('side') === 'channel')>لصالح القناة</option></select></label>
                    <label>المبلغ<input name="amount" type="number" inputmode="decimal" step="0.01" min="0.01" class="form-input" value="{{ old('side') ? old('amount') : '' }}" required></label>
                    <label>السبب<input name="note" class="form-input" minlength="5" maxlength="300" value="{{ old('side') ? old('note') : '' }}" placeholder="مثال: تعويض عن طلب تالف" required></label>
                    <button class="btn btn-ghost">تسجيل التسوية</button>
                </form>
            </details>
        @endif

        <h3>آخر الحركات</h3>
        @include('admin.settings.sales-channels._movements', ['rows' => $movements, 'showBranch' => $locations->count() > 1])
    </div>
</div>
<style>
.sca{margin-bottom:1.25rem}.sca>.card-header{display:flex;align-items:center;justify-content:space-between;gap:1rem}.sca-sums{display:grid;grid-template-columns:repeat(auto-fit,minmax(150px,1fr));gap:1rem}.sca-sums>div{padding:.9rem 1rem;border:1px solid var(--border);border-radius:12px}.sca-sums small{display:block;color:var(--text-muted)}.sca-sums strong{display:block;margin-top:.35rem;font-size:1.25rem}.sca-sums .is-main{border-color:var(--gold);background:var(--gold-ultra)}.sca-due{margin:1rem 0 0;padding:.75rem 1rem;border-radius:12px;color:#854a0e;background:#fefbe8;border:1px solid #fde272}.sca-due.is-late{color:#b42318;background:#fef3f2;border-color:#fecdca}.sca-hint{margin:.75rem 0 0;color:var(--text-muted)}.sca-error{padding:.8rem 1rem;margin-bottom:1rem;color:#b42318;background:#fef3f2;border:1px solid #fecdca;border-radius:12px}.sca-form{display:grid;grid-template-columns:repeat(auto-fit,minmax(170px,1fr));gap:.75rem;align-items:end;margin-top:1.25rem}.sca-form label{display:grid;gap:.3rem;font-weight:700;font-size:.85rem}.sca-adjust{margin-top:1.25rem;padding:.8rem 1rem;border:1px solid var(--border);border-radius:12px}.sca-adjust summary{cursor:pointer;font-weight:700}.sca h3{margin:1.5rem 0 .6rem;font-size:1rem}
</style>
