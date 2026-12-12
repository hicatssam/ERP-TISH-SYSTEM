#!/usr/bin/env python3
"""V50.90.7 balanced compact paper checkout; scoped CSS only."""
import argparse, os, stat, subprocess, tempfile, shutil
from pathlib import Path
from datetime import datetime
MARK="TISH-PAPER-CHECKOUT-UX-V50907"
VIEW="resources/views/customer-menu/category-viewer-v5056.blade.php"
CSS=r"""
<style id="tish-paper-checkout-ux-v50907">
/* TISH-PAPER-CHECKOUT-UX-V50907 */
html body.tish-paper.tish-category-viewer #tvCheckout{
 --dock-paper:url('{{ asset("assets/tish-paper/paper/background.webp") }}');
 --dock-edge:polygon(0 3%,3% 1%,7% 3%,12% 1%,18% 2%,24% 0,30% 2%,36% 1%,42% 3%,48% 1%,54% 2%,60% 0,66% 2%,72% 1%,78% 3%,84% 1%,90% 2%,96% 0,100% 3%,99.7% 18%,100% 37%,99.6% 58%,100% 79%,99.7% 97%,96% 99%,90% 97%,84% 100%,78% 98%,72% 99%,66% 97%,60% 100%,54% 98%,48% 99%,42% 97%,36% 100%,30% 98%,24% 99%,18% 97%,12% 100%,6% 98%,0 99%,.3% 80%,0 60%,.4% 40%,0 20%);
 padding:10px 13px 11px!important;
 background:none!important;
 border:0!important;box-shadow:none!important;
 filter:none!important;
}
html body.tish-paper.tish-category-viewer #tvCheckout::before{
 content:none!important;display:none!important;
}
html body.tish-paper.tish-category-viewer #tvCheckout::after{
 content:"";position:absolute;inset:0!important;z-index:-1;
 background:#f4e4c8 var(--dock-paper) center/360px auto repeat!important;
 background-blend-mode:multiply;
 clip-path:var(--dock-edge)!important;
 opacity:1!important;
 box-shadow:none!important;
}
html body.tish-paper.tish-category-viewer #tvCheckout .tv-price-row{
 display:grid!important;grid-template-columns:minmax(0,1fr) minmax(0,1fr)!important;
 align-items:center!important;gap:12px!important;min-height:52px!important;
 margin:0 0 7px!important;padding:0!important;
}
html body.tish-paper.tish-category-viewer #tvCheckout .tv-price-box{
 min-width:0;align-items:flex-start!important;justify-content:center!important;
 border:0!important;padding:0!important;gap:3px!important;
}
html body.tish-paper.tish-category-viewer #tvCheckout .tv-price-box small{
 font-size:12px!important;line-height:1.35!important;color:#60422c!important;
}
html body.tish-paper.tish-category-viewer #tvCheckout #tvTotal{
 display:inline-flex!important;justify-content:center;align-items:center;
 min-width:104px!important;min-height:36px!important;max-width:100%;
 padding:4px 12px!important;margin:0!important;
 background-color:#ac1a12!important;
 background-image:var(--dock-paper)!important;
 background-position:center!important;background-size:280px auto!important;
 background-repeat:repeat!important;background-blend-mode:multiply!important;
 border:0!important;border-radius:0!important;
 clip-path:var(--dock-edge)!important;
 color:#fff5df!important;-webkit-text-fill-color:#fff5df!important;
 text-shadow:0 1px 1px #65140b!important;
 font-size:clamp(22px,3.5vw,28px)!important;line-height:1.15!important;
 white-space:nowrap;font-variant-numeric:tabular-nums;
}
html body.tish-paper.tish-category-viewer #tvCheckout #tvTotal *{
 color:#fff5df!important;-webkit-text-fill-color:#fff5df!important;
}
html body.tish-paper.tish-category-viewer.tv-hero-moving #tvCheckout #tvTotal,
html body.tish-paper.tish-category-viewer.tv-hero-moving #tvCheckout #tvTotal *{
 color:transparent!important;-webkit-text-fill-color:transparent!important;text-shadow:none!important;
}
html body.tish-paper.tish-category-viewer #tvCheckout .tv-qty{
 box-sizing:border-box;display:flex!important;justify-content:center!important;
 align-items:center!important;gap:7px!important;min-width:0;
 padding:0!important;padding-inline-start:12px!important;
 border:0!important;border-inline-start:1px dashed #a3835d80!important;
 background:transparent!important;
}
html body.tish-paper.tish-category-viewer #tvCheckout .tv-qty button{
 box-sizing:border-box;display:grid!important;place-items:center;
 flex:0 0 44px;width:44px!important;height:44px!important;min-width:44px!important;
 background:#f9ecd5 var(--dock-paper) center/180px auto repeat!important;
 background-blend-mode:multiply;
 border:1px solid #c6a47a!important;border-radius:5px!important;
 clip-path:none!important;
 box-shadow:0 1px 2px #63432a19!important;
 color:#a51b12!important;-webkit-text-fill-color:#a51b12!important;
}
html body.tish-paper.tish-category-viewer #tvCheckout #tvQty{
 min-width:22px!important;text-align:center;font-size:20px!important;
 color:#39251d!important;-webkit-text-fill-color:#39251d!important;
}
html body.tish-paper.tish-category-viewer #tvCheckout #tvBuy{
 display:flex!important;justify-content:center;align-items:center;
 min-height:44px!important;padding:9px 12px!important;margin:0!important;
 background-color:#ac1a12!important;
 background-image:var(--dock-paper)!important;
 background-position:center!important;background-size:360px auto!important;
 background-repeat:repeat!important;background-blend-mode:multiply!important;
 clip-path:var(--dock-edge)!important;border:0!important;border-radius:0!important;
 color:#fff5df!important;-webkit-text-fill-color:#fff5df!important;
 font-size:15px!important;font-weight:850!important;
 box-shadow:none!important;
}
html body.tish-paper.tish-category-viewer #tvCheckout button:disabled{opacity:.45!important;cursor:not-allowed!important}
html body.tish-paper.tish-category-viewer #tvCheckout button:focus-visible{outline:2px solid #672b16!important;outline-offset:-4px!important}
html body.tish-paper.tish-category-viewer #tvCheckout #tvBuy:focus-visible{outline-color:#fff5df!important}
@media(max-width:380px){
 html body.tish-paper.tish-category-viewer #tvCheckout{padding-inline:10px!important}
 html body.tish-paper.tish-category-viewer #tvCheckout .tv-price-row{gap:6px!important;grid-template-columns:minmax(0,1fr) minmax(120px,1fr)!important}
 html body.tish-paper.tish-category-viewer #tvCheckout .tv-qty{padding-inline-start:5px!important;gap:3px!important}
 html body.tish-paper.tish-category-viewer #tvCheckout #tvTotal{font-size:20px!important;min-width:0!important;padding-inline:8px!important}
}
</style>
"""
def main():
    ap=argparse.ArgumentParser();ap.add_argument("--root",type=Path,required=True);ap.add_argument("--apply",action="store_true");a=ap.parse_args()
    root=a.root.resolve();p=root/VIEW
    if not p.is_file() or p.is_symlink() or root not in p.resolve().parents:raise SystemExit("Unsafe path")
    raw=p.read_bytes();s=raw.decode()
    if MARK in s:print("V50907_ALREADY_INSTALLED");return
    for token in ("TISH-PAPER-ASSETS-LITE-V50905","TISH-PAPER-CHECKOUT-V50904",'id="tvTotal"','id="tvBuy"'):
        if token not in s:raise SystemExit("Missing prerequisite: "+token)
    if s.count("</head>")!=1:raise SystemExit("Unexpected head contract")
    if len(CSS.encode())>=20000:raise SystemExit("CSS budget exceeded")
    new=s.replace("</head>",CSS+"\n</head>",1).encode()
    php=r"""require 'vendor/autoload.php';$app=require 'bootstrap/app.php';$app->make(\Illuminate\Contracts\Console\Kernel::class)->bootstrap();echo $app->make('blade.compiler')->compileString(stream_get_contents(STDIN));"""
    with tempfile.TemporaryDirectory() as d:
        t=Path(d)/"view.php";t.write_bytes(subprocess.run(["runuser","-u","user","--","php","-r",php],cwd=root,input=new,stdout=subprocess.PIPE,check=True).stdout)
        subprocess.run(["php","-l",str(t)],check=True)
    names=("availability-green.webp","background.webp","category-ivory.webp","category-red.webp","favorite-disc.webp","logo-disc.webp","nav-active.webp","nav-charcoal.webp","price-ticket.webp","product-disc.webp","slogan-paper.webp")
    assets=[root/"public/assets/tish-paper/paper"/n for n in names]
    if any(not f.is_file() or f.stat().st_size>=20000 for f in assets):raise SystemExit("Paper budget regression")
    print("V50907_PAPER_TOTAL_BYTES",sum(f.stat().st_size for f in assets))
    print("V50907_ADDED_CSS_BYTES",len(CSS.encode()))
    print("V50907_DRY_RUN_OK")
    if not a.apply:return
    backup=Path("/root/tish-menu-backups")/("paper-checkout-ux-v50907-"+datetime.now().strftime("%Y%m%d-%H%M%S-%f"))
    backup.mkdir(parents=True,mode=0o700);dest=backup/VIEW;dest.parent.mkdir(parents=True);shutil.copy2(p,dest)
    st=p.stat();fd,tmp=tempfile.mkstemp(prefix=".tish50906-",dir=p.parent)
    try:
        with os.fdopen(fd,"wb") as f:f.write(new)
        os.chmod(tmp,stat.S_IMODE(st.st_mode))
        if os.geteuid()==0:os.chown(tmp,st.st_uid,st.st_gid)
        if p.read_bytes()!=raw:raise RuntimeError("Concurrent source change")
        os.replace(tmp,p)
    finally:
        if os.path.exists(tmp):os.unlink(tmp)
    print("V50907_PATCH_INSTALLED");print("BACKUP:",backup)
    print("CSS only; no image, price calculation, cart or database changes.")
if __name__=="__main__":main()
