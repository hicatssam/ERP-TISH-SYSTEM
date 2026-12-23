@extends('layouts.app')
@section('title', 'الطلبات')
@section('content')
@php
    $restaurantEnabled = app(\App\Services\ModuleService::class)->isEnabled('restaurant');
@endphp
<div class="page-actions">
    <div class="page-actions-title">الطلبات</div>
    <div class="action-btns">@can('orders.create')<a href="{{ route('orders.create', ['mode'=>'quick']) }}" class="btn btn-gold">⚡ بيع سريع</a><a href="{{ route('orders.create') }}" class="btn btn-outline">+ طلب مسجل</a>@endcan</div>
</div>
<div class="filter-row">
    <form method="GET" class="filter-grid">
        {{-- TISH-ORDER-SEARCH-V510561 --}}

        <div class="filter-group"
             style="grid-column:1 / -1">

            <label class="filter-label"
                   for="tishOrderSearch">
                البحث عن الطلبات
            </label>

            <div style="display:flex;gap:8px;align-items:center;flex-wrap:wrap">

                <input
                    type="search"
                    id="tishOrderSearch"
                    name="q"
                    class="form-input"
                    value="{{ request('q') }}"
                    placeholder="ابحث باسم العميل أو رقم الطلب أو الهاتف..."
                    maxlength="150"
                    autocomplete="off"
                    style="flex:1;min-width:180px"
                >

                <button
                    type="submit"
                    class="btn btn-gold"
                >
                    بحث
                </button>

                @if(request()->hasAny(['q','status','service_type','date_from','date_to']))

                    <a href="{{ route('orders.index') }}"
                       class="btn btn-outline">

                        إعادة تعيين

                    </a>

                @endif

            </div>

        </div>

        <div class="filter-group"><label class="filter-label">الحالة</label>
            <select name="status" class="form-select">
                <option value="">الكل</option>
                @foreach(['draft' => 'بانتظار التأكيد', 'confirmed' => 'مؤكد', 'completed' => 'مكتمل', 'cancelled' => 'ملغى'] as $v => $l)
                    <option value="{{ $v }}" {{ request('status') == $v ? 'selected' : '' }}>{{ $l }}</option>
                @endforeach
            </select>
        </div>
        @if($restaurantEnabled)
        <div class="filter-group">
            <label class="filter-label">نوع خدمة المطعم</label>
            <select name="service_type" class="form-select">
                <option value="">الكل</option>
                @foreach(\App\Enums\RestaurantServiceType::cases() as $serviceType)
                    <option value="{{ $serviceType->value }}" @selected(request('service_type') === $serviceType->value)>
                        {{ $serviceType->label() }}
                    </option>
                @endforeach
            </select>
        </div>
        @endif
        <div class="filter-group"><label class="filter-label">من تاريخ</label><input type="date" name="date_from" class="form-input" value="{{ request('date_from') }}"></div>
        <div class="filter-group"><label class="filter-label">إلى تاريخ</label><input type="date" name="date_to" class="form-input" value="{{ request('date_to') }}"></div>
        <div class="filter-group" style="justify-content:flex-end"><button class="btn btn-outline btn-sm" type="submit">تصفية</button></div>
    </form>
