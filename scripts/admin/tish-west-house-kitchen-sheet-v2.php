<?php
// Kitchen sheet transcription: West House #152, draft #117 only.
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
$spec=[
    [136,'BRG-ING-TOAST',3,'piece','3 slices'],
    [288,'TISH-SEMI-LIGHT-MAYO-KG',0.050,'kg','Handwritten sauce quantity appears 50 g; confirm before approval'],
    [96,'BRG-ING-LETTUCE',0.050,'kg','50 g'],
    [97,'BRG-ING-TOMATO',0.050,'kg','50 g'],
    [142,'BRG-ING-AVOCADO',0.050,'kg','50 g'],
    [283,null,0.050,'kg','Egg mayonnaise prepared ingredient, 50 g'],
    [219,null,0.060,'kg','Two slices; handwritten 60 g interpreted as total; confirm smoked salami matches catalog'],
    [199,null,0.050,'kg','Chicken breast, 50 g'],
];
$expected=[136=>3.0,145=>0.020,96=>0.020,97=>0.030,142=>0.035,143=>1.0,116=>0.015,144=>0.035,86=>0.080];
$names=[283=>'بيض بالمايونيز - إنتاج داخلي',219=>'سلامي شرائح',199=>'صدر دجاج'];
$dir=storage_path('app/private/tish-raw-images');
if(!is_dir($dir)&&!mkdir($dir,0700,true))throw new RuntimeException('Cannot create audit directory');
$audit=$dir.'/west-house-sheet-'.now()->format('Ymd-His').'-'.bin2hex(random_bytes(3)).'.json';
$result=DB::transaction(function()use($actor,$spec,$expected,$names,$audit,$app){
    $target=Product::whereKey(152)->lockForUpdate()->firstOrFail();
    if($target->name!=='West House Sandwich'||$target->is_raw_material)throw new RuntimeException('Target identity mismatch');
    $recipe=Recipe::whereKey(117)->lockForUpdate()->firstOrFail();
    if((int)$recipe->product_id!==152||$recipe->status!==RecipeStatus::Draft||$recipe->is_active||$recipe->product_variant_id!==null||$recipe->productionBatches()->exists())throw new RuntimeException('Draft identity or historical use guard');
    $before=$recipe->items()->get();
    if(str_contains((string)$recipe->notes,'TISH_WEST_HOUSE_KITCHEN_SHEET_V2'))return ['status'=>'ALREADY_UPDATED','recipe_id'=>117];
    if($before->count()!==count($expected))throw new RuntimeException('Unexpected original item count');
    foreach($before as $item)if(!array_key_exists((int)$item->ingredient_product_id,$expected)||abs((float)$item->quantity-$expected[(int)$item->ingredient_product_id])>0.000001)throw new RuntimeException('Original draft has changed; no overwrite');
    $items=[];
    foreach($spec as [$id,$sku,$quantity,$unit,$note]){
        $p=Product::findOrFail($id);
        if(!$p->is_raw_material||($sku!==null&&$p->sku!==$sku)||isset($names[$id])&&($p->name_ar?:$p->name)!==$names[$id]||$p->getRawOriginal('unit')!==$unit)throw new RuntimeException('Ingredient identity/unit mismatch #'.$id);
        $items[]=['ingredient_product_id'=>$id,'quantity'=>$quantity,'expected_waste_percent'=>0,'notes'=>$note];
    }
    $notes=trim((string)$recipe->notes."\nTISH_WEST_HOUSE_KITCHEN_SHEET_V2\nTISH_KITCHEN_REVIEW_REQUIRED\nTranscribed from kitchen Club Sandwich sheet. Sauce handwriting interpreted as 50g; salami 2 slices / 60g total requires confirmation. Toast preparation uses butter but sheet gives no butter quantity; do not approve until confirmed. Check prepared egg mayonnaise and light mayo recipes and ingredient activation. Sheet cost 14.45 ILS is historical handwritten estimate only; do not set inventory costs or sale prices.");
    $updated=$app->make(RecipeService::class)->updateDraft($recipe,['name'=>'West House Sandwich - وصفة المطبخ','yield_quantity'=>1,'notes'=>$notes,'items'=>$items],$actor);
    $after=$updated->items()->get();
    if($after->count()!==8||$updated->status!==RecipeStatus::Draft||$updated->is_active)throw new RuntimeException('Unexpected updated draft state');
    foreach($spec as [$id,$sku,$qty])if(abs((float)$after->firstWhere('ingredient_product_id',$id)?->quantity-$qty)>0.000001)throw new RuntimeException('Quantity verification failed #'.$id);
    if(file_put_contents($audit,json_encode(['recipe_id'=>117,'before'=>$before->toArray(),'after'=>$after->toArray(),'source'=>'Kitchen handwritten Club Sandwich sheet; pending review'],JSON_UNESCAPED_UNICODE|JSON_PRETTY_PRINT|JSON_THROW_ON_ERROR),LOCK_EX)===false)throw new RuntimeException('Audit write failed');
    chmod($audit,0600);
    return ['status'=>'DRAFT_UPDATED','recipe_id'=>117,'items'=>$after->map->only(['ingredient_product_id','quantity','unit_snapshot','notes'])->all(),'audit'=>$audit];
});
echo json_encode($result,JSON_UNESCAPED_UNICODE|JSON_UNESCAPED_SLASHES|JSON_THROW_ON_ERROR).PHP_EOL;
foreach(Recipe::whereIn('product_id',[283,288])->with('items.ingredient')->get() as $r){
    echo 'PREPARATION_REVIEW '.json_encode(['recipe_id'=>$r->id,'product_id'=>$r->product_id,'status'=>$r->status->value,'active'=>$r->is_active,'yield'=>$r->yield_quantity,'ingredients'=>$r->items->map(fn($i)=>['id'=>$i->ingredient_product_id,'name'=>$i->ingredient?->name_ar?:$i->ingredient?->name,'quantity'=>$i->quantity,'unit'=>$i->unit_snapshot])->all()],JSON_UNESCAPED_UNICODE|JSON_UNESCAPED_SLASHES).PHP_EOL;
}
echo 'NO APPROVAL, STOCK, PRICES, BARCODES OR GOLDEN OMELET CHANGES'.PHP_EOL;
