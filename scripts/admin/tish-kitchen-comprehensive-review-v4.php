<?php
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
$spec=json_decode('[{"r":95,"p":278,"label":"ديناميت","sheet":"WA0003","items":[[116,200,"g"],[231,60,"g"],[230,30,"g"],[185,20,"g"],[265,15,"g"],[267,10,"g"],[266,5,"g"],[268,2,"g"]],"yield":0.342,"clear":true,"note":"342g theoretical, not measured; paprika read as smoked."},{"r":96,"p":281,"label":"صوص كريمي","sheet":"WA0004","items":[[116,1000,"g"],[275,1000,"g"]],"yield":2,"clear":true,"note":"Creamy sauce production; verify Golden Omelet links to this prepared product before activation."},{"r":97,"p":184,"label":"بصل مكرمل","sheet":"WA0006","items":[[98,100,"g"],[186,100,"g"],[187,20,"g"]],"yield":0.22,"clear":true,"note":"100g onion; check exact onion type if current recipe differs. 220g input, cooked yield unmeasured."},{"r":98,"p":182,"label":"سماش","sheet":"WA0007","items":[[101,350,"g"],[277,200,"g"]],"yield":0.55,"clear":false,"note":"Third line 100g is crossed out. Burger sauce may mean prepared #285 rather than #101; do not auto-rebind."},{"r":99,"p":285,"label":"برجر صوص / تيش","sheet":"WA0008","items":[[116,2000,"g"],[102,1000,"g"],[229,200,"g"],[99,200,"g"],[98,200,"g"],[268,20,"g"],[271,10,"g"],[272,10,"g"],[269,10,"g"]],"yield":3.65,"clear":true,"note":"Sheet says minced onion and white pepper below table; 3.65kg input."},{"r":101,"p":195,"label":"حلقات البصل","sheet":"WA0009","items":[[98,750,"g"],[111,100,"g"],[112,1000,"g"],[229,20,"g"],[271,1,"g"],[272,1,"g"],[274,1,"g"],[122,220,"g"]],"yield":30,"clear":false,"note":"30 pieces; water appears 220g, salt 1g; crossed-out lines excluded. Written 1872g total differs from ingredient sum. Check coating leftovers and actual yield; no unit conversion by guess."},{"r":102,"p":279,"label":"كوبن","sheet":"WA0003","items":[[116,2000,"g"],[185,1000,"g"],[229,50,"g"],[269,20,"g"],[230,10,"g"],[268,6,"g"],[267,270,"g"],[270,3,"g"],[269,10,"g"],[122,50,"g"]],"yield":3.419,"clear":false,"note":"Row 4 appears white pepper 20g, plus white pepper 10g below table; row 4 identity needs confirmation, do not sum or substitute automatically. Water 50g. 3.419kg is sum if both entries used."},{"r":103,"p":280,"label":"سيزر","sheet":"WA0004","items":[[266,10,"g"],[125,1,"medium lemon"],[141,20,"g"],[229,15,"g"],[99,10,"g"],[216,40,"g"],[192,5,"g"],[269,2,"g"],[122,20,"g"],[116,250,"g"]],"yield":null,"clear":false,"note":"One medium lemon, cheese overwritten (appears رومي), water 20g and mayo 250g below table. Oil/vinegar mass vs volume. Confirm cheese, lemon weight and yield."},{"r":104,"p":282,"label":"مطابقة صوص #282","sheet":"WA0010","items":[[289,200,"g"],[141,200,"g"],[266,15,"g"],[192,50,"g"],[274,10,"g"],[269,10,"g"],[273,10,"g"],[290,50,"g"],[122,50,"g"]],"yield":null,"clear":false,"note":"WA0010 upper title reads chimichurri, first ingredient unclear (may be حمص or حمض). Mapping to product #282 NOT confirmed. Check actual output name; never update based on this hypothesis."},{"r":105,"p":283,"label":"بيض بالمايونيز","sheet":"WA0005","items":[[143,3,"piece"],[116,100,"g"],[269,2,"g"]],"yield":null,"clear":true,"note":"252g recorded yield not weighed in sheet."},{"r":106,"p":284,"label":"كراميل صوص","sheet":"WA0007","items":[[186,1000,"g"],[222,500,"g"],[130,500,"g"],[276,5,"g"],[187,100,"g"]],"yield":2.105,"clear":false,"note":"Cream and milk listed by kg; check actual units and measured cooked output."},{"r":107,"p":286,"label":"مايونيز بالثوم","sheet":"WA0008","items":[[116,500,"g"],[266,30,"g"],[267,20,"ml"],[229,10,"g"],[141,10,"g"],[186,5,"g"],[274,4,"g"],[269,2,"g"],[122,15,"ml"]],"yield":null,"clear":false,"note":"Garlic form unspecified, lemon juice in mL but stock kg; olive oil in g but stock L. Water 15mL below table."},{"r":108,"p":181,"label":"أصابع جبنة","sheet":"WA0009","items":[[94,1000,"g"],[111,100,"g"],[143,1,"piece"],[112,1500,"g"],[130,100,"g"],[229,10,"g"],[272,1,"g"],[271,1,"g"],[274,1,"g"]],"yield":25,"clear":false,"note":"25 pieces; cheese 40g each and approx 50g after frying. 1.5kg breadcrumbs is stated prep quantity, not confirmed absorbed; milk weight/volume and coating loss need review."},{"r":109,"p":287,"label":"تشيكن سيزر","sheet":null,"items":[],"yield":null,"clear":false,"note":"No independent sheet in the eight unique pages for this recipe; keep existing draft."},{"r":110,"p":288,"label":"لايت مايو","sheet":"WA0005 and WA0010","items":[[139,50,"g"],[141,20,"g"],[265,20,"g"],[267,20,"g"],[116,250,"g"],[273,2,"g"]],"yield":0.362,"clear":false,"note":"Latest selected 362g theoretical draft already updated. WA0010: 500g mayo,100g feta,10g oregano,50g lemon juice,50g honey,50g oil; earlier sandwich sheet also differs. Confirm official version."},{"r":117,"p":152,"label":"ويست هاوس","sheet":"prior Club Sandwich sheet","items":[[136,3,"piece"],[288,50,"g"],[96,50,"g"],[97,50,"g"],[142,50,"g"],[283,50,"g"],[219,60,"g"],[199,50,"g"]],"yield":1,"clear":false,"note":"Already updated; sauce handwriting and salami total, butter for toast remain pending."},{"r":118,"p":177,"label":"جولدن أومليت","sheet":null,"items":[],"yield":null,"clear":false,"note":"No independent Golden Omelet sheet supplied in these pages. Creamy sauce #281 connection and cheese selection require verification."}]',true,512,JSON_THROW_ON_ERROR);
$mode=$argv[1]??'--audit';
if(!in_array($mode,['--audit','--apply-clear'],true))throw new RuntimeException('Use --audit or --apply-clear');
$actor=User::where('username','admin')->firstOrFail();
if(!$actor->isAdmin())throw new RuntimeException('Admin identity mismatch');
$dir=storage_path('app/private/tish-raw-images');
if(!is_dir($dir)&&!mkdir($dir,0700,true))throw new RuntimeException('Cannot create audit directory');
$report=[];$updated=0;
function itemRow($i):array{return ['id'=>(int)$i->ingredient_product_id,'name'=>$i->ingredient?->name_ar?:$i->ingredient?->name,'qty'=>(float)$i->quantity,'unit'=>$i->ingredient?->getRawOriginal('unit'),'snapshot'=>$i->unit_snapshot,'waste'=>$i->expected_waste_percent];}
foreach($spec as $s){
 try{
  $record=DB::transaction(function()use($s,$mode,$actor,$app,$dir){
    $r=Recipe::whereKey($s['r'])->lockForUpdate()->with('product','items.ingredient')->firstOrFail();
    if((int)$r->product_id!==$s['p'])throw new RuntimeException('Recipe output mismatch');
    $actual=$r->items->map(fn($i)=>itemRow($i))->all();
    $base=['recipe_id'=>$r->id,'product_id'=>$r->product_id,'output'=>$r->product?->name_ar?:$r->product?->name,'sheet'=>$s['sheet'],'sheet_items'=>$s['items'],'sheet_yield_reference'=>$s['yield'],'current_yield'=>$r->yield_quantity,'status'=>$r->status->value,'active'=>$r->is_active,'actual'=>$actual,'review'=>$s['note']];
    if(!$s['items'])return $base+['result'=>'NO_INDEPENDENT_SHEET'];
    if(!$s['clear'])return $base+['result'=>'REVIEW_REQUIRED'];
    // Only change unambiguous mass/pcs quantities; exact same ingredient set and units required.
    $expected=[];
    foreach($s['items'] as [$id,$qty,$unit]){
        if(isset($expected[$id]))throw new RuntimeException('Duplicate sheet ingredient');
        $expected[$id]=['qty'=>$unit==='g'?$qty/1000:$qty,'unit'=>$unit==='g'?'kg':'piece'];
    }
    $ids=array_column($actual,'id');sort($ids);$wanted=array_keys($expected);sort($wanted);
    if($ids!==$wanted)return $base+['result'=>'INGREDIENT_SET_DIFF_REVIEW'];
    $diff=[];
    foreach($actual as $a){
        $e=$expected[$a['id']];
        if($a['unit']!==$e['unit'])return $base+['result'=>'UNIT_DIFF_REVIEW'];
        if(abs($a['qty']-$e['qty'])>0.000001)$diff[]=['id'=>$a['id'],'from'=>$a['qty'],'to'=>$e['qty'],'unit'=>$e['unit']];
    }
    if(!$diff)return $base+['result'=>'QUANTITIES_MATCH','yield_requires_review'=>true];
    if($mode==='--audit')return $base+['result'=>'CLEAR_QUANTITY_DIFF','differences'=>$diff];
    if($r->status!==RecipeStatus::Draft||$r->is_active||$r->product_variant_id!==null||$r->productionBatches()->exists()||!str_contains((string)$r->notes,'TISH_KITCHEN_REVIEW_REQUIRED'))return $base+['result'=>'WRITE_BLOCKED_NOT_ORIGINAL_UNUSED_KITCHEN_DRAFT','differences'=>$diff];
    // Preserve all existing recipe-item details; only revise the quantities.
    $before=$r->items->map->getAttributes()->all();
    $beforeRecipe=$r->getAttributes();
    foreach($r->items as $item){
        $qty=$expected[(int)$item->ingredient_product_id]['qty'];
        if(abs((float)$item->quantity-$qty)>0.000001)$item->update(['quantity'=>$qty]);
    }
    $r->update(['notes'=>trim((string)$r->notes."\nTISH_KITCHEN_SHEET_REVIEW_V4: ".$s['sheet']."; quantities revised, yield retained pending measurement. ".$s['note'])]);
    $after=$r->items()->get();
    foreach($after as $i)if(abs((float)$i->quantity-$expected[(int)$i->ingredient_product_id]['qty'])>0.000001)throw new RuntimeException('Postwrite verification failed');
    $audit=$dir.'/kitchen-v4-r'.$r->id.'-'.now()->format('Ymd-His').'-'.bin2hex(random_bytes(3)).'.json';
    if(file_put_contents($audit,json_encode(['recipe_before'=>$beforeRecipe,'items_before'=>$before,'items_after'=>$after->map->getAttributes()->all(),'sheet'=>$s],JSON_UNESCAPED_UNICODE|JSON_PRETTY_PRINT|JSON_THROW_ON_ERROR),LOCK_EX)===false)throw new RuntimeException('Audit write failed');
    chmod($audit,0600);
    \App\Services\ActivityLogger::log(userId:(int)$actor->id,action:'recipe.kitchen_quantity_review',module:'recipes',recordType:'recipes',recordId:(int)$r->id,newValues:['differences'=>$diff,'source'=>$s['sheet'],'draft_only'=>true]);
    return $base+['result'=>'DRAFT_QUANTITIES_UPDATED','differences'=>$diff,'audit'=>$audit];
  });
 }catch(\Throwable $e){$record=['recipe_id'=>$s['r'],'result'=>'BLOCKED','reason'=>$e->getMessage()];}
 $report[]=$record;
 if($record['result']==='DRAFT_QUANTITIES_UPDATED')$updated++;
 echo json_encode($record,JSON_UNESCAPED_UNICODE|JSON_UNESCAPED_SLASHES|JSON_THROW_ON_ERROR).PHP_EOL;
}
$summary=array_count_values(array_column($report,'result'));
echo 'KITCHEN_REVIEW_SUMMARY '.json_encode($summary,JSON_UNESCAPED_UNICODE).PHP_EOL;
echo 'REVIEWED='.count($report).' UPDATED='.$updated.'; NO APPROVAL, STOCK, BARCODE, PRICE, PRODUCT OR YIELD CHANGES'.PHP_EOL;
