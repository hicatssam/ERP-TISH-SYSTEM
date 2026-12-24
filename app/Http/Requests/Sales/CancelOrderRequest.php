<?php

namespace App\Http\Requests\Sales;

use Illuminate\Foundation\Http\FormRequest;

class CancelOrderRequest extends FormRequest
{
    public function authorize(): bool { return true; }

    public function rules(): array
    {
        return [
            'cancellation_reason' => ['required', 'string', 'min:5', 'max:500'],
            'stock_disposition' => ['nullable', 'in:restore,retain,waste,split,auto'],
            'line_dispositions' => ['nullable', 'array'],
            'line_dispositions.*' => ['required', 'in:restore,retain,waste'],
            // A paid order: the money goes back in the same step.
            'expected_refund' => ['nullable', 'numeric', 'min:0.01'],
            'refund_confirmed' => ['exclude_without:expected_refund', 'accepted'],
            'refund_via' => ['nullable', 'array'],
            'refund_via.*' => ['string', 'regex:/^\d+:\d+$/'],
        ];
    }

    public function messages(): array
    {
        return [
            'cancellation_reason.required' => 'سبب الإلغاء مطلوب.',
            'refund_confirmed.accepted' => 'أعد المبلغ للزبون أولًا ثم أكّد ذلك.',
            'cancellation_reason.min'      => 'سبب الإلغاء يجب ألا يقل عن 5 أحرف.',
        ];
    }
}
