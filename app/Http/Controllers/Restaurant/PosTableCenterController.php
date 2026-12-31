<?php

namespace App\Http\Controllers\Restaurant;

use App\Http\Controllers\Controller;
use App\Models\RestaurantTable;
use App\Services\Restaurant\RestaurantContextService;
use App\Services\Restaurant\RestaurantTableService;
use App\Services\Restaurant\RestaurantTableAccountService;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;

final class PosTableCenterController extends Controller
{
    // TISH-TABLE-CENTER-V40.3.2

    public function __construct(
        private readonly RestaurantContextService $context,
        private readonly RestaurantTableAccountService $accounts,
        private readonly RestaurantTableService $tables,
    ) {
    }

    public function feed(Request $request)
    {
        $actor = $request->user();

        abort_unless(
            $actor && $actor->can('restaurant_pos.use'),
            403
        );

        $location = $this->context->resolveLocation(
            $actor,
            $request->integer('location_id') ?: null
        );



        // TISH-TABLE-BILL-V40361
        if ($request->boolean('compact_bill')) {
            return $this->compactBillV40361(
                $request,$location,$actor
            );
        }

        // TISH-SINGLE-TABLE-V40.3.4

        $filters = $request->validate([
            'table_id'=>['nullable','integer','min:1'],
            'with_items'=>['nullable','boolean'],
        ]);

        $tableId = isset($filters['table_id'])
            ? (int)$filters['table_id']
            : null;

        $includeItems = $tableId !== null
            && $request->boolean('with_items');

        $tables = RestaurantTable::query()
            ->forLocation($location->id)
            ->active()
            ->when(
                $tableId !== null,
                fn($q)=>$q->whereKey($tableId)
            )
            ->when(
                $includeItems,
                fn($q)=>$q->with([
                    'activeSession.orders.items.modifiers',
                    'activeSession.orders.items.kitchenTicketItems',
                ])
            )
            ->with([
                'activeSession.orders.invoice',
                'activeSession.orders.payments',
                'activeSession.orders.kitchenTickets',
                'activeSession.orders.creator',
                'activeSession.diningGroup',
            ])
            ->orderBy('sort_order')
            ->orderBy('id')
            ->get();

        $rows = $tables->map(function ($table) use (
            $actor,$location,$includeItems
        ) {
            $session = $table->activeSession;

            $account = $session
                ? $this->accounts->summary($session)
                : [
                    'rows'=>collect(),
                    'total_cents'=>0,
                    'paid_cents'=>0,
                    'outstanding_cents'=>0,
                    'requires_review'=>false,
                ];

            $openOrders = $session
                ? $session->orders->filter(function ($o): bool {
                    $status = $o->statusValue();
                    if (in_array($status, ['completed','cancelled'], true)) {
                        return false;
                    }
                    $tickets = $o->relationLoaded('kitchenTickets') ? $o->kitchenTickets : $o->kitchenTickets()->get();
                    if ($tickets->isEmpty()) {
                        return true;
                    }
                    return $tickets->contains(function ($ticket): bool {
                        $tStatus = $ticket->status instanceof \BackedEnum ? $ticket->status->value : (string) $ticket->status;
                        return ! in_array($tStatus, ['served','completed','cancelled'], true);
                    });
                })->count()
                : 0;

            $pending = $session
                ? $session->orders->contains(
                    fn($o)=>$o->payments->contains(
                        fn($p)=>$p->statusValue()
                            === 'pending_verification'
                    )
                )
                : false;

            $orders = collect($account['rows'])
                ->map(function ($row) use (
                    $actor,$location,$table,$includeItems
                ) {
                    $order = $row['order'];

                    $status = $order->statusValue();

                    $canView = $actor->can('view', $order);
                    $canAmend = (
                        $actor->isAdmin()
                        || (
                            $actor->checkPermissionTo(
                                'restaurant_orders.amend','web'
                            )
                            && $actor->checkPermissionTo(
                                'restaurant_orders.correct_delivery','web'
                            )
                            && (int)($actor->primaryLocation()?->id ?? 0)
                                === (int)$location->id
                        )
                    ) && in_array(
                        $status,
                        ['confirmed','completed'],
                        true
                    );

                    $canTransfer =
                        $order->order_source === 'restaurant_pos'
                        && in_array(
                            $status,
                            ['draft','confirmed'],
                            true
                        )
                        && (
                            $actor->isAdmin()
                            || (int)$order->created_by
                                === (int)$actor->id
                            || $actor->can('orders.update')
                        );

                    $canCollect =
                        $order->order_source === 'restaurant_pos'
                        && $actor->can('payments.record')
                        && (int)$row['outstanding_cents'] > 0;


                    // TISH-HOSPITALITY-FEED-V1

                    $arrangement = (string)
                        $order->getRawOriginal(
                            'payment_arrangement'
                        );

                    $canHospitality =
                        $includeItems
                        && $actor->can('view', $order)
                        && $actor->can('update', $order)
                        && $actor->can('orders.create')
                        && \App\Support\TishPosNegativeStock::order(
                            $order,
                            $actor
                        )
                        && $status === 'confirmed'
                        && $order->order_source === 'restaurant_pos'
                        && $order->restaurant_table_session_id
                        && $row['invoice']
                        && $row['invoice']->isActive()
                        && (int) $row['paid_cents'] === 0
                        && (int) $row['total_cents'] > 0
                        && $order->payments->isEmpty()
                        && !in_array(
                            $arrangement,
                            ['complimentary', 'on_account'],
                            true
                        );

                    $hasHospitalityItems = $includeItems
                        && $order->items->contains(
                            fn ($item) =>
                                (bool) $item->is_complimentary
                        );

                    $hospitalityPricingEligible =
                        $canHospitality
                        && $order->sales_channel_id
                        && (float) $order->discount_amount === 0.0
                        && (float) $order->channel_discount_amount === 0.0
                        && (float) $order->channel_commission_amount === 0.0
                        && (float) $order->tax_amount === 0.0
                        && (float) $order->delivery_fee === 0.0
                        && (float) $row['invoice']->discount_amount === 0.0
                        && (float) $row['invoice']->tax_amount === 0.0
                        && !$row['invoice']
                            ->customerPaymentAllocations()->exists();

                    $canAppendHospitality =
                        $hospitalityPricingEligible
                        && \App\Services\Restaurant\Hospitality\HospitalityPolicy::allows($actor, 'append_item');

                    $canConvertHospitalityItem =
                        $hospitalityPricingEligible
                        && \App\Services\Restaurant\Hospitality\HospitalityPolicy::allows($actor, 'convert_item');

                    $canConvertHospitalityOrder =
                        $hospitalityPricingEligible
                        && \App\Services\Restaurant\Hospitality\HospitalityPolicy::allows($actor, 'convert_order');

                    return [
                        'id'=>(int)$order->id,

                        // TISH-FAST-ACCOUNT-V40.3.3
                        'number'=>$order->order_number,

                        'invoice_number'=>
                            $row['invoice']?->invoice_number,

                        'status'=>$status,

                        'source'=>$order->order_source,

                        
                        // TISH-V128-CANCEL
                        'cancel_details_url'=>(
                            $includeItems
                            && $actor->can('view',$order)
                            && $actor->can('cancel',$order)
                            && $order->isRestaurantOrder()
                            && in_array($status,['draft','confirmed'],true)
                            && (int)$row['paid_cents'] === 0
                            && !$order->payments()->exists()
                        ) ? route('orders.show',$order) : null,

                        // TISH-HOSPITALITY-FEED-SAFETY-V1
                        'can_cancel_line'=>(
                            !$hasHospitalityItems
                            && $arrangement !== 'complimentary'
                            && $includeItems
                            && $actor->can('view',$order)
                            && $actor->can('cancel',$order)
                            && (
                                $actor->isAdmin()
                                || (
                                    $actor->checkPermissionTo(
                                        'restaurant_pos.kitchen.cancel_line', 'web'
                                    )
                                    && $actor->checkPermissionTo(
                                        'restaurant_pos.cancellation.restore', 'web'
                                    )
                                )
                            )
                            && $status==='confirmed'
                            && (int)$row['paid_cents'] === 0
                            && !$order->payments()->exists()
                        ),


                        'hospitality_url'=>
                            ($canAppendHospitality || $canConvertHospitalityItem || $canConvertHospitalityOrder)
                            ? route(
                                'restaurant.pos.orders.hospitality',
                                $order
                            )
                            : null,

                        'payment_arrangement'=>$arrangement,

                        'has_hospitality_items'=>
                            $hasHospitalityItems,

                        'can_append_hospitality'=>
                            $canAppendHospitality,

                        'can_convert_hospitality_item'=>
                            $canConvertHospitalityItem,

                        'can_convert_hospitality_order'=>
                            $canConvertHospitalityOrder,


                        'hospitality_cents'=>
                            $includeItems
                            && $actor->can('view', $order)
                            ? (
                                (int) round(
                                    $order->items
                                        ->where('is_complimentary', true)
                                        ->sum('discount_amount') * 100
                                )
                                + (
                                    $arrangement === 'complimentary'
                                    ? (int) round(
                                        (float) $order->discount_amount * 100
                                    )
                                    : 0
                                )
                            )
                            : null,

                        // The cashier opens this order in the cart itself.
                        'unified_edit_url'=>(
                            $includeItems
                            && (int)$row['paid_cents'] === 0
                            && \App\Services\Restaurant\PosUnifiedEditService::opensInCart($order,$actor)
                        ) ? route('restaurant.pos.orders.unified-edit.snapshot',$order) : null,

                        'append_url'=>(
                            !in_array(
                                $arrangement,
                                ['complimentary', 'on_account'],
                                true
                            )
                            && $includeItems
                            && $actor->can('update',$order)
                            && $actor->can('orders.create')
                            && $status==='confirmed'
                            && $order->order_source==='restaurant_pos'
                            && $row['invoice']
                            && $row['invoice']->isActive()
                            && \App\Support\TishPosNegativeStock::order($order,$actor)
                        )
                            ? route('restaurant.pos.orders.append-item',$order)
                            : null,

                        'items'=>$includeItems
                            && ($canView || $canAmend)
                            ? $order->items
                                ->filter(fn($item)=>(float)$item->quantity>0)
                                ->map(fn($item)=>[

                                    'order_item_id'=>(int) $item->id,

                                    'is_complimentary'=>
                                        (bool) $item->is_complimentary
                                        || $arrangement === 'complimentary',

                                    'gross_cents'=>(int) round(
                                        (float) $item->unit_price
                                        * (float) $item->quantity
                                        * 100
                                    ),

                                    'discount_cents'=>(int) round(
                                        (float) $item->discount_amount
                                        * 100
                                    ),

                                    'can_convert_hospitality'=>
                                        $canConvertHospitalityItem
                                        && !$item->is_complimentary
                                        && (float) $item->discount_amount === 0.0
                                        && (float) $item->line_total > 0
                                        && (int) round(
                                            (float) $item->line_total * 100
                                        ) < (int) $row['total_cents'],

                                    'product_id'=>$item->product_id === null ? null : (int)$item->product_id,
                                    'name'=>$item->product_name,
                                    'variant_name'=>$item->variant_name_snapshot,
                                    'modifiers'=>$item->modifiers
                                        ->pluck('modifier_name_snapshot')->filter()->values()->all(),
                                    // Only the selected table includes lines. A ticket may have
                                    // started even when an individual item still reads queued.
                                    'queued'=>$canView && $item->kitchenTicketItems->isNotEmpty()
                                        && $item->kitchenTicketItems->every(
                                            fn($line)=>$line->getRawOriginal('status') === 'queued'
                                                && $order->kitchenTickets->firstWhere(
                                                    'id', $line->kitchen_ticket_id
                                                )?->statusValue() === 'queued'
                                        ),
                                    'quantity'=>(float)$item->quantity,
                                    'total_cents'=>(int)round(
                                        (float)$item->line_total*100
                                    ),
                                ])->values()->all()
                            : null,

                        'total_cents'=>(int)$row['total_cents'],

                        'paid_cents'=>(int)$row['paid_cents'],

                        'due_cents'=>(int)$row['outstanding_cents'],
                        'approved_credit_cents'=>
                            (int)($row['approved_credit_cents'] ?? 0),
                        'unsettled_cents'=>
                            (int)($row['unsettled_cents']
                                ?? $row['outstanding_cents']),

                        // TISH-TABLE-SETTLEMENT-V510570

                        'settlement_url'=>
                            TishTableSettlementController::enabled()
                            && TishTableSettlementController::allowed($actor)
                            && $actor->can('view',$order)
                            && $order->order_source === 'restaurant_pos'
                            && $order->statusValue() === 'completed'
                            && $order->customer_id === null
                            && $order->getRawOriginal('payment_arrangement') === 'pay_on_pickup'
                            && $row['invoice']
                            && $row['invoice']->customer_id === null
                            && (int)$row['paid_cents'] === 0
                            && (int)$row['outstanding_cents'] > 0
                            ? route('restaurant.pos.tables.settlement.show',[
                                'order'=>$order->id,
                                'location_id'=>$location->id,
                            ])
                            : null,

                        
                        // TISH-V126-READONLY-METADATA
                        'cashier_name'=>$actor->can('view',$order)
                            ? $order->creator?->name
                            : null,

                        'kitchen_statuses'=>$canView
                            ? $order->kitchenTickets
                                ->pluck('status')
                                ->map(fn($status) =>
                                    $status instanceof \BackedEnum
                                        ? $status->value
                                        : (string)$status
                                )
                                ->unique()
                                ->values()
                            : [],

                        'return'=>$includeItems
                            ? \App\Services\Restaurant\TishOrderAmendmentService::returnOptions($order,$actor)
                            : null,

                        'details_url'=>$actor->can('view',$order)
                            ? route('orders.show',$order)
                            : null,

                        'amend_url'=>$canAmend
                            ? route('orders.delivery-correction',['order'=>$order,'section'=>'items'])
                            : null,

                        'collect_url'=>$canCollect
                            ? route(
                                'restaurant.pos.orders.collect-transfer',
                                $order
                            )
                            : null,

                        'transfer_url'=>$canTransfer
                            ? route(
                                'restaurant.pos.orders.transfer-table',
                                $order
                            )
                            : null,
                    ];
                })->values();

            $canClose =
                $session
                && $actor->can('restaurant_tables.close_session')
                && $openOrders === 0
                && (
                    (int)$account['outstanding_cents'] === 0
                    || (
                        app(
                            \App\Services\Restaurant\TishTableSettlementService::class
                        )->enabled()
                        && $session->restaurant_dining_group_id === null
                        && (int)($account['unsettled_cents']
                            ?? $account['outstanding_cents']) === 0
                    )
                )
                && !$account['requires_review']
                && !$pending;

            return [
                'id'=>(int)$table->id,

                'name'=>$table->displayName(),

                'number'=>(int)$table->sort_order,

                'capacity'=>(int)$table->capacity,

                'occupied'=>$session !== null,

                'session_id'=>$session?->id,

                'guests'=>$session?->guest_count ?? 0,

                'opened_at'=>$session?->opened_at?->toIso8601String(),

                'group_name'=>$session?->diningGroup?->name,

                'total_cents'=>(int)$account['total_cents'],

                'paid_cents'=>(int)$account['paid_cents'],

                'due_cents'=>(int)$account['outstanding_cents'],

                // TISH-TABLE-SETTLEMENT-V510568R2
                'settlement_enabled'=>app(
                    \App\Services\Restaurant\TishTableSettlementService::class
                )->enabled(),

                'approved_credit_cents'=>
                    (int)($account['approved_credit_cents'] ?? 0),

                'unsettled_cents'=>
                    (int)($account['unsettled_cents']
                        ?? $account['outstanding_cents']),

                'requires_review'=>(bool)$account['requires_review'],

                'pending_payment'=>$pending,

                'open_orders'=>$openOrders,

                'orders'=>$orders,

                'account_url'=>$session
                    ? route(
                        'restaurant.pos.tables.account',
                        [
                            'restaurantTable'=>$table,
                            'location_id'=>$location->id,
                        ]
                    )
                    : null,

                'close_url'=>$canClose
                    ? route(
                        'restaurant.pos.tables.center.close',
                        $table
                    )
                    : null,
            ];
        })->values();

        return response()->json([
            'location_id'=>(int)$location->id,
            'generated_at'=>now()->toIso8601String(),
            'tables'=>$rows,
        ])->header(
            'Cache-Control','private, no-store'
        );
    }


