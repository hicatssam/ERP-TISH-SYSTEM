<?php
// London Baguette: provisional 36g pastrami slice, consumed from original kg material.
if(PHP_SAPI!=='cli')exit(1);
require getcwd().'/vendor/autoload.php';
$app=require getcwd().'/bootstrap/app.php';
$app->make(\Illuminate\Contracts\Console\Kernel::class)->bootstrap();
use App\Models\Product;
use App\Models\Recipe;
use App\Models\User;
use App\Enums\RecipeStatus;
use App\Services\ActivityLogger;
use Illuminate\Support\Facades\DB;
$actor=User::where('username','admin')->firstOrFail();
if(!$actor->isAdmin())throw new RuntimeException('Admin identity mismatch');
$dir=storage_path('app/private/tish-raw-images');
if(!is_dir($dir)&&!mkdir($dir,0700,true))throw new RuntimeException('Audit directory unavailable');
$audit=$dir.'/london-pastrami-weight-'.now()->format('Ymd-His').'-'.bin2hex(random_bytes(3)).'.json';
$result=DB::transaction(function()use($actor,$audit){
    $products=Product::whereIn('id',[144,158,291])->orderBy('id')->lockForUpdate()->get()->keyBy('id');
    $bulk=$products->get(144);$target=$products->get(158);$slice=$products->get(291);
    if(!$bulk||!$bulk->is_raw_material||$bulk->getRawOriginal('unit')!=='kg'||!str_contains((string)$bulk->name_ar,'بسطرمة'))throw new RuntimeException('Bulk material mismatch');
    if(!$slice||$slice->sku!=='TISH-RAW-PASTRAMI-SLICE'||!$slice->is_raw_material||$slice->getRawOriginal('unit')!=='piece')throw new RuntimeException('Slice identity mismatch');
    if(!$target||$target->is_raw_material||$target->name!=='London Bageat')throw new RuntimeException('London product mismatch');
    $r=Recipe::whereKey(119)->lockForUpdate()->firstOrFail();
    if((int)$r->product_id!==158||$r->status!==RecipeStatus::Draft||$r->is_active||$r->product_variant_id!==null||$r->productionBatches()->exists()||!str_contains((string)$r->notes,'TISH_LONDON_BAGUETTE_SLICE_V1')||abs((float)$r->yield_quantity-1)>0.000001)throw new RuntimeException('Expected unused London draft');
    $items=$r->items()->lockForUpdate()->get();
    $done=str_contains((string)$r->notes,'TISH_LONDON_PASTRAMI_WEIGHT_V2');
    $expected=[138=>1,288=>.03,96=>.03,97=>.03,179=>2,199=>.05]+($done?[144=>.036]:[291=>1]);
    if($items->count()!==7)throw new RuntimeException('Draft item count changed');
    $seen=[];
    foreach($items as $i){
        $id=(int)$i->ingredient_product_id;
        if(isset($seen[$id])||!isset($expected[$id])||abs((float)$i->quantity-$expected[$id])>0.000001)throw new RuntimeException('Draft quantities changed; no overwrite');
        $seen[$id]=true;
    }
    if($done)return ['status'=>'ALREADY_UPDATED','recipe_id'=>119,'ingredient_id'=>144,'quantity_kg'=>.036];
    $before=['recipe'=>$r->getAttributes(),'items'=>$items->map->getAttributes()->all()];
    $line=$items->firstWhere('ingredient_product_id',291);
    if((float)$line->expected_waste_percent!==0.0)throw new RuntimeException('Slice waste changed');
    $line->update(['ingredient_product_id'=>144,'quantity'=>.036,'unit_snapshot'=>$bulk->unitDefinition?->symbol?:$bulk->unitDefinition?->displayName()?:$bulk->unit,'notes'=>'One pastrami slice, provisionally estimated by user as 36 g. Confirm actual slice weight before approval.']);
    $r->update(['notes'=>trim((string)$r->notes."\nTISH_LONDON_PASTRAMI_WEIGHT_V2\nTISH_KITCHEN_REVIEW_REQUIRED\nSupersedes prior separate-slice instruction for London: use bulk pastrami #144 at 0.036kg per sandwich (one estimated 36g slice). Product #291 retained unchanged; no stock conversion or transfer. Actual slice weight pending confirmation.")]);
    $after=$r->items()->get();
    if($after->count()!==7||$after->where('ingredient_product_id',291)->isNotEmpty()||$after->where('ingredient_product_id',144)->count()!==1||abs((float)$after->firstWhere('ingredient_product_id',144)->quantity-.036)>0.000001)throw new RuntimeException('Postwrite verification failed');
    if(file_put_contents($audit,json_encode(['before'=>$before,'after'=>['recipe'=>$r->getAttributes(),'items'=>$after->map->getAttributes()->all()]],JSON_UNESCAPED_UNICODE|JSON_PRETTY_PRINT|JSON_THROW_ON_ERROR),LOCK_EX)===false)throw new RuntimeException('Audit write failed');
    chmod($audit,0600);
    ActivityLogger::log(userId:(int)$actor->id,action:'recipe.london_pastrami_weight_corrected',module:'recipes',recordType:'recipes',recordId:119,oldValues:['ingredient_product_id'=>291,'quantity'=>1],newValues:['ingredient_product_id'=>144,'quantity'=>.036,'provisional'=>true]);
    return ['status'=>'DRAFT_UPDATED','recipe_id'=>119,'ingredient_id'=>144,'quantity_kg'=>.036,'slice_product_preserved'=>291,'audit'=>$audit];
});
echo json_encode($result,JSON_UNESCAPED_UNICODE|JSON_UNESCAPED_SLASHES|JSON_THROW_ON_ERROR).PHP_EOL;
echo 'NO INVENTORY, PRICE, BARCODE, PRODUCT DELETION, MENU MODE OR APPROVAL CHANGES'.PHP_EOL;
