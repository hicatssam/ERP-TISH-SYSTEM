<?php
namespace App\Http\Middleware;

use App\Support\TishCashierMode;
use Closure;
use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\Response;

final class EnsureTishCashierWorkspace
{
    public function handle(Request $request, Closure $next): Response
    {
        $user=$request->user();
        $name=(string)$request->route()?->getName();

        // A restored login page must never become a second entry point for an active cashier.
        if (in_array($name,['login','login.post'],true)) {
            if (TishCashierMode::applies($user)) {
                $response=redirect()->route($user->must_change_password ? 'auth.change-password' : 'restaurant.pos.index');
            } else {
                $response=$next($request);
            }
            $response->headers->set('Cache-Control','private, no-store, no-cache, must-revalidate, max-age=0');
            $response->headers->set('Pragma','no-cache');
            $response->headers->set('Expires','0');
            return $response;
        }
        if (!TishCashierMode::applies($user)) return $next($request);

        // TISH-POS-CANCEL-V50950
        if ($name === 'orders.cancel') {

            $order = $request->route()->parameter('order');

            if (!$order instanceof \App\Models\Order) {
                $order = \App\Models\Order::query()
                    ->findOrFail($order);
            }

            $locationId = $user->primaryLocation()?->id;

            abort_unless(
                $locationId !== null
                && $order->isRestaurantOrder()
                && (int)$locationId === (int)$order->location_id
                && $user->can('restaurant_pos.use')
                && $user->can('orders.cancel'),
                403
            );

            \Illuminate\Support\Facades\Gate::forUser($user)
                ->authorize('cancel',$order);

            abort_unless(
                in_array(
                    $order->statusValue(),
                    ['draft','confirmed'],
                    true
                ),
                422
            );

            if ($order->statusValue() === 'confirmed') {

                abort_unless(
                    in_array(
                        $request->input('stock_disposition'),
                        ['auto','restore','retain','waste','split'],
                        true
                    ),
                    422,
                    'حدد طريقة معالجة المخزون قبل الإلغاء.'
                );
            }
        }



        // TISH-POS-PARITY-V50921
        // Permit only branch-scoped restaurant orders.
        if (in_array($name, [
            'orders.show',
            'orders.edit',
            'orders.update',
            'orders.confirm',
            'orders.complete',
        ], true)) {

            $order = $request->route()->parameter('order');

            if (!$order instanceof \App\Models\Order) {

                $order = \App\Models\Order::query()
                    ->findOrFail($order);
            }

            $locationId = $user->primaryLocation()?->id;

            abort_unless(
                $locationId !== null
                && $order->isRestaurantOrder()
                && (int)$locationId === (int)$order->location_id,
                403
            );

            abort_unless(
                $user->can('restaurant_pos.use'),
                403
            );

            if ($name === 'orders.show') {

                \Illuminate\Support\Facades\Gate::forUser($user)
                    ->authorize('view', $order);

            } elseif (in_array($name, ['orders.confirm', 'orders.complete'], true)) {

                $action = $name === 'orders.confirm' ? 'confirm' : 'complete';

                \Illuminate\Support\Facades\Gate::forUser($user)
                    ->authorize($action, $order);

                // The same rule as the cashier screen: the money comes first.
                app(\App\Services\Orders\OrderService::class)
                    ->assertPaymentAllows($order, $action);

            } else {

                \Illuminate\Support\Facades\Gate::forUser($user)
                    ->authorize('update', $order);
            }
        }


        if (TishCashierMode::allows($name)) {
            $response=$next($request);
            if ($request->isMethod('GET') && str_contains((string)$response->headers->get('Content-Type'),'text/html')) {
                $response->headers->set('Cache-Control','private, no-store, max-age=0');
            }
            return $response;
        }
        if ($request->expectsJson() || !in_array($request->method(),['GET','HEAD'],true)) {
            abort(403,'هذا الحساب مخصص لنقطة البيع.');
        }
        return redirect()->route($user->must_change_password ? 'auth.change-password' : 'restaurant.pos.index')
            ->header('Cache-Control','private, no-store, max-age=0');
    }
}
