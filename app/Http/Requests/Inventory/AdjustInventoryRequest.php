<?php

namespace App\Http\Requests\Inventory;

use App\Enums\MovementReason;
use App\Services\Inventory\StockEntryService;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class AdjustInventoryRequest extends FormRequest
{
    public function authorize(): bool { return true; }

    public function rules(): array
    {
        return [
            'location_id' => ['required', 'exists:locations,id'],
            'product_id'  => ['required', Rule::exists('products', 'id')->where(fn ($q) => $q->where('is_raw_material', true))],
            // Stock is only taken out here; anything added goes through a count or a receipt.
            'quantity'    => ['required', 'numeric', 'gt:0', 'max:999999', 'decimal:0,3'],
            'reason'      => ['required', Rule::enum(MovementReason::class)->only(StockEntryService::WRITE_OFF_REASONS)],
            'note'        => ['nullable', 'string', 'max:255'],
            'token'       => ['required', 'uuid'],
        ];
    }

    public function messages(): array
    {
        return [
            'quantity.gt' => 'اكتب كمية أكبر من صفر.',
            'reason.*' => 'اختر سبب الإخراج من القائمة.',
        ];
    }
}
