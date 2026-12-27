<?php

namespace App\Http\Controllers\CustomerOrdering;

use App\Http\Controllers\Controller;
use App\Models\Order;
use App\Services\Restaurant\OrderFeedback;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;

/** The customer's opinion, sent from the tracking page of their own order. */
final class TishOrderFeedbackController extends Controller
{
    public function __invoke(Request $request, string $token, OrderFeedback $feedback): JsonResponse
    {
        $order = Order::query()->where('order_source', 'customer_menu')->where('public_token', $token)->firstOrFail();
        $data = $request->validate([
            'rating' => ['required', 'integer', 'between:1,5'],
            'reasons' => ['nullable', 'array', 'max:5'],
            'reasons.*' => ['string', 'in:'.implode(',', array_keys(OrderFeedback::REASONS))],
            'note' => ['nullable', 'string', 'max:500'],
        ]);

        $state = $feedback->for($order);
        if (! $state['open'] && $state['rating'] === null) {
            return response()->json(['message' => 'لا يمكن تقييم هذا الطلب الآن.'], 422);
        }

        $saved = $feedback->save($order, (int) $data['rating'], $data['reasons'] ?? [], $data['note'] ?? null);

        return response()->json(['ok' => true, 'rating' => $saved->rating])->header('Cache-Control', 'no-store');
    }
}
