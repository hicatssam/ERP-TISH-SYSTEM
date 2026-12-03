#!/usr/bin/env python3
"""Update only the promotion width across desktop, tablet and phone."""
import argparse, shutil, subprocess
from datetime import datetime
from pathlib import Path
MARK = 'TISH-MENU-BANNER-MOBILE-V291276'
REL = Path('resources/views/customer-menu/show.blade.php')
OLD_CSS = "<style>\n/* TISH-MENU-BANNER-NAV-V291275 — match existing bottom navigation width */\nbody.tish-paper.reference-home .reference-masthead #homePromotion.tish-paper-banner-frame {\n  --tish-promo-width: min(920px, 100vw);\n  box-sizing: border-box !important;\n  width: var(--tish-promo-width) !important;\n  max-width: 920px !important;\n  margin-inline: calc((100% - var(--tish-promo-width)) / 2) !important;\n  padding-inline: 0 !important;\n}\nbody.tish-paper.reference-home .reference-masthead #homePromotion .reference-hero,\nbody.tish-paper.reference-home .reference-masthead #homePromotion #bannerTrack,\nbody.tish-paper.reference-home .reference-masthead #homePromotion .banner-slide,\nbody.tish-paper.reference-home .reference-masthead #homePromotion .tish-paper-cover-banner {\n  width: 100% !important;\n  max-width: 100% !important;\n}\nbody.tish-paper.reference-home .reference-masthead #homePromotion,\nbody.tish-paper.reference-home .reference-masthead #homePromotion .reference-hero,\nbody.tish-paper.reference-home .reference-masthead #homePromotion #bannerTrack,\nbody.tish-paper.reference-home .reference-masthead #homePromotion .banner-slide,\nbody.tish-paper.reference-home .reference-masthead #homePromotion .banner-slide img {\n  box-shadow: none !important;\n  filter: none !important;\n}\nbody.tish-paper.reference-home .reference-masthead #homePromotion .banner-slide::before,\nbody.tish-paper.reference-home .reference-masthead #homePromotion .banner-slide::after {\n  background: none !important;\n  box-shadow: none !important;\n  filter: none !important;\n  display: none !important;\n}\nbody.tish-paper.reference-home .reference-masthead #homePromotion .banner-slide .banner-copy {\n  background: transparent !important;\n  box-shadow: none !important;\n  text-shadow: none !important;\n}\nbody.tish-paper.reference-home .reference-masthead #homePromotion #bannerTrack > .banner-slide {\n  aspect-ratio: 3 / 1 !important;\n  min-height: 0 !important;\n  overflow: hidden !important;\n}\nbody.tish-paper.reference-home .reference-masthead #homePromotion #bannerTrack > .banner-slide img {\n  display: block !important;\n  width: 100% !important;\n  height: 100% !important;\n  max-width: none !important;\n  max-height: none !important;\n  object-fit: cover !important;\n  object-position: center !important;\n}\n</style>\n"
CSS = "<style>\n/* TISH-MENU-BANNER-MOBILE-V291276 — desktop alignment, mobile refinement */\nbody.tish-paper.reference-home .reference-masthead #homePromotion.tish-paper-banner-frame {\n  --tish-promo-width: min(920px, 100vw);\n  box-sizing: border-box !important;\n  width: var(--tish-promo-width) !important;\n  max-width: 920px !important;\n  margin-inline: calc((100% - var(--tish-promo-width)) / 2) !important;\n  padding-inline: 0 !important;\n}\nbody.tish-paper.reference-home .reference-masthead #homePromotion .reference-hero,\nbody.tish-paper.reference-home .reference-masthead #homePromotion #bannerTrack,\nbody.tish-paper.reference-home .reference-masthead #homePromotion .banner-slide,\nbody.tish-paper.reference-home .reference-masthead #homePromotion .tish-paper-cover-banner {\n  width: 100% !important;\n  max-width: 100% !important;\n}\nbody.tish-paper.reference-home .reference-masthead #homePromotion,\nbody.tish-paper.reference-home .reference-masthead #homePromotion .reference-hero,\nbody.tish-paper.reference-home .reference-masthead #homePromotion #bannerTrack,\nbody.tish-paper.reference-home .reference-masthead #homePromotion .banner-slide,\nbody.tish-paper.reference-home .reference-masthead #homePromotion .banner-slide img {\n  box-shadow: none !important;\n  filter: none !important;\n}\nbody.tish-paper.reference-home .reference-masthead #homePromotion .banner-slide::before,\nbody.tish-paper.reference-home .reference-masthead #homePromotion .banner-slide::after {\n  background: none !important;\n  box-shadow: none !important;\n  filter: none !important;\n  display: none !important;\n}\nbody.tish-paper.reference-home .reference-masthead #homePromotion .banner-slide .banner-copy {\n  background: transparent !important;\n  box-shadow: none !important;\n  text-shadow: none !important;\n}\nbody.tish-paper.reference-home .reference-masthead #homePromotion #bannerTrack > .banner-slide {\n  aspect-ratio: 3 / 1 !important;\n  min-height: 0 !important;\n  overflow: hidden !important;\n}\nbody.tish-paper.reference-home .reference-masthead #homePromotion #bannerTrack > .banner-slide img {\n  display: block !important;\n  width: 100% !important;\n  height: 100% !important;\n  max-width: none !important;\n  max-height: none !important;\n  object-fit: cover !important;\n  object-position: center !important;\n}\n@media (max-width: 767px) {\n  body.tish-paper.reference-home .reference-masthead #homePromotion.tish-paper-banner-frame {\n    --tish-promo-width: min(920px, calc(100vw - max(8px, env(safe-area-inset-left, 0px)) - max(8px, env(safe-area-inset-right, 0px))));\n    margin-block: 8px 14px !important;\n    padding: 0 !important;\n  }\n  body.tish-paper.reference-home .reference-masthead #homePromotion #bannerTrack > .banner-slide {\n    aspect-ratio: 3 / 1 !important;\n    min-height: 0 !important;\n    background: transparent !important;\n  }\n  body.tish-paper.reference-home .reference-masthead #homePromotion #bannerTrack > .banner-slide img {\n    object-fit: contain !important;\n    object-position: center !important;\n    aspect-ratio: auto !important;\n  }\n  body.tish-paper.reference-home .reference-masthead #homePromotion #bannerDots {\n    padding: 7px 0 4px !important;\n    margin: 0 !important;\n  }\n}\n</style>\n"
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
        print('ALREADY INSTALLED: V29.12.7.6 mobile banner')
        return
    for anchor in ['id="homePromotion" class="tish-paper-banner-frame"', 'id="bannerTrack"', 'class="reference-masthead ', '</head>']:
        if old.count(anchor)!=1: raise SystemExit('STOP: expected one live anchor: '+anchor)
    if old.count(OLD_CSS)!=1:
        raise SystemExit('STOP: expected existing V29.12.7.5 block exactly once')
    new=old.replace(OLD_CSS,'',1).replace('</head>',CSS+'</head>',1)
    if new.count(MARK)!=1 or new.count('</head>')!=1: raise SystemExit('STOP: unexpected source difference')
    print('PASS: existing promotion, carousel and masthead anchors')
    print('PASS: desktop unchanged; mobile 8px minimum gutters, contain artwork and compact banner spacing')
    if args.check:
        print('CHECK ONLY - no changes')
        return
    backup=Path('/root/tish-backups/menu-banner-mobile-v291276-'+datetime.now().strftime('%Y%m%d-%H%M%S-%f'))/REL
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
    print('SUCCESS: TISH MENU MOBILE BANNER V29.12.7.6')
    print('NO DATABASE, MENU ITEMS OR CHECKOUT CHANGES')
    print('BACKUP:',backup)
if __name__=='__main__': main()
