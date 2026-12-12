#!/usr/bin/env python3
"""V50.90 unified addon catalog, scoped filtering, safe linked-product archive.
Uses existing custom modifier actions; never deletes original products or historical order rows."""
import argparse, os, re, stat, tempfile, shutil, subprocess
from pathlib import Path
from datetime import datetime
MARK="TISH-UNIFIED-ADDON-CATALOG-V5090"
SERVICE="app/Support/TishLinkedProductsV5087.php"
VIEW="resources/views/admin/products/addons-center.blade.php"
CAT="public/assets/js/admin/tish-addons-catalog-v2.js"
ASSET="resources/views/admin/products/partials/tish-addons-catalog-v2.blade.php"
DATA=r"""
{{-- TISH-UNIFIED-ADDON-CATALOG-V5090 --}}
<script>
window.TishUnifiedAddonsV5090={{ \Illuminate\Support\Js::from([
 'products'=>$linked5087['products']??[],
 'links'=>$linked5087['links']??[],
 'snapshots'=>$linked5087['snapshots']??[],
 'action'=>route('products.addons.central.store'),
 'csrf'=>csrf_token(),
 'q'=>(string)request('q',''),
 'status'=>(string)request('status',''),
]) }};
</script>
<style>
.ac .ta86-tools{grid-template-columns:minmax(0,1fr) minmax(125px,190px) minmax(120px,180px) auto!important}
.ac .t5090-kind{display:inline-block;width:fit-content;padding:4px 8px;border-radius:6px;background:#f7edf1;color:#801831;font-size:11px;font-weight:650}
.ac .t5090-kind.linked{background:#eef4f0;color:#285c40}
.ac .t5090-linked-controls{display:flex;flex-wrap:wrap;gap:5px;margin-top:auto;padding-top:8px;border-top:1px solid var(--border,#eee1e6)}
.ac .t5090-linked-controls button{flex:1 1 65px;min-height:36px;border:1px solid #d8bcc6;border-radius:7px;background:transparent;color:#801831;font:inherit;font-size:12px;cursor:pointer}
.ac .t5090-linked-controls button.danger{color:#a52020;border-color:#e2b2b2}
.ac .t5090-linked-controls button:disabled{opacity:.5;cursor:not-allowed}
.ac #t5090-confirm{width:min(460px,calc(100% - 28px));max-height:85dvh;overflow:auto;border:1px solid #e5d5dd;border-radius:14px;background:var(--card-bg,#fff);color:inherit;padding:20px;box-sizing:border-box}
.ac #t5090-confirm::backdrop{background:#24121c88}
.ac #t5090-confirm form{display:grid;gap:12px}
.ac #t5090-confirm h3,.ac #t5090-confirm p{margin:0;line-height:1.65}
.ac #t5090-confirm .t5090-confirm-buttons{display:flex;justify-content:flex-end;gap:8px}
.ac #t5090-confirm button{min-height:40px;padding:8px 14px;border:1px solid #d8bcc6;border-radius:8px;background:transparent;color:inherit;font:inherit;cursor:pointer}
.ac #t5090-confirm button[type=submit]{background:#98143c;color:#fff;border-color:#98143c}
.ac #t5090-confirm button:disabled{opacity:.5;cursor:not-allowed}
@media(max-width:850px){.ac .ta86-tools{grid-template-columns:1fr 1fr!important}.ac .ta86-tools input{grid-column:1/-1}}
@media(max-width:480px){.ac .ta86-tools{grid-template-columns:1fr!important}}
</style>
"""
RECORDS=r"""
 // TISH-UNIFIED-ADDON-CATALOG-V5090
 const linkedData=window.TishUnifiedAddonsV5090||{};
 const linkedProducts=new Map((linkedData.products||[]).map(p=>[String(p.id),p]));
 const linkedGroups=new Map();
 const statuses={active:'مفعلة',disabled:'معطلة',draft:'مسودة'};
 for(const [sid,links] of Object.entries(linkedData.links||{})){
   const source=linkedProducts.get(String(sid));
   if(!source)continue;
   const visible=(links||[]).filter(r=>Object.hasOwn(statuses,r.state));
   if(!visible.length)continue;
   const group={k:'linked:'+sid,name:source.name,source,linked:true,all:visible,records:[]};
   for(const r of visible){
     const parent=linkedProducts.get(String(r.parent));
     const product=parent?.name||('منتج #'+r.parent);
     const search=norm([source.name,source.name_en,source.category,product,parent?.name_en,'منتج مرتبط',statuses[r.state]].join(' ')).toLowerCase();
     if(linkedData.status&&((linkedData.status==='active')!==(r.state==='active')))continue;
     const q=norm(linkedData.q).toLowerCase();
     if(q&&!search.includes(q))continue;
     group.records.push({row:null,name:source.name,product,active:r.state==='active',state:r.state,missing:false,search,parentId:r.parent,price:source.price,linked:true});
   }
   if(group.records.length)linkedGroups.set(group.k,group);
 }
"""
CARD=r"""
 function linkedCard(g,rr){
   const card=make('article','ta86-card');card.dataset.tish5079='1';card.dataset.linkedSource=String(g.source.id);
   const head=make('div','ta86-card-head');
   head.append(make('h4','',g.name),make('span','ta86-count',rr.length+' رابط في العرض'));card.append(head);
   card.append(make('span','t5090-kind linked','منتج موجود · '+g.source.category));
   const n=g.all.filter(r=>r.state==='active').length,d=g.all.filter(r=>r.state==='draft').length;
   card.append(make('div','tish5079-state '+(n?'':'off'),n+' مفعلة · '+(g.all.length-n-d)+' معطلة · '+d+' مسودة'));
   const facts=make('div','ta86-facts');
   const fact=(n,v)=>{const f=make('div','');f.append(make('span','',n),make('strong','',v));facts.append(f)};
   fact('السعر الأساسي ₪',g.source.price||'—');fact('التسعير','سعر الفرع الأصلي');
   fact('الاستهلاك','وصفة أو مخزون المنتج الأصلي');card.append(facts);
   const chips=make('div','ta86-chips');
   for(const r of rr)chips.append(make('span','ta86-chip '+(r.active?'':'ta86-off'),r.product+' · '+statuses[r.state]));
   card.append(chips);
   if(!g.source.eligible)card.append(make('div','ta86-warning','المنتج الأصلي غير منشور أو غير فعال؛ يمكن تعديل الروابط أو إزالتها دون تفعيله تلقائياً.'));
   const actions=make('div','t5090-linked-controls');
   const button=(text,fn,cls='')=>{const b=make('button',cls,text);b.type='button';b.addEventListener('click',fn);actions.append(b);return b};
   const edit=mode=>document.getElementById('t5085-create')?.dispatchEvent(new CustomEvent('tish:edit-linked-v5090',{detail:{id:String(g.source.id),mode}}));
   button('تعديل الروابط',()=>edit('edit'));
   if(g.all.some(r=>r.state!=='active'))button('تفعيل',()=>edit('enable')).disabled=!g.source.eligible;
   if(n)button('تعطيل',()=>confirmLinked(g,'disable'));
   button('حذف الروابط',()=>confirmLinked(g,'archive'),'danger');
   card.append(actions);return card;
 }
 function confirmLinked(g,mode){
   const root=document.querySelector('.ac');if(!root)return;
   let dialog=document.getElementById('t5090-confirm');
   if(!dialog){dialog=make('dialog','');dialog.id='t5090-confirm';root.append(dialog);}
   if(typeof dialog.showModal!=='function'){alert('المتصفح لا يدعم نافذة التأكيد. استخدم نموذج الربط للتعطيل.');return;}
   if(dialog.open)return;
   dialog.replaceChildren();
   const f=make('form','');f.method='POST';f.action=linkedData.action;f.dataset.confirmBypass='1';
   for(const [name,value] of Object.entries({_token:linkedData.csrf,operation:'linked_product_save',linked_source:g.source.id,linked_mode:mode,linked_snapshot:linkedData.snapshots?.[g.source.id]||''})){
     const i=make('input','');i.type='hidden';i.name=name;i.value=String(value);f.append(i);
   }
   const archive=mode==='archive';
   f.append(make('h3','',archive?'حذف روابط المنتج':'تعطيل روابط المنتج'),make('p','',g.name+' — '+g.all.length+' رابط في النطاق الكامل.'));
   f.append(make('p','',archive?'سيتم حذف المسودات وأرشفة الروابط المنشورة حتى لا يظهر المنتج مرة أخرى كاقتراح تلقائي. المنتج الأصلي وفواتيره محفوظة.':'سيتم تعطيل الروابط المفعلة فقط، دون تغيير المنتج الأصلي أو المسودات.'));
   const label=make('label',''),check=make('input','');check.type='checkbox';check.name='linked_confirmed';check.value='1';check.required=true;label.append(check,document.createTextNode(' أؤكد الإجراء على كامل روابط هذا المنتج'));f.append(label);
   const actions=make('div','t5090-confirm-buttons'),cancel=make('button','','إلغاء'),submit=make('button','',archive?'حذف الروابط':'تعطيل الروابط');
   cancel.type='button';submit.type='submit';cancel.onclick=()=>{if(f.dataset.submitting!=='1')dialog.close()};
   actions.append(cancel,submit);f.append(actions);dialog.append(f);
   f.addEventListener('submit',e=>{if(!f.checkValidity()||f.dataset.submitting==='1'){e.preventDefault();return;}f.dataset.submitting='1';submit.disabled=true;cancel.disabled=true;submit.textContent='جاري الحفظ…';});
   dialog.oncancel=e=>{if(f.dataset.submitting==='1')e.preventDefault();};
   dialog.showModal();
 }
"""
def swap(s,old,new,label):
    if s.count(old)!=1:raise SystemExit("Source contract differs: "+label+"; no changes")
    return s.replace(old,new,1)
