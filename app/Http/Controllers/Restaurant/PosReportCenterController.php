<?php

namespace App\Http\Controllers\Restaurant;

use App\Http\Controllers\Controller;
use App\Models\Order;
use App\Support\PosPermissions;
use App\Services\Restaurant\RestaurantContextService;
use Carbon\CarbonImmutable;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Gate;
use Illuminate\Validation\ValidationException;

class PosReportCenterController extends Controller
{
    public function __construct(
        private readonly RestaurantContextService $context
    ) {}

    public static function allows($actor): bool
    {
        return $actor
            && PosPermissions::allows($actor,'orders.recent')
            && PosPermissions::allows($actor,'orders.details')
            && Gate::forUser($actor)
                ->allows('viewAny',Order::class);
    }

    public function index(Request $request)
    {
        $actor=$request->user();

        abort_unless(self::allows($actor),403);

        $filters=$request->validate([
            'location_id'=>['nullable','integer','min:1'],
            'from'=>['nullable','date_format:Y-m-d'],
            'to'=>['nullable','date_format:Y-m-d'],
        ]);

        $location=$this->context->resolveLocation(
            $actor,
            $request->integer('location_id') ?: null
        );

        abort_unless(
            $actor->isAdmin()
            || (int)($actor->primaryLocation()?->id ?? 0)
                === (int)$location->id,
            403
        );

        $today=CarbonImmutable::now('Asia/Gaza')
            ->toDateString();

        $from=$filters['from'] ?? $today;
        $to=$filters['to'] ?? $today;

        $start=CarbonImmutable::parse(
            $from,'Asia/Gaza'
        )->startOfDay();

        $end=CarbonImmutable::parse(
            $to,'Asia/Gaza'
        )->addDay()->startOfDay();

        if (
            $end->lessThanOrEqualTo($start)
            || $end->greaterThan($start->addDays(31))
        ) {
            throw ValidationException::withMessages([
                'to'=>'اختر فترة صحيحة لا تتجاوز 31 يومًا.',
            ]);
        }

        $branchScope=$actor->isAdmin()
            || $actor->can('reports.view');

        $sources=['restaurant_pos'];

        if(PosPermissions::allows($actor,'qr.view')){
            $sources[]='customer_menu';
        }

        $query=Order::query()
            ->where('location_id',$location->id)
            ->whereIn('order_source',$sources)
            ->where(
                'created_at','>=',
                $start->setTimezone(config('app.timezone'))
            )
            ->where(
                'created_at','<',
                $end->setTimezone(config('app.timezone'))
            );

        if(!$branchScope){
            $query->where('created_by',$actor->id);
        }

        // Limit reporting work and authorize every included order.

        $orders=$query
            ->select(['id','location_id','order_source','restaurant_service_type','status',
                'payment_arrangement','total_amount','discount_amount','created_by'])
            ->orderBy('id')
            ->limit(20001)
            ->get();

        $summary=null;
        $services=collect();

        if($orders->count()<=20000){

            $gate=Gate::forUser($actor);

            foreach($orders as $order){
                $gate->authorize('view',$order);
            }

            $approved=$orders->filter(
                fn($o)=>in_array(
                    $o->getRawOriginal('status'),
                    ['confirmed','completed'],
                    true
                )
            );


            // TISH-HOSPITALITY-REPORT-V1

            $lineHospitality = \App\Models\OrderItem::query()
                ->whereIn('order_id', $approved->pluck('id')->all())
                ->where('is_complimentary', true)
                ->selectRaw(
                    'order_id, SUM(discount_amount) AS hospitality_value'
                )
                ->groupBy('order_id')
                ->pluck('hospitality_value', 'order_id');

            $hospitalityValue = static function ($order)
                use ($lineHospitality): float {

                $lineValue = (float) (
                    $lineHospitality[$order->id] ?? 0
                );

                $orderValue =
                    $order->getRawOriginal('payment_arrangement')
                        === 'complimentary'
                    ? (float) $order->discount_amount
                    : 0.0;

                return round($lineValue + $orderValue, 2);
            };

            $fullHospitality = $approved->filter(
                fn ($order) =>
                    $order->getRawOriginal('payment_arrangement')
                    === 'complimentary'
            );

            $partialHospitality = $approved->filter(
                fn ($order) =>
                    $order->getRawOriginal('payment_arrangement')
                    !== 'complimentary'
                    && $hospitalityValue($order) > 0
            );

            $hospitality = $approved->filter(
                fn ($order) =>
                    $hospitalityValue($order) > 0
            );

            $ordinary = $approved->reject(
                fn ($order) =>
                    $order->getRawOriginal('payment_arrangement')
                    === 'complimentary'
            );

            $summary=[
                'approved_count'=>$approved->count(),

                'order_value'=>$ordinary->sum(
                    fn($o)=>(float)$o->total_amount
                ),

                'hospitality_count'=>$hospitality->count(),

                'hospitality_value'=>round(
                    $hospitality->sum($hospitalityValue),
                    2
                ),

                'full_hospitality_count'=>
                    $fullHospitality->count(),

                'full_hospitality_value'=>round(
                    $fullHospitality->sum($hospitalityValue),
                    2
                ),

                'partial_hospitality_count'=>
                    $partialHospitality->count(),

                'partial_hospitality_value'=>round(
                    $partialHospitality->sum($hospitalityValue),
                    2
                ),

                'ordinary_discounts'=>$ordinary->sum(
                    fn($o)=>(float)$o->discount_amount
                ),

                'cancelled'=>$orders->filter(
                    fn($o)=>
                        $o->getRawOriginal('status')==='cancelled'
                )->count(),

                'drafts'=>$orders->filter(
                    fn($o)=>
                        $o->getRawOriginal('status')==='draft'
                )->count(),
            ];

            $services=$approved
                ->groupBy(
                    fn($o)=>
                        $o->getRawOriginal(
                            'restaurant_service_type'
                        ) ?: 'unknown'
                )
                ->map(fn($group)=>[
                    'count'=>$group->count(),
                    'value'=>$group->sum(
                        fn($o)=>(float)$o->total_amount
                    ),
                ]);
        }

        return response()->view(
            'restaurant.pos.report-center',
            compact(
                'location',
                'from',
                'to',
                'branchScope',
                'summary',
                'services'
            )
        )->header('Cache-Control','private, no-store');
    }
}
