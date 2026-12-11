
@can('payments.record')

<dialog id="csPaymentDialog" class="cs-payment-dialog">

<form method="POST"
      id="csPaymentForm"
      enctype="multipart/form-data"
      action="{{ route('customers.account-payments.store',$customer) }}">

    @csrf

    <div class="cs-payment-header">
        <strong>تسجيل دفعة على حساب العميل</strong>

        <button type="button"
                class="btn btn-ghost"
                onclick="this.closest('dialog').close()">
            إغلاق
        </button>
    </div>

    <div class="cs-payment-body">

        <div class="cs-payment-balance">
            <span>{{ $customer->name }}</span>
            <strong dir="ltr">
                {{ number_format((float)($summary['balance'] ?? 0),2) }} ₪
            </strong>
        </div>

        <input type="hidden"
               name="scope_location_id"
               value="{{ $scope }}">

        <div class="form-group">
            <label class="form-label">مبلغ الدفعة ₪</label>

            <input class="form-input"
                   name="amount"
                   type="number"
                   min="0.01"
                   step="0.01"
                   value="{{ old('amount') }}"
                   required>
        </div>

        <div class="form-group">
            <label class="form-label">طريقة الدفع</label>

            <select name="payment_method_id"
                    id="csPaymentMethod"
                    class="form-input"
                    required>

                <option value="">اختر طريقة الدفع</option>

                @foreach($paymentMethods as $method)
                    <option value="{{ $method->id }}"
                        data-reference="{{ $method->requires_reference ? 1 : 0 }}"
                        data-verify="{{ $method->requires_verification ? 1 : 0 }}"
                        @selected(old('payment_method_id') == $method->id)>
                        {{ $method->name_ar ?: $method->name }}
                    </option>
                @endforeach

            </select>
        </div>

        <div class="form-group">

            <label class="form-label">فرع استلام الدفعة</label>

            @if(collect($locations)->isNotEmpty())

                <select class="form-input"
                        name="location_id"
                        required>

                    <option value="">اختر الفرع</option>

                    @foreach($locations as $location)
                        <option value="{{ $location->id }}"
                            @selected(old('location_id',$scope ?? auth()->user()->primaryLocation()?->id) == $location->id)>
                            {{ $location->name }}
                        </option>
                    @endforeach

                </select>

            @else

                <input type="hidden"
                       name="location_id"
                       value="{{ auth()->user()->primaryLocation()?->id }}">

                <div class="form-input">
                    {{ auth()->user()->primaryLocation()?->name ?? 'لا يوجد فرع محدد' }}
                </div>

            @endif

        </div>

        <div class="form-group" id="csReferenceGroup">
            <label class="form-label">رقم العملية / الحوالة</label>

            <input class="form-input"
                   name="reference_number"
                   maxlength="100"
                   value="{{ old('reference_number') }}">
        </div>

        <div class="form-group" id="csProofGroup">
            <label class="form-label">إثبات الدفع</label>

            <input class="form-input"
                   name="payment_proof"
                   type="file"
                   accept="image/jpeg,image/png,image/webp">
        </div>

        <div id="csPaymentNotice"
             class="cs-payment-notice"></div>

        <div class="form-group">

            <label class="form-label">طريقة توزيع الدفعة</label>

            <select name="allocation_mode"
                    id="csAllocationMode"
                    class="form-input">

                <option value="automatic"
                    @selected(old('allocation_mode','automatic') === 'automatic')>
                    توزيع تلقائي
                </option>

                <option value="manual"
                    @selected(old('allocation_mode') === 'manual')>
                    تحديد الفواتير يدويًا
                </option>

            </select>

        </div>

        <div id="csInvoiceChoices" hidden>

            @forelse($openInvoices as $invoice)

                <label class="cs-invoice-choice">

                    <input type="checkbox"
                           name="invoice_ids[]"
                           value="{{ $invoice->id }}"
                           @checked(in_array($invoice->id,(array)old('invoice_ids',[])))>

                    <span>
                        {{ $invoice->invoice_number }}
                        — {{ $invoice->location?->name }}
                    </span>

                    <strong dir="ltr">
                        {{ number_format((float)$invoice->remaining_amount,2) }} ₪
                    </strong>

                </label>

            @empty

                <p>لا توجد فواتير مفتوحة ضمن النطاق.</p>

            @endforelse

        </div>

        <div class="form-group">
            <label class="form-label">ملاحظات</label>

            <textarea class="form-input"
                      name="notes"
                      maxlength="1000"
                      rows="2">{{ old('notes') }}</textarea>
        </div>

        @if($errors->any())
            <div class="cs-payment-errors">
                @foreach($errors->all() as $error)
                    <div>{{ $error }}</div>
                @endforeach
            </div>
        @endif

    </div>

    <div class="cs-payment-footer">

        <button type="button"
                class="btn btn-ghost"
                onclick="this.closest('dialog').close()">
            إلغاء
        </button>

        <button type="submit"
                id="csPaymentSubmit"
                class="btn btn-gold">
            تأكيد تسجيل الدفعة
        </button>

    </div>

