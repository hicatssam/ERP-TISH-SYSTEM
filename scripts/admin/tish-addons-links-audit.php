<?php
require getcwd().'/vendor/autoload.php';
$app=require getcwd().'/bootstrap/app.php';
$app->make(\Illuminate\Contracts\Console\Kernel::class)->bootstrap();
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;
echo "=== GROUP / MODIFIER / PRODUCT LINK AUDIT (READ ONLY) ===\n";
foreach(['modifiers','modifier_groups','product_modifier_groups','modifier_ingredient_adjustments'] as $t){
 if(!Schema::hasTable($t)){echo "MISSING TABLE $t\n";exit(1);}
 echo $t.': '.implode(', ',Schema::getColumnListing($t))."\n";
}
$groups=DB::table('modifier_groups')->whereNull('deleted_at')->get(['id','name','name_ar','selection_type','min_selections','max_selections','is_required','is_active']);
foreach($groups as $g){
 $mods=DB::table('modifiers')->where('modifier_group_id',$g->id)->whereNull('deleted_at')->get(['id','name_ar','price_delta','is_active','configuration']);
 $links=DB::table('product_modifier_groups')->where('modifier_group_id',$g->id)->get(['id','product_id','product_variant_id','is_active']);
 if(!$mods->count()&&!$links->count())continue;
 $data=['group'=>$g,'links'=>$links,'modifiers'=>[]];
 foreach($mods as $m){
  $cfg=json_decode($m->configuration??'{}',true)?:[];
  $data['modifiers'][]=['id'=>$m->id,'name'=>$m->name_ar,'price'=>$m->price_delta,'active'=>$m->is_active,'published'=>$cfg['tish_published']??null,'materials'=>DB::table('modifier_ingredient_adjustments')->where('modifier_id',$m->id)->get(['ingredient_product_id','unit_id','quantity_delta','conversion_to_stock_unit'])];
 }
 echo json_encode($data,JSON_UNESCAPED_UNICODE|JSON_INVALID_UTF8_SUBSTITUTE)."\n";
}
echo "=== END READ ONLY AUDIT ===\n";
