<?php

namespace App\Http\Requests\Finance;

use App\Models\FinancialPeriod;
use Illuminate\Contracts\Validation\Validator;
use Illuminate\Foundation\Http\FormRequest;

class CloseFinancialPeriodRequest extends FormRequest
{
    public function authorize(): bool
    {
        return (bool) $this->user()?->can('financial.periods.close');
    }

    public function rules(): array
    {
        return [
            'notes' => [
                'nullable',
                'string',
                'max:3000',
            ],
        ];
    }

    /** Closing the month we are in would stop every sale until it ends. */
    public function after(): array
    {
        return [function (Validator $validator): void {
            $period = $this->route('financialPeriod');
            if ($period instanceof FinancialPeriod && ! $period->hasEnded()) {
                $validator->errors()->add('period',
                    'لا يمكن إغلاق الشهر قبل نهايته، لأن الإغلاق يوقف البيع لباقي الشهر. أغلقه بعد '.$period->end_date->format('Y/m/d').'.');
            }
        }];
    }
}
