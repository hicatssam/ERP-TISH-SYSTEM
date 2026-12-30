<?php

namespace App\Http\Controllers\Restaurant;

use App\Http\Controllers\Controller;
use App\Models\Order;
use App\Models\SalesChannel;
use App\Models\User;
use App\Services\Restaurant\PaidInvoiceCorrectionService;
use App\Services\SalesChannels\SalesChannelAccountService;
use App\Support\PosInvoiceAccess;
use App\Support\TishCashierMode;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Validation\Rule;

/** Puts an order on the sales channel it really came through; whoever corrects invoices may do it. */
final class OrderSalesChannelController extends Controller
{
    public static function offers(Order $order, ?User $actor): bool
    {
        return PaidInvoiceCorrectionService::allows($actor)
            && ($actor->isAdmin() || (int) ($actor->primaryLocation()?->id ?? 0) === (int) $order->location_id)
            && (! TishCashierMode::applies($actor) || PosInvoiceAccess::allows($actor, $order))
            && $order->isRestaurantOrder() && $order->salesChannel !== null
            && $order->statusValue() !== 'cancelled' && (bool) $order->invoice?->isActive();
    }

    public function __invoke(Request $request, Order $order, SalesChannelAccountService $accounts): RedirectResponse
    {
        abort_unless(self::offers($order, $request->user()), 403);
        $data = $request->validate([
            'sales_channel_id' => ['required', 'integer', Rule::in(SalesChannel::forPos()->modelKeys())],
            'sales_channel_reference' => ['nullable', 'string', 'max:60'],
            'reason' => ['required', 'string', 'min:5', 'max:300'],
        ]);
        $accounts->moveOrder($order, SalesChannel::query()->findOrFail($data['sales_channel_id']),
            $data['sales_channel_reference'] ?? null, $data['reason'], $request->user());

        return redirect()->back()->with('success', 'تم تغيير قناة الطلب.');
    }
}
