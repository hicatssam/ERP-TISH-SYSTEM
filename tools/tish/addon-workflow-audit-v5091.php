<?php
// TISH ADDON WORKFLOW AUDIT V50.91 — production read-only.
// Run via php STDIN from Laravel root. No requests, inserts, or test sales.
require 'vendor/autoload.php';
$app=require 'bootstrap/app.php';
$app->make(\Illuminate\Contracts\Console\Kernel::class)->bootstrap();
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;
use App\Models\Product;
use App\Models\ModifierGroup;
use App\Support\TishLinkedProductsV5087;
use App\Http\Controllers\Admin\TishProductAddonController;
use App\Services\Restaurant\RestaurantOrderInventoryService;

$counts=['PASS'=>0,'WARN'=>0,'FAIL'=>0,'SKIP'=>0];
function out($tag,$data=[]){echo $tag.' '.json_encode($data,JSON_UNESCAPED_UNICODE|JSON_UNESCAPED_SLASHES|JSON_INVALID_UTF8_SUBSTITUTE).PHP_EOL;}
function check($state,$name,$data=[]){global $counts;$counts[$state]++;out($state.' '.$name,$data);}
function nm($p){return $p?($p->name_ar?:$p->name):null;}
function norm($s){return mb_strtolower(trim(preg_replace('/\s+/u',' ',str_replace(['أ','إ','آ'],'ا',preg_replace('/[\x{064B}-\x{065F}\x{0670}\x{0640}]/u','',(string)$s)))));}
function menuAt($p,$loc,$channel){
    return $p && $p->is_active && !$p->is_raw_material
        && $p->restaurantMenuItems->contains(fn($m)=>(int)$m->location_id===$loc && $m->is_active && (bool)$m->{$channel})
        && $p->locationProducts->contains(fn($l)=>(int)$l->location_id===$loc && $l->is_available);
}
function complex($p){
    if($p->isVariantProduct())return true;
    foreach($p->modifierGroupLinks as $l){
        if(!$l->is_active||!$l->group||!$l->group->is_active)continue;
        if(($l->is_required_override??$l->group->is_required)|| (int)($l->min_selections_override??$l->group->min_selections)>0
            ||$l->group->modifiers->contains(fn($m)=>$m->is_active&&$m->is_default))return true;
    }
    return false;
}
function dup($p,$source){
    $names=array_filter([norm($source->name),norm($source->name_ar)]);
    foreach($p->modifierGroupLinks as $l){
        if(!$l->is_active||!$l->group||!$l->group->is_active)continue;
        foreach($l->group->modifiers as $m){
            if(!$m->is_active)continue;
            if(in_array(norm($m->name_ar),$names,true)||in_array(norm($m->name),$names,true)
                ||((int)$source->id===200&&preg_match('/فرايز|بطاطا|بطاطس|fries/iu',($m->name_ar??'').' '.$m->name)))return (int)$m->id;
        }
    }
    return null;
}
$markers=[
 'resources/views/admin/products/addons-center.blade.php'=>['TISH-CENTRAL-ADDON-CREATE-V5085','TISH-ADDON-DASHBOARD-UX-V5086','TISH-LINKED-PRODUCTS-V5087','TISH-ADDON-SOURCE-SWITCH-V50881','TISH-ADDON-POPUP-V50882'],
 'app/Support/TishLinkedProductsV5087.php'=>['TISH-LINKED-PRODUCTS-V5087','TISH-LINKED-PRODUCTS-POS-V5088'],
 'resources/views/restaurant/pos/index.blade.php'=>['TISH-LINKED-PRODUCTS-POS-V5088','extraRows.forEach(addCartItem)'],
 'resources/views/customer-menu/category-viewer-v5056.blade.php'=>['TISH-LINKED-PRODUCTS-V5087','tishLinkedProducts5087'],
 'public/assets/js/customer-menu/tish-category-v5056.js'=>['TISH-LINKED-PRODUCTS-V5087','linkedRowsV5087'],
 'app/Http/Controllers/Admin/TishCentralAddonLinksController.php'=>['TISH-CENTRAL-ADDON-CREATE-V5085','linked_product_save'],
];
echo "=== 1 SOURCE AND ROUTE CONTRACTS ===\n";
foreach($markers as $file=>$ms){
    $s=is_file($file)?file_get_contents($file):'';
    foreach($ms as $m)check(str_contains($s,$m)?'PASS':'FAIL','source_marker',['file'=>$file,'marker'=>$m]);
}
$routes=app('router')->getRoutes();
$r=$routes->getByName('products.addons.central.store');
check($r&&in_array('POST',$r->methods())?'PASS':'FAIL','central_post_route',$r?['uri'=>$r->uri(),'middleware'=>$r->gatherMiddleware()]:[]);
$standard=file_get_contents('resources/views/customer-menu/product.blade.php');
check(preg_match('/TishLinkedProductsV5087|tishLinkedProducts5087|linkedRowsV5087/i',$standard)?'PASS':'WARN','standard_menu_link_integration',['note'=>'source marker only; browser verification required']);
$pdo=DB::connection()->getPdo();
$pdo->exec('SET TRANSACTION READ ONLY');
DB::beginTransaction();
try{
    echo "=== 2 CURRENT CUSTOM ADDONS ===\n";
    $groups=ModifierGroup::query()->where('code','like','TISH-BUILDER-%')->with('productLinks')->get();
    $custom=0;$active=0;$inactive=0;$missingCosts=0;
    $costClass=null;
    foreach(['App\\Services\\Inventory\\RecipeCostService','App\\Services\\Restaurant\\RecipeCostService','App\\Services\\Recipes\\RecipeCostService'] as $class){
        if(class_exists($class)&&method_exists($class,'currentUnitCost')){$costClass=$class;break;}
    }
    foreach($groups as $g){
        $links=$g->productLinks;
        $p=$links->count()===1?Product::find($links->first()->product_id):null;
        $items=TishProductAddonController::currentItems($g);
        $seen=[];
        foreach($items as $m){
            $custom++;$active+=(int)$m->is_active;$inactive+=(int)!$m->is_active;
            $adj=$m->ingredientAdjustments;
            $issues=[];$warn=[];
            if(!$p||$links->first()->product_variant_id!==null)$issues[]='non_exclusive_group';
            if($m->is_active&&(!$g->is_active||!$links->first()?->is_active))$issues[]='active_modifier_in_disabled_group';
            if((float)$m->price_delta<0)$issues[]='negative_price';
            if((int)$m->max_quantity<1)$issues[]='invalid_max_qty';
            if($m->is_active&&$adj->isEmpty())$issues[]='no_ingredient_adjustment';
            $key=norm($m->name_ar?:$m->name);
            if($m->is_active&&isset($seen[$key]))$issues[]='duplicate_active_name';
            if($m->is_active)$seen[$key]=true;
            $ingredients=[];
            foreach($adj as $a){
                $raw=Product::find($a->ingredient_product_id);
                if(!$raw||!$raw->is_raw_material||!$raw->is_active)$issues[]='invalid_raw';
                if((float)$a->quantity_delta<=0)$issues[]='nonpositive_qty';
                if(!$a->unit_snapshot)$issues[]='missing_unit_snapshot';
                $ingredients[]=['id'=>(int)$a->ingredient_product_id,'name'=>nm($raw),'qty'=>(string)$a->quantity_delta,'unit'=>$a->unit_snapshot];
            }
            out('CUSTOM',['id'=>(int)$m->id,'parent_id'=>$p?->id,'parent'=>nm($p),'name'=>$m->name_ar?:$m->name,'active'=>(bool)$m->is_active,'price'=>(string)$m->price_delta,'category'=>$m->configuration['tish_addon_category']??'auto','ingredients'=>$ingredients,'issues'=>$issues]);
            if($issues)check('FAIL','custom_integrity',['modifier_id'=>$m->id,'issues'=>$issues]);
        }
    }
    check('PASS','custom_counts',['current'=>$custom,'active'=>$active,'inactive'=>$inactive,'groups'=>$groups->count()]);
    echo "=== 3 LINKED PRODUCTS AND BRANCH VISIBILITY ===\n";
    if(!Schema::hasTable('tish_product_addon_links'))throw new \RuntimeException('linked table missing');
    $rows=DB::table('tish_product_addon_links')->orderBy('source_product_id')->orderBy('parent_product_id')->get();
    out('LINK_COUNTS',$rows->groupBy('state')->map->count()->all());
    if($rows->isEmpty())check('SKIP','actual_link_runtime',['reason'=>'No links saved yet']);
    $ids=$rows->flatMap(fn($r)=>[(int)$r->source_product_id,(int)$r->parent_product_id])->unique()->values()->all();
    $ps=Product::query()->whereIn('id',$ids)->with(['restaurantMenuItems','locationProducts','modifierGroupLinks.group.modifiers','category'])->get()->keyBy('id');
    $locations=DB::table('restaurant_menu_items')->distinct()->orderBy('location_id')->pluck('location_id')->map(fn($id)=>(int)$id)->all();
    $menu=TishLinkedProductsV5087::menu();
    $posByLoc=[];
    foreach($locations as $loc){
        try{$posByLoc[$loc]=TishLinkedProductsV5087::pos($loc);check('PASS','pos_payload_runtime',['location_id'=>$loc,'parents'=>count($posByLoc[$loc]['active']),'sources'=>count($posByLoc[$loc]['products'])]);}
        catch(\Throwable $e){check('FAIL','pos_payload_runtime',['location_id'=>$loc,'error'=>get_class($e),'message'=>mb_substr($e->getMessage(),0,350)]);}
    }
    $pairs=[];
    $inventory=app(RestaurantOrderInventoryService::class);
    foreach($rows as $r){
        $p=$ps->get((int)$r->parent_product_id);$s=$ps->get((int)$r->source_product_id);
        $id=(int)$r->id;$key=$r->source_product_id.':'.$r->parent_product_id;
        if(isset($pairs[$key]))check('FAIL','duplicate_link',['link_id'=>$id]);$pairs[$key]=true;
        $issues=[];
        if(!$p||!$s||$p->is_raw_material||$s->is_raw_material)$issues[]='missing_or_raw_product';
        if((int)$r->parent_product_id===(int)$r->source_product_id)$issues[]='self_link';
        if(!in_array($r->state,['active','draft','disabled'],true))$issues[]='invalid_state';
        $shown=in_array((int)$r->source_product_id,$menu['active'][(int)$r->parent_product_id]??[],true);
        if($shown!==($r->state==='active'))$issues[]='menu_state_mismatch';
        $d=$p&&$s?dup($p,$s):null;
        if($r->state==='active'&&$d)$issues[]='duplicate_custom_modifier_'.$d;
        $branch=[];
        foreach($locations as $loc){
            $qr=menuAt($p,$loc,'show_in_qr')&&menuAt($s,$loc,'show_in_qr');
            $pos=menuAt($p,$loc,'show_in_pos')&&menuAt($s,$loc,'show_in_pos');
            $exposed=isset($posByLoc[$loc])&&in_array((int)$r->source_product_id,$posByLoc[$loc]['active'][(int)$r->parent_product_id]??[],true);
            if(isset($posByLoc[$loc])&&$exposed!==($r->state==='active'&&$pos))$issues[]='pos_scope_mismatch_location_'.$loc;
            if(!$qr&&!$pos)continue;
            $mi=$s->restaurantMenuItems->first(fn($m)=>(int)$m->location_id===$loc&&$m->is_active);
            $lp=$s->locationProducts->first(fn($m)=>(int)$m->location_id===$loc);
            $mode=$mi?->inventory_mode?:'auto';if($mode instanceof \BackedEnum)$mode=$mode->value;
            $recipe=null;$policy='not_checked_variant';
            if(!$s->isVariantProduct()){
                try{$recipe=$inventory->recipeForInventoryMode((int)$s->id,null,(string)$mode,nm($s));$policy=$recipe?'recipe':'direct_product';}
                catch(\Illuminate\Validation\ValidationException $e){$policy='blocked_recipe';check('WARN','linked_inventory_policy',['link_id'=>$id,'location_id'=>$loc,'errors'=>$e->errors()]);}
                catch(\Throwable $e){$policy='error';check('FAIL','linked_inventory_policy',['link_id'=>$id,'location_id'=>$loc,'error'=>get_class($e)]);}
            }
            $branch[]=['location_id'=>$loc,'qr_both_available'=>$qr,'pos_both_available'=>$pos,'pos_payload'=>$exposed,'price'=>(string)($lp?->local_selling_price??$s->base_selling_price),'mode'=>$mode,'resolved_policy'=>$policy,'recipe_id'=>$recipe?->id];
        }
        out('LINK',['id'=>$id,'source_id'=>$s?->id,'source'=>nm($s),'parent_id'=>$p?->id,'parent'=>nm($p),'state'=>$r->state,'needs_choices'=>$s?complex($s):null,'branches'=>$branch,'issues'=>$issues]);
        if($issues)check('FAIL','link_integrity',['link_id'=>$id,'issues'=>$issues]);
        elseif($r->state==='active'&&!$branch)check('WARN','no_common_available_branch',['link_id'=>$id]);
        else check('PASS','link_integrity',['link_id'=>$id]);
    }
    echo "=== 4 HISTORICAL MODIFIER PRICE AND STOCK SNAPSHOTS ===\n";
    $q=DB::table('order_item_modifiers as m')->join('order_items as i','i.id','=','m.order_item_id')->join('orders as o','o.id','=','i.order_id')->where('o.status','completed');
    $total=(clone $q)->count();
    $mismatch=(clone $q)->whereRaw('ABS(COALESCE(m.total_delta_snapshot,0) - (m.price_delta_snapshot*m.quantity*i.quantity)) > 0.005')->count();
    $missing=(clone $q)->whereNull('m.ingredient_cost_delta_snapshot')->count();
    out('HISTORICAL_MODIFIERS',['completed_modifier_rows'=>$total,'price_formula_mismatches'=>$mismatch,'null_ingredient_cost_snapshots'=>$missing]);
    check($mismatch?'WARN':'PASS','historical_modifier_price_formula',['count'=>$mismatch,'note'=>'May include historical amendment or return cases; investigate before correcting']);
    if($missing)check('WARN','historical_modifier_cost_null',['count'=>$missing]);
    $cons='order_inventory_consumptions';
    if(Schema::hasTable($cons)){
        $samples=(clone $q)->select('i.id','i.order_id','i.product_id','i.quantity')->distinct()->orderByDesc('i.id')->limit(25)->get();
        foreach($samples as $i){
            $cr=DB::table($cons)->where('order_item_id',$i->id)->get();
            out('SAMPLE_CONSUMPTION',['order_id'=>$i->order_id,'item_id'=>$i->id,'product_id'=>$i->product_id,'order_qty'=>(string)$i->quantity,'rows'=>$cr->count(),'modifier_rows'=>$cr->where('source','modifier')->count(),'stock_products'=>$cr->pluck('stock_product_id')->unique()->values()->all(),'zero_cost_rows'=>$cr->filter(fn($x)=>(float)($x->unit_cost_snapshot??0)<=0)->count(),'restored_rows'=>$cr->filter(fn($x)=>!empty($x->restored_at))->count()]);
        }
        check('PASS','historical_consumption_sample',['count'=>$samples->count(),'note'=>'Not evidence of a new linked-product sale']);
    }else check('SKIP','historical_consumption_sample',['reason'=>'expected table not found']);
    echo "=== 5 END-TO-END LIMITS ===\n";
    check('SKIP','create_publish_disable_write_test',['reason'=>'Production transaction is read-only']);
    check('SKIP','checkout_invoice_kitchen_refund_test',['reason'=>'Requires isolated test environment or authorized real test order']);
    check('WARN','linked_price_and_parent_snapshot',['reason'=>'Native independent cart items; no custom linked price or persisted parent relationship in V5087/V5088']);
} catch(\Throwable $e){
    check('FAIL','audit_runtime',['type'=>get_class($e),'message'=>mb_substr($e->getMessage(),0,500)]);
} finally {
    DB::rollBack();
}
out('AUDIT_SUMMARY',$counts);
echo "V5091_READ_ONLY_AUDIT_COMPLETE\n";
