#!/usr/bin/env python3
"""TISH V50.79: primary catalog card actions using verified family identity."""
import argparse, os, re, shutil, stat, subprocess, tempfile
from pathlib import Path
from datetime import datetime
MARK="TISH-MAIN-ADDON-CARDS-V5079"
CTRL="app/Http/Controllers/Admin/TishCentralAddonLinksController.php"
VIEW="resources/views/admin/products/partials/tish-central-addon-links-v3.blade.php"
CAT="public/assets/js/admin/tish-addons-catalog-v2.js"
SAVE="app/Http/Controllers/Admin/TishProductAddonController.php"
METHOD=r"""
    // TISH-MAIN-ADDON-CARDS-V5079
    private function mainCardActionV5079(Request $request)
    {
        self::authorizeActor($request->user());
        $v=$request->validate([
            'operation'=>'required|in:card_disable,card_enable,card_delete,card_edit',
            'family'=>'required|string|size:64','snapshot'=>'required|string|size:64',
            'confirmed'=>'accepted',
            'card_name'=>'nullable|string|max:180','card_name_ar'=>'nullable|string|max:180',
            'card_price'=>'nullable|numeric|min:0|max:10000|decimal:0,2',
            'card_material'=>'nullable|integer|min:1',
            'card_quantity'=>'nullable|numeric|min:0.001|max:10000|decimal:0,3',
            'card_max'=>'nullable|integer|min:1|max:20',
            'card_category'=>'nullable|in:auto,addon,sauce',
        ]);
        if (!empty($v['card_material']) && !isset($v['card_quantity'])) self::fail('عند تغيير المادة الخام يجب تحديد كمية الاستهلاك بوحدة المادة الجديدة.');
        $initial=self::data()[$v['family']]??null;
        if (!$initial) self::fail('لم تعد الإضافة موجودة. حدّث الصفحة.');
        $ids=array_unique(array_merge(array_keys($initial['choices']),array_map(fn($x)=>(int)$x['product']->id,$initial['rows'])));
        $n=DB::transaction(function() use($request,$v,$ids){
            Product::query()->whereIn('id',$ids)->orderBy('id')->lockForUpdate()->get();
            $f=self::data()[$v['family']]??null;
            if (!$f || !hash_equals($f['token'],$v['snapshot'])) self::fail('تغيرت الإضافة؛ حدّث الصفحة وأعد المحاولة.');
            $targets=[];
            foreach($f['choices'] as $pid=>$c) {
                if (empty($c['reason']) && $c['item']) $targets[(int)$c['item']->id]=$c;
            }
            if (!$targets) self::fail('لا توجد نسخ مؤهلة.');
            // Refuse a destructive or shared edit if any current row is ambiguous.
            if (in_array($v['operation'],['card_delete','card_edit'],true)) {
                foreach($f['rows'] as $row) {
                    if (!isset($targets[(int)$row['m']->id])) self::fail('توجد نسخ غير مؤهلة أو متعارضة. استخدم إدارة المنتجات أولًا.');
                }
            }
            if ($v['operation']==='card_delete' && DB::table('order_item_modifiers')->whereIn('modifier_id',array_keys($targets))->exists()) {
                self::fail('توجد نسخة مرتبطة بطلب سابق؛ لم يتم حذف أي نسخة. استخدم التعطيل.');
            }
            $count=0;
            foreach($targets as $id=>$c) {
                $p=$c['product'];$m=$c['item'];
                $values=['modifier_id'=>$id,'central_revision'=>1];
                if ($v['operation']==='card_disable') {
                    if (!$c['active']) continue;
                    $values['operation']='disable';
                } elseif ($v['operation']==='card_enable') {
                    if ($c['active']) continue;
                    $values+=['operation'=>'publish','confirm_publish'=>1];
                } elseif ($v['operation']==='card_delete') {
                    $values+=['operation'=>'delete','confirm_delete'=>1];
                } else {
                    $a=$m->ingredientAdjustments()->firstOrFail();
                    if (abs((float)$a->quantity_delta-round((float)$a->quantity_delta,3))>0.0000001
                        || (bool)$m->is_default || (bool)$m->allow_quantity!==((int)$m->max_quantity>1)
                        || abs((float)$m->price_delta-round((float)$m->price_delta,2))>0.0000001) {
                        self::fail('إعدادات خاصة في إحدى النسخ؛ استخدم محرر المنتج.');
                    }
                    $layer=$m->configuration['tish_builder_layer']??[];
                    $values+=['operation'=>'save',
                        'name'=>$v['card_name']??$m->name,
                        'name_ar'=>$v['card_name_ar']??($m->name_ar?:$m->name),
                        'price_delta'=>$v['card_price']??(string)round((float)$m->price_delta,2),
                        'ingredient_product_id'=>$v['card_material']??$a->ingredient_product_id,
                        'quantity_delta'=>$v['card_quantity']??(string)round((float)$a->quantity_delta,3),
                        'max_quantity'=>$v['card_max']??$m->max_quantity,
                        'x'=>$layer['x']??15,'y'=>$layer['y']??40,'width'=>$layer['width']??70,'height'=>$layer['height']??15];
                    $same=(string)$values['name']===(string)$m->name
                        && (string)$values['name_ar']===(string)($m->name_ar?:$m->name)
                        && (float)$values['price_delta']===(float)$m->price_delta
                        && (int)$values['ingredient_product_id']===(int)$a->ingredient_product_id
                        && (float)$values['quantity_delta']===(float)$a->quantity_delta
                        && (int)$values['max_quantity']===(int)$m->max_quantity;
                    $category=$v['card_category']??null;
                    $current=$m->configuration['tish_addon_category']??'auto';
                    if ($same && ($category===null || $category===$current)) continue;
                    $this->invoke($request,$p,$values);
                    $old=Modifier::query()->findOrFail($id);
                    $new=!empty($old->configuration['tish_replaced_by'])?Modifier::query()->findOrFail($old->configuration['tish_replaced_by']):$old;
                    $cfg=$new->configuration??[];
                    // Preserve family linkage and per-product layer; classification is presentation metadata.
                    $cfg['tish_central_link']=$f['key'];
                    if ($category==='auto') unset($cfg['tish_addon_category']);
                    elseif ($category!==null) $cfg['tish_addon_category']=$category;
                    $new->update(['configuration'=>$cfg]);
                    $count++;
                    continue;
                }
                $this->invoke($request,$p,$values);
                $count++;
            }
            return $count;
        });
        return redirect()->route('products.addons.index')->with('tish_addon_status','تم تنفيذ العملية على '.$n.' نسخة مؤهلة.');
    }
"""
UI=r"""
{{-- TISH-MAIN-ADDON-CARDS-V5079 --}}
@php($tish5079Raw = \App\Models\Product::query()->where('is_raw_material',true)->where('is_active',true)->orderBy('name_ar')->get(['id','name','name_ar','unit'])->map(fn($p)=>['id'=>$p->id,'name'=>$p->name_ar?:$p->name,'unit'=>$p->getRawOriginal('unit')])->values())
<style>
.ta86-card .tish5079-head{display:flex;gap:9px;align-items:center;flex-wrap:wrap}
.ta86-card .tish5079-img{width:50px;height:50px;object-fit:contain;background:#faf5f6;border-radius:7px}
.ta86-card .tish5079-state{font-size:12px;font-weight:700;color:#267241}
.ta86-card .tish5079-state.off{color:#a52020}
.ta86-card .tish5079-controls{display:grid;grid-template-columns:repeat(3,minmax(0,1fr));gap:6px}
.ta86-card .tish5079-controls button{border:1px solid #d8bcc6;border-radius:7px;padding:8px 4px;background:#fff;color:#801831;font:inherit;font-size:12px;cursor:pointer}
.ta86-card .tish5079-controls button.danger{color:#a52020;border-color:#e2b2b2}
#tish5079-dialog{width:min(520px,94vw);max-height:88vh;overflow:auto;border:1px solid #d7bec8;border-radius:14px;padding:18px;color:#36262e;background:#fff;direction:rtl}
#tish5079-dialog::backdrop{background:#24121c88}
#tish5079-dialog form{display:grid;gap:10px}
#tish5079-dialog input:not([type=checkbox]),#tish5079-dialog select{box-sizing:border-box;width:100%;padding:8px;border:1px solid #d7bec8;border-radius:6px}
#tish5079-dialog label{display:block;font-size:13px}
#tish5079-dialog button{padding:10px;border:1px solid #801831;border-radius:7px;background:#801831;color:white;font:inherit;cursor:pointer}
#tish5079-dialog button.cancel{background:#fff;color:#801831}
#tish5079-dialog h3{margin:0;color:#801831}
#tish5079-dialog p{margin:0;font-size:13px;line-height:1.6}
.ta86 .tish5079-notice{padding:9px;background:#f7edf0;color:#801831;border-radius:7px}
</style>
<script>
;(()=>{
 'use strict';
 const families={{ \Illuminate\Support\Js::from($centralAddons) }};
 const materials={{ \Illuminate\Support\Js::from($tish5079Raw) }};
 const post={{ \Illuminate\Support\Js::from(route('products.addons.central.store')) }};
 const csrf={{ \Illuminate\Support\Js::from(csrf_token()) }};
 const message={{ \Illuminate\Support\Js::from(session('tish_addon_status','')) }};
 const errors={{ \Illuminate\Support\Js::from($errors->all()) }};
 const norm=s=>String(s??'').normalize('NFKC').replace(/[\u064B-\u065F\u0670\u0640]/g,'').replace(/[أإآ]/g,'ا').replace(/\s+/g,' ').trim().toLowerCase();
 const el=(tag,cls,txt)=>{const n=document.createElement(tag);if(cls)n.className=cls;if(txt!==undefined)n.textContent=txt;return n;};
 const eligible=f=>(f.products||[]).filter(p=>p.edit_modifier_id&&!p.reason);
 const dialog=el('dialog');dialog.id='tish5079-dialog';
 function hidden(form,name,value){const i=el('input');i.type='hidden';i.name=name;i.value=value;form.append(i);}
 function show(f,op){
   const rows=eligible(f),active=rows.filter(p=>p.active);
   const target=op==='card_disable'?active:op==='card_enable'?rows.filter(p=>!p.active):rows;
   if(!target.length)return;
   dialog.replaceChildren();
   const form=el('form');form.method='POST';form.action=post;
   hidden(form,'_token',csrf);hidden(form,'family',f.key);hidden(form,'snapshot',f.token);hidden(form,'operation',op);
   const titles={card_disable:'تعطيل الإضافة',card_enable:'تفعيل النسخ الموجودة',card_delete:'حذف الإضافة',card_edit:'تعديل المعلومات المركزية'};
   form.append(el('h3','',titles[op]+' — '+f.name));
   form.append(el('p','','المادة #'+f.material_id+' · '+f.quantity+' '+f.unit));
   form.append(el('p','','النطاق: '+target.length+' نسخة مؤهلة في كامل الكتالوج (بغض النظر عن فلتر الصفحة). '+target.map(p=>p.name).join('، ')));
   if(f.excluded_active)form.append(el('p','','روابط نشطة مستثناة: '+f.excluded_active+'، لن تعدّل.'));
   if(op==='card_delete')form.append(el('p','','إذا ارتبطت أي نسخة بطلب سابق، يرفض النظام الحذف كله. لا تُحذف المواد الخام أو الطلبات.'));
   if(op==='card_enable')form.append(el('p','','يتم تفعيل النسخ الموجودة فقط، ولا تُنشأ روابط لمنتجات جديدة.'));
   if(op==='card_edit'){
     form.append(el('p','','اترك أي حقل فارغًا للحفاظ على قيمته لكل منتج. تغيير المادة يتطلب كمية جديدة بوحدة المخزون.'));
     const field=(label,name,type,placeholder,min,max,step)=>{
       const l=el('label','',label),i=el('input');i.name=name;i.type=type;i.placeholder=placeholder||'';
       if(min!==undefined)i.min=min;if(max!==undefined)i.max=max;if(step!==undefined)i.step=step;
       l.append(i);form.append(l);
     };
     field('الاسم العربي','card_name_ar','text',f.name);
     field('الاسم الإنجليزي','card_name','text','دون تغيير');
     field('سعر البيع ₪','card_price','number',String(f.source_price),0,10000,'.01');
     const l=el('label','','المادة الخام'),sel=el('select');sel.name='card_material';
     const first=el('option','','دون تغيير (#'+f.material_id+')');first.value='';sel.append(first);
     materials.forEach(m=>{const o=el('option','',m.name+' — '+(m.unit||'')+' (#'+m.id+')');o.value=m.id;sel.append(o);});
     l.append(sel);form.append(l);
     field('كمية الاستهلاك بوحدة المادة','card_quantity','number',String(f.quantity),'.001',10000,'.001');
     field('الحد الأقصى للكمية','card_max','number','دون تغيير',1,20,1);
     const c=el('label','','نوع الإضافة'),s=el('select');s.name='card_category';
     for(const [value,title] of [['','دون تغيير'],['auto','تصنيف تلقائي'],['addon','إضافة عادية'],['sauce','صوص']]){const o=el('option','',title);o.value=value;s.append(o);}
     c.append(s);form.append(c);
     const qty=form.elements.namedItem('card_quantity');
     sel.addEventListener('change',()=>{qty.required=!!sel.value;});
   }
   const label=el('label'),check=el('input');check.type='checkbox';check.name='confirmed';check.value='1';check.required=true;
   label.append(check,document.createTextNode(' أؤكد النطاق والتغييرات'));form.append(label);
   const submit=el('button','',titles[op]);submit.type='submit';
   const cancel=el('button','cancel','إلغاء');cancel.type='button';cancel.onclick=()=>dialog.close();
   form.append(submit,cancel);dialog.append(form);dialog.showModal();
 }
 function init(){
   if(!document.body||document.getElementById(dialog.id))return;
   document.body.append(dialog);
   const enhance=()=>{
     const panel=document.querySelector('.ta86');
     if(panel&&(message||errors.length)&&!panel.querySelector('.tish5079-notice')){
       const notice=el('div','tish5079-notice',errors.length?errors.join(' — '):message);notice.setAttribute('role','status');panel.prepend(notice);
     }
     document.querySelectorAll('.ta86-grid .ta86-card').forEach(card=>{
       if(card.dataset.tish5079)return;
       const title=card.querySelector('h4');if(!title)return;
       card.dataset.tish5079='1';
       const match=families.filter(f=>norm(f.name)===norm(title.textContent));
       if(match.length!==1){
         card.append(el('small','ta86-warning','التحكم الجماعي يحتاج تعريفًا مركزيًا واحدًا مطابقًا؛ استخدم إدارة المنتجات.'));
         return;
       }
       const f=match[0],rows=eligible(f),active=rows.filter(p=>p.active).length;
       if(!rows.length)return;
       const info=el('div','tish5079-head');
       if(typeof f.image_path==='string'&&/^\/assets\/tish-paper\/builder\/[a-z0-9_.-]+\.(?:png|webp|jpe?g)$/i.test(f.image_path)){
         const img=el('img','tish5079-img');img.src=f.image_path;img.alt=f.name;img.loading='lazy';info.append(img);
       }
       const state=active===0?'معطلة':active===rows.length?'مفعلة':'مفعلة جزئيًا';
       info.append(el('span','tish5079-state '+(active?'':'off'),state+' · '+active+' من '+rows.length+' روابط مؤهلة'));
       if(f.excluded_active)info.append(el('small','ta86-warning','روابط مفعلة مستثناة: '+f.excluded_active));
       title.parentElement.after(info);
       const controls=el('div','tish5079-controls');
       const add=(op,label,cls)=>{const b=el('button',cls,label);b.type='button';b.onclick=()=>show(f,op);controls.append(b);};
       add('card_edit','تعديل');
       if(active)add('card_disable','تعطيل');
       if(active<rows.length)add('card_enable','تفعيل');
       add('card_delete','حذف','danger');
       card.append(controls);
     });
   };
   new MutationObserver(enhance).observe(document.body,{childList:true,subtree:true});
   enhance();
 }
 if(document.readyState==='loading')document.addEventListener('DOMContentLoaded',init,{once:true});else init();
})();
</script>
"""
def atomic(p,data,info):
    fd,tmp=tempfile.mkstemp(prefix=".tish5079-",dir=p.parent)
    try:
        with os.fdopen(fd,"wb") as f:f.write(data)
        os.chmod(tmp,stat.S_IMODE(info.st_mode))
        if os.geteuid()==0:os.chown(tmp,info.st_uid,info.st_gid)
        os.replace(tmp,p)
    finally:
        if os.path.exists(tmp):os.unlink(tmp)
