#!/usr/bin/env python3
"""V50.90.9 remove only the backing layer from the original paper checkout."""
import argparse, os, stat, subprocess, tempfile, shutil
from pathlib import Path
from datetime import datetime
MARK="TISH-PAPER-CLEAN-DOCK-V50909"
VIEW="resources/views/customer-menu/category-viewer-v5056.blade.php"
CSS=r"""
<style id="tish-paper-clean-dock-v50909">
/* TISH-PAPER-CLEAN-DOCK-V50909 */
html body.tish-paper.tish-category-viewer #tvCheckout{
 background:none!important;border:0!important;box-shadow:none!important;
 padding:16px 24px 16px!important;
}
html body.tish-paper.tish-category-viewer #tvCheckout::before{
 content:none!important;display:none!important;
}
html body.tish-paper.tish-category-viewer #tvCheckout::after{
 background:var(--t50904-cream)!important;
 clip-path:none!important;opacity:1!important;inset:0!important;
 box-shadow:none!important;
}
html body.tish-paper.tish-category-viewer #tvCheckout .tv-price-row{
 align-items:center!important;gap:10px!important;
 margin:0 0 7px!important;min-height:54px;
}
html body.tish-paper.tish-category-viewer #tvCheckout .tv-price-box{
 flex:0 1 auto;align-items:center!important;
 border:0!important;padding:0!important;gap:2px!important;
}
html body.tish-paper.tish-category-viewer #tvCheckout .tv-price-box small{
 text-align:center;line-height:1.35!important;
 color:#503326!important;-webkit-text-fill-color:#503326!important;
}
html body.tish-paper.tish-category-viewer #tvCheckout #tvTotal{
 color:#fff5df!important;-webkit-text-fill-color:#fff5df!important;
}
html body.tish-paper.tish-category-viewer.tv-hero-moving #tvCheckout #tvTotal{
 color:transparent!important;-webkit-text-fill-color:transparent!important;
}
html body.tish-paper.tish-category-viewer #tvCheckout .tv-qty{
 align-items:center!important;justify-content:center!important;
}
html body.tish-paper.tish-category-viewer #tvCheckout #tvBuy{
 color:#fff5df!important;-webkit-text-fill-color:#fff5df!important;
 text-align:center;align-items:center!important;justify-content:center!important;
}
@media(max-width:759px){
 html body.tish-paper.tish-category-viewer #tvCheckout{padding:13px 18px 15px!important}
}
@media(max-width:360px){
 html body.tish-paper.tish-category-viewer #tvCheckout{padding:12px 12px 14px!important}
 html body.tish-paper.tish-category-viewer #tvCheckout .tv-price-row{gap:5px!important}
}
</style>
"""
def main():
    ap=argparse.ArgumentParser();ap.add_argument("--root",type=Path,required=True);ap.add_argument("--apply",action="store_true");a=ap.parse_args()
    root=a.root.resolve();p=root/VIEW
    if not p.is_file() or p.is_symlink() or root not in p.resolve().parents:raise SystemExit("Unsafe path")
    raw=p.read_bytes();s=raw.decode()
    if MARK in s:print("V50909_ALREADY_INSTALLED");return
    for token in ("TISH-PAPER-ASSETS-LITE-V50905","TISH-PAPER-CHECKOUT-V50904",'id="tvTotal"','id="tvBuy"'):
        if token not in s:raise SystemExit("Missing prerequisite: "+token)
    if "TISH-PAPER-CHECKOUT-UX-V50907" in s:raise SystemExit("Restore original paper design (remove V50907) before applying")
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
    print("V50909_PAPER_TOTAL_BYTES",sum(f.stat().st_size for f in assets))
    print("V50909_ADDED_CSS_BYTES",len(CSS.encode()))
    print("V50909_DRY_RUN_OK")
    if not a.apply:return
    backup=Path("/root/tish-menu-backups")/("paper-clean-dock-v50909-"+datetime.now().strftime("%Y%m%d-%H%M%S-%f"))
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
    print("V50909_PATCH_INSTALLED");print("BACKUP:",backup)
    print("CSS only; no image, price calculation, cart or database changes.")
if __name__=="__main__":main()
