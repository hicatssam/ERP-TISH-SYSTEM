<?php

namespace App\Services\Payments\Wallet;

use App\Contracts\WalletGateway;
use App\Models\PaymentMethod;

/**
 * Which payment method, if any, is paid on the spot from the customer's wallet.
 * Until the company's keys are on the server there is none, and the method keeps
 * working as a transfer that the staff check.
 *
 * In the server's .env: WALLET_PAY_DRIVER and WALLET_PAY_METHOD_CODE.
 */
final class WalletPay
{
    /** The company's own gateway is added here once its documents arrive. */
    private const DRIVERS = ['demo' => DemoWalletGateway::class];

    public static function handles(?PaymentMethod $method): bool
    {
        return $method !== null && self::isOn()
            && (string) $method->code === (string) config('services.wallet_pay.method_code');
    }

    public static function isOn(): bool
    {
        $driver = (string) config('services.wallet_pay.driver');

        return isset(self::DRIVERS[$driver])
            && filled(config('services.wallet_pay.method_code'))
            && ($driver !== 'demo' || app()->environment('local', 'testing'));
    }

    public static function gateway(): WalletGateway
    {
        abort_unless(self::isOn(), 404);

        return app(self::DRIVERS[(string) config('services.wallet_pay.driver')]);
    }
}
