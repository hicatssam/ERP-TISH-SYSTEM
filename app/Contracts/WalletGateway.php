<?php

namespace App\Contracts;

use App\Services\Payments\Wallet\WalletResult;

/**
 * What the wallet company does for us: send a code to the customer's phone, then
 * charge the wallet once the customer gives us that code. Every call goes from
 * our server; the browser never talks to the company.
 *
 * A call whose answer never arrived must return or throw as "unknown", never as
 * "declined": the customer may have been charged.
 */
interface WalletGateway
{
    /** Asks for a code. Our reference is unique for each attempt. */
    public function requestCode(string $phone, float $amount, string $ourReference): WalletResult;

    /** Charges the wallet with the code the customer typed. */
    public function charge(string $providerReference, string $code): WalletResult;

    /** What happened to a charge whose answer did not arrive. */
    public function status(string $providerReference): WalletResult;
}
