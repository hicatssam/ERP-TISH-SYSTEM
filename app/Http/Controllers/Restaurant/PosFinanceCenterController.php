<?php

namespace App\Http\Controllers\Restaurant;

use App\Http\Controllers\Controller;
use App\Models\Order;
use App\Support\PosPermissions;
use App\Services\Restaurant\RestaurantContextService;
use Carbon\CarbonImmutable;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Gate;
use Illuminate\Validation\ValidationException;

class PosFinanceCenterController extends Controller
{
    public function __construct(
        private readonly RestaurantContextService $context
    ) {}

    public static function allows($actor): bool
    {
        return $actor
            && PosPermissions::allows($actor,'orders.recent')
            && PosPermissions::allows($actor,'orders.details')
            && (
                $actor->isAdmin()
                || $actor->checkPermissionTo('payments.view','web')
            )
            && Gate::forUser($actor)->allows('viewAny',Order::class);
    }

    public function index(Request $request)
    {
        $actor=$request->user();

        abort_unless(self::allows($actor),403);

        $filters=$request->validate([
            'location_id'=>['nullable','integer','min:1'],
            'q'=>['nullable','string','max:100'],
            'status'=>['nullable','in:confirmed,pending_verification,rejected,refunded,corrected'],
            'method'=>['nullable','integer','min:1'],
            'account'=>['nullable','integer','min:1'],
            'source'=>['nullable','in:restaurant_pos,customer_menu'],
            'from'=>['nullable','date_format:Y-m-d'],
            'to'=>['nullable','date_format:Y-m-d'],
        ]);

        if (
            !empty($filters['from'])
            && !empty($filters['to'])
            && $filters['from']>$filters['to']
        ) {
            throw ValidationException::withMessages([
                'to'=>'تاريخ النهاية يسبق تاريخ البداية.',
            ]);
        }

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

        $canQr=PosPermissions::allows($actor,'qr.view');

        abort_if(
            ($filters['source'] ?? '')==='customer_menu'
            && !$canQr,
            403
        );

        $sources=$canQr
            ? ['restaurant_pos','customer_menu']
            : ['restaurant_pos'];

        $query=DB::table('payments as p')
            ->join('orders as o',function($join){
                $join->on('o.id','=','p.order_id')
                    ->on('o.location_id','=','p.location_id');
            })
            ->leftJoin(
                'payment_methods as m',
                'm.id','=','p.payment_method_id'
            )
            ->leftJoin(
                'location_payment_accounts as a',
                function($join){
                    $join->on(
                        'a.id','=','p.location_payment_account_id'
                    )->on(
                        'a.location_id','=','p.location_id'
                    )->on(
                        'a.payment_method_id','=','p.payment_method_id'
                    );
                }
            )
            ->where('p.order_type','order')
            ->where('p.location_id',$location->id)
            ->whereIn('o.order_source',$sources)
            ->whereNull('o.deleted_at');

        foreach([
            'status'=>'p.status',
            'method'=>'p.payment_method_id',
            'account'=>'a.id',
            'source'=>'o.order_source',
        ] as $key=>$column){

            if (!empty($filters[$key])) {
                $query->where($column,$filters[$key]);
            }
        }

        if (!empty($filters['q'])){

            $term='%'.trim($filters['q']).'%';

            $query->where(function($q) use($term){
                $q->where('o.order_number','like',$term)
                    ->orWhere('o.guest_name','like',$term)
                    ->orWhere('a.name','like',$term)
                    ->orWhere('a.account_holder_name','like',$term);
            });
        }

        if (!empty($filters['from'])){
            $query->where(
                'p.created_at','>=',
                CarbonImmutable::parse(
                    $filters['from'],'Asia/Gaza'
                )->startOfDay()
                    ->setTimezone(config('app.timezone'))
            );
        }

        if (!empty($filters['to'])){
            $query->where(
                'p.created_at','<',
                CarbonImmutable::parse(
                    $filters['to'],'Asia/Gaza'
                )->addDay()->startOfDay()
                    ->setTimezone(config('app.timezone'))
            );
        }

        $rows=(clone $query)->select([
            'p.id',
            'p.order_id',
            'p.amount',
            'p.status',
            'p.created_at',
            'o.order_number',
            'o.order_source',
            'o.status as order_status',
            'm.name as method_name',
            'm.name_ar as method_name_ar',
            'm.type as method_type',
            'a.name as account_name',
            'a.account_holder_name as holder_name',
        ])->orderByDesc('p.id')
          ->paginate(25)
          ->withQueryString();

        $orders=Order::query()
            ->where('location_id',$location->id)
            ->whereIn('id',$rows->getCollection()
                ->pluck('order_id')->unique()->values())
            ->get()->keyBy('id');

        foreach($rows as $row){

            $order=$orders->get($row->order_id);

            abort_unless($order,403);

            Gate::forUser($actor)->authorize('view',$order);
        }

        // Summary is restricted to the authorized page.
        // It is not a net accounting or cash drawer balance.

        $summary=[
            'count'=>$rows->count(),

            'confirmed'=>$rows->getCollection()
                ->where('status','confirmed')
                ->where('order_status','!=','cancelled')
                ->sum('amount'),

            'pending'=>$rows->getCollection()
                ->where('status','pending_verification')
                ->where('order_status','!=','cancelled')
                ->sum('amount'),
        ];

        $methods=DB::table('payment_methods')
            ->whereIn('id',
                DB::table('payments')
                    ->where('location_id',$location->id)
                    ->select('payment_method_id')
            )
            ->get(['id','name','name_ar']);

        $accounts=DB::table('location_payment_accounts')
            ->where('location_id',$location->id)
            ->orderBy('name')
            ->get(['id','name','account_holder_name']);

        return response()->view(
            'restaurant.pos.finance-center',
            compact(
                'location','filters','rows',
                'summary','methods','accounts','canQr'
            )
        )->header('Cache-Control','private, no-store');
    }
}
