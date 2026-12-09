#!/usr/bin/env python3
from pathlib import Path
from datetime import datetime
import shutil, subprocess, re, sys
css=Path('public/assets/css/customer-menu/tish-category-v5056.css')
view=Path('resources/views/customer-menu/category-viewer-v5056.blade.php')
if not all(p.is_file() for p in [css,view]):sys.exit('Category viewer missing')
source=css.read_text()
if 'TISH BLACK & RED PAPER V5065' not in source:sys.exit('Install V5065 first')
if 'TISH UNIFIED RED PAPER V5066' in source:sys.exit('V5066 already installed')
if not Path('public/assets/tish-paper/paper/product-disc.webp').is_file():sys.exit('Original paper asset missing')
v,n=re.subn(r'(tish-category-v5056\.css[^>]*?\?v=)\d+',r'\g<1>5066',view.read_text())
if n!=1:sys.exit('CSS version anchor missing')
backup=Path('/root/tish-menu-backups')/('unified-red-paper-v5066-'+datetime.now().strftime('%Y%m%d-%H%M%S'))
backup.mkdir(parents=True)
for p in [css,view]:shutil.copy2(p,backup/p.name)
try:
    css.write_text(source+'\n'+"\n/* TISH UNIFIED RED PAPER V5066 — mini cards, selection rim only. */\nhtml body.tish-category-viewer #tvSections .tv-disc::before{\n background:#b9140b url('/assets/tish-paper/paper/product-disc.webp') center/100% 100% no-repeat!important;\n background-blend-mode:multiply!important;\n -webkit-mask:url('/assets/tish-paper/paper/product-disc.webp') center/100% 100% no-repeat!important;\n mask:url('/assets/tish-paper/paper/product-disc.webp') center/100% 100% no-repeat!important;\n mask-mode:alpha;\n filter:none!important;\n transition:opacity .16s ease;\n}\nhtml body.tish-category-viewer #tvSections .tv-disc img{\n width:91%!important;height:91%!important;max-width:91%!important;max-height:91%!important;\n -webkit-mask-image:radial-gradient(ellipse closest-side,#000 72%,transparent 100%)!important;\n mask-image:radial-gradient(ellipse closest-side,#000 72%,transparent 100%)!important;\n}\nhtml body.tish-category-viewer #tvSections .tv-card.selected .tv-disc::after{\n content:''!important;position:absolute!important;\n inset:-2.5px!important;width:auto!important;height:auto!important;\n border:0!important;border-radius:0!important;outline:0!important;box-shadow:none!important;\n display:block!important;background:#fff9ed!important;\n -webkit-mask:url('/assets/tish-paper/paper/product-disc.webp') center/100% 100% no-repeat!important;\n mask:url('/assets/tish-paper/paper/product-disc.webp') center/100% 100% no-repeat!important;\n mask-mode:alpha;z-index:-2!important;pointer-events:none!important;\n}\nhtml body.tish-category-viewer #tvSections .tv-card.selected .tv-disc{\n filter:drop-shadow(0 1px 2px #5c361a40)!important;\n}\nhtml body.tish-category-viewer #tvSections .tv-card.blocked .tv-disc::before{opacity:.48!important;filter:grayscale(.25)!important}\nhtml body.tish-category-viewer #tvSections .tv-controls button:not(.tv-dec)::before{\n background:#b9140b url('/assets/tish-paper/paper/product-disc.webp') center/100% 100% no-repeat!important;\n background-blend-mode:multiply!important;\n}\n@media(prefers-reduced-motion:reduce){\n html body.tish-category-viewer #tvSections .tv-disc::before{transition:none!important}\n}\n")
    view.write_text(v)
    for cmd in ['view:clear','view:cache']:subprocess.run(['sudo','-u','user','php','artisan',cmd],check=True)
    found=False
    for p in Path('storage/framework/views').glob('*.php'):
        if str(view.resolve()) in p.read_text(errors='ignore'):
            subprocess.run(['php','-l',str(p)],check=True);found=True
    if not found:raise RuntimeError('Compiled view missing')
    for url in ['https://letstish.com/menu/B01/product/164?tish3d=1','https://letstish.com/menu/B01/cart']:
        result=subprocess.run(['curl','-fsSL','--max-time','25',url],capture_output=True,text=True,check=True)
        if 'tish3d=1' in url and ('id="tvData"' not in result.stdout or 'v=5066' not in result.stdout):raise RuntimeError('Viewer markup missing')
        print('HTTP OK:',url)
    print('SUCCESS: TISH UNIFIED RED PAPER V5066')
    print('BACKUP:',backup)
    print('WHITE SELECTED RIM; NO BLACK RING; SAME CARD SIZES')
except Exception:
    for p in [css,view]:shutil.copy2(backup/p.name,p)
    subprocess.run(['sudo','-u','user','php','artisan','view:clear'],check=False)
    raise
