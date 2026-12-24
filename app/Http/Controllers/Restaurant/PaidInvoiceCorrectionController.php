<?php

namespace App\Http\Controllers\Restaurant;

use App\Http\Controllers\Controller;
use App\Models\Order;
use App\Services\Restaurant\PaidInvoiceCorrectionService;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;

final class PaidInvoiceCorrectionController extends Controller
{
    public function __construct(private readonly PaidInvoiceCorrectionService $corrections) {}

    public function show(Request $request, Order $order): JsonResponse
    {
        return $this->answer($this->corrections->show($order, $request->user()));
    }

    public function store(Request $request, Order $order): JsonResponse
    {
        abort_unless(PaidInvoiceCorrectionService::allows($request->user()), 403);
        $changes = [
            'revision' => ['required', 'regex:/^[a-f0-9]{64}$/'],
            'items' => ['sometimes', 'array', 'max:100'],
            'items.*.id' => ['required', 'integer', 'min:1', 'distinct'],
            'items.*.quantity' => ['required', 'numeric', 'min:0', 'max:9999', 'decimal:0,3'],
            'add' => ['sometimes', 'array', 'max:30'],
            'add.*.product_id' => ['required', 'integer', 'min:1'],
            'add.*.quantity' => ['required', 'numeric', 'min:0.001', 'max:9999', 'decimal:0,3'],
            'add.*.product_variant_id' => ['nullable', 'integer', 'min:1'],
            'add.*.modifiers' => ['sometimes', 'array', 'max:50'],
            'add.*.modifiers.*.modifier_id' => ['required', 'integer', 'min:1'],
            'add.*.modifiers.*.quantity' => ['required', 'integer', 'min:1', 'max:99'],
            'discount' => ['sometimes', 'array:type,value'],
            'discount.type' => ['required_with:discount', 'in:none,percentage,fixed'],
            'discount.value' => ['required_with:discount', 'numeric', 'min:0', 'max:999999', 'decimal:0,2'],
        ];
        if ($request->boolean('preview')) {
            return $this->answer($this->corrections->preview($order, $request->user(), $request->validate($changes)));
        }

        $data = $request->validate($changes + [
            'key' => ['required', 'uuid'],
            'payments' => ['sometimes', 'array', 'max:20'],
            'payments.*.id' => ['required', 'integer', 'min:1', 'distinct'],
            'payments.*.via' => ['required', 'regex:/^\d+:\d+$/'],
            'settle' => ['nullable', 'in:collect,leave'],
            'settle_via' => ['nullable', 'regex:/^\d+:\d+$/'],
            'drawer' => ['nullable', 'integer', 'min:1'],
            'restock' => ['required', 'boolean'],
            'expected_total' => ['required', 'numeric', 'min:0'],
            'reason' => ['required', 'string', 'min:5', 'max:400'],
        ], ['reason.*' => 'اكتب سبب التصحيح (خمسة أحرف على الأقل).']);

        return $this->answer($this->corrections->correct($request, $order, $request->user(), $data));
    }

    private function answer(array $data): JsonResponse
    {
        return response()->json($data)->header('Cache-Control', 'private, no-store');
    }
}
