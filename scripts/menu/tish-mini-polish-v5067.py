#!/usr/bin/env python3
from pathlib import Path
from datetime import datetime
import shutil, subprocess, re, sys
css=Path('public/assets/css/customer-menu/tish-category-v5056.css')
view=Path('resources/views/customer-menu/category-viewer-v5056.blade.php')
if not all(p.is_file() for p in [css,view]):sys.exit('Viewer missing')
source=css.read_text()
if 'TISH UNIFIED RED PAPER V5066' not in source:sys.exit('V5066 required')
if 'TISH V5067' in source:sys.exit('V5067 already installed')
v,n=re.subn(r'(tish-category-v5056\.css[^>]*?\?v=)\d+',r'\g<1>5067',view.read_text())
if n!=1:sys.exit('CSS version anchor missing')
backup=Path('/root/tish-menu-backups')/('mini-polish-v5067-'+datetime.now().strftime('%Y%m%d-%H%M%S'))
backup.mkdir(parents=True)
for p in [css,view]:shutil.copy2(p,backup/p.name)
try:
    css.write_text(source+'\n'+"\n/* TISH V5067 — mini-card typography and unavailable states */\nhtml body.tish-category-viewer #tvSections .tv-rail {\n align-items:stretch!important;\n}\nhtml body.tish-category-viewer #tvSections .tv-card {\n grid-template-columns:minmax(0,1fr)!important;\n grid-template-rows:var(--tv-mini-disc) 34px 18px 36px 14px!important;\n height:calc(var(--tv-mini-disc) + 112px)!important;\n min-height:calc(var(--tv-mini-disc) + 112px)!important;\n max-height:none!important;\n gap:1px!important;\n}\nhtml body.tish-category-viewer #tvSections .tv-card-name {\n box-sizing:border-box!important;\n width:100%!important;min-width:0!important;max-width:100%!important;\n height:34px!important;min-height:34px!important;\n padding:2px 3px!important;margin:0!important;\n white-space:normal!important;overflow-wrap:anywhere!important;word-break:normal!important;\n text-align:center!important;line-height:1.25!important;font-size:11.5px!important;\n display:-webkit-box!important;-webkit-box-orient:vertical!important;-webkit-line-clamp:2!important;\n overflow:hidden!important;\n}\nhtml body.tish-category-viewer #tvSections .tv-card-price {\n max-width:100%!important;white-space:nowrap!important;justify-self:center!important;\n}\nhtml body.tish-category-viewer #tvSections .tv-card.blocked .tv-disc::before {\n opacity:.68!important;filter:saturate(.55)!important;\n}\nhtml body.tish-category-viewer #tvSections .tv-card.blocked .tv-card-status {\n grid-row:4!important;align-self:center!important;color:#735943!important;\n font-size:10px!important;font-weight:700!important;white-space:normal!important;text-align:center!important;\n}\nhtml body.tish-category-viewer #tvSections .tv-card.blocked .tv-controls:empty {\n visibility:hidden!important;\n}\nhtml body.tish-category-viewer #tvSections .tv-card.blocked:has(.tv-controls:not(:empty)) .tv-card-status {\n grid-row:5!important;\n}\nhtml body.tish-category-viewer #tvSections .tv-disc .tv-image-fallback {\n font-size:0!important;display:grid!important;place-items:center!important;\n}\nhtml body.tish-category-viewer #tvSections .tv-disc .tv-image-fallback::after {\n content:'';display:block;width:25px;height:25px;background:#fff0d5;\n mask:url(\"data:image/svg+xml,%3Csvg xmlns='http://www.w3.org/2000/svg' viewBox='0 0 24 24' fill='none' stroke='black' stroke-width='1.5' stroke-linecap='round' stroke-linejoin='round'%3E%3Cpath d='M4 3v7a3 3 0 0 0 6 0V3M7 3v18M20 3c-4 0-5 4-5 8h5M20 3v18'/%3E%3C/svg%3E\") center/contain no-repeat;\n}\n@media(min-width:760px){\n html body.tish-category-viewer #tvSections .tv-card-name{font-size:12px!important;}\n}\n")
    view.write_text(v)
    for cmd in ['view:clear','view:cache']:subprocess.run(['sudo','-u','user','php','artisan',cmd],check=True)
    found=False
    for p in Path('storage/framework/views').glob('*.php'):
        if str(view.resolve()) in p.read_text(errors='ignore'):
            subprocess.run(['php','-l',str(p)],check=True);found=True
    if not found:raise RuntimeError('Compiled view missing')
    for url in ['https://letstish.com/menu/B01/product/164?tish3d=1','https://letstish.com/menu/B01/cart']:
        result=subprocess.run(['curl','-fsSL','--max-time','25',url],capture_output=True,text=True,check=True)
        if 'tish3d=1' in url and ('id="tvData"' not in result.stdout or 'v=5067' not in result.stdout):raise RuntimeError('Viewer markup missing')
        print('HTTP OK:',url)
    print('SUCCESS: TISH MINI POLISH V5067')
    print('BACKUP:',backup)
except Exception:
    for p in [css,view]:shutil.copy2(backup/p.name,p)
    subprocess.run(['sudo','-u','user','php','artisan','view:clear'],check=False)
    raise
