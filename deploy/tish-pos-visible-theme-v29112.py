#!/usr/bin/env python3
"""TISH V29.11.2: make the existing theme switch permanently visible."""
import argparse,shutil,subprocess
from pathlib import Path
from datetime import datetime
FILE=Path('resources/views/restaurant/pos/index.blade.php')
MARK='TISH-POS-VISIBLE-THEME-V29112'
OLD='<button type="button" class="rb-btn rb-btn-light" id="tishPosThemeToggle" aria-pressed="false">الوضع الليلي</button>'
NEW='''<button type="button" class="rb-btn rb-btn-light" id="tishPosThemeToggle" aria-pressed="false" aria-label="الوضع الليلي" title="الوضع الليلي">
                <svg data-theme-moon viewBox="0 0 24 24" aria-hidden="true"><path d="M20.9 13.35A9 9 0 0 1 10.65 3.1 9 9 0 1 0 20.9 13.35Z"/></svg>
                <svg data-theme-sun viewBox="0 0 24 24" aria-hidden="true" hidden><circle cx="12" cy="12" r="4"/><path d="M12 2v2m0 16v2M2 12h2m16 0h2M5 5l1.5 1.5m11 11L19 19M5 19l1.5-1.5m11-11L19 5"/></svg>
            </button>'''
CSS='''
<style>
/* TISH-POS-VISIBLE-THEME-V29112 */
#rbPosRoot #tishPosThemeToggle{display:inline-flex!important;align-items:center;justify-content:center;flex:0 0 42px;width:42px;min-width:42px;min-height:40px;padding:6px!important;visibility:visible!important;cursor:pointer}
#rbPosRoot #tishPosThemeToggle svg{width:20px;height:20px;fill:none;stroke:currentColor;stroke-width:1.8;stroke-linecap:round;stroke-linejoin:round}
#rbPosRoot #tishPosThemeToggle svg[hidden]{display:none!important}
#rbPosRoot #tishPosThemeToggle:focus-visible{outline:2px solid var(--rb-orange);outline-offset:2px}
</style>
'''
def once(s,a,b):
    if s.count(a)!=1:raise SystemExit('STOP: expected one anchor: '+a[:120])
    return s.replace(a,b,1)
def main():
    ap=argparse.ArgumentParser()
    ap.add_argument('--root',default='/home/user/htdocs/srv2185190.hstgr.cloud')
    ap.add_argument('--check',action='store_true')
    args=ap.parse_args();root=Path(args.root).resolve();p=root/FILE
    old=p.read_text(encoding='utf-8')
    if MARK in old:print('ALREADY INSTALLED');return
    if 'TISH-POS-DARK-MENU-V2911' not in old:raise SystemExit('STOP: V29.11 missing')
    new=once(old,OLD,'')
    a='<details class="rb-pos-more-tools" id="rbPosMoreTools">'
    new=once(new,a,NEW+'\n            '+a)
    a="tishThemeButton.textContent=dark?'الوضع النهاري':'الوضع الليلي';"
    new=once(new,a,"""const label=dark?'الوضع النهاري':'الوضع الليلي';
        tishThemeButton.title=label;
        tishThemeButton.setAttribute('aria-label',label);
        tishThemeButton.querySelector('[data-theme-moon]').toggleAttribute('hidden',dark);
        tishThemeButton.querySelector('[data-theme-sun]').toggleAttribute('hidden',!dark);""")
    end=new.rfind('@endsection')
    if end<0:raise SystemExit('STOP: section end missing')
    new=new[:end]+CSS+'\n'+new[end:]
    print('PASS: existing V29.11 theme switch, toolbar and toggle logic')
    if args.check:print('CHECK ONLY - no changes');return
    backup=Path('/root/tish-backups/pos-visible-theme-v29112-'+datetime.now().strftime('%Y%m%d-%H%M%S-%f'))
    dest=backup/FILE;dest.parent.mkdir(parents=True,exist_ok=True);shutil.copy2(p,dest)
    artisan=['sudo','-u','user','/usr/bin/php8.5','-d','date.timezone=UTC','artisan']
    try:
        p.write_text(new,encoding='utf-8')
        subprocess.run(artisan+['view:cache'],cwd=root,check=True)
    except BaseException:
        shutil.copy2(dest,p)
        subprocess.run(artisan+['view:clear'],cwd=root,check=False)
        subprocess.run(artisan+['view:cache'],cwd=root,check=False)
        raise
    print('SUCCESS: TISH POS VISIBLE THEME V29.11.2')
    print('SUCCESS: Direct moon/sun button in main toolbar; existing theme preference retained')
    print('NO DATABASE, PAYMENT OR PERMISSION CHANGES')
    print('BACKUP:',backup)
if __name__=='__main__':main()
