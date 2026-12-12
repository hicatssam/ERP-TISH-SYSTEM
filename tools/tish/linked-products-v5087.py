#!/usr/bin/env python3
"""V50.87: linked existing menu products at their native price, using native cart lines.
No pricing, recipe, inventory, or order service changes. Migration creates an independent link table."""
import argparse, os, re, shutil, stat, subprocess, tempfile
from pathlib import Path
from datetime import datetime
MARK="TISH-LINKED-PRODUCTS-V5087"
CTRL="app/Http/Controllers/Admin/TishCentralAddonLinksController.php"
VIEW="resources/views/admin/products/addons-center.blade.php"
MENU="resources/views/customer-menu/category-viewer-v5056.blade.php"
JS="public/assets/js/customer-menu/tish-category-v5056.js"
SERVICE="app/Support/TishLinkedProductsV5087.php"
MIGRATION="database/migrations/2026_12_12_180000_create_tish_product_addon_links_table.php"
PHP=r"""<?php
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
        return Product::query()->where('is_raw_material',false)->where('is_active',true)
            ->with(['category','restaurantMenuItems'])->orderBy('name_ar')->orderBy('id')->get();
    }
    private static function eligible(Product $p): bool {
        return $p->restaurantMenuItems->contains(fn($m)=>$m->is_active&&$m->show_in_qr);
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
            'id'=>(int)$p->id,'name'=>$p->name_ar?:$p->name,
            'category'=>$p->category?->name_ar?:$p->category?->name?:'أخرى',
            'price'=>(string)$p->base_selling_price,'eligible'=>self::eligible($p),
            'variant'=>$p->isVariantProduct()
        ])->values();
        $rows=DB::table(self::TABLE)->orderBy('source_product_id')->orderBy('parent_product_id')
            ->get(['source_product_id','parent_product_id','state'])->groupBy('source_product_id');
        $links=$rows->map(fn($rs)=>$rs->map(fn($r)=>['parent'=>(int)$r->parent_product_id,'state'=>$r->state])->values())->all();
        $snapshots=$rows->map(fn($rs)=>self::snapshot($rs))->all();
        return ['ready'=>true,'products'=>$ps,'links'=>$links,'snapshots'=>$snapshots];
    }
    public static function menu(): array {
        if(!self::ready())return ['managed'=>[],'active'=>[]];
        $rows=DB::table(self::TABLE)->whereIn('state',['active','disabled'])
            ->orderBy('source_product_id')->orderBy('parent_product_id')
            ->get(['source_product_id','parent_product_id','state']);
        $managed=[];$active=[];
        foreach($rows as $r){
            $source=(int)$r->source_product_id;$parent=(int)$r->parent_product_id;
            if($source===$parent)continue;
            $managed[$source]=true;
            if($r->state==='active')$active[$parent][]=$source;
        }
        return ['managed'=>array_keys($managed),'active'=>$active];
    }
    public static function store(Request $request) {
        self::authorize($request->user());
        if(!self::ready())self::fail('جدول ربط المنتجات غير جاهز.');
        $v=$request->validate([
            'linked_source'=>'required|integer|min:1',
            'linked_parents'=>'nullable|array|max:200','linked_parents.*'=>'integer|distinct|min:1',
            'linked_mode'=>'required|in:draft,publish,disable',
            'linked_snapshot'=>'required|string|size:64','linked_confirmed'=>'accepted',
        ]);
        $sourceId=(int)$v['linked_source'];$parents=array_map('intval',$v['linked_parents']??[]);
        sort($parents,SORT_NUMERIC);
        if(in_array($sourceId,$parents,true))self::fail('لا يمكن ربط المنتج بنفسه.');
        if($v['linked_mode']!=='disable'&&!$parents)self::fail('اختر وجبة واحدة على الأقل.');
        DB::transaction(function()use($v,$sourceId,$parents){
            $ids=array_values(array_unique(array_merge([$sourceId],$parents)));sort($ids,SORT_NUMERIC);
            $ps=Product::query()->whereIn('id',$ids)->orderBy('id')->lockForUpdate()->get()->keyBy('id');
            $source=$ps->get($sourceId);
            if(!$source||$source->is_raw_material)self::fail('المنتج الأصلي غير صالح.');
            $rows=DB::table(self::TABLE)->where('source_product_id',$sourceId)->orderBy('parent_product_id')->lockForUpdate()->get();
            if(!hash_equals(self::snapshot($rows),$v['linked_snapshot']))self::fail('تغيرت الروابط. حدّث الصفحة وأعد الاختيار.');
            if($v['linked_mode']==='disable'){
                if($rows->isEmpty())self::fail('لا توجد روابط لتعطيلها.');
                DB::table(self::TABLE)->where('source_product_id',$sourceId)->where('state','active')
                    ->update(['state'=>'disabled','updated_at'=>now()]);
                return;
            }
            if(!$source->is_active||!self::eligible($source))self::fail('المنتج غير منشور في المنيو.');
            if($v['linked_mode']==='draft'&&$rows->contains(fn($r)=>in_array($r->state,['active','disabled'],true)))
                self::fail('سبق نشر هذا المنتج. استخدم حفظ ونشر أو تعطيل حتى لا تتغير روابطه بالخطأ.');
            foreach($parents as $id){
                $p=$ps->get($id);
                if(!$p||!$p->is_active||$p->is_raw_material||!self::eligible($p))self::fail('إحدى الوجبات غير متاحة في المنيو.');
                if(self::duplicate($p,$source))self::fail('توجد إضافة مماثلة مفعلة في '.$p->name_ar.'؛ راجعها قبل ربط المنتج.');
            }
            $state=$v['linked_mode']==='publish'?'active':'draft';
            // Preserve published exclusions; never touch the product or historical orders.
            if($v['linked_mode']==='publish'){
                DB::table(self::TABLE)->where('source_product_id',$sourceId)->whereNotIn('parent_product_id',$parents)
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
            $v['linked_mode']==='disable'?'تم تعطيل روابط المنتج دون تعطيل المنتج الأصلي.':
            'تم حفظ ربط المنتج بـ '.count($parents).' وجبة.');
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
"""
MIG=r"""<?php
use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;
// TISH-LINKED-PRODUCTS-V5087
return new class extends Migration {
    public function up(): void {
        Schema::create('tish_product_addon_links',function(Blueprint $t){
            $t->id();
            $t->foreignId('source_product_id')->constrained('products')->cascadeOnDelete();
            $t->foreignId('parent_product_id')->constrained('products')->cascadeOnDelete();
            $t->string('state',12)->default('draft');
            $t->timestamps();
            $t->unique(['source_product_id','parent_product_id'],'tish_linked_product_pair');
            $t->index(['parent_product_id','state'],'tish_linked_product_lookup');
        });
    }
    public function down(): void {
        Schema::dropIfExists('tish_product_addon_links');
    }
};
"""
UI=r"""
{{-- TISH-LINKED-PRODUCTS-V5087 --}}
@php
 $linked5087=\App\Support\TishLinkedProductsV5087::admin(auth()->user());
 $linkedSnapshots5087=$linked5087['snapshots']??[];
 $linkedOld5087=old('operation')==='linked_product_save';
@endphp
@if($linked5087['ready'])
<details class="t5087-details" style="margin-top:12px;border:1px solid #e5dbe0;padding:12px;border-radius:10px" @if($linkedOld5087) open @endif>
 <summary style="cursor:pointer;font-weight:700;color:#98143c">+ ربط منتج موجود بالوجبات</summary>
 <p class="t5085-help">اختر من جميع الفئات. يُضاف المنتج الأصلي إلى السلة كبند مستقل بسعره الفعلي في الفرع؛ لا تُنسخ الوصفة أو المادة الخام.</p>
 @if($linkedOld5087&&$errors->any())<div class="t5085-status" role="alert">@foreach($errors->all() as $err)<div>{{ $err }}</div>@endforeach</div>@endif
 <form id="t5087-form" method="POST" action="{{ route('products.addons.central.store') }}" data-confirm-bypass="1">
  @csrf
  <input type="hidden" name="operation" value="linked_product_save">
  <input type="hidden" name="linked_snapshot" id="t5087-snapshot">
  <div class="t5085-columns">
   <div class="t5085-section">
    <h3>1. اختيار المنتج الأصلي</h3>
    <div class="t5085-fields">
     <label class="t5085-field t5085-wide">الفئة<select id="t5087-category"><option value="">جميع الفئات</option>@foreach(collect($linked5087['products'])->pluck('category')->unique()->sort() as $cat5087)<option value="{{ $cat5087 }}">{{ $cat5087 }}</option>@endforeach</select></label>
     <label class="t5085-field t5085-wide">المنتج<select name="linked_source" id="t5087-source" required><option value="">اختر المنتج</option>@foreach($linked5087['products'] as $p5087)<option value="{{ $p5087['id'] }}" data-category="{{ $p5087['category'] }}" data-price="{{ $p5087['price'] }}" data-eligible="{{ $p5087['eligible']?'1':'0' }}" @selected((string)old('linked_source')===(string)$p5087['id'])>{{ $p5087['name'] }} — {{ $p5087['eligible']?'متاح':'غير منشور' }}</option>@endforeach</select></label>
     <div class="t5085-field t5085-wide" id="t5087-info" role="status">اختر منتجًا لعرض روابطه الحالية.</div>
     <label class="t5085-field t5085-wide">حالة الربط<select name="linked_mode" id="t5087-mode"><option value="publish" @selected(old('linked_mode')==='publish')>حفظ ونشر الروابط المحددة</option><option value="draft" @selected(old('linked_mode')==='draft')>حفظ مسودة جديدة</option><option value="disable" @selected(old('linked_mode')==='disable')>تعطيل الروابط المنشورة</option></select></label>
    </div>
    <p class="t5085-help">عند النشر تُستبدل قائمة الوجبات المنشورة لهذا المنتج فقط. المنتجات الأخرى والإضافات المخصصة لا تتغير.</p>
   </div>
   <div class="t5085-section">
    <h3>2. الوجبات التي يظهر معها</h3>
    <input id="t5087-search" type="search" class="t5085-search" placeholder="بحث بالاسم أو الفئة">
    <div class="t5085-picktools">
     <button type="button" class="t5085-light" id="t5087-all">تحديد الظاهرة</button>
     <button type="button" class="t5085-light" id="t5087-none">إلغاء التحديد</button>
     <span class="t5085-count" id="t5087-count" aria-live="polite"></span>
    </div>
    <div class="t5085-list" id="t5087-list">
     @foreach($linked5087['products'] as $p5087)
      <label class="t5085-product" data-id="{{ $p5087['id'] }}" data-eligible="{{ $p5087['eligible']?'1':'0' }}" data-search="{{ $p5087['name'].' '.$p5087['category'] }}"><input type="checkbox" name="linked_parents[]" value="{{ $p5087['id'] }}" @disabled(!$p5087['eligible'])><span>{{ $p5087['name'] }}<small>{{ $p5087['category'] }} @if(!$p5087['eligible']) · غير منشور @endif</small></span></label>
     @endforeach
    </div>
   </div>
  </div>
  <div class="t5085-foot">
   <label><input type="checkbox" name="linked_confirmed" value="1" required> أؤكد اختيار المنتج والوجبات وحالة الربط</label>
   <button class="t5085-open" id="t5087-submit" type="submit">حفظ ربط المنتج</button>
  </div>
 </form>
 <div style="margin-top:12px">
  <strong>المنتجات التي لها روابط</strong>
  <div class="t5085-picktools" id="t5087-existing">
   @foreach($linked5087['products'] as $p5087)
    @if(isset($linked5087['links'][$p5087['id']]))
     <button type="button" class="t5085-light" data-edit="{{ $p5087['id'] }}">{{ $p5087['name'] }} · {{ collect($linked5087['links'][$p5087['id']])->where('state','active')->count() }} مفعلة</button>
    @endif
   @endforeach
  </div>
 </div>
</details>
<style>.ac .t5087-details[open]>summary{margin-bottom:10px}.ac #t5087-form [hidden]{display:none!important}.ac #t5087-form button:disabled{opacity:.5;cursor:not-allowed}.ac #t5087-form .t5085-product[hidden]{display:none!important}</style>
<script>
(()=>{
 const f=document.getElementById('t5087-form');if(!f)return;
 const links={{ \Illuminate\Support\Js::from($linked5087['links']) }};
 const tokens={{ \Illuminate\Support\Js::from($linkedSnapshots5087) }};
 const empty={{ \Illuminate\Support\Js::from(\App\Support\TishLinkedProductsV5087::snapshot([])) }};
 const old={{ \Illuminate\Support\Js::from($linkedOld5087 ? array_values((array)old('linked_parents',[])) : null) }};
 const source=document.getElementById('t5087-source'),cat=document.getElementById('t5087-category'),mode=document.getElementById('t5087-mode'),search=document.getElementById('t5087-search'),submit=document.getElementById('t5087-submit');
 const rows=[...f.querySelectorAll('.t5085-product')];
 const norm=s=>String(s||'').toLowerCase().replace(/[\u064b-\u065f\u0640]/g,'').replace(/[أإآ]/g,'ا');
 const checked=()=>rows.map(r=>r.querySelector('input')).filter(i=>i.checked&&!i.disabled);
 function filter(){const q=norm(search.value);rows.forEach(r=>{r.hidden=r.dataset.id===source.value||!norm(r.dataset.search).includes(q);});}
 function update(){const n=checked().length;document.getElementById('t5087-count').textContent=n+' وجبة محددة';const e=source.selectedOptions[0];submit.disabled=!source.value||f.dataset.submitting==='1'||(mode.value==='disable'?!(links[source.value]||[]).length:(!n||e?.dataset.eligible!=='1'));}
 function load(useOld=false){
   const rr=links[source.value]||[],ids=useOld&&old!==null?old.map(String):rr.filter(r=>r.state==='active'||r.state==='draft').map(r=>String(r.parent));
   rows.forEach(r=>{const i=r.querySelector('input');i.disabled=r.dataset.eligible!=='1'||r.dataset.id===source.value;i.checked=!i.disabled&&ids.includes(r.dataset.id);});
   document.getElementById('t5087-snapshot').value=tokens[source.value]||empty;
   const e=source.selectedOptions[0];document.getElementById('t5087-info').textContent=source.value?'السعر الأساسي: '+e.dataset.price+' ₪ · السعر الفعلي حسب الفرع · '+rr.filter(r=>r.state==='active').length+' رابط منشور':'اختر منتجًا لعرض روابطه الحالية.';
   filter();update();
 }
 cat.addEventListener('change',()=>{for(const o of source.options)o.hidden=!!o.value&&!!cat.value&&o.dataset.category!==cat.value;if(source.selectedOptions[0]?.hidden){source.value='';load();}});
 source.addEventListener('change',()=>load());search.addEventListener('input',filter);f.addEventListener('change',update);
 document.getElementById('t5087-all').onclick=()=>{rows.filter(r=>!r.hidden).forEach(r=>{const i=r.querySelector('input');if(!i.disabled)i.checked=true;});update();};
 document.getElementById('t5087-none').onclick=()=>{rows.forEach(r=>r.querySelector('input').checked=false);update();};
 document.getElementById('t5087-existing').addEventListener('click',e=>{const b=e.target.closest('[data-edit]');if(!b)return;cat.value='';for(const o of source.options)o.hidden=false;source.value=b.dataset.edit;mode.value='publish';load();source.focus();});
 f.addEventListener('submit',e=>{if(f.dataset.submitting==='1'||submit.disabled||!f.checkValidity()){e.preventDefault();return;}f.dataset.submitting='1';submit.disabled=true;submit.textContent='جاري الحفظ...';});
 load(true);
})();
</script>
@endif
"""
HELPER=r"""
 // TISH-LINKED-PRODUCTS-V5087
 const linked5087=JSON.parse(document.getElementById('tishLinkedProducts5087')?.textContent||'{"managed":[],"active":{}}');
 function linkedRowsV5087(parent,mods,catalog,data){
   const norm=s=>String(s||'').toLowerCase().replace(/[\u064b-\u065f\u0640]/g,'').replace(/[أإآ]/g,'ا').replace(/\s+/g,' ').trim();
   const own=String(parent.id),seen=new Set(),wanted=new Set((data.active?.[own]||[]).map(String));
   return catalog.filter(p=>{
     const key=String(p.id);if(key===own||!wanted.has(key)||seen.has(key))return false;
     const names=[norm(p.name),norm(p.name_ar),norm(p.name_en)].filter(Boolean);
     if(mods.some(m=>[norm(m.name),norm(m.name_ar),norm(m.name_en)].some(n=>n&&
       (names.includes(n)||(key==='200'&&/فرايز|بطاطس|بطاطا|fries/i.test(n))))))return false;
     seen.add(key);return true;
   });
 }
"""
TEST=r"""
const assert=require('node:assert/strict');
const products=[{id:1,name:'Burger'},{id:2,name:'Cola'},{id:200,name:'بطاطس'},{id:3,name:'Juice'},{id:2,name:'Cola'}];
const data={managed:[2,200],active:{1:[1,2,200,2],3:[2]}};
assert.deepEqual(linkedRowsV5087(products[0],[{name:'فرايز'}],products,data).map(p=>p.id),[2]);
assert.deepEqual(linkedRowsV5087(products[0],[],products,data).map(p=>p.id),[2,200]);
assert.deepEqual(linkedRowsV5087(products[3],[],products,data).map(p=>p.id),[2]);
assert.deepEqual(linkedRowsV5087(products[1],[],products,data),[]);
console.log('V5087_LINK_SCOPE_FIXTURES_PASS');
"""
def swap(s,old,new,label):
    if s.count(old)!=1:raise SystemExit("Source contract differs: "+label+"; no changes")
    return s.replace(old,new,1)
