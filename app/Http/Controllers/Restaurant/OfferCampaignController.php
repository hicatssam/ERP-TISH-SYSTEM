<?php

namespace App\Http\Controllers\Restaurant;

use App\Http\Controllers\Controller;
use App\Models\Location;
use App\Models\TishMealPushSubscription;
use App\Models\TishOfferCampaign;
use App\Services\Restaurant\OfferCampaigns;
use App\Services\Restaurant\RestaurantContextService;
use App\Services\Restaurant\TishWebPushSender;
use Illuminate\Http\Request;
use Illuminate\Validation\Rule;

/** The offers part of the customers' notifications page. */
final class OfferCampaignController extends Controller
{
    public function __construct(
        private readonly RestaurantContextService $context,
        private readonly OfferCampaigns $offers,
    ) {
    }

    public function store(Request $request)
    {
        $location = $this->location($request);
        $data = $request->validate([
            'title_ar' => ['required', 'string', 'max:60'],
            'body_ar' => ['required', 'string', 'max:160'],
            'title_en' => ['nullable', 'required_with:body_en', 'string', 'max:60'],
            'body_en' => ['nullable', 'required_with:title_en', 'string', 'max:160'],
            'product_id' => ['nullable', 'integer', Rule::exists('restaurant_menu_items', 'product_id')->where('location_id', $location->id)],
            'image' => ['nullable', 'image', 'mimes:jpg,jpeg,png,webp', 'max:8192'],
            'when' => ['required', 'in:now,later,weekly'],
            'send_at' => ['required_if:when,later', 'nullable', 'date'],
            'weekday' => ['required_if:when,weekly', 'nullable', 'integer', 'between:1,7'],
            'send_time' => ['required_if:when,weekly', 'nullable', 'date_format:H:i'],
            'ends_on' => ['nullable', 'date'],
        ], [], [
            'title_ar' => 'عنوان العرض', 'body_ar' => 'نص العرض', 'title_en' => 'العنوان بالإنجليزي', 'body_en' => 'النص بالإنجليزي',
            'product_id' => 'الصنف', 'image' => 'الصورة', 'when' => 'موعد الإرسال', 'send_at' => 'الموعد', 'weekday' => 'اليوم',
            'send_time' => 'الساعة', 'ends_on' => 'آخر يوم',
        ]);

        $offer = $this->offers->create($location, $request->user(), $data, $request->file('image'));

        return $this->back($location, match ($data['when']) {
            'now' => 'تم. يبدأ إرسال العرض خلال دقيقة.',
            'later' => 'تم حفظ العرض، ويُرسل تلقائيًا في موعده.',
            default => 'تم حفظ العرض، ويُرسل تلقائيًا كل '.OfferCampaigns::DAYS[$offer->weekday].' الساعة '.$offer->send_time.'.',
        });
    }

    public function update(Request $request, TishOfferCampaign $offer)
    {
        $location = $this->location($request);
        abort_unless((int) $offer->location_id === (int) $location->id, 404);
        $action = $request->validate(['action' => ['required', 'in:pause,resume,cancel']])['action'];
        abort_unless(in_array($offer->status, ['active', 'paused'], true), 409, 'هذا العرض انتهى.');

        match ($action) {
            'pause' => $offer->update(['status' => 'paused']),
            'resume' => $this->offers->resume($offer),
            'cancel' => $offer->update(['status' => 'cancelled']),
        };

        return $this->back($location, ['pause' => 'توقف العرض مؤقتًا.', 'resume' => 'عاد العرض إلى العمل.', 'cancel' => 'أُلغي العرض ولن يُرسل.'][$action]);
    }

    /** Sends one offer to the phone the manager is holding, and to no customer. */
    public function test(Request $request, TishOfferCampaign $offer, TishWebPushSender $sender)
    {
        $location = $this->location($request);
        abort_unless((int) $offer->location_id === (int) $location->id, 404);
        $data = $request->validate(['endpoint' => ['required', 'url', 'max:2048'], 'auth' => ['required', 'string', 'max:100']]);

        $phone = TishMealPushSubscription::query()->where('location_id', $location->id)->where('is_active', true)
            ->where('endpoint_hash', hash('sha256', $data['endpoint']))->first();

        if (! $sender->available() || $phone === null || ! hash_equals($phone->auth_secret, $data['auth'])) {
            return response()->json(['message' => 'افتح المنيو من هذا الجهاز وفعّل الإشعارات، ثم جرّب من جديد.'], 422);
        }

        return $this->offers->test($offer, $phone)
            ? response()->json(['message' => 'أُرسل إلى هذا الجهاز فقط.'])
            : response()->json(['message' => 'لم يقبل مزود الإشعارات الإرسال. جرّب بعد قليل.'], 502);
    }

    private function location(Request $request): Location
    {
        return $this->context->resolveLocation($request->user(), $request->integer('location_id') ?: null);
    }

    private function back(Location $location, string $message)
    {
        return redirect()->to(route('restaurant.menu.notifications.index', ['location_id' => $location->id]).'#offers')->with('success', $message);
    }
}
