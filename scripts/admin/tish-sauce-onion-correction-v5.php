<?php
// Correct one confirmed transcription discrepancy; leave all other recipes untouched.
if(PHP_SAPI!=='cli')exit(1);
require getcwd().'/vendor/autoload.php';
$app=require getcwd().'/bootstrap/app.php';
$app->make(\Illuminate\Contracts\Console\Kernel::class)->bootstrap();
use App\Models\Product;
use App\Models\Recipe;
use App\Models\User;
use App\Enums\RecipeStatus;
use Illuminate\Support\Facades\DB;
$actor=User::where('username','admin')->firstOrFail();
if(!$actor->isAdmin())throw new RuntimeException('Admin identity mismatch');
$dir=storage_path('app/private/tish-raw-images');
if(!is_dir($dir)&&!mkdir($dir,0700,true))throw new RuntimeException('Cannot create audit directory');
$audit=$dir.'/tish-sauce-onion-'.now()->format('Ymd-His').'-'.bin2hex(random_bytes(3)).'.json';
$result=DB::transaction(function()use($actor,$audit){
    $r=Recipe::whereKey(99)->lockForUpdate()->firstOrFail();
    if((int)$r->product_id!==285||$r->status!==RecipeStatus::Draft||$r->is_active||$r->product_variant_id!==null||$r->productionBatches()->exists()||!str_contains((string)$r->notes,'TISH_KITCHEN_REVIEW_REQUIRED'))throw new RuntimeException('Only original unused kitchen draft #99 can be changed');
    $p=Product::whereKey(98)->firstOrFail();
    if(!$p->is_raw_material||$p->sku!=='BRG-ING-ONION'||$p->getRawOriginal('unit')!=='kg')throw new RuntimeException('Raw onion identity mismatch');
    $items=$r->items()->lockForUpdate()->get();
    if($items->where('ingredient_product_id',98)->count()===1&&$items->where('ingredient_product_id',184)->isEmpty()){
        if(abs((float)$items->firstWhere('ingredient_product_id',98)->quantity-.2)>0.000001)throw new RuntimeException('Onion quantity differs');
        return ['status'=>'ALREADY_CORRECT','recipe_id'=>99];
    }
    $expected=[116=>2,102=>1,229=>.2,99=>.2,184=>.2,268=>.02,271=>.01,272=>.01,269=>.01];
    if($items->count()!==count($expected)||abs((float)$r->yield_quantity-3.650)>0.000001)throw new RuntimeException('Draft changed; no overwrite');
    $seen=[];
    foreach($items as $i){
        $id=(int)$i->ingredient_product_id;
        if(isset($seen[$id])||!isset($expected[$id])||abs((float)$i->quantity-$expected[$id])>0.000001)throw new RuntimeException('Draft changed; no overwrite');
        $seen[$id]=true;
    }
    $before=$r->getAttributes();
    $beforeItems=$items->map->getAttributes()->all();
    $line=$items->firstWhere('ingredient_product_id',184);
    $line->update(['ingredient_product_id'=>98,'unit_snapshot'=>$p->unitDefinition?->symbol?:$p->unitDefinition?->displayName()?:$p->unit,'notes'=>trim((string)$line->notes."\nKitchen sheet WA0008 row 5: minced raw onion 200g, not caramelized onion.")]);
    $r->update(['notes'=>trim((string)$r->notes."\nTISH_KITCHEN_ONION_CORRECTION_V5: raw minced onion #98 replaces caramelized onion #184 at 0.200kg. Existing review guard and theoretical yield retained.")]);
    $after=$r->items()->get();
    if($after->count()!==9||$after->where('ingredient_product_id',184)->isNotEmpty()||$after->where('ingredient_product_id',98)->count()!==1||abs((float)$after->firstWhere('ingredient_product_id',98)->quantity-.2)>0.000001)throw new RuntimeException('Postwrite verification failed');
    if(file_put_contents($audit,json_encode(['recipe_before'=>$before,'items_before'=>$beforeItems,'recipe_after'=>$r->getAttributes(),'items_after'=>$after->map->getAttributes()->all()],JSON_UNESCAPED_UNICODE|JSON_PRETTY_PRINT|JSON_THROW_ON_ERROR),LOCK_EX)===false)throw new RuntimeException('Audit write failed');
    chmod($audit,0600);
    \App\Services\ActivityLogger::log(userId:(int)$actor->id,action:'recipe.kitchen_onion_corrected',module:'recipes',recordType:'recipes',recordId:99,oldValues:['ingredient_product_id'=>184,'quantity'=>.2],newValues:['ingredient_product_id'=>98,'quantity'=>.2]);
    return ['status'=>'DRAFT_UPDATED','recipe_id'=>99,'old_ingredient'=>184,'new_ingredient'=>98,'quantity_kg'=>.2,'audit'=>$audit];
});
echo json_encode($result,JSON_UNESCAPED_UNICODE|JSON_UNESCAPED_SLASHES|JSON_THROW_ON_ERROR).PHP_EOL;
echo 'NO APPROVAL, STOCK, PRICE, BARCODE, YIELD OR OTHER RECIPE CHANGES'.PHP_EOL;
