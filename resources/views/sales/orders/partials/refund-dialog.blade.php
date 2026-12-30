{{-- The one refund form for a payment: opened on the order page, and read by the cashier's refund window. --}}
@php
    $refundableAmount = round(max(0, (float) $payment->amount - round((float) $payment->refunds->sum('amount'), 2)), 2);
@endphp
<dialog id="orderRefund{{ $payment->id }}" class="order-refund-dialog"
    aria-labelledby="orderRefundTitle{{ $payment->id }}" dir="rtl">
    <h3 id="orderRefundTitle{{ $payment->id }}">استرداد دفعة #{{ $payment->id }}</h3>
    <p>المتاح للاسترداد: <strong>₪{{ number_format($refundableAmount, 2) }}</strong></p>
    <p class="order-transfer-note is-warning">سجّل الاسترداد بعد إرجاع المبلغ فعليًا للعميل. النظام لا ينفذ حوالة بنكية خارجية.</p>
    <form method="POST" action="{{ route('payments.refund', $payment) }}"
        data-confirm-bypass="1"
        onsubmit="return submitOrderRefund(this)">
        @csrf
        <input type="hidden" name="order_refund_payment_id" value="{{ $payment->id }}">
        <input type="hidden" name="request_token" value="{{ (string) \Illuminate\Support\Str::uuid() }}">
        <div class="order-refund-edit-step">
        <div class="form-group">
            <label class="form-label" for="orderRefundAmount{{ $payment->id }}">المبلغ المسترد</label>
            <input id="orderRefundAmount{{ $payment->id }}" name="amount" type="number"
                class="form-input" step="0.01" min="0.01"
                max="{{ number_format($refundableAmount, 2, '.', '') }}"
                value="{{ number_format($refundableAmount, 2, '.', '') }}" required>
        </div>
        <div class="form-group">
            <label class="form-label" for="orderRefundMethod{{ $payment->id }}">طريقة الاسترداد الفعلية</label>
            <select id="orderRefundMethod{{ $payment->id }}" name="payment_method_id" class="form-select" onchange="syncOrderRefundAccount(this.form)" required>
                <option value="">اختر طريقة الاسترداد</option>
                @foreach($refundPaymentMethods as $method)
                    <option value="{{ $method->id }}" data-banking="{{ in_array($method->type, ['bank_transfer', 'electronic_wallet'], true) ? '1' : '0' }}" @selected((int) $method->id === (int) $payment->payment_method_id)>
                        {{ $method->name_ar ?: $method->name }}
                    </option>
                @endforeach
            </select>
        </div>
        <div class="form-group order-refund-account-field" hidden>
            <label class="form-label" for="orderRefundAccount{{ $payment->id }}">الحساب الذي سيخرج منه المبلغ *</label>
            <select id="orderRefundAccount{{ $payment->id }}" name="source_payment_account_id" class="form-select" data-original="{{ $payment->location_payment_account_id }}" disabled>
                <option value="">اختر حساب الصرف</option>
                @foreach($refundPaymentAccounts as $source)
                    <option value="{{ $source->id }}" data-method="{{ $source->payment_method_id }}">
                        {{ $source->account_holder_name ?: $source->name }} — {{ $source->provider_name ?: $source->name }} — {{ $source->iban ?: $source->account_number ?: $source->phone_number }}
                    </option>
                @endforeach
            </select>
            <small class="order-refund-account-hint order-transfer-muted"></small>
        </div>
        <div class="form-group">
            <label class="form-label" for="orderRefundReason{{ $payment->id }}">سبب الاسترداد (والمرجع إن وجد)</label>
            <textarea id="orderRefundReason{{ $payment->id }}" name="reason" class="form-input"
                rows="3" minlength="5" maxlength="500" required></textarea>
        </div>
        <div class="order-refund-footer">
            <button type="button" class="btn btn-ghost" onclick="this.closest('dialog').close()">إلغاء</button>
            <button type="submit" class="btn btn-danger" data-refund-next>تسجيل الاسترداد</button>
        </div>
        </div>
        <div class="order-refund-confirm-step" hidden>
            <div class="order-refund-confirm-icon" aria-hidden="true">
                <svg viewBox="0 0 24 24" width="30" height="30" fill="none" stroke="currentColor" stroke-width="1.8" stroke-linecap="round" stroke-linejoin="round"><path d="M9 14 4 9l5-5"/><path d="M4 9h11a5 5 0 0 1 0 10h-3"/></svg>
            </div>
            <h4 tabindex="-1" data-refund-confirm-title>تأكيد تسجيل الاسترداد</h4>
            <p>هل تم إرجاع المبلغ فعليًا للعميل؟</p>
            <div class="order-refund-confirm-summary">
                <span>المبلغ المسترد</span><strong data-refund-summary-amount></strong>
                <span>طريقة الاسترداد</span><strong data-refund-summary-method></strong>
                <span data-refund-summary-account-label>حساب الصرف</span><strong data-refund-summary-account></strong>
            </div>
            <small class="order-transfer-muted">سيتم تسجيل الحركة المالية وتحديث صافي المدفوع، دون تنفيذ حوالة خارجية.</small>
            <div class="order-refund-footer">
                <button type="button" class="btn btn-outline" data-refund-back onclick="showOrderRefundEdit(this.form)">رجوع</button>
                <button type="submit" class="btn btn-danger" data-refund-confirm>نعم، تأكيد الاسترداد</button>
            </div>
            <div data-refund-delay class="order-transfer-note is-warning" hidden role="status" style="margin-top:.8rem">
                تأخر رد السيرفر. قد تكون العملية قد سُجلت بالفعل؛ لا تعِد إرسالها قبل مراجعة سجل الاستردادات.
                <a href="{{ route('orders.show', $order) }}" class="btn btn-outline btn-xs" style="margin-top:.5rem">التحقق من حالة الطلب</a>
            </div>
        </div>
    </form>
</dialog>