    private function compactBillV40361(
        Request $request,$location,$actor
    ) {
        \App\Support\PosPermissions::require(
            $actor,'invoice.print'
        );

        $data=$request->validate([
            'table_id'=>['required','integer','min:1'],
            'expected_session_id'=>['required','integer','min:1'],
            'width'=>['nullable','in:58,80'],
        ]);

        $paperWidth=(int)($data['width']??80);

        $table=RestaurantTable::query()
            ->forLocation($location->id)
            ->active()
            ->with([
                'activeSession.orders.invoice.items',
                'activeSession.orders.items.modifiers',
                'activeSession.orders.payments',
            ])
            ->findOrFail($data['table_id']);

        $session=$table->activeSession;

        if (!$session || (int)$session->id
            !==(int)$data['expected_session_id']) {
            throw ValidationException::withMessages([
                'table'=>'تغيرت جلسة الطاولة. حدّث البيانات.',
            ]);
        }

        $account=$this->accounts->summary($session);

        $cents=fn($n)=>(int)round((float)$n*100);


        // TISH-GROUPED-BILL-V4037

        $lines=[];
        $groups=[];

        $printedAt=now('Asia/Gaza');

        $displayTime=static function($date): string {

            if (!$date) return '—';

            $local=$date->copy()->timezone('Asia/Gaza');

            return $local->format('g:i A').' '.
                ($local->format('A')==='AM'
                    ?'صباحًا'
                    :'مساءً');
        };

        $subtotal=0;
        $discount=0;
        $tax=0;
        $pending=false;

        foreach ($account['rows'] as $row) {

            $order=$row['order'];
            $invoice=$row['invoice'];

            $canAmend=$actor->isAdmin() || (
                $actor->checkPermissionTo(
                    'restaurant_orders.amend','web'
                )
                && $actor->checkPermissionTo(
                    'restaurant_orders.correct_delivery','web'
                )
                && (int)($actor->primaryLocation()?->id??0)
                    ===(int)$location->id
                && in_array($order->statusValue(),
                    ['confirmed','completed'],true)
            );

            abort_unless(
                $actor->can('view',$order)||$canAmend,403
            );

            $source=$invoice?:$order;
            $groupLines=[];

            $subtotal+=$cents($source->subtotal);
            $discount+=$cents($source->discount_amount);
            $tax+=$cents($source->tax_amount);

            $pending=$pending||$order->payments->contains(
                fn($p)=>$p->statusValue()==='pending_verification'
            );

            foreach ($source->items as $item) {

                $quantity=(float)$item->quantity;

                if ($quantity<=0) continue;

                $original=$invoice
                    ?$order->items->firstWhere('id',$item->order_item_id)
                    :$item;

                $name=trim((string)(
                    $invoice
                    ?$item->description
                    :$item->product_name
                )) ?: 'صنف';

                $variant=trim((string)(
                    $original?->variant_name_snapshot??''
                ));

                $extras=[];

                if ($variant!==''&&!str_contains($name,$variant)) {
                    $extras[]=$variant;
                }

                $modifierKey=[];

                foreach ($original?->modifiers??[] as $modifier) {

                    $label=trim((string)$modifier->modifier_name_snapshot);
                    $n=(float)($modifier->quantity??1);

                    $modifierKey[]=[
                        $modifier->modifier_id,
                        $label,$n,
                        $modifier->unit_delta_snapshot??null,
                    ];

                    if ($label!=='' &&
                        (!str_contains($name,$label)||$n>1)) {
                        $extras[]=$label.($n>1?' × '.$n:'');
                    }
                }

                $unit=$cents($item->unit_price);
                $total=$cents($item->line_total);

                $mergeable=$cents($item->discount_amount??0)===0
                    && $cents($quantity*(float)$item->unit_price)===$total;

                $key=$mergeable
                    ?hash('sha256',json_encode([
                        $item->product_id,$name,$variant,
                        $original?->product_variant_id,
                        $modifierKey,$extras,$unit
                    ],JSON_THROW_ON_ERROR))
                    :'line-'.$order->id.'-'.$item->id;

                if (!isset($groupLines[$key])) {
                    $groupLines[$key]=[
                        'name'=>$name,'extras'=>$extras,
                        'qty'=>0,'unit'=>$unit,'total'=>0,
                    ];
                }

                $groupLines[$key]['qty']+=$quantity;
                $groupLines[$key]['total']+=$total;

            }

            $orderTime=$displayTime($order->created_at);

            if (
                $order->created_at
                && $order->created_at->copy()
                    ->timezone('Asia/Gaza')->toDateString()
                    !==$printedAt->toDateString()
            ) {

                $orderTime=
                    $order->created_at->copy()
                        ->timezone('Asia/Gaza')->format('d/m')
                    .' '.$orderTime;
            }

            $groups[]=[
                'id'=>(int)$order->id,
                'number'=>$order->order_number,
                'time'=>$orderTime,
                'created_ts'=>$order->created_at?->timestamp??0,
                'total'=>(int)$row['total_cents'],
                'lines'=>array_values($groupLines),
            ];

            $lines=array_merge(
                $lines,array_values($groupLines)
            );
        }

        usort($groups,static fn($a,$b)=>
            [$a['created_ts'],$a['id']]
            <=>
            [$b['created_ts'],$b['id']]
        );

        $bill=[
            'table'=>$table->displayName(),
            'issued_by'=>trim((string)$actor->employee?->full_name)
                ?: trim((string)$actor->username)
                ?: $actor->displayName(),
            'lines'=>array_values($lines),
            'groups'=>$groups,
            'subtotal'=>$subtotal,
            'discount'=>$discount,
            'tax'=>$tax,
            'total'=>(int)$account['total_cents'],
            'paid'=>(int)$account['paid_cents'],
            'due'=>(int)$account['outstanding_cents'],
            'review'=>(bool)$account['requires_review']||$pending,
            'date'=>$printedAt->format('d/m/Y')
                .' · '.$displayTime($printedAt),
        ];

        return response()->view(
            'restaurant.pos.partials.table-bill-v40361',
            compact('bill','paperWidth')
        )->header('Cache-Control','private, no-store');
    }

