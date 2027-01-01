<?php

namespace App\Http\Requests\Restaurant;

use App\Enums\PaymentArrangement;
use App\Enums\RestaurantServiceType;
use App\Enums\SalesChannelType;
use App\Models\PaymentMethod;
use App\Models\SalesChannel;
use App\Support\PosManagerDiscountGuard;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class StoreRestaurantPosOrderRequest extends FormRequest
{
    public function authorize(): bool
    {
        return (bool) (
            $this->user()?->can('orders.create')
            && $this->user()?->can('restaurant_pos.use')
        );
    }

    public function rules(): array
    {
        return [
            'pos_action' => ['nullable', Rule::in(['kot_print', 'bill_payment', 'bill_print'])],
            'pos_request_token' => ['nullable', 'uuid'],
            'location_id' => ['nullable', 'integer', 'exists:locations,id'],
            'service_type' => [
                'required',
                Rule::in(array_map(
                    fn (RestaurantServiceType $type): string => $type->value,
                    RestaurantServiceType::cases()
                )),
            ],
            'restaurant_table_id' => ['nullable', 'integer', 'exists:restaurant_tables,id'],
            'guest_count' => ['nullable', 'integer', 'min:1', 'max:100'],
            'customer_id' => ['nullable', 'integer', 'exists:customers,id'],
            'payment_arrangement' => [
                'required',
                Rule::in(array_map(
                    fn (PaymentArrangement $arrangement): string => $arrangement->value,
                    PaymentArrangement::cases()
                )),
            ],
            'payment_method_id' => ['nullable', 'integer', 'exists:payment_methods,id'],
            'paid_amount' => ['nullable', 'numeric', 'min:0'],
            'split_payments' => ['nullable', 'array', 'size:2'],
            'split_payments.*.payment_method_id' => ['required_with:split_payments', 'integer', 'exists:payment_methods,id'],
            'split_payments.*.amount' => ['required_with:split_payments', 'numeric', 'gt:0'],
            'split_payments.*.sender_name' => ['nullable', 'string', 'max:150'],
            'split_payments.*.reference_number' => ['nullable', 'string', 'max:100'],
            'split_payments.*.payment_received_confirmed' => ['nullable', 'boolean'],
            'split_payments.*.payment_proof' => ['nullable', 'file', 'mimes:jpg,jpeg,png,webp', 'max:10240'],
            'reference_number' => ['nullable', 'string', 'max:100'],
            'sender_name' => ['nullable', 'string', 'max:150'],
            'sender_phone' => ['nullable', 'string', 'max:50'],
            'sender_account_number' => ['nullable', 'string', 'max:120'],
            'payment_received_confirmed' => ['nullable', 'boolean'],
            'payment_proof' => ['nullable', 'file', 'mimes:jpg,jpeg,png,webp', 'max:10240'],
            'notes' => ['nullable', 'string', 'max:1000'],
            'items' => ['required', 'array', 'min:1'],
            'items.*.product_id' => ['required', 'integer', 'exists:products,id'],
            'items.*.product_variant_id' => ['nullable', 'integer', 'exists:product_variants,id'],
            'items.*.quantity' => [
                'required', 'numeric',
                'min:0.001', 'max:10000'
            ],
            'items.*.kitchen_notes' => ['nullable', 'string', 'max:500'],
            'items.*.modifiers' => ['nullable', 'array', 'max:20'],
            'items.*.modifiers.*.modifier_id' => ['required', 'integer', 'exists:modifiers,id'],
            'items.*.modifiers.*.quantity' => ['nullable', 'integer', 'min:1', 'max:10'],
            'sales_channel_id' => ['required', 'integer', 'exists:sales_channels,id'],
            'sales_channel_reference' => ['nullable', 'string', 'max:60'],
            'collected_by_channel' => ['nullable', 'boolean'],
            'discount_type' => ['nullable', Rule::in(['none', 'percentage', 'fixed'])],
            'discount_value' => ['nullable', 'numeric', 'min:0'],
            'discount_reason' => ['nullable', 'string', 'max:300'],

            'complimentary_reason' => [
                'nullable',
                'required_if:payment_arrangement,complimentary',
                'string','min:3','max:300'
            ],
        ];
    }

    protected function prepareForValidation(): void
    {
        $direct = SalesChannel::forPos()->first(fn (SalesChannel $channel): bool => $channel->type === SalesChannelType::Direct);
        // Anything but an app or partner chosen on the screen is a sale of the branch itself.
        // One stopped meanwhile keeps its number, so the sale is refused instead of losing its commission.
        $external = SalesChannel::query()->whereNotIn('type', ['direct', 'website'])->find($this->integer('sales_channel_id'));
        $this->merge([
            'sales_channel_id' => ($external ?? $direct)?->id,
            'sales_channel_reference' => $external ? (trim((string) $this->input('sales_channel_reference')) ?: null) : null,
        ]);

        // The channel took the money: nothing is asked for or counted here, whatever is left on the payment window.
        $collected = $this->input('payment_arrangement') !== 'complimentary'
            && (bool) $external?->collects($this->boolean('collected_by_channel'));
        $this->merge(['collected_by_channel' => $collected]);
        if ($collected) {
            $this->merge(['payment_arrangement' => 'pay_now', 'payment_method_id' => null, 'paid_amount' => null,
                'reference_number' => null, 'payment_received_confirmed' => null, 'split_payments' => null]);

            return;
        }

        if ($this->input('pos_action') === 'kot_print'
            && $this->input('payment_arrangement') !== 'complimentary') {
            // Kitchen orders are confirmed as unpaid, regardless of stale checkout fields.
            $this->merge([
                'payment_arrangement' => 'pay_on_pickup',
                'payment_method_id' => null,
                'paid_amount' => null,
                'reference_number' => null,
                'payment_received_confirmed' => null,
                'split_payments' => null,
            ]);
        }
    }

    public function withValidator($validator): void
    {
        $validator->after(function ($validator): void {
            $serviceType = (string) $this->input('service_type');

            if (
                $serviceType === RestaurantServiceType::DineIn->value
                && ! $this->filled('restaurant_table_id')
            ) {
                $validator->errors()->add(
                    'restaurant_table_id',
                    'يجب اختيار الطاولة لطلب داخل المطعم.'
                );
            }

            if (
                $serviceType === RestaurantServiceType::DineIn->value
                && (int) $this->input('guest_count', 0) < 1
            ) {
                $validator->errors()->add(
                    'guest_count',
                    'يجب إدخال عدد الضيوف.'
                );
            }

            $arrangement = (string) $this->input('payment_arrangement');

            if ($arrangement === 'complimentary') {
                try {
                    \App\Support\PosComplimentaryGuard::assertAllowed(
                        $this->all(),
                        $this->user()
                    );
                } catch (\Illuminate\Validation\ValidationException $e) {
                    foreach ($e->errors() as $field=>$messages) {
                        foreach ($messages as $message) {
                            $validator->errors()->add($field,$message);
                        }
                    }
                }
            }


            // "Invoice and print" is an immediate-settlement action. Unpaid,
            // partial, credit, or pending-verification orders must use the
            // separate checkout workflow rather than a paid-sale shortcut.
            if ($this->input('pos_action') === 'bill_print'
                && !in_array($arrangement, [
                    PaymentArrangement::PayNow->value,
                    PaymentArrangement::Complimentary->value,
                ], true)) {
                $validator->errors()->add(
                    'payment_arrangement',
                    'الفاتورة والطباعة تتطلب دفعًا فوريًا مكتملًا. استخدم الفاتورة والدفع أو إرسال للمطبخ للدفع لاحقًا.'
                );
            }

            $noImmediatePayment = in_array(
                $arrangement,
                [
                    PaymentArrangement::PayOnPickup->value,
                    PaymentArrangement::OnAccount->value,
                    PaymentArrangement::Complimentary->value,
                ],
                true
            );

            if (
                $arrangement === PaymentArrangement::OnAccount->value
                && ! $this->filled('customer_id')
            ) {
                $validator->errors()->add(
                    'customer_id',
                    'يجب اختيار عميل مسجل للبيع على الحساب.'
                );
            }

            $split = $this->input('split_payments');
            $hasSplit = is_array($split) && count($split) > 0;
            if ($hasSplit) {
                if ($arrangement !== PaymentArrangement::PayNow->value
                    || $this->input('pos_action') === 'kot_print') {
                    $validator->errors()->add('split_payments', 'الدفع المختلط متاح للدفع الفوري فقط.');
                }
                if (count($split) === 2 && (string) data_get($split, '0.payment_method_id')
                    === (string) data_get($split, '1.payment_method_id')) {
                    $validator->errors()->add('split_payments',
                        'اختر طريقتي دفع مختلفتين، أو استخدم الدفع العادي.');
                }
                if ($this->filled('payment_method_id') || $this->filled('paid_amount')) {
                    $validator->errors()->add('split_payments', 'لا تجمع الدفع المختلط مع بيانات دفع فردي.');
                }
                foreach ($split as $index => $row) {
                    if (! is_array($row)) continue;
                    $methodId = (int) ($row['payment_method_id'] ?? 0);
                    $method = PaymentMethod::query()->active()->find($methodId);
                    if (! $method) {
                        $validator->errors()->add("split_payments.$index.payment_method_id",
                            'طريقة الدفع المحددة غير مفعلة.');
                        continue;
                    }
                    // Cashiers confirm bank and wallet receipts just as in single-tender checkout.
                    if (
                        ! in_array($method->type, ['bank_transfer', 'electronic_wallet'], true)
                        && $method->requiresPosReference()
                        && (
                            ! is_string($row['reference_number'] ?? null)
                            || trim($row['reference_number']) === ''
                        )
                    ) {
                        $validator->errors()->add(
                            "split_payments.$index.reference_number",
                            'رقم العملية مطلوب لطريقة الدفع المحددة.'
                        );
                    }

                    if ((string) $method->type !== 'cash' && empty($row['payment_received_confirmed'])) {
                        $validator->errors()->add("split_payments.$index.payment_received_confirmed",
                            'أكد استلام الدفعة غير النقدية.');
                    }
                }
            }
            if (! $hasSplit && ! $noImmediatePayment && ! $this->boolean('collected_by_channel') && ! $this->filled('payment_method_id')) {
                $validator->errors()->add(
                    'payment_method_id',
                    'طريقة الدفع مطلوبة لهذا النوع من الدفع.'
                );
            }

            if (
                in_array(
                    $arrangement,
                    [
                        PaymentArrangement::Deposit->value,
                        PaymentArrangement::PartialPayment->value,
                    ],
                    true
                )
                && (float) $this->input('paid_amount', 0) <= 0
            ) {
                $validator->errors()->add(
                    'paid_amount',
                    'يجب إدخال المبلغ المدفوع.'
                );
            }

            if ($arrangement === PaymentArrangement::PendingVerification->value) {
                $validator->errors()->add('payment_arrangement', 'اختر الدفع المباشر أو الدفع لاحقًا في الكاشير.');
            }

            if (! $hasSplit && $this->filled('payment_method_id') && ! $noImmediatePayment) {
                $method = PaymentMethod::query()
                    ->active()
                    ->find($this->integer('payment_method_id'));

                if (! $method) {
                    $validator->errors()->add(
                        'payment_method_id',
                        'طريقة الدفع المحددة غير مفعلة.'
                    );
                } else {
                    $isNonCash = (string) $method->type !== 'cash';

                    // TISH-POS-PAYMENT-POLICY-V2
                    // TISH-POS-OPTIONAL-REFERENCE-V1

                    if ($isNonCash && ! $this->boolean('payment_received_confirmed')) {
                        $validator->errors()->add(
                            'payment_received_confirmed',
                            'تأكد من وصول المبلغ فعليًا ثم أكد التحصيل قبل تسجيل الدفع.'
                        );
                    }

                    // An uploaded receipt is not mandatory for POS cashier entries.
                    // POS receipt confirmation is recorded by the authenticated cashier.
                }
            }

            if (
                $this->filled('sales_channel_id')
                && ! SalesChannel::query()
                    ->active()
                    ->whereKey($this->integer('sales_channel_id'))
                    ->exists()
            ) {
                $validator->errors()->add(
                    'sales_channel_id',
                    'قناة البيع المحددة غير مفعلة.'
                );
            }

            if (
                in_array($this->input('discount_type'), ['percentage', 'fixed'], true)
                && (float) $this->input('discount_value', 0) > 0
                && mb_strlen(trim((string) $this->input('discount_reason', ''))) < 8
            ) {
                $validator->errors()->add(
                    'discount_reason',
                    'يجب توضيح سبب الخصم اليدوي (ثمانية أحرف على الأقل).'
                );
            }

            if ($this->user() && PosManagerDiscountGuard::requiresApproval($this->all(), $this->user())) {
                $validator->errors()->add('discount_value', PosManagerDiscountGuard::message($this->user()));
            }

            if (
                $this->input('discount_type') === 'percentage'
                && (float) $this->input('discount_value', 0) > 100
            ) {
                $validator->errors()->add(
                    'discount_value',
                    'نسبة الخصم لا يمكن أن تتجاوز 100%.'
                );
            }
        });
    }
}
