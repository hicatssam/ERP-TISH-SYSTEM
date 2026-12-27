<?php

namespace App\Http\Controllers\Restaurant;

use App\Http\Controllers\Controller;
use App\Models\TishOrderFeedback;
use App\Services\Restaurant\OfferCampaigns;
use App\Services\Restaurant\OrderFeedback;
use App\Services\Restaurant\RestaurantContextService;
use Illuminate\Http\Request;

/** The manager's page of customers' opinions. */
final class OrderFeedbackController extends Controller
{
    public function __construct(
        private readonly RestaurantContextService $context,
        private readonly OrderFeedback $feedback,
    ) {
    }

    public function index(Request $request)
    {
        $location = $this->context->resolveLocation($request->user(), $request->integer('location_id') ?: null);
        $days = in_array($request->integer('days'), [7, 30, 90], true) ? $request->integer('days') : 30;
        $only = $request->query('show') === 'complaints' ? 'complaints' : 'all';
        $from = OfferCampaigns::now()->startOfDay()->subDays($days - 1);

        $opinions = TishOrderFeedback::query()->where('location_id', $location->id)->where('created_at', '>=', $from->utc())
            ->when($only === 'complaints', fn ($query) => $query->where('rating', '<=', OrderFeedback::COMPLAINT))
            ->with(['order:id,order_number,customer_id,location_id', 'order.customer:id,name,phone', 'order.items:id,order_id,product_name'])
            ->latest('id')->paginate(20)->withQueryString();

        return view('restaurant.menu.feedback', [
            'location' => $location, 'days' => $days, 'only' => $only, 'opinions' => $opinions,
            'report' => $this->feedback->report((int) $location->id, $from),
            'asks' => $this->feedback->asks((int) $location->id),
        ]);
    }

    public function update(Request $request)
    {
        $location = $this->context->resolveLocation($request->user(), $request->integer('location_id') ?: null);
        $on = (bool) $request->validate(['asks' => ['required', 'boolean']])['asks'];
        $this->feedback->setAsks((int) $location->id, $on);

        return redirect()->route('restaurant.menu.feedback.index', ['location_id' => $location->id])
            ->with('success', $on ? 'صار الزبون يُسأل بعد ساعة من استلام طلبه.' : 'توقف سؤال الزبائن بالإشعار.');
    }
}
