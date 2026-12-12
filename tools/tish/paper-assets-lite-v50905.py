#!/usr/bin/env python3
"""V50.90.5 — compress the eleven shared TISH paper textures below 20,000 bytes.
Dry-run first; no food image, database, price or ordering changes."""
import argparse, hashlib, json, os, shutil, stat, subprocess, tempfile
from pathlib import Path
from datetime import datetime
MARK="TISH-PAPER-ASSETS-LITE-V50905"
LIMIT=20000
DIR="public/assets/tish-paper/paper"
VIEW="resources/views/customer-menu/category-viewer-v5056.blade.php"
NAMES=("availability-green.webp","background.webp","category-ivory.webp","category-red.webp","favorite-disc.webp","logo-disc.webp","nav-active.webp","nav-charcoal.webp","price-ticket.webp","product-disc.webp","slogan-paper.webp")
GD=r"""
if(!function_exists('imagecreatefromwebp')||!function_exists('imagewebp')){
    fwrite(STDERR,"PHP GD WebP support required\n");exit(2);
}
[$script,$src,$dst,$minDim]=$argv;
$im=imagecreatefromwebp($src);
if(!$im)throw new RuntimeException("Invalid source WebP");
$w=imagesx($im);$h=imagesy($im);$max=max($w,$h);
function transparentSample($im){
    $w=imagesx($im);$h=imagesy($im);
    for($y=0;$y<=16;$y++)for($x=0;$x<=16;$x++){
        $c=imagecolorat($im,(int)round(($w-1)*$x/16),(int)round(($h-1)*$y/16));
        if((($c>>24)&127)>32)return true;
    }
    return false;
}
$alpha=transparentSample($im);
$dimensions=[$max];
foreach([960,800,640,512,448,384,320,280,256,224,192,160] as $n){
    if($n<$max&&$n>=(int)$minDim)$dimensions[]=$n;
}
foreach($dimensions as $n){
    $nw=max(1,(int)round($w*$n/$max));$nh=max(1,(int)round($h*$n/$max));
    if($nw===$w&&$nh===$h)$canvas=$im;
    else{
        $canvas=imagecreatetruecolor($nw,$nh);
        imagealphablending($canvas,false);imagesavealpha($canvas,true);
        imagefill($canvas,0,0,imagecolorallocatealpha($canvas,0,0,0,127));
        imagecopyresampled($canvas,$im,0,0,0,0,$nw,$nh,$w,$h);
    }
    imagealphablending($canvas,false);imagesavealpha($canvas,true);
    foreach([88,82,76,70,64,58,52] as $q){
        if(!imagewebp($canvas,$dst,$q))throw new RuntimeException("WebP encoder failed");
        clearstatcache(true,$dst);$bytes=filesize($dst);
        if($bytes<32||$bytes>=20000)continue;
        $probe=imagecreatefromwebp($dst);
        if(!$probe||imagesx($probe)!==$nw||imagesy($probe)!==$nh)throw new RuntimeException("Invalid output");
        if($alpha&&!transparentSample($probe)){imagedestroy($probe);continue;}
        imagedestroy($probe);
        echo json_encode(['from'=>[$w,$h],'to'=>[$nw,$nh],'quality'=>$q,'bytes'=>$bytes,'alpha_sample'=>$alpha]);exit(0);
    }
    if($canvas!==$im)imagedestroy($canvas);
}
fwrite(STDERR,"Cannot meet budget with quality/dimension floors: ".basename($src)."\n");exit(3);
"""
FALLBACK_IVORY="repeating-linear-gradient(115deg,#fff8eb33 0px,#fff8eb33 1px,transparent 1px,transparent 5px),linear-gradient(165deg,#f8ead2,#e8d2ae)"
FALLBACK_RED="repeating-linear-gradient(115deg,#f7caa410 0px,#f7caa410 1px,transparent 1px,transparent 5px),linear-gradient(165deg,#b91d13,#90150f)"
PHP=r"""require 'vendor/autoload.php';$app=require 'bootstrap/app.php';$app->make(\Illuminate\Contracts\Console\Kernel::class)->bootstrap();echo $app->make('blade.compiler')->compileString(stream_get_contents(STDIN));"""
def atom(p,data,st):
    fd,tmp=tempfile.mkstemp(prefix=".tish50905-",dir=p.parent)
    try:
        with os.fdopen(fd,"wb") as f:f.write(data)
        os.chmod(tmp,stat.S_IMODE(st.st_mode))
        if os.geteuid()==0:os.chown(tmp,st.st_uid,st.st_gid)
        os.replace(tmp,p)
    finally:
        if os.path.exists(tmp):os.unlink(tmp)
def valid(p,root):
    if not p.is_file() or p.is_symlink() or root not in p.resolve().parents:
        raise SystemExit("Unsafe/missing file: "+str(p))
def webp(b):
    return len(b)>=32 and b[:4]==b"RIFF" and b[8:12]==b"WEBP"
