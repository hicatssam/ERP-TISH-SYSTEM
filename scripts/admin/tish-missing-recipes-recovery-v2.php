<?php
// Restore historical quantified drafts, and link prepared ingredients to current sale units.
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
$dir=storage_path('app/private/tish-raw-images');
if(!is_dir($dir)&&!mkdir($dir,0700,true))throw new RuntimeException('Audit directory unavailable');
$base=[83=>1,96=>.020,97=>.030,99=>.015,101=>.025,86=>.180];
$crispy=$base+[112=>.035,109=>.015];
$spec=[
 ['target'=>170,'name'=>'Grild Chicken Burger','unit'=>'piece','source'=>31,'old'=>17,'items'=>$base],
 ['target'=>208,'name'=>'Crispy Chicken Burger','unit'=>'piece','source'=>32,'old'=>18,'items'=>$crispy],
 ['target'=>209,'name'=>'Buffalo Ckicken Burger','unit'=>'piece','source'=>30,'old'=>23,'items'=>$crispy+[104=>.035]],
 ['target'=>196,'name'=>'Onion rings','unit'=>'piece','items'=>[195=>1],'prepared'=>101,'prepared_yield'=>30],
 ['target'=>197,'name'=>'Mozzarella finger','unit'=>'piece','items'=>[181=>1],'prepared'=>108,'prepared_yield'=>25],
 ['target'=>202,'name'=>'Buffalo sause','unit'=>'gram','items'=>[104=>.001],'source'=>58,'old'=>55,'source_items'=>[104=>.050]],
 ['target'=>210,'name'=>'Chicken Wings','unit'=>'dish','variant'=>1,'variant_name'=>'باربكيو صوص','source'=>8,'old'=>45,'items'=>[87=>.250,102=>.040,109=>.020]],
 ['target'=>210,'name'=>'Chicken Wings','unit'=>'dish','variant'=>2,'variant_name'=>'بافلو صوص','source'=>9,'old'=>46,'items'=>[87=>.250,104=>.040,109=>.020]],
];
$units=[83=>'piece',96=>'kg',97=>'kg',99=>'kg',101=>'kg',86=>'kg',112=>'kg',109=>'liter',104=>'kg',195=>'piece',181=>'piece',87=>'kg',102=>'kg'];
$ingredientNames=[83=>'خبز برجر',96=>'خس',97=>'طماطم',99=>'مخلل خيار',101=>'صوص برجر',86=>'فيليه دجاج',112=>'بقسماط',109=>'زيت قلي',104=>'صوص بافلو',195=>'حلقات بصل - مادة خام',181=>'أصابع جبنة',87=>'أجنحة دجاج خام',102=>'صوص باربكيو'];
function report(string $tag,array $data):void{echo $tag.' '.json_encode($data,JSON_UNESCAPED_UNICODE|JSON_UNESCAPED_SLASHES|JSON_THROW_ON_ERROR).PHP_EOL;}
function exactItems($items,array $expected):bool{
 if($items->count()!==count($expected))return false;
 $seen=[];
 foreach($items as $i){
  $id=(int)$i->ingredient_product_id;
  if(isset($seen[$id])||!isset($expected[$id])||abs((float)$i->quantity-$expected[$id])>0.000001)return false;
  $seen[$id]=true;
 }
 return true;
}
$created=0;$blocked=0;
foreach($spec as $s){
 try{
  $result=DB::transaction(function()use($s,$app,$actor,$dir,$units,$ingredientNames){
   $p=Product::whereKey($s['target'])->lockForUpdate()->firstOrFail();
   if(!$p->is_active||$p->is_raw_material||$p->name!==$s['name']||$p->getRawOriginal('unit')!==$s['unit'])throw new RuntimeException('Target identity/unit mismatch');
   $vid=$s['variant']??null;
   if($vid!==null){
    $v=$p->activeVariants()->whereKey($vid)->firstOrFail();
    if(($v->name_ar?:$v->name)!==$s['variant_name'])throw new RuntimeException('Variant identity mismatch');
   }elseif($p->activeVariants()->exists())throw new RuntimeException('Unexpected variants');
   $existing=Recipe::where('product_id',$p->id)->where(function($q)use($vid){$q->whereNull('product_variant_id');if($vid!==null)$q->orWhere('product_variant_id',$vid);})->get();
   if($existing->isNotEmpty())return ['status'=>'EXISTING_PRESERVED','recipe_ids'=>$existing->pluck('id')->all()];
   $source=null;$sourceItems=collect();
   if(isset($s['source'])){
    $old=Product::withTrashed()->findOrFail($s['old']);
    $source=Recipe::whereKey($s['source'])->lockForUpdate()->firstOrFail();
    if(!$old->trashed()||$old->is_raw_material||(int)$source->product_id!==$s['old']||$source->status!==RecipeStatus::Draft||$source->is_active||$source->product_variant_id!==null||abs((float)$source->yield_quantity-1)>0.000001)throw new RuntimeException('Historical source identity/status mismatch');
    $sourceItems=$source->items()->get();
    if(!exactItems($sourceItems,$s['source_items']??$s['items']))throw new RuntimeException('Historical source quantities changed');
    if($sourceItems->contains(fn($i)=>(float)$i->expected_waste_percent!==0.0))throw new RuntimeException('Historical source has waste requiring review');
   }
   if(isset($s['prepared'])){
    $prep=Recipe::findOrFail($s['prepared']);
    if((int)$prep->product_id!==array_key_first($s['items'])||abs((float)$prep->yield_quantity-$s['prepared_yield'])>0.000001||!$prep->items()->exists())throw new RuntimeException('Prepared component recipe mismatch');
   }
   $items=[];
   foreach($s['items'] as $id=>$qty){
    $raw=Product::findOrFail($id);
    if(!$raw->is_raw_material||$raw->getRawOriginal('unit')!==$units[$id]||($raw->name_ar?:$raw->name)!==$ingredientNames[$id])throw new RuntimeException('Ingredient identity/unit mismatch #'.$id);
    $oldLine=$sourceItems->firstWhere('ingredient_product_id',$id);
    $items[]=['ingredient_product_id'=>$id,'quantity'=>$qty,'expected_waste_percent'=>0,'stage'=>$oldLine?->stage,'notes'=>$oldLine?->notes];
   }
   $note="TISH_KITCHEN_REVIEW_REQUIRED\nTISH_MISSING_RECIPES_RECOVERY_V2\n";
   if($source)$note.="Restored historical draft #".$source->id.". Verify current kitchen portions, ingredient identity, and oil before approval. No historical record modified.";
   if(in_array($p->id,[170,208,209],true))$note.="\nHistorical chicken #86 and sauce #101 retained; confirm whether current chicken breast #199 and prepared TISH sauce #285 replace them. Included lunch fries 80g not added here; reconcile separately.";
   if(isset($s['prepared']))$note.="One prepared piece per sale stock unit, using component recipe #".$s['prepared'].". Confirm portion size, frying oil and finished stock reconciliation.";
   if($p->id===202)$note.="\nSale unit is gram: 1g = 0.001kg of #104. This is unit conversion only, not a 50g serving or a serving size change.";
   if($p->id===210)$note.="\nHistorical 250g wings + 40g sauce + 20mL oil per dish; verify current portion before approval.";
   $recipe=$app->make(RecipeService::class)->create(['product_id'=>$p->id,'product_variant_id'=>$vid,'name'=>$p->name.($vid!==null?' - '.$s['variant_name']:'').' - مسودة المطبخ','yield_quantity'=>1,'notes'=>$note,'items'=>$items],$actor);
   if($recipe->status!==RecipeStatus::Draft||$recipe->is_active||!exactItems($recipe->items()->get(),$s['items'])||$recipe->product_variant_id!==$vid)throw new RuntimeException('Postwrite validation failed');
   $audit=$dir.'/recipe-recovery-v2-'.$recipe->id.'-'.now()->format('Ymd-His').'-'.bin2hex(random_bytes(3)).'.json';
   $result=['status'=>'DRAFT_CREATED','recipe_id'=>$recipe->id,'source_recipe'=>$source?->id,'items'=>$recipe->items()->with('ingredient')->get()->map(fn($i)=>['id'=>$i->ingredient_product_id,'name'=>$i->ingredient?->name_ar,'qty'=>$i->quantity,'unit'=>$i->unit_snapshot])->all(),'audit'=>$audit];
   if(file_put_contents($audit,json_encode(['spec'=>$s,'result'=>$result],JSON_UNESCAPED_UNICODE|JSON_PRETTY_PRINT|JSON_THROW_ON_ERROR),LOCK_EX)===false)throw new RuntimeException('Audit write failed');
   chmod($audit,0600);
   return $result;
  });
  if($result['status']==='DRAFT_CREATED')$created++;
  report('RECIPE',['product_id'=>$s['target'],'variant_id'=>$s['variant']??null]+$result);
 }catch(Throwable $e){$blocked++;report('BLOCKED',['product_id'=>$s['target'],'variant_id'=>$s['variant']??null,'reason'=>$e->getMessage()]);}
}
$remaining=[];
foreach(Product::where('is_raw_material',false)->where('is_active',true)->orderBy('id')->get() as $p){
 $recipes=Recipe::where('product_id',$p->id)->where(fn($q)=>$q->where('status','draft')->orWhere(fn($q)=>$q->where('status','approved')->where('is_active',true)))->get();
 if($recipes->isEmpty())$remaining[]=['id'=>$p->id,'name'=>$p->name_ar?:$p->name];
 foreach($p->activeVariants()->get() as $v)if(!$recipes->contains(fn($r)=>$r->product_variant_id===null||(int)$r->product_variant_id===(int)$v->id))report('VARIANT_MISSING',['id'=>$p->id,'variant_id'=>$v->id,'name'=>$v->name_ar?:$v->name]);
}
report('REMAINING_PRODUCTS',$remaining);
report('SUMMARY',['drafts_created'=>$created,'blocked'=>$blocked,'products_without_current_recipes'=>count($remaining)]);
echo 'NO STOCK, APPROVAL, PRICE, MENU MODE OR HISTORICAL RECIPE CHANGES'.PHP_EOL;
