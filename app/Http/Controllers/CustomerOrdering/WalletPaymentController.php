<?php

namespace App\Http\Controllers\CustomerOrdering;

use App\Http\Controllers\Concerns\ResolvesCustomerMenuBranding;
use App\Http\Controllers\Controller;
use App\Models\Order;
use App\Services\Payments\Wallet\CustomerWalletPayment;
use App\Support\CustomerMenuLanguage;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\View\View;

/** The page where a customer pays an order from a wallet. The order's private token opens it. */
class WalletPaymentController extends Controller
{
    use ResolvesCustomerMenuBranding;

    public function __construct(private readonly CustomerWalletPayment $wallet)
    {
    }

    public function show(string $token): View|RedirectResponse
    {
        $order = $this->order($token);
        $state = $this->wallet->state($order);
        if ($state['step'] === 'closed') {
            return redirect()->route('customer-menu.track', $token);
        }
        $method = \App\Models\PaymentMethod::query()->withTrashed()->find((int) data_get($order->public_order_meta, 'wallet_method_id'));

        return view('customer-menu.wallet-pay', [
            'order' => $order,
            'location' => $order->location,
            'state' => $state,
            'methodName' => CustomerMenuLanguage::name($method?->name, $method?->name_ar),
            'methodLogo' => $this->assetFromPath($method?->logo_path) ?? $this->assetFromPath($method?->logo),
            'branding' => $this->branding($order->location),
            'theme' => $this->theme(),
        ]);
    }

    public function status(string $token): JsonResponse
    {
        return $this->answer($this->wallet->state($this->order($token)));
    }

    public function sendCode(Request $request, string $token): JsonResponse
    {
        $phone = $request->validate(['phone' => ['required', 'string', 'max:25']])['phone'];

        return $this->answer($this->wallet->sendCode($this->order($token), $phone));
    }

    public function charge(Request $request, string $token): JsonResponse
    {
        $data = $request->validate([
            'attempt' => ['required', 'uuid'],
            'code' => ['required', 'string', 'regex:/\A[0-9]{4,8}\z/'],
        ]);

        return $this->answer($this->wallet->charge($this->order($token), $data['attempt'], $data['code']));
    }

    public function payOnPickup(string $token): JsonResponse
    {
        $order = $this->order($token);

        return $this->answer(['changed' => $this->wallet->payOnPickup($order)] + $this->wallet->state($order));
    }

    private function answer(array $state): JsonResponse
    {
        return response()->json($state)->header('Cache-Control', 'no-store, private');
    }

    private function order(string $token): Order
    {
        return Order::query()->where('order_source', 'customer_menu')->where('public_token', $token)->with('location')->firstOrFail();
    }
}
