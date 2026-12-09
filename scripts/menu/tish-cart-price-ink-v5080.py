#!/usr/bin/env python3
from pathlib import Path
from datetime import datetime
import shutil, subprocess, hashlib, sys
view=Path('resources/views/customer-menu/cart/cart.blade.php')
js=Path('public/assets/js/customer-menu/tish-smart-cart-v5069.js')
if not view.is_file() or not js.is_file():sys.exit('Smart cart missing')
v=view.read_text()
if 'TISH-CART-DIRECT-REMOVE-V5077' not in js.read_text():sys.exit('V5077 required')
if 'id="tish-cart-price-ink-v5080"' in v:sys.exit('V5080 already installed')
if v.count('</head>')!=1:sys.exit('Compatibility guard: head')
digest=hashlib.sha256(js.read_bytes()).hexdigest()
backup=Path('/root/tish-menu-backups')/('cart-price-ink-v5080-'+datetime.now().strftime('%Y%m%d-%H%M%S'))
backup.mkdir(parents=True)
shutil.copy2(view,backup/view.name)
try:
    view.write_text(v.replace('</head>','<style id="tish-cart-price-ink-v5080">\n'+"\n/* V5080 — darker price ink, only in the cart. */\nhtml body.tish-cart-page.tish-cart-v5069 #cartItems#cartItems :is(.tc74-money,.tc69-mod-price,.tc69-subtotal),\nhtml body.tish-cart-page.tish-cart-v5069 .tc69-dock :is(#cartTotal,.tc69-line>strong){\n color:#86150f!important;\n /* Existing price nodes carry inline important color declarations. */\n -webkit-text-fill-color:#86150f!important;\n}\n@media(forced-colors:active){\n html body.tish-cart-page.tish-cart-v5069 #cartItems#cartItems :is(.tc74-money,.tc69-mod-price,.tc69-subtotal),\n html body.tish-cart-page.tish-cart-v5069 .tc69-dock :is(#cartTotal,.tc69-line>strong){\n  -webkit-text-fill-color:currentColor!important;\n }\n}\n"+'\n</style>\n</head>'))
    for cmd in ['view:clear','view:cache']:
        subprocess.run(['sudo','-u','user','php','artisan',cmd],check=True)
    compiled=[p for p in Path('storage/framework/views').glob('*.php') if str(view.resolve()) in p.read_text(errors='ignore')]
    if not compiled:raise RuntimeError('Compiled cart missing')
    for p in compiled:subprocess.run(['php','-l',str(p)],check=True)
    html=subprocess.run(['curl','-fsSL','--max-time','25','https://letstish.com/menu/B01/cart'],capture_output=True,text=True,check=True).stdout
    if 'id="tish-cart-price-ink-v5080"' not in html:raise RuntimeError('Style missing')
    if hashlib.sha256(js.read_bytes()).hexdigest()!=digest:raise RuntimeError('Unexpected JavaScript change')
    print('SUCCESS: TISH DARK PRICE INK V5080')
    print('BACKUP:',backup)
    print('CSS ONLY; ORIGINAL CART JS UNCHANGED')
except Exception:
    shutil.copy2(backup/view.name,view)
    subprocess.run(['sudo','-u','user','php','artisan','view:clear'],check=False)
    raise