    public function close(
        Request $request,
        RestaurantTable $restaurantTable
    ) {
        $actor = $request->user();

        abort_unless(
            $actor
            && $actor->can('restaurant_pos.use')
            && $actor->can('restaurant_tables.close_session'),
            403
        );

        $location = $this->context->resolveLocation(
            $actor,
            $request->integer('location_id') ?: null
        );

        abort_unless(
            (int)$restaurantTable->location_id
                === (int)$location->id,
            403
        );

        $data = $request->validate([
            'expected_session_id'=>['required','integer','min:1'],
            'guests_departed'=>['required','accepted'],
        ]);

        DB::transaction(function () use (
            $restaurantTable,$actor,$location,$data
        ) {
            $table = RestaurantTable::query()
                ->whereKey($restaurantTable->id)
                ->lockForUpdate()
                ->firstOrFail();

            abort_unless(
                (int)$table->location_id === (int)$location->id,
                403
            );

            $sessions = $table->sessions()
                ->where('status','open')
                ->lockForUpdate()
                ->get();

            if (
                $sessions->count() !== 1
                || (int)$sessions->first()->id
                    !== (int)$data['expected_session_id']
            ) {
                throw ValidationException::withMessages([
                    'table'=>
                        'تغيرت جلسة الطاولة. حدّث النافذة قبل الإخلاء.',
                ]);
            }

            $session = $sessions->first();

            $orders = $session->orders()
                ->with(['payments','invoice'])
                ->get();

            foreach ($orders as $order) {

                if ($order->payments->contains(
                    fn($payment)=>$payment->statusValue()
                        === 'pending_verification'
                )) {
                    throw ValidationException::withMessages([
                        'table'=>'توجد دفعة بانتظار التحقق.',
                    ]);
                }

                if ($order->activeKitchenTickets()->exists()) {
                    throw ValidationException::withMessages([
                        'table'=>'توجد تذاكر مطبخ لم تكتمل.',
                    ]);
                }
            }

            // Reuse the existing session close engine.
            // It verifies open orders, account and guest departure.

            $closed = $this->tables->close(
                $table,$actor,true
            );

            DB::afterCommit(function () use ($closed) {
                $this->tables->notifyClosed($closed);
            });
        },3);

        return response()->json([
            'ok'=>true,
            'message'=>'تم إخلاء الطاولة بنجاح.',
        ]);
    }
}
