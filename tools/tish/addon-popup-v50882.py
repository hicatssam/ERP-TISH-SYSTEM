#!/usr/bin/env python3
"""V50.88.2: accessible native dialog for both addon creation paths."""
import argparse, os, stat, tempfile, subprocess, shutil
from pathlib import Path
from datetime import datetime
MARK="TISH-ADDON-POPUP-V50882"
VIEW="resources/views/admin/products/addons-center.blade.php"
CSS=r"""
<style>
/* TISH-ADDON-POPUP-V50882 */
.ac #t50882-dialog{box-sizing:border-box;position:fixed;inset:0;margin:auto;width:min(1080px,calc(100% - 32px));max-width:none;max-height:calc(100dvh - 32px);height:auto;padding:0;border:1px solid #e6d9df;border-radius:17px;background:var(--card-bg,#fff);color:inherit;box-shadow:0 24px 90px #24101d45;overflow:hidden}
.ac #t50882-dialog:not([open]){display:none!important}
.ac #t50882-dialog[open]{display:flex;flex-direction:column;animation:t50882-in .18s ease-out}
.ac #t50882-dialog::backdrop{background:rgba(32,17,26,.55);backdrop-filter:blur(2px)}
.ac .t50882-head{display:flex;justify-content:space-between;align-items:center;gap:16px;flex:none;padding:17px 22px;border-bottom:1px solid #eee2e8}
.ac .t50882-head h2{font-size:20px;line-height:1.4;margin:0 0 4px;color:inherit}
.ac .t50882-head p{margin:0;font-size:13px;color:#82717a;line-height:1.5}
.ac .t50882-close{display:grid;place-items:center;flex:none;width:36px;height:36px;border:1px solid #e7dbe1;border-radius:9px;background:transparent;color:inherit;font:inherit;font-size:24px;line-height:1;cursor:pointer}
.ac #t50882-dialog #t50881-source{flex:none;margin:12px 20px 0;padding:10px 12px}
.ac #t50882-dialog .t50881-choices button{padding:9px 13px}
.ac .t50882-body{min-height:0;overflow:auto;overscroll-behavior:contain;padding:12px 20px 0;scrollbar-gutter:stable}
.ac #t50882-dialog #t5085-form{margin:0;padding:0;border:0}
.ac #t50882-dialog .t5087-details{margin:0!important}
.ac #t50882-dialog .t5085-columns{gap:12px;align-items:start}
.ac #t50882-dialog .t5085-section{padding:14px;background:transparent}
.ac #t50882-dialog .t5085-fields{gap:10px}
.ac #t50882-dialog .t5085-field{font-size:13px}
.ac #t50882-dialog .t5085-field input,.ac #t50882-dialog .t5085-field select,.ac #t50882-dialog .t5085-search{min-height:40px;padding:9px 10px}
.ac #t50882-dialog .t5085-list{max-height:clamp(140px,37dvh,380px);gap:5px;scrollbar-gutter:stable}
.ac #t50882-dialog .t5085-product{padding:8px 10px;min-height:43px;line-height:1.4}
.ac #t50882-dialog .t5085-product[hidden]{display:none!important}
.ac #t50882-dialog .t5085-product:has(input:disabled){opacity:.55;cursor:not-allowed}
.ac .t50882-meal-filters{display:grid;grid-template-columns:minmax(0,1fr) minmax(0,1fr);gap:8px}
.ac .t50882-meal-filters select{min-height:40px;min-width:0;width:100%;padding:8px;border:1px solid #dcd1d6;border-radius:8px;background:transparent;color:inherit;font:inherit;font-size:13px}
.ac #t50882-dialog .t5085-foot{position:sticky;bottom:0;z-index:2;background:var(--card-bg,#fff);margin:12px -20px 0;padding:12px 20px;border-top:1px solid #e9dce3;box-shadow:0 -5px 13px #38232c08;gap:10px}
.ac #t50882-dialog .t5085-foot>label{font-size:12px}
.ac #t50882-dialog .t5085-foot .t5085-open{margin-inline-start:auto}
.ac .t50882-actions{display:flex;gap:8px;align-items:center;flex-wrap:wrap}
.ac .t50882-cancel{border:1px solid #dccdd4;border-radius:8px;background:transparent;color:inherit;font:inherit;font-weight:600;min-height:40px;padding:8px 15px;cursor:pointer}
.ac #t50882-dialog .t5085-status{margin:0 0 10px}
.ac #t50882-dialog #t5087-info{padding:10px 12px;border-radius:8px;background:#faf3f6;color:#781b39;font-weight:600;line-height:1.6}
.ac #t50882-dialog :is(button,select,input):focus-visible{outline:2px solid #98143c;outline-offset:2px}
html.t50882-open{overflow:hidden}
@keyframes t50882-in{from{opacity:0;transform:translateY(7px)}to{opacity:1;transform:none}}
@media(max-width:850px){.ac #t50882-dialog .t5085-columns{grid-template-columns:1fr}.ac #t50882-dialog .t5085-list{max-height:245px}}
@media(max-width:550px){.ac #t50882-dialog{width:100%;max-height:100dvh;height:100dvh;border:0;border-radius:0}.ac .t50882-head{padding:12px 14px}.ac .t50882-head h2{font-size:17px}.ac #t50882-dialog #t50881-source{margin:9px 12px 0;padding:8px}.ac #t50882-dialog .t50881-choices{grid-template-columns:repeat(2,minmax(0,1fr))}.ac #t50882-dialog .t50881-choices button{padding:8px}.ac #t50882-dialog .t50881-choices small{font-size:10px}.ac .t50882-body{padding:10px 12px 0}.ac #t50882-dialog .t5085-foot{margin-inline:-12px;padding:10px 12px;padding-bottom:max(10px,env(safe-area-inset-bottom))}.ac #t50882-dialog .t5085-foot>label{width:100%}.ac .t50882-actions{width:100%;flex-wrap:nowrap}.ac #t50882-dialog .t50882-actions button{width:auto;flex:1}.ac .t50882-meal-filters{grid-template-columns:1fr}}
@media(prefers-reduced-motion:reduce){.ac #t50882-dialog[open]{animation:none}}
</style>
"""
JS=r"""
<script>
(()=>{
 const root=document.getElementById('t5085-create');
 const toggle=document.getElementById('t5085-toggle');
 const chooser=document.getElementById('t50881-source');
 const raw=document.getElementById('t5085-form');
 const linked=root?.querySelector('.t5087-details');
 if(!root||!toggle||!chooser||!raw)return;
 const buttons=[...chooser.querySelectorAll('[data-t50881]')];
 const product=buttons.find(b=>b.dataset.t50881==='product');
 const initial=!raw.hidden?'raw':linked?.open?'product':null;
 if(!linked){product.disabled=true;product.title='جدول ربط المنتجات غير جاهز';}
 else{linked.id='t50881-product';linked.classList.add('t50881-managed');}
 toggle.dataset.tishUnified='1';
 const dialog=document.createElement('dialog');
 const native=typeof dialog.showModal==='function';
 let body=null,head=null,close=null,rawAlert=null;
 let mode=null,last=linked?'product':'raw';
 function el(tag,cls,text){const e=document.createElement(tag);if(cls)e.className=cls;if(text)e.textContent=text;return e;}
 const submitting=()=>[raw,linked?.querySelector('form')].some(f=>f?.dataset.submitting==='1');
 if(native){
   dialog.id='t50882-dialog';dialog.dir='rtl';dialog.setAttribute('aria-labelledby','t50882-title');
   head=el('header','t50882-head');const titleBox=el('div');
   const title=el('h2','','إضافة جديدة');title.id='t50882-title';
   titleBox.append(title,el('p','','اختر المصدر ثم حدد الوجبات المرتبطة.'));
   close=el('button','t50882-close','×');close.type='button';close.setAttribute('aria-label','إغلاق النافذة');
   head.append(titleBox,close);body=el('div','t50882-body');
   root.append(dialog);dialog.append(head,chooser,body);
   rawAlert=root.querySelector('.t5085-status[role="alert"]');
   if(rawAlert&&!linked?.contains(rawAlert))body.append(rawAlert);else rawAlert=null;
   body.append(raw);
   if(linked){
     const existing=linked.querySelector('#t5087-existing')?.parentElement;
     const form=linked.querySelector('form');
     if(existing&&form)linked.insertBefore(existing,form);
     body.append(linked);
   }
   toggle.setAttribute('aria-haspopup','dialog');
   toggle.setAttribute('aria-controls',dialog.id);
   close.addEventListener('click',()=>{if(!submitting())dialog.close();});
   dialog.addEventListener('cancel',e=>{if(submitting())e.preventDefault();});
   dialog.addEventListener('close',()=>{
      document.documentElement.classList.remove('t50882-open');
      mode=null;toggle.setAttribute('aria-expanded','false');toggle.textContent='+ إضافة جديدة';toggle.focus({preventScroll:true});
   });
   for(const f of [raw,linked?.querySelector('form')].filter(Boolean)){
     const foot=f.querySelector('.t5085-foot'),submit=foot?.querySelector('button[type="submit"]');
     if(!submit)continue;
     const actions=el('div','t50882-actions');
     const cancel=el('button','t50882-cancel','إغلاق');cancel.type='button';
     cancel.addEventListener('click',()=>{if(!submitting())dialog.close();});
     foot.append(actions);actions.append(cancel,submit);
   }
 }else toggle.setAttribute('aria-controls','t50881-source t5085-form'+(linked?' t50881-product':''));
 function show(next,focus=false){
   if(next==='product'&&!linked)next='raw';
   mode=next;
   if(next)last=next;
   chooser.hidden=!next;
   raw.hidden=next!=='raw';
   if(rawAlert)rawAlert.hidden=next!=='raw';
   if(linked){linked.hidden=next!=='product';linked.open=next==='product';}
   toggle.setAttribute('aria-expanded',String(!!next));
   toggle.textContent=native?'+ إضافة جديدة':next?'إغلاق نموذج الإضافة':'+ إضافة جديدة';
   buttons.forEach(b=>b.setAttribute('aria-pressed',String(b.dataset.t50881===next)));
   if(native&&next&&!dialog.open){
     dialog.showModal();document.documentElement.classList.add('t50882-open');
   }else if(native&&!next&&dialog.open){dialog.close();}
   if(body&&next)body.scrollTop=0;
   if(focus&&next)(next==='product'?document.getElementById('t5087-category'):raw.querySelector('[name=create_name_ar]'))?.focus({preventScroll:true});
 }
 // Exact category filters complement existing text filtering and bulk selection.
 for(const prefix of ['t5085','t5087']){
   const search=document.getElementById(prefix+'-search'),list=document.getElementById(prefix+'-list');
   if(!search||!list)continue;
   const cats=[...new Set([...list.querySelectorAll('[data-meal-category]')].map(r=>r.dataset.mealCategory).filter(Boolean))].sort((a,b)=>a.localeCompare(b,'ar'));
   const wrap=el('div','t50882-meal-filters'),select=el('select');
   select.id=prefix+'-meal-category';select.setAttribute('aria-label','تصفية الوجبات حسب الفئة');
   for(const cat of ['',...cats]){const o=el('option','',cat||'كل فئات الوجبات');o.value=cat;select.append(o);}
   search.before(wrap);wrap.append(search,select);
   select.addEventListener('change',()=>search.dispatchEvent(new Event('input',{bubbles:true})));
 }
 toggle.addEventListener('click',()=>{if(!submitting())show(native?last:mode?null:last,true);});
 buttons.forEach(b=>b.addEventListener('click',()=>{if(!submitting())show(b.dataset.t50881,true);}));
 show(initial);
})();
</script>
"""
def swap(s,old,new,label):
    if s.count(old)!=1:raise SystemExit("Source contract differs: "+label+"; no changes")
    return s.replace(old,new,1)
