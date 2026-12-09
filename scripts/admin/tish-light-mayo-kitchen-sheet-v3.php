<?php
// Latest kitchen sheet: Light Mayo #288 / draft #110; verify Egg Mayo #105.
if(PHP_SAPI!=='cli')exit(1);
require getcwd().'/vendor/autoload.php';
$app=require getcwd().'/bootstrap/app.php';
$app->make(\Illuminate\Contracts\Console\Kernel::class)->bootstrap();
use App\Models\Product;
use App\Models\Recipe;
use App\Models\User;
use App\Enums\RecipeStatus;
use App\Services\Production\RecipeService;
use Illuminate\Support\Facades\DB;
$actor=User::where('username','admin')->firstOrFail();
if(!$actor->isAdmin())throw new RuntimeException('Admin identity mismatch');
$marker='TISH_LIGHT_MAYO_LATEST_SHEET_V3';
$dir=storage_path('app/private/tish-raw-images');
if(!is_dir($dir)&&!mkdir($dir,0700,true))throw new RuntimeException('Cannot create audit directory');
$audit=$dir.'/light-mayo-sheet-'.now()->format('Ymd-His').'-'.bin2hex(random_bytes(3)).'.json';
$beforeExpected=[116=>0.500,139=>0.100,273=>0.010,267=>0.050,265=>0.050,141=>0.055];
// Preserve source weights explicitly. Oil conversion is provisional using previous draft ratio (50g -> 55mL).
$spec=[
    [139,'BRG-ING-FETA',0.050,'kg','50 g feta from latest kitchen sheet'],
    [141,'BRG-ING-OLIVE-OIL',0.022,'liter','20 g olive oil; provisional 22 mL using prior draft conversion; verify actual density'],
    [265,'TISH-RAW-HONEY',0.020,'kg','20 g honey'],
    [267,'TISH-RAW-LEMON-JUICE',0.020,'kg','Sheet says lemon, 20 g; provisionally mapped to existing lemon juice ingredient; verify'],
    [116,'BRG-ING-MAYO',0.250,'kg','250 g mayonnaise'],
    [273,'TISH-RAW-OREGANO',0.002,'kg','2 g oregano'],
];
$result=DB::transaction(function()use($app,$actor,$marker,$audit,$beforeExpected,$spec){
    $product=Product::whereKey(288)->lockForUpdate()->firstOrFail();
    if(!$product->is_raw_material||$product->sku!=='TISH-SEMI-LIGHT-MAYO-KG'||$product->getRawOriginal('unit')!=='kg')throw new RuntimeException('Light mayo output identity/unit mismatch');
    $r=Recipe::whereKey(110)->lockForUpdate()->firstOrFail();
    if((int)$r->product_id!==288||$r->status!==RecipeStatus::Draft||$r->is_active||$r->product_variant_id!==null||$r->productionBatches()->exists())throw new RuntimeException('Recipe 110 must be unused inactive draft');
    if(str_contains((string)$r->notes,$marker))return ['status'=>'ALREADY_UPDATED','recipe_id'=>110];
    $old=$r->items()->get();
    if($old->count()!==count($beforeExpected)||abs((float)$r->yield_quantity-0.760)>0.000001)throw new RuntimeException('Unexpected previous draft; no overwrite');
    foreach($old as $i)if(!isset($beforeExpected[(int)$i->ingredient_product_id])||abs((float)$i->quantity-$beforeExpected[(int)$i->ingredient_product_id])>0.000001)throw new RuntimeException('Previous draft has changed');
    $items=[];
    foreach($spec as [$id,$sku,$qty,$unit,$note]){
        $p=Product::findOrFail($id);
        if(!$p->is_raw_material||$p->sku!==$sku||$p->getRawOriginal('unit')!==$unit)throw new RuntimeException('Ingredient identity/unit mismatch #'.$id);
        $items[]=['ingredient_product_id'=>$id,'quantity'=>$qty,'expected_waste_percent'=>0,'notes'=>$note];
    }
    $before=$r->getAttributes();
    $notes=trim((string)$r->notes."\n".$marker."\nTISH_KITCHEN_REVIEW_REQUIRED\nLatest individual kitchen sheet: feta 50g, olive oil 20g, honey 20g, lemon 20g, mayo 250g, oregano 2g. Earlier kitchen sheets differ in ratios. Latest sheet used for draft only. Oil temporarily 0.022L based on previous 50g/55mL conversion, and lemon temporarily mapped to lemon juice. Yield 0.362kg is theoretical ingredient weight, not measured production output. Confirm chosen sheet, oil conversion, lemon form and actual yield before approval. Handwritten total cost 6.79 ILS is historical reference only.");
    $updated=$app->make(RecipeService::class)->updateDraft($r,['name'=>$r->name,'yield_quantity'=>0.362,'notes'=>$notes,'items'=>$items],$actor);
    $after=$updated->items()->get();
    if($after->count()!==6||$updated->status!==RecipeStatus::Draft||$updated->is_active||abs((float)$updated->yield_quantity-0.362)>0.000001)throw new RuntimeException('Unexpected draft state');
    foreach($spec as [$id,$sku,$qty])if(abs((float)$after->firstWhere('ingredient_product_id',$id)?->quantity-$qty)>0.000001)throw new RuntimeException('Quantity verification failed #'.$id);
    if(file_put_contents($audit,json_encode(['recipe_id'=>110,'before_recipe'=>$before,'before_items'=>$old->toArray(),'after_recipe'=>$updated->getAttributes(),'after_items'=>$after->toArray(),'source'=>'latest individual light mayo and egg mayo kitchen sheet','provisional'=>['oil_liter'=>0.022,'yield_kg'=>0.362,'lemon'=>'juice mapping pending confirmation']],JSON_UNESCAPED_UNICODE|JSON_PRETTY_PRINT|JSON_THROW_ON_ERROR),LOCK_EX)===false)throw new RuntimeException('Audit write failed');
    chmod($audit,0600);
    return ['status'=>'DRAFT_UPDATED','recipe_id'=>110,'yield_kg'=>$updated->yield_quantity,'items'=>$after->map->only(['ingredient_product_id','quantity','unit_snapshot','notes'])->all(),'audit'=>$audit];
});
echo json_encode($result,JSON_UNESCAPED_UNICODE|JSON_UNESCAPED_SLASHES|JSON_THROW_ON_ERROR).PHP_EOL;
$egg=Recipe::with('items.ingredient')->findOrFail(105);
$expected=[143=>3.0,116=>0.100,269=>0.002];
$match=(int)$egg->product_id===283&&$egg->items->count()===3;
foreach($egg->items as $i)if(!isset($expected[(int)$i->ingredient_product_id])||abs((float)$i->quantity-$expected[(int)$i->ingredient_product_id])>0.000001)$match=false;
echo 'EGG_MAYO '.json_encode(['recipe_id'=>105,'matches_sheet'=>$match,'yield'=>$egg->yield_quantity,'status'=>$egg->status->value,'active'=>$egg->is_active],JSON_UNESCAPED_UNICODE).PHP_EOL;
echo 'NO RECIPE APPROVAL, INVENTORY, PRICE, BARCODE OR OTHER RECIPE CHANGES'.PHP_EOL;
