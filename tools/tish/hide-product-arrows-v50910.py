#!/usr/bin/env python3
"""V50.91.0 hide visual hero arrows while keeping native navigation logic."""
import argparse, os, stat, subprocess, tempfile, shutil
from pathlib import Path
from datetime import datetime
MARK="TISH-HIDE-PRODUCT-ARROWS-V50910"
VIEW="resources/views/customer-menu/category-viewer-v5056.blade.php"
CSS=r"""
<style id="tish-hide-product-arrows-v50910">
/* TISH-HIDE-PRODUCT-ARROWS-V50910 */
html body.tish-category-viewer .tv5070-nav{display:none!important}
</style>
"""
def main():
    ap=argparse.ArgumentParser();ap.add_argument("--root",type=Path,required=True);ap.add_argument("--apply",action="store_true");a=ap.parse_args()
    root=a.root.resolve();p=root/VIEW
    if not p.is_file() or p.is_symlink() or root not in p.resolve().parents:raise SystemExit("Unsafe path")
    raw=p.read_bytes();s=raw.decode()
    if MARK in s:print("V50910_ALREADY_INSTALLED");return
    for token in ("TISH-PAPER-ASSETS-LITE-V50905","TISH-PAPER-CHECKOUT-V50904",'id="tvTotal"','id="tvBuy"'):
        if token not in s:raise SystemExit("Missing prerequisite: "+token)
    if "TISH-PAPER-CLEAN-DOCK-V50909" not in s:raise SystemExit("V50909 required")
    js=(root/"public/assets/js/customer-menu/tish-category-v5056.js").read_text()
    if "tv5070-nav" not in js:raise SystemExit("Navigation contract differs")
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
    print("V50910_PAPER_TOTAL_BYTES",sum(f.stat().st_size for f in assets))
    print("V50910_ADDED_CSS_BYTES",len(CSS.encode()))
    print("V50910_DRY_RUN_OK")
    if not a.apply:return
    backup=Path("/root/tish-menu-backups")/("hide-product-arrows-v50910-"+datetime.now().strftime("%Y%m%d-%H%M%S-%f"))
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
    print("V50910_PATCH_INSTALLED");print("BACKUP:",backup)
    print("CSS only; no image, price calculation, cart or database changes.")
if __name__=="__main__":main()
