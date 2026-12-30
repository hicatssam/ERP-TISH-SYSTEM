@php
    $owed = round((float) $balances->sum('balance'), 2);
    $payable = $locations->filter(fn ($location) => $balances[$location->id]['balance'] > 0);
    $canOpenVouchers = auth()->user()->can('accounting.books.view');
@endphp
<div class="card sca" id="channel-account">
    <div class="card-header"><span class="card-title">حساب القناة</span></div>
    <div class="card-body">
        @if($errors->any())<div class="sca-error" role="alert">{{ $errors->first() }}</div>@endif
        <div class="sca-sums">
            <div><small>إجمالي العمولات</small><strong>₪{{ \App\Support\SmartNumber::format((float) ($balances->sum('due')), 2) }}</strong></div>
            <div><small>المدفوع للقناة</small><strong>₪{{ \App\Support\SmartNumber::format((float) ($balances->sum('paid')), 2) }}</strong></div>
            <div class="is-main"><small>{{ $owed < 0 ? 'الباقي لك عند القناة' : 'الباقي عليك للقناة' }}</small><strong>₪{{ \App\Support\SmartNumber::format((float) (abs($owed)), 2) }}</strong></div>
        </div>
        @if($locations->count() > 1 && $payable->isNotEmpty())
            <p class="sca-hint">@foreach($payable as $location){{ $location->name }}: ₪{{ \App\Support\SmartNumber::format((float) $balances[$location->id]['balance'], 2) }}@if(! $loop->last) · @endif @endforeach</p>
        @endif

        @if($canPay && $payable->isNotEmpty())
            <form method="POST" action="{{ route('settings.sales-channels.pay', $salesChannel) }}" enctype="multipart/form-data" class="sca-form">
                @csrf
                <input type="hidden" name="request_key" value="{{ \Illuminate\Support\Str::uuid() }}">
                @if($payable->count() > 1)
                    <label>الفرع<select name="location_id" class="form-select" required>@foreach($payable as $location)<option value="{{ $location->id }}" @selected((int) old('location_id') === $location->id)>{{ $location->name }}</option>@endforeach</select></label>
                @else
                    <input type="hidden" name="location_id" value="{{ $payable->first()->id }}">
                @endif
                <label>المبلغ<input name="amount" type="number" step="0.01" min="0.01" class="form-input" value="{{ old('amount', \App\Support\SmartNumber::format($balances[$payable->first()->id]['balance'], 2, '.', '')) }}" required></label>
                <label>طريقة الدفع<select name="payment_method_id" class="form-select" required>@foreach($paymentMethods as $method)<option value="{{ $method->id }}" @selected((int) old('payment_method_id') === $method->id)>{{ $method->name_ar ?: $method->name }}</option>@endforeach</select></label>
                <label>رقم المرجع<input name="external_reference" class="form-input" maxlength="120" value="{{ old('external_reference') }}" placeholder="للحوالات"></label>
                <label>ملاحظة<input name="note" class="form-input" maxlength="300" value="{{ old('note') }}"></label>
                <label>إثبات الدفع<input name="payment_proof" type="file" class="form-input" accept=".jpg,.jpeg,.png,.webp,.pdf"></label>
                <button class="btn btn-gold">تسجيل الدفع</button>
            </form>
        @endif

        <div class="sca-lists">
            <div class="sc-table-wrap"><h3>العمولات حسب الطلب</h3><table class="data-table"><thead><tr><th>التاريخ</th><th>الطلب</th><th>رقمه عند القناة</th><th>قيمة الطلب</th><th>العمولة</th></tr></thead><tbody>
                @forelse($commissions as $row)
                    <tr><td>{{ $row->entry_date->format('Y-m-d') }}</td><td><a href="{{ route('orders.show', $row->order_id) }}">{{ $row->order?->order_number }}</a></td><td><bdi>{{ $row->order?->sales_channel_reference ?: '—' }}</bdi></td><td>₪{{ \App\Support\SmartNumber::format((float) $row->order?->total_amount, 2) }}</td><td><bdi @class(['success' => $row->amount < 0])>₪{{ \App\Support\SmartNumber::format((float) $row->amount, 2) }}</bdi></td></tr>
                @empty<tr><td colspan="5">لا توجد عمولات بعد.</td></tr>@endforelse
            </tbody></table>{{ $commissions->fragment('channel-account')->links() }}</div>
            <div class="sc-table-wrap"><h3>الدفعات للقناة</h3><table class="data-table"><thead><tr><th>التاريخ</th><th>السند</th><th>الطريقة</th><th>المبلغ</th></tr></thead><tbody>
                @forelse($payments as $payment)
                    <tr><td>{{ $payment->voucher_date->format('Y-m-d') }}</td><td>@if($canOpenVouchers)<a href="{{ route('accounting.books.vouchers.show', $payment) }}">{{ $payment->number }}</a>@else{{ $payment->number }}@endif @if($payment->status !== 'posted')<small class="danger">(معكوس)</small>@endif</td><td>{{ $payment->paymentMethod?->name_ar ?: $payment->paymentMethod?->name }}</td><td>₪{{ \App\Support\SmartNumber::format((float) $payment->amount, 2) }}</td></tr>
                @empty<tr><td colspan="4">لا توجد دفعات بعد.</td></tr>@endforelse
            </tbody></table></div>
        </div>
    </div>
</div>
<style>
.sca{margin-bottom:1.25rem}.sca-sums{display:grid;grid-template-columns:repeat(3,minmax(0,1fr));gap:1rem}.sca-sums>div{padding:.9rem 1rem;border:1px solid var(--border);border-radius:12px}.sca-sums small{display:block;color:var(--text-muted)}.sca-sums strong{display:block;margin-top:.35rem;font-size:1.25rem}.sca-sums .is-main{border-color:var(--gold);background:var(--gold-ultra)}.sca-hint{margin:.75rem 0 0;color:var(--text-muted)}.sca-error{padding:.8rem 1rem;margin-bottom:1rem;color:#b42318;background:#fef3f2;border:1px solid #fecdca;border-radius:12px}.sca-form{display:grid;grid-template-columns:repeat(auto-fit,minmax(170px,1fr));gap:.75rem;align-items:end;margin-top:1.25rem}.sca-form label{display:grid;gap:.3rem;font-weight:700;font-size:.85rem}.sca-lists{display:grid;grid-template-columns:minmax(0,1.5fr) minmax(0,1fr);gap:1.25rem;margin-top:1.5rem}.sca-lists h3{margin:0 0 .6rem;font-size:1rem}@media(max-width:1050px){.sca-lists{grid-template-columns:minmax(0,1fr)}}@media(max-width:650px){.sca-sums{grid-template-columns:minmax(0,1fr)}}
</style>
