#!/usr/bin/env python3
"""V50.90.4 — lightweight paper checkout and proportional product menu.
No new images, fonts, JavaScript or business data. Hard budget: <20,000 bytes
for the new CSS and for any reused paper asset in this component."""
import argparse, gzip, os, stat, subprocess, tempfile, shutil, re
from pathlib import Path
from datetime import datetime

MARK="TISH-PAPER-CHECKOUT-V50904"
VIEW="resources/views/customer-menu/category-viewer-v5056.blade.php"
LIMIT=20000
STYLE=r"""
<style id="tish-paper-checkout-v50904">
/* TISH-PAPER-CHECKOUT-V50904 */
html body.tish-paper.tish-category-viewer{
 --t50904-cream:__IVORY__;
 --t50904-red:__RED__;
 --t50904-cut:polygon(0.5% 5%,4% 2%,8% 4%,12% 1%,17% 3%,23% 1%,28% 3%,34% 1%,40% 3%,46% 1%,52% 3%,59% 1%,65% 3%,71% 1%,77% 3%,83% 1%,89% 3%,95% 1%,99% 5%,98.7% 18%,100% 27%,98.5% 37%,99.5% 47%,98.5% 59%,100% 70%,98.8% 83%,99% 95%,95% 98%,89% 96%,83% 99%,77% 97%,71% 99%,65% 97%,59% 99%,53% 97%,47% 99%,41% 97%,35% 99%,29% 97%,23% 99%,17% 97%,11% 99%,6% 97%,1% 95%,1.5% 82%,0% 71%,1.5% 59%,0% 46%,1.5% 34%,0% 22%);
}
html body.tish-paper.tish-category-viewer .tv5070-cat-nav{
 gap:5px!important;padding:8px 3px 10px!important;
 margin-block:4px 6px!important;
}
html body.tish-paper.tish-category-viewer .tv5070-cat-nav button{
 background:var(--t50904-cream)!important;
 min-height:44px;padding:10px 15px!important;
 color:#503326!important;clip-path:var(--t50904-cut);
}
html body.tish-paper.tish-category-viewer .tv5070-cat-nav button[aria-pressed=true]{
 background:var(--t50904-red)!important;color:#fff4de!important;
}
html body.tish-paper.tish-category-viewer #tvSections .tv-section{
 margin-block:0!important;padding-block:12px 13px!important;
}
html body.tish-paper.tish-category-viewer #tvSections .tv-heading{
 margin-block:0 8px!important;
}
html body.tish-paper.tish-category-viewer #tvSections .tv-heading h2{
 font-size:clamp(15px,2.2vw,19px)!important;line-height:1.45;
}
html body.tish-paper.tish-category-viewer #tvSections .tv-card-price{
 box-sizing:border-box;display:inline-flex!important;align-items:center;justify-content:center;
 min-width:53px;max-width:100%;padding:2px 6px!important;
 background:var(--t50904-cream)!important;clip-path:var(--t50904-cut);
 color:#991b13!important;font-weight:850!important;line-height:1.2!important;
 font-variant-numeric:tabular-nums;white-space:nowrap;
}
/* Preserve the fixed dock's original JS-measured position and reserved height. */
html body.tish-paper.tish-category-viewer #tvCheckout{
 box-sizing:border-box!important;isolation:isolate;
 border:0!important;border-radius:0!important;
 background:transparent!important;box-shadow:none!important;
 padding:10px 15px 11px!important;
 color:#4f3023!important;
}
html body.tish-paper.tish-category-viewer #tvCheckout[hidden]{display:none!important}
html body.tish-paper.tish-category-viewer #tvCheckout::before,
html body.tish-paper.tish-category-viewer #tvCheckout::after{
 content:"";position:absolute;pointer-events:none;clip-path:var(--t50904-cut);
}
html body.tish-paper.tish-category-viewer #tvCheckout::before{
 z-index:-2;inset:2px 1px -3px;
 background:#9d7b51;opacity:.35;
}
html body.tish-paper.tish-category-viewer #tvCheckout::after{
 z-index:-1;inset:0;
 background:var(--t50904-cream);
}
/* The contents remain in the original order; flex is responsive in RTL/LTR. */
html body.tish-paper.tish-category-viewer #tvCheckout .tv-price-row{
 display:flex!important;align-items:center!important;justify-content:space-between!important;
 gap:12px!important;margin:0 0 7px!important;padding:0!important;
 min-height:54px;
}
html body.tish-paper.tish-category-viewer #tvCheckout .tv-price-box{
 display:flex!important;flex:1 1 auto;min-width:0;gap:2px!important;
 align-items:flex-start!important;justify-content:center;
 border-inline-end:1px dashed #a67f5373;
 padding-inline-end:12px;
}
html body.tish-paper.tish-category-viewer #tvCheckout .tv-price-box small{
 color:#674a35!important;font-weight:750!important;
 font-size:12px!important;line-height:1.35!important;margin:0!important;
}
html body.tish-paper.tish-category-viewer #tvCheckout #tvTotal{
 box-sizing:border-box;display:inline-flex!important;align-items:center;justify-content:center;
 position:relative;min-width:108px;max-width:100%;min-height:35px;
 padding:5px 12px!important;margin:0!important;
 background:var(--t50904-red)!important;clip-path:var(--t50904-cut);
 border:0!important;border-radius:0!important;box-shadow:none!important;
 color:#fff4df!important;text-shadow:0 1px 1px #64110c80!important;
 font-size:clamp(22px,3.9vw,28px)!important;font-weight:900!important;
 line-height:1.2!important;font-variant-numeric:tabular-nums;
 white-space:nowrap;
}
html body.tish-paper.tish-category-viewer.tv-hero-moving #tvCheckout #tvTotal{
 color:transparent!important;text-shadow:none!important;
}
html body.tish-paper.tish-category-viewer.tv-hero-moving #tvCheckout .tv-price-box::after{
 color:#fff4df!important;z-index:2;inset-inline-start:24px;inset-inline-end:auto;bottom:3px;
}
html body.tish-paper.tish-category-viewer #tvCheckout .tv-qty{
 flex:0 0 auto;display:flex!important;align-items:center!important;
 gap:6px!important;padding:0!important;background:transparent!important;border:0!important;
}
html body.tish-paper.tish-category-viewer #tvCheckout .tv-qty button{
 box-sizing:border-box;display:grid!important;place-items:center;
 width:44px!important;height:44px!important;min-width:44px!important;
 padding:0!important;margin:0!important;
 background:var(--t50904-cream)!important;clip-path:var(--t50904-cut);
 border:0!important;border-radius:0!important;
 box-shadow:none!important;color:#ad190f!important;
 font-size:22px!important;font-weight:900!important;line-height:1!important;
}
html body.tish-paper.tish-category-viewer #tvCheckout #tvQty{
 min-width:24px;text-align:center;font-size:18px!important;
 color:#39251d!important;font-weight:900!important;
 font-variant-numeric:tabular-nums;
}
html body.tish-paper.tish-category-viewer #tvCheckout #tvBuy{
 box-sizing:border-box;display:flex!important;align-items:center;justify-content:center;
 gap:8px;width:100%!important;min-height:44px;
 padding:9px 12px!important;margin:0!important;
 background:var(--t50904-red)!important;clip-path:var(--t50904-cut);
 border:0!important;border-radius:0!important;box-shadow:none!important;
 color:#fff4df!important;font-size:15px!important;font-weight:850!important;
 line-height:1.4!important;text-shadow:0 1px 1px #64110c70;
}
html body.tish-paper.tish-category-viewer #tvCheckout button:disabled{
 opacity:.45!important;cursor:not-allowed!important;
}
html body.tish-paper.tish-category-viewer #tvCheckout button:focus-visible,
html body.tish-paper.tish-category-viewer .tv5070-cat-nav button:focus-visible{
 outline:2px solid #6b2c16!important;outline-offset:-5px!important;
}
html body.tish-paper.tish-category-viewer #tvCheckout button:not(:disabled):active{
 filter:brightness(.92);
}
@media(min-width:1000px){
 html body.tish-paper.tish-category-viewer #tvLayout .tv-detail{min-width:0!important}
 html body.tish-paper.tish-category-viewer #tvSections .tv-rail{gap:10px!important}
 html body.tish-paper.tish-category-viewer #tvCheckout{padding:11px 18px 12px!important}
}
@media(max-width:759px){
 html body.tish-paper.tish-category-viewer #tvCheckout{
   width:calc(100% - 12px)!important;max-width:480px!important;
   left:0!important;right:0!important;margin-inline:auto!important;
 }
 html body.tish-paper.tish-category-viewer .tv5070-cat-nav button{padding-inline:12px!important;font-size:12px!important}
 html body.tish-paper.tish-category-viewer #tvSections .tv-section{padding-block:9px 10px!important}
 html body.tish-paper.tish-category-viewer #tvCheckout #tvTotal{min-width:98px;font-size:23px!important}
}
@media(max-width:360px){
 html body.tish-paper.tish-category-viewer #tvCheckout{padding-inline:10px!important}
 html body.tish-paper.tish-category-viewer #tvCheckout .tv-price-row{gap:6px!important}
 html body.tish-paper.tish-category-viewer #tvCheckout .tv-price-box{padding-inline-end:6px}
 html body.tish-paper.tish-category-viewer #tvCheckout .tv-qty{gap:3px!important}
 html body.tish-paper.tish-category-viewer #tvCheckout #tvTotal{min-width:85px;padding-inline:8px!important;font-size:20px!important}
}
@media(prefers-reduced-motion:reduce){
 html body.tish-paper.tish-category-viewer #tvCheckout button{transition:none!important}
}
</style>
"""
# Procedural paper fallback: no additional network request or image decoder.
FALLBACK_IVORY="repeating-linear-gradient(115deg,#fff8eb33 0px,#fff8eb33 1px,transparent 1px,transparent 5px),linear-gradient(165deg,#f8ead2,#e8d2ae)"
FALLBACK_RED="repeating-linear-gradient(115deg,#f7caa410 0px,#f7caa410 1px,transparent 1px,transparent 5px),linear-gradient(165deg,#b91d13,#90150f)"
def main():
    ap=argparse.ArgumentParser();ap.add_argument("--root",type=Path,required=True);ap.add_argument("--apply",action="store_true");a=ap.parse_args()
    root=a.root.resolve();p=root/VIEW
    if not p.is_file() or p.is_symlink() or root not in p.resolve().parents:raise SystemExit("Unsafe view path")
    raw=p.read_bytes();s=raw.decode()
    if MARK in s:print("V50904_ALREADY_INSTALLED");return
    for t in ("TISH-PAPER-ADDON-TABS-V50903","TISH-EXPLICIT-SAUCES-V50902",'id="tvCheckout"','id="tvTotal"','id="tvBuy"','id="tvQty"','class="tv-price-row"','class="tv-price-box"','class="tv-qty"'):
        if t not in s:raise SystemExit("Missing live view contract: "+t)
    if s.count("</head>")!=1:raise SystemExit("Unexpected head contract")
    base=root/"public/assets/tish-paper/paper"
    def paper(name,fallback):
        f=base/name
        if f.is_file():
            size=f.stat().st_size
            with f.open("rb") as fp:h=fp.read(12)
            if 32<=size<LIMIT and h[:4]==b"RIFF" and h[8:12]==b"WEBP":
                print("REUSE_PAPER",name,size,"bytes")
                return "transparent url('{{ asset(\"assets/tish-paper/paper/"+name+"\") }}') center/100% 100% no-repeat"
            print("CSS_FALLBACK",name,size,"bytes")
        else:print("CSS_FALLBACK",name,"missing")
        return fallback
    css=STYLE.replace("__IVORY__",paper("category-ivory.webp",FALLBACK_IVORY)).replace("__RED__",paper("category-red.webp",FALLBACK_RED))
    size=len(css.encode())
    if size>=LIMIT:raise SystemExit("CSS payload exceeds 20,000 byte budget")
    print("V50904_NEW_CSS_BYTES",size)
    print("V50904_GZIP_CSS_BYTES",len(gzip.compress(css.encode())))
    print("V50904_NEW_IMAGE_FILES",0)
    print("V50904_NEW_JS_FILES",0)
    # Read-only inventory: existing shared assets are not silently rewritten.
    for f in sorted(base.glob("*.webp")):
        print("EXISTING_PAPER",f.name,f.stat().st_size,"OVER_20KB" if f.stat().st_size>=LIMIT else "OK")
    new=s.replace("</head>",css+"\n</head>",1).encode()
    compile_php=r"""require 'vendor/autoload.php';$app=require 'bootstrap/app.php';$app->make(\Illuminate\Contracts\Console\Kernel::class)->bootstrap();echo $app->make('blade.compiler')->compileString(stream_get_contents(STDIN));"""
    with tempfile.TemporaryDirectory() as d:
        t=Path(d)/"view.php"
        t.write_bytes(subprocess.run(["runuser","-u","user","--","php","-r",compile_php],cwd=root,input=new,stdout=subprocess.PIPE,check=True).stdout)
        subprocess.run(["php","-l",str(t)],check=True)
    print("V50904_BUDGET_OK")
    print("V50904_DRY_RUN_OK")
    if not a.apply:return
    backup=Path("/root/tish-menu-backups")/("paper-checkout-v50904-"+datetime.now().strftime("%Y%m%d-%H%M%S-%f"))
    backup.mkdir(parents=True,mode=0o700);dest=backup/VIEW;dest.parent.mkdir(parents=True);shutil.copy2(p,dest)
    st=p.stat();fd,tmp=tempfile.mkstemp(prefix=".tish50904-",dir=p.parent)
    try:
        with os.fdopen(fd,"wb") as f:f.write(new)
        os.chmod(tmp,stat.S_IMODE(st.st_mode))
        if os.geteuid()==0:os.chown(tmp,st.st_uid,st.st_gid)
        if p.read_bytes()!=raw:raise RuntimeError("Concurrent view change")
        os.replace(tmp,p)
    finally:
        if os.path.exists(tmp):os.unlink(tmp)
    print("V50904_PATCH_INSTALLED")
    print("BACKUP:",backup)
    print("Presentation only. Original product images, prices, addon links, cart logic, stock, payment and order records retained.")
if __name__=="__main__":main()
