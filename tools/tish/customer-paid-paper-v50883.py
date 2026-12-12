#!/usr/bin/env python3
"""V50.88.3: use original green TISH paper for confirmed paid customer badges."""
import argparse, os, stat, tempfile, subprocess, shutil
from pathlib import Path
from datetime import datetime
MARK="TISH-CUSTOMER-PAID-PAPER-V50883"
RULES={
"resources/views/customer-menu/track.blade.php":r"""
<style id="tish-paid-paper-v50883">
/* TISH-CUSTOMER-PAID-PAPER-V50883 */
html body#tishTrack #paymentBadge[data-payment-state="paid"],
html body.tish-paper.tish-paper-track #paymentBadge[data-payment-state="paid"]{
    display:inline-flex!important;align-items:center;justify-content:center;
    background:transparent url('{{ asset('assets/tish-paper/paper/availability-green.webp') }}') center/100% 100% no-repeat!important;
    background-blend-mode:normal!important;
    color:#fff!important;font-weight:900!important;
    border:0!important;border-radius:0!important;box-shadow:none!important;
    clip-path:none!important;-webkit-mask:none!important;mask:none!important;
    min-width:78px;padding:9px 19px!important;line-height:1.4;
    text-align:center;text-shadow:0 1px 2px #163e2290;
}
</style>
""",
"resources/views/customer-menu/invoice.blade.php":r"""
<style id="tish-paid-paper-v50883">
/* TISH-CUSTOMER-PAID-PAPER-V50883 */
html body.tish-customer-invoice .tish-invoice-payment[data-payment-state="paid"] strong{
    display:inline-flex;align-items:center;justify-content:center;
    background:transparent url('{{ asset('assets/tish-paper/paper/availability-green.webp') }}') center/100% 100% no-repeat!important;
    background-blend-mode:normal!important;
    color:#fff!important;font-weight:900!important;
    border:0!important;border-radius:0!important;box-shadow:none!important;
    clip-path:none!important;-webkit-mask:none!important;mask:none!important;
    min-width:74px;padding:8px 16px!important;line-height:1.4;text-align:center;
    text-shadow:0 1px 2px #163e2290;
}
@media print{
    html body.tish-customer-invoice .tish-invoice-payment[data-payment-state="paid"] strong{
        -webkit-print-color-adjust:exact;print-color-adjust:exact;
    }
}
</style>
"""
}
def atom(p,data,st):
    fd,tmp=tempfile.mkstemp(prefix=".tish50883-",dir=p.parent)
    try:
        with os.fdopen(fd,"wb") as f:f.write(data)
        os.chmod(tmp,stat.S_IMODE(st.st_mode))
        if os.geteuid()==0:os.chown(tmp,st.st_uid,st.st_gid)
        os.replace(tmp,p)
    finally:
        if os.path.exists(tmp):os.unlink(tmp)
def main():
    ap=argparse.ArgumentParser();ap.add_argument("--root",type=Path,required=True);ap.add_argument("--apply",action="store_true");a=ap.parse_args()
    root=a.root.resolve()
    asset=root/"public/assets/tish-paper/paper/availability-green.webp"
    if not asset.is_file() or asset.stat().st_size<32:raise SystemExit("Original green paper asset missing; no changes")
    with asset.open("rb") as f:h=f.read(12)
    if h[:4]!=b"RIFF" or h[8:12]!=b"WEBP":raise SystemExit("Invalid WebP asset")
    paths=[root/x for x in RULES]
    for p in paths:
        if not p.is_file() or p.is_symlink() or root not in p.resolve().parents:raise SystemExit("Unsafe or missing "+str(p))
    raw={p:p.read_bytes() for p in paths}
    if all(MARK.encode() in x for x in raw.values()):print("V50883_ALREADY_INSTALLED");return
    if any(MARK.encode() in x for x in raw.values()):raise SystemExit("Partial installation")
    changed={}
    for rel,rule in RULES.items():
        p=root/rel;s=raw[p].decode()
        if s.count("</head>")!=1:raise SystemExit("Head contract differs: "+rel)
        if rel.endswith("/track.blade.php"):
            if 'id="paymentBadge"' not in s or 'paymentBadge.dataset.paymentState' not in s:raise SystemExit("Tracking badge contract differs")
            if 'id="tishTrack"' not in s and 'tish-paper-track' not in s:raise SystemExit("Tracking theme differs")
        elif 'data-payment-state="{{ $paymentInfo[2] }}"' not in s or 'tish-customer-invoice' not in s:
            raise SystemExit("Invoice payment contract differs")
        changed[p]=s.replace("</head>",rule+"\n</head>",1).encode()
    compile_php=r"""require 'vendor/autoload.php';$app=require 'bootstrap/app.php';$app->make(\Illuminate\Contracts\Console\Kernel::class)->bootstrap();echo $app->make('blade.compiler')->compileString(stream_get_contents(STDIN));"""
    with tempfile.TemporaryDirectory() as d:
        for i,p in enumerate(paths):
            t=Path(d)/f"{i}.php"
            t.write_bytes(subprocess.run(["runuser","-u","user","--","php","-r",compile_php],cwd=root,input=changed[p],stdout=subprocess.PIPE,check=True).stdout)
            subprocess.run(["php","-l",str(t)],check=True)
    print("V50883_GREEN_PAPER_ASSET_OK")
    print("V50883_DRY_RUN_OK")
    if not a.apply:return
    backup=Path("/root/tish-menu-backups")/("customer-paid-paper-v50883-"+datetime.now().strftime("%Y%m%d-%H%M%S-%f"))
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
    print("V50883_PATCH_INSTALLED")
    print("BACKUP:",backup)
    print("CSS only. Payment status logic, unpaid states, orders and balances unchanged.")
if __name__=="__main__":main()
