#!/usr/bin/env python3
"""V50.85: central addon creation using existing validated product operations."""
import argparse, os, re, shutil, stat, subprocess, tempfile
from pathlib import Path
from datetime import datetime
MARK="TISH-CENTRAL-ADDON-CREATE-V5085"
CTRL="app/Http/Controllers/Admin/TishCentralAddonLinksController.php"
VIEW="resources/views/admin/products/addons-center.blade.php"
METHOD=r"""
    // TISH-CENTRAL-ADDON-CREATE-V5085
    private static function createProductsV5085()
    {
        return Product::query()->where('is_raw_material',false)->where('is_active',true)
            ->where(fn($q)=>$q->whereHas('restaurantMenuItems')->orWhereHas('modifierGroupLinks',
                fn($l)=>$l->whereHas('group',fn($g)=>$g->where('code','like','TISH-BUILDER-%'))))
            ->with('category')->orderBy('id')->get()
            ->filter(fn($p)=>TishProductAddonController::supported($p))->keyBy('id');
    }

    private static function createNameV5085($name): string
    {
        return mb_strtolower(trim(preg_replace('/\s+/u',' ',str_replace(['أ','إ','آ'],'ا',
            preg_replace('/[\x{064B}-\x{065F}\x{0670}\x{0640}]/u','',(string)$name)))));
    }

    private static function createBlockV5085(Product $p, ?ModifierGroup $g): ?string
    {
        if (!$g) return null;
        $links=$g->productLinks;
        $l=$links->first();
        if ($links->count()!==1 || (int)$l->product_id!==(int)$p->id || $l->product_variant_id!==null)
            return 'مجموعة إضافات غير مستقلة';
        $type=$g->selection_type instanceof \BackedEnum?$g->selection_type->value:$g->selection_type;
        if ($g->is_required || (int)$g->min_selections!==0 || $l->is_required_override
            || (int)$l->min_selections_override>0 || $type!=='multiple')
            return 'مجموعة إلزامية أو غير متعددة';
        return null;
    }

    public static function createPanelV5085(): array
    {
        self::authorizeActor(auth()->user());
        $groups=ModifierGroup::query()->where('code','like','TISH-BUILDER-%')->with('productLinks')->get()->keyBy('code');
        $products=self::createProductsV5085()->map(function($p)use($groups){
            return ['id'=>(int)$p->id,'name'=>$p->name_ar?:$p->name,
                'category'=>$p->category?->name_ar?:$p->category?->name?:'أخرى',
                'reason'=>self::createBlockV5085($p,$groups->get('TISH-BUILDER-'.$p->id))];
        })->sortBy('name')->values();
        $raw=Product::query()->where('is_raw_material',true)->where('is_active',true)
            ->orderBy('name_ar')->get()->filter(fn($p)=>!$p->isVariantProduct()&&(int)$p->unit_id>0&&filled($p->getRawOriginal('unit')))
            ->map(fn($p)=>['id'=>(int)$p->id,'name'=>$p->name_ar?:$p->name,'unit'=>$p->getRawOriginal('unit')])->values();
        return ['products'=>$products,'raw'=>$raw];
    }

    private function createFamilyV5085(Request $request)
    {
        self::authorizeActor($request->user());
        $v=$request->validate([
            'create_name_ar'=>'required|string|max:180','create_name'=>'required|string|max:180',
            'create_price'=>'required|numeric|min:0|max:10000|decimal:0,2',
            'create_raw'=>'required|integer|min:1','create_qty'=>'required|numeric|min:0.001|max:10000|decimal:0,3',
            'create_max'=>'required|integer|min:1|max:20','create_category'=>'required|in:addon,sauce',
            'create_state'=>'required|in:draft,publish',
            'create_products'=>'required|array|min:1|max:200','create_products.*'=>'required|integer|distinct|min:1',
            'create_image'=>'nullable|file|image|mimes:png,webp,jpg,jpeg|max:2048|dimensions:max_width=1600,max_height=1600',
            'create_confirmed'=>'accepted',
        ]);
        $ids=array_map('intval',$v['create_products']);sort($ids,SORT_NUMERIC);
        $name=trim($v['create_name']);$ar=trim($v['create_name_ar']);
        $norm=self::createNameV5085($ar);
        if ($norm==='' || $name==='') self::fail('أدخل اسم الإضافة بالعربية والإنجليزية.');
        $file=null;$path=null;
        try {
            if ($request->hasFile('create_image')) {
                if (!function_exists('imagecreatefromstring')||!function_exists('imagepng')) self::fail('معالجة الصور غير متوفرة.');
                $dir=public_path('assets/tish-paper/builder');
                if (!is_dir($dir)||!is_writable($dir)) self::fail('مجلد الصور غير قابل للكتابة.');
                $img=@imagecreatefromstring(file_get_contents($request->file('create_image')->getRealPath()));
                if (!$img) self::fail('تعذر قراءة الصورة.');
                $filename='central-addon-'.bin2hex(random_bytes(16)).'.png';
                $file=$dir.'/'.$filename;$path='/assets/tish-paper/builder/'.$filename;
                try {
                    imagealphablending($img,false);imagesavealpha($img,true);
                    if (!imagepng($img,$file,6)) self::fail('تعذر حفظ الصورة.');
                } finally {imagedestroy($img);}
            }
            $count=DB::transaction(function()use($request,$v,$ids,$norm,$name,$ar,$path){
                // Match central operation lock order, including disjoint create requests.
                // Lock existing candidate rows before the first consistent read.
                $lockIds=Product::query()->where('is_raw_material',false)->where('is_active',true)
                    ->orderBy('id')->lockForUpdate()->pluck('id')->map(fn($id)=>(int)$id)->all();
                $products=self::createProductsV5085();
                foreach($ids as $pid) if (!$products->has($pid)||!in_array($pid,$lockIds,true))
                    self::fail('أحد المنتجات غير مؤهل أو تغيرت بياناته. حدّث الصفحة.');
                $raw=Product::query()->whereKey($v['create_raw'])->where('is_raw_material',true)
                    ->where('is_active',true)->first();
                if (!$raw||$raw->isVariantProduct()||(int)$raw->unit_id<1||blank($raw->getRawOriginal('unit')))
                    self::fail('اختر مادة خام فعالة بوحدة مخزون صالحة.');
                $groups=ModifierGroup::query()->where('code','like','TISH-BUILDER-%')->with('productLinks')->get()->keyBy('code');
                // A new definition must not silently merge with an existing one.
                foreach($groups as $g) foreach(TishProductAddonController::currentItems($g) as $m) {
                    if (self::createNameV5085(self::name($m))===$norm)
                        self::fail('توجد إضافة حالية بهذا الاسم. استخدم إدارة المنتجات في بطاقتها لربط وجبات أخرى.');
                }
                foreach($ids as $pid) {
                    $p=$products->get($pid);
                    if ($reason=self::createBlockV5085($p,$groups->get('TISH-BUILDER-'.$pid))) self::fail($p->name_ar.' — '.$reason);
                    foreach(\App\Models\ProductModifierGroup::query()->where('product_id',$pid)->with('group.modifiers')->get() as $link) {
                        if (!$link->group||$link->group->code==='TISH-BUILDER-'.$pid) continue;
                        foreach($link->group->modifiers as $m) if (self::createNameV5085(self::name($m))===$norm)
                            self::fail('يوجد اسم مطابق في مجموعة إضافات أخرى للمنتج '.$p->name_ar);
                    }
                }
                $made=[];$family=null;
                foreach($ids as $pid) {
                    $p=$products->get($pid);
                    $g=$groups->get('TISH-BUILDER-'.$pid);
                    $before=$g?TishProductAddonController::currentItems($g)->pluck('id')->map(fn($id)=>(int)$id)->all():[];
                    $this->invoke($request,$p,[
                        'operation'=>'save','central_revision'=>1,
                        'name'=>$name,'name_ar'=>$ar,'price_delta'=>$v['create_price'],
                        'ingredient_product_id'=>$raw->id,'quantity_delta'=>$v['create_qty'],'max_quantity'=>$v['create_max'],
                        'x'=>15,'y'=>40,'width'=>70,'height'=>15
                    ]);
                    $g=ModifierGroup::query()->where('code','TISH-BUILDER-'.$pid)->firstOrFail();
                    $new=TishProductAddonController::currentItems($g)->reject(fn($m)=>in_array((int)$m->id,$before,true))->values();
                    if ($new->count()!==1) self::fail('تعذر تحديد النسخة الجديدة. تم إيقاف الحفظ.');
                    $m=$new->first();$key=self::signature($m);
                    if (!$key||($family!==null&&$family!==$key)) self::fail('تعريف الإضافة غير متطابق بين المنتجات.');
                    $family=$key;$cfg=$m->configuration??[];
                    $cfg['tish_central_link']=$key;$cfg['tish_addon_category']=$v['create_category'];
                    if ($path) $cfg=self::withCentralImage($cfg,$path);
                    $m->update(['configuration'=>$cfg]);
                    if ($v['create_state']==='publish') $this->invoke($request,$p,[
                        'operation'=>'publish','central_revision'=>1,'modifier_id'=>$m->id,'confirm_publish'=>1
                    ]);
                    $made[]=(int)$m->id;
                }
                // Verify the exact family and requested scope before committing.
                $f=self::data()[$family]??null;
                if (!$f) self::fail('لم يظهر تعريف الإضافة في الكتالوج المركزي.');
                $actual=array_map(fn($r)=>(int)$r['m']->id,$f['rows']);sort($actual);sort($made);
                if ($actual!==$made) self::fail('نطاق الإضافة غير مطابق للمنتجات المحددة.');
                foreach($ids as $pid) {
                    $choice=$f['choices'][$pid]??null;
                    if (!$choice||$choice['reason']||!$choice['item']||!in_array((int)$choice['item']->id,$made,true)
                        ||(bool)$choice['active']!==($v['create_state']==='publish'))
                        self::fail('تعذر تأكيد حالة إحدى الوجبات. لم يتم حفظ أي رابط.');
                }
                return count($made);
            });
        } catch(\Throwable $e) {
            if ($file&&is_file($file)) @unlink($file);
            throw $e;
        }
        return redirect()->route('products.addons.index')->with('tish_addon_status',
            'تم إنشاء الإضافة وربطها بـ '.$count.' منتج — '.($v['create_state']==='publish'?'منشورة':'مسودة').'.');
    }

"""
UI=r"""
{{-- TISH-CENTRAL-ADDON-CREATE-V5085 --}}
@php
    $create5085=\App\Http\Controllers\Admin\TishCentralAddonLinksController::createPanelV5085();
    $old5085=old('operation')==='create_family';
    $picked5085=(array)old('create_products',[]);
@endphp
<style>
.ac .t5085-top{display:flex;align-items:center;justify-content:space-between;gap:14px;flex-wrap:wrap}
.ac .t5085-top h2{font-size:18px;margin:0 0 5px}
.ac .t5085-top p{margin:0;color:#82717a;font-size:13px}
.ac .t5085-open{border:0;background:#98143c;color:#fff;border-radius:9px;padding:12px 19px;font:inherit;font-weight:700;cursor:pointer}
.ac #t5085-form{margin-top:16px;border-top:1px solid #e8dce1;padding-top:16px}
.ac .t5085-columns{display:grid;grid-template-columns:minmax(0,1fr) minmax(0,1fr);gap:18px}
.ac .t5085-section{min-width:0;border:1px solid #e9e0e4;border-radius:11px;padding:15px}
.ac .t5085-section h3{margin:0 0 13px;font-size:16px;color:#801831}
.ac .t5085-fields{display:grid;grid-template-columns:repeat(2,minmax(0,1fr));gap:12px}
.ac .t5085-field{display:flex;flex-direction:column;gap:6px;min-width:0;font-size:13px;font-weight:600}
.ac .t5085-wide{grid-column:1/-1}
.ac .t5085-field input,.ac .t5085-field select,.ac .t5085-search{box-sizing:border-box;width:100%;min-width:0;border:1px solid #dcd1d6;border-radius:8px;background:transparent;color:inherit;padding:10px;font:inherit}
.ac .t5085-help{font-size:12px;font-weight:400;color:#82717a;line-height:1.65}
.ac .t5085-picktools{display:flex;align-items:center;gap:8px;flex-wrap:wrap;margin:9px 0}
.ac .t5085-light{border:1px solid #dfcdd5;background:transparent;color:#98143c;border-radius:7px;padding:7px 10px;font:inherit;font-size:12px;cursor:pointer}
.ac .t5085-list{max-height:345px;overflow:auto;display:grid;gap:6px;overscroll-behavior:contain}
.ac .t5085-product{display:flex;align-items:center;gap:10px;padding:9px 10px;border:1px solid #e6dde1;border-radius:8px;cursor:pointer;font-size:13px}
.ac .t5085-product:has(input:checked){border-color:#98143c;background:#98143c09}
.ac .t5085-product input{accent-color:#98143c;width:17px;height:17px;flex-shrink:0}
.ac .t5085-product small{display:block;color:#82717a;font-size:11px}
.ac .t5085-product[data-blocked="1"]{opacity:.6;cursor:not-allowed}
.ac .t5085-foot{display:flex;align-items:center;justify-content:space-between;gap:10px;flex-wrap:wrap;margin-top:15px;padding-top:14px;border-top:1px solid #e9e0e4}
.ac .t5085-count{font-weight:700;color:#801831}
.ac .t5085-status{border-radius:8px;padding:10px 12px;margin-top:10px;background:#f8edf1;color:#801831}
.ac #t5085-form [hidden],.ac #t5085-form[hidden]{display:none!important}
.ac #t5085-form button:disabled{opacity:.55;cursor:not-allowed}
.ac #t5085-form :focus-visible,.ac .t5085-open:focus-visible{outline:2px solid #98143c;outline-offset:2px}
@media(max-width:850px){.ac .t5085-columns{grid-template-columns:1fr}.ac .t5085-list{max-height:290px}}
@media(max-width:480px){.ac .t5085-fields{grid-template-columns:1fr}.ac .t5085-open{width:100%}.ac .t5085-foot button{width:100%}}
</style>
<section class="ac-panel" id="t5085-create">
    <div class="t5085-top">
        <div><h2>إدارة الإضافات المركزية</h2><p>أنشئ الإضافة مرة واحدة، وحدد الوجبات التي تظهر معها.</p></div>
        <button type="button" class="t5085-open" id="t5085-toggle" aria-controls="t5085-form" aria-expanded="{{ $old5085?'true':'false' }}">+ إضافة جديدة</button>
    </div>
    @if(session('tish_addon_status'))
        <div class="t5085-status" role="status">{{ session('tish_addon_status') }}</div>
    @endif
    @if($old5085 && $errors->any())
        <div class="t5085-status" role="alert">@foreach($errors->all() as $err)<div>{{ $err }}</div>@endforeach</div>
    @endif
    <form id="t5085-form" method="POST" enctype="multipart/form-data" action="{{ route('products.addons.central.store') }}" data-confirm-bypass="1" @if(!$old5085) hidden @endif>
        @csrf
        <input type="hidden" name="operation" value="create_family">
        <div class="t5085-columns">
            <div class="t5085-section">
                <h3>1. معلومات الإضافة</h3>
                <div class="t5085-fields">
                    <label class="t5085-field">الاسم بالعربية<input name="create_name_ar" required maxlength="180" value="{{ old('create_name_ar') }}" placeholder="مثال: صوص الثوم"></label>
                    <label class="t5085-field">الاسم بالإنجليزية<input name="create_name" required maxlength="180" value="{{ old('create_name') }}" placeholder="Garlic sauce" dir="ltr"></label>
                    <label class="t5085-field">التصنيف<select name="create_category" required><option value="addon" @selected(old('create_category')==='addon')>إضافة عادية</option><option value="sauce" @selected(old('create_category')==='sauce')>صوص</option></select></label>
                    <label class="t5085-field">سعر البيع ₪<input type="number" name="create_price" min="0" max="10000" step=".01" required value="{{ old('create_price') }}" placeholder="0.00"></label>
                    <label class="t5085-field t5085-wide">المادة الخام<select name="create_raw" id="t5085-raw" required><option value="">اختر المادة الخام</option>@foreach($create5085['raw'] as $raw5085)<option value="{{ $raw5085['id'] }}" data-unit="{{ $raw5085['unit'] }}" @selected((string)old('create_raw')===(string)$raw5085['id'])>{{ $raw5085['name'] }} — {{ $raw5085['unit'] }}</option>@endforeach</select></label>
                    <label class="t5085-field">كمية الاستهلاك <span id="t5085-unit" class="t5085-help">بوحدة المخزون</span><input type="number" name="create_qty" min=".001" max="10000" step=".001" required value="{{ old('create_qty') }}" placeholder="0.050"><span class="t5085-help" id="t5085-qty-help">الكمية لكل وحدة من الإضافة، لا لكل وجبة.</span></label>
                    <label class="t5085-field">أقصى كمية لكل وجبة<input type="number" name="create_max" min="1" max="20" step="1" required value="{{ old('create_max',1) }}"></label>
                    <label class="t5085-field t5085-wide">صورة الإضافة (اختياري)<input type="file" name="create_image" accept="image/png,image/webp,image/jpeg"><span class="t5085-help">PNG / WebP / JPG حتى 2MB و1600×1600.</span></label>
                </div>
            </div>
            <div class="t5085-section">
                <h3>2. اختيار الوجبات</h3>
                <input class="t5085-search" id="t5085-search" type="search" placeholder="ابحث عن وجبة أو تصنيف" aria-label="البحث عن وجبة">
                <div class="t5085-picktools">
                    <button type="button" class="t5085-light" id="t5085-all">تحديد النتائج الظاهرة</button>
                    <button type="button" class="t5085-light" id="t5085-none">إلغاء التحديد</button>
                    <span class="t5085-count" id="t5085-count" aria-live="polite">0 محددة</span>
                </div>
                <div class="t5085-list" id="t5085-list">
                @forelse($create5085['products'] as $meal5085)
                    <label class="t5085-product" data-blocked="{{ $meal5085['reason']?'1':'0' }}" data-search="{{ $meal5085['name'].' '.$meal5085['category'] }}">
                        <input type="checkbox" name="create_products[]" value="{{ $meal5085['id'] }}" @checked(in_array((string)$meal5085['id'],array_map('strval',$picked5085),true)) @disabled((bool)$meal5085['reason'])>
                        <span>{{ $meal5085['name'] }}<small>{{ $meal5085['reason']?:$meal5085['category'] }}</small></span>
                    </label>
                @empty
                    <p class="t5085-help">لا توجد وجبات مؤهلة للربط.</p>
                @endforelse
                </div>
                <p class="t5085-help">تظهر الإضافة كخيار للزبون فقط في الوجبات المحددة. يمكنك تعديل الروابط والأسعار لاحقًا من بطاقة الإضافة.</p>
            </div>
        </div>
        <div class="t5085-foot">
            <label class="t5085-field">حالة الإنشاء
                <select name="create_state" required><option value="draft" @selected(old('create_state','draft')==='draft')>حفظ مسودة — لا تظهر للبيع</option><option value="publish" @selected(old('create_state')==='publish')>حفظ ونشر للوجبات المحددة</option></select>
            </label>
            <label style="font-size:13px"><input type="checkbox" name="create_confirmed" value="1" required> أؤكد المعلومات والوجبات المحددة</label>
            <button type="submit" class="t5085-open" id="t5085-submit">حفظ الإضافة</button>
        </div>
    </form>
    <details style="margin-top:12px">
        <summary style="cursor:pointer;font-size:13px;color:#801831">محرر المنتج والنسخ الفردي</summary>
        <div class="ac-flex" style="margin-top:10px">
            <select id="ac-product" class="ac-input"><option value="">اختر المنتج</option>@foreach($products as $p)<option value="{{ route('products.edit',$p) }}">{{ $p->name_ar ?: $p->name }}</option>@endforeach</select>
            <a id="ac-open" class="ac-btn" href="{{ route('products.index') }}">فتح محرر المنتج</a>
        </div>
    </details>
</section>
<script>
(()=>{
 const form=document.getElementById('t5085-form'),toggle=document.getElementById('t5085-toggle');
 if(!form||!toggle)return;
 const list=[...form.querySelectorAll('.t5085-product')],count=document.getElementById('t5085-count');
 const raw=document.getElementById('t5085-raw'),unit=document.getElementById('t5085-unit'),help=document.getElementById('t5085-qty-help');
 const submit=document.getElementById('t5085-submit');
 const checkboxes=()=>list.map(r=>r.querySelector('input')).filter(i=>!i.disabled);
 const norm=s=>String(s||'').toLowerCase().replace(/[\u064b-\u065f\u0640]/g,'').replace(/[أإآ]/g,'ا').trim();
 const update=()=>{const n=checkboxes().filter(i=>i.checked).length;count.textContent=n+' وجبة محددة';submit.disabled=n===0||form.dataset.submitting==='1';};
 toggle.addEventListener('click',()=>{form.hidden=!form.hidden;toggle.setAttribute('aria-expanded',String(!form.hidden));toggle.textContent=form.hidden?'+ إضافة جديدة':'إغلاق نموذج الإضافة';if(!form.hidden)form.querySelector('[name=create_name_ar]').focus();});
 if(!form.hidden)toggle.textContent='إغلاق نموذج الإضافة';
 document.getElementById('t5085-search').addEventListener('input',e=>{const q=norm(e.target.value);list.forEach(r=>r.hidden=!norm(r.dataset.search).includes(q));});
 document.getElementById('t5085-all').addEventListener('click',()=>{list.filter(r=>!r.hidden).forEach(r=>{const i=r.querySelector('input');if(!i.disabled)i.checked=true;});update();});
 document.getElementById('t5085-none').addEventListener('click',()=>{checkboxes().forEach(i=>i.checked=false);update();});
 form.addEventListener('change',update);
 function showUnit(){const u=raw.selectedOptions[0]?.dataset.unit||'';unit.textContent=u||'بوحدة المخزون';help.textContent=u==='kg'?'50 غرام = 0.050 كيلوغرام.':'الكمية لكل وحدة من الإضافة، لا لكل وجبة.';}
 raw.addEventListener('change',showUnit);showUnit();update();
 form.addEventListener('submit',e=>{if(form.dataset.submitting==='1'||!checkboxes().some(i=>i.checked)||!form.checkValidity()){e.preventDefault();return;}form.dataset.submitting='1';submit.disabled=true;submit.textContent='جاري الحفظ...';});
 document.getElementById('ac-product').addEventListener('change',function(){document.getElementById('ac-open').href=this.value||@json(route('products.index'));});
})();
</script>
"""
def atomic(p,data,info):
    fd,tmp=tempfile.mkstemp(prefix=".tish5085-",dir=p.parent)
    try:
        with os.fdopen(fd,"wb") as f:f.write(data)
        os.chmod(tmp,stat.S_IMODE(info.st_mode))
        if os.geteuid()==0:os.chown(tmp,info.st_uid,info.st_gid)
        os.replace(tmp,p)
    finally:
        if os.path.exists(tmp):os.unlink(tmp)
