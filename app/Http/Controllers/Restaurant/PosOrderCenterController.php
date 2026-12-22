<?php

namespace App\Http\Controllers\Restaurant;

use App\Http\Controllers\Controller;
use App\Models\Order;
use App\Services\Restaurant\RestaurantContextService;
use App\Support\PosPermissions;
use Carbon\CarbonImmutable;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Gate;
use Illuminate\Validation\ValidationException;

class PosOrderCenterController extends Controller
{
    public function __construct(
        private readonly RestaurantContextService $context
    ) {}

    public function index(Request $request)
    {
        $actor = $request->user();

        PosPermissions::require($actor, 'orders.recent');
        PosPermissions::require($actor, 'orders.details');

        $gate = Gate::forUser($actor);
        $gate->authorize('viewAny', Order::class);

        $filters = $request->validate([
            'location_id' => ['nullable','integer','min:1'],
            'q' => ['nullable','string','max:100'],
            'source' => ['nullable','in:restaurant_pos,customer_menu'],
            'status' => ['nullable','in:draft,confirmed,completed,cancelled'],
            'service' => ['nullable','in:dine_in,takeaway,delivery,outdoor'],
            'arrangement' => ['nullable','in:complimentary,on_account,pay_now,pay_on_pickup,deposit,partial_payment,pending_verification'],
            'hospitality' => [
                'nullable', 'in:any,full,partial'
            ],
            'from' => ['nullable','date_format:Y-m-d'],
            'to' => ['nullable','date_format:Y-m-d'],
        ]);

        if (
            !empty($filters['from'])
            && !empty($filters['to'])
            && $filters['from'] > $filters['to']
        ) {
            throw ValidationException::withMessages([
                'to'=>'تاريخ النهاية يجب ألا يسبق تاريخ البداية.',
            ]);
        }

        $location = $this->context->resolveLocation(
            $actor,
            $request->integer('location_id') ?: null
        );

        abort_unless(
            $actor->isAdmin()
            || (int) ($actor->primaryLocation()?->id ?? 0)
                === (int) $location->id,
            403
        );

        $canQr = PosPermissions::allows($actor,'qr.view');

        abort_if(
            ($filters['source'] ?? null) === 'customer_menu'
            && !$canQr,
            403
        );

        $sources = $canQr
            ? ['restaurant_pos','customer_menu']
            : ['restaurant_pos'];

        $query = Order::query()
            ->where('location_id',$location->id)
            ->whereIn('order_source',$sources);

        foreach ([
            'source'=>'order_source',
            'status'=>'status',
            'service'=>'restaurant_service_type',
            'arrangement'=>'payment_arrangement',
        ] as $key=>$column) {
            if (!empty($filters[$key])) {
                $query->where($column,$filters[$key]);
            }
        }


        // TISH-HOSPITALITY-FILTER-V1

        $hospitality = $filters['hospitality'] ?? null;

        if ($hospitality === 'full') {

            $query->where(
                'payment_arrangement',
                'complimentary'
            );

        } elseif ($hospitality === 'partial') {

            $query->where(function ($q) {
                $q->whereNull('payment_arrangement')
                    ->orWhere(
                        'payment_arrangement',
                        '!=',
                        'complimentary'
                    );
            })->whereHas('items', function ($q) {
                $q->where('is_complimentary', true)
                    ->where('discount_amount', '>', 0);
            });

        } elseif ($hospitality === 'any') {

            $query->where(function ($q) {
                $q->where(
                    'payment_arrangement',
                    'complimentary'
                )->orWhereHas('items', function ($items) {
                    $items->where('is_complimentary', true)
                        ->where('discount_amount', '>', 0);
                });
            });
        }

        if (!empty($filters['q'])) {

            $term = '%'.trim($filters['q']).'%';

            $query->where(function($q) use ($term){
                $q->where('order_number','like',$term)
                    ->orWhere('guest_name','like',$term)
                    ->orWhere('guest_phone','like',$term);
            });
        }

        if (!empty($filters['from'])) {
            $query->where(
                'created_at','>=',
                CarbonImmutable::parse(
                    $filters['from'],'Asia/Gaza'
                )->startOfDay()
                    ->setTimezone(config('app.timezone'))
            );
        }

        if (!empty($filters['to'])) {
            $query->where(
                'created_at','<',
                CarbonImmutable::parse(
                    $filters['to'],'Asia/Gaza'
                )->addDay()->startOfDay()
                    ->setTimezone(config('app.timezone'))
            );
        }

        $orders = $query
            ->with('customer')
            ->withSum([
                'items as hospitality_line_value' =>
                    fn ($q) => $q->where(
                        'is_complimentary', true
                    )
            ], 'discount_amount')
            ->orderByDesc('id')
            ->paginate(25)
            ->withQueryString();

        foreach ($orders as $order) {
            $gate->authorize('view',$order);
        }

        $tableIds = $orders->getCollection()
            ->pluck('restaurant_table_id')
            ->filter()
            ->unique()
            ->values();

        $tableNames = DB::table('restaurant_tables')
            ->where('location_id',$location->id)
            ->whereIn('id',$tableIds)
            ->pluck('name','id');

        return response()->view(
            'restaurant.pos.order-center',
            compact(
                'orders','location','filters',
                'tableNames','canQr'
            )
        )->header('Cache-Control','private, no-store');
    }
}
