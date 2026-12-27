<?php

namespace App\Http\Controllers\Restaurant;

use App\Http\Controllers\Controller;
use App\Models\TishMealPushSubscription;
use App\Models\TishMealPushDelivery;
use App\Services\Restaurant\RestaurantContextService;
use App\Services\Restaurant\MealPushSettings;
use App\Services\Restaurant\MealScheduleService;
use Illuminate\Http\Request;

final class MealPushAdminController extends Controller
{
    public function __construct(
        private readonly RestaurantContextService $context,
        private readonly MealPushSettings $settings,
        private readonly MealScheduleService $schedule
    ) {}

    public function index(Request $request, \App\Services\Restaurant\OfferCampaigns $offers)
    {
        $location = $this->context->resolveLocation(
            $request->user(),
            $request->integer('location_id') ?: null
        );

        $settings = $this->settings->get($location->id);

        $windows = $this->schedule
            ->publicStatus($location->id)['windows'];

        $subscriptions = TishMealPushSubscription::query()
            ->where('location_id', $location->id);

        $deliveries = TishMealPushDelivery::query()
            ->whereIn(
                'subscription_id',
                (clone $subscriptions)->select('id')
            );

        $stats = [
            'subscribers' => (clone $subscriptions)
                ->where('is_active', true)->count(),
            'sent' => (clone $deliveries)
                ->where('status', 'sent')->count(),
            'failed' => (clone $deliveries)
                ->where('status', 'failed')->count(),
        ];

        $history = $deliveries->latest('id')->limit(50)->get();

        return view('restaurant.menu.notifications', compact(
            'location', 'settings', 'windows',
            'stats', 'history'
        ) + [
            'offers' => $offers->board((int) $location->id),
            'offerAudience' => $offers->audience((int) $location->id)->count(),
            'offerItems' => \App\Models\RestaurantMenuItem::query()
                ->where('location_id', $location->id)->where('is_active', true)->where('show_in_qr', true)
                ->with('product')->whereHas('product', fn ($query) => $query->where('is_active', true))
                ->orderByDesc('new_until')->orderBy('sort_order')->orderBy('id')->get()
                ->map(fn ($item): array => [
                    'id' => $item->product_id, 'name' => $item->displayName(), 'new' => $item->isNew(),
                    'image' => \App\Support\PublicImageUrl::url($item->product->image),
                ]),
        ]);
    }

    public function update(Request $request)
    {
        $location = $this->context->resolveLocation(
            $request->user(),
            $request->integer('location_id') ?: null
        );


        // TISH-CLOSURE-PUSH-V29127381
        if ($request->has('closure_notice')) {
            return $this->sendClosureNotice($request, $location);
        }

        $rules = [
            'enabled' => ['required','boolean'],
            'reminder_minutes' => [
                'required','integer','min:5','max:120'
            ],
        ];

        foreach (MealPushSettings::EVENTS as $event) {
            $rules["events.$event.enabled"] = [
                'required','boolean'
            ];

            foreach (['ar','en'] as $lang) {
                $rules["events.$event.title_$lang"] = [
                    'nullable','string','max:100'
                ];
                $rules["events.$event.body_$lang"] = [
                    'nullable','string','max:240'
                ];
            }
        }

        $data = $request->validate($rules);
        $data['enabled'] = (bool) $data['enabled'];

        foreach ($data['events'] as &$event) {
            $event['enabled'] = (bool) $event['enabled'];
        }

        unset($event);

        $this->settings->save($location->id, $data);

        return redirect()->route(
            'restaurant.menu.notifications.index',
            ['location_id' => $location->id]
        )->with('success', 'تم حفظ إعدادات الإشعارات.');
    }


