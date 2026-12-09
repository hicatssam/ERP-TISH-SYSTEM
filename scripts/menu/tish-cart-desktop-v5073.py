#!/usr/bin/env python3
from pathlib import Path
from datetime import datetime
import shutil, subprocess, re, sys
js=Path('public/assets/js/customer-menu/tish-smart-cart-v5069.js')
view=Path('resources/views/customer-menu/cart/cart.blade.php')
files=[js,view]
if not all(p.is_file() for p in files):sys.exit('Smart cart missing')
s=js.read_text()
v=view.read_text()
if 'TISH-CART-CONTROLS-V5072' not in s:sys.exit('Install V5072 first')
if 'TISH-CART-DESKTOP-V5073' in s:sys.exit('V5073 already installed')
a='details.insertBefore(countRow,breakdown);dock.append(details,totalRow);'
if s.count(a)!=1:sys.exit('Compatibility guard: summary')
s='// TISH-CART-DESKTOP-V5073\n'+s.replace(a,a+"\nif(window.matchMedia('(min-width:960px)').matches)details.open=true;")
if v.count('</head>')!=1:sys.exit('Compatibility guard: head')
v=v.replace('</head>','<style id="tish-cart-desktop-v5073">\n'+"\n/* TISH CART DESKTOP V5073 — desktop only, mobile dock unchanged. */\n@media(min-width:960px){\n html body.tish-cart-v5069.tish-cart-page .menu-area{\n   padding-bottom:calc(var(--tc69-nav,100px) + 36px)!important;\n }\n html body.tish-cart-v5069.tish-cart-page .menu-area > .shell:has(> .tc69-dock:not([hidden])){\n   display:grid!important;\n   grid-template-columns:minmax(0,1.75fr) minmax(300px,1fr)!important;\n   grid-template-rows:auto auto!important;\n   align-items:start!important;\n   justify-content:stretch!important;\n   gap:16px 26px!important;\n   width:min(1080px,calc(100% - 48px))!important;\n   max-width:1080px!important;\n   min-width:0!important;\n   margin-inline:auto!important;\n   box-sizing:border-box!important;\n   overflow:visible!important;\n }\n html body.tish-cart-v5069.tish-cart-page .shell > #cartItemsHeading{\n   grid-column:1/-1!important;grid-row:1!important;\n   width:100%!important;margin:0!important;padding:0 0 3px!important;\n }\n html body.tish-cart-v5069.tish-cart-page .shell > #cartItems#cartItems{\n   grid-column:1!important;grid-row:2!important;align-self:start!important;\n   width:100%!important;max-width:100%!important;min-width:0!important;margin:0!important;\n }\n html body.tish-cart-v5069.tish-cart-page #cartItems#cartItems .tc69-group{\n   display:flex!important;flex-direction:column!important;grid-template-columns:none!important;gap:10px!important;\n }\n html body.tish-cart-v5069.tish-cart-page #cartItems#cartItems .tc69-group-title{\n   font-size:18px!important;margin:8px 0 2px!important;\n }\n html body.tish-cart-v5069.tish-cart-page .shell > .tc69-dock:not([hidden]){\n   grid-column:2!important;grid-row:2!important;align-self:start!important;\n   position:sticky!important;top:20px!important;bottom:auto!important;left:auto!important;right:auto!important;\n   width:100%!important;max-width:100%!important;min-width:0!important;\n   height:auto!important;min-height:0!important;\n   max-height:calc(100dvh - var(--tc69-nav,100px) - 40px)!important;\n   transform:none!important;translate:none!important;\n   margin:8px 0 0!important;padding:16px!important;gap:13px!important;\n   z-index:5!important;box-sizing:border-box!important;\n   border-radius:8px!important;overflow-y:auto!important;\n   background:#f7e9d0 url('/assets/tish-paper/paper/background.webp') center/cover!important;\n   box-shadow:0 3px 10px #4d2f1718!important;\n }\n html body.tish-cart-v5069.tish-cart-page .tc69-dock .tc69-summary > summary{\n   font-size:17px!important;line-height:1.5!important;margin:0 0 8px!important;\n }\n html body.tish-cart-v5069.tish-cart-page .tc69-dock .tc69-line,\n html body.tish-cart-v5069.tish-cart-page .tc69-dock .summary-row{font-size:14px!important;padding:6px 0!important}\n html body.tish-cart-v5069.tish-cart-page .tc69-dock .cart-total{font-size:16px!important;padding-top:12px!important}\n html body.tish-cart-v5069.tish-cart-page .tc69-dock #cartTotal{font-size:29px!important}\n html body.tish-cart-v5069.tish-cart-page .tc69-dock .cart-note{font-size:12px!important;line-height:1.55!important;text-align:start!important}\n html body.tish-cart-v5069.tish-cart-page .tc69-dock #checkoutStart{min-height:48px!important;height:auto!important;padding:13px 10px!important;font-size:17px!important}\n}\n"+'\n</style>\n</head>')
v,n=re.subn(r'(tish-smart-cart-v5069\.js[^>]*?\?v=)\d+',r'\g<1>5073',v)
if n!=1:sys.exit('JS version anchor missing')
backup=Path('/root/tish-menu-backups')/('cart-desktop-v5073-'+datetime.now().strftime('%Y%m%d-%H%M%S'))
backup.mkdir(parents=True)
for p in files:shutil.copy2(p,backup/p.name)
try:
    js.write_text(s);view.write_text(v)
    subprocess.run(['node','--check',str(js)],check=True)
    for cmd in ['view:clear','view:cache']:subprocess.run(['sudo','-u','user','php','artisan',cmd],check=True)
    found=False
    for p in Path('storage/framework/views').glob('*.php'):
        if str(view.resolve()) in p.read_text(errors='ignore'):
            subprocess.run(['php','-l',str(p)],check=True);found=True
    if not found:raise RuntimeError('Compiled cart missing')
    result=subprocess.run(['curl','-fsSL','--max-time','25','https://letstish.com/menu/B01/cart'],capture_output=True,text=True,check=True)
    if 'tish-smart-cart-v5069.js?v=5073' not in result.stdout or 'id="tish-cart-desktop-v5073"' not in result.stdout:raise RuntimeError('New cart markup missing')
    print('HTTP OK: CART')
    print('SUCCESS: TISH DESKTOP CART V5073')
    print('BACKUP:',backup)
    print('MOBILE DOCK, PRICES, CART ENGINE AND CHECKOUT PRESERVED')
except Exception:
    for p in files:shutil.copy2(backup/p.name,p)
    subprocess.run(['sudo','-u','user','php','artisan','view:clear'],check=False)
    raise
