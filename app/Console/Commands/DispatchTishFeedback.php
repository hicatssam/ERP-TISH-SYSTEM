<?php

namespace App\Console\Commands;

use App\Services\Restaurant\OrderFeedback;
use App\Services\Restaurant\TishWebPushSender;
use Illuminate\Console\Command;

class DispatchTishFeedback extends Command
{
    protected $signature = 'tish:dispatch-feedback {--send : Send; without it nothing is sent}';

    protected $description = 'Ask customers how their order was, an hour after they received it';

    public function handle(OrderFeedback $feedback, TishWebPushSender $sender): int
    {
        if (! $this->option('send') || ! $sender->available()) {
            $this->warn('Nothing sent.');

            return self::SUCCESS;
        }

        $this->line('Asked: '.$feedback->ask());

        return self::SUCCESS;
    }
}
