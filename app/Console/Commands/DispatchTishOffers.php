<?php

namespace App\Console\Commands;

use App\Services\Restaurant\OfferCampaigns;
use App\Services\Restaurant\TishWebPushSender;
use Illuminate\Console\Command;

class DispatchTishOffers extends Command
{
    protected $signature = 'tish:dispatch-offers {--send : Send; without it nothing is sent}';

    protected $description = 'Send the TISH offers whose time has come to customers who agreed to offers';

    public function handle(OfferCampaigns $offers, TishWebPushSender $sender): int
    {
        if (! $this->option('send')) {
            foreach (\App\Models\Location::query()->where('is_active', true)->get() as $location) {
                foreach ($offers->board((int) $location->id)->whereNotNull('next') as $offer) {
                    $this->line("{$location->code} | {$offer->title_ar} | {$offer->next->format('Y-m-d H:i')} | ".$offers->audience((int) $location->id)->count().' phones');
                }
            }

            return self::SUCCESS;
        }

        if (! config('tish-meal-push.enabled') || ! $sender->available()) {
            $this->warn('Web Push is off.');

            return self::SUCCESS;
        }

        $this->line('Sent: '.$offers->dispatch());

        return self::SUCCESS;
    }
}
