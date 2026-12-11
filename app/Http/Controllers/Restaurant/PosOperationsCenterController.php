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

class PosOperationsCenterController extends Controller
{
    public function __construct(
        private readonly RestaurantContextService $context
    ) {}

    public static function canKitchen($actor): bool
    {
        return $actor
            && $actor->can('kitchen.view')
            && PosPermissions::allows($actor,'kitchen.view_queued')
            && PosPermissions::allows($actor,'orders.recent')
            && PosPermissions::allows($actor,'orders.details')
            && Gate::forUser($actor)->allows('viewAny',Order::class);
    }

    public static function canStock($actor): bool
    {
        return $actor && $actor->can('inventory.view');
    }

    public static function allows($actor): bool
    {
        return self::canKitchen($actor)
            || self::canStock($actor);
    }

    public function index(Request $request)
    {
        $actor=$request->user();

        abort_unless(self::allows($actor),403);

        $request->validate([
            'location_id'=>['nullable','integer','min:1'],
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

        $canKitchen=self::canKitchen($actor);
        $canStock=self::canStock($actor);

        $kitchen=collect();
        $stock=collect();

        $now=CarbonImmutable::now();
        $reviewMinutes=30;
        $lowStockLimit=5;

        if($canKitchen){

            $sources=['restaurant_pos'];

            if(PosPermissions::allows($actor,'qr.view')){
                $sources[]='customer_menu';
            }

            $orders=Order::query()
                ->where('location_id',$location->id)
                ->whereIn('order_source',$sources)
                ->where('status','confirmed')
                ->whereHas('kitchenTickets')
                ->with('kitchenTickets')
                ->orderBy('confirmed_at')
                ->limit(50)
                ->get();

            foreach($orders as $order){

                Gate::forUser($actor)->authorize('view',$order);

                $dispatched=$order->getRawOriginal(
                    'kitchen_dispatched_at'
                );

                $age=$dispatched
                    ? max(0,(int)CarbonImmutable::parse(
                        $dispatched,
                        config('app.timezone')
                    )->diffInMinutes($now))
                    : null;

                $statuses=$order->kitchenTickets
                    ->map(fn($ticket)=>
                        $ticket->getRawOriginal('status')
                    )->values();

                $unfinished=$statuses->contains(
                    fn($status)=>in_array($status,[
                        'pending',
                        'queued',
                        'preparing',
                        'in_progress',
                    ],true)
                );

                $kitchen->push([
                    'id'=>$order->id,
                    'number'=>$order->order_number,
                    'source'=>$order->order_source,
                    'service'=>$order->getRawOriginal(
                        'restaurant_service_type'
                    ),
                    'states'=>$statuses,
                    'age'=>$age,
                    'review'=>$unfinished
                        && $age!==null
                        && $age>=$reviewMinutes,
                ]);
            }
        }

        if($canStock){

            // Only explicitly configured direct-stock products.
            // Recipe-based availability belongs to the inventory engine.

            $stock=DB::table('restaurant_menu_items as m')
                ->join('products as p','p.id','=','m.product_id')
                ->leftJoin('inventories as i',function($join){

                    $join->on('i.product_id','=','m.product_id')
                        ->on('i.location_id','=','m.location_id');

                })
                ->where('m.location_id',$location->id)
                ->where('m.is_active',1)
                ->where('m.show_in_pos',1)
                ->where('m.inventory_mode','product')
                ->where('p.is_active',1)
                ->whereNull('p.deleted_at')
                ->where(function($q) use($lowStockLimit){

                    $q->whereNull('i.id')
                        ->orWhere('i.quantity','<=',$lowStockLimit);

                })
                ->select([
                    'p.id',
                    'p.name',
                    'p.name_ar',
                    'i.quantity',
                    'i.reserved_quantity',
                    'i.damaged_quantity',
                ])
                ->orderBy('i.quantity')
                ->orderBy('p.id')
                ->limit(100)
                ->get();
        }

        return response()->view(
            'restaurant.pos.operations-center',
            compact(
                'location',
                'kitchen',
                'stock',
                'canKitchen',
                'canStock',
                'now',
                'reviewMinutes',
                'lowStockLimit'
            )
        )->header('Cache-Control','private, no-store');
    }
}
