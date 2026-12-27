<?php

namespace App\Services\Restaurant;

use App\Models\Location;
use App\Models\Product;
use App\Models\TishMealPushSubscription;
use App\Models\TishOfferCampaign;
use App\Models\TishOfferDelivery;
use App\Models\TishOfferRun;
use App\Models\User;
use App\Support\PublicImageUrl;
use Carbon\CarbonImmutable;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Str;
use Illuminate\Validation\ValidationException;

/**
 * Offers sent to customers' phones.
 *
 * Nobody receives an offer without having agreed to offers, more than twice in
 * seven days, at night, or on a day the restaurant is closed. The same rules are
 * applied when the offer is written, so the manager is told, and again when it is
 * sent.
 */
final class OfferCampaigns
{
    public const ZONE = 'Asia/Gaza';

    public const FROM = '10:00';

    public const UNTIL = '21:00';

    public const PER_WEEK = 2;

    /** An offer the server could not start within this time is not sent late. */
    private const GRACE_MINUTES = 60;

    public const DAYS = [6 => 'السبت', 7 => 'الأحد', 1 => 'الاثنين', 2 => 'الثلاثاء', 3 => 'الأربعاء', 4 => 'الخميس', 5 => 'الجمعة'];

    public function __construct(
        private readonly TishWebPushSender $sender,
        private readonly MealScheduleService $schedule,
    ) {
    }

    public static function now(): CarbonImmutable
    {
        return CarbonImmutable::now(self::ZONE);
    }

    /** Phones that agreed to receive this branch's offers. */
    public function audience(int $locationId): Builder
    {
        return TishMealPushSubscription::query()
            ->where('location_id', $locationId)
            ->where('is_active', true)
            ->whereNull('unsubscribed_at')
            ->whereNotNull('offers_consented_at');
    }

    public function create(Location $location, User $user, array $data, ?UploadedFile $photo): TishOfferCampaign
    {
        $campaign = new TishOfferCampaign([
            'location_id' => $location->id,
            'created_by' => $user->id,
            'product_id' => $data['product_id'] ?? null,
            'title_ar' => $data['title_ar'],
            'body_ar' => $data['body_ar'],
            'title_en' => $data['title_en'] ?? null,
            'body_en' => $data['body_en'] ?? null,
            'status' => 'active',
        ]);

        if ($data['when'] === 'weekly') {
            $campaign->fill([
                'schedule' => 'weekly',
                'weekday' => (int) $data['weekday'],
                'send_time' => $data['send_time'],
                'ends_on' => $data['ends_on'] ?? null,
            ]);
        } else {
            $at = $data['when'] === 'now' ? self::now() : CarbonImmutable::parse($data['send_at'], self::ZONE);
            $campaign->fill(['schedule' => 'once', 'send_at' => $at->utc()]);
        }

        $this->refuse($campaign, $data['when'] === 'now');
        $campaign->image = $this->photo($photo, $campaign->product);
        $campaign->save();

        return $campaign;
    }

    public function resume(TishOfferCampaign $campaign): void
    {
        $this->refuse($campaign, false);
        $campaign->update(['status' => 'active']);
    }

    /** Stops here, before anything is saved, when a rule would be broken. */
    private function refuse(TishOfferCampaign $campaign, bool $now): void
    {
        $times = $this->upcoming($campaign, self::now()->subMinute(), 2);
        $field = $campaign->schedule === 'weekly' ? 'weekday' : ($now ? 'when' : 'send_at');

        if ($times === []) {
            throw ValidationException::withMessages([$field => 'هذا الموعد مضى. اختر موعدًا قادمًا.']);
        }

        if (! $this->daytime($times[0])) {
            throw ValidationException::withMessages([$campaign->schedule === 'weekly' ? 'send_time' : $field => $now
                ? 'الآن خارج ساعات الإرسال (من 10 صباحًا حتى 9 مساءً). اختر «بموعد محدد».'
                : 'وقت الإرسال يجب أن يكون بين 10 صباحًا و9 مساءً حتى لا نزعج الزبائن.']);
        }

        if ($this->closedOn((int) $campaign->location_id, $times[0])) {
            throw ValidationException::withMessages([$field => 'المطعم مغلق يوم '.self::DAYS[$times[0]->dayOfWeekIso].'. اختر يومًا آخر.']);
        }

        if ($this->tooMany($campaign, $times)) {
            throw ValidationException::withMessages([$field => 'الحد '.self::PER_WEEK.' عروض خلال 7 أيام، ومع هذا العرض يصل الزبون أكثر. أوقف عرضًا آخر أو اختر موعدًا أبعد.']);
        }
    }

