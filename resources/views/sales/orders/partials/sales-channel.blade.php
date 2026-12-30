{{-- An order entered under the wrong channel is moved with its commission. --}}
@if(\App\Http\Controllers\Restaurant\OrderSalesChannelController::offers($order, auth()->user()))
<div class="card" id="order-sales-channel" style="margin-top:1rem">
    <div class="card-header"><span class="card-title">قناة البيع: {{ $order->salesChannel->name }}@if($order->collected_by_channel) — هي قبضت من الزبون @endif</span></div>
    <div class="card-body">
        @error('sales_channel_id')<p role="alert" style="color:#b42318">{{ $message }}</p>@enderror
        @error('sales_channel_reference')<p role="alert" style="color:#b42318">{{ $message }}</p>@enderror
        <form method="POST" action="{{ route('restaurant.pos.orders.channel', $order) }}" style="display:grid;grid-template-columns:repeat(auto-fit,minmax(180px,1fr));gap:.75rem;align-items:end">
            @csrf
            <label class="form-label">القناة الصحيحة<select name="sales_channel_id" class="form-select" required>@foreach(\App\Models\SalesChannel::forPos() as $channel)<option value="{{ $channel->id }}" @selected((int) old('sales_channel_id', $order->sales_channel_id) === $channel->id)>{{ $channel->name }}</option>@endforeach</select></label>
            <label class="form-label">رقم الطلب عند القناة<input name="sales_channel_reference" class="form-input" maxlength="60" value="{{ old('sales_channel_reference', $order->sales_channel_reference) }}"></label>
            <label class="form-label">سبب التغيير<input name="reason" class="form-input" minlength="5" maxlength="300" value="{{ old('reason') }}" required></label>
            <button class="btn btn-outline">تغيير القناة</button>
        </form>
        <small style="display:block;margin-top:.6rem;color:var(--text-muted)">العمولة تنتقل للقناة الصحيحة بتاريخ اليوم. سعر الزبون لا يتغير.</small>
    </div>
</div>
@endif
