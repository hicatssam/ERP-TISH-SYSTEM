<?php
// Copy existing quantified breakfast recipes into their confirmed current products.
// The originals, history, inventory and menu names remain untouched.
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

$spec=[
    ['old'=>77,'old_sku'=>'BRG-BREAKFAST-CLUB-SANDWICH','target'=>152,'target_name'=>'West House Sandwich','target_sku'=>'PRD-32ZDUTJYJD'],
    ['old'=>79,'old_sku'=>'BRG-BREAKFAST-CREAMY-EGG-TOAST','target'=>177,'target_name'=>'Golden omelet','target_sku'=>'PRD-QGYZ5L3RMC'],
];
$actor=User::query()->where('username','admin')->first();
if(!$actor||!$actor->isAdmin())throw new RuntimeException('System admin identity unavailable');
foreach($spec as $map){
    try{
        $result=DB::transaction(function()use($map,$actor){
            $products=Product::withTrashed()->whereIn('id',[$map['old'],$map['target']])->orderBy('id')->lockForUpdate()->get()->keyBy('id');
            $old=$products->get($map['old']);$target=$products->get($map['target']);
            if(!$old||$old->sku!==$map['old_sku']||$old->is_raw_material)throw new RuntimeException('Original product identity mismatch');
            if(!$target||$target->trashed()||$target->is_raw_material||$target->sku!==$map['target_sku']||$target->name!==$map['target_name'])throw new RuntimeException('Current product identity mismatch');
            $existing=Recipe::query()->where('product_id',$target->id)->get();
            if($existing->isNotEmpty())return ['status'=>'TARGET_ALREADY_HAS_RECIPE','recipes'=>$existing->map->only(['id','code','name','status','is_active'])->all()];
            $all=Recipe::withTrashed()->where('product_id',$old->id)->with('items.ingredient')->orderByDesc('version')->lockForUpdate()->get();
            $summary=$all->map(fn($r)=>[
                'id'=>$r->id,'code'=>$r->code,'name'=>$r->name,'status'=>$r->status->value,'active'=>(bool)$r->is_active,
                'deleted'=>$r->trashed(),'yield'=>$r->yield_quantity,'items'=>$r->items->map(fn($i)=>[
                    'product_id'=>$i->ingredient_product_id,'name'=>$i->ingredient?->name_ar?:$i->ingredient?->name,
                    'quantity'=>$i->quantity,'unit'=>$i->unit_snapshot,'waste'=>$i->expected_waste_percent
                ])->all()
            ])->all();
            $candidates=$all->filter(fn($r)=>!$r->trashed()&&in_array($r->status,[RecipeStatus::Draft,RecipeStatus::Approved],true)&&$r->items->isNotEmpty());
            if($candidates->count()!==1)return ['status'=>'NEEDS_SOURCE_REVIEW','old_description'=>$old->description,'source_recipes'=>$summary,'reason'=>'Exactly one nondeleted quantified source draft/approved recipe required'];
            $source=$candidates->first();
            if($source->product_variant_id!==null||(float)$source->yield_quantity<=0)throw new RuntimeException('Source variant or invalid yield requires manual review');
            foreach($source->items as $item){
                if(!$item->ingredient||$item->ingredient->trashed()||(float)$item->quantity<=0||trim((string)$item->unit_snapshot)===''||in_array((int)$item->ingredient_product_id,[$old->id,$target->id],true)){
                    return ['status'=>'NEEDS_INGREDIENT_REVIEW','source_recipes'=>$summary,'reason'=>'Missing/deleted ingredient, invalid quantity/unit or circular reference'];
                }
            }
            // Preserve source recipe attributes, including any live waste/cost fields.
            // Never transfer approval, activation, original ID, variant or product ID.
            $version=(int)Recipe::withTrashed()->where('product_id',$target->id)->max('version')+1;
            $copy=$source->replicate();
            $copy->forceFill([
                'code'=>sprintf('RCP-%d-V%d',$target->id,$version),
                'product_id'=>$target->id,'product_variant_id'=>null,'version'=>$version,
                'name'=>$target->name.' - '.$source->name,
                'status'=>RecipeStatus::Draft,'is_active'=>false,'approved_by'=>null,'approved_at'=>null,
                'created_by'=>$actor->id,'deleted_at'=>null,
                'notes'=>trim((string)$source->notes."\nTISH_BREAKFAST_RELINK_REVIEW_REQUIRED: copied from recipe #".$source->id." / old product #".$old->id.". Verify portion quantities before approval."),
            ]);
            $copy->save();
            foreach($source->items as $item){
                $new=$item->replicate();
                $new->recipe_id=$copy->id;
                $new->save();
            }
            $count=$copy->items()->count();
            if($count!==$source->items->count())throw new RuntimeException('Ingredient copy count mismatch');
            ActivityLogger::log(userId:(int)$actor->id,action:'recipe.breakfast_draft_copied',module:'recipes',recordType:'recipes',recordId:(int)$copy->id,newValues:['source_recipe_id'=>$source->id,'product_id'=>$target->id,'item_count'=>$count,'status'=>'draft','is_active'=>false]);
            return ['status'=>'DRAFT_COPIED','recipe_id'=>$copy->id,'source_recipe_id'=>$source->id,'item_count'=>$count,'source_recipes'=>$summary];
        });
        echo json_encode(['target'=>$map['target'],'name'=>$map['target_name'],'old_product'=>$map['old']]+$result,JSON_UNESCAPED_UNICODE|JSON_UNESCAPED_SLASHES|JSON_THROW_ON_ERROR).PHP_EOL;
    }catch(\Throwable $e){
        echo json_encode(['target'=>$map['target'],'status'=>'BLOCKED','reason'=>$e->getMessage()],JSON_UNESCAPED_UNICODE|JSON_UNESCAPED_SLASHES).PHP_EOL;
    }
}
echo 'NO ACTIVATION, STOCK, PRICE, HISTORICAL RECIPE OR MENU PRODUCT CHANGES'.PHP_EOL;