def main():
    ap=argparse.ArgumentParser();ap.add_argument("--root",required=True,type=Path);ap.add_argument("--apply",action="store_true");a=ap.parse_args()
    root=a.root.resolve();paths=[root/CTRL,root/VIEW]
    for p in paths:
        if not p.is_file() or p.is_symlink() or root not in p.resolve().parents:raise SystemExit("Unsafe or missing "+str(p))
    raw={p:p.read_bytes() for p in paths};c,v=[raw[p].decode() for p in paths]
    if all(MARK in s for s in (c,v)):print("V5085_ALREADY_INSTALLED");return
    if any(MARK in s for s in (c,v)):raise SystemExit("Partial V5085 installation")
    for term in ("TISH-ADDON-REVISION-INTEGRITY-V5082","function invoke(","function withCentralImage(","function signature(","function data("):
        if term not in c:raise SystemExit("Missing central contract "+term)
    product=(root/"app/Http/Controllers/Admin/TishProductAddonController.php").read_text()
    if "public static function currentItems(" not in product:raise SystemExit("Missing current-item guard")
    anchor="    private function invoke("
    if c.count(anchor)!=1:raise SystemExit("Central invoke anchor differs")
    c=c.replace(anchor,METHOD+anchor,1)
    anchor="public function store(Request $request)\n    {\n        self::authorizeActor($request->user());"
    if c.count(anchor)!=1:raise SystemExit("Central store anchor differs")
    c=c.replace(anchor,anchor+"\n        if ($request->input('operation')==='create_family') return $this->createFamilyV5085($request);",1)
    pattern=r'<div class="ac-panel"><strong>إضافة جديدة أو نسخ إضافة إلى منتج</strong>.*?</script></div>'
    v,n=re.subn(pattern,lambda m:UI,v,flags=re.S)
    if n!=1:raise SystemExit("Original creation panel differs")
    changed={paths[0]:c.encode(),paths[1]:v.encode()}
    compile_php=r"""require 'vendor/autoload.php';$app=require 'bootstrap/app.php';$app->make(\Illuminate\Contracts\Console\Kernel::class)->bootstrap();echo $app->make('blade.compiler')->compileString(stream_get_contents(STDIN));"""
    with tempfile.TemporaryDirectory() as d:
        d=Path(d);t=d/"controller.php";t.write_text(c);subprocess.run(["php","-l",str(t)],check=True)
        t=d/"view.php";t.write_bytes(subprocess.run(["runuser","-u","user","--","php","-r",compile_php],cwd=root,input=v.encode(),stdout=subprocess.PIPE,check=True).stdout);subprocess.run(["php","-l",str(t)],check=True)
        t=d/"ui.js";t.write_text(UI.split("<script>",1)[1].split("</script>",1)[0].replace("@json(route('products.index'))",'"/products"'));subprocess.run(["node","--check",str(t)],check=True)
    print("V5085_SOURCE_SYNTAX_CHECKS_OK")
    print("V5085_DRY_RUN_OK")
    if not a.apply:return
    backup=Path("/root/tish-menu-backups")/("central-addon-create-v5085-"+datetime.now().strftime("%Y%m%d-%H%M%S-%f"))
    backup.mkdir(parents=True,mode=0o700);info={p:p.stat() for p in paths}
    for p in paths:
        dst=backup/p.relative_to(root);dst.parent.mkdir(parents=True,exist_ok=True);shutil.copy2(p,dst)
    try:
        if any(p.read_bytes()!=raw[p] for p in paths):raise RuntimeError("Concurrent source change")
        for p in paths:atomic(p,changed[p],info[p])
    except BaseException:
        for p in paths:
            if p.read_bytes()==changed[p]:atomic(p,raw[p],info[p])
        raise
    print("V5085_PATCH_INSTALLED")
    print("BACKUP:",backup)
    print("No business records modified during installation.")
if __name__=="__main__":main()
