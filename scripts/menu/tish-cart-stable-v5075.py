#!/usr/bin/env python3
from pathlib import Path
from datetime import datetime
import shutil, subprocess, re, sys
js=Path('public/assets/js/customer-menu/tish-smart-cart-v5069.js')
view=Path('resources/views/customer-menu/cart/cart.blade.php')
files=[js,view]
if not all(p.is_file() for p in files):sys.exit('Smart cart missing')
s=js.read_text();v=view.read_text()
if 'TISH-CART-PRICE-REMOVE-V5074' not in s:sys.exit('V5074 required')
if 'TISH-CART-STABLE-V5075' in s:sys.exit('V5075 already installed')
def replace_range(src,a,b,rep):
    if src.count(a)!=1 or src.count(b)!=1:sys.exit('Compatibility guard: '+a)
    i=src.index(a);j=src.index(b,i+len(a))
    return src[:i]+rep+src[j:]
s=replace_range(s,' if(last!==null&&next!==last&&!reduce())','\n last=next;measure();','')
s=replace_range(s,'function watch(){',"window.addEventListener('resize',measure","\n// Render once after the authoritative cart renderer finishes. No DOM observer,\n// no detached animated copies containing cart action attributes.\nlet renderRevision=0;\nfunction repaint(){\n if(failed)return;\n renderRevision++;\n try{paint();}catch(e){restore(e);}\n}\ndocument.body.classList.add('tish-cart-v5069');\nconst pin=document.getElementById('pwaInstallBtn');\nif(pin){pin.hidden=true;pin.style.setProperty('display','none','important');pin.setAttribute('aria-hidden','true');pin.tabIndex=-1;}\ndocument.addEventListener('tish:cart-rendered-v5075',repaint);\ndocument.addEventListener('customer-menu:cart-changed',()=>{\n const revision=renderRevision;\n queueMicrotask(()=>{\n   if(failed||revision!==renderRevision)return;\n   if(typeof window.renderCart==='function')window.renderCart();\n });\n});\nrepaint();\nif(failed)return;\n")
# Keep original calculations and event handlers. Signal after their synchronous render.
a="document.getElementById('checkoutStart').disabled = !rows.length;"
if v.count(a)!=1:sys.exit('Compatibility guard: original render completion anchor')
v=v.replace(a,a+"\n    document.dispatchEvent(new CustomEvent('tish:cart-rendered-v5075'));")
# Leave the original delete button in place; nudge it inwards using its actual inline settings.
a="set(rm,{position:'absolute',top:'0',left:en?'auto':'0',right:en?'0':'auto',bottom:'auto',width:'44px'"
if s.count(a)!=1:sys.exit('Compatibility guard: remove control')
s=s.replace(a,a.replace("top:'0',left:en?'auto':'0',right:en?'0':'auto'","top:'4px',left:en?'auto':'3px',right:en?'3px':'auto'"))
s='// TISH-CART-STABLE-V5075\n'+s
if v.count('</head>')!=1:sys.exit('Compatibility guard: head')
v=v.replace('</head>','<style id="tish-cart-stable-v5075">\n'+"\n/* TISH CART STABLE ACTIONS V5075 */\nhtml body.tish-cart-v5069 #cartItems#cartItems .tc74-remove{\n top:4px!important;inset-inline-end:3px!important;\n}\nhtml body.tish-cart-v5069 #cartItems#cartItems .tc69-qty button,\nhtml body.tish-cart-v5069 #cartItems#cartItems .tc74-remove{\n animation:none!important;transition:none!important;touch-action:manipulation!important;pointer-events:auto!important;\n}\nhtml body.tish-cart-v5069 #cartItems#cartItems .tc69-qty button:disabled,\nhtml body.tish-cart-v5069 #cartItems#cartItems .tc74-remove:disabled{pointer-events:none!important;opacity:.45!important}\nhtml body.tish-cart-v5069 #cartItems#cartItems .tc69-subtotal,\nhtml body.tish-cart-v5069 #cartItems#cartItems .tc69-mod-price,\nhtml body.tish-cart-v5069 #cartItems#cartItems .tc74-money,\nhtml body.tish-cart-v5069 .tc69-dock #cartTotal{\n direction:ltr!important;unicode-bidi:isolate!important;white-space:nowrap!important;\n line-height:1.35!important;animation:none!important;transition:none!important;transform:none!important;\n font-variant-numeric:tabular-nums!important;\n}\nhtml body.tish-cart-v5069 #cartItems#cartItems .tc69-footer{\n align-items:center!important;min-height:32px!important;overflow:visible!important;\n}\nhtml body.tish-cart-v5069 .tc69-dock .cart-total{align-items:center!important;min-height:36px!important}\nhtml body.tish-cart-v5069 #cartItems#cartItems .tc69-copy{min-width:0!important;overflow:visible!important}\n"+'\n</style>\n</head>')
v,n=re.subn(r'(tish-smart-cart-v5069\.js[^>]*?\?v=)\d+',r'\g<1>5075',v)
if n!=1:sys.exit('JS version anchor missing')
backup=Path('/root/tish-menu-backups')/('cart-stable-v5075-'+datetime.now().strftime('%Y%m%d-%H%M%S'))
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
    for marker in ['tish-smart-cart-v5069.js?v=5075','id="tish-cart-stable-v5075"','tish:cart-rendered-v5075']:
        if marker not in result.stdout:raise RuntimeError('Cart markup missing: '+marker)
    print('HTTP OK: CART')
    print('SUCCESS: TISH CART STABLE ACTIONS V5075')
    print('BACKUP:',backup)
    print('SINGLE RENDER COMPLETION HOOK; ORIGINAL CART HANDLERS PRESERVED')
except Exception:
    for p in files:shutil.copy2(backup/p.name,p)
    subprocess.run(['sudo','-u','user','php','artisan','view:clear'],check=False)
    raise