    private function sendClosureNotice(Request $request, $location)
    {
        $data = $request->validate([
            'closure_notice' => [
                'required','in:today,friday'
            ],
            'confirm_send' => ['required','accepted'],
        ]);

        $sender = app(
            \App\Services\Restaurant\TishWebPushSender::class
        );

        if (!config('tish-meal-push.enabled') ||
            !$sender->available()) {
            return back()->withErrors([
                'closure_notice' =>
                    'خدمة إرسال الإشعارات غير مفعلة أو غير جاهزة.',
            ]);
        }

        $now = \Carbon\CarbonImmutable::now('Asia/Gaza');

        $date = $now->toDateString();

        $offset = (5 - (int) $now->format('N') + 7) % 7;

        $closure = $data['closure_notice'] === 'friday'
            ? $now->addDays($offset)
            : $now;

        $closureDate = $closure->toDateString();

        $query = TishMealPushSubscription::query()
            ->where('location_id', $location->id)
            ->where('is_active', true)
            ->whereNotNull('consented_at')
            ->whereNull('unsubscribed_at');

        $targeted = (clone $query)->count();

        // Keep synchronous sending bounded.
        // Larger audiences should use a queued campaign.
        if ($targeted > 50) {
            return back()->withErrors([
                'closure_notice' =>
                    'عدد المشتركين يتجاوز حد الإرسال المباشر.',
            ]);
        }

        $stats = [
            'accepted' => 0,
            'failed' => 0,
            'unknown' => 0,
            'skipped' => 0,
        ];

        foreach ($query->get() as $subscription) {
            $subscription->refresh();

            if (!$subscription->is_active ||
                !$subscription->consented_at ||
                $subscription->unsubscribed_at ||
                (int)$subscription->location_id !== (int)$location->id) {
                $stats['skipped']++;
                continue;
            }

            $key = [
                'subscription_id' => $subscription->id,
                'send_date' => $date,
                'closure_date' => $closureDate,
            ];

            $claimed = \Illuminate\Support\Facades\DB::table(
                'tish_closure_push_deliveries'
            )->insertOrIgnore(array_merge($key, [
                'location_id' => $location->id,
                'created_by' => $request->user()->id,
                'notice_type' => $data['closure_notice'],
                'status' => 'sending',
                'created_at' => now(),
                'updated_at' => now(),
            ]));

            if (!$claimed) {
                $stats['skipped']++;
                continue;
            }

            $en = $subscription->language === 'en';

            if ($data['closure_notice'] === 'friday') {
                $title = $en
                    ? 'Friday holiday at TISH'
                    : 'الجمعة عطلة TISH ❤️';

                $body = $en
                    ? 'We are closed on Friday '.$closure->format('d/m').
                      '. See you Saturday!'
                    : 'زبائن تش الغاليين، الجمعة '.$closure->format('d/m').
                      ' عطلتنا الأسبوعية. بنستناكم السبت!';
            } else {
                $title = $en
                    ? 'TISH is closed today'
                    : 'تنويه من تش ❤️';

                $body = $en
                    ? 'We are closed today. See you again soon!'
                    : 'زبائننا الغاليين، بنعتذر عن استقبال طلباتكم اليوم. بنشوفكم قريبًا!';
            }

            $delivery = \Illuminate\Support\Facades\DB::table(
                'tish_closure_push_deliveries'
            )->where($key);

            try {
                $code = $sender->deliver(
                    $subscription->endpoint,
                    $subscription->p256dh,
                    $subscription->auth_secret,
                    [
                        'title' => $title,
                        'body' => $body,
                        'url' => '/menu/'.rawurlencode($location->code),
                        'tag' => 'tish-closure-'.$location->id.
                            '-'.$date.'-'.$closureDate,
                        'type' => 'closure_notice',
                    ]
                );

                $accepted = in_array(
                    $code, [200,201,202], true
                );

                $delivery->update([
                    'status' => $accepted ? 'accepted' : 'failed',
                    'http_status' => $code,
                    'updated_at' => now(),
                ]);

                $stats[$accepted ? 'accepted' : 'failed']++;

                if (in_array($code,[404,410],true)) {
                    $subscription->update([
                        'is_active' => false,
                        'unsubscribed_at' => now(),
                    ]);
                }

            } catch (\Throwable $error) {
                // No automatic resend after an uncertain delivery.
                $delivery->update([
                    'status' => 'unknown',
                    'updated_at' => now(),
                ]);

                $stats['unknown']++;
            }
        }

        return redirect()->route(
            'restaurant.menu.notifications.index',
            ['location_id' => $location->id]
        )->with('success',
            'نتيجة الإرسال: استهدف '.$targeted.
            ' | قبلها مزود الإشعارات '.$stats['accepted'].
            ' | فشل '.$stats['failed'].
            ' | غير مؤكد '.$stats['unknown'].
            ' | تم التخطي '.$stats['skipped']
        );
    }

}
