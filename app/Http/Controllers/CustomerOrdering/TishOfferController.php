<?php

namespace App\Http\Controllers\CustomerOrdering;

use App\Http\Controllers\Controller;
use App\Models\TishOfferDelivery;
use App\Services\Restaurant\OfferCampaigns;

/** The address behind an offer's notification: counts the opening, then shows the item. */
final class TishOfferController extends Controller
{
    public function __invoke(string $token, OfferCampaigns $offers)
    {
        $delivery = TishOfferDelivery::query()->where('open_token', $token)->with('run.campaign.location', 'run.campaign.product')->firstOrFail();

        if ($delivery->opened_at === null) {
            $delivery->update(['opened_at' => now()]);
        }

        return redirect()->to($offers->destination($delivery->run->campaign))->header('Cache-Control', 'no-store');
    }
}
