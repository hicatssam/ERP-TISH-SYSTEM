#!/usr/bin/env python3
"""V50.88.1: unify source selection above existing independent forms."""
import argparse, os, stat, tempfile, subprocess, shutil
from pathlib import Path
from datetime import datetime
MARK="TISH-ADDON-SOURCE-SWITCH-V50881"
VIEW="resources/views/admin/products/addons-center.blade.php"
CHOOSER=r"""
{{-- TISH-ADDON-SOURCE-SWITCH-V50881 --}}
<div id="t50881-source" hidden aria-label="مصدر الإضافة">
    <strong>اختر مصدر الإضافة</strong>
    <div class="t50881-choices">
        <button type="button" data-t50881="product" aria-pressed="false" aria-controls="t50881-product">
            <span>منتج موجود بالنظام</span><small>اختر من جميع الفئات، دون إعادة تعريف المنتج أو وصفته.</small>
        </button>
        <button type="button" data-t50881="raw" aria-pressed="false" aria-controls="t5085-form">
            <span>إضافة مخصصة</span><small>اسم وسعر ومادة خام وكمية استهلاك.</small>
        </button>
    </div>
</div>
<style>
.ac #t50881-source{margin:14px 0 10px;padding:12px;background:#faf6f8;border:1px solid #eadde3;border-radius:10px}
.ac #t50881-source[hidden],.ac .t5087-details[hidden]{display:none!important}
.ac .t50881-choices{display:grid;grid-template-columns:repeat(2,minmax(0,1fr));gap:9px;margin-top:8px}
.ac .t50881-choices button{display:flex;flex-direction:column;align-items:flex-start;gap:4px;text-align:start;min-width:0;padding:12px;border:1px solid #decfd5;background:white;color:#38232c;border-radius:9px;cursor:pointer;font:inherit}
.ac .t50881-choices button span{font-weight:700;font-size:14px}
.ac .t50881-choices button small{font-size:12px;color:#74616a;line-height:1.6}
.ac .t50881-choices button[aria-pressed=true]{border-color:#98143c;background:#fff2f6;box-shadow:inset 0 -2px #98143c}
.ac .t50881-choices button:disabled{opacity:.55;cursor:not-allowed}
.ac .t50881-choices button:focus-visible{outline:2px solid #98143c;outline-offset:2px}
.ac .t5087-details.t50881-managed{border:0!important;padding:0!important;margin-top:12px!important}
.ac .t5087-details.t50881-managed>summary{display:none!important}
@media(max-width:550px){.ac .t50881-choices{grid-template-columns:1fr}}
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
 toggle.setAttribute('aria-controls','t50881-source t5085-form'+(linked?' t50881-product':''));
 let mode=null,last=linked?'product':'raw';
 function show(next,focus=false){
   if(next==='product'&&!linked)next='raw';
   mode=next;
   if(next)last=next;
   chooser.hidden=!next;
   raw.hidden=next!=='raw';
   if(linked){linked.hidden=next!=='product';linked.open=next==='product';}
   toggle.setAttribute('aria-expanded',String(!!next));
   toggle.textContent=next?'إغلاق نموذج الإضافة':'+ إضافة جديدة';
   buttons.forEach(b=>b.setAttribute('aria-pressed',String(b.dataset.t50881===next)));
   if(focus&&next){
     (next==='product'?document.getElementById('t5087-category'):raw.querySelector('[name=create_name_ar]'))?.focus({preventScroll:true});
   }
 }
 toggle.addEventListener('click',()=>show(mode?null:last,true));
 buttons.forEach(b=>b.addEventListener('click',()=>show(b.dataset.t50881,true)));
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
    if MARK in s:print("V50881_ALREADY_INSTALLED");return
    for marker in ("TISH-LINKED-PRODUCTS-V5087","TISH-CENTRAL-ADDON-CREATE-V5085","TISH-ADDON-DASHBOARD-UX-V5086"):
        if marker not in s:raise SystemExit("Missing prerequisite "+marker)
    if s.count('id="t5087-form"')!=1 or s.count('id="t5085-form"')!=1:raise SystemExit("Expected two independent forms")
    anchor='    <form id="t5085-form"'
    s=swap(s,anchor,CHOOSER+"\n"+anchor,"source chooser")
    anchor="toggle.addEventListener('click',()=>{form.hidden=!form.hidden;"
    s=swap(s,anchor,"toggle.addEventListener('click',()=>{if(toggle.dataset.tishUnified==='1')return;form.hidden=!form.hidden;","legacy toggle")
    anchor=""" document.getElementById('ac-product').addEventListener('change',function(){document.getElementById('ac-open').href=this.value||@json(route('products.index'));});
})();
</script>"""
    s=swap(s,anchor,anchor+"\n"+JS,"unified handler")
    data=s.encode()
    compile_php=r"""require 'vendor/autoload.php';$app=require 'bootstrap/app.php';$app->make(\Illuminate\Contracts\Console\Kernel::class)->bootstrap();echo $app->make('blade.compiler')->compileString(stream_get_contents(STDIN));"""
    with tempfile.TemporaryDirectory() as d:
        d=Path(d);t=d/"view.php"
        t.write_bytes(subprocess.run(["runuser","-u","user","--","php","-r",compile_php],cwd=root,input=data,stdout=subprocess.PIPE,check=True).stdout)
        subprocess.run(["php","-l",str(t)],check=True)
        t=d/"source.js";t.write_text(JS.split("<script>",1)[1].split("</script>",1)[0]);subprocess.run(["node","--check",str(t)],check=True)
    print("V50881_DRY_RUN_OK")
    if not a.apply:return
    backup=Path("/root/tish-menu-backups")/("addon-source-v50881-"+datetime.now().strftime("%Y%m%d-%H%M%S-%f"))
    backup.mkdir(parents=True,mode=0o700);dst=backup/VIEW;dst.parent.mkdir(parents=True);shutil.copy2(p,dst)
    st=p.stat();fd,tmp=tempfile.mkstemp(prefix=".tish50881-",dir=p.parent)
    try:
        with os.fdopen(fd,"wb") as f:f.write(data)
        os.chmod(tmp,stat.S_IMODE(st.st_mode))
        if os.geteuid()==0:os.chown(tmp,st.st_uid,st.st_gid)
        if p.read_bytes()!=original:raise RuntimeError("Concurrent source change")
        os.replace(tmp,p)
    finally:
        if os.path.exists(tmp):os.unlink(tmp)
    print("V50881_PATCH_INSTALLED")
    print("BACKUP:",backup)
    print("UI only; both existing forms, CSRF, validation, database and prices retained.")
if __name__=="__main__":main()