def main():
    ap=argparse.ArgumentParser();ap.add_argument("--root",type=Path,required=True);ap.add_argument("--apply",action="store_true");a=ap.parse_args()
    root=a.root.resolve();view=root/VIEW;paths=[root/DIR/n for n in NAMES]
    for p in paths+[view]:valid(p,root)
    raw={p:p.read_bytes() for p in paths+[view]}
    v=raw[view].decode()
    if MARK in v:
        if not all(webp(raw[p]) and len(raw[p])<LIMIT for p in paths):raise SystemExit("Asset budget regression; inspect before continuing")
        print("V50905_ALREADY_INSTALLED");return
    if "TISH-PAPER-CHECKOUT-V50904" not in v or v.count("</head>")!=1:raise SystemExit("V50904 required")
    changed={};report=[]
    with tempfile.TemporaryDirectory() as tmp:
        d=Path(tmp);encoder=d/"encode.php";encoder.write_text("<?php\n"+GD)
        subprocess.run(["php","-l",str(encoder)],check=True)
        for p in paths:
            b=raw[p]
            if not webp(b):raise SystemExit("Invalid WebP: "+p.name)
            if len(b)<LIMIT:
                result={"bytes":len(b),"unchanged":True}
                new=b
            else:
                # Larger hero/background textures keep a larger minimum long edge.
                minimum=384 if p.name in ("product-disc.webp","background.webp") else 256
                # No quality floor below 52, no upscaling.
                src=d/"source.webp";src.write_bytes(b);dst=d/"optimized.webp"
                result=json.loads(subprocess.run(["php",str(encoder),str(src),str(dst),str(minimum)],check=True,stdout=subprocess.PIPE,text=True).stdout)
                new=dst.read_bytes()
                if not webp(new) or len(new)>=LIMIT:raise SystemExit("Budget failed: "+p.name)
                changed[p]=new
            report.append({"file":p.name,"before":len(b),"after":len(new),**result})
        # Restore native texture in the checkout, now within budget, and version
        # the two shared images for the modified component. Other consumers keep URLs.
        for name,fallback,var in [("category-ivory.webp",FALLBACK_IVORY,"cream"),("category-red.webp",FALLBACK_RED,"red")]:
            p=root/DIR/name;data=changed.get(p,raw[p]);token=hashlib.sha256(data).hexdigest()[:12]
            url="transparent url('{{ asset(\"assets/tish-paper/paper/"+name+"\") }}?v="+token+"') center/100% 100% no-repeat"
            old="--t50904-"+var+":"+fallback+";"
            if v.count(old)!=1:raise SystemExit("Expected V50904 fallback contract differs: "+var)
            v=v.replace(old,"--t50904-"+var+":"+url+";",1)
        # Texture itself provides the torn edge. Avoid cutting through native fibers.
        css="""<style id="tish-paper-assets-lite-v50905">
/* TISH-PAPER-ASSETS-LITE-V50905 */
html body.tish-paper.tish-category-viewer .tv5070-cat-nav button,
html body.tish-paper.tish-category-viewer #tvCheckout #tvTotal,
html body.tish-paper.tish-category-viewer #tvCheckout #tvBuy,
html body.tish-paper.tish-category-viewer #tvCheckout .tv-qty button,
html body.tish-paper.tish-category-viewer #tvSections .tv-card-price{clip-path:none}
</style>"""
        v=v.replace("</head>",css+"\n</head>",1)
        changed[view]=v.encode()
        t=d/"view.php";t.write_bytes(subprocess.run(["runuser","-u","user","--","php","-r",PHP],cwd=root,input=changed[view],stdout=subprocess.PIPE,check=True).stdout)
        subprocess.run(["php","-l",str(t)],check=True)
    for r in report:print("PAPER",json.dumps(r,ensure_ascii=False))
    before=sum(r["before"] for r in report);after=sum(r["after"] for r in report)
    print("TOTAL_BEFORE_BYTES",before);print("TOTAL_AFTER_BYTES",after)
    print("SAVED_BYTES",before-after);print("REDUCTION_PERCENT",round(100*(before-after)/before,2))
    if not all(r["after"]<LIMIT for r in report):raise SystemExit("Budget failed")
    print("V50905_ALL_11_PAPER_ASSETS_UNDER_20KB")
    print("V50905_DRY_RUN_OK")
    if not a.apply:return
    backup=Path("/root/tish-menu-backups")/("paper-assets-lite-v50905-"+datetime.now().strftime("%Y%m%d-%H%M%S-%f"))
    backup.mkdir(parents=True,mode=0o700)
    info={p:p.stat() for p in changed}
    for p in changed:
        dst=backup/p.relative_to(root);dst.parent.mkdir(parents=True,exist_ok=True);shutil.copy2(p,dst)
    try:
        if any(p.read_bytes()!=raw[p] for p in raw):raise RuntimeError("Concurrent source change")
        for p,data in changed.items():atom(p,data,info[p])
        if not all(p.stat().st_size<LIMIT for p in paths):raise RuntimeError("Final budget check failed")
    except BaseException:
        for p,data in changed.items():
            if p.read_bytes()==data:atom(p,raw[p],info[p])
        raise
    print("V50905_PATCH_INSTALLED");print("BACKUP:",backup)
    print("Shared paper assets optimized. Original food imagery, prices, orders and inventory unchanged.")
if __name__=="__main__":main()
