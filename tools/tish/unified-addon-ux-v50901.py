#!/usr/bin/env python3
"""V50.90.1: compact unified add-on cards. Presentation only."""
import argparse, os, re, shutil, stat, subprocess, tempfile
from pathlib import Path
from datetime import datetime

MARK="TISH-UNIFIED-ADDON-UX-V50901"
VIEW="resources/views/admin/products/addons-center.blade.php"
CAT="public/assets/js/admin/tish-addons-catalog-v2.js"
ASSET="resources/views/admin/products/partials/tish-addons-catalog-v2.blade.php"

CSS=r"""
<style id="tish-addon-ux-v50901">
/* TISH-UNIFIED-ADDON-UX-V50901 */
.ac .ta86{--addon-accent:#98143c;--addon-line:#e8dfe3;--addon-muted:#74666c}
.ac .ta86-grid{grid-template-columns:repeat(auto-fill,minmax(min(100%,270px),1fr))!important;gap:12px!important;align-items:stretch!important}
.ac .ta86-card{padding:13px!important;gap:7px!important;border-radius:12px!important;min-height:0!important;height:auto!important}
.ac .ta86-card>.ta86-card-head{order:0;display:flex;align-items:center!important;justify-content:space-between;gap:8px}
.ac .ta86-card h4{font-size:16px!important;font-weight:750;line-height:1.5!important}
.ac .ta86-card .ta86-count{font-size:11px!important;color:var(--addon-muted);flex-shrink:0}
.ac .ta86-card>.t5090-kind{order:1;font-size:11px;padding:3px 7px}
.ac .ta86-card>.tish5079-head,.ac .ta86-card>.tish5079-state{order:2;min-height:0!important;line-height:1.55;margin:0!important}
.ac .ta86-card .tish5079-head{display:flex;align-items:center;gap:8px;flex-wrap:wrap}
.ac .ta86-card .tish5079-img{width:34px;height:34px;border-radius:7px}
.ac .ta86-card .tish5079-state{font-size:12px!important;font-weight:650}
.ac .ta86-card>.ta86-facts{order:3;display:grid!important;grid-template-columns:1fr 1fr!important;gap:0!important;border:1px solid var(--addon-line);border-radius:9px;padding:0!important;min-height:0!important}
.ac .ta86-card>.ta86-facts>div{display:flex;flex-direction:column;justify-content:flex-start;gap:3px;border:0!important;box-shadow:none!important;background:transparent!important;padding:9px 10px!important;min-height:0!important;border-radius:0!important;margin:0!important}
.ac .ta86-card>.ta86-facts>div+div{border-inline-start:1px solid var(--addon-line)!important}
.ac .ta86-card>.ta86-facts>div:last-child:not(:nth-child(2)){grid-column:1/-1;border-inline-start:0!important;border-top:1px solid var(--addon-line)!important;flex-direction:row;align-items:baseline;justify-content:space-between;gap:9px}
.ac .ta86-card>.ta86-facts>div:last-child:nth-child(2){grid-column:auto!important}
.ac .ta86-card>.ta86-facts>div:first-child{grid-column:auto!important}
.ac .ta86-card>.ta86-facts>div>span{font-size:11px!important;color:var(--addon-muted);line-height:1.5}
.ac .ta86-card>.ta86-facts>div>strong{font-size:13px!important;line-height:1.5}
.ac .ta86-card>.ta86-facts>div:first-child>strong{font-size:19px!important;color:var(--addon-accent);font-variant-numeric:tabular-nums}
.ac .ta86-card>.t50901-meals{order:4;min-width:0;display:grid;gap:5px;margin:1px 0}
.ac .t50901-meal-head{display:flex;align-items:center;justify-content:space-between;gap:8px}
.ac .t50901-meal-head strong{font-size:12px;font-weight:650}
.ac .t50901-more{border:0;background:transparent;color:var(--addon-accent);font:inherit;font-size:12px;font-weight:650;cursor:pointer;min-height:30px;padding:3px 0;text-align:start}
.ac .ta86-card .ta86-chips{display:flex!important;gap:5px!important;flex-wrap:wrap!important;justify-content:flex-start;align-items:center;min-height:0!important}
.ac .ta86-card .ta86-chip{font-size:11px!important;padding:4px 7px!important;border-radius:6px!important;line-height:1.5!important}
.ac .ta86-card .ta86-chip[hidden],.ac .t50901-more[hidden]{display:none!important}
.ac .ta86-card>.ta86-warning{order:5;font-size:11px!important;line-height:1.5;padding:5px 8px!important;margin:0!important}
.ac .ta86-card>.ta86-card-actions{order:6;margin-top:auto!important;padding-top:3px;display:flex!important;gap:5px!important}
.ac .ta86-card>.ta86-card-actions .ta86-action{flex:1 1 auto}
.ac .ta86-card>.ta86-card-actions .ta86-secondary{flex:0 0 auto}
.ac .ta86-card>.tish5079-controls,.ac .ta86-card>.t5090-linked-controls{order:7;display:flex!important;flex-wrap:wrap;gap:5px!important;padding-top:7px!important;border-top:1px solid var(--addon-line)!important}
.ac .ta86-card>.t5090-linked-controls{margin-top:auto!important}
.ac .ta86-card>.tish5079-controls button,.ac .ta86-card>.t5090-linked-controls button{flex:1 1 65px;min-height:35px!important;font-size:12px!important;border-radius:7px!important;padding:6px 8px!important}
.ac .ta86-card>.t5090-linked-controls .t50901-primary{flex:1 0 100%;background:var(--addon-accent)!important;border-color:var(--addon-accent)!important;color:white!important;font-weight:650;min-height:37px!important}
.ac .ta86-card .ta86-action{background:var(--addon-accent)!important;border-color:var(--addon-accent)!important;color:white!important}
.ac .ta86-card :is(button,a):focus-visible{outline:2px solid var(--addon-accent);outline-offset:2px}
.ac .ta86-stat strong{font-size:25px!important}
.ac .ta86-result{line-height:1.6!important}
@media(max-width:600px){.ac .ta86-grid{grid-template-columns:1fr!important}.ac .ta86-card{padding:12px!important}.ac .ta86-card h4{font-size:15px!important}.ac .ta86-card>.tish5079-controls button,.ac .ta86-card>.t5090-linked-controls button{min-height:42px!important}}
</style>
"""
HELPER=r"""
 // TISH-UNIFIED-ADDON-UX-V50901
 function compactMealsV50901(card,chips){
   const items=[...chips.children],limit=3;
   const block=make('div','t50901-meals'),head=make('div','t50901-meal-head');
   head.append(make('strong','','الوجبات المرتبطة ('+items.length+')'));
   const more=make('button','t50901-more');more.type='button';
   let expanded=false;
   function paint(){
     items.forEach((item,i)=>{item.hidden=!expanded&&i>=limit;});
     more.hidden=items.length<=limit;
     more.setAttribute('aria-expanded',String(expanded));
     more.textContent=expanded?'عرض أقل':'عرض '+Math.max(0,items.length-limit)+' أخرى';
   }
   more.addEventListener('click',()=>{expanded=!expanded;paint();});
   head.append(more);block.append(head,chips);card.append(block);paint();
 }
"""
def swap(s,old,new,label):
    if s.count(old)!=1:raise SystemExit("Source contract differs: "+label+"; no files changed")
    return s.replace(old,new,1)

