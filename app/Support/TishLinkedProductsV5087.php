<?php
namespace App\Support;

use App\Models\Product;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;
use Illuminate\Validation\ValidationException;

// TISH-LINKED-PRODUCTS-V5087
final class TishLinkedProductsV5087
{
    private const TABLE='tish_product_addon_links';
    public static function ready(): bool {return Schema::hasTable(self::TABLE);}
    private static function fail(string $m): never {
        throw ValidationException::withMessages(['linked_products'=>$m]);
    }
    private static function authorize($actor): void {
        abort_unless($actor&&$actor->isAdmin()&&$actor->can('products.update'),403);
    }
    private static function products() {
        // TISH-UNIFIED-ADDON-CATALOG-V5090
        return Product::query()->where('is_raw_material',false)
            ->where(fn($q)=>$q->where('is_active',true)
                ->orWhereIn('id',DB::table(self::TABLE)->whereIn('state',['active','disabled','draft'])->select('source_product_id'))
                ->orWhereIn('id',DB::table(self::TABLE)->whereIn('state',['active','disabled','draft'])->select('parent_product_id')))
            ->with(['category','restaurantMenuItems'])->orderBy('name_ar')->orderBy('id')->get();
    }
    private static function eligible(Product $p): bool {
        return $p->is_active && !$p->is_raw_material && $p->restaurantMenuItems->contains(fn($m)=>$m->is_active&&$m->show_in_qr);
    }
    private static function norm($v): string {
        return mb_strtolower(trim(preg_replace('/\s+/u',' ',str_replace(['أ','إ','آ'],'ا',
            preg_replace('/[\x{064B}-\x{065F}\x{0670}\x{0640}]/u','',(string)$v)))));
    }
    private static function duplicate(Product $parent, Product $source): bool {
        $names=array_filter([self::norm($source->name_ar),self::norm($source->name)]);
        foreach($parent->modifierGroupLinks()->where('is_active',true)->with('group.modifiers')->get() as $link){
            if(!$link->group||!$link->group->is_active)continue;
            foreach($link->group->modifiers as $m){
                if(!$m->is_active)continue;
                $ar=self::norm($m->name_ar);$en=self::norm($m->name);
                if(in_array($ar,$names,true)||in_array($en,$names,true)
                    ||((int)$source->id===200&&preg_match('/فرايز|بطاطس|بطاطا|fries/iu',$ar.' '.$en)))return true;
            }
        }
        return false;
    }
    public static function admin($actor): array {
        self::authorize($actor);
        if(!self::ready())return ['ready'=>false,'products'=>[],'links'=>[]];
        $ps=self::products()->map(fn($p)=>[
            'id'=>(int)$p->id,'name'=>$p->name_ar?:$p->name,'name_en'=>$p->name,
            'category'=>$p->category?->name_ar?:$p->category?->name?:'أخرى',
            'price'=>(string)$p->base_selling_price,'eligible'=>self::eligible($p),
            'variant'=>$p->isVariantProduct()
        ])->values();
        $rows=DB::table(self::TABLE)->orderBy('source_product_id')->orderBy('parent_product_id')
            ->get(['source_product_id','parent_product_id','state'])->groupBy('source_product_id');
        $links=$rows->map(fn($rs)=>$rs->reject(fn($r)=>$r->state==='archived')->map(fn($r)=>['parent'=>(int)$r->parent_product_id,'state'=>$r->state])->values())->filter(fn($rs)=>$rs->isNotEmpty())->all();
        $snapshots=$rows->map(fn($rs)=>self::snapshot($rs))->all();
        return ['ready'=>true,'products'=>$ps,'links'=>$links,'snapshots'=>$snapshots];
    }

    // TISH-LINKED-PRODUCTS-POS-V5088
    public static function pos(int $locationId): array
    {
        if (!self::ready()) return ['active'=>[], 'products'=>[]];
        $rows=DB::table(self::TABLE)->where('state','active')
            ->get(['parent_product_id','source_product_id']);
        if ($rows->isEmpty()) return ['active'=>[], 'products'=>[]];
        $ids=$rows->flatMap(fn($r)=>[(int)$r->parent_product_id,(int)$r->source_product_id])->unique()->values()->all();
        $catalog=app(\App\Services\Restaurant\RestaurantPosCatalogService::class);
        $products=$catalog->payload($catalog->byIds($locationId,$ids))->keyBy('id');

        $active=[];$sources=[];

        $allowed=array_fill_keys(
            self::addonAllowedIds($locationId,'pos'),
            true
        );

        foreach($rows as $r) {

            $p=(int)$r->parent_product_id;$s=(int)$r->source_product_id;

            if(
                $p===$s
                || !isset($allowed[$s])
                || !$products->has($p)
                || !$products->has($s)
            )continue;

            $active[$p][]=$s;
            $sources[$s]=$products->get($s);
        }
        return ['active'=>$active,'products'=>$sources];
    }


