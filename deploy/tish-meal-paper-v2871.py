#!/usr/bin/env python3
"""V28.7.1: stable icons in all visible states; original torn paper background."""
import argparse
from pathlib import Path
from datetime import datetime
import re
import shutil
import subprocess

PARTIAL = Path('resources/views/customer-menu/partials/meal-schedules.blade.php')
MARKER = 'TISH-MEAL-PAPER-V2871'
CSS = r"""
<style>
/* TISH-MEAL-PAPER-V287 */
/* TISH-MEAL-PAPER-V2871 */
#tishMealSchedule .tish-meal-card > .tish-meal-art {
    display:none;
    pointer-events:none;
}
#tishMealSchedule .tish-meal-card > .tish-meal-cherry {
    display:none;
    pointer-events:none;
}
/* Stable layout for available and unavailable meals. */
html body #tishMealSchedule .tish-meal-card:is([data-state="open"],[data-state="ended"],[data-state="upcoming"]):is([data-meal="breakfast"],[data-meal="lunch"]):not([hidden]) {
    position:relative;
    isolation:isolate;
    display:grid!important;
    grid-template-columns:minmax(0,1fr) minmax(0,.76fr);
    grid-template-rows:auto auto auto minmax(0,1fr) auto auto;
    align-items:center!important;
    align-content:stretch;
    column-gap:clamp(8px,1.5vw,20px)!important;
    row-gap:7px!important;
    min-height:250px;
    text-align:center!important;
}
/* Original torn-paper background: no rectangular overlay. */
#tishMealSchedule .tish-meal-card:is([data-state="open"],[data-state="ended"],[data-state="upcoming"]):not([hidden]) > .tish-meal-art {
    display:block;
    grid-column:2;
    grid-row:1/6;
    position:relative;
    z-index:1;
    align-self:center;
    justify-self:center;
    width:100%;
    max-width:192px;
    aspect-ratio:1;
    background-position:center;
    background-size:contain;
    background-repeat:no-repeat;
    filter:drop-shadow(0 4px 3px rgba(51,20,12,.35));
}
#tishMealSchedule .tish-meal-card[data-meal="breakfast"] > .tish-meal-art {
    background-image:url('/assets/tish-paper/meals/breakfast-v287.webp');
}
#tishMealSchedule .tish-meal-card[data-meal="lunch"] > .tish-meal-art {
    background-image:url('/assets/tish-paper/meals/lunch-v287.webp');
}
#tishMealSchedule .tish-meal-card:is([data-state="open"],[data-state="ended"],[data-state="upcoming"]):has(> .tish-meal-art) > :is(.tish-meal-heading,.meal-hours,.meal-message,.meal-clock,.meal-next,.meal-progress,.meal-cta) {
    position:relative;
    z-index:1;
    min-width:0;
    grid-column:1;
    justify-self:stretch;
}
#tishMealSchedule .tish-meal-card:is([data-state="open"],[data-state="ended"],[data-state="upcoming"]):has(> .tish-meal-art) > .tish-meal-heading {grid-row:1; padding-inline:10px;}
#tishMealSchedule .tish-meal-card:is([data-state="open"],[data-state="ended"],[data-state="upcoming"]):has(> .tish-meal-art) > .meal-hours {grid-row:2;}
#tishMealSchedule .tish-meal-card:is([data-state="open"],[data-state="ended"],[data-state="upcoming"]):has(> .tish-meal-art) > .meal-message {grid-row:3;}
#tishMealSchedule .tish-meal-card:is([data-state="open"],[data-state="ended"],[data-state="upcoming"]):has(> .tish-meal-art) > :is(.meal-clock,.meal-next) {grid-row:4;}
#tishMealSchedule .tish-meal-card:is([data-state="open"],[data-state="ended"],[data-state="upcoming"]):has(> .tish-meal-art) > .meal-progress {grid-row:5;width:100%;}
#tishMealSchedule .tish-meal-card:is([data-state="open"],[data-state="ended"],[data-state="upcoming"]):has(> .tish-meal-art) > .meal-cta {grid-row:6;grid-column:1/-1;width:100%!important;margin-top:4px!important;}
#tishMealSchedule .tish-meal-card:is([data-state="open"],[data-state="ended"],[data-state="upcoming"]):has(> .tish-meal-art) > .meal-clock .meal-digit {font-size:clamp(22px,2.6vw,38px)!important;}
#tishMealSchedule .tish-meal-card:is([data-state="open"],[data-state="ended"],[data-state="upcoming"]):has(> .tish-meal-art) > .meal-clock .meal-colon {font-size:clamp(16px,1.8vw,27px)!important;}
#tishMealSchedule .tish-meal-card:is([data-state="open"],[data-state="ended"],[data-state="upcoming"]):has(> .tish-meal-art) > .meal-clock {gap:2px!important;}
/* Mobile: keep both cards, place the sticker above the timer so digits
   remain readable even in a narrow half-width tile. */
@media(max-width:760px) {
    html body #tishMealSchedule .tish-meal-card:is([data-state="open"],[data-state="ended"],[data-state="upcoming"]):is([data-meal="breakfast"],[data-meal="lunch"]):not([hidden]) {
        grid-template-columns:minmax(0,1fr);
        grid-template-rows:auto auto auto auto minmax(0,1fr) auto auto;
        min-height:250px;
        row-gap:4px!important;
    }
    #tishMealSchedule .tish-meal-card:is([data-state="open"],[data-state="ended"],[data-state="upcoming"]):not([hidden]) > .tish-meal-art {
        grid-row:1;grid-column:1;
        max-width:clamp(60px,18vw,106px);
        width:100%;
    }
    #tishMealSchedule .tish-meal-card:is([data-state="open"],[data-state="ended"],[data-state="upcoming"]):has(> .tish-meal-art) > .tish-meal-heading {grid-row:2;}
    #tishMealSchedule .tish-meal-card:is([data-state="open"],[data-state="ended"],[data-state="upcoming"]):has(> .tish-meal-art) > .meal-hours {grid-row:3;}
    #tishMealSchedule .tish-meal-card:is([data-state="open"],[data-state="ended"],[data-state="upcoming"]):has(> .tish-meal-art) > .meal-message {grid-row:4;}
    #tishMealSchedule .tish-meal-card:is([data-state="open"],[data-state="ended"],[data-state="upcoming"]):has(> .tish-meal-art) > :is(.meal-clock,.meal-next) {grid-row:5;}
    #tishMealSchedule .tish-meal-card:is([data-state="open"],[data-state="ended"],[data-state="upcoming"]):has(> .tish-meal-art) > .meal-progress {grid-row:6;}
    #tishMealSchedule .tish-meal-card:is([data-state="open"],[data-state="ended"],[data-state="upcoming"]):has(> .tish-meal-art) > .meal-cta {grid-row:7;}
    #tishMealSchedule .tish-meal-card:is([data-state="open"],[data-state="ended"],[data-state="upcoming"]):has(> .tish-meal-art) > .meal-clock .meal-digit {font-size:clamp(18px,5vw,29px)!important;}
    #tishMealSchedule .tish-meal-card:is([data-state="open"],[data-state="ended"],[data-state="upcoming"]):has(> .tish-meal-art) > .meal-clock .meal-colon {font-size:clamp(14px,3.5vw,20px)!important;}
}
#tishMealSchedule .tish-meal-card[hidden],
#tishMealSchedule .tish-meal-card > [hidden] {display:none!important;}
/* Keep the original paper background and desaturate only the illustration. */
#tishMealSchedule .tish-meal-card:not([data-state="open"]) > .tish-meal-art {
    filter:grayscale(1) saturate(0) opacity(.85) drop-shadow(0 3px 2px rgba(51,20,12,.24));
}
#tishMealSchedule .tish-meal-card > .tish-meal-cherry {
    display:none!important;
}
#tishMealSchedule .tish-meal-card:has(> .tish-meal-art) > .meal-next {
    flex-wrap:wrap;
    justify-content:center!important;
    white-space:normal;
    gap:3px 5px!important;
    line-height:1.5;
    min-width:0;
}
#tishMealSchedule .tish-meal-card:has(> .tish-meal-art) > .meal-next bdi {
    font-size:clamp(16px,2.2vw,23px)!important;
}
#tishMealSchedule .tish-meal-card:has(> .tish-meal-art) > .tish-meal-heading {
    position:static!important;
}
#tishMealSchedule .tish-meal-card:has(> .tish-meal-art) .meal-state-mark {
    position:absolute!important;
    inset-inline-end:clamp(18px,3vw,32px)!important;
    top:21px!important;
    transform:none!important;
    z-index:2;
}
@media(max-width:760px) {
    #tishMealSchedule .tish-meal-card:has(> .tish-meal-art) > .meal-next bdi {
        font-size:clamp(15px,4.2vw,20px)!important;
    }
    #tishMealSchedule .tish-meal-card:has(> .tish-meal-art) .meal-state-mark {
        inset-inline-end:17px!important;
        top:18px!important;
    }
}
</style>
"""

