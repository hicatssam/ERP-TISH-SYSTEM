#!/usr/bin/env python3
"""Widen only the TISH customer menu promotion on desktop, retaining mobile and 3:1."""
import argparse, shutil, subprocess
from datetime import datetime
from pathlib import Path
MARK = 'TISH-MENU-BANNER-WIDTH-V29127'
REL = Path('resources/views/customer-menu/show.blade.php')
CSS = "<style>\n/* TISH-MENU-BANNER-WIDTH-V29127 — only the home promotion, not the menu shell */\n@media (min-width: 1024px) {\n  body.tish-paper.reference-home .reference-masthead #homePromotion.tish-paper-banner-frame {\n    --tish-promo-width: min(1300px, calc(100vw - 48px));\n    box-sizing: border-box !important;\n    width: var(--tish-promo-width) !important;\n    max-width: none !important;\n    margin-inline: calc((100% - var(--tish-promo-width)) / 2) !important;\n    padding-inline: 0 !important;\n  }\n  body.tish-paper.reference-home .reference-masthead #homePromotion .reference-hero,\n  body.tish-paper.reference-home .reference-masthead #homePromotion #bannerTrack {\n    width: 100% !important;\n    max-width: none !important;\n  }\n  body.tish-paper.reference-home .reference-masthead #homePromotion .banner-slide,\n  body.tish-paper.reference-home .reference-masthead #homePromotion .tish-paper-cover-banner {\n    width: 100% !important;\n    max-width: none !important;\n    height: auto !important;\n    aspect-ratio: 3 / 1 !important;\n    min-height: 0 !important;\n  }\n}\n</style>\n"
def main():
    parser=argparse.ArgumentParser()
    parser.add_argument('--root', default='/home/user/htdocs/srv2185190.hstgr.cloud')
    parser.add_argument('--check', action='store_true')
    args=parser.parse_args()
    root=Path(args.root).resolve()
    path=root/REL
    old=path.read_text(encoding='utf-8')
    if MARK in old:
        if CSS.strip() not in old: raise SystemExit('STOP: marker exists but CSS differs')
        print('ALREADY INSTALLED: V29.12.7 banner width')
        return
    for anchor in ['id="homePromotion" class="tish-paper-banner-frame"', 'id="bannerTrack"', 'class="reference-masthead ', '</head>']:
        if old.count(anchor)!=1: raise SystemExit('STOP: expected one live anchor: '+anchor)
    # Insert after all existing page styles, leaving the other components untouched.
    new=old.replace('</head>', CSS+'</head>',1)
    if new.replace(CSS,'',1)!=old: raise SystemExit('STOP: unexpected source difference')
    print('PASS: existing promotion, carousel and masthead anchors')
    print('PASS: desktop-only 1300px maximum, 3:1 ratio; mobile untouched')
    if args.check:
        print('CHECK ONLY - no changes')
        return
    backup=Path('/root/tish-backups/menu-banner-width-v29127-'+datetime.now().strftime('%Y%m%d-%H%M%S-%f'))/REL
    backup.parent.mkdir(parents=True,exist_ok=True)
    shutil.copy2(path,backup)
    artisan=['sudo','-u','user','/usr/bin/php8.5','-d','date.timezone=UTC','artisan']
    try:
        path.write_text(new,encoding='utf-8')
        subprocess.run(artisan+['view:cache'],cwd=root,check=True)
    except BaseException:
        shutil.copy2(backup,path)
        subprocess.run(artisan+['view:clear'],cwd=root,check=False)
        subprocess.run(artisan+['view:cache'],cwd=root,check=False)
        raise
    print('SUCCESS: TISH MENU BANNER WIDTH V29.12.7')
    print('NO DATABASE, MENU ITEMS OR CHECKOUT CHANGES')
    print('BACKUP:',backup)
if __name__=='__main__': main()
