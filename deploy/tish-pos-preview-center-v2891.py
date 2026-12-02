#!/usr/bin/env python3
"""TISH V28.9.1 - center order preview in the viewport."""
import argparse
from pathlib import Path
from datetime import datetime
import shutil
import subprocess

FILE=Path('resources/views/restaurant/pos/partials/order-preview.blade.php')
MARKER='TISH-POS-PREVIEW-CENTER-V2891'
CSS="""
/* TISH-POS-PREVIEW-CENTER-V2891 */
html body dialog#tishPosOrderPreview[open] {
    position:fixed!important;
    inset:auto!important;
    top:50%!important;
    left:50%!important;
    right:auto!important;
    bottom:auto!important;
    margin:0!important;
    transform:translate(-50%,-50%)!important;
    width:min(860px,calc(100vw - 32px))!important;
    max-width:calc(100vw - 32px)!important;
    height:auto!important;
    max-height:calc(100vh - 32px)!important;
    max-height:calc(100dvh - 32px)!important;
    overflow:hidden!important;
    box-sizing:border-box!important;
}
#tishPosOrderPreview[open] .topv-body {
    flex:1 1 auto;
    min-height:0;
    overflow-y:auto;
    overscroll-behavior:contain;
}
@media(max-width:600px) {
    html body dialog#tishPosOrderPreview[open] {
        width:calc(100vw - 20px)!important;
        max-width:calc(100vw - 20px)!important;
        max-height:calc(100vh - 20px)!important;
        max-height:calc(100dvh - 20px)!important;
        border-radius:12px;
    }
}
"""
def main():
    ap=argparse.ArgumentParser()
    ap.add_argument('--root',default='/home/user/htdocs/srv2185190.hstgr.cloud')
    ap.add_argument('--check',action='store_true')
    args=ap.parse_args()
    root=Path(args.root).resolve()
    p=root/FILE
    old=p.read_text(encoding='utf-8')
    if MARKER in old:
        print('ALREADY INSTALLED')
        return
    if 'TISH-POS-ORDER-PREVIEW-V289' not in old or 'id="tishPosOrderPreview"' not in old or old.count('</style>')!=1:
        raise SystemExit('STOP: Existing V28.9 dialog/style anchors not found')
    new=old.replace('</style>',CSS+'\n</style>',1)
    print('PASS: Existing order preview CSS and dialog')
    if args.check:
        print('CHECK ONLY - no changes')
        return
    backup=Path('/root/tish-backups/pos-preview-center-v2891-'+datetime.now().strftime('%Y%m%d-%H%M%S-%f'))
    dest=backup/FILE
    dest.parent.mkdir(parents=True,exist_ok=True)
    shutil.copy2(p,dest)
    artisan=['sudo','-u','user','/usr/bin/php8.5','-d','date.timezone=UTC','artisan']
    try:
        p.write_text(new,encoding='utf-8')
        subprocess.run(artisan+['view:cache'],cwd=root,check=True)
    except BaseException:
        shutil.copy2(dest,p)
        subprocess.run(artisan+['view:clear'],cwd=root,check=False)
        subprocess.run(artisan+['view:cache'],cwd=root,check=False)
        raise
    print('SUCCESS: TISH POS PREVIEW CENTER V28.9.1')
    print('SUCCESS: Centered viewport dialog, responsive width, internal scrolling')
    print('ORDER DETAILS, CART AND PAYMENT LOGIC UNCHANGED')
    print('BACKUP:',backup)
if __name__=='__main__':
    main()