    /** @return array<int, CarbonImmutable> the offer's next times, in restaurant time */
    public function upcoming(TishOfferCampaign $campaign, CarbonImmutable $after, int $limit = 1): array
    {
        if ($campaign->schedule === 'once') {
            $at = $campaign->send_at?->setTimezone(self::ZONE);

            return $at !== null && $at > $after ? [$at] : [];
        }

        $times = [];
        $day = $after->setTimezone(self::ZONE)->startOfDay();
        for ($i = 0; $i < 7 * $limit + 7 && count($times) < $limit; $i++, $day = $day->addDay()) {
            $at = $day->setTimeFromTimeString((string) $campaign->send_time);
            if ($day->dayOfWeekIso === $campaign->weekday && $at > $after
                && ($campaign->ends_on === null || $day->toDateString() <= $campaign->ends_on->toDateString())) {
                $times[] = $at;
            }
        }

        return $times;
    }

    private function daytime(CarbonImmutable $at): bool
    {
        return $at->format('H:i') >= self::FROM && $at->format('H:i') < self::UNTIL;
    }

    private function closedOn(int $locationId, CarbonImmutable $at): bool
    {
        $windows = collect($this->schedule->snapshot($locationId, $at)['windows'])->where('enabled', true);

        return $windows->isNotEmpty() && $windows->every(fn (array $window): bool => ! $window['service_day']);
    }

    /** Would any seven days hold more offers than allowed, with this offer's times added? */
    private function tooMany(TishOfferCampaign $campaign, array $times): bool
    {
        $now = self::now();
        $dates = TishOfferRun::query()
            ->where('location_id', $campaign->location_id)
            ->whereDate('run_date', '>', $now->subDays(7)->toDateString())
            ->where(fn ($query) => $query->where('sent', '>', 0)->orWhere('status', 'sending'))
            ->pluck('run_date')->map(fn ($date): string => $date->toDateString());

        TishOfferCampaign::query()
            ->where('location_id', $campaign->location_id)->where('status', 'active')
            ->when($campaign->exists, fn ($query) => $query->whereKeyNot($campaign->id))
            ->get()
            ->each(function (TishOfferCampaign $other) use (&$dates, $now): void {
                foreach ($this->upcoming($other, $now, 3) as $at) {
                    $dates->push($at->toDateString());
                }
            });

        $new = array_map(fn (CarbonImmutable $at): string => $at->toDateString(), $times);
        $dates = $dates->concat($new);

        return $dates->contains(function (string $last) use ($dates, $new): bool {
            $first = CarbonImmutable::parse($last)->subDays(6)->toDateString();
            $inside = fn (string $date): bool => $date >= $first && $date <= $last;

            return collect($new)->contains($inside) && $dates->filter($inside)->count() > self::PER_WEEK;
        });
    }

    /**
     * Starts the offers that are due and sends for at most $seconds; the next
     * minute continues with the phones that are left.
     */
    public function dispatch(int $seconds = 45): int
    {
        $this->start();
        $stop = microtime(true) + $seconds;
        $sent = 0;

        foreach (TishOfferRun::query()->where('status', 'sending')->with('campaign.location', 'campaign.product')->orderBy('id')->get() as $run) {
            $sent += $this->continue($run, $stop);
        }

        return $sent;
    }

