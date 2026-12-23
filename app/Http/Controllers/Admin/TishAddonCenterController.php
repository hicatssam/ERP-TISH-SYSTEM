<?php
namespace App\Http\Controllers\Admin;
use App\Http\Controllers\Controller;
use App\Models\Modifier;
use App\Models\Product;
use App\Services\Production\RecipeCostService;
use App\Services\Production\ProductionContextService;
use Illuminate\Http\Request;
class TishAddonCenterController extends Controller {
 public function index(Request $request, RecipeCostService $costs, ProductionContextService $context) {
  abort_unless($request->user()?->isAdmin() && $request->user()->can('products.update'),403);
  $v=$request->validate(['q'=>'nullable|string|max:180','status'=>'nullable|in:active,inactive','location_id'=>'nullable|integer|min:1']);
  $q=Modifier::with(['group.productLinks.product','ingredientAdjustments.ingredientProduct']);
  if (!empty($v['q'])) { $term=$v['q']; $q->where(fn($s)=>$s->where('name','like',"%{$term}%")->orWhere('name_ar','like',"%{$term}%")->orWhereHas('group.productLinks.product',fn($p)=>$p->where(fn($p)=>$p->where('name','like',"%{$term}%")->orWhere('name_ar','like',"%{$term}%")))); }
  if (!empty($v['status'])) $q->where('is_active',$v['status']==='active');
  // Hide only demonstrably superseded versions, never all disabled options.
  // TISH-ADDON-REVISION-INTEGRITY-V5082
   $previousIds=TishProductAddonController::historicalIdsFromRows(Modifier::withTrashed()->get(['id','configuration']));
  $q->where(fn($query)=>$query->where('is_active',true)->orWhereNotIn('id',$previousIds));
  // TISH-ADDON-CONSISTENCY-V5081: never split addon families at page boundaries.
  $records=$q->orderBy('modifier_group_id')->orderBy('sort_order')->orderBy('id')->get();
  $addons=(new \Illuminate\Pagination\LengthAwarePaginator($records,$records->count(),max(1,$records->count()),1,['path'=>$request->url()]))->withQueryString();
  $locations=collect(); $location=null; $estimates=[];
  if ($request->user()->can('recipes.cost.view')) {
   $locations=$context->selectableLocations($request->user());
   if ($locations->isNotEmpty()) $location=$context->resolveLocation($request->user(),isset($v['location_id'])?(int)$v['location_id']:null);
   if ($location) foreach($addons as $a) { $sum=0; $complete=$a->ingredientAdjustments->isNotEmpty(); foreach($a->ingredientAdjustments as $adj){ $info=$costs->currentUnitCost((int)$adj->ingredient_product_id,$location->id); if($info['unit_cost']<=0 || !$adj->ingredientProduct) $complete=false; $sum+=$adj->stockQuantityDelta()*$info['unit_cost']; } $estimates[$a->id]=$complete?round($sum,4):null; }
  }
  $products=Product::query()->where('is_raw_material',false)->where('is_active',true)->orderBy('name_ar')->get(['id','name','name_ar']);
  return view('admin.products.addons-center',compact('addons','locations','location','estimates','products'));
 }
 public function edit(Request $request, Modifier $modifier) {
  abort_unless($request->user()?->isAdmin() && $request->user()->can('products.update'),403);
  $modifier->load(['group.productLinks.product','ingredientAdjustments.ingredientProduct']);
  $links=$modifier->group?->productLinks ?? collect();
  abort_unless($links->count()===1 && $links->first()->product && $links->first()->product_variant_id===null,409);
  $product=$links->first()->product;
  $adjustments=$modifier->ingredientAdjustments;
  abort_unless($adjustments->count()===1 && $adjustments->first()->ingredientProduct,409);
  $raws=Product::query()->where('is_raw_material',true)->where('is_active',true)->orderBy('name_ar')->get();
  return view('admin.products.addon-edit',compact('modifier','product','raws'));
 }
}
