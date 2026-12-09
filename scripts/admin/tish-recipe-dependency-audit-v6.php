<?php
// V6: read-only live dependency, stock and actual sale-plan audit.
if(PHP_SAPI!=='cli')exit(1);
require getcwd().'/vendor/autoload.php';
$app=require getcwd().'/bootstrap/app.php';
$app->make(\Illuminate\Contracts\Console\Kernel::class)->bootstrap();
use App\Models\Product;
use App\Models\Recipe;
use App\Models\Inventory;
use App\Models\InventoryBatch;
use App\Models\RestaurantMenuItem;
use App\Models\ModifierIngredientAdjustment;
use App\Models\LocationProduct;
use App\Models\Order;
use App\Models\OrderItem;
use App\Services\Restaurant\RestaurantOrderInventoryService;
use Illuminate\Support\Facades\DB;

$location=1;
$ids=[85,86,98,101,102,145,146,147,152,160,161,162,163,164,169,170,177,181,182,184,194,199,208,209,212,213,219,278,279,280,281,282,283,284,285,286,287,288,289,290];
$reviewIds=[95,96,97,98,99,101,102,103,104,105,106,107,108,109,110,111,112,113,114,115,116,117,118];
function out(string $kind,array $data):void{echo $kind.' '.json_encode($data,JSON_UNESCAPED_UNICODE|JSON_UNESCAPED_SLASHES|JSON_THROW_ON_ERROR).PHP_EOL;}
function nameOf($p):string{return (string)($p?->name_ar?:$p?->name?:'');}
function detail($p):array{return ['id'=>$p->id,'name'=>nameOf($p),'en'=>$p->name,'sku'=>$p->sku,'unit'=>$p->getRawOriginal('unit'),'raw'=>(bool)$p->is_raw_material,'active'=>(bool)$p->is_active];}

