#!/usr/bin/env python3
"""TISH V50.81: consolidate catalog identity and safe lifecycle contracts.
Run dry-run first. Installation never changes business records."""
import argparse, os, re, shutil, stat, subprocess, tempfile
from pathlib import Path
from datetime import datetime
MARK="TISH-ADDON-CONSISTENCY-V5081"
CENTER="app/Http/Controllers/Admin/TishAddonCenterController.php"
CENTRAL="app/Http/Controllers/Admin/TishCentralAddonLinksController.php"
PRODUCT="app/Http/Controllers/Admin/TishProductAddonController.php"
VIEW="resources/views/admin/products/addons-center.blade.php"
PART="resources/views/admin/products/partials/tish-central-addon-links-v3.blade.php"
CAT="public/assets/js/admin/tish-addons-catalog-v2.js"
ASSET="resources/views/admin/products/partials/tish-addons-catalog-v2.blade.php"
MENU="app/Http/Controllers/Concerns/ResolvesCustomerMenuBranding.php"
def swap(s,old,new,label):
    if s.count(old)!=1:raise SystemExit("Source contract differs: "+label+"; no changes")
    return s.replace(old,new,1)
def atomic(p,data,info):
    fd,tmp=tempfile.mkstemp(prefix=".tish5081-",dir=p.parent)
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
    paths=[root/x for x in (CENTER,CENTRAL,PRODUCT,VIEW,PART,CAT,ASSET,MENU)]
    for p in paths:
        if not p.is_file() or p.is_symlink() or root not in p.resolve().parents:raise SystemExit("Missing or unsafe: "+str(p))
    raw={p:p.read_bytes() for p in paths}
    ce,c,s,v,u,j,asset,menu=[raw[p].decode() for p in paths]
    if all(MARK in raw[p].decode() for p in paths):print("V5081_ALREADY_INSTALLED");return
    if any(MARK in raw[p].decode() for p in paths):raise SystemExit("Partial V5081 install; review required")
    if "TISH-MAIN-ADDON-CARDS-V5079" not in c or "TISH-ADDON-DIALOG-V50791" not in u:
        raise SystemExit("V50.79.1 prerequisite missing")
    # Complete server-filtered record set; retain paginator API and template.
    ce=swap(ce,"$addons=$q->orderBy('modifier_group_id')->orderBy('sort_order')->orderBy('id')->paginate(30)->withQueryString();",
        """// TISH-ADDON-CONSISTENCY-V5081: never split addon families at page boundaries.
  $records=$q->orderBy('modifier_group_id')->orderBy('sort_order')->orderBy('id')->get();
  $addons=(new \\Illuminate\\Pagination\\LengthAwarePaginator($records,$records->count(),max(1,$records->count()),1,['path'=>$request->url()]))->withQueryString();""","catalog pagination")
    # Expose real row identity, not display-name heuristics.
    v=swap(v,"<tr><td>@if(is_string($img)",'<tr data-addon-id="{{ $a->id }}"><td>@if(is_string($img)',"catalog row identity")
    v=swap(v,' onsubmit="return confirm(\'هل تريد حذف هذه الإضافة؟\')"',"","legacy duplicate confirmation")
    v=v.replace("@section('content')","@section('content')\n{{-- "+MARK+" --}}",1)
    # Add exact central membership to authorized panel serialization.
    c=swap(c,"'products'=>$rows,","'products'=>$rows,\n                'member_ids'=>array_values(array_unique(array_map(fn($x)=>(int)$x['m']->id,$f['rows']))),","panel identity")
    c=swap(c,"'card_category'=>'nullable|in:auto,addon,sauce',","""'card_category'=>'nullable|in:auto,addon,sauce',
            'enable_ids'=>'nullable|array|max:200','enable_ids.*'=>'integer|distinct|min:1',""","activation validation")
    c=swap(c,"if (!$targets) self::fail('لا توجد نسخ مؤهلة.');","""if (!$targets) self::fail('لا توجد نسخ مؤهلة.');
            // TISH-ADDON-CONSISTENCY-V5081: activation is explicit, not all inactive rows.
            $enableIds=array_map('intval',$v['enable_ids']??[]);
            if ($v['operation']==='card_enable') {
                if (!$enableIds) self::fail('اختر المنتجات التي تريد إعادة تفعيل الإضافة فيها.');
                foreach($enableIds as $enableId) {
                    if (!isset($targets[$enableId]) || $targets[$enableId]['active']) self::fail('تغيرت حالة إحدى النسخ المحددة. حدّث الصفحة.');
                }
            }""","activation scope")
    c=swap(c,"if ($c['active']) continue;\n                    $values+=['operation'=>'publish','confirm_publish'=>1];",
        "if ($c['active'] || !in_array($id,$enableIds,true)) continue;\n                    $values+=['operation'=>'publish','confirm_publish'=>1];","activation selection")
    c=swap(c,"""if ($same && ($category===null || $category===$current)) continue;
                    $this->invoke($request,$p,$values);""","""if ($same && ($category===null || $category===$current)) continue;
                    if ($same) {
                        // Category is presentation metadata, not a new recipe or price revision.
                        $cfg=$m->configuration??[];
                        if ($category==='auto') unset($cfg['tish_addon_category']);
                        elseif ($category!==null) $cfg['tish_addon_category']=$category;
                        $m->update(['configuration'=>$cfg]);
                        $count++;
                        continue;
                    }
                    $this->invoke($request,$p,$values);""","category-only edit")
    # Preserve classification when copying; don't copy historical revision metadata.
    s=swap(s,"""'tish_copied_from'=>(int)$source->id,
                'tish_published'=>false,
            ];""","""'tish_copied_from'=>(int)$source->id,
                'tish_published'=>false,
            ];
            // TISH-ADDON-CONSISTENCY-V5081
            $category=$source->configuration['tish_addon_category']??null;
            if (in_array($category,['addon','sauce'],true)) $config['tish_addon_category']=$category;""","copy classification")
    # Prevent two same-display-name options being active in one builder group.
    s=swap(s,"$config=$item->configuration ?? [];\n                        $config['tish_published']=true;","""$normalizeAddonName=static fn($name)=>mb_strtolower(trim(preg_replace('/\\s+/u',' ',str_replace(['أ','إ','آ'],'ا',preg_replace('/[\\x{064B}-\\x{065F}\\x{0670}\\x{0640}]/u','',(string)$name)))));
                        $candidateName=$normalizeAddonName($item->name_ar ?: $item->name);
                        if ($group->modifiers()->where('is_active',true)->where('id','!=',$item->id)->get()->contains(fn($other)=>$normalizeAddonName($other->name_ar ?: $other->name)===$candidateName)) {
                            self::reject('توجد إضافة مفعلة بنفس الاسم لهذا المنتج. استخدم النسخة الحالية أو عدّل الاسم.');
                        }
                        $config=$item->configuration ?? [];
                        $config['tish_published']=true;""","duplicate activation")
    # Explicit classification is consumed by installed V50.77.
    if "tish_addon_category" in menu:raise SystemExit("Menu already has classification; inspect contract before changing")
    anchor="'id' => (int) $modifier->id,"
    menu=swap(menu,anchor,anchor+"""
                                    // TISH-ADDON-CONSISTENCY-V5081
                                    'addon_category' => in_array($modifier->configuration['tish_addon_category']??null,['addon','sauce'],true) ? $modifier->configuration['tish_addon_category'] : null,""","customer menu classification")
    # Provide catalog with only authorized family identity metadata. JS is deferred.
    u=swap(u,"const families={{ \\Illuminate\\Support\\Js::from($centralAddons) }};","""const families={{ \\Illuminate\\Support\\Js::from($centralAddons) }};
 // TISH-ADDON-CONSISTENCY-V5081
 window.TishAddonFamiliesV5081=families.map(f=>({key:f.key,name:f.name,member_ids:f.member_ids||[]}));""","catalog family map")
    u=swap(u,"const match=families.filter(f=>norm(f.name)===norm(title.textContent));","const match=families.filter(f=>f.key===card.dataset.addonFamily);","exact card family")
    u=swap(u,"if(op==='card_enable')form.append(el('p','','يتم تفعيل النسخ الموجودة فقط، ولا تُنشأ روابط لمنتجات جديدة.'));","""if(op==='card_enable'){
     form.append(el('p','','اختر المنتجات المراد تفعيلها. لن تتغير الروابط الأخرى.'));
     target.forEach(p=>{
       const l=el('label'),i=el('input');i.type='checkbox';i.name='enable_ids[]';i.value=p.edit_modifier_id;
       l.append(i,document.createTextNode(' '+p.name));form.append(l);
     });
   }""","explicit activation UI")
    u=swap(u,"if(!check.checked || !form.checkValidity() || form.dataset.tishSubmitting==='1'){","""if(op==='card_enable'&&!form.querySelector('input[name="enable_ids[]"]:checked')){
       event.preventDefault();alert('اختر منتجًا واحدًا على الأقل.');return;
     }
     if(!check.checked || !form.checkValidity() || form.dataset.tishSubmitting==='1'){""","activation submit check")
    # Surface ambiguous current copies before users submit bulk edit/delete.
    u=swap(u,"add('card_edit','تعديل');","""const safeAll=(f.member_ids||[]).every(id=>rows.some(p=>Number(p.edit_modifier_id)===Number(id)));
       if(safeAll)add('card_edit','تعديل');
       else card.append(el('small','ta86-warning','نسخ متعددة أو روابط تحتاج مراجعة؛ التعديل والحذف الجماعيان غير متاحين حتى مراجعتها من السجلات.'));""","ambiguous family controls")
    u=swap(u,"add('card_delete','حذف','danger');","if(safeAll)add('card_delete','حذف','danger');","ambiguous delete control")
    # Main catalog supports both schemas, exact record mapping, and scoped counts.
    j=swap(j,"['الإضافة','المواد والاستهلاك','تكلفة المواد','فرق السعر والتكلفة','المنتج','الحالة','الإدارة'].every(x=>h.includes(x))","['الإضافة','المواد والاستهلاك','المنتج','الحالة','الإدارة'].every(x=>h.includes(x))","table discovery")
    j=swap(j,"const rows=[...table.tBodies[0].rows].filter(r=>r.cells.length===8);","""// TISH-ADDON-CONSISTENCY-V5081
 const rows=[...table.tBodies[0].rows].filter(r=>r.dataset.addonId&&(r.cells.length===8||r.cells.length===6));
 const hasCost=table.tHead.rows[0].cells.length===8;
 const families=window.TishAddonFamiliesV5081||[];
 const byId=new Map();
 for(const f of families)for(const id of f.member_ids||[]){
   const k=String(id);if(!byId.has(k))byId.set(k,[]);byId.get(k).push(f);
 }""","catalog schema")
    j=swap(j,"const c=row.cells, name=label(c[0]),state=norm(c[6].textContent),cost=norm(c[3].textContent);","""const c=row.cells,name=label(c[0]),state=norm(c[hasCost?6:4].textContent),cost=hasCost?norm(c[3].textContent):'غير متاح';
  const matches=byId.get(row.dataset.addonId)||[],family=matches.length===1?matches[0]:null;""","catalog row parsing")
    j=swap(j,"return {row,name,product:norm(c[5].textContent),price:norm(c[1].textContent),materials:norm(c[2].textContent),cost,margin:norm(c[4].textContent),active:!inactive&&/مفعلة|نشطة/.test(state),missing:/غير مكتمل|غير متوفر/.test(cost)||!cost||/^[—–-]+$/.test(cost),search:norm(row.textContent).toLowerCase()};","""return {row,name,family,product:norm(c[hasCost?5:3].textContent),price:norm(c[1].textContent),materials:norm(c[2].textContent),cost,margin:hasCost?norm(c[4].textContent):'',active:!inactive&&/مفعلة|نشطة/.test(state),missing:hasCost&&(/غير مكتمل|غير متوفر/.test(cost)||!cost||/^[—–-]+$/.test(cost)),search:norm(row.textContent).toLowerCase()};""","catalog record contract")
    j=swap(j,"for(const x of records){const k=canonical(x.name);if(!groups.has(k))groups.set(k,{k,name:x.name,records:[]});groups.get(k).records.push(x)}","""for(const x of records){const k=x.family?'family:'+x.family.key:'record:'+x.row.dataset.addonId;if(!groups.has(k))groups.set(k,{k,name:x.family?.name||x.name,family:x.family,records:[]});groups.get(k).records.push(x)}""","catalog grouping")
    j=swap(j,"const card=make('article','ta86-card'),head=make('div','ta86-card-head');","""const card=make('article','ta86-card'),head=make('div','ta86-card-head');
   if(g.family)card.dataset.addonFamily=g.family.key;""","card identity")
    j=swap(j,"if(window.TishCentralAddonUI?.open(g.name,b))","if(g.family&&families.filter(f=>canonical(f.name)===canonical(g.name)).length===1&&window.TishCentralAddonUI?.open(g.name,b))","legacy modal ambiguity guard")
    j=swap(j,"unique(rr,'product').length+' منتج'","unique(rr,'product').length+' منتج في العرض'","filtered count")
    j=swap(j,"fact('تكلفة المواد ₪',costs.length===1?costs[0]:'تكاليف مختلفة');","if(hasCost)fact('تكلفة المواد ₪',costs.length===1?costs[0]:'تكاليف مختلفة');","cost authorization display")
    j=swap(j,"result.textContent='عرض '+shown+' نوع إضافة من '+list.length+'، ضمن '+records.length+' سجل حالي';","result.textContent='عرض '+shown+' تعريف من '+list.length+'، ضمن '+records.length+' سجل مطابق لفلاتر الصفحة. الإجراءات المركزية تعرض نطاقها الكامل قبل الحفظ.';","scope label")
    # Old browser asset cache must not mix new HTML with old grouping.
    asset,n=re.subn(r"(tish-addons-catalog-v2\.js'\)\s*\}\}\?v=)[^\"'\s<>]+",lambda m:m.group(1)+"5081",asset)
    if n!=1:raise SystemExit("Catalog asset version contract differs")
    asset+="\n{{-- "+MARK+" --}}\n"
    changed={p:x.encode() for p,x in zip(paths,(ce,c,s,v,u,j,asset,menu))}
    php=r"""require 'vendor/autoload.php';$app=require 'bootstrap/app.php';$app->make(\Illuminate\Contracts\Console\Kernel::class)->bootstrap();echo $app->make('blade.compiler')->compileString(stream_get_contents(STDIN));"""
    with tempfile.TemporaryDirectory() as d:
        d=Path(d)
        for i,p in enumerate(paths):
            content=changed[p]
            if p.name.endswith(".blade.php"):
                content=subprocess.run(["runuser","-u","user","--","php","-r",php],cwd=root,input=content,stdout=subprocess.PIPE,check=True).stdout
            t=d/(str(i)+(".js" if p.suffix==".js" else ".php"));t.write_bytes(content)
            subprocess.run(["node","--check",str(t)] if p.suffix==".js" else ["php","-l",str(t)],check=True)
        ui=u[u.index("{{-- TISH-MAIN-ADDON-CARDS-V5079 --}}"):]
        inline=ui.split("<script>",1)[1].split("</script>",1)[0]
        t=d/"inline.js";t.write_text(re.sub(r"\{\{.*?\}\}","null",inline));subprocess.run(["node","--check",str(t)],check=True)
    print("V5081_SOURCE_AND_SYNTAX_CHECKS_OK")
    for p in paths:print("PATCH:",p.relative_to(root))
    print("V5081_DRY_RUN_OK")
    if not a.apply:return
    backup=Path("/root/tish-menu-backups")/("addon-consistency-v5081-"+datetime.now().strftime("%Y%m%d-%H%M%S-%f"))
    backup.mkdir(parents=True,mode=0o700);info={p:p.stat() for p in paths}
    for p in paths:
        dst=backup/p.relative_to(root);dst.parent.mkdir(parents=True,exist_ok=True);shutil.copy2(p,dst)
    try:
        for p in paths:
            if p.read_bytes()!=raw[p]:raise RuntimeError("Concurrent edit: "+str(p))
        for p,data in changed.items():atomic(p,data,info[p])
    except BaseException:
        for p,data in changed.items():
            if p.read_bytes()==data:atomic(p,raw[p],info[p])
        raise
    print("V5081_PATCH_INSTALLED")
    print("BACKUP:",backup)
    print("No business data written during install; all historical rows preserved.")
if __name__=="__main__":main()
