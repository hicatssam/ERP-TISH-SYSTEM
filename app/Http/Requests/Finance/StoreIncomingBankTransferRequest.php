<?php

namespace App\Http\Requests\Finance;

use App\Models\Location;
use App\Models\LocationPaymentAccount;
use App\Models\PaymentMethod;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Validator;

class StoreIncomingBankTransferRequest extends FormRequest
{
    public function authorize(): bool
    {
        $user = $this->user();

        return (bool) (
            $user
            && (
                $user->isAdmin()
                || $user->can('payments.record')
            )
        );
    }

    protected function prepareForValidation(): void
    {
        $user = $this->user();

        if (
            $user
            && ! $user->isAdmin()
            && ! $user->can('financial.global.view')
        ) {
            $this->merge([
                'location_id' => $user->primaryLocation()?->id,
            ]);
        }
    }

    public function rules(): array
    {
        return [
            'location_id' => ['required', 'integer', 'exists:locations,id'],
            'payment_method_id' => ['required', 'integer', 'exists:payment_methods,id'],
            'location_payment_account_id' => [
                'required_with:bank_reference',
                'nullable',
                'integer',
                'exists:location_payment_accounts,id',
            ],
            'sender_name' => ['required', 'string', 'max:150'],

            'bank_reference' => [
                'nullable',
                'string',
                'max:120',
            ],

            'sender_account_last4' => [
                'nullable',
                'string',
                'regex:/\A[0-9]{4}\z/',
            ],
            'sender_phone' => [
                'nullable',
                'string',
                'max:50',
            ],
            'amount' => ['required', 'numeric', 'min:0.01'],
            'approval_status' => [
                'required',
                'string',
                'in:confirmed,pending_verification',
            ],
            'currency_code' => ['nullable', 'string', 'size:3'],
            'received_at' => ['nullable', 'date'],
            'payment_proof' => [
                'nullable',
                'file',
                'mimes:jpg,jpeg,png,webp,pdf',
                'max:10240',
            ],
            'notes' => ['nullable', 'string', 'max:2000'],
        ];
    }

    public function withValidator(Validator $validator): void
    {
        $validator->after(function (Validator $validator): void {
            $user = $this->user();
            // TISH-INCOMING-MATCHING-V2791

            if (
                $user
                && $this->input('approval_status') === 'confirmed'
                && ! $user->isAdmin()
                && ! $user->can('payments.verify')
            ) {
                $validator->errors()->add(
                    'approval_status',
                    'ليس لديك صلاحية اعتماد الحوالات المالية.'
                );
            }

            $locationId = (int) $this->input('location_id', 0);
            $methodId = (int) $this->input('payment_method_id', 0);

            if ($locationId <= 0 || $methodId <= 0 || ! $user) {
                return;
            }

            $location = Location::query()
                ->branches()
                ->active()
                ->find($locationId);

            if (! $location) {
                $validator->errors()->add(
                    'location_id',
                    'الفرع المحدد غير صالح أو غير فعال.'
                );

                return;
            }

            if (
                ! $user->isAdmin()
                && ! $user->can('financial.global.view')
                && (int) ($user->primaryLocation()?->id ?? 0) !== $locationId
            ) {
                $validator->errors()->add(
                    'location_id',
                    'لا يمكنك تسجيل حوالة لفرع آخر.'
                );
            }

            $method = PaymentMethod::query()
                ->active()
                ->find($methodId);

            if (! $method || (string) $method->type === 'cash') {
                $validator->errors()->add(
                    'payment_method_id',
                    'اختر طريقة دفع غير نقدية فعالة.'
                );

                return;
            }

            $assignments = $method->locationPaymentMethods();

            if (
                (clone $assignments)->exists()
                && ! (clone $assignments)
                    ->where('location_id', $locationId)
                    ->where('is_active', true)
                    ->exists()
            ) {
                $validator->errors()->add(
                    'payment_method_id',
                    'طريقة الدفع غير مفعلة في هذا الفرع.'
                );
            }

            $activeAccounts = LocationPaymentAccount::query()
                ->where('location_id', $locationId)
                ->where('payment_method_id', $methodId)
                ->where('is_active', true);

            $accountId = (int) $this->input('location_payment_account_id', 0);

            $bankReference = $this->input('bank_reference');

            if (
                $accountId > 0
                && is_string($bankReference)
                && trim($bankReference) !== ''
                && ! $validator->errors()->has('bank_reference')
                && (clone $activeAccounts)->whereKey($accountId)->exists()
                && \App\Models\IncomingBankTransfer::query()
                    ->where('location_payment_account_id', $accountId)
                    ->where('bank_reference', trim($bankReference))
                    ->exists()
            ) {
                $validator->errors()->add(
                    'bank_reference',
                    'رقم العملية البنكية مسجل مسبقًا لهذا الحساب.'
                );
            }

            if ((clone $activeAccounts)->exists() && $accountId <= 0) {
                $validator->errors()->add(
                    'location_payment_account_id',
                    'اختر حساب الاستلام الذي وصلت إليه الحوالة.'
                );
            }

            if (
                $accountId > 0
                && ! (clone $activeAccounts)->whereKey($accountId)->exists()
            ) {
                $validator->errors()->add(
                    'location_payment_account_id',
                    'حساب الاستلام لا يتبع الفرع أو طريقة الدفع المحددة.'
                );
            }

        });
    }

    public function messages(): array
    {
        return [
            'approval_status.required' =>
                'اختر حالة اعتماد الحوالة.',
            'approval_status.in' =>
                'حالة اعتماد الحوالة غير صالحة.',
            'payment_proof.mimes' =>
                'إثبات الحوالة يجب أن يكون صورة أو PDF.',
            'payment_proof.max' =>
                'حجم إثبات الحوالة يجب ألا يتجاوز 10MB.',
        ];
    }
}
