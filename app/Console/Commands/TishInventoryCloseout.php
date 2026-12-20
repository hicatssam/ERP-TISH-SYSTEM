<?php

namespace App\Console\Commands;

use Illuminate\Console\Command;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;
use App\Models\Product;
use App\Models\RestaurantMenuItem;
use App\Services\Inventory\TishUsableStockService;
use App\Services\Restaurant\RestaurantOrderInventoryService;

class TishInventoryCloseout extends Command
{
    // TISH-INVENTORY-CLOSEOUT-V40.4

    protected $signature =
        'tish:inventory-closeout
        {--location=1}
        {--fix-units}
        {--days=30}';

    protected $description =
        'Reconcile recipe metadata and report inventory closeout blockers';

    public function handle(): int
    {
        $location=(int)$this->option('location');
        $days=max(1,(int)$this->option('days'));

        $root=storage_path(
            'app/private/tish-closeout/'.
            now()->format('Ymd-His').'-'.getmypid()
        );

        try {

            if (!DB::table('locations')->where('id',$location)->exists()) {
                throw new \RuntimeException('Location not found');
            }

            if (!is_dir($root) && !mkdir($root,0700,true)) {
                throw new \RuntimeException('Cannot create report directory');
            }

            $required=[
                'recipes',
                'recipe_items',
                'units',
                'products',
                'inventories',
                'inventory_batches',
                'stock_counts',
                'stock_count_items',
                'order_inventory_consumptions',
                'restaurant_menu_items',
                'orders',
                'order_items',
                'modifiers',
                'modifier_ingredient_adjustments',
            ];

            foreach($required as $table){
                if(!Schema::hasTable($table)){
                    throw new \RuntimeException('Missing table: '.$table);
                }
            }

            $report=DB::transaction(function() use(
                $location,$days,$root
            ){

                $report=[
                    'version'=>'40.4',
                    'location'=>$location,
                    'generated_at'=>now('Asia/Gaza')->toIso8601String(),
                    'cost_audit_days'=>$days,
                ];

                $products=Product::query()->get()->keyBy('id');

                $units=DB::table('units')
                    ->where('is_active',true)
                    ->get()->keyBy('id');

                $inventory=DB::table('inventories')
                    ->where('location_id',$location)
                    ->get()->keyBy('product_id');

                $name=static fn($id)=>
                    $products->get($id)?->name_ar
                    ?:($products->get($id)?->name??('#'.$id));

                $norm=static fn($s)=>
                    mb_strtolower(trim((string)$s));

                $recipes=DB::table('recipes')
                    ->whereNull('deleted_at')
                    ->get()->keyBy('id');

                $recipeItems=DB::table('recipe_items')
                    ->whereIn('recipe_id',$recipes->keys())
                    ->get();

                $fixes=[];

                // Fix only unambiguous missing metadata.
                // Never change quantity, yield or conversion.

                foreach($recipeItems as $item){

                    $recipe=$recipes->get($item->recipe_id);
                    $product=$products->get(
                        $item->ingredient_product_id
                    );

                    if(!$recipe || !$product)continue;

                    if(
                        $recipe->status!=='draft'
                        || $recipe->is_active
                    )continue;

                    $unit=$units->get($product->unit_id);

                    if(!$unit)continue;

                    $labels=array_filter(array_map($norm,[
                        $unit->code,
                        $unit->name,
                        $unit->name_ar,
                        $unit->symbol,
                    ]));

                    $snapshot=$norm($item->unit_snapshot);

                    if(
                        $snapshot===''
                        || !in_array($snapshot,$labels,true)
                        || abs(
                            (float)$item->conversion_to_stock_unit-1
                        )>0.00000001
                    )continue;

                    $target=(int)$unit->id;

                    if(
                        ($item->unit_id!==null
                            && (int)$item->unit_id!==$target)
                        || ($item->recipe_unit_id!==null
                            && (int)$item->recipe_unit_id!==$target)
                    )continue;

                    $changes=[];

                    if($item->unit_id===null){
                        $changes['unit_id']=$target;
                    }

                    if($item->recipe_unit_id===null){
                        $changes['recipe_unit_id']=$target;
                    }

                    if(!$changes)continue;

                    $fixes[]=[
                        'id'=>$item->id,
                        'recipe_id'=>$item->recipe_id,
                        'ingredient'=>$name(
                            $item->ingredient_product_id
                        ),
                        'before'=>[
                            'unit_id'=>$item->unit_id,
                            'recipe_unit_id'=>$item->recipe_unit_id,
                        ],
                        'after'=>$changes,
                    ];
                }

                $this->saveJson(
                    $root.'/unit-fixes-backup.json',$fixes
                );

                $fixed=0;

                if($this->option('fix-units')){

                    foreach($fixes as $fix){

                        $locked=DB::table('recipe_items')
                            ->where('id',$fix['id'])
                            ->lockForUpdate()->first();

                        $recipe=DB::table('recipes')
                            ->where('id',$fix['recipe_id'])
                            ->lockForUpdate()->first();

                        if(
                            !$locked || !$recipe
                            || $recipe->status!=='draft'
                            || $recipe->is_active
                            || $recipe->deleted_at!==null
                        ){
                            throw new \RuntimeException(
                                'Recipe changed during closeout'
                            );
                        }

                        foreach($fix['before'] as $key=>$old){
                            if($locked->$key!=$old){
                                throw new \RuntimeException(
                                    'Unit changed during closeout'
                                );
                            }
                        }

                        DB::table('recipe_items')
                            ->where('id',$fix['id'])
                            ->update($fix['after']);

                        $fixed++;
                    }
                }

                $report['unit_fixes']=[
                    'eligible'=>count($fixes),
                    'applied'=>$fixed,
                    'details'=>$fixes,
                ];

                $recipeItems=DB::table('recipe_items')
                    ->whereIn('recipe_id',$recipes->keys())
                    ->get();

                $itemsByRecipe=$recipeItems->groupBy('recipe_id');

                $engine=app(
                    RestaurantOrderInventoryService::class
                );

                $stock=app(TishUsableStockService::class);

                // Review every currently active menu item.

                $menu=RestaurantMenuItem::query()
                    ->forLocation($location)
                    ->active()
                    ->with('product.activeVariants')
                    ->get();

                $menuReport=[];

                foreach($menu as $entry){

                    $product=$entry->product;

                    if(!$product)continue;

                    $variants=$product->activeVariants->isEmpty()
                        ?[null]
                        :$product->activeVariants->all();

                    foreach($variants as $variant){

                        $mode=$entry->inventory_mode?:'auto';
                        $resolved=null;
                        $error=null;

                        try{

                            $resolved=$engine->recipeForInventoryMode(
                                (int)$product->id,
                                $variant?->id,
                                $mode,
                                $product->name
                            );

                        }catch(
                            \Illuminate\Validation\ValidationException $e
                        ){
                            $error=implode(
                                ' | ',
                                \Illuminate\Support\Arr::flatten(
                                    $e->errors()
                                )
                            );
                        }

                        $versions=$recipes
                            ->where('product_id',$product->id)
                            ->values();

                        $menuReport[]=[
                            'menu_id'=>$entry->id,
                            'product_id'=>$product->id,
                            'name'=>$name($product->id),
                            'variant_id'=>$variant?->id,
                            'mode'=>$mode,
                            'product_active'=>(bool)$product->is_active,
                            'pos'=>(bool)$entry->show_in_pos,
                            'qr'=>(bool)$entry->show_in_qr,
                            'resolved_recipe'=>$resolved?->id,
                            'recipe_versions'=>$versions->map(fn($r)=>[
                                'id'=>$r->id,
                                'status'=>$r->status,
                                'active'=>$r->is_active,
                                'variant_id'=>$r->product_variant_id,
                            ])->all(),
                            'requires_review'=>$error!==null
                                || (
                                    $mode!=='recipe'
                                    && !$resolved
                                ),
                            'engine_error'=>$error,
                        ];
                    }
                }

                $report['menu']=$menuReport;

                // Recipe and kitchen production validation.

                $recipeReport=[];
                $materialIds=[];
                $missingUnits=0;

                foreach($recipes as $recipe){

                    $lines=$itemsByRecipe->get(
                        $recipe->id,collect()
                    );

                    $issues=[];
                    $details=[];

                    if((float)$recipe->yield_quantity<=0){
                        $issues[]='INVALID_YIELD';
                    }

                    if($lines->isEmpty()){
                        $issues[]='NO_INGREDIENTS';
                    }

                    foreach($lines as $line){

                        $id=(int)$line->ingredient_product_id;
                        $materialIds[$id]=true;
                        $ingredient=$products->get($id);

                        if(!$ingredient){
                            $issues[]='MISSING_PRODUCT:'.$id;
                        }elseif(!$ingredient->is_active){
                            $issues[]='INACTIVE_MATERIAL:'.$id;
                        }

                        if(
                            !$line->unit_id
                            || !$line->recipe_unit_id
                        ){
                            $missingUnits++;
                            $issues[]='MISSING_UNIT:'.$line->id;
                        }

                        if(
                            (float)$line->quantity<=0
                            || (float)$line->conversion_to_stock_unit<=0
                        ){
                            $issues[]='INVALID_QUANTITY:'.$line->id;
                        }

                        $details[]=[
                            'line_id'=>$line->id,
                            'material_id'=>$id,
                            'material'=>$name($id),
                            'quantity'=>$line->quantity,
                            'unit_snapshot'=>$line->unit_snapshot,
                            'unit_id'=>$line->unit_id,
                            'recipe_unit_id'=>$line->recipe_unit_id,
                            'conversion'=>$line->conversion_to_stock_unit,
                            'estimated_cost'=>$line->estimated_unit_cost,
                        ];
                    }

                    if(
                        str_contains(
                            (string)$recipe->notes,
                            'TISH_KITCHEN_REVIEW_REQUIRED'
                        )
                    ){
                        $issues[]='KITCHEN_APPROVAL_REQUIRED';
                    }

                    $recipeReport[]=[
                        'id'=>$recipe->id,
                        'product_id'=>$recipe->product_id,
                        'name'=>$recipe->name,
                        'status'=>$recipe->status,
                        'active'=>$recipe->is_active,
                        'yield'=>$recipe->yield_quantity,
                        'notes'=>$recipe->notes,
                        'issues'=>array_values(array_unique($issues)),
                        'ingredients'=>$details,
                    ];
                }

                $report['recipes']=$recipeReport;

                // Existing modifier-to-ingredient mapping.

                $modifiers=DB::table('modifiers')
                    ->where('is_active',true)
                    ->whereNull('deleted_at')
                    ->get()->keyBy('id');

                $adjustments=DB::table(
                    'modifier_ingredient_adjustments'
                )
                    ->whereIn('modifier_id',$modifiers->keys())
                    ->get();

                $modifierReport=[];

                foreach($adjustments as $adjustment){

                    $id=(int)$adjustment->ingredient_product_id;
                    $materialIds[$id]=true;

                    $modifier=$modifiers->get(
                        $adjustment->modifier_id
                    );

                    $modifierReport[]=[
                        'id'=>$adjustment->id,
                        'modifier'=>$modifier->name_ar
                            ?: $modifier->name,
                        'material_id'=>$id,
                        'material'=>$name($id),
                        'quantity_delta'=>$adjustment->quantity_delta,
                        'unit_id'=>$adjustment->unit_id,
                        'conversion'=>$adjustment->conversion_to_stock_unit,
                        'valid'=>$products->has($id)
                            && $products->get($id)->is_active
                            && (bool)$adjustment->unit_id
                            && (float)$adjustment->conversion_to_stock_unit>0,
                    ];
                }

                $report['modifier_adjustments']=$modifierReport;

                // Stock counts and saved physical quantities.

                $counts=DB::table('stock_counts')
                    ->where('location_id',$location)
                    ->get();

                $countItems=DB::table('stock_count_items')
                    ->whereIn('stock_count_id',$counts->pluck('id'))
                    ->get();

                $report['stock_counts']=$counts->map(
                    fn($count)=>[
                        'id'=>$count->id,
                        'status'=>$count->status,
                        'created_at'=>$count->created_at,
                        'lines'=>$countItems
                            ->where('stock_count_id',$count->id)
                            ->values()->all(),
                    ]
                )->all();

                // Current stock readiness.
                // Use actual usable-stock engine, not quantity alone.

                $materials=[];

                foreach(array_keys($materialIds) as $id){

                    $product=$products->get($id);
                    $inv=$inventory->get($id);

                    $usable=$product
                        ?(float)$stock->available($location,$id)
                        :0;

                    $materials[]=[
                        'id'=>$id,
                        'name'=>$name($id),
                        'unit'=>$product?->unit,
                        'active'=>(bool)$product?->is_active,
                        'quantity'=>(float)($inv?->quantity??0),
                        'usable'=>$usable,
                        'reserved'=>(float)($inv?->reserved_quantity??0),
                        'unit_cost'=>$inv?->unit_cost,
                        'tracks_batch'=>(bool)$product?->tracks_batch,
                        'tracks_expiry'=>(bool)$product?->tracks_expiry,
                        'count_lines'=>$countItems
                            ->where('product_id',$id)
                            ->values()->all(),
                    ];
                }

                $report['materials']=$materials;

                $report['negative_inventory']=$inventory
                    ->filter(fn($i)=>(float)$i->quantity<0)
                    ->map(fn($i)=>[
                        'id'=>$i->product_id,
                        'name'=>$name($i->product_id),
                        'quantity'=>$i->quantity,
                        'unit_cost'=>$i->unit_cost,
                    ])->values()->all();

                // Do not settle deferred stock automatically.
                // A later physical count may already include this usage.

                $consumption=DB::table(
                    'order_inventory_consumptions as c'
                )
                    ->leftJoin('orders as o','o.id','=','c.order_id')
                    ->where('c.location_id',$location)
                    ->whereNull('c.restored_at');

                $special=(clone $consumption)
                    ->whereIn('c.inventory_mode',[
                        'pos_deferred','pos_temporary'
                    ])
                    ->select(
                        'c.*',
                        'o.order_number',
                        'o.status as order_status'
                    )
                    ->orderBy('c.id')->get();


                // TISH V492: outstanding consumption, not historical totals.
                $covered = DB::table(
                    'inventory_reconciliation_deferred_settlements'
                )
                    ->where('location_id',$location)
                    ->selectRaw(
                        'consumption_id, SUM(settled_quantity) AS qty'
                    )
                    ->groupBy('consumption_id')
                    ->pluck('qty','consumption_id');

                $special = $special->map(function($c) use($covered){

                    $c->settled_quantity = bcadd(
                        (string)$covered->get($c->id,0),'0',3
                    );

                    $c->pending_quantity =
                        $c->inventory_mode === 'pos_deferred'
                        ? bcsub(
                            (string)$c->consumed_quantity,
                            $c->settled_quantity,
                            3
                        )
                        : '0.000';

                    if (bccomp($c->pending_quantity,'0',3)<0) {
                        $c->pending_quantity = '0.000';
                    }

                    return $c;

                })->filter(fn($c)=>
                    $c->inventory_mode !== 'pos_deferred'
                    || bccomp($c->pending_quantity,'0',3)>0
                )->values();

                $report['pending_consumption']=$special
                    ->map(function($c)use($name){
                        $data=(array)$c;
                        $data['material']=$name($c->stock_product_id);
                        return $data;
                    })->all();

                $report['deferred_by_material']=$special
                    ->where('inventory_mode','pos_deferred')
                    ->groupBy('stock_product_id')
                    ->map(fn($rows,$id)=>[
                        'material_id'=>(int)$id,
                        'material'=>$name($id),
                        'quantity'=>$rows->sum('pending_quantity'),
                        'records'=>$rows->count(),
                        'consumption_ids'=>$rows->pluck('id')->all(),
                        'settlement'=>'REQUIRES_PHYSICAL_COUNT_RECONCILIATION',
                    ])->values()->all();

                // Review actual historical COGS snapshots.
                // Never substitute today's costs into old sales.

                $sales=(clone $consumption)
                    ->whereIn('o.status',['confirmed','completed'])
                    ->where('o.created_at','>=',now()->subDays($days))
                    ->select('c.*','o.order_number')
                    ->get();

                $zero=$sales->filter(fn($c)=>
                    (float)$c->consumed_quantity>0
                    && (
                        $c->unit_cost_snapshot===null
                        || (float)$c->unit_cost_snapshot<=0
                    )
                );

                $report['sales_cost_review']=[
                    'recorded_consumption_rows'=>$sales->count(),
                    'recorded_cost'=>$sales->sum('total_cost_snapshot'),
                    'zero_or_missing_cost_rows'=>$zero->count(),
                    'affected_orders'=>$zero
                        ->groupBy('order_id')
                        ->map(fn($rows,$id)=>[
                            'order_id'=>$id,
                            'order_number'=>$rows->first()->order_number,
                            'rows'=>$rows->count(),
                            'materials'=>$rows->pluck('stock_product_id')
                                ->unique()->map($name)->values()->all(),
                        ])->values()->all(),
                ];

                $missingConsumption=DB::table('order_items as i')
                    ->join('orders as o','o.id','=','i.order_id')
                    ->where('o.location_id',$location)
                    ->whereIn('o.order_source',[
                        'restaurant_pos','customer_menu'
                    ])
                    ->whereIn('o.status',['confirmed','completed'])
                    ->where('o.created_at','>=',now()->subDays($days))
                    ->where('i.quantity','>',0)
                    ->whereNotExists(function($q){
                        $q->selectRaw('1')
                            ->from('order_inventory_consumptions as x')
                            ->whereColumn('x.order_item_id','i.id')
                            ->whereNull('x.restored_at');
                    })
                    ->select(
                        'o.order_number',
                        'i.id as order_item_id',
                        'i.product_id',
                        'i.quantity'
                    )->get();

                $report['sales_without_active_consumption']=
                    $missingConsumption->all();

                $report['summary']=[
                    'units_fixed'=>$fixed,
                    'remaining_missing_units'=>$missingUnits,
                    'active_menu_items'=>$menu->count(),
                    'menu_variant_cases'=>count($menuReport),
                    'resolved_recipe_cases'=>collect($menuReport)
                        ->whereNotNull('resolved_recipe')->count(),
                    'menu_cases_to_review'=>collect($menuReport)
                        ->where('requires_review',true)->count(),
                    'draft_recipes'=>$recipes
                        ->where('status','draft')->count(),
                    'kitchen_review_recipes'=>collect($recipeReport)
                        ->filter(fn($r)=>in_array(
                            'KITCHEN_APPROVAL_REQUIRED',$r['issues'],true
                        ))->count(),
                    'required_materials'=>count($materials),
                    'inactive_materials'=>collect($materials)
                        ->where('active',false)->count(),
                    'materials_without_usable_stock'=>collect($materials)
                        ->filter(fn($m)=>$m['usable']<=0)->count(),
                    'materials_without_positive_cost'=>collect($materials)
                        ->filter(fn($m)=>(float)$m['unit_cost']<=0)->count(),
                    'materials_not_counted'=>collect($materials)
                        ->filter(fn($m)=>!count($m['count_lines']))->count(),
                    'negative_inventory_rows'=>count(
                        $report['negative_inventory']
                    ),
                    'deferred_records'=>$special
                        ->where('inventory_mode','pos_deferred')->count(),
                    'temporary_records'=>$special
                        ->where('inventory_mode','pos_temporary')->count(),
                    'stock_counts'=>$counts->count(),
                    'zero_cost_consumption_rows'=>$zero->count(),
                    'sales_without_consumption'=>$missingConsumption->count(),
                    'modifier_mappings_to_review'=>collect($modifierReport)
                        ->where('valid',false)->count(),
                ];

                $this->saveJson($root.'/full-report.json',$report);

                $this->saveJson(
                    $root.'/summary.json',$report['summary']
                );

                return $report;

            });

            $this->newLine();

            $this->table(
                ['Check','Result'],
                collect($report['summary'])
                    ->map(fn($value,$key)=>[$key,$value])
                    ->values()->all()
            );

            $this->line('=== MENU RECIPE REVIEW ===');

            foreach($report['menu'] as $row){
                $this->line(json_encode([
                    'product'=>$row['name'],
                    'mode'=>$row['mode'],
                    'recipe'=>$row['resolved_recipe'],
                    'error'=>$row['engine_error'],
                ],JSON_UNESCAPED_UNICODE));
            }

            $this->line('=== NEGATIVE INVENTORY ===');

            foreach($report['negative_inventory'] as $row){
                $this->line(json_encode(
                    $row,JSON_UNESCAPED_UNICODE
                ));
            }

            $this->line('=== DEFERRED SETTLEMENT QUEUE ===');

            foreach($report['deferred_by_material'] as $row){
                $this->line(json_encode(
                    $row,JSON_UNESCAPED_UNICODE
                ));
            }

            $this->info('V40.4 CLOSEOUT REPORT READY');
            $this->line('REPORT_PATH: '.$root);

            $this->line('NO STOCK QUANTITIES CHANGED');
            $this->line('NO BATCHES CREATED');
            $this->line('NO UNVERIFIED RECIPES APPROVED');
            $this->line('NO HISTORICAL COSTS OVERWRITTEN');
            $this->line('NO POS OR TABLE CODE CHANGED');

            return self::SUCCESS;

        }catch(\Throwable $e){

            $this->error($e->getMessage());
            $this->error($e->getFile().':'.$e->getLine());

            return self::FAILURE;
        }
    }

    private function saveJson(string $path,array $data): void
    {
        $json=json_encode(
            $data,
            JSON_PRETTY_PRINT
            |JSON_UNESCAPED_UNICODE
            |JSON_UNESCAPED_SLASHES
            |JSON_THROW_ON_ERROR
        );

        if(file_put_contents($path,$json)===false){
            throw new \RuntimeException(
                'Cannot save closeout report: '.$path
            );
        }

        chmod($path,0600);
    }
}
