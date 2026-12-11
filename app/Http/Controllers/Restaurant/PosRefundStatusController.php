<?php

namespace App\Http\Controllers\Restaurant;

use App\Http\Controllers\Controller;
use App\Models\Order;
use App\Models\Payment;
use App\Models\Refund;
use App\Support\PosPermissions;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Gate;

class PosRefundStatusController extends Controller
{
    public function show(Request $request, Payment $payment)
    {
        $actor = $request->user();

        abort_unless($actor->can('payments.refund'), 403);

        PosPermissions::require($actor, 'orders.details');

        $data = $request->validate([
            'request_token' => ['required','uuid'],
            'location_id' => ['required','integer','min:1'],
        ]);

        abort_unless(
            $payment->orderTypeValue() === 'order'
            && (int)$payment->location_id === (int)$data['location_id'],
            403
        );

        abort_unless(
            $actor->isAdmin()
            || (int)($actor->primaryLocation()?->id ?? 0)
                === (int)$payment->location_id,
            403
        );

        $order = Order::query()
            ->whereKey($payment->order_id)
            ->where('location_id',$payment->location_id)
            ->firstOrFail();

        abort_unless(in_array(
            $order->order_source,
            ['restaurant_pos','customer_menu'],
            true
        ),403);

        if ($order->order_source === 'customer_menu') {
            PosPermissions::require($actor,'qr.view');
        }

        Gate::forUser($actor)->authorize('view',$order);
        Gate::forUser($actor)->authorize('view',$payment);

        $refund = Refund::query()
            ->where('payment_id',$payment->id)
            ->where('order_type','order')
            ->where('order_id',$order->id)
            ->where('request_token',$data['request_token'])
            ->first();

        return response()->json([
            'found' => $refund !== null,
            'refund_id' => $refund?->id,
            'amount' => $refund?->amount,
        ])->header('Cache-Control','private, no-store');
    }
}
