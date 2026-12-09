#!/usr/bin/env python3
from pathlib import Path
from datetime import datetime
import shutil,subprocess,hashlib,sys
view=Path('resources/views/customer-menu/category-viewer-v5056.blade.php')
js=Path('public/assets/js/customer-menu/tish-category-v5056.js')
if not view.is_file() or not js.is_file():sys.exit('Category viewer missing')
v=view.read_text()
if 'id="tish-product-price-ink-v5081"' in v:sys.exit('V5081 already installed')
if v.count('</head>')!=1 or 'id="tvTotal"' not in v:sys.exit('Compatibility guard: viewer markup')
digest=hashlib.sha256(js.read_bytes()).hexdigest()
backup=Path('/root/tish-menu-backups')/('product-price-ink-v5081-'+datetime.now().strftime('%Y%m%d-%H%M%S'))
backup.mkdir(parents=True)
shutil.copy2(view,backup/view.name)
try:
    view.write_text(v.replace('</head>','<style id="tish-product-price-ink-v5081">\n'+"\n/* V5081 — shared dark price ink with the cart; preserve motion and controls. */\nhtml body.tish-category-viewer #tvSections .tv-card-price,\nhtml body.tish-category-viewer #tvTotal,\nhtml body.tish-category-viewer .tv-tag-value{\n color:#86150f!important;\n -webkit-text-fill-color:#86150f!important;\n font-variant-numeric:tabular-nums!important;\n}\nhtml body.tish-category-viewer #tvSections .tv-card-price{\n font-weight:900!important;white-space:nowrap!important;line-height:1.4!important;\n}\nhtml body.tish-category-viewer .tv-price-row{min-width:0!important;align-items:center!important}\nhtml body.tish-category-viewer .tv-price-box{min-width:0!important;max-width:100%!important;flex:1 1 auto!important}\nhtml body.tish-category-viewer .tv-price-box small{color:#60442d!important;font-weight:600!important}\nhtml body.tish-category-viewer #tvTotal{\n font-weight:900!important;font-size:clamp(24px,6vw,30px)!important;\n white-space:nowrap!important;direction:ltr!important;unicode-bidi:isolate!important;\n line-height:1.3!important;\n}\nhtml body.tish-category-viewer .tv-qty{flex:0 0 auto!important}\n@media(forced-colors:active){\n html body.tish-category-viewer #tvSections .tv-card-price,\n html body.tish-category-viewer #tvTotal,\n html body.tish-category-viewer .tv-tag-value{-webkit-text-fill-color:currentColor!important}\n}\n"+'\n</style>\n</head>'))
    for cmd in ['view:clear','view:cache']:
        subprocess.run(['sudo','-u','user','php','artisan',cmd],check=True)
    compiled=[p for p in Path('storage/framework/views').glob('*.php') if str(view.resolve()) in p.read_text(errors='ignore')]
    if not compiled:raise RuntimeError('Compiled viewer missing')
    for p in compiled:subprocess.run(['php','-l',str(p)],check=True)
    html=subprocess.run(['curl','-fsSL','--max-time','25','https://letstish.com/menu/B01/product/164?tish3d=1'],capture_output=True,text=True,check=True).stdout
    if 'id="tish-product-price-ink-v5081"' not in html:raise RuntimeError('Style missing')
    if hashlib.sha256(js.read_bytes()).hexdigest()!=digest:raise RuntimeError('Unexpected JavaScript change')
    print('HTTP OK: PRODUCT')
    print('SUCCESS: TISH PRODUCT PRICE INK V5081')
    print('BACKUP:',backup)
    print('CSS ONLY; PRODUCT SWIPE, STICKERS, PRICE ANIMATION AND CART LOGIC UNCHANGED')
except Exception:
    shutil.copy2(backup/view.name,view)
    subprocess.run(['sudo','-u','user','php','artisan','view:clear'],check=False)
    raise
