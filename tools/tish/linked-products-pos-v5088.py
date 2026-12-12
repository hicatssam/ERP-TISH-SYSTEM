#!/usr/bin/env python3
"""V50.88 - linked product choices in POS. Native independent cart rows only."""
import argparse, os, re, shutil, stat, subprocess, tempfile
from pathlib import Path
from datetime import datetime
MARK="TISH-LINKED-PRODUCTS-POS-V5088"
VIEW="resources/views/restaurant/pos/index.blade.php"
SERVICE="app/Support/TishLinkedProductsV5087.php"
PHP=r"""
    // TISH-LINKED-PRODUCTS-POS-V5088
    public static function pos(int $locationId): array
    {
        if (!self::ready()) return ['active'=>[], 'products'=>[]];
        $rows=DB::table(self::TABLE)->where('state','active')
            ->get(['parent_product_id','source_product_id']);
        if ($rows->isEmpty()) return ['active'=>[], 'products'=>[]];
        $ids=$rows->flatMap(fn($r)=>[(int)$r->parent_product_id,(int)$r->source_product_id])->unique()->values()->all();
        $catalog=app(\App\Services\Restaurant\RestaurantPosCatalogService::class);
        $products=$catalog->payload($catalog->byIds($locationId,$ids))->keyBy('id');
        $active=[];$sources=[];
        foreach($rows as $r) {
            $p=(int)$r->parent_product_id;$s=(int)$r->source_product_id;
            if($p===$s||!$products->has($p)||!$products->has($s))continue;
            $active[$p][]=$s;
            $sources[$s]=$products->get($s);
        }
        return ['active'=>$active,'products'=>$sources];
    }
"""
JS=r"""
    // TISH-LINKED-PRODUCTS-POS-V5088
    const tishLinked5088 = {{ \Illuminate\Support\Js::from(\App\Support\TishLinkedProductsV5087::pos((int)$location->id)) }};

    function tishLinkedChoices5088(parent, data) {
        if (!parent) return [];
        const norm=s=>String(s||'').toLowerCase().replace(/[\u064b-\u065f\u0640]/g,'').replace(/[أإآ]/g,'ا').replace(/\s+/g,' ').trim();
        const mods=(parent.modifier_groups||[]).flatMap(g=>g.modifiers||[]);
        return [...new Set((data.active?.[parent.id]||[]).map(Number))].map(id=>data.products?.[id])
            .filter(p=>p&&Number(p.id)!==Number(parent.id)&&!mods.some(m=>
                (norm(m.name)&&norm(m.name)===norm(p.name))||
                (Number(p.id)===200&&/فرايز|بطاطس|بطاطا|fries/i.test(norm(m.name)))))
            .map(p=>({product:p,complex:!!p.requires_variant||(p.modifier_groups||[]).some(g=>
                g.is_required||Number(g.min_selections||0)>0||(g.modifiers||[]).some(m=>m.is_default))}));
    }
    function tishRenderLinked5088() {
        const body=productOptionsBody;
        body.querySelector('#tishLinkedSection5088')?.remove();
        const choices=tishLinkedChoices5088(pendingProduct,tishLinked5088);
        if(!choices.length)return;
        const section=document.createElement('section');
        section.id='tishLinkedSection5088';section.className='rb-option-group';
        section.style.cssText='border:1px solid #e4cbd4;border-radius:10px;padding:12px;margin:10px 0';
        const h=document.createElement('h3');h.textContent='كمّل الوجبة — منتجات مرتبطة';section.append(h);
        const note=document.createElement('p');note.textContent='اختياري · تُضاف المنتجات كسطور مستقلة بسعر الفرع.';section.append(note);
        choices.forEach(({product:p,complex})=>{
            const label=document.createElement('label');label.className='rb-option-choice';
            const input=document.createElement('input');input.type='checkbox';input.dataset.tishLinked5088=String(p.id);input.disabled=complex;
            const name=document.createElement('span');name.textContent=p.name;
            const price=document.createElement('small');price.textContent=money(p.price);
            label.append(input,name,price);
            if(complex){
                const hint=document.createElement('small');hint.textContent='يحتاج تحديد الحجم أو الخيارات من بطاقة المنتج';label.append(hint);
            }else{
                const qty=document.createElement('select');qty.setAttribute('aria-label','كمية '+p.name);qty.disabled=true;
                for(let n=1;n<=10;n++){const o=document.createElement('option');o.value=String(n);o.textContent=String(n);qty.append(o);}
                input.addEventListener('change',()=>{qty.disabled=!input.checked;});
                label.append(qty);
            }
            section.append(label);
        });
        body.append(section);
    }
    function tishSelectedLinked5088(){
        const choices=tishLinkedChoices5088(pendingProduct,tishLinked5088);
        return [...productOptionsBody.querySelectorAll('input[data-tish-linked5088]:checked')].map(i=>{
            const found=choices.find(x=>Number(x.product.id)===Number(i.dataset.tishLinked5088));
            const q=Number(i.closest('.rb-option-choice')?.querySelector('select')?.value);
            return found&&!found.complex&&Number.isInteger(q)&&q>=1&&q<=10?{product:found.product,quantity:q}:null;
        });
    }
"""
TEST=r"""
const assert=require('node:assert/strict');
const p={id:1,modifier_groups:[{modifiers:[{name:'فرايز'}]}]};
const d={active:{1:[2,2,200,1,3,4]},products:{1:{id:1},2:{id:2,name:'Cola'},200:{id:200,name:'بطاطس'},3:{id:3,name:'Coffee',requires_variant:true},4:{id:4,name:'X',modifier_groups:[{min_selections:1}]}}};
assert.deepEqual(tishLinkedChoices5088(p,d).map(x=>[x.product.id,x.complex]),[[2,false],[3,true],[4,true]]);
assert.deepEqual(tishLinkedChoices5088({id:5},d),[]);
console.log('V5088_POS_LINK_FIXTURES_PASS');
"""
def swap(s,old,new,label):
    if s.count(old)!=1:raise SystemExit("Source contract differs: "+label+"; no files changed")
    return s.replace(old,new,1)
