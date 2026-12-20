<?php

namespace App\Http\Controllers\Restaurant;

use App\Http\Controllers\Controller;
use App\Models\Customer;
use App\Models\Order;
use App\Models\RestaurantTableSession;
use App\Services\Restaurant\RestaurantContextService;
use App\Services\Restaurant\TishTableCreditApprovalService;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Gate;

final class TishTableSettlementController extends Controller
{
    // TISH-TABLE-SETTLEMENT-UI-V510570

    public static function allowed($actor): bool
    {
        return $actor
            && $actor->isAdmin()
            && $actor->can('restaurant_pos.use')
            && $actor->can('customers.view')
            && $actor->can('restaurant_tables.close_session');
    }

    public static function enabled(): bool
    {
        return (bool) config(
            'tish_table_settlement.enabled', false
        ) && (bool) config(
            'tish_table_settlement.approval_enabled', false
        );
    }

    private function context(
        Request $request,
        Order $order
    ): array {

        abort_unless(self::enabled(),404);
        abort_unless(self::allowed($request->user()),403);

        $location = app(RestaurantContextService::class)
            ->resolveLocation(
                $request->user(),
                $request->integer('location_id') ?: null
            );

        abort_unless(
            (int)$order->location_id === (int)$location->id
            && Gate::forUser($request->user())
                ->allows('view',$order),
            403
        );

        abort_unless(
            $order->order_source === 'restaurant_pos'
            && $order->isRestaurantOrder()
            && $order->statusValue() === 'completed'
            && $order->restaurant_table_id
            && $order->restaurant_table_session_id,
            409
        );

        $session = RestaurantTableSession::query()
            ->whereKey($order->restaurant_table_session_id)
            ->where('location_id',$location->id)
            ->where(
                'restaurant_table_id',
                $order->restaurant_table_id
            )
            ->where('status','open')
            ->whereNull('restaurant_dining_group_id')
            ->firstOrFail();

        return [$location,$session];
    }

    public function show(
        Request $request,
        Order $order
    ) {
        [$location,$session] = $this->context(
            $request,$order
        );

        $order->loadMissing('invoice');

        abort_unless(
            $order->customer_id === null
            && $order->invoice
            && $order->invoice->isActive()
            && $order->invoice->customer_id === null
            && $order->getRawOriginal('payment_arrangement')
                === 'pay_on_pickup'
            && (float)$order->invoice->paid_amount === 0.0
            && (float)$order->invoice->remaining_amount > 0,
            409
        );

        $request->validate([
            'q'=>['nullable','string','max:100'],
        ]);

        $q = trim((string)$request->input('q',''));

        $customers = Customer::query()
            ->accessibleBy($request->user())
            ->availableAt((int)$location->id)
            ->where('allow_credit',true)
            ->when($q !== '',function($query) use ($q){

                $pattern = '%'.str_replace(
                    ['!','%','_'],
                    ['!!','!%','!_'],
                    $q
                ).'%';

                $query->where(function($fields) use ($pattern){
                    $fields
                        ->whereRaw(
                            "name LIKE ? ESCAPE '!'",
                            [$pattern]
                        )
                        ->orWhereRaw(
                            "phone LIKE ? ESCAPE '!'",
                            [$pattern]
                        );
                });
            })
            ->orderBy('name')
            ->limit(100)
            ->get();

        return view(
            'restaurant.table-settlement-v510570',
            compact(
                'order','location',
                'session','customers','q'
            )
        )->with(
            'expectedCents',
            (int)round(
                (float)$order->invoice->remaining_amount * 100
            )
        );
    }

    public function store(
        Request $request,
        Order $order
    ) {
        [$location,$session] = $this->context(
            $request,$order
        );

        $data = $request->validate([
            'customer_id'=>['required','integer','min:1'],
            'expected_cents'=>['required','integer','min:1'],
            'expected_session_id'=>['required','integer','min:1'],
            'reason'=>['required','string','min:8','max:300'],
            'consent_confirmed'=>['required','accepted'],
        ]);

        abort_unless(
            (int)$data['expected_session_id']
                === (int)$session->id,
            409
        );

        app(TishTableCreditApprovalService::class)->approve(
            $request->user(),
            (int)$location->id,
            (int)$session->restaurant_table_id,
            (int)$session->id,
            (int)$order->id,
            (int)$data['customer_id'],
            (int)$data['expected_cents'],
            $data['reason']
        );

        return redirect('/restaurant/pos?location_id='.$location->id)
            ->with(
                'success',
                'تم اعتماد الذمة على حساب العميل دون تسجيل دفعة.'
            );
    }
}