def main():
    ap=argparse.ArgumentParser();ap.add_argument("--root",type=Path,required=True);ap.add_argument("--apply",action="store_true");a=ap.parse_args()
    root=a.root.resolve();p=root/VIEW
    if not p.is_file() or p.is_symlink() or root not in p.resolve().parents:raise SystemExit("Unsafe path")
    original=p.read_bytes();s=original.decode()
    if MARK in s:print("V50882_ALREADY_INSTALLED");return
    for marker in ("TISH-ADDON-SOURCE-SWITCH-V50881","TISH-LINKED-PRODUCTS-V5087","TISH-CENTRAL-ADDON-CREATE-V5085"):
        if marker not in s:raise SystemExit("Missing prerequisite "+marker)
    # Only replace the known unified UI handler, not either form's submit logic.
    anchor=" const root=document.getElementById('t5085-create');"
    if s.count(anchor)!=1:raise SystemExit("Unified handler differs")
    i=s.index(anchor);start=s.rfind("<script>",0,i);end=s.index("</script>",i)+len("</script>")
    if start<0 or "show(initial);" not in s[start:end] or "toggle.dataset.tishUnified='1'" not in s[start:end]:raise SystemExit("Unified handler contract differs")
    s=s[:start]+CSS+JS+s[end:]
    s=swap(s,'data-search="{{ $meal5085[\'name\'].\' \'.$meal5085[\'category\'] }}"','data-meal-category="{{ $meal5085[\'category\'] }}" data-search="{{ $meal5085[\'name\'].\' \'.$meal5085[\'category\'] }}"',"raw category data")
    s=swap(s,'data-search="{{ $p5087[\'name\'].\' \'.$p5087[\'category\'] }}"','data-meal-category="{{ $p5087[\'category\'] }}" data-search="{{ $p5087[\'name\'].\' \'.$p5087[\'category\'] }}"',"linked category data")
    s=swap(s,"list.forEach(r=>r.hidden=!norm(r.dataset.search).includes(q));","const cat=document.getElementById('t5085-meal-category')?.value||'';list.forEach(r=>r.hidden=(!norm(r.dataset.search).includes(q)||!!cat&&r.dataset.mealCategory!==cat));","raw search")
    s=swap(s,"rows.forEach(r=>{r.hidden=r.dataset.id===source.value||!norm(r.dataset.search).includes(q);});","const cat=document.getElementById('t5087-meal-category')?.value||'';rows.forEach(r=>{r.hidden=r.dataset.id===source.value||!norm(r.dataset.search).includes(q)||!!cat&&r.dataset.mealCategory!==cat;});","linked search")
    data=s.encode()
    compile_php=r"""require 'vendor/autoload.php';$app=require 'bootstrap/app.php';$app->make(\Illuminate\Contracts\Console\Kernel::class)->bootstrap();echo $app->make('blade.compiler')->compileString(stream_get_contents(STDIN));"""
    with tempfile.TemporaryDirectory() as d:
        d=Path(d);t=d/"view.php"
        t.write_bytes(subprocess.run(["runuser","-u","user","--","php","-r",compile_php],cwd=root,input=data,stdout=subprocess.PIPE,check=True).stdout)
        subprocess.run(["php","-l",str(t)],check=True)
        t=d/"popup.js";t.write_text(JS.split("<script>",1)[1].split("</script>",1)[0]);subprocess.run(["node","--check",str(t)],check=True)
    print("V50882_DRY_RUN_OK")
    if not a.apply:return
    backup=Path("/root/tish-menu-backups")/("addon-popup-v50882-"+datetime.now().strftime("%Y%m%d-%H%M%S-%f"))
    backup.mkdir(parents=True,mode=0o700);dst=backup/VIEW;dst.parent.mkdir(parents=True);shutil.copy2(p,dst)
    st=p.stat();fd,tmp=tempfile.mkstemp(prefix=".tish50882-",dir=p.parent)
    try:
        with os.fdopen(fd,"wb") as f:f.write(data)
        os.chmod(tmp,stat.S_IMODE(st.st_mode))
        if os.geteuid()==0:os.chown(tmp,st.st_uid,st.st_gid)
        if p.read_bytes()!=original:raise RuntimeError("Concurrent source change")
        os.replace(tmp,p)
    finally:
        if os.path.exists(tmp):os.unlink(tmp)
    print("V50882_PATCH_INSTALLED")
    print("BACKUP:",backup)
    print("UI only. Existing forms, routes, CSRF and business records retained.")
if __name__=="__main__":main()