    // TISH-ADDON-VISIBILITY-V51054
    private static function addonAllowedIds(
        int $locationId,
        string $channel
    ): array {

        $column = $channel === 'pos'
            ? 'show_as_addon_pos'
            : 'show_as_addon_qr';

        $query = DB::table('restaurant_menu_items as m')
            ->join('products as p','p.id','=','m.product_id')
            ->join('location_products as lp',function($join){
                $join->on('lp.product_id','=','m.product_id')
                     ->on('lp.location_id','=','m.location_id');
            })
            ->where('m.location_id',$locationId)
            ->where('m.is_active',1)
            ->where('p.is_active',1)
            ->whereNull('p.deleted_at')
            ->where('p.is_raw_material',0)
            ->where('lp.is_available',1);

        if(Schema::hasColumn('restaurant_menu_items',$column)){
            $query->where('m.'.$column,1);
        }

        return $query->pluck('m.product_id')
            ->map(fn($id)=>(int)$id)
            ->all();
    }

    public static function menu(?int $locationId=null): array {

        if(!self::ready())return ['managed'=>[],'active'=>[]];
        $rows=DB::table(self::TABLE)->whereIn('state',['active','disabled','archived'])
            ->orderBy('source_product_id')->orderBy('parent_product_id')
            ->get(['source_product_id','parent_product_id','state']);

        $managed=[];$active=[];

        $allowed=$locationId!==null
            ? array_fill_keys(
                self::addonAllowedIds($locationId,'qr'),
                true
            )
            : null;

        foreach($rows as $r){

            $source=(int)$r->source_product_id;$parent=(int)$r->parent_product_id;
            if($source===$parent)continue;
            $managed[$source]=true;

            if(
                $r->state==='active'
                && ($allowed===null || isset($allowed[$source]))
            ){
                $active[$parent][]=$source;
            }

        }
        return ['managed'=>array_keys($managed),'active'=>$active];
    }
    /**
     * Items the manager took off a meal, or took off every meal: a section
     * offered with the meal leaves them out.
     *
     * @param array<int, int> $parentIds
     * @return array<int, array<int, int>> meal id => item ids
     */
    public static function withheld(array $parentIds): array {
        if(!self::ready())return [];
        $rows=DB::table(self::TABLE)->whereIn('state',['active','disabled','archived'])
            ->get(['source_product_id','parent_product_id','state'])->groupBy('source_product_id');
        $out=[];
        foreach($parentIds as $parentId)foreach($rows as $sourceId=>$links){
            $here=$links->firstWhere('parent_product_id',$parentId);
            if($here?$here->state!=='active':!$links->contains('state','active'))$out[(int)$parentId][]=(int)$sourceId;
        }
        return $out;
    }
    public static function store(Request $request) {
        self::authorize($request->user());
        if(!self::ready())self::fail('جدول ربط المنتجات غير جاهز.');
        $v=$request->validate([
            'linked_source'=>'required|integer|min:1',
            'linked_parents'=>'nullable|array|max:200','linked_parents.*'=>'integer|distinct|min:1',
            'linked_mode'=>'required|in:draft,publish,disable,archive',
            'linked_snapshot'=>'required|string|size:64','linked_confirmed'=>'accepted',
        ]);
        $sourceId=(int)$v['linked_source'];$parents=array_map('intval',$v['linked_parents']??[]);
        sort($parents,SORT_NUMERIC);
        if(in_array($sourceId,$parents,true))self::fail('لا يمكن ربط المنتج بنفسه.');
        if(!in_array($v['linked_mode'],['disable','archive'],true)&&!$parents)self::fail('اختر وجبة واحدة على الأقل.');
        DB::transaction(function()use($v,$sourceId,$parents){
            $ids=array_values(array_unique(array_merge([$sourceId],$parents)));sort($ids,SORT_NUMERIC);
            $ps=Product::query()->whereIn('id',$ids)->orderBy('id')->lockForUpdate()->get()->keyBy('id');
            $source=$ps->get($sourceId);
            if(!$source||$source->is_raw_material)self::fail('المنتج الأصلي غير صالح.');
            $rows=DB::table(self::TABLE)->where('source_product_id',$sourceId)->orderBy('parent_product_id')->lockForUpdate()->get();
            if(!hash_equals(self::snapshot($rows),$v['linked_snapshot']))self::fail('تغيرت الروابط. حدّث الصفحة وأعد الاختيار.');
            if($v['linked_mode']==='archive'){
                if(!$rows->contains(fn($r)=>in_array($r->state,['active','disabled','draft'],true)))self::fail('لا توجد روابط حالية للحذف.');
                // Published links retain tombstones to prevent legacy global side suggestions.
                DB::table(self::TABLE)->where('source_product_id',$sourceId)->whereIn('state',['active','disabled'])
                    ->update(['state'=>'archived','updated_at'=>now()]);
                DB::table(self::TABLE)->where('source_product_id',$sourceId)->where('state','draft')->delete();
                return;
            }
            if($v['linked_mode']==='disable'){
                if($rows->isEmpty())self::fail('لا توجد روابط لتعطيلها.');
                DB::table(self::TABLE)->where('source_product_id',$sourceId)->where('state','active')
                    ->update(['state'=>'disabled','updated_at'=>now()]);
                return;
            }
            if(!$source->is_active||!self::eligible($source))self::fail('المنتج غير منشور في المنيو.');
            if($v['linked_mode']==='draft'&&$rows->contains(fn($r)=>in_array($r->state,['active','disabled','archived'],true)))
                self::fail('سبق نشر هذا المنتج. استخدم حفظ ونشر أو تعطيل حتى لا تتغير روابطه بالخطأ.');
            foreach($parents as $id){
                $p=$ps->get($id);
                if(!$p||!$p->is_active||$p->is_raw_material||!self::eligible($p))self::fail('إحدى الوجبات غير متاحة في المنيو.');
                if(self::duplicate($p,$source))self::fail('توجد إضافة مماثلة مفعلة في '.$p->name_ar.'؛ راجعها قبل ربط المنتج.');
            }
            $state=$v['linked_mode']==='publish'?'active':'draft';
            // Preserve published exclusions; never touch the product or historical orders.
            if($v['linked_mode']==='publish'){
                DB::table(self::TABLE)->where('source_product_id',$sourceId)->whereNotIn('parent_product_id',$parents)->where('state','!=','archived')
                    ->update(['state'=>'disabled','updated_at'=>now()]);
            }else{
                DB::table(self::TABLE)->where('source_product_id',$sourceId)->whereNotIn('parent_product_id',$parents)
                    ->where('state','draft')->delete();
            }
            foreach($parents as $id){
                $existing=$rows->firstWhere('parent_product_id',$id);
                if($existing)DB::table(self::TABLE)->where('id',$existing->id)->update(['state'=>$state,'updated_at'=>now()]);
                else DB::table(self::TABLE)->insert(['source_product_id'=>$sourceId,'parent_product_id'=>$id,
                    'state'=>$state,'created_at'=>now(),'updated_at'=>now()]);
            }
        },3);
        return redirect()->route('products.addons.index')->with('tish_addon_status',
            $v['linked_mode']==='archive'?'تم حذف روابط الإضافة من الكتالوج مع حفظ المنتج الأصلي والفواتير.':
            ($v['linked_mode']==='disable'?'تم تعطيل روابط المنتج دون تعطيل المنتج الأصلي.':
            'تم حفظ ربط المنتج بـ '.count($parents).' وجبة.'));
    }
    public static function snapshot(iterable $rows): string {
        $values=[];
        foreach($rows as $r)$values[(int)$r->parent_product_id]=(string)$r->state;
        ksort($values,SORT_NUMERIC);
        return hash('sha256',json_encode($values,JSON_THROW_ON_ERROR));
    }
    public static function adminSnapshots($actor): array {
        self::authorize($actor);
        if(!self::ready())return [];
        $rows=DB::table(self::TABLE)->get()->groupBy('source_product_id');
        return $rows->map(fn($r)=>self::snapshot($r))->all();
    }
}
