<?php

namespace App\Http\Requests\CustomerOrdering;

use App\Enums\RestaurantServiceType;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class StoreCustomerMenuOrderRequest extends FormRequest
{
    public function authorize(): bool
    {
        return true;
    }

    protected function prepareForValidation(): void
    {
        // TISH-QR-CONTEXT-V5072
        $location = $this->route('location');
        if ($location instanceof \App\Models\Location) {
            $storedQr = $this->hasSession()
                ? $this->session()->get('tish_table_qr_' . $location->id, '')
                : '';
            $postedQr = $this->input('qr_token');
            if (filled($storedQr) || filled($postedQr)) {
                if ((filled($postedQr) && ! is_string($postedQr))
                    || (filled($storedQr) && ! is_string($storedQr))
                    || (filled($storedQr) && filled($postedQr)
                        && ! hash_equals($storedQr, $postedQr))) {
                    throw \Illuminate\Validation\ValidationException::withMessages([
                        'qr_token' => 'تغيرت الطاولة. أعد مسح رمز QR الخاص بطاولتك.',
                    ]);
                }
                $qr = filled($storedQr) ? $storedQr : $postedQr;
                $table = app(\App\Services\Restaurant\RestaurantTableQrResolver::class)
                    ->resolve($location, $qr);
                $postedTable = $this->input('restaurant_table_id');
                if (filled($postedTable)
                    && (! is_scalar($postedTable) || (string) $postedTable !== (string) $table->id)) {
                    throw \Illuminate\Validation\ValidationException::withMessages([
                        'restaurant_table_id' => 'الطاولة لا تطابق رمز QR.',
                    ]);
                }
                $this->merge([
                    'service_type' => RestaurantServiceType::DineIn->value,
                    'restaurant_table_id' => (int) $table->id,
                    'qr_token' => $qr,
                ]);
            }
        }

        // Arabic keyboards may type the number as ٠٥٩ or ۰۵۹.
        $phone = strtr((string) $this->input('phone', ''), array_combine(
            ['٠', '١', '٢', '٣', '٤', '٥', '٦', '٧', '٨', '٩', '۰', '۱', '۲', '۳', '۴', '۵', '۶', '۷', '۸', '۹'],
            [...range('0', '9'), ...range('0', '9')]
        ));
        $phone = preg_replace('/[^\d+]/', '', $phone);

        $this->merge([
            'name' => trim((string) $this->input('name', '')),
            'phone' => $phone,
            'address' => trim((string) $this->input('address', '')),
            'notes' => trim((string) $this->input('notes', '')),
            'car_type' => trim((string) $this->input('car_type', '')),
            'car_color' => trim((string) $this->input('car_color', '')),
            'parking_spot' => trim((string) $this->input('parking_spot', '')),
            'payment_reference' => trim((string) $this->input('payment_reference', '')),
        ]);
    }

    public function rules(): array
    {
        return [
            'request_token' => ['required', 'string', 'min:20', 'max:64', 'regex:/^[A-Za-z0-9_-]+$/'],
            'name' => ['required', 'string', 'max:120'],
            'phone' => ['required', 'string', 'min:7', 'max:20'],
            'service_type' => ['required', Rule::in([
                RestaurantServiceType::DineIn->value,
                RestaurantServiceType::Takeaway->value,
                RestaurantServiceType::Outdoor->value,
                RestaurantServiceType::Delivery->value,
            ])],
            'qr_token' => ['nullable', 'string', 'size:48', 'regex:/^[A-Za-z0-9]+$/'],
            'restaurant_table_id' => ['nullable', 'integer', 'exists:restaurant_tables,id'],
            'car_type' => ['required_if:service_type,outdoor', 'nullable', 'string', 'max:80'],
            'car_color' => ['required_if:service_type,outdoor', 'nullable', 'string', 'max:80'],
            'parking_spot' => ['required_if:service_type,outdoor', 'nullable', 'string', 'max:120'],
            'address' => ['nullable', 'string', 'max:500'],
            'notes' => ['nullable', 'string', 'max:700'],
            'items' => ['required', 'array', 'min:1', 'max:80'],
            'items.*.product_id' => ['required', 'integer', 'exists:products,id'],
            'items.*.quantity' => ['required', 'integer', 'min:1', 'max:50'],
            'items.*.kitchen_notes' => ['nullable', 'string', 'max:300'],
            'items.*.product_variant_id' => ['nullable', 'integer', 'exists:product_variants,id'],
            'items.*.modifiers' => ['nullable', 'array', 'max:30'],
            'items.*.modifiers.*.modifier_id' => ['required', 'integer', 'exists:modifiers,id'],
            'items.*.modifiers.*.quantity' => ['nullable', 'integer', 'min:1', 'max:20'],

            // Payment IDs are re-validated against the route location inside CustomerOrderingService.
            'payment_method_id' => ['required', 'integer', 'exists:payment_methods,id'],
            'payment_account_id' => ['nullable', 'integer', 'exists:location_payment_accounts,id'],
            'payment_reference' => ['exclude_if:payment_evidence_mode,manual', 'nullable', 'string', 'max:150'],
            // TISH-MANUAL-NAME-ONLY-V50711
            'payment_evidence_mode' => ['nullable', 'string', 'in:upload,reference,manual'],
            'sender_name' => ['nullable', 'string', 'max:150'],
            'sender_account_last4' => [
                'exclude_if:payment_evidence_mode,manual', 'nullable', 'string', 'regex:/\A[0-9]{4}\z/',
            ],
            'claimed_transfer_at' => [
                'exclude_if:payment_evidence_mode,manual', 'nullable', 'string', 'date_format:Y-m-d\TH:i',
            ],
            'payment_proof' => ['nullable', 'file', 'mimes:jpg,jpeg,png,webp,pdf', 'max:5120'],
            'additional_payment_proofs' => ['nullable', 'array', 'max:4'],
            'additional_payment_proofs.*' => ['required', 'file', 'mimes:jpg,jpeg,png,webp,pdf', 'max:5120'],
        ];
    }

    public function messages(): array
    {
        return [
            'sender_account_last4.regex' =>
                'أدخل آخر أربعة أرقام فقط من حساب المحوّل.',
            'claimed_transfer_at.date_format' =>
                'أدخل تاريخ ووقت التحويل بصورة صحيحة.',
            'payment_proof.uploaded' => 'تعذر رفع إثبات الدفع. اختر ملفاً أصغر وحاول مرة أخرى.',
            'payment_proof.max' => 'حجم إثبات الدفع يجب ألا يتجاوز 5 ميجابايت.',
            'payment_proof.mimes' => 'إثبات الدفع يجب أن يكون صورة JPG أو PNG أو WEBP أو ملف PDF.',
            'items.*.quantity.max' => 'الحد الأقصى لكمية الصنف هو 50.',
        ];
    }

    public function withValidator($validator): void
    {
        $validator->after(function ($validator): void {
            $serviceType = (string) $this->input('service_type');

            if ($serviceType === RestaurantServiceType::DineIn->value && ! $this->filled('qr_token')) {
                $validator->errors()->add('restaurant_table_id', 'يجب مسح QR الخاص بالطاولة لإتمام الطلب.');
            }

            if ($serviceType === RestaurantServiceType::Delivery->value && ! $this->filled('address')) {
                $validator->errors()->add('address', 'أدخل عنوان التوصيل.');
            }
        });
    }
}

