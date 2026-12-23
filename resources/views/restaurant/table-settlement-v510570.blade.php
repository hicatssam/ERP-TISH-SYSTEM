@extends('layouts.app')

@section('title','تسوية حساب الطلب')

@section('content')
<div dir="rtl" style="max-width:760px;margin:24px auto">

    <div class="card">
        <div class="card-header">
            <strong>تسجيل الطلب على حساب عميل</strong>
        </div>

        <div class="card-body">

            @if($errors->any())
                <div style="color:#a32524;padding:12px">
                    @foreach($errors->all() as $error)
                        <p>{{ $error }}</p>
                    @endforeach
                </div>
            @endif

            <p>الطلب: <strong>{{ $order->order_number }}</strong></p>

            <p>
                الفاتورة:
                <strong>{{ $order->invoice->invoice_number }}</strong>
            </p>

            <p>
                إجمالي الطلب:
                <strong>₪{{ number_format((float)$order->total_amount,2) }}</strong>
            </p>

            <p>
                الخصم:
                <strong>₪{{ number_format((float)$order->discount_amount,2) }}</strong>
            </p>

            <p>
                المبلغ الآجل:
                <strong style="font-size:1.5rem;color:#861334">
                    ₪{{ number_format($expectedCents / 100,2) }}
                </strong>
            </p>

            <hr>

            <form method="GET"
                  action="{{ route('restaurant.pos.tables.settlement.show',$order) }}">

                <input type="hidden"
                       name="location_id"
                       value="{{ $location->id }}">

                <label>البحث عن العميل</label>

                <div style="display:flex;gap:8px;margin:8px 0">

                    <input class="form-input"
                           name="q"
                           maxlength="100"
                           value="{{ $q }}"
                           placeholder="الاسم أو الهاتف">

                    <button class="btn btn-outline" type="submit">
                        بحث
                    </button>

                </div>
            </form>

            <form method="POST"
                  action="{{ route('restaurant.pos.tables.settlement.store',$order) }}">

                @csrf

                <input type="hidden"
                       name="location_id"
                       value="{{ $location->id }}">

                <input type="hidden"
                       name="expected_session_id"
                       value="{{ $session->id }}">

                <input type="hidden"
                       name="expected_cents"
                       value="{{ $expectedCents }}">

                <label>العميل المسؤول عن المبلغ</label>

                <select name="customer_id"
                        class="form-select"
                        required
                        style="margin:8px 0 16px">

                    <option value="">اختر العميل</option>

                    @foreach($customers as $customer)
                        <option value="{{ $customer->id }}"
                            @selected((string)old('customer_id')===(string)$customer->id)>
                            {{ $customer->name }}
                            {{ $customer->phone ? ' — '.$customer->phone : '' }}
                        </option>
                    @endforeach

                </select>

                @if($customers->isEmpty())
                    <p>لا يوجد عميل مخول بالشراء الآجل مطابق للبحث.</p>
                @endif

                <label>سبب تسجيل الطلب على الحساب</label>

                <textarea name="reason"
                          class="form-input"
                          required
                          minlength="8"
                          maxlength="300"
                          rows="3"
                          style="margin:8px 0 16px">{{ old('reason') }}</textarea>

                <label style="display:block;margin-bottom:16px">
                    <input type="checkbox"
                           name="consent_confirmed"
                           value="1"
                           required>
                    أؤكد الحصول على موافقة صاحب الحساب.
                </label>

                <p style="color:var(--text-muted)">
                    لن يتم إنشاء فاتورة جديدة أو تسجيل دفعة.
                    يبقى المبلغ مستحقاً على العميل المختار.
                </p>

                <div style="display:flex;gap:8px;flex-wrap:wrap">

                    <button type="submit"
                            class="btn btn-gold"
                            @disabled($customers->isEmpty())>
                        اعتماد الذمة
                    </button>

                    <a href="{{ url('/restaurant/pos') }}?location_id={{ $location->id }}"
                       class="btn btn-outline">
                        رجوع للكاشير
                    </a>

                </div>
            </form>

        </div>
    </div>
</div>
@endsection
