<?php

namespace App\Providers;

use App\Models\SystemSetting;
use App\Services\ClientOnboardingService;
use Illuminate\Support\Facades\Schema;
use Illuminate\Support\ServiceProvider;

class ClientOnboardingServiceProvider extends ServiceProvider
{
    public function boot(ClientOnboardingService $onboarding): void
    {
        $this->loadRoutesFrom(base_path('routes/onboarding.php'));

        try {
            if (! Schema::hasTable('system_settings')) {
                return;
            }

            $timezone = $onboarding->normalizedTimezone(
                (string) SystemSetting::get(
                    'timezone',
                    config('app.timezone', 'UTC')
                )
            );

            // TISH-GAZA-TIME-POLICY-V15
            config([
                'app.timezone' => 'UTC',
                'app.display_timezone' => $timezone,
            ]);

            date_default_timezone_set('UTC');
        } catch (\Throwable) {
            // Keep application boot safe before/during installation.
        }
    }
}
