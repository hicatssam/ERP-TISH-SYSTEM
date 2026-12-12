#!/usr/bin/env python3
"""V50.90.2: show only explicit sauce links in the 3D customer product viewer."""
import argparse, os, re, stat, subprocess, shutil, tempfile
from pathlib import Path
from datetime import datetime
MARK="TISH-EXPLICIT-SAUCES-V50902"
JS="public/assets/js/customer-menu/tish-category-v5056.js"
VIEW="resources/views/customer-menu/category-viewer-v5056.blade.php"
OLD="""       if(isSauce(row,title)){
         // Keep real modifier and standalone product identities distinct."""
NEW="""       if(isSauce(row,title)){
         // TISH-EXPLICIT-SAUCES-V50902
         // Generic catalog sides are not administrator-selected sauce add-ons.
         // Only the explicit linked-product bucket and existing meal modifiers qualify.
         if(row.kind==='side'&&key!=='linked-products-v5087')continue;
         // Keep real modifier and standalone product identities distinct."""
TEST=r"""
const assert=require('node:assert/strict');
const tr=(a,b)=>a;
const products=[
 {id:166,name:'Junior'},
 {id:162,name:'Texas'},
 {id:170,name:'Grilled chicken'},
 {id:201,name:'برجر صوص',category_name:'الصوصات'},
 {id:203,name:'Garlic Mayo',category_name:{name:'Sauces'}},
 {id:202,name:'Buffalo sauce',category_name:'الصوصات'},
 {id:207,name:'BBQ sauce',category_name:'Sauces'},
 {id:200,name:'Fries',category_name:'Sides'},
 {id:167,name:'Cola',category_name:'Drinks'}
];
const data={managed:[201,203],active:{162:[201],170:[203]}};
const side=p=>({kind:'side',key:String(p.id),name:p.name,p});
const cheese={kind:'mod',key:'19',name:'Cheese',m:{name:'Cheese'}};
const sauce={kind:'mod',key:'41',name:'Smoked sauce',m:{name:'Smoked sauce',addon_category:'sauce'}};
function render(parent,mods=[]){
 const rows=linkedRowsV5087(parent,mods.map(x=>x.m),products,data).map(side);
 const generic=products.filter(p=>[202,207,200].includes(p.id)).map(side);
 return tvSauceBucketsV5077([
 ['m1','Customize',mods],
 ['linked-products-v5087','Pair with your meal',rows],
 ['sides','Sides',generic],
 ['drinks','Drinks',[side(products[8])]]
 ],tr);
}
const sauces=b=>b.find(x=>x[0]==='tish-sauces-v5077')?.[2]||[];
assert.deepEqual(sauces(render(products[0],[cheese])),[]);
assert.deepEqual(sauces(render(products[1],[cheese])).map(x=>x.key),['201']);
assert.deepEqual(sauces(render(products[2])).map(x=>x.key),['203']);
assert.deepEqual(sauces(render(products[0],[sauce])).map(x=>x.key),['41']);
assert.deepEqual(render(products[0]).map(x=>x[0]),['sides','drinks']);
assert.deepEqual(render(products[0]).flatMap(x=>x[2]).map(x=>x.key),['200','167']);
data.active[162]=[];
assert.deepEqual(sauces(render(products[1])),[]);
data.active[162]=[201];
assert.equal(sauces(render(products[1],[{kind:'mod',key:'80',name:'برجر صوص',m:{name:'برجر صوص',addon_category:'sauce'}}])).length,1);
console.log('V50902_EXPLICIT_SAUCE_FIXTURES_PASS');
"""
def atomic(p,data,st):
    fd,tmp=tempfile.mkstemp(prefix=".tish50902-",dir=p.parent)
    try:
        with os.fdopen(fd,"wb") as f:f.write(data)
        os.chmod(tmp,stat.S_IMODE(st.st_mode))
        if os.geteuid()==0:os.chown(tmp,st.st_uid,st.st_gid)
        os.replace(tmp,p)
    finally:
        if os.path.exists(tmp):os.unlink(tmp)
def main():
    ap=argparse.ArgumentParser();ap.add_argument("--root",required=True,type=Path);ap.add_argument("--apply",action="store_true");a=ap.parse_args()
    root=a.root.resolve();paths=[root/x for x in (JS,VIEW)]
    for p in paths:
        if not p.is_file() or p.is_symlink() or root not in p.resolve().parents:raise SystemExit("Unsafe path: "+str(p))
    raw={p:p.read_bytes() for p in paths};s,v=[raw[p].decode() for p in paths]
    if MARK in s and MARK in v:print("V50902_ALREADY_INSTALLED");return
    if MARK in s or MARK in v:raise SystemExit("Partial installation")
    for token in ("TISH-SAUCE-SECTION-V5077","TISH-LINKED-PRODUCTS-V5087","linkedRowsV5087","buckets.push(['linked-products-v5087'","tvSauceBucketsV5077(buckets,tr)"):
        if token not in s:raise SystemExit("Missing prerequisite: "+token)
    if s.count(OLD)!=1:raise SystemExit("Sauce grouping contract differs; no changes")
    s=s.replace(OLD,NEW,1)
    # Test the exact live grouping and linked selection functions, not copied versions.
    i=s.index(" function tvSauceBucketsV5077(")
    e=s.index("function sections(){",i)
    helper=s[i:e].strip()
    k=s.index(" function linkedRowsV5087(")
    l=s.index(" const sideCatalog=",k)
    linked=s[k:l].strip()
    if not helper.endswith("}") or not linked.endswith("}"):raise SystemExit("Helper boundary differs")
    tag="tish-category-v5056.js') }}?v="
    hits=re.findall(re.escape(tag)+r"[^\"'\s<>]+",v)
    if len(hits)!=1 or 'id="tishLinkedProducts5087"' not in v:raise SystemExit("View contract differs")
    v=v.replace(hits[0],tag+"50902",1)
    v+="\n{{-- "+MARK+" --}}\n"
    changed=dict(zip(paths,(s.encode(),v.encode())))
    php=r"""require 'vendor/autoload.php';$app=require 'bootstrap/app.php';$app->make(\Illuminate\Contracts\Console\Kernel::class)->bootstrap();echo $app->make('blade.compiler')->compileString(stream_get_contents(STDIN));"""
    with tempfile.TemporaryDirectory() as d:
        d=Path(d);t=d/"menu.js";t.write_text(s);subprocess.run(["node","--check",str(t)],check=True)
        t=d/"fixtures.js";t.write_text(helper+"\n"+linked+"\n"+TEST);subprocess.run(["node",str(t)],check=True)
        t=d/"view.php";t.write_bytes(subprocess.run(["runuser","-u","user","--","php","-r",php],cwd=root,input=changed[paths[1]],stdout=subprocess.PIPE,check=True).stdout);subprocess.run(["php","-l",str(t)],check=True)
    print("V50902_DRY_RUN_OK")
    if not a.apply:return
    backup=Path("/root/tish-menu-backups")/("explicit-sauces-v50902-"+datetime.now().strftime("%Y%m%d-%H%M%S-%f"))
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
    print("V50902_PATCH_INSTALLED")
    print("BACKUP:",backup)
    print("Only generic sauce suggestions removed. No changes to products, cart pricing, inventory, order or payment rules.")
if __name__=="__main__":main()