def atom(p,data,st):
    fd,tmp=tempfile.mkstemp(prefix=".tish5090-",dir=p.parent)
    try:
        with os.fdopen(fd,"wb") as f:f.write(data)
        os.chmod(tmp,stat.S_IMODE(st.st_mode))
        if os.geteuid()==0:os.chown(tmp,st.st_uid,st.st_gid)
        os.replace(tmp,p)
    finally:
        if os.path.exists(tmp):os.unlink(tmp)
def main():
    ap=argparse.ArgumentParser();ap.add_argument("--root",type=Path,required=True);ap.add_argument("--apply",action="store_true");a=ap.parse_args()
    root=a.root.resolve();paths=[root/x for x in (SERVICE,VIEW,CAT,ASSET)]
    for p in paths:
        if not p.is_file() or p.is_symlink() or root not in p.resolve().parents:raise SystemExit("Unsafe or missing "+str(p))
    raw={p:p.read_bytes() for p in paths};s,v,j,asset=[raw[p].decode() for p in paths]
    if all(MARK in x for x in (s,v,j,asset)):print("V5090_ALREADY_INSTALLED");return
    if any(MARK in x for x in (s,v,j,asset)):raise SystemExit("Partial installation")
    for content,marker in [(s,"TISH-LINKED-PRODUCTS-POS-V5088"),(v,"TISH-ADDON-POPUP-V50882"),(j,"TISH-ADDON-DASHBOARD-UX-V5086")]:
        if marker not in content:raise SystemExit("Missing prerequisite "+marker)
    # Include non-active products referenced by current links so they remain manageable.
    s=swap(s,"return Product::query()->where('is_raw_material',false)->where('is_active',true)\n            ->with(['category','restaurantMenuItems'])",
        """// TISH-UNIFIED-ADDON-CATALOG-V5090
        return Product::query()->where('is_raw_material',false)
            ->where(fn($q)=>$q->where('is_active',true)
                ->orWhereIn('id',DB::table(self::TABLE)->whereIn('state',['active','disabled','draft'])->select('source_product_id'))
                ->orWhereIn('id',DB::table(self::TABLE)->whereIn('state',['active','disabled','draft'])->select('parent_product_id')))
            ->with(['category','restaurantMenuItems'])""","admin product scope")
    s=swap(s,"return $p->restaurantMenuItems->contains(fn($m)=>$m->is_active&&$m->show_in_qr);","return $p->is_active && !$p->is_raw_material && $p->restaurantMenuItems->contains(fn($m)=>$m->is_active&&$m->show_in_qr);","eligibility")
    s=swap(s,"'id'=>(int)$p->id,'name'=>$p->name_ar?:$p->name,","'id'=>(int)$p->id,'name'=>$p->name_ar?:$p->name,'name_en'=>$p->name,","product metadata")
    s=swap(s,"$links=$rows->map(fn($rs)=>$rs->map(fn($r)=>['parent'=>(int)$r->parent_product_id,'state'=>$r->state])->values())->all();",
        "$links=$rows->map(fn($rs)=>$rs->reject(fn($r)=>$r->state==='archived')->map(fn($r)=>['parent'=>(int)$r->parent_product_id,'state'=>$r->state])->values())->filter(fn($rs)=>$rs->isNotEmpty())->all();","hide archived from admin only")
    s=swap(s,"whereIn('state',['active','disabled'])","whereIn('state',['active','disabled','archived'])","keep published exclusions")
    s=swap(s,"'linked_mode'=>'required|in:draft,publish,disable'","'linked_mode'=>'required|in:draft,publish,disable,archive'","archive validation")
    s=swap(s,"if($v['linked_mode']!=='disable'&&!$parents)","if(!in_array($v['linked_mode'],['disable','archive'],true)&&!$parents)","archive selection")
    s=swap(s,"            if($v['linked_mode']==='disable'){",
        """            if($v['linked_mode']==='archive'){
                if(!$rows->contains(fn($r)=>in_array($r->state,['active','disabled','draft'],true)))self::fail('لا توجد روابط حالية للحذف.');
                // Published links retain tombstones to prevent legacy global side suggestions.
                DB::table(self::TABLE)->where('source_product_id',$sourceId)->whereIn('state',['active','disabled'])
                    ->update(['state'=>'archived','updated_at'=>now()]);
                DB::table(self::TABLE)->where('source_product_id',$sourceId)->where('state','draft')->delete();
                return;
            }
            if($v['linked_mode']==='disable'){""","archive transaction")
    s=swap(s,"in_array($r->state,['active','disabled'],true)))","in_array($r->state,['active','disabled','archived'],true)))","preserve published lifecycle")
    s=swap(s,"->whereNotIn('parent_product_id',$parents)\n                    ->update(['state'=>'disabled'","->whereNotIn('parent_product_id',$parents)->where('state','!=','archived')\n                    ->update(['state'=>'disabled'","never resurrect archived links implicitly")
    s=swap(s,"$v['linked_mode']==='disable'?'تم تعطيل روابط المنتج دون تعطيل المنتج الأصلي.':",
        "$v['linked_mode']==='archive'?'تم حذف روابط الإضافة من الكتالوج مع حفظ المنتج الأصلي والفواتير.':\n            ($v['linked_mode']==='disable'?'تم تعطيل روابط المنتج دون تعطيل المنتج الأصلي.':","archive status")
    s=swap(s,"'تم حفظ ربط المنتج بـ '.count($parents).' وجبة.');","'تم حفظ ربط المنتج بـ '.count($parents).' وجبة.'));","status expression")
    # Existing linked editor is the one source of truth for selection and validation.
    v=swap(v," load(true);\n})();\n</script>\n@endif",
        """ document.getElementById('t5085-create').addEventListener('tish:edit-linked-v5090',e=>{
   cat.value='';for(const o of source.options)o.hidden=false;
   source.value=String(e.detail.id);mode.value='publish';search.value='';
   const categoryFilter=document.getElementById('t5087-meal-category');if(categoryFilter)categoryFilter.value='';
   load();
   if(e.detail.mode==='enable'){
     const ids=(links[source.value]||[]).filter(r=>['active','disabled','draft'].includes(r.state)).map(r=>String(r.parent));
     rows.forEach(r=>{const i=r.querySelector('input');i.checked=!i.disabled&&ids.includes(r.dataset.id);});update();
   }else if(!(links[source.value]||[]).some(r=>['active','draft'].includes(r.state))){
     const ids=(links[source.value]||[]).filter(r=>r.state==='disabled').map(r=>String(r.parent));
     rows.forEach(r=>{const i=r.querySelector('input');i.checked=!i.disabled&&ids.includes(r.dataset.id);});update();
   }
   f.querySelector('[name=linked_confirmed]').checked=false;
 });
 load(true);
})();
</script>
@endif""","linked editor event")
    v=swap(v," buttons.forEach(b=>b.addEventListener('click',()=>{if(!submitting())show(b.dataset.t50881,true);}));",
        """ root.addEventListener('tish:edit-linked-v5090',()=>{if(!submitting())show('product',true);});
 buttons.forEach(b=>b.addEventListener('click',()=>{if(!submitting())show(b.dataset.t50881,true);}));""","popup integration")
    v=swap(v,"@include('admin.products.partials.tish-addons-catalog-v2')",DATA+"\n@include('admin.products.partials.tish-addons-catalog-v2')","catalog payload")
    # The original table remains available, including when there are no custom rows.
    j=swap(j," if(!rows.length)return;"," // linked-only catalogs must render even with no custom records","empty custom catalog")
    j=swap(j," const groups=new Map();",RECORDS+"\n const groups=new Map();","linked records")
    j=swap(j," const list=[...groups.values()].sort((a,b)=>a.name.localeCompare(b.name,'ar'));",
        """ for(const [k,g] of linkedGroups){groups.set(k,g);records.push(...g.records);}
 const list=[...groups.values()].sort((a,b)=>a.name.localeCompare(b.name,'ar'));""","unified list")
    j=swap(j,"'كتالوج الإضافات'","'كتالوج الإضافات الموحد'","heading")
    j=swap(j,"'روابط بتكلفة ناقصة'","'تكلفة ناقصة (مخصصة)'","cost count scope")
    j=swap(j," tools.append(search,product,toggle);panel.append(tools);",
        """ const kind=make('select','ta86-input');kind.setAttribute('aria-label','مصدر الإضافة');
 for(const [value,name] of [['','كل أنواع الإضافات'],['custom','إضافة مخصصة'],['linked','منتج موجود']]){const o=make('option','',name);o.value=value;kind.append(o);}
 kind.addEventListener('change',()=>{selected=null;draw()});
 tools.append(search,product,kind,toggle);panel.append(tools);""","type filter")
    j=swap(j,"function match(x){return (mode==='all'","function match(x){return (!kind.value||(kind.value==='linked')===!!x.linked)&&(mode==='all'","match source")
    j=swap(j," function draw(){",CARD+"\n function draw(){","linked card")
    j=swap(j,"const rr=g.records.filter(match);if(!rr.length)continue;shown++;","const rr=g.records.filter(match);if(!rr.length)continue;shown++;if(g.linked){grid.append(linkedCard(g,rr));continue;}","linked render")
    j=swap(j,"   card.append(head);\n   const prices","   card.append(head,make('span','t5090-kind','إضافة مخصصة'));\n   const prices","custom source tag")
    j=swap(j,"for(const x of records)x.row.classList.toggle","for(const x of records)if(x.row)x.row.classList.toggle","raw table isolation")
    j=swap(j,"'عرض السجلات الأصلية'","'سجلات الإضافات المخصصة'","raw button label") if j.count("'عرض السجلات الأصلية'")==1 else j.replace("'عرض السجلات الأصلية'","'سجلات الإضافات المخصصة'")
    j=swap(j,"'إخفاء السجلات الأصلية'","'إخفاء السجلات المخصصة'","raw toggle label")
    j=swap(j,"title.textContent=raw?'السجلات الأصلية'","title.textContent=raw?'السجلات الأصلية للإضافات المخصصة'","raw detail label")
    # The linked cost is not estimated here, never label it zero or complete.
    j=swap(j,"result.textContent='عرض '+shown+' تعريف من '+list.length+'، ضمن '+records.length+' سجل مطابق لفلاتر الصفحة. الإجراءات المركزية تعرض نطاقها الكامل قبل الحفظ.';",
        """result.textContent='عرض '+shown+' تعريف من '+list.length+'، ضمن '+records.length+' رابط مطابق لفلاتر الصفحة. تكلفة المنتجات المرتبطة غير محسوبة في هذا العرض؛ الإجراءات تعرض نطاقها الكامل قبل الحفظ.';""","scope and cost note")
    asset,n=re.subn(r"(tish-addons-catalog-v2\.js'\)\s*\}\}\?v=)[^\"'\s<>]+",lambda m:m.group(1)+"5090",asset)
    if n!=1:raise SystemExit("Catalog asset version differs")
    asset+="\n{{-- "+MARK+" --}}\n"
    changed={p:x.encode() for p,x in zip(paths,(s,v,j,asset))}
    compile_php=r"""require 'vendor/autoload.php';$app=require 'bootstrap/app.php';$app->make(\Illuminate\Contracts\Console\Kernel::class)->bootstrap();echo $app->make('blade.compiler')->compileString(stream_get_contents(STDIN));"""
    probe=r"""require 'vendor/autoload.php';$app=require 'bootstrap/app.php';$app->make(\Illuminate\Contracts\Console\Kernel::class)->bootstrap();
if(!\App\Support\TishLinkedProductsV5087::ready())throw new \RuntimeException('Linked product table missing');
$c=\Illuminate\Support\Facades\DB::selectOne("SHOW COLUMNS FROM tish_product_addon_links LIKE 'state'");
if(!$c||!preg_match('/^varchar\((\d+)\)$/i',$c->Type,$m)||(int)$m[1]<8)throw new \RuntimeException('Unexpected state schema');
echo "V5090_SCHEMA_CONTRACT_OK\n";"""
    subprocess.run(["runuser","-u","user","--","php","-r",probe],cwd=root,check=True)
    with tempfile.TemporaryDirectory() as d:
        d=Path(d)
        for i,(p,data) in enumerate(changed.items()):
            if p.suffix==".js":
                t=d/f"{i}.js";t.write_bytes(data);subprocess.run(["node","--check",str(t)],check=True)
            else:
                if p.name.endswith(".blade.php"):data=subprocess.run(["runuser","-u","user","--","php","-r",compile_php],cwd=root,input=data,stdout=subprocess.PIPE,check=True).stdout
                t=d/f"{i}.php";t.write_bytes(data);subprocess.run(["php","-l",str(t)],check=True)
        # Fixture uses real grouping code without a browser or DB.
        fixture="const assert=require('node:assert/strict');const norm=s=>String(s??'').replace(/\\s+/g,' ').trim();const window={TishUnifiedAddonsV5090:{products:[{id:1,name:'Burger'},{id:2,name:'Sauce',category:'sauce',price:'4'}],links:{2:[{parent:1,state:'active'},{parent:3,state:'archived'},{parent:4,state:'draft'}]},status:''}};\n"
        t=d/"fixture.js";t.write_text(fixture+RECORDS+"\nassert.equal(linkedGroups.size,1);assert.equal(linkedGroups.get('linked:2').records.length,2);assert.equal(linkedGroups.get('linked:2').all.length,2);assert.equal(linkedGroups.get('linked:2').records.filter(r=>r.active).length,1);console.log('V5090_CATALOG_FIXTURES_PASS');")
        subprocess.run(["node",str(t)],check=True)
    print("V5090_DRY_RUN_OK")
    if not a.apply:return
    backup=Path("/root/tish-menu-backups")/("unified-addon-catalog-v5090-"+datetime.now().strftime("%Y%m%d-%H%M%S-%f"))
    backup.mkdir(parents=True,mode=0o700);info={p:p.stat() for p in paths}
    for p in paths:
        dst=backup/p.relative_to(root);dst.parent.mkdir(parents=True,exist_ok=True);shutil.copy2(p,dst)
    try:
        if any(p.read_bytes()!=raw[p] for p in paths):raise RuntimeError("Concurrent source change")
        for p in paths:atom(p,changed[p],info[p])
    except BaseException:
        for p in paths:
            if p.read_bytes()==changed[p]:atom(p,raw[p],info[p])
        raise
    print("V5090_PATCH_INSTALLED")
    print("BACKUP:",backup)
    print("No data changed during installation. Existing product prices, inventory and order history unchanged.")
if __name__=="__main__":main()
