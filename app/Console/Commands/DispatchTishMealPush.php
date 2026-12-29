<?php

namespace App\Console\Commands;

use App\Models\Location;
use App\Models\TishMealPushSubscription;
use App\Models\TishMealPushDelivery;
use App\Services\Restaurant\MealScheduleService;
use App\Services\Restaurant\TishWebPushSender;
use Carbon\CarbonImmutable;
use Illuminate\Console\Command;
use Illuminate\Support\Facades\DB;

class DispatchTishMealPush extends Command
{
    protected $signature = 'tish:dispatch-meal-push {--send}';

    protected $description =
        'Preview or dispatch scheduled TISH meal reminders';

    public function handle(
        MealScheduleService $schedule,
        TishWebPushSender $sender
    ): int {
        $send = (bool) $this->option('send');

        if ($send && !config('tish-meal-push.enabled')) {
            $this->warn('Meal notifications are disabled.');
            return self::SUCCESS;
        }

        if ($send && !$sender->available()) {
            $this->error('Web Push unavailable.');
            return self::FAILURE;
        }

        $now = CarbonImmutable::now('Asia/Gaza');

        $this->info('Gaza time: '.$now->toDateTimeString());
        $this->info($send ? 'SEND MODE' : 'PREVIEW MODE');

        $locations = Location::query()
            ->where('is_active', true)->get();

        foreach ($locations as $location) {
            if (!$location->isBranch()) continue;

            $pushSettings = app(
                \App\Services\Restaurant\MealPushSettings::class
            )->get($location->id);

            if ($send && !$pushSettings['enabled']) continue;


            $snapshot = $schedule->snapshot(
                (int) $location->id, $now
            );

            foreach ($snapshot['windows'] as $period => $window) {
                if (!$window['enabled'] ||
                    !$window['count'] ||
                    !$window['service_day']) {
                    continue;
                }

                $start = CarbonImmutable::createFromTimestampMs(
                    $window['starts_ms'], 'Asia/Gaza'
                );

                $end = CarbonImmutable::createFromTimestampMs(
                    $window['ends_ms'], 'Asia/Gaza'
                );

                $events = [
                    'opening' => $start,
                    'closing' => $end->subMinutes(
                        (int) $pushSettings['reminder_minutes']
                    ),
                ];

                foreach ($events as $event => $due) {

                    if (!$pushSettings['events'][$period.'_'.$event]['enabled']) {
                        continue;
                    }

                    if ($event === 'closing' && $due <= $start) {
                        continue;
                    }

                    $deadline = $due->addMinutes(
                        config('tish-meal-push.delivery_window_minutes', 5)
                    );

                    $eligible = $now >= $due
                        && $now < $deadline
                        && $now < $end;

                    $this->line(
                        $location->code.' | '.$period.' | '.
                        $event.' | '.$due->format('H:i').' | '.
                        ($eligible ? 'DUE' : 'WAIT')
                    );

                    if (!$send || !$eligible) continue;

                    TishMealPushSubscription::query()
                        ->where('location_id', $location->id)
                        ->where('is_active', true)
                        ->chunkById(100, function ($subscriptions)
                            use ($sender, $location, $period,
                                 $event, $due, $deadline, $end, $schedule) {

                            foreach ($subscriptions as $subscription) {
                                $current = CarbonImmutable::now('Asia/Gaza');

                                if ($current >= $deadline || $current >= $end) {
                                    break;
                                }

                                $fresh = $schedule->snapshot(
                                    (int) $location->id, $current
                                );

                                if (($fresh['windows'][$period]['state'] ?? null)
                                    !== 'open') {
                                    break;
                                }

                                $currentSettings = app(
                                    \App\Services\Restaurant\MealPushSettings::class
                                )->get($location->id);

                                if (!$currentSettings['enabled']
                                    || !$currentSettings['events'][$period.'_'.$event]['enabled']) {
                                    break;
                                }

                                $freshDue = $event === 'opening'
                                    ? (int) $fresh['windows'][$period]['starts_ms']
                                    : (int) $fresh['windows'][$period]['ends_ms']
                                        - (int) $currentSettings['reminder_minutes'] * 60000;

                                if ($freshDue !== $due->getTimestamp() * 1000
                                    || !$fresh['windows'][$period]['count']) {
                                    break;
                                }

                                $subscription->refresh();

                                if (!$subscription->is_active) continue;

                                $this->deliver(
                                    $sender, $subscription,
                                    $location, $period, $event,
                                    $due->toDateString()
                                );
                            }
                        });
                }
            }
        }

        return self::SUCCESS;
    }

