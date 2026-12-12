#!/usr/bin/env python3
"""TISH V50.77: separate existing sauce choices, preserve original order semantics."""
import argparse, os, re, shutil, stat, subprocess, tempfile
from pathlib import Path
from datetime import datetime
MARK="TISH-SAUCE-SECTION-V5077"
JS="public/assets/js/customer-menu/tish-category-v5056.js"
VIEW="resources/views/customer-menu/category-viewer-v5056.blade.php"
HELPER=r"""
 // TISH-SAUCE-SECTION-V5077
 function tvSauceBucketsV5077(buckets,tr){
   const normalize=value=>String(value??'').normalize('NFKC')
     .replace(/[\u064B-\u065F\u0670\u0640]/g,'').trim().toLowerCase();
   const sauceName=value=>/(?:^|[\s\-_/])(?:sauces?|dips?|dressing|ketchup|mayonnaise|mayo|mustard|ranch|aioli|bbq|barbecue)(?=$|[\s\-_/])|صوص|سوس|صلص[هة]|تغميس|كاتشب|كتشب|مايونيز|مايون[يى]ز|رانش|باربكيو|باربيكيو|مستردة|خردل/.test(normalize(value));
   const sauceCategory=value=>/صوص|صلص[هة]|تغميس|(?:^|[\s\-_/])(?:sauces?|dips?|dressings?)(?=$|[\s\-_/])/.test(normalize(value));
   const categoryText=p=>[p?.category_name?.name,p?.category_name?.name_ar,
       typeof p?.category_name==='string'?p.category_name:'',
       p?.category?.name,p?.category?.name_ar].filter(Boolean).join(' ');
   const isSauce=(row,title)=>{
     if(row.kind==='mod'){
       const m=row.m||{},cfg=m.configuration||{};
       const type=normalize(cfg.tish_addon_category??m.addon_category??'');
       if(type==='sauce'||type==='sauces')return true;
       if(type==='addon'||type==='addons')return false;
       return sauceName([m.name,m.name_ar,m.name_en,row.name].filter(Boolean).join(' '))||
           sauceCategory([row.g?.name,row.g?.name_ar,title].filter(Boolean).join(' '));
     }
     // Existing standalone sides only; never introduce new catalog items.
     return row.kind==='side'&&sauceCategory(categoryText(row.p));
   };
   const additions=[],sauces=[],sides=[],drinks=[],seen=new Set();
   for(const [key,title,rows] of buckets){
     const rest=[];
     for(const row of rows){
       if(isSauce(row,title)){
         // Keep real modifier and standalone product identities distinct.
         const ident=row.kind+':'+String(row.key);
         if(!seen.has(ident)){seen.add(ident);sauces.push(row);}
       }else rest.push(row);
     }
     if(!rest.length)continue;
     const bucket=[key,title,rest];
     if(key==='drinks')drinks.push(bucket);
     else if(key==='sides')sides.push(bucket);
     else additions.push(bucket);
   }
   return [...additions,...(sauces.length?[['tish-sauces-v5077',tr('الصوصات','Sauces'),sauces]]:[]),...sides,...drinks];
 }
"""
TEST=r"""
const assert=require('node:assert/strict');
const tr=(a,b)=>a;
const cheese={kind:'mod',key:'11',name:'جبنة صفراء',m:{name:'Cheese'},g:{id:4}};
const sauce={kind:'mod',key:'12',name:'صوص تيش مدخن',m:{name:'Tish sauce'},g:{id:4}};
const fries={kind:'side',key:'20',name:'بطاطس',p:{category_name:'المقبلات'}};
const ketchup={kind:'side',key:'21',name:'Ketchup',p:{category_name:'Sauces'}};
const drink={kind:'side',key:'30',name:'Cola',p:{category_name:'Drinks'}};
const out=tvSauceBucketsV5077([['m4','إضافات على مزاجك',[cheese,sauce]],['drinks','المشروبات',[drink]],['sides','المقبلات',[fries,ketchup]]],tr);
assert.deepEqual(out.map(x=>x[0]),['m4','tish-sauces-v5077','sides','drinks']);
assert.equal(out[1][2][0],sauce);
assert.equal(out[1][2][1],ketchup);
assert.equal(out[0][2][0],cheese);
assert.equal(out.flatMap(x=>x[2]).length,5);
assert.deepEqual(tvSauceBucketsV5077([['m4','Customize',[cheese]]],tr).map(x=>x[0]),['m4']);
assert.equal(tvSauceBucketsV5077([['m4','Customize',[sauce,sauce]]],tr)[0][2].length,1);
assert.equal(tvSauceBucketsV5077([['m4','Customize',[{...cheese,m:{name:'BBQ cheese',configuration:{tish_addon_category:'addon'}}}]]],tr)[0][0],'m4');
console.log('V5077_BUCKET_TESTS_PASS');
"""
def atomic(p,data,info):
    fd,tmp=tempfile.mkstemp(prefix=".tish5077-",dir=p.parent)
    try:
        with os.fdopen(fd,"wb") as f:f.write(data)
        os.chmod(tmp,stat.S_IMODE(info.st_mode))
        if os.geteuid()==0:os.chown(tmp,info.st_uid,info.st_gid)
        os.replace(tmp,p)
    finally:
        if os.path.exists(tmp):os.unlink(tmp)