    private function start(): void
    {
        $now = self::now();

        foreach (TishOfferCampaign::query()->where('status', 'active')->orderBy('id')->get() as $campaign) {
            $due = $this->due($campaign, $now);

            if ($due !== null) {
                $reason = match (true) {
                    $due < $now->subMinutes(self::GRACE_MINUTES) => 'late',
                    ! $this->daytime($now) => 'night',
                    $this->closedOn((int) $campaign->location_id, $now) => 'closed',
                    $this->sentThisWeek((int) $campaign->location_id, $now) >= self::PER_WEEK => 'limit',
                    default => null,
                };

                // The unique day of each offer makes sure two servers or two minutes never start it twice.
                TishOfferRun::query()->insertOrIgnore([
                    'campaign_id' => $campaign->id, 'location_id' => $campaign->location_id,
                    'run_date' => $due->toDateString(), 'due_at' => $due->utc()->toDateTimeString(),
                    'status' => $reason === null ? 'sending' : 'skipped', 'reason' => $reason,
                    'created_at' => now(), 'updated_at' => now(),
                ]);
            }

            if ($campaign->schedule === 'once' ? $due !== null : $campaign->ends_on !== null && $campaign->ends_on->toDateString() < $now->toDateString()) {
                $campaign->update(['status' => 'finished']);
            }
        }
    }

    /** The time this offer should have started, when that time has come. */
    private function due(TishOfferCampaign $campaign, CarbonImmutable $now): ?CarbonImmutable
    {
        if ($campaign->schedule === 'once') {
            $at = $campaign->send_at->setTimezone(self::ZONE);

            return $at <= $now ? $at : null;
        }

        $at = $now->setTimeFromTimeString((string) $campaign->send_time);

        // Written or resumed after today's time: it starts next week.
        return $now->dayOfWeekIso === $campaign->weekday && $at <= $now && $campaign->updated_at <= $at
            && ($campaign->ends_on === null || $now->toDateString() <= $campaign->ends_on->toDateString())
            ? $at : null;
    }

    private function sentThisWeek(int $locationId, CarbonImmutable $now): int
    {
        return TishOfferRun::query()->where('location_id', $locationId)
            ->whereDate('run_date', '>', $now->subDays(7)->toDateString())
            ->where(fn ($query) => $query->where('sent', '>', 0)->orWhere('status', 'sending'))
            ->count();
    }

    private function continue(TishOfferRun $run, float $stop): int
    {
        $sent = 0;

        while (microtime(true) < $stop) {
            $campaign = $run->campaign->refresh();
            $phones = in_array($campaign->status, ['cancelled', 'paused'], true) || ! $this->daytime(self::now())
                ? collect()
                : $this->audience((int) $run->location_id)
                    ->whereNotIn('id', TishOfferDelivery::query()->where('run_id', $run->id)->select('subscription_id'))
                    ->orderBy('id')->limit(25)->get();

            if ($phones->isEmpty()) {
                $run->update(['status' => 'done']);
                break;
            }

            foreach ($phones as $phone) {
                $sent += $this->deliver($run, $campaign, $phone) ? 1 : 0;
                if (microtime(true) >= $stop) {
                    break;
                }
            }
        }

        $run->update([
            'targeted' => $run->deliveries()->count(),
            'sent' => $run->deliveries()->where('status', 'sent')->count(),
        ]);

        return $sent;
    }

    private function deliver(TishOfferRun $run, TishOfferCampaign $campaign, TishMealPushSubscription $phone): bool
    {
        $token = Str::random(40);

        // Claimed before it is sent: an uncertain answer is never followed by a second copy.
        if (! TishOfferDelivery::query()->insertOrIgnore([
            'run_id' => $run->id, 'subscription_id' => $phone->id, 'open_token' => $token,
            'status' => 'sending', 'created_at' => now(), 'updated_at' => now(),
        ])) {
            return false;
        }

        $code = $this->push($phone, $this->message($campaign, $phone->language, route('customer-menu.offer', $token, false)));
        $accepted = in_array($code, [200, 201, 202], true);
        TishOfferDelivery::query()->where('open_token', $token)
            ->update(['status' => $accepted ? 'sent' : 'failed', 'http_status' => $code]);

        return $accepted;
    }

