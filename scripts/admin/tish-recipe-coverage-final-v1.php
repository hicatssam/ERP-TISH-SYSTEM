<?php
// Read-only current TISH sellable product recipe coverage. No approval or writes.
if(PHP_SAPI!=='cli')exit(1);
require getcwd().'/vendor/autoload.php';
$app=require getcwd().'/bootstrap/app.php';
$app->make(\Illuminate\Contracts\Console\Kernel::class)->bootstrap();
use App\Models\Product;
use App\Models\Recipe;
use App\Models\RestaurantMenuItem;
use App\Models\LocationProduct;
use App\Models\Inventory;
use Illuminate\Support\Facades\DB;
function emit(string $tag,array $row):void{echo $tag.' '.json_encode($row,JSON_UNESCAPED_UNICODE|JSON_UNESCAPED_SLASHES|JSON_THROW_ON_ERROR).PHP_EOL;}
function recipeInfo($r):array{
    $issues=[];
    if((float)$r->yield_quantity<=0)$issues[]='invalid yield';
    if($r->items->isEmpty())$issues[]='empty ingredients';
    $seen=[];
    foreach($r->items as $i){
        $id=(int)$i->ingredient_product_id;
        if(isset($seen[$id]))$issues[]='duplicate ingredient #'.$id;
        $seen[$id]=true;
        if(!$i->ingredient)$issues[]='missing/deleted ingredient #'.$id;
        elseif(!$i->ingredient->is_active)$issues[]='inactive ingredient #'.$id;
        if($id===(int)$r->product_id)$issues[]='self reference';
        if((float)$i->quantity<=0)$issues[]='invalid quantity #'.$id;
    }
    return ['id'=>$r->id,'status'=>$r->status->value,'active'=>(bool)$r->is_active,'variant_id'=>$r->product_variant_id,'yield'=>$r->yield_quantity,'items'=>$r->items->count(),'review_marker'=>str_contains((string)$r->notes,'TISH_KITCHEN_REVIEW_REQUIRED')||str_contains((string)$r->notes,'TISH_BREAKFAST_RELINK_REVIEW_REQUIRED'),'issues'=>array_values(array_unique($issues))];
}
if(DB::connection()->getDriverName()==='mysql')DB::statement('SET TRANSACTION READ ONLY');
DB::beginTransaction();
try{
    $location=1;
    $all=Product::query()->where('is_raw_material',false)->with(['category','activeVariants.size','activeVariants.color'])->get();
    $menu=RestaurantMenuItem::where('location_id',$location)->get()->groupBy('product_id');
    $links=LocationProduct::where('location_id',$location)->get()->keyBy('product_id');
    $inv=Inventory::where('location_id',$location)->get()->keyBy('product_id');
    $recipes=Recipe::query()->with('items.ingredient')->orderByDesc('version')->orderByDesc('id')->get();
    $group=$recipes->groupBy('product_id');
    $scope=$all->filter(fn($p)=>$p->is_active)->sortBy(fn($p)=>sprintf('%08d-%08d',$p->category?->sort_order??0,$p->id));
    $totals=[];$unitTotals=[];$byCategory=[];$without=[];$draft=[];$other=[];$direct=[];$active=[];$variantGaps=[];
    foreach($scope as $p){
        $rs=$group->get($p->id,collect());
        $current=$rs->filter(fn($r)=>$r->status->value==='draft'||($r->status->value==='approved'&&$r->is_active));
        $approved=$current->filter(fn($r)=>$r->status->value==='approved'&&$r->is_active);
        $ms=$menu->get($p->id,collect());
        $channels=$ms->filter(fn($m)=>$m->is_active)->map(fn($m)=>['pos'=>(bool)$m->show_in_pos,'qr'=>(bool)$m->show_in_qr,'delivery'=>(bool)$m->show_in_delivery,'mode'=>$m->inventory_mode?:'auto'])->values()->all();
        $variants=$p->activeVariants;
        $choices=$variants->isNotEmpty()?$variants->all():[null];
        $states=[];
        foreach($choices as $v){
            $vid=$v?->id;
            $exact=$current->filter(fn($r)=>$r->product_variant_id===$vid);
            $base=$current->filter(fn($r)=>$r->product_variant_id===null);
            $applicable=$vid===null?$exact:$exact->concat($base);
            $selected=$applicable->first(fn($r)=>$r->status->value==='approved'&&$r->is_active);
            $info=$selected?recipeInfo($selected):null;
            $structural=$info?array_filter($info['issues'],fn($s)=>!str_starts_with($s,'inactive ingredient')):[];
            $hasDraft=$applicable->contains(fn($r)=>$r->status->value==='draft');
            $state=$selected?($structural?'ACTIVE_RECIPE_INVALID':'ACTIVE_RECIPE'):($hasDraft?'DRAFT_ONLY':($applicable->isEmpty()?'NO_CURRENT_RECIPE':'REVIEW'));
            if($p->isVariantProduct()&&$variants->isEmpty())$state='NO_ACTIVE_VARIANT';
            $states[]=['variant_id'=>$vid,'variant'=>$v?->displayName(),'state'=>$state,'selected'=>$info,'base_fallback'=>$selected&&$vid!==null&&$selected->product_variant_id===null,'draft_ids'=>$applicable->filter(fn($r)=>$r->status->value==='draft')->pluck('id')->values()->all()];
            $unitTotals[$state]=($unitTotals[$state]??0)+1;
        }
        $types=array_values(array_unique(array_column($states,'state')));
        $status=count($types)===1?$types[0]:'PARTIAL_VARIANT_COVERAGE';
        if($status==='NO_CURRENT_RECIPE'&&$rs->isNotEmpty())$status='HISTORICAL_OR_OTHER_VARIANT_ONLY';
        $cat=$p->category?->name_ar?:$p->category?->name?:'بدون تصنيف';
        $totals[$status]=($totals[$status]??0)+1;
        $byCategory[$cat][$status]=($byCategory[$cat][$status]??0)+1;
        $row=['id'=>$p->id,'name'=>$p->name_ar?:$p->name,'en'=>$p->name,'category'=>$cat,'unit'=>$p->getRawOriginal('unit'),'state'=>$status,'menu_channels'=>$channels,'location_available'=>$links->get($p->id)?->is_available,'finished_stock'=>$inv->get($p->id)?->quantity,'recipe_ids'=>$rs->pluck('id')->values()->all(),'current_recipes'=>$current->map(fn($r)=>recipeInfo($r))->values()->all(),'variant_coverage'=>$states];
        emit('PRODUCT',$row);
        $short=['id'=>$p->id,'name'=>$row['name'],'category'=>$cat,'recipes'=>$rs->pluck('id')->values()->all()];
        if($status==='NO_CURRENT_RECIPE')$without[]=$short;
        elseif($status==='DRAFT_ONLY')$draft[]=$short;
        elseif($status==='ACTIVE_RECIPE')$active[]=$short;
        else $other[]=$short+['state'=>$status];
        if(collect($channels)->contains(fn($c)=>$c['mode']==='product'))$direct[]=$short+['state'=>$status];
        if($variants->isNotEmpty()&&collect($states)->contains(fn($s)=>$s['state']!=='ACTIVE_RECIPE'||$s['base_fallback']))$variantGaps[]=$short+['variants'=>$states];
    }
    $orphans=$recipes->filter(fn($r)=>!Product::query()->whereKey($r->product_id)->exists());
    emit('MISSING_RECIPE_PRODUCTS',$without);
    emit('DRAFT_ONLY_PRODUCTS',$draft);
    emit('OTHER_RECIPE_GAPS',$other);
    emit('ACTIVE_RECIPE_PRODUCTS',$active);
    emit('EXPLICIT_PRODUCT_STOCK_MODE',$direct);
    emit('VARIANT_REVIEW',$variantGaps);
    emit('INACTIVE_PRODUCTS', $all->filter(fn($p)=>!$p->is_active)->map(fn($p)=>['id'=>$p->id,'name'=>$p->name_ar?:$p->name,'menu_links'=>$menu->get($p->id,collect())->count()])->values()->all());
    emit('SUMMARY',['location'=>$location,'active_sale_catalog_products'=>$scope->count(),'product_states'=>$totals,'variant_or_base_states'=>$unitTotals,'by_category'=>$byCategory,'orphan_recipe_count'=>$orphans->count(),'note'=>'Active nonraw catalog, not a guarantee of POS/QR visibility; direct-stock products may legitimately need no recipe. Recipe coverage is not stock readiness or approval.']);
}finally{DB::rollBack();}
echo 'SUCCESS: CURRENT TISH RECIPE COVERAGE AUDIT; NO DATABASE WRITES'.PHP_EOL;