def main():
    ap=argparse.ArgumentParser();ap.add_argument("--root",required=True,type=Path);ap.add_argument("--apply",action="store_true")
    a=ap.parse_args();root=a.root.resolve()
    paths=[root/x for x in (CTRL,VIEW,CAT,SAVE)]
    for p in paths:
        if not p.is_file() or p.is_symlink() or root not in p.resolve().parents:raise SystemExit("Missing or unsafe "+str(p))
    raw={p:p.read_bytes() for p in paths};c,v,j,s=[raw[p].decode() for p in paths]
    if MARK in c and MARK in v:print("V5079_ALREADY_INSTALLED");return
    if MARK in c or MARK in v:raise SystemExit("Partial V5079 install")
    for token in ("ta86-grid","ta86-card","ta86-card-head"):
        if token not in j:raise SystemExit("Unexpected catalog UI: "+token)
    for token in ("TISH-ADDON-CONTROLS-V50783","$centralAddons","$formRow['active']","$formRow['edit_modifier_id']"):
        if token not in v:raise SystemExit("Missing prerequisite: "+token)
    for token in ("function data(","function invoke(","function store(","self::authorizeActor","hash_equals","DB::transaction","edit_modifier_id","centralImagePath"):
        if token not in c:raise SystemExit("Unexpected central controller: "+token)
    for token in ("confirm_publish","confirm_delete","order_item_modifiers","tish_replaced_by","central_revision"):
        if token not in s:raise SystemExit("Missing lifecycle guard: "+token)
    anchor="    private function invoke("
    if c.count(anchor)!=1:raise SystemExit("Invoke anchor differs")
    c=c.replace(anchor,METHOD+"\n"+anchor,1)
    pattern=r"(public function store\s*\(Request \$request\)\s*\{\s*self::authorizeActor\(\$request->user\(\)\);)"
    c,n=re.subn(pattern,lambda m:m.group(0)+"""
        if (in_array($request->input('operation'),['card_disable','card_enable','card_delete','card_edit'],true)) {
            return $this->mainCardActionV5079($request);
        }
""",c)
    if n!=1:raise SystemExit("Central store anchor differs")
    # Fix previously omitted accepted confirmation on the individual toggle form.
    anchor="""<input type="hidden" name="operation" value="{{ $formRow['active'] ? 'disable' : 'publish' }}">"""
    if v.count(anchor)!=1:raise SystemExit("Individual toggle form differs")
    v=v.replace(anchor,anchor+"\n            <input type=\"hidden\" name=\"confirm_publish\" value=\"1\">",1)
    # Existing central partial has admin-only outer guard; append before its last endif.
    index=v.rfind("@endif")
    if index<0:raise SystemExit("Admin guard missing")
    v=v[:index]+UI+"\n"+v[index:]
    v=v.replace("<span>V25.4</span>","<span>V50.79</span>",1)
    changed={paths[0]:c.encode(),paths[1]:v.encode()}
    php=r"""require 'vendor/autoload.php';$app=require 'bootstrap/app.php';$app->make(\Illuminate\Contracts\Console\Kernel::class)->bootstrap();echo $app->make('blade.compiler')->compileString(stream_get_contents(STDIN));"""
    compiled=subprocess.run(["runuser","-u","user","--","php","-r",php],cwd=root,input=v.encode(),stdout=subprocess.PIPE,check=True).stdout
    with tempfile.TemporaryDirectory() as d:
        d=Path(d)
        for name,data in [("controller.php",changed[paths[0]]),("compiled.php",compiled)]:
            t=d/name;t.write_bytes(data);subprocess.run(["php","-l",str(t)],check=True)
        script=UI.split("<script>",1)[1].split("</script>",1)[0]
        script=re.sub(r"\{\{.*?\}\}","null",script)
        t=d/"card.js";t.write_text(script);subprocess.run(["node","--check",str(t)],check=True)
    print("V5079_PHP_BLADE_JS_SYNTAX_OK")
    print("V5079_DRY_RUN_OK")
    if not a.apply:return
    backup=Path("/root/tish-menu-backups")/("main-addon-cards-v5079-"+datetime.now().strftime("%Y%m%d-%H%M%S-%f"))
    backup.mkdir(parents=True,mode=0o700);info={p:p.stat() for p in changed}
    for p in changed:
        dst=backup/p.relative_to(root);dst.parent.mkdir(parents=True,exist_ok=True);shutil.copy2(p,dst)
    try:
        for p in paths:
            if p.read_bytes()!=raw[p]:raise RuntimeError("Concurrent edit: "+str(p))
        for p,data in changed.items():atomic(p,data,info[p])
    except BaseException:
        for p,data in changed.items():
            if p.read_bytes()==data:atomic(p,raw[p],info[p])
        raise
    print("V5079_PATCH_INSTALLED")
    print("BACKUP:",backup)
    print("No records modified during installation.")
if __name__=="__main__":main()