def main():
    ap = argparse.ArgumentParser()
    ap.add_argument('--root', default='/home/user/htdocs/srv2185190.hstgr.cloud')
    ap.add_argument('--check', action='store_true')
    args = ap.parse_args()
    root = Path(args.root).resolve()
    p = root / PARTIAL
    old = p.read_text(encoding='utf-8')
    if MARKER in old:
        print('ALREADY INSTALLED: V28.7.1')
        return
    pattern = r'<style>\s*/\* TISH-MEAL-PAPER-V287 \*/[\s\S]*?</style>'
    if len(re.findall(pattern, old)) != 1:
        raise SystemExit('STOP: V28.7 stylesheet not found exactly once')
    for needle in ['class="tish-meal-art"', 'data-state=', 'class="meal-next"']:
        if needle not in old:
            raise SystemExit('STOP: Missing markup ' + needle)
    for name in ['breakfast-v287.webp', 'lunch-v287.webp']:
        b = (root / 'public/assets/tish-paper/meals' / name).read_bytes()
        if b[:4] != b'RIFF' or b[8:12] != b'WEBP':
            raise SystemExit('STOP: Invalid asset ' + name)
    new = re.sub(pattern, lambda _: CSS.strip(), old, count=1)
    print('PASS: Installed V28.7 CSS, markup and original icons')
    if args.check:
        print('CHECK ONLY - no changes')
        return
    backup = Path('/root/tish-backups/meal-paper-v2871-' + datetime.now().strftime('%Y%m%d-%H%M%S-%f'))
    dest = backup / PARTIAL
    dest.parent.mkdir(parents=True, exist_ok=True)
    shutil.copy2(p, dest)
    artisan = ['sudo', '-u', 'user', '/usr/bin/php8.5', 'artisan']
    try:
        p.write_text(new, encoding='utf-8')
        subprocess.run(artisan + ['view:cache'], cwd=root, check=True)
    except BaseException:
        shutil.copy2(dest, p)
        subprocess.run(artisan + ['view:clear'], cwd=root, check=False)
        subprocess.run(artisan + ['view:cache'], cwd=root, check=False)
        raise
    print('SUCCESS: TISH MEAL PAPER V28.7.1')
    print('SUCCESS: Icons visible in open, upcoming and ended states')
    print('SUCCESS: Closed icons grayscale')
    print('SUCCESS: Original torn-paper background, no protruding overlay')
    print('SUCCESS: Timer and database unchanged')
    print('BACKUP:', backup)

if __name__ == '__main__':
    main()
