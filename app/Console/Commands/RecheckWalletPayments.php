<?php

namespace App\Console\Commands;

use App\Models\WalletPayment;
use App\Services\Payments\Wallet\CustomerWalletPayment;
use Illuminate\Console\Command;

class RecheckWalletPayments extends Command
{
    protected $signature = 'wallet:recheck';

    protected $description = 'Ask the wallet company about charges whose answer did not arrive';

    public function handle(CustomerWalletPayment $wallet): int
    {
        $open = WalletPayment::query()->where('status', WalletPayment::CHECKING)->orderBy('id')->limit(50)->get();
        $settled = $open->filter(fn (WalletPayment $try): bool => $wallet->recheck($try)->status !== WalletPayment::CHECKING)->count();
        $this->line("Open: {$open->count()}, settled: {$settled}");

        return self::SUCCESS;
    }
}