def atomic(p,data,st):
    fd,tmp=tempfile.mkstemp(prefix=".tish50901-",dir=p.parent)
    try:
        with os.fdopen(fd,"wb") as f:f.write(data)
        os.chmod(tmp,stat.S_IMODE(st.st_mode))
        if os.geteuid()==0:os.chown(tmp,st.st_uid,st.st_gid)
        os.replace(tmp,p)
    finally:
        if os.path.exists(tmp):os.unlink(tmp)

def main():
    ap=argparse.ArgumentParser();ap.add_argument("--root",type=Path,required=True);ap.add_argument("--apply",action="store_true");a=ap.parse_args()
    root=a.root.resolve();paths=[root/x for x in (VIEW,CAT,ASSET)]
    for p in paths:
        if not p.is_file() or p.is_symlink() or root not in p.resolve().parents:raise SystemExit("Unsafe or missing "+str(p))
    raw={p:p.read_bytes() for p in paths};v,j,asset=[raw[p].decode() for p in paths]
    if all(MARK in x for x in (v,j,asset)):print("V50901_ALREADY_INSTALLED");return
    if any(MARK in x for x in (v,j,asset)):raise SystemExit("Partial installation")
    if any("TISH-UNIFIED-ADDON-CATALOG-V5090" not in x for x in (v,j,asset)):raise SystemExit("V5090 required")
    v=swap(v,"@endsection",CSS+"\n@endsection","final scoped style")
    j=swap(j," function linkedCard(g,rr){",HELPER+"\n function linkedCard(g,rr){","compact helper")
    j,n=re.subn(r"(?m)^([ \t]*)card\.append\(chips\);",r"\1compactMealsV50901(card,chips);",j)
    if n!=2:raise SystemExit("Expected exactly two chip renderers")
    j=swap(j,"fact('السعر الأساسي ₪',g.source.price||'—');fact('التسعير','سعر الفرع الأصلي');",
        "fact('السعر الأساسي ₪',g.source.price||'—');fact('التكلفة','غير محسوبة');","linked price and cost")
    j=swap(j,"fact('الاستهلاك','وصفة أو مخزون المنتج الأصلي');","fact('الاستهلاك','حسب المنتج الأصلي');","consumption label")
    j=swap(j,"n+' مفعلة · '+(g.all.length-n-d)+' معطلة · '+d+' مسودة'",
        "[n+' مفعلة',g.all.length-n-d>0?(g.all.length-n-d)+' معطلة':'',d>0?d+' مسودة':''].filter(Boolean).join(' · ')","concise status")
    j=swap(j,"button('تعديل الروابط',()=>edit('edit'));","button('إدارة الوجبات المرتبطة',()=>edit('edit'),'t50901-primary');","linked primary action")
    j=swap(j,"'السعر الأساسي ₪',g.source.price||'—'","'السعر الأساسي ₪',g.source.price||'—'","keep price label")
    # Price basis remains visible next to the native source label.
    j=swap(j,"'منتج موجود · '+g.source.category","'منتج موجود · '+g.source.category+' · سعر الفرع'","linked pricing basis")
    asset,n=re.subn(r"(tish-addons-catalog-v2\.js'\)\s*\}\}\?v=)5090(?=[\"'\s<>])",lambda m:m.group(1)+"50901",asset)
    if n!=1:raise SystemExit("Asset version contract differs")
    asset+="\n{{-- "+MARK+" --}}\n"
    changed={p:x.encode() for p,x in zip(paths,(v,j,asset))}
    php=r"""require 'vendor/autoload.php';$app=require 'bootstrap/app.php';$app->make(\Illuminate\Contracts\Console\Kernel::class)->bootstrap();echo $app->make('blade.compiler')->compileString(stream_get_contents(STDIN));"""
    with tempfile.TemporaryDirectory() as d:
        d=Path(d)
        for i,(p,data) in enumerate(changed.items()):
            if p.suffix==".js":
                t=d/f"{i}.js";t.write_bytes(data);subprocess.run(["node","--check",str(t)],check=True)
            else:
                t=d/f"{i}.php";t.write_bytes(subprocess.run(["runuser","-u","user","--","php","-r",php],cwd=root,input=data,stdout=subprocess.PIPE,check=True).stdout);subprocess.run(["php","-l",str(t)],check=True)
        # Run the actual UI helper against a small deterministic DOM stub.
        stub=r"""
const assert=require('node:assert/strict');
const make=(tag,cls,txt)=>({tag,cls,textContent:txt||'',children:[],hidden:false,attrs:{},append(...nodes){this.children.push(...nodes)},setAttribute(k,v){this.attrs[k]=v},addEventListener(k,fn){this[k]=fn}});
"""
        tests=r"""
for(const n of [0,1,3,4,10]){
 const card=make('article',''),chips=make('div','');
 for(let i=0;i<n;i++)chips.append(make('span','chip',String(i)));
 compactMealsV50901(card,chips);
 const more=card.children[0].children[0].children[1];
 assert.equal(chips.children.filter(x=>!x.hidden).length,Math.min(n,3));
 assert.equal(more.hidden,n<=3);
 assert.equal(more.attrs['aria-expanded'],'false');
 more.click();assert.equal(chips.children.filter(x=>!x.hidden).length,n);
 assert.equal(more.attrs['aria-expanded'],'true');
 more.click();assert.equal(chips.children.filter(x=>!x.hidden).length,Math.min(n,3));
}
console.log('V50901_COMPACT_MEALS_FIXTURES_PASS');
"""
        t=d/"test.js";t.write_text(stub+HELPER+tests);subprocess.run(["node",str(t)],check=True)
    print("V50901_DRY_RUN_OK")
    if not a.apply:return
    backup=Path("/root/tish-menu-backups")/("unified-addon-ux-v50901-"+datetime.now().strftime("%Y%m%d-%H%M%S-%f"))
    backup.mkdir(parents=True,mode=0o700);info={p:p.stat() for p in paths}
    for p in paths:
        dest=backup/p.relative_to(root);dest.parent.mkdir(parents=True,exist_ok=True);shutil.copy2(p,dest)
    try:
        if any(p.read_bytes()!=raw[p] for p in paths):raise RuntimeError("Concurrent source change")
        for p in paths:atomic(p,changed[p],info[p])
    except BaseException:
        for p in paths:
            if p.read_bytes()==changed[p]:atomic(p,raw[p],info[p])
        raise
    print("V50901_PATCH_INSTALLED")
    print("BACKUP:",backup)
    print("Presentation only. No changes to link actions, prices, stock, recipes or order data.")
if __name__=="__main__":main()
