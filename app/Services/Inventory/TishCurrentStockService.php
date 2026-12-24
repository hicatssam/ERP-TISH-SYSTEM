<?php

namespace App\Services\Inventory;

use App\Models\Product;
use Illuminate\Support\Facades\DB;
use Illuminate\Pagination\LengthAwarePaginator;
use Illuminate\Http\Request;

class TishCurrentStockService
{
    public function __construct(
        private readonly TishUsableStockService $stock
    ) {}

    public function build(
        Request $request,
        ?int $locationId,
        bool $showAllLocations
    ): array {

        $pairs = DB::table('inventories')
            ->select('location_id','product_id')
            ->union(
                DB::table('location_products')
                    ->select('location_id','product_id')
            )
            // TISH V40 STOCK CANDIDATES
            ->union(
                DB::table('order_items as oi')
                    ->join('orders as o','o.id','=','oi.order_id')
                    ->join('products as op','op.id','=','oi.product_id')
                    ->whereIn('o.status',[
                        'draft','confirmed','completed'
                    ])
                    ->where('op.is_raw_material',true)
                    ->whereNull('op.deleted_at')
                    ->select('o.location_id','oi.product_id')
            );

        $query = DB::query()
            ->fromSub($pairs,'pairs')
            ->join('products as p',
                'p.id','=','pairs.product_id')
            ->join('locations as l',
                'l.id','=','pairs.location_id')
            ->leftJoin('inventories as i',function($join){
                $join->on('i.product_id','=','pairs.product_id')
                    ->on('i.location_id','=','pairs.location_id');
            })
            ->leftJoin('location_products as lp',function($join){
                $join->on('lp.product_id','=','pairs.product_id')
                    ->on('lp.location_id','=','pairs.location_id');
            })
            ->whereNull('p.deleted_at')
            ->select([
                'pairs.product_id',
                'pairs.location_id',
                'p.name','p.name_ar',
                'p.sku','p.barcode','p.unit',
                'p.category_id',
                'p.is_active',
                'p.is_raw_material',
                'p.tracks_batch',
                'p.tracks_expiry',
                'l.name as location_name',
                'i.id as inventory_id',
                'i.quantity',
                'i.reserved_quantity',
                'i.unit_cost',
                'i.damaged_quantity',
                'i.in_transit_quantity',
                'lp.minimum_stock_level',
            ]);

        if ($locationId) {

            $query->where(
                'pairs.location_id',$locationId
            );

        } elseif (!$showAllLocations) {

            $query->whereRaw('1=0');
        }

        $rows = $query->get();

        $productIds = $rows->pluck('product_id')
            ->unique()->values();

        $products = Product::query()
            ->whereIn('id',$productIds)
            ->with('category')
            ->get()->keyBy('id');

        $units = [
            'kg'=>'كغ',
            'gram'=>'غرام',
            'piece'=>'قطعة',
            'liter'=>'لتر',
            'pack'=>'عبوة',
            'carton'=>'كرتونة',
            'box'=>'علبة',
            'cup'=>'كوب',
            'dish'=>'طبق',
        ];

        $stocks = $this->stock->inspectMany($rows, $locationId);

        $items = $rows->map(function($row) use(
            $products,$units,$stocks
        ){

            $product = $products->get(
                $row->product_id
            );

            $stock = $stocks[
                $row->location_id.':'.$row->product_id
            ];

            $onHand = (float)$stock['on_hand'];
            $available = (float)$stock['available'];
            $expired = (float)$stock['expired'];
            $undated = (float)$stock['undated'];

            $cost = (float)($row->unit_cost ?? 0);

            $minimum = (float)(
                $row->minimum_stock_level ?? 0
            );

            $state = match(true) {

                (bool)$stock['batch_mismatch']
                    => 'mismatch',

                $available <= 0 && $expired > 0
                    => 'expired',

                $available <= 0 && $undated > 0
                    => 'undated',

                $available <= 0
                    => 'out',

                $minimum > 0 && $available <= $minimum
                    => 'low',

                default => 'available',
            };

            $sku = (string)$row->sku;

            $kind = match(true) {

                str_starts_with($sku,'TISH-SUPPLY-')
                    => 'supply',

                str_starts_with($sku,'TISH-SEMI-')
                    => 'semi',

                (bool)$row->is_raw_material
                    => 'raw',

                default => 'finished',
            };

            return [
                'product_id'=>(int)$row->product_id,
                'location_id'=>(int)$row->location_id,
                'location'=>$row->location_name,
                'name'=>$row->name_ar ?: $row->name,
                'name_en'=>$row->name,
                'sku'=>$sku,
                'barcode'=>$row->barcode,
                'category_id'=>$row->category_id,
                'category'=>$product?->category?->name_ar
                    ?: $product?->category?->name
                    ?: 'بدون فئة',
                'unit'=>$units[$row->unit]
                    ?? $row->unit,
                'kind'=>$kind,
                'active'=>(bool)$row->is_active,
                'has_inventory'=>(bool)$row->inventory_id,
                'on_hand'=>$onHand,
                'reserved'=>(float)$stock['reserved'],
                'available'=>$available,
                'expired'=>$expired,
                'undated'=>$undated,
                'damaged'=>(float)($row->damaged_quantity ?? 0),
                'in_transit'=>(float)($row->in_transit_quantity ?? 0),
                'tracked'=>(bool)$stock['tracked'],
                'batch_mismatch'=>(bool)$stock['batch_mismatch'],
                'cost'=>$cost,
                'minimum'=>$minimum,
                'value'=>round($onHand*$cost,2),
                'state'=>$state,
            ];
        });

        // Exclude unused inactive products by default.
        // Keep inactive products that hold real stock.

        if (!$request->boolean('include_inactive')) {

            $items = $items->filter(fn($row)=>
                $row['active'] ||
                $row['on_hand'] != 0 ||
                $row['reserved'] != 0 ||
                $row['in_transit'] != 0 ||
                $row['damaged'] != 0 ||
                $row['batch_mismatch']
            );
        }

        // Preserve finished products with real inventory exposure.
        // Zero-stock finished products remain accessible by kind.
        if ($request->query('kind','all') === 'all') {
            $items = $items->filter(fn($row) =>
                $row['kind'] !== 'finished' ||
                $row['on_hand'] != 0 ||
                $row['reserved'] != 0 ||
                $row['damaged'] != 0 ||
                $row['in_transit'] != 0 ||
                $row['expired'] > 0 ||
                $row['undated'] > 0 ||
                $row['batch_mismatch']
            );
        }

        $categories = $items
            ->pluck('category','category_id')
            ->filter()
            ->sort()
            ->all();

        $search = trim((string)$request->query('q',''));

        $search = mb_substr($search,0,150);

        $kind = (string)$request->query('kind','all');

        if (!in_array(
            $kind,['all','raw','semi','finished','supply'],true
        )) {
            $kind='all';
        }

        $state = (string)$request->query('stock','all');

        if (!in_array(
            $state,[
                'all','available','out','low',
                'expired','undated','mismatch','missing',
                'negative','unknown_cost'
            ],true
        )) {
            $state='all';
        }

        $categoryId = $request->integer('category_id');

        $scoped = $items->filter(function($row) use(
            $kind,$search,$categoryId
        ){

            if ($kind!=='all' && $row['kind']!==$kind) {
                return false;
            }

            if (
                $categoryId &&
                (int)$row['category_id']!==$categoryId
            ) {
                return false;
            }

            if ($search==='') return true;

            return mb_stripos(
                implode(' ',[
                    $row['name'],
                    $row['name_en'],
                    $row['sku'],
                    $row['barcode'],
                    $row['product_id']
                ]),
                $search
            )!==false;
        });

        $summary = [
            'total'=>$scoped->count(),

            'available'=>$scoped
                ->where('available','>',0)->count(),

            'out'=>$scoped
                ->where('available','<=',0)->count(),

            'low'=>$scoped
                ->where('state','low')->count(),

            'expired'=>$scoped
                ->where('expired','>',0)->count(),

            'undated'=>$scoped
                ->where('undated','>',0)->count(),

            'mismatch'=>$scoped
                ->where('batch_mismatch',true)->count(),

            'missing'=>$scoped
                ->where('has_inventory',false)->count(),

            'value'=>$scoped->sum('value'),

            'negative'=>$scoped
                ->where('on_hand','<',0)->count(),

            'unknown_cost'=>$scoped
                ->filter(fn($r)=>
                    $r['on_hand']>0 && $r['cost']<=0
                )->count(),
        ];

        $filtered = $scoped->filter(
            function($row) use($state){

                return match($state) {

                    'all'=>true,

                    'negative'=>$row['on_hand']<0,

                    'unknown_cost'=>
                        $row['on_hand']>0 &&
                        $row['cost']<=0,

                    'available'=>$row['available']>0,

                    'out'=>$row['available']<=0,

                    'expired'=>$row['expired']>0,

                    'undated'=>$row['undated']>0,

                    'missing'=>!$row['has_inventory'],

                    'mismatch'=>$row['batch_mismatch'],

                    default=>$row['state']===$state,
                };
            }
        );

        $sort = (string)$request->query('sort','name');

        $filtered = match($sort){

            'available_desc'=>$filtered
                ->sortByDesc('available'),

            'value_desc'=>$filtered
                ->sortByDesc('value'),

            'alerts'=>$filtered->sortBy(fn($row)=>
                match($row['state']){
                    'mismatch'=>0,
                    'expired'=>1,
                    'undated'=>2,
                    'out'=>3,
                    'low'=>4,
                    default=>5,
                }
            ),

            default=>$filtered->sortBy('name'),
        };

        $filtered = $filtered->values();

        $page = max(1,$request->integer('page',1));

        $perPage = (int)$request->query('per_page',30);

        if (!in_array($perPage,[30,50,100],true)) {
            $perPage=30;
        }

        $paginator = new LengthAwarePaginator(
            $filtered->forPage($page,$perPage)->values(),
            $filtered->count(),
            $perPage,
            $page,
            [
                'path'=>$request->url(),
                'query'=>$request->query(),
            ]
        );

        // Load batch details only for displayed rows.

        $pagePairs = $paginator->getCollection();

        $batchMap = collect();

        if ($pagePairs->isNotEmpty()) {

            $batches = DB::table('inventory_batches')
                ->whereIn(
                    'product_id',
                    $pagePairs->pluck('product_id')->unique()
                )
                ->whereIn(
                    'location_id',
                    $pagePairs->pluck('location_id')->unique()
                )
                ->where('available_quantity','>',0)
                ->orderByRaw(
                    'CASE WHEN expiry_date IS NULL THEN 1 ELSE 0 END'
                )
                ->orderBy('expiry_date')
                ->get();

            $batchMap = $batches->groupBy(
                fn($b)=>$b->location_id.':'.$b->product_id
            );
        }

        return compact(
            'summary',
            'paginator',
            'batchMap',
            'categories',
            'search',
            'kind',
            'state',
            'categoryId',
            'sort',
            'perPage'
        );
    }
}
