<?php

namespace App\Http\Controllers\Restaurant;

use App\Http\Controllers\Controller;
use App\Models\Location;
use App\Services\Restaurant\PosShiftService;
use App\Services\Restaurant\RestaurantContextService;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;

final class PosShiftController extends Controller
{
    public function __construct(
        private readonly PosShiftService $shifts,
        private readonly RestaurantContextService $context,
    ) {
    }

    public function show(Request $request): JsonResponse
    {
        return $this->answer($request, $this->location($request));
    }

    public function start(Request $request): JsonResponse
    {
        $data = $request->validate([
            'opening_balance' => ['nullable', 'numeric', 'min:0', 'max:99999.99'],
        ], ['opening_balance.*' => 'اكتب مبلغًا صحيحًا، أو 0.']);
        $location = $this->location($request);

        return $this->answer($request, $location, ['messages' => $this->shifts->start(
            $request->user(), $location, $data['opening_balance'] ?? null, $request->ip(), $request->userAgent()
        )]);
    }

    public function end(Request $request): JsonResponse
    {
        $data = $request->validate([
            'actual_cash' => ['nullable', 'numeric', 'min:0', 'max:99999.99'],
            'closing_note' => ['nullable', 'string', 'max:1000'],
            'unpaid_seen' => ['nullable', 'integer', 'min:0'],
        ], ['actual_cash.*' => 'اكتب مبلغًا صحيحًا، أو 0.']);
        $location = $this->location($request);
        $done = $this->shifts->end($request->user(), $location, $data, $request->ip(), $request->userAgent());

        return $this->answer($request, $location, [
            'messages' => $done['messages'],
            'closed' => $done['session'] ? [
                'expected' => (float) $done['session']->expected_cash,
                'expenses' => (float) $done['session']->cash_expenses,
                'actual' => (float) $done['session']->actual_cash,
                'variance' => (float) $done['session']->variance,
            ] : null,
        ]);
    }

    /** Money the cashier takes out of the drawer for something small; the manager agrees to it afterwards. */
    public function expense(Request $request): JsonResponse
    {
        $data = $request->validate([
            'amount' => ['required', 'numeric', 'gt:0', 'max:99999.99', 'decimal:0,2'],
            'expense_category_id' => ['required', 'integer'],
            'description' => ['nullable', 'string', 'max:500'],
            'request_key' => ['required', 'uuid'],
        ], ['amount.*' => 'اكتب المبلغ.', 'expense_category_id.*' => 'اختر نوع المصروف.']);
        $location = $this->location($request);

        return $this->answer($request, $location, ['message' => $this->shifts->expense($request->user(), $location, $data)]);
    }

    private function location(Request $request): Location
    {
        return $this->context->resolveLocation($request->user(), $request->integer('location_id') ?: null);
    }

    private function answer(Request $request, Location $location, array $extra = []): JsonResponse
    {
        $unpaid = $this->shifts->unpaid($location);
        unset($unpaid['order_ids']);

        return response()->json(['ok' => true, 'state' => $this->shifts->state($request->user()), 'unpaid' => $unpaid] + $extra)
            ->header('Cache-Control', 'private, no-store');
    }
}
