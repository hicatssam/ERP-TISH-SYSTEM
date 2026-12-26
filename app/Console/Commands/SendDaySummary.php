<?php

namespace App\Console\Commands;

use App\Models\Location;
use App\Models\SystemSetting;
use App\Models\User;
use App\Notifications\DaySummaryNotification;
use App\Services\ModuleService;
use App\Services\Reports\DaySummaryService;
use App\Services\Restaurant\RestaurantContextService;
use App\Support\BusinessTime;
use App\Support\TishCashierMode;
use Illuminate\Console\Command;
use Illuminate\Support\Facades\Notification;

/**
 * Asked every hour, so that a missed minute only delays the summary. Each branch and day is
 * sent once, unless the day is named by hand.
 */
class SendDaySummary extends Command
{
    protected $signature = 'reports:day-summary {--date= : Send this day again, as 2026-12-26}';

    protected $description = 'Tell the managers how the day that ended went.';

    public function handle(DaySummaryService $days, ModuleService $modules, RestaurantContextService $context): int
    {
        if (! $modules->isEnabled('reports')) {
            $this->warn('The reports module is off.');

            return self::SUCCESS;
        }
        $date = $this->option('date') ?: BusinessTime::now()->subDay()->toDateString();
        $branches = Location::query()->branches()->active()->orderBy('id')->get();
        $users = User::query()->where('is_active', true)->get();

        foreach ($branches as $branch) {
            // Kept apart from the notices, which their readers may delete.
            $last = "day_summary_sent_{$branch->id}";
            if (! $this->option('date') && (string) SystemSetting::get($last) >= $date) {
                continue;
            }
            $notice = $days->notice($branch->id, $date, $branches->count() > 1 ? $branch->name : '');
            // Whoever can open the page itself.
            $readers = $notice ? $users->filter(fn (User $user): bool => $user->can('reports.view') && ! TishCashierMode::applies($user)
                && $context->selectableLocations($user)->contains($branch))->values() : collect();
            if ($readers->isNotEmpty()) {
                Notification::send($readers, new DaySummaryNotification($notice + [
                    'type' => 'day_summary', 'date' => $date, 'location_id' => $branch->id, 'priority' => 'normal',
                    // Without the host: a scheduled command knows only the configured one.
                    'url' => route('reports.day', ['date' => $date, 'location_id' => $branch->id], false),
                ]));
            }
            if (! $this->option('date')) {
                SystemSetting::set($last, $date);
            }
            $this->info("{$branch->name} {$date}: ".($notice ? "sent to {$readers->count()}" : 'closed, nothing to tell'));
        }

        return self::SUCCESS;
    }
}