// The database itself enforces no writes during the audit on MySQL/MariaDB.
if(DB::connection()->getDriverName()==='mysql')DB::statement('SET TRANSACTION READ ONLY');
DB::beginTransaction();
try{
 $products=Product::query()->get()->keyBy('id');
 $recipes=Recipe::query()->where(function($q){$q->where('status','draft')->orWhere(fn($q)=>$q->where('status','approved')->where('is_active',true));})->with('items.ingredient','product')->get();
 $byProduct=$recipes->groupBy('product_id');
 $activeRecipes=$recipes->filter(fn($r)=>$r->status->value==='approved'&&$r->is_active);
 $stock=Inventory::where('location_id',$location)->get()->keyBy('product_id');
 $batches=InventoryBatch::where('location_id',$location)->where('available_quantity','>',0)->get()->groupBy('product_id');
 $links=LocationProduct::where('location_id',$location)->get()->keyBy('product_id');
 $menus=RestaurantMenuItem::where('location_id',$location)->get()->groupBy('product_id');
 $stockInfo=function(int $id)use($products,$stock,$batches,$links){
    $p=$products->get($id);$i=$stock->get($id);$bs=$batches->get($id,collect());$l=$links->get($id);
    $on=(float)($i?->quantity??0);$reserved=(float)($i?->reserved_quantity??0);
    $tracked=(bool)($p?->tracks_batch||$p?->tracks_expiry);
    $total=(float)$bs->sum('available_quantity');
    $expired=(float)$bs->filter(fn($b)=>$b->expiry_date&&substr((string)$b->expiry_date,0,10)<now()->toDateString())->sum('available_quantity');
    $undated=$p?->tracks_expiry?(float)$bs->filter(fn($b)=>!$b->expiry_date)->sum('available_quantity'):0;
    $mismatch=$tracked&&abs($on-$total)>0.0005;
    // Conservative independent estimate; do not call an availability helper that might create inventory.
    $available=$mismatch?0:max(0,round(($tracked?min($on,$total)-$expired-$undated:$on)-$reserved,3));
    return ['on_hand'=>$on,'reserved'=>$reserved,'usable_estimate'=>$available,'expired'=>$expired,'undated'=>$undated,'batch_mismatch'=>$mismatch,'cost'=>(float)($i?->unit_cost??0),'location_available'=>$l?->is_available,'stock_record'=>(bool)$i,'tracks_batch'=>(bool)$p?->tracks_batch,'tracks_expiry'=>(bool)$p?->tracks_expiry];
 };
 $aliases=$products->filter(fn($p)=>preg_match('/parsley|بقدونس|chimichurri|chimi.churri|تشيمي|تشوري|burger sauce|صوص برجر|صوص تيش|creamy|كريمي|golden ome|جولدن|flamengo|فلمنك|جريديس/i',$p->name.' '.$p->name_ar.' '.$p->sku));
 foreach($aliases as $p)out('ALIAS_CANDIDATE',detail($p)+['recipes'=>$byProduct->get($p->id,collect())->map(fn($r)=>['id'=>$r->id,'status'=>$r->status->value,'active'=>$r->is_active])->values()->all(),'stock'=>$stockInfo((int)$p->id)]);
 foreach($recipes->whereIn('id',$reviewIds) as $r){
    $lines=[];$blockers=[];$required=[];
    if(!$r->product)$blockers[]='missing output product';
    elseif(!$r->product->is_active)$blockers[]='output product inactive';
    if((float)$r->yield_quantity<=0)$blockers[]='invalid yield';
    if($r->items->isEmpty())$blockers[]='no ingredients';
    if(str_contains((string)$r->notes,'TISH_KITCHEN_REVIEW_REQUIRED')||str_contains((string)$r->notes,'TISH_BREAKFAST_RELINK_REVIEW_REQUIRED'))$blockers[]='review marker';
    foreach($r->items as $i){
        $id=(int)$i->ingredient_product_id;$p=$i->ingredient;$st=$stockInfo($id);
        $quantity=(float)$i->quantity;
        $gross=(float)$i->grossQuantity(1);
        $required[$id]=($required[$id]??0)+$gross;
        $child=$byProduct->get($id,collect());
        $lines[]=['id'=>$id,'name'=>nameOf($p),'qty'=>$quantity,'unit'=>$p?->getRawOriginal('unit'),'stock'=>$st,'ingredient_active'=>(bool)$p?->is_active,'child_recipes'=>$child->map(fn($x)=>['id'=>$x->id,'status'=>$x->status->value,'active'=>$x->is_active])->values()->all()];
        if(!$p)$blockers[]="missing ingredient #$id";
        elseif(!$p->is_active)$blockers[]="inactive ingredient #$id";
        if($quantity<=0)$blockers[]="invalid quantity #$id";
        if($st['batch_mismatch'])$blockers[]="batch mismatch #$id";
        if($child->isNotEmpty()&&!$child->contains(fn($x)=>$x->status->value==='approved'&&$x->is_active))$blockers[]="prepared ingredient #$id has no active recipe";
        if(abs($gross-(float)$i->effectiveQuantity(1))>0.0005)$blockers[]="production/sale quantity formula differs #$id";
    }
    foreach($required as $id=>$qty){
        $st=$stockInfo($id);
        if($st['usable_estimate']+0.0005<$qty)$blockers[]="stock shortage #$id requires ".$qty.' available '.$st['usable_estimate'];
        if($st['cost']<=0)$blockers[]="missing/zero unit cost #$id";
    }
    if($r->items->count()!==count($required))$blockers[]='duplicate ingredient lines';
    out('RECIPE_READINESS',['recipe'=>$r->id,'output_id'=>$r->product_id,'output'=>nameOf($r->product),'status'=>$r->status->value,'yield'=>$r->yield_quantity,'menu_modes'=>$menus->get($r->product_id,collect())->pluck('inventory_mode')->all(),'output_stock'=>$stockInfo((int)$r->product_id),'blockers'=>array_values(array_unique($blockers)),'ingredients'=>$lines]);
 }
 // Identify all current uses of the ambiguous legacy and prepared products.
 $focus=[85,86,101,145,146,147,181,182,184,194,199,212,213,278,279,280,281,282,283,284,285,286,287,288,289,290];
 foreach($focus as $id){
    $p=$products->get($id);if(!$p)continue;
    $uses=[];
    foreach($recipes as $r)foreach($r->items as $i)if((int)$i->ingredient_product_id===$id)$uses[]=['recipe'=>$r->id,'output_id'=>$r->product_id,'output'=>nameOf($r->product),'status'=>$r->status->value,'active'=>$r->is_active,'qty'=>$i->quantity];
    $mods=ModifierIngredientAdjustment::where('ingredient_product_id',$id)->with('modifier')->get()->filter(fn($a)=>$a->modifier?->is_active)->map(fn($a)=>['id'=>$a->modifier_id,'name'=>nameOf($a->modifier),'delta_stock'=>$a->stockQuantityDelta()])->values()->all();
    out('DEPENDENCY',detail($p)+['stock'=>$stockInfo($id),'recipe_uses'=>$uses,'active_modifier_uses'=>$mods]);
 }
 // Find possible cycles in the union of current draft/active recipes. Draft alternatives
 // can create false positives, so report paths as review, not proven active cycles.
 $edges=[];
 foreach($recipes as $r)foreach($r->items as $i)$edges[(int)$r->product_id][(int)$i->ingredient_product_id]=true;
 $cycles=[];$seen=[];$visiting=[];
 $walk=function(int $id,array $path)use(&$walk,&$cycles,&$seen,&$visiting,$edges){
    if(isset($visiting[$id])){$cycles[]=array_merge($path,[$id]);return;}
    if(isset($seen[$id]))return;
    $visiting[$id]=true;
    foreach(array_keys($edges[$id]??[]) as $child)$walk((int)$child,array_merge($path,[$id]));
    unset($visiting[$id]);$seen[$id]=true;
 };
 foreach(array_keys($edges) as $id)$walk((int)$id,[]);
 out('POTENTIAL_DRAFT_CYCLES',['paths'=>$cycles]);
 // Invoke the live read-only planning method on an unsaved order. Do not invoke checkout,
 // reserve, previewAvailability or confirmation, which can create inventory records.
 $service=$app->make(RestaurantOrderInventoryService::class);
 $planMethod=new ReflectionMethod($service,'buildPlan');
 foreach([152,177,160,161,162,163,164,169,170,208,209] as $id){
    $p=$products->get($id);if(!$p)continue;
    try{
        $order=new Order();$order->forceFill(['location_id'=>$location,'restaurant_service_type'=>'dine_in']);
        $item=new OrderItem();$item->forceFill(['id'=>-1,'product_id'=>$id,'product_variant_id'=>null,'quantity'=>1,'product_name'=>nameOf($p)]);
        $item->setRelation('product',$p);$item->setRelation('productVariant',null);$item->setRelation('modifiers',collect());
        $order->setRelation('items',collect([$item]));
        $plan=collect($planMethod->invoke($service,$order));
        out('LIVE_SALE_PLAN',['product_id'=>$id,'product'=>nameOf($p),'menu_modes'=>$menus->get($id,collect())->pluck('inventory_mode')->all(),'rows'=>$plan->map(fn($row)=>['id'=>$row['stock_product_id']??null,'source'=>$row['source']??null,'recipe_id'=>$row['recipe_id']??null,'qty'=>$row['consumed_quantity']??null])->values()->all()]);
    }catch(Throwable $e){out('SALE_PLAN_BLOCKED',['product_id'=>$id,'reason'=>$e->getMessage()]);}
 }
 $paths=['app/Services/Restaurant/RestaurantOrderInventoryService.php','app/Services/Production/ProductionInventoryService.php','app/Services/Production/ProductionService.php','app/Services/Production/RecipeService.php','app/Models/RecipeItem.php'];
 foreach($paths as $path)if(is_readable($path)){
    $source=file_get_contents($path);
    out('LIVE_SOURCE',['file'=>$path,'sha256'=>hash('sha256',$source),'review_guard'=>str_contains($source,'TISH_KITCHEN_REVIEW_REQUIRED'),'grossQuantity'=>str_contains($source,'grossQuantity('),'effectiveQuantity'=>str_contains($source,'effectiveQuantity('),'expiry_required_message'=>str_contains($source,'تاريخ انتهاء ناتج الإنتاج مطلوب')]);
 }
 out('SUMMARY',['location'=>$location,'current_recipes'=>$recipes->count(),'active_approved'=>$activeRecipes->count(),'reviewed'=>$recipes->whereIn('id',$reviewIds)->count(),'potential_cycles'=>count($cycles),'note'=>'Sale plans show current behavior only, not hypothetical activated drafts. Stock estimates are conservative and not full FEFO lifecycle tests.']);
}finally{DB::rollBack();}
echo 'SUCCESS: TISH RECIPE DEPENDENCY AND SALE PLAN AUDIT V6; NO DATABASE WRITES'.PHP_EOL;
