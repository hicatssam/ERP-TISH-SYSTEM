#!/usr/bin/env python3
"""V50.90.6 final paper checkout price contrast; scoped CSS only."""
import argparse, os, stat, subprocess, tempfile, shutil
from pathlib import Path
from datetime import datetime
MARK="TISH-PAPER-FINAL-POLISH-V50906"
VIEW="resources/views/customer-menu/category-viewer-v5056.blade.php"
CSS=r"""
<style id="tish-paper-final-polish-v50906">
/* TISH-PAPER-FINAL-POLISH-V50906 */
html body.tish-paper.tish-category-viewer #tvCheckout #tvTotal,
html body.tish-paper.tish-category-viewer #tvCheckout #tvTotal * {
 color:#fff5df!important;
 -webkit-text-fill-color:#fff5df!important;
 text-shadow:0 1px 2px #65140b!important;
}
html body.tish-paper.tish-category-viewer.tv-hero-moving #tvCheckout #tvTotal,
html body.tish-paper.tish-category-viewer.tv-hero-moving #tvCheckout #tvTotal * {
 color:transparent!important;
 -webkit-text-fill-color:transparent!important;
 text-shadow:none!important;
}
html body.tish-paper.tish-category-viewer #tvCheckout #tvBuy {
 color:#fff5df!important;
 -webkit-text-fill-color:#fff5df!important;
}
html body.tish-paper.tish-category-viewer #tvCheckout .tv-qty button {
 color:#a51b12!important;
 -webkit-text-fill-color:#a51b12!important;
}
html body.tish-paper.tish-category-viewer #tvCheckout #tvQty {
 color:#39251d!important;
 -webkit-text-fill-color:#39251d!important;
}
</style>
"""
def main():
    ap=argparse.ArgumentParser();ap.add_argument("--root",type=Path,required=True);ap.add_argument("--apply",action="store_true");a=ap.parse_args()
    root=a.root.resolve();p=root/VIEW
    if not p.is_file() or p.is_symlink() or root not in p.resolve().parents:raise SystemExit("Unsafe path")
    raw=p.read_bytes();s=raw.decode()
    if MARK in s:print("V50906_ALREADY_INSTALLED");return
    for token in ("TISH-PAPER-ASSETS-LITE-V50905","TISH-PAPER-CHECKOUT-V50904",'id="tvTotal"','id="tvBuy"'):
        if token not in s:raise SystemExit("Missing prerequisite: "+token)
    if s.count("</head>")!=1:raise SystemExit("Unexpected head contract")
    new=s.replace("</head>",CSS+"\n</head>",1).encode()
    php=r"""require 'vendor/autoload.php';$app=require 'bootstrap/app.php';$app->make(\Illuminate\Contracts\Console\Kernel::class)->bootstrap();echo $app->make('blade.compiler')->compileString(stream_get_contents(STDIN));"""
    with tempfile.TemporaryDirectory() as d:
        t=Path(d)/"view.php";t.write_bytes(subprocess.run(["runuser","-u","user","--","php","-r",php],cwd=root,input=new,stdout=subprocess.PIPE,check=True).stdout)
        subprocess.run(["php","-l",str(t)],check=True)
    names=("availability-green.webp","background.webp","category-ivory.webp","category-red.webp","favorite-disc.webp","logo-disc.webp","nav-active.webp","nav-charcoal.webp","price-ticket.webp","product-disc.webp","slogan-paper.webp")
    assets=[root/"public/assets/tish-paper/paper"/n for n in names]
    if any(not f.is_file() or f.stat().st_size>=20000 for f in assets):raise SystemExit("Paper budget regression")
    print("V50906_PAPER_TOTAL_BYTES",sum(f.stat().st_size for f in assets))
    print("V50906_ADDED_CSS_BYTES",len(CSS.encode()))
    print("V50906_DRY_RUN_OK")
    if not a.apply:return
    backup=Path("/root/tish-menu-backups")/("paper-final-polish-v50906-"+datetime.now().strftime("%Y%m%d-%H%M%S-%f"))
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
    print("V50906_PATCH_INSTALLED");print("BACKUP:",backup)
    print("CSS only; no image, price calculation, cart or database changes.")
if __name__=="__main__":main()
