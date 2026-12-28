<?php

namespace App\Services\Payments\Wallet;

final class WalletResult
{
    public const CODE_SENT = 'code_sent';
    public const PAID = 'paid';
    public const WRONG_CODE = 'wrong_code';
    public const DECLINED = 'declined';
    public const UNKNOWN = 'unknown';

    /** @param string|null $reason one of no_wallet, no_balance, expired; anything else is told in general words */
    public function __construct(
        public readonly string $state,
        public readonly ?string $reference = null,
        public readonly ?string $reason = null,
        public readonly ?float $amount = null,
    ) {
    }
}
