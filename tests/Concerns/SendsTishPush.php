<?php

namespace Tests\Concerns;

use App\Models\Location;
use App\Models\TishMealPushSubscription;
use Illuminate\Support\Facades\Http;

/** Working Web Push keys and phones that agreed, with the push service faked. */
trait SendsTishPush
{
    private function pushKeys(): void
    {
        [$public, $private] = $this->keyPair();
        config([
            'services.tish_push.public_key' => $public,
            'services.tish_push.private_key' => $private,
            'services.tish_push.subject' => 'mailto:test@example.com',
            'tish-meal-push.enabled' => true,
        ]);
        Http::preventStrayRequests();
    }

    /** @return array{0: string, 1: string} */
    private function keyPair(): array
    {
        $ec = openssl_pkey_get_details(openssl_pkey_new(['private_key_type' => OPENSSL_KEYTYPE_EC, 'curve_name' => 'prime256v1']))['ec'];
        $pad = fn (string $value): string => str_pad($value, 32, "\0", STR_PAD_LEFT);

        return [$this->url64("\x04".$pad($ec['x']).$pad($ec['y'])), $this->url64($pad($ec['d']))];
    }

    private function url64(string $bytes): string
    {
        return rtrim(strtr(base64_encode($bytes), '+/', '-_'), '=');
    }

    private function phone(Location $branch, string $name, array $with = []): TishMealPushSubscription
    {
        $endpoint = 'https://fcm.googleapis.com/fcm/send/'.$name;

        return TishMealPushSubscription::query()->create($with + [
            'location_id' => $branch->id, 'endpoint_hash' => hash('sha256', $endpoint), 'endpoint' => $endpoint,
            'p256dh' => $this->keyPair()[0], 'auth_secret' => $this->url64(random_bytes(16)), 'language' => 'ar',
            'is_active' => true, 'consented_at' => now(), 'offers_consented_at' => now(),
        ]);
    }

    /** @return array<int, string> the phones the push service was asked to reach, by name */
    private function reached(): array
    {
        return Http::recorded()->map(fn (array $pair): string => basename($pair[0]->url()))->sort()->values()->all();
    }
}
