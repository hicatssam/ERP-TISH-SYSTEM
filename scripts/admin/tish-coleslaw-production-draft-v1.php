<?php
// Save incomplete coleslaw production draft, never assume sale portion.
if(PHP_SAPI!=='cli')exit(1);
require getcwd().'/vendor/autoload.php';
$app=require getcwd().'/bootstrap/app.php';
$app->make(\Illuminate\Contracts\Console\Kernel::class)->bootstrap();
use App\Models\Product;
use App\Models\Recipe;
use App\Models\User;
use App\Enums\RecipeStatus;
use App\Services\ProductCodeService;
use App\Services\Production\RecipeService;
use Illuminate\Support\Facades\DB;
$actor=User::where('username','admin')->firstOrFail();
if(!$actor->isAdmin())throw new RuntimeException('Admin identity mismatch');
$dir=storage_path('app/private/tish-raw-images');
if(!is_dir($dir)&&!mkdir($dir,0700,true))throw new RuntimeException('Audit directory unavailable');
$result=DB::transaction(function()use($app,$actor,$dir){
 $sale=Product::whereKey(165)->lockForUpdate()->firstOrFail();
 if($sale->is_raw_material||$sale->name!=='Coleslaw Salad'||$sale->getRawOriginal('unit')!=='dish')throw new RuntimeException('Sale product identity mismatch');
 $spec=[114=>[1.5,'ملفوف'],188=>[.5,'ملفوف أحمر'],115=>[.5,'جزر'],186=>[.2,'سكر'],116=>[.8,'مايونيز'],274=>[.005,'ملح'],189=>[.1,'زبيب'],190=>[.1,'لوز محمص'],191=>[.1,'عين جمل محمص']];
 $items=[];
 foreach($spec as $id=>[$qty,$name]){
  $p=Product::findOrFail($id);
  if(!$p->is_raw_material||$p->getRawOriginal('unit')!=='kg'||!str_contains((string)$p->name_ar,$name))throw new RuntimeException('Ingredient identity mismatch #'.$id);
  $items[]=['ingredient_product_id'=>$id,'quantity'=>$qty,'expected_waste_percent'=>0];
 }
 $base=Product::findOrFail(288);
 if(!$base->is_raw_material||$base->getRawOriginal('unit')!=='kg')throw new RuntimeException('Prepared material template mismatch');
 $sku='TISH-SEMI-COLESLAW-KG';
 $out=Product::withTrashed()->where('sku',$sku)->lockForUpdate()->first();
 $created=false;
 if(!$out){
  $candidates=Product::withTrashed()->where('is_raw_material',true)->get()->filter(fn($p)=>preg_match('/coleslaw|cole[ -]*slaw|كول\s*سلو|كوا\s*سلو/iu',$p->name.' '.$p->name_ar.' '.$p->sku));
  if($candidates->isNotEmpty())throw new RuntimeException('Existing coleslaw material requires review: '.$candidates->pluck('id')->implode(','));
  $codes=$app->make(ProductCodeService::class);
  if(!$codes->skuAvailable($sku))throw new RuntimeException('SKU unavailable');
  $out=Product::create(['category_id'=>$base->category_id,'name'=>'Coleslaw Bulk','name_ar'=>'كول سلو - إنتاج داخلي','sku'=>$sku,'barcode'=>$codes->generateEan13(),'unit'=>'kg','unit_id'=>$base->unit_id,'product_type'=>$base->product_type,'base_selling_price'=>0,'is_raw_material'=>true,'is_active'=>false,'tracks_batch'=>true,'tracks_expiry'=>true,'image'=>null,'description'=>'Incomplete production draft; actual yield, portion and unresolved ingredients pending.']);
  $created=true;
 }
 if($out->trashed()||!$out->is_raw_material||$out->getRawOriginal('unit')!=='kg')throw new RuntimeException('Output identity mismatch');
 $rs=Recipe::where('product_id',$out->id)->get();
 if($rs->isNotEmpty())return ['status'=>'EXISTING_PRESERVED','output_id'=>$out->id,'recipe_ids'=>$rs->pluck('id')->all()];
 $notes="TISH_KITCHEN_REVIEW_REQUIRED\nTISH_COLESLAW_INCOMPLETE_DRAFT_V1\nKitchen sheet WA0013. Confirmed quantities: white cabbage 1500g, red cabbage 500g, carrot 500g, sugar 200g, mayo 800g, salt 5g, raisins 100g, roasted almonds 100g, roasted walnuts 100g. PENDING NOT INCLUDED IN ITEM LINES: vinegar 150g (stock #192 in liters; conversion required); citric acid / حمض ليمون 5g (identity and material ID pending); row 9 appears سيرج 20g (identity and unit pending; do not assume sumac). Full written inputs 3980g. Provisional yield 3.5kg interpreted from handwritten footer, not measured or confirmed. Sheet cost 62 ILS reference only. Serving size unknown: do not create or activate sale recipe #165 until confirmed. Incomplete draft, no production or sale deduction.";
 $r=$app->make(RecipeService::class)->create(['product_id'=>$out->id,'name'=>'Coleslaw - مسودة تحضير كول سلو غير مكتملة','yield_quantity'=>3.5,'notes'=>$notes,'items'=>$items],$actor);
 if($r->status!==RecipeStatus::Draft||$r->is_active||$r->items()->count()!==9)throw new RuntimeException('Draft verification failed');
 $audit=$dir.'/coleslaw-draft-'.now()->format('Ymd-His').'-'.bin2hex(random_bytes(3)).'.json';
 $report=['status'=>'INCOMPLETE_PRODUCTION_DRAFT_SAVED','sale_product_id'=>165,'output_id'=>$out->id,'output_created'=>$created,'barcode'=>$out->barcode,'recipe_id'=>$r->id,'linked_items'=>9,'pending_items'=>3,'provisional_yield_kg'=>3.5,'sale_portion'=>null,'image_present'=>(bool)$out->image,'audit'=>$audit];
 if(file_put_contents($audit,json_encode(['report'=>$report,'notes'=>$notes,'items'=>$r->items()->get()->toArray()],JSON_UNESCAPED_UNICODE|JSON_PRETTY_PRINT|JSON_THROW_ON_ERROR),LOCK_EX)===false)throw new RuntimeException('Audit write failed');
 chmod($audit,0600);
 return $report;
});
echo json_encode($result,JSON_UNESCAPED_UNICODE|JSON_UNESCAPED_SLASHES|JSON_THROW_ON_ERROR).PHP_EOL;
echo 'NO APPROVAL, STOCK, SALE RECIPE, MENU MODE OR PRICE CHANGES'.PHP_EOL;