    /** The offer as it looks, on the manager's own phone only. */
    public function test(TishOfferCampaign $campaign, TishMealPushSubscription $phone): bool
    {
        return in_array($this->push($phone, $this->message($campaign, $phone->language, $this->destination($campaign, false))), [200, 201, 202], true);
    }

    private function push(TishMealPushSubscription $phone, array $message): ?int
    {
        try {
            $code = $this->sender->deliver($phone->endpoint, $phone->p256dh, $phone->auth_secret, $message);
        } catch (\Throwable $error) {
            Log::warning('TISH offer push failed', ['subscription_id' => $phone->id, 'message' => $error->getMessage()]);

            return null;
        }

        if (in_array($code, [404, 410], true)) {
            $phone->update(['is_active' => false, 'unsubscribed_at' => now()]);
        }

        return $code;
    }

    private function message(TishOfferCampaign $campaign, string $language, string $url): array
    {
        $english = $language === 'en' && filled($campaign->title_en) && filled($campaign->body_en);

        return array_filter([
            'type' => 'offer',
            'title' => $english ? $campaign->title_en : $campaign->title_ar,
            'body' => $english ? $campaign->body_en : $campaign->body_ar,
            'url' => $url,
            'image' => PublicImageUrl::url($campaign->image),
            'tag' => 'tish-offer-'.$campaign->id,
        ]);
    }

    /** The offered item itself while customers can see it, or the menu. */
    public function destination(TishOfferCampaign $campaign, bool $absolute = true): string
    {
        $shown = $campaign->product_id !== null && $campaign->product?->is_active && $campaign->product->restaurantMenuItems()
            ->where('location_id', $campaign->location_id)->where('is_active', true)->where('show_in_qr', true)->exists();

        return $shown
            ? route('customer-menu.product.show', [$campaign->location->code, $campaign->product_id], $absolute)
            : route('customer-menu.show', $campaign->location->code, $absolute);
    }

    /** A copy light enough for a phone on a slow line; the original photo is not touched. */
    private function photo(?UploadedFile $upload, ?Product $product): ?string
    {
        $source = $upload?->getRealPath() ?: PublicImageUrl::localPath($product?->image);
        if (! $source) {
            return null;
        }

        $image = @imagecreatefromstring((string) file_get_contents($source));
        if ($image === false) {
            if ($upload === null) {
                return null;
            }
            throw ValidationException::withMessages(['image' => 'تعذر قراءة الصورة. جرّب صورة JPG أو PNG.']);
        }

        $turn = match ($upload && function_exists('exif_read_data') ? (@exif_read_data($source)['Orientation'] ?? 1) : 1) {
            3 => 180, 6 => -90, 8 => 90, default => 0,
        };
        if ($turn !== 0) {
            $image = imagerotate($image, $turn, 0);
        }

        $width = min(900, imagesx($image));
        $height = (int) max(1, round(imagesy($image) * $width / imagesx($image)));
        $copy = imagecreatetruecolor($width, $height);
        imagefill($copy, 0, 0, imagecolorallocate($copy, 255, 250, 242));
        imagecopyresampled($copy, $image, 0, 0, 0, 0, $width, $height, imagesx($image), imagesy($image));

        ob_start();
        imagejpeg($copy, null, 80);
        $path = 'menu-banners/offers/'.Str::uuid().'.jpg';
        Storage::disk('public')->put($path, (string) ob_get_clean());

        return $path;
    }

    /** What the manager sees: every offer with its next time and what its sendings brought. */
    public function board(int $locationId): Collection
    {
        return TishOfferCampaign::query()->where('location_id', $locationId)
            ->with(['product:id,name,name_ar', 'runs' => fn ($query) => $query->latest('id')
                ->withCount(['deliveries as opened' => fn ($deliveries) => $deliveries->whereNotNull('opened_at')])])
            ->latest('id')->limit(40)->get()
            ->each(function (TishOfferCampaign $campaign): void {
                $campaign->next = $campaign->status === 'active' ? ($this->upcoming($campaign, self::now())[0] ?? null) : null;
            })
            ->sortBy(fn (TishOfferCampaign $campaign): int => in_array($campaign->status, ['active', 'paused'], true) ? 0 : 1)->values();
    }
}
