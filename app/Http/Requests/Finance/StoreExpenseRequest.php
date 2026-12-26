<?php

namespace App\Http\Requests\Finance;

use App\Models\ExpenseCategory;
use App\Models\PaymentMethod;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;
use Illuminate\Validation\ValidationException;

class StoreExpenseRequest extends FormRequest
{
    public function authorize(): bool
    {
        return $this->user()?->can('expenses.create') ?? false;
    }

    public function rules(): array
    {
        return [
            'expense_category_id' => [
                'required',
                'integer',
                Rule::exists('expense_categories', 'id')->where(fn ($query) => $query->where('is_active', true)),
            ],
            // Where the money came from: "owner", "method:<id>" or "drawer:<cash session id>".
            'source' => ['required_without:payment_method_id', 'nullable', 'string', 'regex:/^(owner|(method|drawer):\d+)$/'],
            'payment_method_id' => ['nullable', 'integer', Rule::exists('payment_methods', 'id')->where('is_active', true)->whereNull('deleted_at')],
            'request_key' => ['nullable', 'uuid'],
            'location_id' => ['nullable', 'integer', 'exists:locations,id'],
            'amount' => ['required', 'numeric', 'gt:0', 'max:999999999999.99'],
            'expense_date' => ['required', 'date', 'before_or_equal:'.\App\Support\BusinessTime::today()],
            'payee' => ['nullable', 'string', 'max:180'],
            'reference_number' => ['nullable', 'string', 'max:120'],
            'description' => ['nullable', 'string', 'max:3000'],
        ];
    }

    public function messages(): array
    {
        return [
            'amount.gt' => 'قيمة المصروف يجب أن تكون أكبر من صفر.',
            'expense_date.before_or_equal' => 'لا يمكن تسجيل مصروف بتاريخ مستقبلي.',
            'amount.required' => 'اكتب المبلغ.',
            'expense_category_id.required' => 'اختر نوع المصروف.',
            'source.*' => 'اختر من وين اندفع المبلغ.',
        ];
    }

    /** @return array<string, mixed> columns of the expense */
    public function expense(int $locationId): array
    {
        $data = $this->validated();
        [$from, $id] = explode(':', $data['source'] ?? 'method:'.$data['payment_method_id']) + [1 => null];
        unset($data['source']);
        $method = match ($from) {
            'owner' => null,
            'method' => PaymentMethod::query()->active()->find($id),
            'drawer' => PaymentMethod::query()->active()->where('type', 'cash')->orderBy('sort_order')->orderBy('id')->first(),
        };
        if ($from !== 'owner' && ! $method) {
            throw ValidationException::withMessages(['source' => 'اختر من وين اندفع المبلغ.']);
        }

        return [
            'location_id' => $locationId,
            'payment_method_id' => $method?->id,
            'paid_by_owner' => $from === 'owner',
            'cash_session_id' => $from === 'drawer' ? (int) $id : null,
            'description' => trim((string) ($data['description'] ?? '')) ?: ExpenseCategory::query()->whereKey($data['expense_category_id'])->value('name'),
        ] + $data;
    }
}
