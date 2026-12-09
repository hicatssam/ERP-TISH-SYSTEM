#!/usr/bin/env python3
from pathlib import Path
from datetime import datetime
import hashlib, shutil, subprocess, sys
view=Path('resources/views/customer-menu/cart/cart.blade.php')
product=Path('resources/views/customer-menu/category-viewer-v5056.blade.php')
js=Path('public/assets/js/customer-menu/tish-smart-cart-v5069.js')
if not all(p.is_file() for p in [view,product,js]):sys.exit('Required cart or product file missing')
v=view.read_text()
if 'TISH-CART-DIRECT-REMOVE-V5077' not in js.read_text():sys.exit('V5077 required')
if 'id="tish-product-price-ink-v5081"' not in product.read_text():sys.exit('Product V5081 required')
if 'id="tish-cart-total-match-v5083"' in v:sys.exit('V5083 already installed')
if v.count('</head>')!=1 or 'id="cartTotal"' not in v:sys.exit('Compatibility guard: cart markup')
digest=hashlib.sha256(js.read_bytes()).hexdigest()
backup=Path('/root/tish-menu-backups')/('cart-total-match-v5083-'+datetime.now().strftime('%Y%m%d-%H%M%S'))
backup.mkdir(parents=True)
shutil.copy2(view,backup/view.name)
try:
    view.write_text(v.replace('</head>','<style id="tish-cart-total-match-v5083">\n'+"\n/* V5083 — match product viewer #tvTotal typography, cart total only. */\nhtml body.tish-paper.tish-cart-page.tish-cart-v5069 .tc69-dock #cartTotal#cartTotal{\n font-family:\"TISH Noto\",Arial,sans-serif!important;\n font-size:clamp(24px,6vw,30px)!important;\n font-weight:900!important;\n line-height:1.3!important;\n letter-spacing:normal!important;\n font-variant-numeric:tabular-nums!important;\n color:#86150f!important;\n -webkit-text-fill-color:#86150f!important;\n display:inline-block!important;\n direction:ltr!important;\n unicode-bidi:isolate!important;\n white-space:nowrap!important;\n width:auto!important;\n min-width:0!important;\n flex:0 0 auto!important;\n}\nhtml[lang^=\"en\"] body.tish-paper.tish-cart-page.tish-cart-v5069 .tc69-dock #cartTotal#cartTotal{\n font-family:\"TISH Oswald\",\"TISH Noto\",sans-serif!important;\n}\n@media(forced-colors:active){\n html body.tish-paper.tish-cart-page.tish-cart-v5069 .tc69-dock #cartTotal#cartTotal{\n -webkit-text-fill-color:currentColor!important;\n }\n}\n"+'\n</style>\n</head>',1))
    for cmd in ['view:clear','view:cache']:
        subprocess.run(['sudo','-u','user','php','artisan',cmd],check=True)
    compiled=[p for p in Path('storage/framework/views').glob('*.php') if str(view.resolve()) in p.read_text(errors='ignore')]
    if not compiled:raise RuntimeError('Compiled cart missing')
    for p in compiled:subprocess.run(['php','-l',str(p)],check=True)
    html=subprocess.run(['curl','-fsSL','--max-time','25','https://letstish.com/menu/B01/cart'],capture_output=True,text=True,check=True).stdout
    if 'id="tish-cart-total-match-v5083"' not in html:raise RuntimeError('Style missing')
    if hashlib.sha256(js.read_bytes()).hexdigest()!=digest:raise RuntimeError('Unexpected JavaScript change')
    print('HTTP OK: CART')
    print('SUCCESS: TISH CART TOTAL MATCH V5083')
    print('BACKUP:',backup)
    print('CSS ONLY; V5077 CART ACTIONS UNCHANGED')
except Exception:
    shutil.copy2(backup/view.name,view)
    subprocess.run(['sudo','-u','user','php','artisan','view:clear'],check=False)
    raise
