<?php

namespace App\Http\Controllers\CustomerOrdering;

use App\Http\Controllers\Controller;
use App\Models\Order;
use App\Models\TishMealPushSubscription;
use App\Services\Restaurant\TishWebPushSender;
use Illuminate\Http\Request;

class TishMealPushController extends Controller
{
    public function save(
        Request $request,
        string $token,
        TishWebPushSender $sender
    ) {
        $order = Order::query()
            ->where('order_source', 'customer_menu')
            ->where('public_token', $token)
            ->firstOrFail();

        $data = $request->validate([
            'endpoint' => ['required', 'url', 'max:2048'],
            'keys.p256dh' => ['required', 'string', 'max:300'],
            'keys.auth' => ['required', 'string', 'max:100'],
            'language' => ['required', 'in:ar,en'],
            'consent' => ['required', 'accepted'],
        ]);

        abort_unless(
            $sender->available()
            && $sender::allowedEndpoint($data['endpoint'])
            && $sender::validSubscriptionKeys(
                $data['keys']['p256dh'],
                $data['keys']['auth']
            ),
            422,
            'Invalid push subscription'
        );

        $hash = hash('sha256', $data['endpoint']);

        $subscription = TishMealPushSubscription::updateOrCreate(
            [
                'location_id' => $order->location_id,
                'endpoint_hash' => $hash,
            ],
            [
                'endpoint' => $data['endpoint'],
                'p256dh' => $data['keys']['p256dh'],
                'auth_secret' => $data['keys']['auth'],
                'language' => $data['language'],
                'is_active' => true,
                'consented_at' => now(),
                'unsubscribed_at' => null,
            ]
        );

        return response()->json([
            'ok' => true,
            'subscribed' => true,
        ])->header('Cache-Control', 'no-store');
    }

    public function unsubscribe(Request $request)
    {
        $data = $request->validate([
            'endpoint' => ['required', 'url', 'max:2048'],
            'auth' => ['required', 'string', 'max:100'],
        ]);

        $hash = hash('sha256', $data['endpoint']);

        $subscriptions = TishMealPushSubscription::query()
            ->where('endpoint_hash', $hash)
            ->get();

        foreach ($subscriptions as $subscription) {
            if (hash_equals(
                $subscription->auth_secret,
                $data['auth']
            )) {
                $subscription->update([
                    'is_active' => false,
                    'offers_consented_at' => null,
                    'unsubscribed_at' => now(),
                ]);
            }
        }

        return response()->json([
            'ok' => true,
            'subscribed' => false,
        ])->header('Cache-Control', 'no-store');
    }
}
