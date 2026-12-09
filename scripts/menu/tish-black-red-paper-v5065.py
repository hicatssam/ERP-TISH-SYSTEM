#!/usr/bin/env python3
from pathlib import Path
from datetime import datetime
import shutil, subprocess, re, sys
js=Path('public/assets/js/customer-menu/tish-category-v5056.js')
css=Path('public/assets/css/customer-menu/tish-category-v5056.css')
view=Path('resources/views/customer-menu/category-viewer-v5056.blade.php')
if not all(p.is_file() for p in [js,css,view]):sys.exit('V5056 missing')
if 'TISH-CENTERED-V5064' not in js.read_text():
    subprocess.run([sys.executable,str(Path(__file__).resolve().with_name('tish-centered-red-paper-v5064.py'))],check=True)
if not Path('public/assets/tish-paper/paper/product-disc.webp').is_file():sys.exit('Original paper asset missing')
if 'TISH BLACK & RED PAPER V5065' in css.read_text():sys.exit('V5065 already installed')
v,n=re.subn(r'(tish-category-v5056\.css[^>]*?\?v=)\d+',r'\g<1>5065',view.read_text())
if n!=1:sys.exit('CSS version anchor missing')
styles=css.read_text()+'\n'+"\n/* TISH BLACK & RED PAPER V5065 — mini cards only. */\nhtml body.tish-category-viewer #tvSections .tv-disc::before{\n background:#34302d url('/assets/tish-paper/paper/product-disc.webp') center/100% 100% no-repeat!important;\n background-blend-mode:multiply!important;\n -webkit-mask:url('/assets/tish-paper/paper/product-disc.webp') center/100% 100% no-repeat!important;\n mask:url('/assets/tish-paper/paper/product-disc.webp') center/100% 100% no-repeat!important;\n mask-mode:alpha;\n filter:drop-shadow(0 2px 2px #38281930);\n}\nhtml body.tish-category-viewer #tvSections .tv-card.blocked .tv-disc::before{\n filter:none!important;opacity:.48!important;\n}\nhtml body.tish-category-viewer #tvSections .tv-controls button{\n position:relative!important;isolation:isolate!important;\n display:grid!important;place-items:center!important;\n background:transparent!important;border:0!important;\n border-radius:0!important;box-shadow:none!important;\n color:#fff0d5!important;font-weight:900!important;\n line-height:1!important;padding:0!important;\n transition:transform .16s ease,opacity .16s ease;\n}\nhtml body.tish-category-viewer #tvSections .tv-controls button::before{\n content:'';position:absolute;inset:0;z-index:-1;pointer-events:none;\n background:#c71b13 url('/assets/tish-paper/paper/product-disc.webp') center/100% 100% no-repeat;\n background-blend-mode:multiply;\n -webkit-mask:url('/assets/tish-paper/paper/product-disc.webp') center/100% 100% no-repeat;\n mask:url('/assets/tish-paper/paper/product-disc.webp') center/100% 100% no-repeat;\n mask-mode:alpha;\n}\nhtml body.tish-category-viewer #tvSections .tv-controls button.tv-dec{\n color:#ad190f!important;\n}\nhtml body.tish-category-viewer #tvSections .tv-controls button.tv-dec::before{\n background:#e6d0ac url('/assets/tish-paper/paper/product-disc.webp') center/100% 100% no-repeat;\n background-blend-mode:multiply;\n}\nhtml body.tish-category-viewer #tvSections .tv-controls button:active:not(:disabled){transform:scale(.9)}\nhtml body.tish-category-viewer #tvSections .tv-card.selected .tv-disc::after{\n background:#b51910!important;color:#fff0d5!important;\n outline:1.5px solid #f4e1bd;box-shadow:0 2px 4px #24170f33!important;\n}\nhtml body.tish-category-viewer #tvSections .tv-card-price{color:#ad190f!important}\nhtml body.tish-category-viewer #tvSections .tv-card-name{color:#402b1d!important}\nhtml body.tish-category-viewer #tvSections .tv-disc .tv-image-fallback{color:#fff0d5!important}\n@media(prefers-reduced-motion:reduce){\n html body.tish-category-viewer #tvSections .tv-controls button{transition:none!important}\n}\n"
backup=Path('/root/tish-menu-backups')/('black-red-paper-v5065-'+datetime.now().strftime('%Y%m%d-%H%M%S'))
backup.mkdir(parents=True)
for p in [css,view]:shutil.copy2(p,backup/p.name)
try:
    css.write_text(styles);view.write_text(v)
    for cmd in ['view:clear','view:cache']:subprocess.run(['sudo','-u','user','php','artisan',cmd],check=True)
    found=False
    for p in Path('storage/framework/views').glob('*.php'):
        if str(view.resolve()) in p.read_text(errors='ignore'):
            subprocess.run(['php','-l',str(p)],check=True);found=True
    if not found:raise RuntimeError('Compiled view missing')
    for url in ['https://letstish.com/menu/B01/product/164?tish3d=1','https://letstish.com/menu/B01/cart']:
        result=subprocess.run(['curl','-fsSL','--max-time','25',url],capture_output=True,text=True,check=True)
        if 'tish3d=1' in url and ('id="tvData"' not in result.stdout or 'v=5065' not in result.stdout):raise RuntimeError('Viewer markup missing')
        print('HTTP OK:',url)
    print('SUCCESS: TISH BLACK & RED PAPER V5065')
    print('BACKUP:',backup)
    print('SAME CARD SIZES; HERO, SWIPE AND CART UNCHANGED')
except Exception:
    for p in [css,view]:shutil.copy2(backup/p.name,p)
    subprocess.run(['sudo','-u','user','php','artisan','view:clear'],check=False)
    raise
