<?php

namespace App\Services\Payments\Wallet;

use App\Contracts\WalletGateway;
use Illuminate\Support\Facades\Cache;

/**
 * Plays the wallet company for development and tests; WalletPay never uses it on
 * the site. No money moves. Codes: 123456 pays, 000000 has no balance, 999999
 * loses the answer and turns out to be paid. A phone ending in 0000 has no wallet.
 */
final class DemoWalletGateway implements WalletGateway
{
    public function requestCode(string $phone, float $amount, string $ourReference): WalletResult
    {
        if (str_ends_with($phone, '0000')) {
            return new WalletResult(WalletResult::DECLINED, reason: 'no_wallet');
        }
        $reference = 'DEMO-'.$ourReference;
        Cache::put('demo-wallet:'.$reference, $amount, 3600);

        return new WalletResult(WalletResult::CODE_SENT, $reference);
    }

    public function charge(string $providerReference, string $code): WalletResult
    {
        return match ($code) {
            '123456' => $this->status($providerReference),
            '000000' => new WalletResult(WalletResult::DECLINED, $providerReference, 'no_balance'),
            '999999' => new WalletResult(WalletResult::UNKNOWN, $providerReference),
            default => new WalletResult(WalletResult::WRONG_CODE, $providerReference),
        };
    }

    public function status(string $providerReference): WalletResult
    {
        return new WalletResult(WalletResult::PAID, $providerReference, amount: (float) Cache::get('demo-wallet:'.$providerReference));
    }
}
