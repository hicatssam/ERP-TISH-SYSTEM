#!/usr/bin/env python3
"""V50.90.3: native TISH paper texture for product section tabs; CSS only."""
import argparse, os, stat, subprocess, tempfile, shutil
from pathlib import Path
from datetime import datetime

MARK="TISH-PAPER-ADDON-TABS-V50903"
VIEW="resources/views/customer-menu/category-viewer-v5056.blade.php"
CSS=r"""
<style id="tish-paper-addon-tabs-v50903">
/* TISH-PAPER-ADDON-TABS-V50903 */
html body.tish-paper.tish-category-viewer .tv5070-cat-nav {
    gap:5px!important;
    padding:6px 5px 10px!important;
    align-items:center;
}
html body.tish-paper.tish-category-viewer .tv5070-cat-nav button {
    flex:0 0 auto;
    min-height:44px;
    padding:10px 17px!important;
    border:0!important;
    border-radius:0!important;
    background:transparent url('{{ asset("assets/tish-paper/paper/category-ivory.webp") }}') center/100% 100% no-repeat!important;
    color:#503326!important;
    box-shadow:none!important;
    text-shadow:none!important;
    font-weight:800!important;
    line-height:1.5;
    white-space:nowrap;
    filter:drop-shadow(0 2px 1px rgba(80,49,26,.15));
    transition:filter .15s ease,transform .15s ease;
}
html body.tish-paper.tish-category-viewer .tv5070-cat-nav button[aria-pressed="true"] {
    background:transparent url('{{ asset("assets/tish-paper/paper/category-red.webp") }}') center/100% 100% no-repeat!important;
    color:#fff5de!important;
    text-shadow:0 1px 1px #68150980!important;
    filter:drop-shadow(0 2px 1px rgba(80,25,15,.18));
}
html body.tish-paper.tish-category-viewer .tv5070-cat-nav button:focus-visible {
    outline:2px solid #ad190f!important;
    outline-offset:2px;
}
@media(hover:hover) and (pointer:fine){
    html body.tish-paper.tish-category-viewer .tv5070-cat-nav button:hover {
        filter:brightness(1.035) drop-shadow(0 2px 2px rgba(80,49,26,.22));
        transform:translateY(-1px);
    }
}
@media(max-width:600px){
    html body.tish-paper.tish-category-viewer .tv5070-cat-nav button {
        padding:9px 13px!important;
        font-size:12px!important;
    }
}
@media(prefers-reduced-motion:reduce){
    html body.tish-paper.tish-category-viewer .tv5070-cat-nav button {transition:none!important;transform:none!important}
}
</style>
"""
def main():
    ap=argparse.ArgumentParser()
    ap.add_argument("--root",type=Path,required=True)
    ap.add_argument("--apply",action="store_true")
    a=ap.parse_args();root=a.root.resolve();p=root/VIEW
    if not p.is_file() or p.is_symlink() or root not in p.resolve().parents:raise SystemExit("Unsafe view path")
    old=p.read_bytes();s=old.decode()
    if MARK in s:print("V50903_ALREADY_INSTALLED");return
    if "TISH-EXPLICIT-SAUCES-V50902" not in s or "tish-category-viewer" not in s or s.count("</head>")!=1:raise SystemExit("Unexpected view contract; no changes")
    for name in ("category-ivory.webp","category-red.webp"):
        asset=root/"public/assets/tish-paper/paper"/name
        if not asset.is_file() or asset.stat().st_size<32:raise SystemExit("Missing native paper: "+name)
        with asset.open("rb") as f:h=f.read(12)
        if h[:4]!=b"RIFF" or h[8:12]!=b"WEBP":raise SystemExit("Invalid native paper: "+name)
    js=(root/"public/assets/js/customer-menu/tish-category-v5056.js").read_text()
    for token in ("tv5070-cat-nav","aria-pressed","TISH-EXPLICIT-SAUCES-V50902"):
        if token not in js:raise SystemExit("Missing tab contract: "+token)
    new=s.replace("</head>",CSS+"\n</head>",1).encode()
    php=r"""require 'vendor/autoload.php';$app=require 'bootstrap/app.php';$app->make(\Illuminate\Contracts\Console\Kernel::class)->bootstrap();echo $app->make('blade.compiler')->compileString(stream_get_contents(STDIN));"""
    with tempfile.TemporaryDirectory() as d:
        t=Path(d)/"view.php"
        t.write_bytes(subprocess.run(["runuser","-u","user","--","php","-r",php],cwd=root,input=new,stdout=subprocess.PIPE,check=True).stdout)
        subprocess.run(["php","-l",str(t)],check=True)
    print("V50903_NATIVE_PAPER_ASSETS_OK")
    print("V50903_DRY_RUN_OK")
    if not a.apply:return
    backup=Path("/root/tish-menu-backups")/("paper-addon-tabs-v50903-"+datetime.now().strftime("%Y%m%d-%H%M%S-%f"))
    backup.mkdir(parents=True,mode=0o700);dest=backup/VIEW;dest.parent.mkdir(parents=True);shutil.copy2(p,dest)
    st=p.stat();fd,tmp=tempfile.mkstemp(prefix=".tish50903-",dir=p.parent)
    try:
        with os.fdopen(fd,"wb") as f:f.write(new)
        os.chmod(tmp,stat.S_IMODE(st.st_mode))
        if os.geteuid()==0:os.chown(tmp,st.st_uid,st.st_gid)
        if p.read_bytes()!=old:raise RuntimeError("Concurrent source change")
        os.replace(tmp,p)
    finally:
        if os.path.exists(tmp):os.unlink(tmp)
    print("V50903_PATCH_INSTALLED")
    print("BACKUP:",backup)
    print("CSS only. Original tab selection, scrolling, addon links, stock and checkout unchanged.")
if __name__=="__main__":main()
