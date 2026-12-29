@php
    $source = old('source', $expense->exists
        ? ($expense->paid_by_owner ? 'owner' : ($expense->cash_session_id ? 'drawer:'.$expense->cash_session_id : 'method:'.$expense->payment_method_id)) : null);
    [$setupKinds, $monthKinds] = $categories->partition(fn ($category) => $category->isSetup());
@endphp
<input type="hidden" name="request_key" value="{{ $expense->exists ? '' : old('request_key', (string) \Illuminate\Support\Str::uuid()) }}">
<div class="form-grid">
    @if($locations->count() > 1)
        <div class="form-group"><label class="form-label" for="expense-location">الفرع *</label><select id="expense-location" class="form-input" name="location_id" required>
            <option value="">اختر الفرع</option>
            @foreach($locations as $location)<option value="{{ $location->id }}" @selected((int)old('location_id',$locationId) === (int)$location->id)>{{ $location->name }}</option>@endforeach
        </select></div>
    @else
        <input type="hidden" name="location_id" value="{{ $locationId }}">
    @endif
    <div class="form-group"><label class="form-label" for="expense-amount">المبلغ ₪ *</label><input id="expense-amount" class="form-input" type="number" inputmode="decimal" step="0.01" min="0.01" name="amount" required autofocus value="{{ old('amount',$expense->amount) }}"></div>
    <div class="form-group"><label class="form-label" for="expense-kind">نوع المصروف *</label><select id="expense-kind" class="form-input" name="expense_category_id" required>
        <option value="">اختر النوع</option>
        @foreach(['مصروفات الشهر' => $monthKinds, 'تأسيس المشروع' => $setupKinds] as $group => $kinds)
            @if($kinds->isNotEmpty())<optgroup label="{{ $group }}">
                @foreach($kinds as $category)<option value="{{ $category->id }}" @selected((int)old('expense_category_id',$expense->expense_category_id) === (int)$category->id)>{{ $category->name }}</option>@endforeach
            </optgroup>@endif
        @endforeach
    </select><small>لا تُخصم تكاليف التأسيس من ربح الشهر.</small></div>
    <div class="form-group"><label class="form-label" for="expense-source">مصدر الدفع *</label><select id="expense-source" class="form-input" name="source" required>
        <option value="">اختر</option>
        @foreach($drawers as $drawer)<option value="drawer:{{ $drawer->id }}" @selected($source === 'drawer:'.$drawer->id)>درج {{ $drawer->employee?->full_name ?? 'الكاشير' }} (يُخصم من ورديته){{ $locations->count() > 1 ? ' — '.$drawer->location?->name : '' }}</option>@endforeach
        @foreach($paymentMethods as $method)<option value="method:{{ $method->id }}" @selected($source === 'method:'.$method->id)>{{ $method->name_ar ?: $method->name }}{{ $method->type === 'cash' ? ' من خزينة الفرع' : '' }}</option>@endforeach
        <option value="owner" @selected($source === 'owner')>من مال صاحب المشروع</option>
    </select></div>
    <div class="form-group"><label class="form-label" for="expense-date">التاريخ *</label><input id="expense-date" class="form-input" type="date" name="expense_date" max="{{ \App\Support\BusinessTime::today() }}" required value="{{ old('expense_date',$expense->expense_date?->toDateString() ?? \App\Support\BusinessTime::today()) }}"></div>
    <div class="form-group"><label class="form-label" for="expense-note">ملاحظة</label><input id="expense-note" class="form-input" name="description" maxlength="3000" value="{{ old('description',$expense->description) }}" placeholder="مثلًا: سولار للمولد"></div>
    <details style="grid-column:1/-1" @if(old('payee',$expense->payee) || old('reference_number',$expense->reference_number)) open @endif><summary style="cursor:pointer;padding:.5rem 0">اسم البائع ورقم الفاتورة (اختياري)</summary>
        <div class="form-grid">
            <div class="form-group"><label class="form-label" for="expense-payee">اسم البائع</label><input id="expense-payee" class="form-input" name="payee" maxlength="180" value="{{ old('payee',$expense->payee) }}"></div>
            <div class="form-group"><label class="form-label" for="expense-reference">رقم الفاتورة</label><input id="expense-reference" class="form-input" name="reference_number" maxlength="120" value="{{ old('reference_number',$expense->reference_number) }}"></div>
        </div>
    </details>
</div>