    private function deliver(
        TishWebPushSender $sender,
        TishMealPushSubscription $subscription,
        Location $location,
        string $period,
        string $event,
        string $date
    ): void {
        $key = [
            'subscription_id' => $subscription->id,
            'service_date' => $date,
            'meal_period' => $period,
            'event_type' => $event,
        ];

        // Atomically claim the notification once.
        $claimed = DB::table('tish_meal_push_deliveries')
            ->insertOrIgnore(array_merge($key, [
                'status' => 'sending',
                'created_at' => now(),
                'updated_at' => now(),
            ]));

        if (!$claimed) return;

        $delivery = TishMealPushDelivery::query()
            ->where($key)->firstOrFail();

        try {
            [$title, $body] = $this->message(
                $period, $event, $subscription->language
            );

            $prefs = app(
                \App\Services\Restaurant\MealPushSettings::class
            )->get($location->id);

            $lang = $subscription->language === 'en' ? 'en' : 'ar';
            $eventSettings = $prefs['events'][$period.'_'.$event];

            if ($event === 'closing') {
                $minutes = (int) $prefs['reminder_minutes'];

                $body = $lang === 'en'
                    ? "Meal service ends soon. Order your TISH favorites."
                    : "اقترب وقت انتهاء الوجبة! اطلب وجبتك المفضلة الآن.";
            }

            $title = $eventSettings['title_'.$lang] ?: $title;
            $body = $eventSettings['body_'.$lang] ?: $body;

            $code = $sender->deliver(
                $subscription->endpoint,
                $subscription->p256dh,
                $subscription->auth_secret,
                [
                    'title' => $title,
                    'body' => $body,
                    'url' => '/menu/'.rawurlencode($location->code),
                    'tag' => 'tish-meal-'.$location->id.
                        '-'.$date.'-'.$period.'-'.$event,
                    'type' => 'meal_reminder',
                ]
            );

            $accepted = in_array($code, [200,201,202], true);

            $delivery->update([
                'status' => $accepted ? 'sent' : 'failed',
                'http_status' => $code,
                'sent_at' => $accepted ? now() : null,
            ]);

            if (in_array($code, [404,410], true)) {
                $subscription->update([
                    'is_active' => false,
                    'unsubscribed_at' => now(),
                ]);
            }

        } catch (\Throwable $error) {
            $delivery->update(['status' => 'failed']);

            $this->warn(
                'Delivery failed: '.$delivery->id
            );
        }
    }

    private function message(
        string $period,
        string $event,
        string $language
    ): array {
        $messages = [
            'breakfast_opening' => [
                'ar' => [
                    'صباحك أحلى مع تش ☀️',
                    'الفطور جاهز! ابدأ يومك مع ألذ أصناف TISH.',
                ],
                'en' => [
                    'Good morning from TISH!',
                    'Breakfast is ready. Start your day with TISH.',
                ],
            ],
            'breakfast_closing' => [
                'ar' => [
                    'ما زال هناك وقت للفطور معنا!',
                    'بقي نصف ساعة على انتهاء الفطور. اطلب وجبتك المفضلة الآن.',
                ],
                'en' => [
                    'Still time for breakfast!',
                    'Breakfast service ends in 30 minutes.',
                ],
            ],
            'lunch_opening' => [
                'ar' => [
                    'حان وقت الغداء 🍔',
                    'ماذا ترغب أن تأكل اليوم؟ وجبات تش جاهزة لطلباتكم.',
                ],
                'en' => [
                    'Lunch is served!',
                    'Your TISH favorites are ready to order.',
                ],
            ],
            'lunch_closing' => [
                'ar' => [
                    'اطلب وجبتك المفضلة قبل فوات الوقت!',
                    'بقي نصف ساعة على انتهاء الغداء. ننتظر طلبك!',
                ],
                'en' => [
                    'Last call for lunch!',
                    'Lunch service ends in 30 minutes.',
                ],
            ],
        ];

        return $messages[$period.'_'.$event][
            $language === 'en' ? 'en' : 'ar'
        ];
    }
}