</div>
<div class="table-wrap">
    <table class="data-table">
        <thead><tr><th>رقم الطلب</th><th>الفرع</th><th>العميل</th>@if($restaurantEnabled)<th>خدمة المطعم</th>@endif<th>المبلغ</th><th>حالة الطلب</th><th>حالة الدفع</th><th>التاريخ</th><th>الإجراءات</th></tr></thead>
        <tbody>
        @forelse($orders as $o)
            <tr>
                <td><strong>{{ $o->order_number }}</strong></td>
                <td>{{ $o->location?->name }}</td>
                <td>{{ $o->customer?->name ?: ($o->guest_name ?: 'عميل نقدي') }}</td>
                @if($restaurantEnabled)
                    <td>
                        @if($o->restaurant_service_type)
                            {{ $o->restaurant_service_type->label() }}
                            @if(($o->order_source ?? null) === 'customer_menu')
                                <small style="display:block;color:var(--gold);font-weight:800">
                                    منيو العميل
                                </small>
                            @endif
                            @if($o->restaurantTable)
                                <small style="display:block;color:var(--text-muted)">
                                    {{ $o->restaurantTable->displayName() }}
                                </small>
                            @endif
                        @else
                            —
                        @endif
                    </td>
                @endif
                <td>
                    {{-- TISH-ORDER-LIST-DISCOUNT-V2882 --}}
                    <strong style="white-space:nowrap"><bdi>₪{{ number_format((float) $o->total_amount, 2) }}</bdi></strong>
                    @if((float) $o->discount_amount > 0 || (float) ($o->channel_discount_amount ?? 0) > 0)
                        <small style="display:block;color:var(--text-muted);line-height:1.6">
                            المجموع الفرعي: <bdi>₪{{ number_format((float) $o->subtotal, 2) }}</bdi>
                        </small>
                    @endif
                    @if((float) $o->discount_amount > 0)
                        <small style="display:block;color:#15803d;font-weight:700;line-height:1.6">
                            خصم الطلب: <bdi>₪{{ number_format((float) $o->discount_amount, 2) }}</bdi>
                            @if(($o->discount_type instanceof \BackedEnum ? $o->discount_type->value : $o->discount_type) === 'percentage')
                                <bdi>({{ rtrim(rtrim(number_format((float) $o->discount_value, 3, '.', ''), '0'), '.') }}%)</bdi>
                            @elseif(($o->discount_type instanceof \BackedEnum ? $o->discount_type->value : $o->discount_type) === 'fixed')
                                (ثابت)
                            @endif
                        </small>
                    @endif
                    @if((float) ($o->channel_discount_amount ?? 0) > 0)
                        <small style="display:block;color:#15803d;line-height:1.6">
                            خصم القناة: <bdi>₪{{ number_format((float) $o->channel_discount_amount, 2) }}</bdi>
                        </small>
                    @endif
                    </td>
                <td>
    <span class="badge {{ match($o->status->value) { 'confirmed' => 'badge-active', 'cancelled' => 'badge-inactive', default => 'badge-pending' } }}">
        {{ ['draft' => 'بانتظار التأكيد','confirmed' => 'مؤكد','completed' => 'مكتمل','cancelled' => 'ملغى'][$o->status->value] ?? \App\Support\ArabicDisplay::status($o->status) }}
    </span>
</td>
                <td>
                    @php
                        $paid = (float) ($o->invoice?->paid_amount ?? 0);
                        $total = (float) ($o->invoice?->total_amount ?? $o->total_amount);
                        $paymentLabel = $o->invoice
                            ? ($paid >= $total - 0.01 ? 'مدفوع' : ($paid > 0 ? 'مدفوع جزئياً' : $o->payment_status->label()))
                            : $o->payment_status->label();
                    @endphp
                    <span class="badge {{ $paymentLabel === 'مدفوع' ? 'badge-active' : 'badge-pending' }}">{{ $paymentLabel }}</span>
                </td>
                <td>{{ $o->created_at->copy()->timezone(\App\Support\ArabicDate::timezone())->format('Y-m-d') }}</td>
                <td><div class="actions"><a href="{{ route('orders.show', $o) }}" class="btn btn-ghost btn-sm">عرض</a></div></td>
            </tr>
        @empty
            <tr><td colspan="{{ $restaurantEnabled ? 9 : 8 }}"><div class="empty-state-sm">
    {{ request()->filled('q') ? 'لا توجد طلبات مطابقة للبحث.' : 'لا توجد طلبات.' }}
</div></td></tr>
        @endforelse
        </tbody>
    </table>
</div>

<div>
    {{ $orders->withQueryString()->links() }}
</div>
@endsection