def main():
    ap=argparse.ArgumentParser()
    ap.add_argument("--root",type=Path,required=True)
    ap.add_argument("--apply",action="store_true")
    a=ap.parse_args()
    root=a.root.resolve()
    if not (root/"artisan").is_file():raise SystemExit("Laravel root missing")
    js,view=[root/x for x in (JS,VIEW)]
    paths=[js,view]
    for p in paths:
        if not p.is_file() or p.is_symlink() or root not in p.resolve().parents:
            raise SystemExit("Missing or unsafe path: "+str(p))
    raw={p:p.read_bytes() for p in paths}
    s,v=[raw[p].decode() for p in paths]
    tag="tish-category-v5056.js') }}?v="
    version=tag+"5077"
    if MARK in s and version in v:
        print("V5077_ALREADY_INSTALLED");return
    if MARK in s or version in v:
        raise SystemExit("Partial/conflicting patch; no changes")
    for token in ("TISH-MENU-V5070-SCROLL-1","tv5070-cat-nav","cardData","modifierChange","sideChange","function sections()","const buckets=[]"):
        if token not in s:raise SystemExit("Unexpected live JS: "+token)
    anchor="function sections(){"
    loop="for(const [key,title,rows] of buckets){"
    if s.count(anchor)!=1 or s.count(loop)!=1:
        raise SystemExit("Section renderer differs; no changes")
    start=s.index(anchor);end=s.find("function controls()",start)
    if end<0 or not start<s.index(loop)<end:
        raise SystemExit("Unexpected section renderer boundary")
    chunk=s[start:end]
    for token in ("kind:'mod'","kind:'side'","buckets.push","rail.append(card(a))"):
        if token not in chunk:raise SystemExit("Unexpected section data: "+token)
    s=s.replace(loop,"for(const [key,title,rows] of tvSauceBucketsV5077(buckets,tr)){",1)
    s=s.replace(anchor,HELPER+"\n "+anchor,1)
    if v.count(tag+"5076")!=1:
        raise SystemExit("Live asset version differs; no changes")
    v=v.replace(tag+"5076",version,1)
    changed={js:s.encode(),view:v.encode()}
    node=shutil.which("node")
    if not node:raise SystemExit("Node.js required")
    with tempfile.TemporaryDirectory() as d:
        t=Path(d)/"full.js";t.write_bytes(changed[js])
        subprocess.run([node,"--check",str(t)],check=True)
        t=Path(d)/"test.js";t.write_text(HELPER+TEST)
        subprocess.run([node,str(t)],check=True)
    for p in paths:print("PATCH:",p.relative_to(root))
    print("V5077_DRY_RUN_OK")
    if not a.apply:return
    backup=Path("/root/tish-menu-backups")/("sauce-section-v5077-"+datetime.now().strftime("%Y%m%d-%H%M%S-%f"))
    backup.mkdir(parents=True,mode=0o700)
    info={p:p.stat() for p in paths}
    for p in paths:
        dst=backup/p.relative_to(root);dst.parent.mkdir(parents=True,exist_ok=True);shutil.copy2(p,dst)
    try:
        for p in paths:
            if p.read_bytes()!=raw[p]:raise RuntimeError("Concurrent change: "+str(p))
        for p in paths:atomic(p,changed[p],info[p])
    except BaseException:
        for p in paths:
            if p.read_bytes()==changed[p]:atomic(p,raw[p],info[p])
        raise
    print("V5077_PATCH_INSTALLED")
    print("BACKUP:",backup)
    print("No database, cart, price, stock, QR or order logic changes.")
if __name__=="__main__":main()