</form>

</dialog>

<style>

/* TISH-CUSTOMER-PAYMENT-V4 */

.cs-payment-dialog {
    border:1px solid #ead6dd;
    border-radius:16px;
    width:min(560px,calc(100% - 24px));
    max-height:90vh;
    padding:0;
    margin:auto;
    color:inherit;
    background:#fff;
    direction:rtl;
    box-shadow:0 20px 70px #0003;
}

.cs-payment-dialog::backdrop {
    background:#0008;
    backdrop-filter:blur(3px);
}

.cs-payment-header,
.cs-payment-footer {
    display:flex;
    align-items:center;
    justify-content:space-between;
    gap:1rem;
    padding:1rem;
    background:#fcf5f7;
}

.cs-payment-header {
    border-bottom:1px solid #ead6dd;
}

.cs-payment-footer {
    border-top:1px solid #ead6dd;
}

.cs-payment-body {
    padding:1rem;
}

.cs-payment-body .form-group {
    margin-bottom:1rem;
}

.cs-payment-balance {
    display:flex;
    justify-content:space-between;
    align-items:center;
    padding:1rem;
    background:#fff5f7;
    border:1px solid #ead6dd;
    border-radius:10px;
    margin-bottom:1rem;
}

.cs-payment-balance strong {
    font-size:1.4rem;
    color:#88132f;
}

.cs-payment-notice {
    padding:.75rem;
    background:#f8f5ee;
    border-radius:8px;
    margin-bottom:1rem;
    font-size:.85rem;
}

.cs-payment-errors {
    padding:.8rem;
    color:#b42318;
    background:#fff1f1;
    border-radius:8px;
}

.cs-invoice-choice {
    display:flex;
    align-items:center;
    gap:.6rem;
    padding:.75rem;
    border-bottom:1px solid #eee;
}

.cs-invoice-choice strong {
    margin-inline-start:auto;
}

#csInvoiceChoices {
    max-height:200px;
    overflow:auto;
    margin-bottom:1rem;
}

@media print {
    #csPaymentDialog {
        display:none!important;
    }
}

</style>

<script>
(function(){

    const dialog = document.getElementById('csPaymentDialog');
    const form = document.getElementById('csPaymentForm');

    if(!dialog || !form) return;

    const method = document.getElementById('csPaymentMethod');
    const mode = document.getElementById('csAllocationMode');
    const choices = document.getElementById('csInvoiceChoices');
    const submit = document.getElementById('csPaymentSubmit');
    const reference = form.elements.reference_number;
    const proof = form.elements.payment_proof;
    const notice = document.getElementById('csPaymentNotice');

    let submitting = false;

    function updateMethod(){

        const option = method.selectedOptions[0];

        const verify = option?.dataset.verify === '1';
        const ref = option?.dataset.reference === '1';

        reference.required = verify || ref;
        proof.required = verify;

        notice.textContent = !method.value
            ? 'اختر طريقة الدفع أولاً.'
            : verify
                ? 'هذه الدفعة ستبقى بانتظار الاعتماد المالي.'
                : 'ستسجل الدفعة وفق دورة الاعتماد الحالية للنظام.';
    }

    function updateMode(){

        const manual = mode.value === 'manual';

        choices.hidden = !manual;

        choices.querySelectorAll('input[type=checkbox]')
            .forEach(input=>input.disabled = !manual);
    }

    method.addEventListener('change',updateMethod);
    mode.addEventListener('change',updateMode);

    form.addEventListener('submit',function(e){

        if(submitting){
            e.preventDefault();
            return;
        }

        if(mode.value === 'manual' &&
           !choices.querySelector('input:checked')){

            e.preventDefault();
            alert('حدد فاتورة واحدة على الأقل.');
            return;
        }

        if(!confirm('هل تؤكد تسجيل هذه الدفعة المالية؟')){
            e.preventDefault();
            return;
        }

        submitting = true;
        submit.disabled = true;
        submit.textContent = 'جاري تسجيل الدفعة...';
    });

    window.addEventListener('pageshow',function(){
        submitting = false;
        submit.disabled = false;
        submit.textContent = 'تأكيد تسجيل الدفعة';
    });

    updateMethod();
    updateMode();

    @if($errors->any() && old('amount') !== null)
        dialog.showModal();
    @endif

})();
</script>

@endcan
