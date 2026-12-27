<?php

namespace App\Http\Controllers\CustomerOrdering;

use App\Http\Controllers\Controller;
use App\Models\Location;
use App\Models\TishMealPushSubscription;
use App\Services\Restaurant\TishWebPushSender;
use Illuminate\Http\Request;

final class TishVisitorPushController extends Controller
{
    public function save(
        Request $request,
        Location $location,
        TishWebPushSender $sender
    ) {
        abort_unless(
            $location->is_active && $location->isBranch(), 404
        );

        $data = $request->validate([
            'endpoint' => ['required','url','max:2048'],
            'keys.p256dh' => ['required','string','max:300'],
            'keys.auth' => ['required','string','max:100'],
            'language' => ['required','in:ar,en'],
            'consent' => ['required','accepted'],
            // Sent by a page that asked about offers; an older page leaves the answer as it is.
            'offers' => ['nullable','boolean'],
        ]);

        abort_unless(
            $sender->available()
            && $sender::allowedEndpoint($data['endpoint'])
            && $sender::validSubscriptionKeys(
                $data['keys']['p256dh'],
                $data['keys']['auth']
            ), 422
        );

        $hash = hash('sha256', $data['endpoint']);

        $existing = TishMealPushSubscription::query()
            ->where('location_id', $location->id)
            ->where('endpoint_hash', $hash)
            ->first();

        if ($existing) {
            abort_unless(
                hash_equals(
                    $existing->auth_secret,
                    $data['keys']['auth']
                ), 403
            );
        }

        TishMealPushSubscription::updateOrCreate(
            [
                'location_id' => $location->id,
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
            ] + (isset($data['offers']) ? [
                'offers_consented_at' => $data['offers']
                    ? ($existing?->offers_consented_at ?? now()) : null,
            ] : [])
        );

        return response()->json([
            'ok' => true,
            'subscribed' => true,
        ])->header('Cache-Control','no-store');
    }

    public function status(Request $request, Location $location)
    {
        abort_unless(
            $location->is_active && $location->isBranch(), 404
        );

        $data = $request->validate([
            'endpoint' => ['required','url','max:2048'],
            'auth' => ['required','string','max:100'],
        ]);

        $row = TishMealPushSubscription::query()
            ->where('location_id', $location->id)
            ->where('endpoint_hash', hash('sha256',$data['endpoint']))
            ->first();

        $active = $row
            && hash_equals($row->auth_secret,$data['auth'])
            && $row->is_active;

        return response()->json([
            'ok' => true,
            'subscribed' => (bool) $active,
            'offers' => $active && $row->offers_consented_at !== null,
        ])->header('Cache-Control','no-store');
    }
}
