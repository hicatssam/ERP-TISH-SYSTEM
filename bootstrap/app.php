<?php

use Illuminate\Foundation\Application;
use Illuminate\Foundation\Configuration\Exceptions;
use Illuminate\Foundation\Configuration\Middleware;
use Illuminate\Console\Scheduling\Schedule;

return Application::configure(basePath: dirname(__DIR__))
    ->withRouting(
        web: __DIR__.'/../routes/web.php',
        commands: __DIR__.'/../routes/console.php',
        /*
         * Disable Laravel's default /up Closure route.
         * The application owns /up through System\\HealthController instead,
         * keeping every registered route controller-backed and route-cache safe.
         */
        health: null,
    )
    ->withSchedule(function (Schedule $schedule) {
        // Check every hour for scheduled reports that are due.
        // withoutOverlapping() prevents a second invocation starting before the
        // first finishes, guarding against slow exports under a busy cron.
        $schedule->command('reports:send-scheduled')
            ->hourly()
            ->withoutOverlapping();

        // Monday 03:00 server-local time. Keep DISABLED until encrypted
        // Google Drive rclone remote and scheduler cron are configured.
        $schedule->command('backup:tish-drive')
            ->weeklyOn(1, '03:00')
            ->timezone(config('tish-backup.timezone', 'Asia/Gaza'))
            ->when(fn () => (bool) config('tish-backup.enabled'))
            ->withoutOverlapping(360);

        // Remove abandoned plaintext workspace files if a backup process was
        // killed or the server lost power. No Drive credentials needed.
        $schedule->command('backup:tish-cleanup')
            ->dailyAt('04:30')
            ->withoutOverlapping(60);

        // How the day went, soon after the restaurant's midnight. Each day is sent once.
        $schedule->command('reports:day-summary')
            ->hourlyAt(10)
            ->withoutOverlapping(30);

        // A wallet charge whose answer was lost: ask again even when the customer has left the page.
        $schedule->command('wallet:recheck')
            ->everyMinute()
            ->when(fn () => \App\Services\Payments\Wallet\WalletPay::isOn())
            ->withoutOverlapping(5);

        // Run the registered expiry command once per day. Keeping the schedule
        // here gives Laravel 12 one canonical scheduling source.
        $schedule->command('inventory:check-expiry')
            ->dailyAt('08:00')
            ->withoutOverlapping(60)
            ->onOneServer();
    })
    ->withMiddleware(function (Middleware $middleware) {
        // TISH-POS-LIVE-TRACE-V34.1
        $middleware->prepend(\App\Http\Middleware\TishPosCheckoutTrace::class);

        $middleware->prepend(\App\Http\Middleware\TishPublicMenuErrors::class);

        // Cake and bakery pages are retired in Tish: direct URLs must stay
        // closed for everyone, administrators included.
        $middleware->appendToGroup('web', [
            \App\Http\Middleware\GuardStaffDoor::class,
            \App\Http\Middleware\BlockLegacyBakeryRoutes::class,
            \App\Http\Middleware\EnsureTishCashierWorkspace::class,
            \App\Http\Middleware\EnsureActivityModules::class,
        ]);
        // Before the sign-in check, which would send a stranger to the sign-in page.
        $middleware->prependToPriorityList(
            before: \Illuminate\Contracts\Auth\Middleware\AuthenticatesRequests::class,
            prepend: \App\Http\Middleware\GuardStaffDoor::class,
        );
        // Non-sensitive locale preference must be readable by browser JS and Laravel.
        $middleware->encryptCookies(except: ['dahab_menu_lang']);
        $middleware->alias([
            'password.changed' => \App\Http\Middleware\EnsurePasswordChanged::class,
            'location.scope'   => \App\Http\Middleware\CheckLocationScope::class,
            'background'       => \App\Http\Middleware\KeepFlashForNextPage::class,
        ]);
    })
    ->withExceptions(function (Exceptions $exceptions) {
        $exceptions->render(function (
            \Illuminate\Http\Exceptions\PostTooLargeException $exception,
            \Illuminate\Http\Request $request
        ) {
            if (! $request->is('products', 'products/*')) {
                return null;
            }

            $message = 'حجم الملف أو بيانات النموذج أكبر من المسموح. اختر صورة أصغر من 2 ميجابايت وأعد المحاولة.';

            if ($request->expectsJson()) {
                return response()->json([
                    'message' => $message,
                    'errors' => ['image' => [$message]],
                ], 413);
            }

            return response()->view('errors.product-upload', ['message' => $message], 413);
        });
    })->create();
