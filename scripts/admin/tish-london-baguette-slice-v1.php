<?php
// London Baguette: count pastrami by slice, not kg. Draft only.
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
use Illuminate\Support\Facades\Storage;
$actor=User::where('username','admin')->firstOrFail();
if(!$actor->isAdmin())throw new RuntimeException('Admin identity mismatch');
$dir=storage_path('app/private/tish-raw-images');
if(!is_dir($dir)&&!mkdir($dir,0700,true))throw new RuntimeException('Audit directory unavailable');
$stamp=now()->format('Ymd-His').'-'.bin2hex(random_bytes(3));
$audit=$dir.'/london-baguette-'.$stamp.'.json';
$creditsPath=$dir.'/batch-london-pastrami-'.$stamp.'.json';
$result=DB::transaction(function()use($app,$actor,$audit,$dir,$creditsPath){
    $matches=Product::where('is_raw_material',false)->get()->filter(fn($p)=>preg_match('/london|لندن/iu',$p->name.' '.$p->name_ar)&&preg_match('/baguette|baget|bagette|باجيت|باغيت|بكيت|بجيت/iu',$p->name.' '.$p->name_ar));
    if($matches->count()!==1)throw new RuntimeException('Expected one London Baguette product; matches: '.json_encode($matches->map->only(['id','name','name_ar'])->values()->all(),JSON_UNESCAPED_UNICODE));
    $target=Product::whereKey($matches->first()->id)->lockForUpdate()->firstOrFail();
    if($target->activeVariants()->exists())throw new RuntimeException('Variant selection required');
    $drafts=Recipe::where('product_id',$target->id)->where('status','draft')->lockForUpdate()->get();
    if($drafts->count()>1)throw new RuntimeException('Multiple current drafts; review IDs: '.$drafts->pluck('id')->implode(','));
    $draft=$drafts->first();
    if($draft&&($draft->is_active||$draft->product_variant_id!==null||$draft->productionBatches()->exists()))throw new RuntimeException('Existing draft cannot be safely edited');
    $source=Product::whereKey(144)->lockForUpdate()->firstOrFail();
    $piece=Product::findOrFail(179);
    if(!$source->is_raw_material||$source->getRawOriginal('unit')!=='kg'||!str_contains((string)$source->name_ar,'بسطرمة')||!$piece->is_raw_material||$piece->getRawOriginal('unit')!=='piece')throw new RuntimeException('Source or piece unit identity mismatch');
    $codes=$app->make(ProductCodeService::class);
    $existing=Product::withTrashed()->where('sku','TISH-RAW-PASTRAMI-SLICE')->lockForUpdate()->first();
    $created=false;$credit=null;
    if(!$existing){
        $other=Product::where('is_raw_material',true)->where('unit','piece')->get()->filter(fn($p)=>preg_match('/pastrami|pastirma|بسطرم/iu',$p->name.' '.$p->name_ar));
        if($other->count()>1)throw new RuntimeException('Multiple existing pastrami slice candidates');
        $existing=$other->first();
    }
    if(!$existing){
        $sku='TISH-RAW-PASTRAMI-SLICE';
        if(!$codes->skuAvailable($sku))throw new RuntimeException('Slice SKU occupied');
        // Reuse the original image only if its attribution is available.
        $image=null;
        foreach(glob($dir.'/batch-*.json')?:[] as $file){
            if(!is_readable($file))continue;
            foreach(json_decode(file_get_contents($file),true)?:[] as $entry){
                if((int)($entry['id']??0)===144&&($entry['path']??null)===$source->image&&$source->image&&Storage::disk('public')->exists($source->image)){
                    $image=$source->image;$credit=$entry;break 2;
                }
            }
        }
        $existing=Product::create([
            'category_id'=>$source->category_id,'brand_id'=>$source->brand_id,
            'name'=>'Pastrami Slice','name_ar'=>'بسطرمة شرائح','sku'=>$sku,'barcode'=>$codes->generateEan13(),
            'unit'=>'piece','unit_id'=>$piece->unit_id,'product_type'=>$source->product_type,
            'base_selling_price'=>0,'is_raw_material'=>true,'is_active'=>false,
            'tracks_batch'=>$source->tracks_batch,'tracks_expiry'=>$source->tracks_expiry,'image'=>$image,
            'description'=>'Separate slice-counted ingredient. No conversion from bulk kg or opening stock until physically counted / measured.',
        ]);
        $created=true;
        if($credit){$credit['id']=(int)$existing->id;$credit['name']=$existing->name_ar;}
    }
    if($existing->trashed()||!$existing->is_raw_material||$existing->getRawOriginal('unit')!=='piece'||!preg_match('/pastrami|pastirma|بسطرم/iu',$existing->name.' '.$existing->name_ar)||!$codes->isValidEan13((string)$existing->barcode)||!$codes->barcodeAvailable((string)$existing->barcode,(int)$existing->id))throw new RuntimeException('Existing slice product requires review');
    $spec=[
        [138,1,'piece','باغيت','One baguette per sandwich assumed; confirm before approval'],
        [288,.030,'kg','لايت مايو','30 g prepared sauce'],
        [96,.030,'kg','خس','30 g lettuce'],
        [97,.030,'kg','طماطم','30 g tomato'],
        [(int)$existing->id,1,'piece','بسطرم','One pastrami slice, no assumed weight'],
        [179,2,'piece','شيدر أبيض','Two white cheddar slices'],
        [199,.050,'kg','صدر دجاج','50 g chicken breast'],
    ];
    $items=[];
    foreach($spec as [$id,$qty,$unit,$name,$note]){
        $p=Product::findOrFail($id);
        if(!$p->is_raw_material||$p->getRawOriginal('unit')!==$unit||!str_contains((string)$p->name_ar,$name))throw new RuntimeException('Ingredient identity/unit mismatch #'.$id);
        $items[]=['ingredient_product_id'=>$id,'quantity'=>$qty,'expected_waste_percent'=>0,'notes'=>$note];
    }
    $before=$draft?['recipe'=>$draft->getAttributes(),'items'=>$draft->items()->get()->map->getAttributes()->all()]:null;
    $marker='TISH_LONDON_BAGUETTE_SLICE_V1';
    if($draft&&str_contains((string)$draft->notes,$marker)){
        $expected=collect($items)->keyBy('ingredient_product_id');
        $actual=$draft->items()->get();
        if($actual->count()!==count($items)||$actual->contains(fn($i)=>!$expected->has($i->ingredient_product_id)||abs((float)$i->quantity-(float)$expected[$i->ingredient_product_id]['quantity'])>0.000001))throw new RuntimeException('London draft changed since installation');
        return ['status'=>'ALREADY_UPDATED','product_id'=>$target->id,'recipe_id'=>$draft->id,'slice_id'=>$existing->id];
    }
    $notes=trim((string)$draft?->notes."\n".$marker."\nTISH_KITCHEN_REVIEW_REQUIRED\nUser supplied London Baguette recipe: light mayo 30g, lettuce 30g, tomato 30g, pastrami one slice, white cheddar two slices, chicken breast 50g. One baguette assumed. Pastrami slices are counted separately from kg stock #144; no opening stock or conversion performed. Prevent double counting of bulk and slice inventory. Confirm bread quantity and slice count/cost/lot before approval.");
    $data=['product_id'=>$target->id,'name'=>'London Baguette - وصفة المطبخ','yield_quantity'=>1,'notes'=>$notes,'items'=>$items];
    $service=$app->make(RecipeService::class);
    $recipe=$draft?$service->updateDraft($draft,$data,$actor):$service->create($data,$actor);
    if($recipe->status!==RecipeStatus::Draft||$recipe->is_active||$recipe->items()->count()!==7)throw new RuntimeException('Postwrite recipe validation failed');
    $after=$recipe->items()->with('ingredient')->get();
    foreach($spec as [$id,$qty])if(abs((float)$after->firstWhere('ingredient_product_id',$id)?->quantity-$qty)>0.000001)throw new RuntimeException('Quantity mismatch #'.$id);
    if($credit){
        if(file_put_contents($creditsPath,json_encode([$credit],JSON_UNESCAPED_UNICODE|JSON_PRETTY_PRINT|JSON_THROW_ON_ERROR),LOCK_EX)===false)throw new RuntimeException('Credit record failed');
        chmod($creditsPath,0600);
    }
    $report=['status'=>'DRAFT_SAVED','product_id'=>$target->id,'product_name'=>$target->name,'recipe_id'=>$recipe->id,'slice_id'=>$existing->id,'slice_created'=>$created,'slice_barcode'=>$existing->barcode,'slice_image'=>(bool)$existing->image,'items'=>$after->map(fn($i)=>['id'=>$i->ingredient_product_id,'name'=>$i->ingredient?->name_ar,'quantity'=>$i->quantity,'unit'=>$i->unit_snapshot])->all(),'audit'=>$audit];
    if(file_put_contents($audit,json_encode(['before'=>$before,'after'=>$report,'bulk_pastrami_id'=>144],JSON_UNESCAPED_UNICODE|JSON_PRETTY_PRINT|JSON_THROW_ON_ERROR),LOCK_EX)===false)throw new RuntimeException('Audit write failed');
    chmod($audit,0600);
    return $report;
});
echo json_encode($result,JSON_UNESCAPED_UNICODE|JSON_UNESCAPED_SLASHES|JSON_THROW_ON_ERROR).PHP_EOL;
echo 'NO STOCK TRANSFER, APPROVAL, MENU MODE, PRICE OR HISTORICAL RECIPE CHANGES'.PHP_EOL;