def atom(p,data,info=None):
    fd,tmp=tempfile.mkstemp(prefix=".tish5087-",dir=p.parent)
    try:
        with os.fdopen(fd,"wb") as f:f.write(data)
        os.chmod(tmp,stat.S_IMODE(info.st_mode) if info else 0o644)
        if os.geteuid()==0:
            st=info or p.parent.stat();os.chown(tmp,st.st_uid,st.st_gid)
        os.replace(tmp,p)
    finally:
        if os.path.exists(tmp):os.unlink(tmp)
def main():
    ap=argparse.ArgumentParser();ap.add_argument("--root",type=Path,required=True);ap.add_argument("--apply",action="store_true");a=ap.parse_args()
    root=a.root.resolve();existing=[root/x for x in (CTRL,VIEW,MENU,JS)];new=[root/x for x in (SERVICE,MIGRATION)]
    for p in existing:
        if not p.is_file() or p.is_symlink() or root not in p.resolve().parents:raise SystemExit("Unsafe/missing "+str(p))
    for p in new:
        if p.is_symlink() or not p.parent.is_dir() or root not in p.parent.resolve().parents:raise SystemExit("Unsafe path "+str(p))
    raw={p:p.read_bytes() for p in existing};c,v,m,j=[raw[p].decode() for p in existing]
    if all(MARK in s for s in (c,v,m,j)) and all(p.is_file() and MARK in p.read_text() for p in new):print("V5087_ALREADY_INSTALLED");return
    if any(MARK in s for s in (c,v,m,j)) or any(p.exists() for p in new):raise SystemExit("Partial installation or file collision")
    if "TISH-CENTRAL-ADDON-CREATE-V5085" not in c or "TISH-ADDON-DASHBOARD-UX-V5086" not in v or "TISH-SAUCE-SECTION-V5077" not in j:raise SystemExit("Missing prerequisite")
    c=swap(c,"        if ($request->input('operation')==='create_family') return $this->createFamilyV5085($request);",
        "        // "+MARK+"\n        if ($request->input('operation')==='linked_product_save') return \\App\\Support\\TishLinkedProductsV5087::store($request);\n        if ($request->input('operation')==='create_family') return $this->createFamilyV5085($request);","existing central route")
    v=swap(v,'    <details style="margin-top:12px">',UI+'\n    <details style="margin-top:12px">',"creation area")
    tag="tish-category-v5056.js') }}?v="
    matches=re.findall(re.escape(tag)+r"[^\"'\s<>]+",m)
    if len(matches)!=1:raise SystemExit("Menu asset anchor differs")
    m=m.replace(matches[0],tag+"5087",1)
    anchor='<script defer src="{{ asset(\'assets/js/customer-menu/tish-category-v5056.js\') }}?v=5087"></script>'
    m=swap(m,anchor,"{{-- "+MARK+" --}}\n"+'<script type="application/json" id="tishLinkedProducts5087">{!! json_encode(\\App\\Support\\TishLinkedProductsV5087::menu(),JSON_HEX_TAG|JSON_HEX_AMP|JSON_HEX_APOS|JSON_HEX_QUOT) !!}</script>\n'+anchor,"menu links data")
    j=swap(j," const sideCatalog=CM.PRODUCTS.filter(p=>sideKind(p));",HELPER+"\n const sideCatalog=CM.PRODUCTS.filter(p=>sideKind(p));","menu helper")
    anchor="   for(const kind of ['sides','drinks']){const rows=sideCatalog.filter(a=>id(a.id)!==id(p.id)&&sideKind(a)===kind)"
    replacement="""   const linked=linkedRowsV5087(p,modList(p,s).map(x=>x.m),CM.PRODUCTS,linked5087);
   const managed=new Set((linked5087.managed||[]).map(String));
   const linkedRows=linked.map(a=>({key:id(a.id),name:a.name,price:Number(a.price),src:a.cutoutImage||a.image,fallback:a.image,kind:'side',p:a}));
   if(linkedRows.length)buckets.push(['linked-products-v5087',tr('منتجات مرتبطة بالوجبة','Pair with your meal'),linkedRows]);
   for(const kind of ['sides','drinks']){const rows=sideCatalog.filter(a=>id(a.id)!==id(p.id)&&!managed.has(String(a.id))&&sideKind(a)===kind)"""
    j=swap(j,anchor,replacement,"native side renderer")
    changed={p:s.encode() for p,s in zip(existing+new,(c,v,m,j,PHP,MIG))}
    compile_php=r"""require 'vendor/autoload.php';$app=require 'bootstrap/app.php';$app->make(\Illuminate\Contracts\Console\Kernel::class)->bootstrap();echo $app->make('blade.compiler')->compileString(stream_get_contents(STDIN));"""
    with tempfile.TemporaryDirectory() as d:
        d=Path(d)
        for i,(p,data) in enumerate(changed.items()):
            if p.suffix==".js":
                t=d/f"{i}.js";t.write_bytes(data);subprocess.run(["node","--check",str(t)],check=True)
            else:
                if p.name.endswith(".blade.php"):data=subprocess.run(["runuser","-u","user","--","php","-r",compile_php],cwd=root,input=data,stdout=subprocess.PIPE,check=True).stdout
                t=d/f"{i}.php";t.write_bytes(data);subprocess.run(["php","-l",str(t)],check=True)
        inline=UI.split("<script>",1)[1].split("</script>",1)[0]
        t=d/"admin.js";t.write_text(re.sub(r"\{\{.*?\}\}","null",inline));subprocess.run(["node","--check",str(t)],check=True)
        t=d/"test.js";t.write_text(HELPER[HELPER.index(" function linkedRows"):]+TEST);subprocess.run(["node",str(t)],check=True)
    print("V5087_DRY_RUN_OK")
    if not a.apply:return
    backup=Path("/root/tish-menu-backups")/("linked-products-v5087-"+datetime.now().strftime("%Y%m%d-%H%M%S-%f"))
    backup.mkdir(parents=True,mode=0o700);info={p:p.stat() for p in existing}
    for p in existing:
        dst=backup/p.relative_to(root);dst.parent.mkdir(parents=True,exist_ok=True);shutil.copy2(p,dst)
    try:
        if any(p.read_bytes()!=raw[p] for p in existing) or any(p.exists() for p in new):raise RuntimeError("Concurrent source change")
        for p in new+existing:atom(p,changed[p],info.get(p))
    except BaseException:
        for p in existing:
            if p.read_bytes()==changed[p]:atom(p,raw[p],info[p])
        for p in new:
            if p.is_file() and p.read_bytes()==changed[p]:p.unlink()
        raise
    print("V5087_PATCH_INSTALLED")
    print("BACKUP:",backup)
    print("Run only the new migration; no existing business records modified.")
if __name__=="__main__":main()
