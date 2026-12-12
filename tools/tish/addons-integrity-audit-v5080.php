<?php
// V50.80 - read-only addon integrity audit. No writes or HTTP POST.
require getcwd().'/vendor/autoload.php';
$app=require getcwd().'/bootstrap/app.php';
$app->make(\Illuminate\Contracts\Console\Kernel::class)->bootstrap();
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;
function emit($k,$v){echo $k.' '.json_encode($v,JSON_UNESCAPED_UNICODE|JSON_UNESCAPED_SLASHES|JSON_INVALID_UTF8_SUBSTITUTE).PHP_EOL;}
function cfg($m){return json_decode($m->configuration??'{}',true)?:[];}
function norm($s){return mb_strtolower(trim(preg_replace('/\s+/u',' ',str_replace(['أ','إ','آ'],'ا',preg_replace('/[\x{064B}-\x{065F}\x{0670}\x{0640}]/u','',(string)$s)))));}
$conn=DB::connection();
if($conn->getDriverName()!=='mysql')throw new RuntimeException('MySQL/MariaDB required');
$conn->getPdo()->exec('SET TRANSACTION READ ONLY');
$conn->beginTransaction();
echo "=== TISH ADDON AUDIT V5080 / READ ONLY ===\n";
try{
 $ms=DB::table('modifiers')->orderBy('id')->get()->keyBy('id');
 $gs=DB::table('modifier_groups')->get()->keyBy('id');
 $ls=DB::table('product_modifier_groups')->get()->groupBy('modifier_group_id');
 $as=DB::table('modifier_ingredient_adjustments')->get()->groupBy('modifier_id');
 $used=DB::table('order_item_modifiers')->select('modifier_id',DB::raw('COUNT(*) n'))->whereNotNull('modifier_id')->groupBy('modifier_id')->pluck('n','modifier_id');
 $ids=$ls->flatten(1)->pluck('product_id')->merge($as->flatten(1)->pluck('ingredient_product_id'))->unique()->values();
 $cols=Schema::getColumnListing('products');
 $costCols=array_values(array_filter($cols,fn($s)=>preg_match('/cost|purchase_price/i',$s)));
 $fields=array_values(array_unique(array_merge(array_intersect(['id','name','name_ar','is_active','is_raw_material','unit','unit_id'],$cols),$costCols)));
 $ps=DB::table('products')->whereIn('id',$ids)->get($fields)->keyBy('id');
 $issues=[];$flag=function($type,$row)use(&$issues){$issues[$type][]=$row;};
 $tot=['all'=>$ms->count(),'current'=>0,'active'=>0,'historical'=>0,'deleted'=>0];$nameDefs=[];$familyDefs=[];$productNames=[];$rawIds=[];
 foreach($ms as $m){
  $c=cfg($m);$g=$gs->get($m->modifier_group_id);$links=$ls->get($m->modifier_group_id,collect());$adjust=$as->get($m->id,collect());$a=$adjust->first();
  $old=!empty($c['tish_replaced_by']);$deleted=!empty($m->deleted_at);
  if($deleted)$tot['deleted']++;elseif($old)$tot['historical']++;else{$tot['current']++;if($m->is_active)$tot['active']++;}
  if(($old||$deleted)&&$m->is_active)$flag('historical_or_deleted_active',$m->id);
  if($old){
   $next=$ms->get((int)$c['tish_replaced_by']);
   if(!$next||(int)$next->modifier_group_id!==(int)$m->modifier_group_id||(int)(cfg($next)['tish_revision_of']??0)!==(int)$m->id)$flag('broken_revision_link',$m->id);
   $seen=[];$walk=$m;
   while($walk&&!empty(cfg($walk)['tish_replaced_by'])){
    if(isset($seen[$walk->id])){$flag('revision_cycle',$m->id);break;}
    $seen[$walk->id]=1;$walk=$ms->get((int)cfg($walk)['tish_replaced_by']);
   }
  }
  if($deleted&&$used->get($m->id,0)>0)$flag('deleted_with_order_references',$m->id);
  if($old||$deleted)continue;
  $name=$m->name_ar?:$m->name;$key=norm($name);$builder=$g&&str_starts_with($g->code,'TISH-BUILDER-');
  $p=$links->count()===1?$ps->get($links->first()->product_id):null;
  if($builder&&($links->count()!==1||$links->first()->product_variant_id!==null||!$p))$flag('invalid_builder_link',$m->id);
  if($m->is_active&&(!$g||!$g->is_active||!$links->contains(fn($l)=>(bool)$l->is_active)))$flag('active_hidden_by_group_or_link',$m->id);
  if($m->is_active&&$p&&!$p->is_active)$flag('active_on_inactive_product',$m->id);
  if($builder&&$adjust->count()!==1)$flag('invalid_adjustment_count',$m->id);
  foreach($adjust as $adj){
   $rawIds[$adj->ingredient_product_id]=true;$r=$ps->get($adj->ingredient_product_id);
   if(!$r||empty($r->is_raw_material)||empty($r->is_active))$flag('raw_invalid_or_inactive',[$m->id,$adj->ingredient_product_id]);
   if((float)$adj->quantity_delta<=0||(float)$adj->conversion_to_stock_unit<=0)$flag('quantity_or_conversion_nonpositive',$m->id);
   if($r&&(int)($r->unit_id??0)!==(int)($adj->unit_id??0))$flag('unit_conversion_review',[$m->id,$r->unit_id??null,$adj->unit_id,$adj->conversion_to_stock_unit]);
  }
  if($builder&&((float)$m->price_delta<0||(int)$m->max_quantity<1||(int)$m->max_quantity>20||(bool)$m->allow_quantity!==((int)$m->max_quantity>1)))$flag('invalid_price_or_quantity_rule',$m->id);
  $cat=$c['tish_addon_category']??'auto';
  if(!in_array($cat,['auto','addon','sauce'],true))$flag('invalid_category',$m->id);
  $img=$c['tish_central_image']??($c['tish_builder_layer']['image']??null);
  if($img&&(!is_string($img)||!preg_match('~^/assets/tish-paper/builder/[a-zA-Z0-9_.-]+\.(png|webp|jpe?g)$~iD',$img)||!is_file(public_path(ltrim($img,'/')))))$flag('missing_image',$m->id);
  $sig=$a?implode(':',[$a->ingredient_product_id,$a->unit_id,$a->quantity_delta,$a->conversion_to_stock_unit]):'none';
  $nameDefs[$key][$sig]=true;
  if($p&&$m->is_active)$productNames[$p->id.'|'.$key][]=$m->id;
  $family=$c['tish_central_link']??null;
  if(is_string($family)&&$family!=='')$familyDefs[$family][]=['id'=>$m->id,'name'=>$key,'sig'=>$sig,'category'=>$cat];
  emit('CURRENT',['id'=>$m->id,'group'=>$m->modifier_group_id,'name'=>$name,'product'=>$p?->id,'product_name'=>$p?->name_ar?:$p?->name,'active'=>(bool)$m->is_active,'price'=>$m->price_delta,'raw'=>$a?->ingredient_product_id,'qty'=>$a?->quantity_delta,'unit'=>$a?->unit_snapshot,'category'=>$cat,'max'=>$m->max_quantity,'image'=>$img?'set':'none','history_refs'=>(int)$used->get($m->id,0),'family'=>$family?substr((string)$family,0,12):null]);
 }
 foreach($nameDefs as $name=>$ss)if(count($ss)>1)$flag('same_name_different_definition',[$name,array_keys($ss)]);
 foreach($productNames as $key=>$ids)if(count($ids)>1)$flag('duplicate_active_name_on_product',[$key,$ids]);
 foreach($familyDefs as $key=>$rr){
  if(count(array_unique(array_column($rr,'name')))>1||count(array_unique(array_column($rr,'sig')))>1)$flag('family_definition_drift',[substr($key,0,12),$rr]);
  if(count(array_unique(array_column($rr,'category')))>1)$flag('family_category_drift',[substr($key,0,12),$rr]);
 }
 foreach($gs as $g){
  if(!str_starts_with((string)$g->code,'TISH-BUILDER-')||!empty($g->deleted_at))continue;
  $all=$ms->filter(fn($m)=>(int)$m->modifier_group_id===(int)$g->id&&empty($m->deleted_at));
  $current=$all->filter(fn($m)=>empty(cfg($m)['tish_replaced_by']));$on=$current->filter(fn($m)=>(bool)$m->is_active)->count();$ll=$ls->get($g->id,collect());
  if((bool)$g->is_active!==($on>0)||($ll->count()===1&&(bool)$ll->first()->is_active!==($on>0)))$flag('group_state_mismatch',[$g->id,$on]);
  if($all->count()>=40)$flag('revision_capacity_review',[$g->id,$all->count(),$current->count()]);
 }
 foreach($used as $id=>$n)if(!$ms->has($id))$flag('missing_order_modifier_identity',[$id,(int)$n]);
 foreach($rawIds as $id=>$_){
  $r=$ps->get($id);if(!$r)continue;$cost=[];foreach($costCols as $f)$cost[$f]=$r->$f??null;
  emit('RAW',['id'=>$id,'name'=>$r->name_ar?:$r->name,'unit'=>$r->unit??null,'unit_id'=>$r->unit_id??null,'cost_fields'=>$cost]);
 }
 emit('TOTAL',$tot);emit('ORDER_MODIFIER_SCHEMA',Schema::getColumnListing('order_item_modifiers'));
 foreach($issues as $k=>$rr)emit('ISSUE',['type'=>$k,'count'=>count($rr),'examples'=>array_slice($rr,0,12)]);
 emit('ISSUE_SUMMARY',array_map('count',$issues));
}finally{$conn->rollBack();}
echo "=== LIVE SOURCE INDEX ===\n";
$files=['app/Http/Controllers/Admin/TishAddonCenterController.php','app/Http/Controllers/Admin/TishCentralAddonLinksController.php','app/Http/Controllers/Admin/TishProductAddonController.php','resources/views/admin/products/addons-center.blade.php','resources/views/admin/products/addon-edit.blade.php','resources/views/admin/products/partials/tish-central-addon-links-v3.blade.php','public/assets/js/admin/tish-addons-catalog-v2.js','public/assets/js/admin/tish-central-addon-links-v3.js','public/assets/js/customer-menu/tish-category-v5056.js','resources/views/customer-menu/partials/cart-engine.blade.php','app/Models/OrderItemModifier.php','app/Services/Inventory/TishMenuAvailabilityService.php','app/Http/Controllers/Restaurant/RestaurantPosController.php'];
foreach($files as $path){
 if(!is_file($path)){emit('SOURCE_MISSING',$path);continue;}
 $s=file_get_contents($path);$lines=[];
 foreach(explode("\n",$s) as $i=>$l)if(preg_match('/TISH-(?:MAIN-ADDON|ADDON-CONTROLS|ADDON-DIALOG|SAUCE-SECTION)|function\s+(?:panel|data|signature|store|invoke|revise|copyFromLibrary|mainCardActionV5079)\b|tish_addon_category|confirmBypass|confirm_publish|confirm_delete|stockQuantityDelta|order_item_modifiers|tish_central_link/',$l))$lines[]=$i+1;
 emit('SOURCE',['file'=>$path,'sha256'=>hash('sha256',$s),'contract_lines'=>array_slice($lines,0,100)]);
}
foreach(new RecursiveIteratorIterator(new RecursiveDirectoryIterator('app',FilesystemIterator::SKIP_DOTS)) as $f){
 if(!$f->isFile()||$f->getExtension()!=='php')continue;
 if(preg_match('/modifierGroups|modifier_groups|ingredientAdjustments|modifier_ingredient_adjustments|order_item_modifiers|stockQuantityDelta|tish_addon_category/',file_get_contents($f->getPathname())))emit('CONSUMER',$f->getPathname());
}
echo "=== TISH_ADDONS_V5080_AUDIT_COMPLETE_READ_ONLY ===\n";
