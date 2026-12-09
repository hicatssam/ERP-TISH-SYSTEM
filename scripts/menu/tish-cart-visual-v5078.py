#!/usr/bin/env python3
from pathlib import Path
from datetime import datetime
import shutil, subprocess, sys, hashlib
view=Path('resources/views/customer-menu/cart/cart.blade.php')
js=Path('public/assets/js/customer-menu/tish-smart-cart-v5069.js')
if not view.is_file() or not js.is_file():sys.exit('Smart cart missing')
v=view.read_text()
if 'TISH-CART-DIRECT-REMOVE-V5077' not in js.read_text():sys.exit('V5077 required')
if 'id="tish-cart-visual-v5078"' in v:sys.exit('V5078 already installed')
if v.count('</head>')!=1:sys.exit('Compatibility guard: head')
# No JavaScript edits. Do not change action attributes, data or price formatting logic.
digest=hashlib.sha256(js.read_bytes()).hexdigest()
v=v.replace('</head>','<style id="tish-cart-visual-v5078">\n'+"\n/* V5078 — visual refinement only. Existing controls and handlers untouched. */\nhtml body.tish-cart-v5069 #cartItems#cartItems .tc69-group-title{\n text-align:start!important;font-weight:800!important;line-height:1.5!important;\n padding-inline:3px!important;margin-block:6px 2px!important;color:#40291b!important;\n}\nhtml body.tish-cart-v5069 #cartItems#cartItems .tc71-card{\n border:1px solid #cbb18a80!important;border-radius:8px!important;\n box-shadow:0 2px 5px #4d2f1712!important;\n}\nhtml body.tish-cart-v5069 #cartItems#cartItems .tc69-copy{\n text-align:start!important;\n}\nhtml body.tish-cart-v5069 #cartItems#cartItems .tc69-footer > span{\n text-align:start!important;justify-self:start!important;align-self:center!important;\n display:block!important;line-height:1.5!important;font-size:13px!important;\n color:#60442d!important;font-weight:700!important;\n}\nhtml body.tish-cart-v5069 #cartItems#cartItems .tc69-footer{\n border-top:1px dashed #cdb38b!important;\n}\nhtml body.tish-cart-v5069 #cartItems#cartItems .tc69-ingredients,\nhtml body.tish-cart-v5069 #cartItems#cartItems .tc69-ingredients summary{\n text-align:start!important;font-size:12px!important;line-height:1.5!important;\n}\nhtml body.tish-cart-v5069 #cartItems#cartItems .tc69-mods{\n border:1px solid #d5bc9566!important;background:#e9d5b43d!important;\n border-radius:5px!important;\n}\nhtml body.tish-cart-v5069 #cartItems#cartItems .tc69-mod-heading{\n font-size:12px!important;line-height:1.5!important;text-align:start!important;\n}\nhtml body.tish-cart-v5069 #cartItems#cartItems .tc69-mod-price{\n text-align:end!important;\n}\nhtml body.tish-cart-v5069 #cartItems#cartItems .tc74-remove{\n background-image:url('/assets/tish-paper/paper/product-disc.webp')!important;\n background-size:100% 100%!important;background-repeat:no-repeat!important;\n background-position:center!important;background-blend-mode:multiply!important;\n}\nhtml body.tish-cart-v5069 #cartItems#cartItems .tc74-remove:focus-visible{\n outline:2px solid #40291b!important;outline-offset:3px!important;\n}\nhtml body.tish-cart-v5069 .tc69-dock .tc69-summary > summary{\n color:#40291b!important;text-align:start!important;\n}\nhtml body.tish-cart-v5069 .tc69-dock .tc69-line > span,\nhtml body.tish-cart-v5069 .tc69-dock .summary-row > span:first-child,\nhtml body.tish-cart-v5069 .tc69-dock .cart-total > strong:first-child{\n text-align:start!important;color:#60442d!important;\n}\nhtml body.tish-cart-v5069 .tc69-dock .tc69-line > strong,\nhtml body.tish-cart-v5069 .tc69-dock #cartTotal{\n text-align:end!important;color:#ad190f!important;\n}\nhtml body.tish-cart-v5069 .tc69-dock .cart-note{\n text-align:start!important;line-height:1.55!important;\n}\n@media(min-width:960px){\n html body.tish-cart-v5069 .tc69-dock{\n   border-radius:8px!important;box-shadow:0 3px 9px #4d2f1717!important;\n }\n html body.tish-cart-v5069 .tc69-dock .tc69-summary{\n   padding-bottom:8px!important;border-bottom:1px dashed #cdb38b!important;\n }\n html body.tish-cart-v5069 .tc69-dock .cart-total{border-top:0!important}\n}\n@media(max-width:959px){\n html body.tish-cart-v5069 .tc69-dock .tc69-summary > summary{font-size:12px!important}\n}\n"+'\n</style>\n</head>')
backup=Path('/root/tish-menu-backups')/('cart-visual-v5078-'+datetime.now().strftime('%Y%m%d-%H%M%S'))
backup.mkdir(parents=True)
shutil.copy2(view,backup/view.name)
try:
    view.write_text(v)
    for cmd in ['view:clear','view:cache']:subprocess.run(['sudo','-u','user','php','artisan',cmd],check=True)
    found=False
    for p in Path('storage/framework/views').glob('*.php'):
        if str(view.resolve()) in p.read_text(errors='ignore'):
            subprocess.run(['php','-l',str(p)],check=True);found=True
    if not found:raise RuntimeError('Compiled cart missing')
    result=subprocess.run(['curl','-fsSL','--max-time','25','https://letstish.com/menu/B01/cart'],capture_output=True,text=True,check=True)
    if 'id="tish-cart-visual-v5078"' not in result.stdout or 'tish-smart-cart-v5069.js?v=5077' not in result.stdout:raise RuntimeError('Cart markup or JS version mismatch')
    if hashlib.sha256(js.read_bytes()).hexdigest()!=digest:raise RuntimeError('Unexpected JavaScript change')
    print('HTTP OK: CART')
    print('SUCCESS: TISH CART VISUAL V5078')
    print('BACKUP:',backup)
    print('JAVASCRIPT SHA256 UNCHANGED:',digest)
    print('CSS ONLY; DELETE, QUANTITY, STOCK, PRICES AND CHECKOUT UNCHANGED')
except Exception:
    shutil.copy2(backup/view.name,view)
    subprocess.run(['sudo','-u','user','php','artisan','view:clear'],check=False)
    raise
