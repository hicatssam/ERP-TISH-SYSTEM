<?php

namespace App\Http\Controllers\Restaurant;

use App\Http\Controllers\Controller;
use App\Models\Order;
use App\Models\SalesChannel;
use App\Models\User;
use App\Services\Restaurant\PaidInvoiceCorrectionService;
use App\Services\Restaurant\PosUnifiedEditService;
use App\Services\SalesChannels\SalesChannelAccountService;
use App\Support\PosInvoiceAccess;
use App\Support\TishCashierMode;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\JsonResponse;
use Illuminate\Support\Facades\DB;
use Illuminate\Http\Request;
use Illuminate\Validation\Rule;
use Illuminate\Validation\ValidationException;

/** Classifies unpaid POS orders; correction of paid invoices retains the manager permission. */
final class OrderSalesChannelController extends Controller
{
    public static function offers(Order $order, ?User $actor): bool
    {
        return $actor !== null
            && (PaidInvoiceCorrectionService::allows($actor)
                || self::offersUnpaid($order, $actor))
            && ($actor->isAdmin() || (int) ($actor->primaryLocation()?->id ?? 0) === (int) $order->location_id)
            && (! TishCashierMode::applies($actor) || PosInvoiceAccess::allows($actor, $order))
            && $order->isRestaurantOrder() && $order->salesChannel !== null
            && $order->statusValue() !== 'cancelled' && (bool) $order->invoice?->isActive();
    }

    // Cashiers may classify an unpaid editable POS order, not correct a paid invoice.
    private static function offersUnpaid(Order $order, User $actor): bool
    {
        return $actor->can('restaurant_pos.use')
            && $actor->can('orders.create')
            && PosUnifiedEditService::opensInCart($order, $actor)
            && !$order->invoice->customerPaymentAllocations()->exists();
    }

    public function __invoke(Request $request, Order $order, SalesChannelAccountService $accounts): RedirectResponse|JsonResponse
    {
        abort_unless(self::offers($order, $request->user()), 403);
        $data = $request->validate([
            'sales_channel_id' => ['required', 'integer', Rule::in(SalesChannel::forPos()->modelKeys())],
            'sales_channel_reference' => ['nullable', 'string', 'max:60'],
            'reason' => ['required', 'string', 'min:5', 'max:300'],
            'expected_channel_id' => ['nullable', 'integer'],
            'expected_channel_reference' => ['nullable', 'string', 'max:60'],
        ]);
        DB::transaction(function () use ($order, $data, $request, $accounts): void {
            $locked = Order::query()->lockForUpdate()->findOrFail($order->id);
            $invoice = $locked->invoice()->lockForUpdate()->first();
            $locked->setRelation('invoice', $invoice);
            abort_unless(self::offers($locked, $request->user()), 403);
            if (isset($data['expected_channel_id'])
                && ((int) $locked->sales_channel_id !== (int) $data['expected_channel_id']
                    || (string) $locked->sales_channel_reference !== (string) ($data['expected_channel_reference'] ?? ''))) {
                throw ValidationException::withMessages(['sales_channel_id' => 'تغيرت قناة الطلب. أعد فتح الطلب أولاً.']);
            }
            $accounts->moveOrder($locked, SalesChannel::query()->findOrFail($data['sales_channel_id']),
                $data['sales_channel_reference'] ?? null, $data['reason'], $request->user());
        }, 3);

        if ($request->expectsJson()) {
            return response()->json(['ok' => true, 'order_id' => (int) $order->id]);
        }

        return redirect()->back()->with('success', 'تم تغيير قناة الطلب.');
    }
}
