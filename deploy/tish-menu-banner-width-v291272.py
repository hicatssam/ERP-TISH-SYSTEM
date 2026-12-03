#!/usr/bin/env python3
"""Update only the promotion width across desktop, tablet and phone."""
import argparse, shutil, subprocess
from datetime import datetime
from pathlib import Path
MARK = 'TISH-MENU-BANNER-WIDTH-V291272'
REL = Path('resources/views/customer-menu/show.blade.php')
OLD_CSS = "<style>\n/* TISH-MENU-BANNER-WIDTH-V291271 — responsive width only */\nbody.tish-paper.reference-home .reference-masthead #homePromotion.tish-paper-banner-frame {\n  --tish-promo-width: min(1300px, calc(100vw - clamp(24px, 4vw, 48px)));\n  box-sizing: border-box !important;\n  width: var(--tish-promo-width) !important;\n  max-width: 1300px !important;\n  margin-inline: calc((100% - var(--tish-promo-width)) / 2) !important;\n  padding-inline: 0 !important;\n}\nbody.tish-paper.reference-home .reference-masthead #homePromotion .reference-hero,\nbody.tish-paper.reference-home .reference-masthead #homePromotion #bannerTrack,\nbody.tish-paper.reference-home .reference-masthead #homePromotion .banner-slide,\nbody.tish-paper.reference-home .reference-masthead #homePromotion .tish-paper-cover-banner {\n  width: 100% !important;\n  max-width: 100% !important;\n}\n</style>\n"
CSS = "<style>\n/* TISH-MENU-BANNER-WIDTH-V291272 — responsive width with narrower phone gutters */\nbody.tish-paper.reference-home .reference-masthead #homePromotion.tish-paper-banner-frame {\n  --tish-promo-width: min(1300px, calc(100vw - clamp(24px, 4vw, 48px)));\n  box-sizing: border-box !important;\n  width: var(--tish-promo-width) !important;\n  max-width: 1300px !important;\n  margin-inline: calc((100% - var(--tish-promo-width)) / 2) !important;\n  padding-inline: 0 !important;\n}\nbody.tish-paper.reference-home .reference-masthead #homePromotion .reference-hero,\nbody.tish-paper.reference-home .reference-masthead #homePromotion #bannerTrack,\nbody.tish-paper.reference-home .reference-masthead #homePromotion .banner-slide,\nbody.tish-paper.reference-home .reference-masthead #homePromotion .tish-paper-cover-banner {\n  width: 100% !important;\n  max-width: 100% !important;\n}\n@media (max-width: 767px) {\n  body.tish-paper.reference-home .reference-masthead #homePromotion.tish-paper-banner-frame {\n    --tish-promo-width: min(1300px, calc(100vw - 12px));\n  }\n}\n</style>\n"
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
        print('ALREADY INSTALLED: V29.12.7.2 banner width')
        return
    for anchor in ['id="homePromotion" class="tish-paper-banner-frame"', 'id="bannerTrack"', 'class="reference-masthead ', '</head>']:
        if old.count(anchor)!=1: raise SystemExit('STOP: expected one live anchor: '+anchor)
    if old.count(OLD_CSS)!=1:
        raise SystemExit('STOP: expected existing V29.12.7.1 block exactly once')
    new=old.replace(OLD_CSS,CSS,1)
    if new.replace(CSS,OLD_CSS,1)!=old: raise SystemExit('STOP: unexpected source difference')
    print('PASS: existing promotion, carousel and masthead anchors')
    print('PASS: mobile gutter reduced from 24px to 12px total; desktop unchanged; no height rules added')
    if args.check:
        print('CHECK ONLY - no changes')
        return
    backup=Path('/root/tish-backups/menu-banner-width-v291272-'+datetime.now().strftime('%Y%m%d-%H%M%S-%f'))/REL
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
    print('SUCCESS: TISH MENU RESPONSIVE BANNER WIDTH V29.12.7.2')
    print('NO DATABASE, MENU ITEMS OR CHECKOUT CHANGES')
    print('BACKUP:',backup)
if __name__=='__main__': main()
