<?php
// Finish known fries draft; read-only recovery report for other missing sale recipes.
if(PHP_SAPI!=='cli')exit(1);
require getcwd().'/vendor/autoload.php';
$app=require getcwd().'/bootstrap/app.php';
$app->make(\Illuminate\Contracts\Console\Kernel::class)->bootstrap();
use App\Models\Product;
use App\Models\Recipe;
use App\Models\User;
use App\Services\Production\RecipeService;
use App\Enums\RecipeStatus;
use Illuminate\Support\Facades\DB;
function emit(string $tag,array $data):void{echo $tag.' '.json_encode($data,JSON_UNESCAPED_UNICODE|JSON_UNESCAPED_SLASHES|JSON_THROW_ON_ERROR).PHP_EOL;}
$actor=User::where('username','admin')->firstOrFail();
if(!$actor->isAdmin())throw new RuntimeException('Admin identity mismatch');
$mode=$argv[1]??'--audit';
if(!in_array($mode,['--audit','--save-fries-draft'],true))throw new RuntimeException('Unknown mode');
$dir=storage_path('app/private/tish-raw-images');
if($mode==='--save-fries-draft'){
 if(!is_dir($dir)&&!mkdir($dir,0700,true))throw new RuntimeException('Audit directory unavailable');
 $result=DB::transaction(function()use($actor,$app,$dir){
  $ps=Product::whereIn('id',[194,200])->orderBy('id')->lockForUpdate()->get()->keyBy('id');
  $raw=$ps->get(194);$sale=$ps->get(200);
  if(!$raw||!$raw->is_raw_material||$raw->sku!=='TISH-RAW-CRISPY-POTATO'||$raw->getRawOriginal('unit')!=='kg'||!$sale||$sale->is_raw_material||$sale->name!=='Fries'||$sale->getRawOriginal('unit')!=='dish'||$sale->activeVariants()->exists())throw new RuntimeException('Fries identity/unit guard');
  $existing=Recipe::where('product_id',200)->get();
  if($existing->isNotEmpty())return ['status'=>'EXISTING_RECIPE_PRESERVED','recipes'=>$existing->pluck('id')->all()];
  $recipe=$app->make(RecipeService::class)->create([
    'product_id'=>200,'name'=>'Fries - 150g serving','yield_quantity'=>1,
    'notes'=>"TISH_KITCHEN_REVIEW_REQUIRED\nTISH_FRIES_PORTION_V19\nUser confirmed 150g standalone fries portion. 80g lunch included portion and paid 150g extra handled separately; no lunch or modifier changes here. Existing finished fries stock requires reconciliation before recipe activation. Review frying oil and waste if applicable.",
    'items'=>[['ingredient_product_id'=>194,'quantity'=>.150,'expected_waste_percent'=>0,'notes'=>'150g per standalone plate']]
  ],$actor);
  $items=$recipe->items()->get();
  if($recipe->status!==RecipeStatus::Draft||$recipe->is_active||$items->count()!==1||(int)$items->first()->ingredient_product_id!==194||abs((float)$items->first()->quantity-.15)>0.000001)throw new RuntimeException('Fries draft verification failed');
  $audit=$dir.'/fries-portion-v19-'.now()->format('Ymd-His').'-'.bin2hex(random_bytes(3)).'.json';
  $report=['status'=>'DRAFT_CREATED','recipe_id'=>$recipe->id,'product_id'=>200,'ingredient_id'=>194,'qty_kg'=>.150,'audit'=>$audit];
  if(file_put_contents($audit,json_encode($report,JSON_UNESCAPED_UNICODE|JSON_PRETTY_PRINT|JSON_THROW_ON_ERROR),LOCK_EX)===false)throw new RuntimeException('Audit write failed');
  chmod($audit,0600);
  return $report;
 });
 emit('FRIES',$result);
}
$targets=[
166=>'/junior|j[ .-]*r[ .-]*tish|جونيور|جونيَر/iu',
170=>'/grill|grild|جريل|مشوي/iu',
208=>'/crispy|كرسبي|كريسبي|مقرمش/iu',
209=>'/buffalo|بافلو/iu',
165=>'/coleslaw|cole[ -]*slaw|كول[ -]*سلو/iu',
196=>'/onion[ -]*rings|حلقات.*بصل/iu',
197=>'/mozzarella|cheese[ -]*sticks|أصابع.*جبن|موزر[اي]لا/iu',
210=>'/wing|أجنحة|اجنحة/iu',
202=>'/buffalo|بافلو/iu',
172=>'/fanta|orange[ -]*soda|فانتا/iu',
173=>'/sunrise|صن[ -]*رايز|سان[ -]*رايز/iu',
174=>'/tish[ -]*green|جرين|غرين/iu',
175=>'/royal|رويال/iu',
176=>'/tish[ -]*fresh|فريش/iu',
198=>'/espresso|إسبريسو|اسبريسو/iu',
178=>'/mineral[ -]*water|مياه معدنية/iu',
];
if(DB::connection()->getDriverName()==='mysql')DB::statement('SET TRANSACTION READ ONLY');
DB::beginTransaction();
try{
 $products=Product::withTrashed()->get()->keyBy('id');
 $recipes=Recipe::withTrashed()->with('items.ingredient')->get()->groupBy('product_id');
 foreach($targets as $id=>$pattern){
  $target=$products->get($id);
  if(!$target||$target->trashed()||$target->is_raw_material)continue;
  $candidates=[];
  foreach($products as $p){
   if((int)$p->id===$id||!preg_match($pattern,$p->name.' '.$p->name_ar.' '.$p->sku))continue;
   $rs=$recipes->get($p->id,collect());
   if($rs->isEmpty()&&!$p->is_raw_material)continue;
   $candidates[]=['id'=>$p->id,'name'=>$p->name_ar?:$p->name,'en'=>$p->name,'raw'=>(bool)$p->is_raw_material,'deleted'=>$p->trashed(),'unit'=>$p->getRawOriginal('unit'),'recipes'=>$rs->map(fn($r)=>['id'=>$r->id,'status'=>$r->status->value,'deleted'=>$r->trashed(),'yield'=>$r->yield_quantity,'items'=>$r->items->map(fn($i)=>['id'=>$i->ingredient_product_id,'name'=>$i->ingredient?->name_ar?:$i->ingredient?->name,'qty'=>$i->quantity,'unit'=>$i->unit_snapshot])->all()])->values()->all()];
  }
  emit('RECOVERY_CANDIDATES',['target'=>$id,'name'=>$target->name_ar?:$target->name,'candidates'=>$candidates]);
 }
 foreach([104,181,195,194,87,199,200] as $id){
   $p=$products->get($id);if(!$p)continue;
   emit('KNOWN_COMPONENT',['id'=>$id,'name'=>$p->name_ar?:$p->name,'unit'=>$p->getRawOriginal('unit'),'recipes'=>$recipes->get($id,collect())->map(fn($r)=>['id'=>$r->id,'yield'=>$r->yield_quantity,'status'=>$r->status->value,'active'=>$r->is_active])->all()]);
 }
}finally{DB::rollBack();}
echo 'SUCCESS: FRIES DRAFT AND RECIPE RECOVERY REVIEW; NO STOCK, APPROVAL, MENU MODE OR PRICE CHANGES'.PHP_EOL;
