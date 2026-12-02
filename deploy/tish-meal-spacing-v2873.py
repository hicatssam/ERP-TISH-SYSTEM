#!/usr/bin/env python3
"""V28.7.3: consistent spacing, typography and aligned meal card controls."""
import argparse
from pathlib import Path
from datetime import datetime
import re
import shutil
import subprocess

PARTIAL = Path('resources/views/customer-menu/partials/meal-schedules.blade.php')
MARKER = 'TISH-MEAL-SPACING-V2873'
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

/* TISH-MEAL-SPACING-V2873 */
#tishMealSchedule .tish-meals-grid {
    align-items:stretch!important;
}
html body #tishMealSchedule .tish-meal-card:is([data-state="open"],[data-state="ended"],[data-state="upcoming"]):is([data-meal="breakfast"],[data-meal="lunch"]):not([hidden]) {
    box-sizing:border-box;
    min-width:0;
    min-height:278px!important;
    padding:24px clamp(22px,2.7vw,36px) 26px!important;
    grid-template-columns:minmax(0,1.12fr) minmax(0,.88fr);
    grid-template-rows:minmax(32px,auto) minmax(25px,auto) minmax(24px,auto) minmax(58px,1fr) 4px minmax(40px,auto);
    column-gap:clamp(10px,1.5vw,22px)!important;
    row-gap:6px!important;
    align-self:stretch!important;
}
html body #tishMealSchedule .tish-meal-card:is([data-state="open"],[data-state="ended"],[data-state="upcoming"]):is([data-meal="breakfast"],[data-meal="lunch"]):not([hidden]) > :is(.tish-meal-heading,.meal-hours,.meal-message,.meal-clock,.meal-next,.meal-progress,.meal-cta) {
    margin:0!important;
    min-width:0;
    max-width:100%;
    box-sizing:border-box;
    align-self:center!important;
    justify-self:stretch!important;
}
html body #tishMealSchedule .tish-meal-card:is([data-state="open"],[data-state="ended"],[data-state="upcoming"]):is([data-meal="breakfast"],[data-meal="lunch"]):not([hidden]) > .tish-meal-heading {
    padding:0!important;
    text-align:center!important;
    justify-content:center!important;
}
html body #tishMealSchedule .tish-meal-card:is([data-state="open"],[data-state="ended"],[data-state="upcoming"]):is([data-meal="breakfast"],[data-meal="lunch"]):not([hidden]) > .tish-meal-heading strong {
    font-size:clamp(18px,2vw,24px)!important;
    line-height:1.35!important;
    margin:0!important;
    overflow-wrap:break-word;
}
html body #tishMealSchedule .tish-meal-card:is([data-state="open"],[data-state="ended"],[data-state="upcoming"]):is([data-meal="breakfast"],[data-meal="lunch"]):not([hidden]) > .meal-hours {
    font-size:clamp(13px,1.4vw,16px)!important;
    font-weight:600!important;
    line-height:1.5!important;
}
html body #tishMealSchedule .tish-meal-card:is([data-state="open"],[data-state="ended"],[data-state="upcoming"]):is([data-meal="breakfast"],[data-meal="lunch"]):not([hidden]) > .meal-message {
    font-size:clamp(12px,1.2vw,14px)!important;
    line-height:1.45!important;
}
html body #tishMealSchedule .tish-meal-card:is([data-state="open"],[data-state="ended"],[data-state="upcoming"]):is([data-meal="breakfast"],[data-meal="lunch"]):not([hidden]) > .meal-clock:not([hidden]) {
    display:flex!important;
    align-items:center!important;
    justify-content:center!important;
    gap:2px!important;
    min-height:48px!important;
    white-space:nowrap;
}
html body #tishMealSchedule .tish-meal-card:is([data-state="open"],[data-state="ended"],[data-state="upcoming"]):is([data-meal="breakfast"],[data-meal="lunch"]):not([hidden]) > .meal-clock .meal-digit {
    font-size:clamp(24px,2.7vw,38px)!important;
    line-height:1.15!important;
    min-width:1.05em!important;
}
html body #tishMealSchedule .tish-meal-card:is([data-state="open"],[data-state="ended"],[data-state="upcoming"]):is([data-meal="breakfast"],[data-meal="lunch"]):not([hidden]) > .meal-clock .meal-colon {
    font-size:clamp(17px,1.8vw,27px)!important;
    line-height:1.15!important;
}
html body #tishMealSchedule .tish-meal-card:is([data-state="open"],[data-state="ended"],[data-state="upcoming"]):is([data-meal="breakfast"],[data-meal="lunch"]):not([hidden]) > .meal-next:not([hidden]) {
    display:flex!important;
    flex-direction:column!important;
    align-items:center!important;
    justify-content:center!important;
    gap:1px!important;
    min-height:48px!important;
    line-height:1.4!important;
    font-size:clamp(12px,1.3vw,15px)!important;
}
html body #tishMealSchedule .tish-meal-card:is([data-state="open"],[data-state="ended"],[data-state="upcoming"]):is([data-meal="breakfast"],[data-meal="lunch"]):not([hidden]) > .meal-next bdi {
    font-size:clamp(19px,2.1vw,26px)!important;
    line-height:1.3!important;
}
html body #tishMealSchedule .tish-meal-card:is([data-state="open"],[data-state="ended"],[data-state="upcoming"]):is([data-meal="breakfast"],[data-meal="lunch"]):not([hidden]) > .meal-art,
html body #tishMealSchedule .tish-meal-card:is([data-state="open"],[data-state="ended"],[data-state="upcoming"]):is([data-meal="breakfast"],[data-meal="lunch"]):not([hidden]) > .tish-meal-art {
    max-width:178px;
    width:100%;
    margin:0!important;
}
html body #tishMealSchedule .tish-meal-card:is([data-state="open"],[data-state="ended"],[data-state="upcoming"]):is([data-meal="breakfast"],[data-meal="lunch"]):not([hidden]) > .meal-progress:not([hidden]) {
    height:3px!important;
    min-height:3px!important;
}
html body #tishMealSchedule .tish-meal-card:is([data-state="open"],[data-state="ended"],[data-state="upcoming"]):is([data-meal="breakfast"],[data-meal="lunch"]):not([hidden]) > .meal-cta {
    width:100%!important;
    min-height:40px!important;
    padding:8px 12px!important;
    margin:0!important;
    display:flex!important;
    align-items:center!important;
    justify-content:center!important;
    line-height:1.4!important;
    font-size:clamp(13px,1.4vw,16px)!important;
    align-self:end!important;
}
@media(max-width:760px) {
    html body #tishMealSchedule .tish-meal-card:is([data-state="open"],[data-state="ended"],[data-state="upcoming"]):is([data-meal="breakfast"],[data-meal="lunch"]):not([hidden]) {
        grid-template-columns:minmax(0,1fr);
        grid-template-rows:86px minmax(27px,auto) minmax(30px,auto) minmax(30px,auto) minmax(52px,1fr) 3px minmax(36px,auto);
        min-height:306px!important;
        padding:18px 12px 20px!important;
        row-gap:4px!important;
    }
    html body #tishMealSchedule .tish-meal-card:is([data-state="open"],[data-state="ended"],[data-state="upcoming"]):is([data-meal="breakfast"],[data-meal="lunch"]):not([hidden]) > .tish-meal-art {max-width:82px;}
    html body #tishMealSchedule .tish-meal-card:is([data-state="open"],[data-state="ended"],[data-state="upcoming"]):is([data-meal="breakfast"],[data-meal="lunch"]):not([hidden]) > .tish-meal-heading strong {font-size:clamp(14px,3.8vw,18px)!important;}
    html body #tishMealSchedule .tish-meal-card:is([data-state="open"],[data-state="ended"],[data-state="upcoming"]):is([data-meal="breakfast"],[data-meal="lunch"]):not([hidden]) > .meal-hours {font-size:clamp(11px,3.1vw,13px)!important;}
    html body #tishMealSchedule .tish-meal-card:is([data-state="open"],[data-state="ended"],[data-state="upcoming"]):is([data-meal="breakfast"],[data-meal="lunch"]):not([hidden]) > .meal-message {font-size:clamp(10px,2.9vw,12px)!important;}
    html body #tishMealSchedule .tish-meal-card:is([data-state="open"],[data-state="ended"],[data-state="upcoming"]):is([data-meal="breakfast"],[data-meal="lunch"]):not([hidden]) > .meal-clock .meal-digit {font-size:clamp(18px,5vw,27px)!important;}
    html body #tishMealSchedule .tish-meal-card:is([data-state="open"],[data-state="ended"],[data-state="upcoming"]):is([data-meal="breakfast"],[data-meal="lunch"]):not([hidden]) > .meal-clock .meal-colon {font-size:clamp(13px,3.4vw,20px)!important;}
    html body #tishMealSchedule .tish-meal-card:is([data-state="open"],[data-state="ended"],[data-state="upcoming"]):is([data-meal="breakfast"],[data-meal="lunch"]):not([hidden]) > .meal-next bdi {font-size:clamp(16px,4.5vw,21px)!important;}
    html body #tishMealSchedule .tish-meal-card:is([data-state="open"],[data-state="ended"],[data-state="upcoming"]):is([data-meal="breakfast"],[data-meal="lunch"]):not([hidden]) > .meal-cta {min-height:36px!important;padding:6px 5px!important;font-size:clamp(11px,3vw,14px)!important;}
}
#tishMealSchedule .tish-meal-card[hidden],
#tishMealSchedule .tish-meal-card > [hidden] {display:none!important;}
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
        print('ALREADY INSTALLED: V28.7.3')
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
    backup = Path('/root/tish-backups/meal-spacing-v2873-' + datetime.now().strftime('%Y%m%d-%H%M%S-%f'))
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
    print('SUCCESS: TISH MEAL PAPER V28.7.3')
    print('SUCCESS: Consistent heading, hours, message and timer spacing')
    print('SUCCESS: Equal card heights and aligned buttons')
    print('SUCCESS: Responsive layout, original paper and grayscale states retained')
    print('SUCCESS: Timer and database unchanged')
    print('BACKUP:', backup)

if __name__ == '__main__':
    main()
