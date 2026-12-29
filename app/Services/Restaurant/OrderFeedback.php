<?php

namespace App\Services\Restaurant;

use App\Models\Order;
use App\Models\SystemSetting;
use App\Models\TishOrderFeedback;
use App\Models\TishPushSubscription;
use App\Notifications\WeakOrderFeedbackNotification;
use App\Services\Notifications\NotificationDispatcher;
use Carbon\CarbonImmutable;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Log;

/** Customers' opinions about the orders they received from the menu. */
final class OrderFeedback
{
    public const REASONS = ['taste' => 'الطعم', 'late' => 'التأخير', 'packaging' => 'التغليف', 'missing' => 'صنف ناقص أو خاطئ', 'service' => 'التعامل'];

    /** Up to this rating something went wrong; the reasons are asked for and counted. */
    public const COMPLAINT = 3;

    /** Up to this rating the manager is told at once. */
    public const WEAK = 2;

    private const OPEN_DAYS = 7;

    private const ASK_AFTER_MINUTES = 60;

    /** A late evening order is asked about the next morning, never later. */
    private const ASK_WITHIN_HOURS = 16;

    public function __construct(
        private readonly CustomerOrderStatusService $states,
        private readonly TishWebPushSender $sender,
    ) {
    }

    public static function reasonLabels(?array $reasons): array
    {
        return array_values(array_intersect_key(self::REASONS, array_flip($reasons ?? [])));
    }

    /** @return array{open: bool, rating: ?int} what the customer's pages need */
    public function for(Order $order): array
    {
        $rating = TishOrderFeedback::query()->where('order_id', $order->id)->value('rating');
        $received = $rating === null ? $this->receivedAt($order) : null;

        return [
            'open' => $received !== null && $received->greaterThan(now()->subDays(self::OPEN_DAYS)),
            'rating' => $rating === null ? null : (int) $rating,
        ];
    }

    private function receivedAt(Order $order): ?CarbonImmutable
    {
        $state = $this->states->resolveState($order);

        return $state['state'] === 'completed' ? CarbonImmutable::parse($state['event_at'] ?? $order->updated_at) : null;
    }

    /** The first answer counts; a second press of the button changes nothing. */
    public function save(Order $order, int $rating, array $reasons, ?string $note): TishOrderFeedback
    {
        $note = trim((string) $note);
        $feedback = TishOrderFeedback::query()->createOrFirst(['order_id' => $order->id], [
            'location_id' => $order->location_id,
            'rating' => $rating,
            'reasons' => $rating <= self::COMPLAINT ? array_values(array_intersect(array_keys(self::REASONS), $reasons)) : [],
            'note' => $note === '' ? null : $note,
        ]);

        if ($feedback->wasRecentlyCreated && $rating <= self::WEAK) {
            NotificationDispatcher::notifyLocationAndAdmins(
                locationId: (int) $order->location_id,
                notification: new WeakOrderFeedbackNotification($feedback->load('order.customer')),
                permissions: ['restaurant_menu.manage'],
            );
        }

        return $feedback;
    }

    public function asks(int $locationId): bool
    {
        return (bool) SystemSetting::get('tish_feedback_push_'.$locationId, false);
    }

    public function setAsks(int $locationId, bool $on): void
    {
        SystemSetting::set('tish_feedback_push_'.$locationId, $on ? '1' : '0');
    }

    /**
     * Asks about orders received an hour ago, on the phones that follow the order.
     * One question for each order, and one a day for each phone.
     */
    public function ask(): int
    {
        $now = OfferCampaigns::now();
        if ($now->format('H:i') < OfferCampaigns::FROM || $now->format('H:i') >= '22:00') {
            return 0;
        }

        $sent = 0;
        TishPushSubscription::query()
            ->whereNull('feedback_asked_at')
            ->where('created_at', '>=', now()->subDays(2))
            ->with('order.location')
            ->chunkById(100, function (Collection $phones) use (&$sent): void {
                foreach ($phones as $phone) {
                    $sent += $this->askPhone($phone) ? 1 : 0;
                }
            });

        return $sent;
    }

    private function askPhone(TishPushSubscription $phone): bool
    {
        $order = $phone->order;
        if ($order === null || ! $this->asks((int) $order->location_id) || ! $this->for($order)['open']) {
            return false;
        }

        $received = $this->receivedAt($order);
        if ($received->greaterThan(now()->subMinutes(self::ASK_AFTER_MINUTES)) || $received->lessThan(now()->subHours(self::ASK_WITHIN_HOURS))
            || TishPushSubscription::query()->where('endpoint_hash', $phone->endpoint_hash)->where('feedback_asked_at', '>', now()->subDay())->exists()) {
            return false;
        }

        // Claimed before it is sent, so nobody is asked twice about the same order.
        if (DB::table('tish_push_subscriptions')->where('id', $phone->id)->whereNull('feedback_asked_at')->update(['feedback_asked_at' => now()]) !== 1) {
            return false;
        }

        try {
            $code = $this->sender->deliver($phone->endpoint, $phone->p256dh, $phone->auth_secret, [
                'title' => 'كيف كان طلبك من تش؟',
                'body' => 'اضغط لتقييمه في ثوانٍ، ويصل رأيك إلى المدير مباشرة.',
                'url' => route('customer-menu.track', $order->public_token, false).'?rate=1',
                'tag' => 'tish-feedback-'.$order->id,
                'type' => 'feedback',
            ]);
        } catch (\Throwable $error) {
            Log::warning('TISH feedback push failed', ['subscription_id' => $phone->id, 'message' => $error->getMessage()]);

            return false;
        }

        if (in_array($code, [404, 410], true)) {
            $phone->delete();
        }

        return in_array($code, [200, 201, 202], true);
    }

    /** What the opinions of a period say. */
    public function report(int $locationId, CarbonImmutable $from): array
    {
        $rows = TishOrderFeedback::query()->where('location_id', $locationId)->where('created_at', '>=', $from->utc())->get(['order_id', 'rating', 'reasons']);
        $complaints = $rows->where('rating', '<=', self::COMPLAINT);
        $reasons = $complaints->flatMap(fn (TishOrderFeedback $row): array => $row->reasons ?? [])->countBy();

        $dishes = DB::table('tish_order_feedback as f')->join('order_items as i', 'i.order_id', '=', 'f.order_id')
            ->where('f.location_id', $locationId)->where('f.created_at', '>=', $from->utc()->toDateTimeString())
            ->groupBy('i.product_id', 'i.product_name')
            ->selectRaw('i.product_name as name, count(distinct f.order_id) as orders, count(distinct case when f.rating <= ? then f.order_id end) as complaints', [self::COMPLAINT])
            ->get()->where('complaints', '>', 0)->sortByDesc('complaints')->take(8)->values();

        return [
            'count' => $rows->count(),
            'average' => $rows->isEmpty() ? null : round((float) $rows->avg('rating'), 1),
            'complaints' => $complaints->count(),
            'stars' => collect([5, 4, 3, 2, 1])->mapWithKeys(fn (int $star): array => [$star => $rows->where('rating', $star)->count()])->all(),
            'reasons' => collect(self::REASONS)->map(fn (string $label, string $key): array => ['label' => $label, 'count' => (int) ($reasons[$key] ?? 0)])
                ->where('count', '>', 0)->sortByDesc('count')->values(),
            'dishes' => $dishes,
        ];
    }
}