def atom(p,data,st):
    fd,tmp=tempfile.mkstemp(prefix=".tish5088-",dir=p.parent)
    try:
        with os.fdopen(fd,"wb") as f:f.write(data)
        os.chmod(tmp,stat.S_IMODE(st.st_mode))
        if os.geteuid()==0:os.chown(tmp,st.st_uid,st.st_gid)
        os.replace(tmp,p)
    finally:
        if os.path.exists(tmp):os.unlink(tmp)
def main():
    ap=argparse.ArgumentParser();ap.add_argument("--root",type=Path,required=True);ap.add_argument("--apply",action="store_true");a=ap.parse_args()
    root=a.root.resolve();paths=[root/VIEW,root/SERVICE]
    for p in paths:
        if not p.is_file() or p.is_symlink() or root not in p.resolve().parents:raise SystemExit("Unsafe or missing "+str(p))
    raw={p:p.read_bytes() for p in paths};v,s=[raw[p].decode() for p in paths]
    if all(MARK in x for x in (v,s)):print("V5088_ALREADY_INSTALLED");return
    if any(MARK in x for x in (v,s)):raise SystemExit("Partial installation")
    if "TISH-LINKED-PRODUCTS-V5087" not in s:raise SystemExit("V5087 required")
    service=(root/"app/Services/Restaurant/RestaurantPosCatalogService.php").read_text()
    for anchor in ("public function byIds(","public function payload("):
        if anchor not in service:raise SystemExit("POS catalog contract differs")
    s=swap(s,"    public static function menu(): array {",PHP+"\n    public static function menu(): array {","service insertion")
    v=swap(v,"    function openProductOptions(product) {",JS+"\n    function openProductOptions(product) {","POS helpers")
    v=swap(v,"        renderProductGroups();\n        productOptionsModal.hidden = false;",
        "        tishRenderLinked5088();\n        renderProductGroups();\n        productOptionsModal.hidden = false;","POS option panel")
    v=swap(v,"        productOptionsPrice.textContent = money(Number(variant?.price ?? pendingProduct.price) + delta);",
        """        const linkedTotal=tishSelectedLinked5088().reduce((sum,r)=>sum+(r?Number(r.product.price)*r.quantity:0),0);
        productOptionsPrice.textContent = money(Number(variant?.price ?? pendingProduct.price) + delta + linkedTotal);""","display total")
    # Restrict modifications to the actual confirmation function, never other cart flows.
    start=v.index("    function confirmProductOptions() {")
    end=v.index("\n    function ",start+10)
    part=v[start:end]
    part=swap(part,"        closeProductOptions();\n        addCartItem(row);",
        """        const linked=tishSelectedLinked5088();
        const extraRows=linked.map(x=>x?makeCartItem(x.product,null,[],x.quantity):null);
        if(extraRows.some(x=>!x)){
            error.textContent='تعذر إضافة أحد المنتجات المرتبطة. أعد الاختيار.';
            error.hidden=false;return;
        }
        // Normal cart rows only; no synthetic modifiers or client-supplied prices.
        closeProductOptions();
        addCartItem(row);
        extraRows.forEach(addCartItem);""","confirm linked choices")
    v=v[:start]+part+v[end:]
    v=swap(v,"if (product.requires_variant || product.modifier_groups.length) {",
        "if (product.requires_variant || product.modifier_groups.length || tishLinkedChoices5088(product,tishLinked5088).length) {","open linked options")
    v=swap(v,"const hasOptions = product.requires_variant || product.modifier_groups.length > 0;",
        "const hasOptions = product.requires_variant || product.modifier_groups.length > 0 || tishLinkedChoices5088(product,tishLinked5088).length > 0;","product card label")
    changed={paths[0]:v.encode(),paths[1]:s.encode()}
    compile_php=r"""require 'vendor/autoload.php';$app=require 'bootstrap/app.php';$app->make(\Illuminate\Contracts\Console\Kernel::class)->bootstrap();echo $app->make('blade.compiler')->compileString(stream_get_contents(STDIN));"""
    # Test live table/schema and catalog read without touching orders.
    probe=r"""require 'vendor/autoload.php';$app=require 'bootstrap/app.php';$app->make(\Illuminate\Contracts\Console\Kernel::class)->bootstrap();
if(!\App\Support\TishLinkedProductsV5087::ready())throw new \RuntimeException('V5087 table missing');
echo "V5088_LINK_TABLE_OK\n";"""
    subprocess.run(["runuser","-u","user","--","php","-r",probe],cwd=root,check=True)
    with tempfile.TemporaryDirectory() as d:
        d=Path(d)
        t=d/"service.php";t.write_text(s);subprocess.run(["php","-l",str(t)],check=True)
        t=d/"view.php";t.write_bytes(subprocess.run(["runuser","-u","user","--","php","-r",compile_php],cwd=root,input=v.encode(),stdout=subprocess.PIPE,check=True).stdout);subprocess.run(["php","-l",str(t)],check=True)
        helper=re.sub(r"\{\{.*?\}\}","{}",JS)
        t=d/"helper.js";t.write_text(helper);subprocess.run(["node","--check",str(t)],check=True)
        t=d/"test.js";t.write_text(helper+TEST);subprocess.run(["node",str(t)],check=True)
    print("V5088_DRY_RUN_OK")
    if not a.apply:return
    backup=Path("/root/tish-menu-backups")/("linked-pos-v5088-"+datetime.now().strftime("%Y%m%d-%H%M%S-%f"))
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
    print("V5088_PATCH_INSTALLED")
    print("BACKUP:",backup)
    print("No orders, prices, stock, or payment records changed during installation.")
if __name__=="__main__":main()
