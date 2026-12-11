<!DOCTYPE html>
<html lang="ar" dir="rtl">
<head>
    <meta charset="UTF-8">
    <meta name="viewport"
          content="width=device-width, initial-scale=1">
    <title>متابعة الطلب | TISH</title>

    <style>
        *{box-sizing:border-box}
        body{
            margin:0;
            padding:22px;
            font-family:Arial,sans-serif;
            background:#f8f4f5;
            color:#38232c;
        }
        .wrap{max-width:680px;margin:auto}
        .panel{
            padding:18px;
            margin-bottom:12px;
            border:1px solid #e8dce0;
            border-radius:13px;
            background:#fff;
        }
        h1{font-size:21px;margin:0 0 10px}
        h2{font-size:16px;margin:0 0 12px}
        .muted{color:#85737b;font-size:12px}
        .grid{
            display:grid;
            grid-template-columns:repeat(2,minmax(0,1fr));
            gap:8px;
        }
        label{
            display:block;
            font-size:13px;
            font-weight:700;
            margin:12px 0 6px;
        }
        input:not([type=checkbox]),select,textarea{
            width:100%;
            padding:11px;
            font:inherit;
            border:1px solid #e1d4d9;
            border-radius:8px;
            background:#fff;
        }
        textarea{resize:vertical}
        .btn{
            display:inline-flex;
            justify-content:center;
            align-items:center;
            padding:12px;
            border:1px solid #98143c;
            border-radius:8px;
            background:#98143c;
            color:#fff;
            font:inherit;
            font-size:13px;
            font-weight:700;
            text-decoration:none;
            cursor:pointer;
        }
        .outline{background:#fff;color:#98143c}
        .full{width:100%;margin-top:12px}
        .row{
            display:flex;
            align-items:center;
            justify-content:space-between;
            gap:10px;
            padding:9px 0;
            border-bottom:1px solid #eee;
        }
        .notice{
            background:#eff8f1;
            color:#176536;
            padding:12px;
            border-radius:8px;
            font-size:13px;
            line-height:1.7;
        }
        .error{background:#fff0f0;color:#a52032}
        .receipt{
            width:72mm;
            max-width:100%;
            padding:4mm;
            margin:0 auto 16px;
            border:1px solid #ddd;
            background:#fff;
            color:#111;
            font-size:12px;
            line-height:1.6;
            overflow-wrap:anywhere;
        }
        .receipt h2{text-align:center;font-size:18px}
        .receipt strong{font-size:14px}
        .receipt hr{border:0;border-top:1px dashed #333}
        @media print{
            @page{size:80mm auto;margin:0}
            body{background:#fff;padding:0;margin:0}
            .no-print{display:none!important}
            .receipt{
                margin:0 auto;
                border:0;
                padding:2mm;
                width:72mm;
                max-width:100%;
            }
        }
    </style>
</head>
<body>
<div class="wrap">

@if($ticket)

    @php
        $saved = $ticket->new_values;
        $metadata = $ticket->metadata;
        $time = $ticket->created_at?->copy()->timezone('Asia/Gaza');
    @endphp

    <div class="panel no-print">
        <h1>تم تسجيل متابعة الصنف</h1>

        <p class="notice">
            هذه ورقة متابعة للتسليم وليست فاتورة أو طلب تحضير جديد.
        </p>

        <div class="grid">
            <button type="button"
                    class="btn"
                    onclick="window.print()">
                طباعة ورقة المتابعة
            </button>

            <a class="btn outline"
               href="{{ route('orders.delivery-correction', $order) }}">
                العودة للتفاصيل
            </a>
        </div>
    </div>

    <div class="receipt">
        <h2>TISH Restaurant</h2>
        <strong>متابعة صنف لم يصل للعميل</strong>

        <hr>

        <div>رقم المتابعة: #{{ $ticket->id }}</div>
        <div>الطلب: {{ $order->order_number }}</div>

        @if($order->invoice)
            <div>الفاتورة: {{ $order->invoice->invoice_number }}</div>
        @endif

        @if($time)
            <div>
                {{ $time->format('d/m/Y') }}
                —
                <bdi>{{ $time->format('g:i') }}</bdi>
                {{ $time->format('A') === 'AM' ? 'صباحًا' : 'مساءً' }}
            </div>
        @endif

        <hr>

        <strong>
            {{ $saved['product_name'] }}
            × {{ (float) $saved['quantity'] }}
        </strong>

        @if(!empty($saved['variant']))
            <div>{{ $saved['variant'] }}</div>
        @endif

        @foreach($saved['modifiers'] ?? [] as $modifier)
            <div>
                + {{ $modifier['name'] }}
                × {{ (float) $modifier['quantity'] }}
            </div>
        @endforeach

        @if(!empty($saved['kitchen_notes']))
            <div>ملاحظة الصنف: {{ $saved['kitchen_notes'] }}</div>
        @endif

        <hr>

        <div>السبب: {{ $metadata['reason'] }}</div>
        <div>الموظف: {{ $ticket->user?->name ?? '—' }}</div>

        <hr>

        <strong>مبلغ إضافي: ₪0.00</strong>

        <p>
            تسليم الصنف المحضّر سابقًا فقط.
            لا يُعاد التحضير تلقائيًا.
        </p>
    </div>

@else

    <div class="panel">
        <h1>تعديل ومتابعة الطلب</h1>

        <div class="muted">
            {{ $order->order_number }}
        </div>

        <div class="row">
            <span>إجمالي الفاتورة الحالية</span>
            <strong>₪{{ number_format((float)$order->total_amount,2) }}</strong>
        </div>

        <div class="grid" style="margin-top:12px">

            @can('restaurant_pos.use')
                <a class="btn outline"
                   href="{{ route('restaurant.pos.index', ['location_id'=>$order->location_id]) }}">
                    العودة للكاشير والإضافة
                </a>
            @endcan

            @can('update', $order)
                <a class="btn outline"
                   href="{{ route('orders.edit', $order) }}">
                    تعديل بيانات وكميات الطلب
                </a>
            @endcan

            @can('view', $order)
                <a class="btn outline"
                   href="{{ route('orders.show', $order) }}">
                    إدارة الطلب والمدفوعات
                </a>
            @endcan

        </div>

        <p class="muted">
            تخضع إضافة الأصناف والإلغاء والتعديلات المالية
            لصلاحياتها وشروط التحضير والدفع الحالية.
        </p>
    </div>

    @if($errors->any())
        <div class="panel notice error" role="alert">
            @foreach($errors->all() as $message)
                <div>{{ $message }}</div>
            @endforeach
        </div>
    @endif


    {{-- TISH-ORDER-AMENDMENT-V39.9 --}}

    @if(session('success'))
        <div class="panel notice">
            {{ session('success') }}
        </div>
    @endif

    @if(auth()->user()->isAdmin()
        || auth()->user()->checkPermissionTo(
            'restaurant_orders.amend','web'
        ))

    @php
        $amendPaid = (float)($order->invoice?->paid_amount ?? 0);
        $amendTotal = (float)$order->total_amount;

        $amendHistory = \App\Models\ActivityLog::query()
            ->where('action','restaurant.order.amended')
            ->where('record_type','orders')
            ->where('record_id',$order->id)
            ->with('user')
            ->latest('id')
            ->get();
    @endphp

    <div class="panel" id="tish-order-amendment">

        <h2>تعديل أصناف الطلب والفاتورة</h2>

        <div class="notice">
            قلل كمية الصنف أو اجعلها صفرًا لإلغائه.
            يتم تحديث نفس الفاتورة، وليس إنشاء فاتورة جديدة.
        </div>

        @foreach($order->items as $item)

            @if((float)$item->quantity <= 0)
                <div class="row" style="opacity:.65">
                    <span>{{ $item->product_name }}</span>
                    <strong>ملغى — ₪0.00</strong>
                </div>
                @continue
            @endif

            <form method="POST"
                  class="tish-amend-form"
                  data-total="{{ $amendTotal }}"
                  data-paid="{{ $amendPaid }}"
                  data-quantity="{{ $item->quantity }}"
                  data-line="{{ $item->line_total }}"
                  action="{{ route('orders.delivery-correction',$order) }}"
                  style="margin-top:12px;padding:14px;border:1px solid #e8dce0;border-radius:10px">

                @csrf

                <input type="hidden" name="operation" value="amend">

                <input type="hidden" name="amend_key"
                       value="{{ (string)\Illuminate\Support\Str::uuid() }}">

                <input type="hidden" name="amend_item_id"
                       value="{{ $item->id }}">

                <input type="hidden" name="expected_quantity"
                       value="{{ $item->quantity }}">

                <input type="hidden" name="expected_total"
                       value="{{ $order->total_amount }}">

                <input type="hidden" name="expected_refund"
                       value="0">

                <div class="row">
                    <div>
                        <strong>{{ $item->product_name }}</strong>

                        <div class="muted">
                            {{ $item->variant_name_snapshot }}
                            × {{ (float)$item->quantity }}
                        </div>

                        @foreach($item->modifiers as $modifier)
                            <div class="muted">
                                + {{ $modifier->modifier_name_snapshot }}
                            </div>
                        @endforeach
                    </div>

                    <strong>₪{{ number_format((float)$item->line_total,2) }}</strong>
                </div>

                <label>الكمية الجديدة</label>

                <div style="display:flex;gap:7px">
                    <button type="button"
                            class="btn outline"
                            data-amend-step="-1">−</button>

                    <input name="new_quantity"
                           type="number"
                           min="0"
                           max="{{ $item->quantity }}"
                           step="0.001"
                           value="{{ $item->quantity }}"
                           required
                           style="text-align:center">

                    <button type="button"
                            class="btn outline"
                            data-amend-step="1">+</button>

                    <button type="button"
                            class="btn outline"
                            data-amend-remove>
                        إلغاء الصنف
                    </button>
                </div>

                <label>حالة التحضير</label>

                <select name="amend_preparation" required>
                    @if($order->statusValue()==='confirmed')
                        <option value="queued">
                            لم يتم التحضير — إلغاء كامل
                        </option>
                    @else
                        <option value="prepared">
                            تم التحضير — الاحتفاظ بالتكلفة
                        </option>
                    @endif
                </select>

                <label>سبب التعديل</label>

                <textarea name="amend_reason"
                          rows="2"
                          minlength="8"
                          maxlength="500"
                          required>الصنف لم يصل للزبون.</textarea>

                <div class="row">
                    <span>المبلغ المخصوم</span>
                    <strong data-amend-reduction>₪0.00</strong>
                </div>

                <div class="row">
                    <span>إجمالي الطلب الجديد</span>
                    <strong data-amend-total>
                        ₪{{ number_format($amendTotal,2) }}
                    </strong>
                </div>

                <div data-amend-refund-box
                     hidden
                     style="padding:10px;background:#fff0f0;border-radius:8px">

                    <strong>
                        مبلغ الاسترداد:
                        <span data-amend-refund>₪0.00</span>
                    </strong>

                    <p class="muted">
                        يتطلب صلاحية الاسترداد، ودفعة نقدية واحدة.
                    </p>

                    @if(auth()->user()->isAdmin()
                        || auth()->user()->can('payments.refund'))

                        <label>
                            <input type="checkbox"
                                   name="refund_cash_confirmed"
                                   value="1">

                            أؤكد إعادة فرق المبلغ نقدًا للزبون.
                        </label>

                    @else

                        <p>اطلب من المسؤول المخول إتمام التسوية.</p>

                    @endif
                </div>

                <label>
                    <input type="checkbox"
                           name="amend_confirmed"
                           value="1"
                           required>

                    أؤكد تعديل كمية الصنف وقيمة الفاتورة.
                </label>

                <button type="submit"
                        class="btn full"
                        disabled>
                    حفظ التعديل وتحديث الفاتورة
                </button>

            </form>

        @endforeach

    </div>

    <div class="panel">

        <h2>سجل تعديلات الفاتورة</h2>

        @forelse($amendHistory as $entry)

            <div class="row">

                <div>
                    <strong>
                        {{ $entry->old_values['product_name'] ?? 'صنف' }}
                    </strong>

                    <p>
                        {{ $entry->old_values['quantity'] ?? 0 }}
                        ←
                        {{ $entry->new_values['quantity'] ?? 0 }}
                    </p>

                    <div class="muted">
                        {{ $entry->metadata['reason'] ?? '' }}
                    </div>

                    <div class="muted">
                        {{ $entry->user?->name ?? ('#'.$entry->user_id) }}
                        —
                        {{ $entry->created_at?->copy()->timezone('Asia/Gaza')->format('d/m/Y g:i A') }}
                    </div>
                </div>

                <strong>
                    −₪{{ number_format((float)($entry->new_values['reduction'] ?? 0),2) }}
                </strong>
            </div>

        @empty

            <p class="muted">لا توجد تعديلات مالية مسجلة.</p>

        @endforelse

    </div>

    <script>
    (() => {
        document.querySelectorAll('.tish-amend-form').forEach(form => {

            const quantity = form.querySelector('[name="new_quantity"]');
            const refund = form.querySelector('[name="expected_refund"]');
            const refundBox = form.querySelector('[data-amend-refund-box]');
            const refundCheck = form.querySelector('[name="refund_cash_confirmed"]');
            const submit = form.querySelector('[type="submit"]');

            const oldQty = Number(form.dataset.quantity);
            const oldTotal = Number(form.dataset.total);
            const oldLine = Number(form.dataset.line);
            const paid = Number(form.dataset.paid);

            const round = n => Math.round((n + Number.EPSILON)*100)/100;

            const money = n => '₪'+n.toFixed(2);

            function update() {
                const q = Math.max(
                    0,
                    Math.min(oldQty,Number(quantity.value)||0)
                );

                const reduction = round(
                    oldLine-round(oldLine*q/oldQty)
                );

                const total = round(oldTotal-reduction);

                const excess = round(
                    Math.max(0,paid-total)
                );

                form.querySelector('[data-amend-reduction]')
                    .textContent = money(reduction);

                form.querySelector('[data-amend-total]')
                    .textContent = money(total);

                form.querySelector('[data-amend-refund]')
                    .textContent = money(excess);

                refund.value = excess.toFixed(2);

                refundBox.hidden = excess <= 0;

                if (refundCheck) {
                    refundCheck.required = excess > 0;

                    if(excess <= 0) refundCheck.checked = false;
                }

                submit.disabled =
                    q >= oldQty
                    || total <= 0
                    || reduction <= 0
                    || (excess > 0 && !refundCheck);
            }

            quantity.addEventListener('input',update);

            form.querySelectorAll('[data-amend-step]')
                .forEach(button => {
                    button.addEventListener('click',() => {
                        quantity.value = Math.max(
                            0,Math.min(
                                oldQty,
                                Number(quantity.value)
                                    + Number(button.dataset.amendStep)
                            )
                        );
                        update();
                    });
                });

            form.querySelector('[data-amend-remove]')
                .addEventListener('click',()=>{
                    quantity.value = 0;
                    update();
                });

            form.addEventListener('submit',event=>{
                if (!form.checkValidity()) {
                    event.preventDefault();
                    return;
                }

                if (!window.confirm(
                    'هل تؤكد تعديل الطلب والفاتورة؟'
                )) {
                    event.preventDefault();
                    return;
                }

                submit.disabled = true;
                submit.textContent = 'جاري حفظ التعديل...';
            });

            update();
        });
    })();
    </script>

    @endif

    <div class="panel">

        <h2>صنف لم يصل للزبون</h2>

        <div class="notice">
            استخدم هذا الخيار إذا كان الصنف محضّرًا بالفعل
            ونُسي تسليمه. لن تتغير الفاتورة أو الكمية المخزنية.
        </div>

        <form method="POST"
              action="{{ route('orders.delivery-correction', $order) }}">

            @csrf

            <input type="hidden"
                   name="request_key"
                   value="{{ old('request_key', (string) \Illuminate\Support\Str::uuid()) }}">

            <label for="order_item_id">الصنف</label>

            <select required id="order_item_id" name="order_item_id">

                <option value="">اختر الصنف</option>

                @foreach($order->items as $item)

                    @continue((float)$item->quantity <= 0)

                    <option value="{{ $item->id }}"
                            @selected(old('order_item_id') == $item->id)>

                        {{ $item->product_name }}
                        @if($item->variant_name_snapshot)
                            — {{ $item->variant_name_snapshot }}
                        @endif
                        × {{ (float)$item->quantity }}

                    </option>

                @endforeach

            </select>

            <label for="quantity">الكمية التي لم تصل</label>

            <input type="number"
                   name="quantity"
                   id="quantity"
                   min="0.001"
                   step="0.001"
                   value="{{ old('quantity',1) }}"
                   required>

            <label for="reason">سبب المتابعة</label>

            <textarea id="reason"
                      name="reason"
                      rows="3"
                      minlength="8"
                      maxlength="500"
                      required>{{ old('reason','تم تحضير الصنف ونُسي تسليمه للزبون.') }}</textarea>

            <label style="display:flex;gap:8px;align-items:start;line-height:1.6">

                <input type="checkbox"
                       name="already_prepared"
                       value="1"
                       required>

                أؤكد أن الصنف محضّر بالفعل ولا يحتاج
                إلى إعادة تحضير أو خصم مخزون جديد.

            </label>

            <button type="submit" class="btn full">
                تسجيل المتابعة وتجهيز ورقة الطباعة
            </button>

        </form>
    </div>

    <div class="panel">
        <h2>سجل متابعات التسليم</h2>

        @forelse($history as $entry)

            @php
                $values=$entry->new_values;
                $date=$entry->created_at?->copy()->timezone('Asia/Gaza');
            @endphp

            <div class="row">
                <div>
                    <strong>
                        {{ $values['product_name'] ?? 'صنف' }}
                        × {{ (float)($values['quantity'] ?? 0) }}
                    </strong>

                    <p class="muted">
                        {{ $entry->user?->name ?? '—' }}

                        @if($date)
                            · {{ $date->format('d/m/Y g:i') }}
                            {{ $date->format('A') === 'AM' ? 'صباحًا' : 'مساءً' }}
                        @endif
                    </p>

                    <div class="muted">
                        {{ $entry->metadata['reason'] ?? '' }}
                    </div>
                </div>

                <a class="btn outline"
                   href="{{ route('orders.delivery-correction', [
                       'order'=>$order,
                       'ticket'=>$entry->id
                   ]) }}">
                    طباعة
                </a>
            </div>

        @empty

            <p class="muted">لا توجد متابعات مسجلة لهذا الطلب.</p>

        @endforelse
    </div>

@endif

</div>
</body>
</html>
