#!/usr/bin/env python3
from pathlib import Path
from datetime import datetime
import shutil,subprocess,re,sys
js=Path('public/assets/js/customer-menu/tish-smart-cart-v5069.js')
view=Path('resources/views/customer-menu/cart/cart.blade.php')
files=[js,view]
if not all(p.is_file() for p in files):sys.exit('Smart cart missing')
s=js.read_text();v=view.read_text()
if 'TISH-CART-PRICE-REMOVE-V5074' not in s:sys.exit('V5074 required')
if 'TISH-CART-DIRECT-REMOVE-V5077' in s:sys.exit('V5077 already installed')
a='function isolateCard(card){'
b='function decorate(card,x){'
if s.count(a)!=1 or s.count(b)!=1:sys.exit('Compatibility guard: layout')
# Preserve original fallback renderer. Only decorated buttons get an independent action.
i=s.index(a);j=s.index(b,i);layout=s[i:j];close=layout.rfind('}')
if close<0:sys.exit('Compatibility guard: layout end')
s=s[:i]+"\nfunction bindRemoveV5077(btn,key){\n key=String(key);\n btn.dataset.tishCartRemove=key;\n btn.removeAttribute('data-remove');\n btn.type='button';\n btn.disabled=false;\n btn.removeAttribute('aria-disabled');\n btn.onclick=function(e){\n   e.preventDefault();e.stopImmediatePropagation();\n   if(btn.disabled)return;\n   if(!CM.cartRows().some(row=>String(row.key)===key))return;\n   btn.disabled=true;\n   try{\n     CM.removeFromCart(key);\n     if(CM.cartRows().some(row=>String(row.key)===key))throw Error('Cart item was not removed');\n     if(typeof renderCart==='function')renderCart();\n     else if(typeof window.renderCart==='function')window.renderCart();\n     else throw Error('Cart renderer not found');\n   }catch(error){\n     console.error('TISH remove failed',error);\n     if(!CM.cartRows().some(row=>String(row.key)===key)){\n       window.location.reload();\n     }else{\n       btn.disabled=false;\n       CM.toast?.(tr('تعذر حذف الصنف، حاول مرة أخرى','Could not remove item. Please try again.'));\n     }\n   }\n };\n}\n"+'\n'+layout[:close]+"\n const removeKey=rm.dataset.tishCartRemove??rm.dataset.remove;\n if(removeKey!==undefined){\n   set(head,{'grid-template-columns':size+' minmax(0,1fr) 52px'});\n   set(rm,{position:'static',inset:'auto',top:'auto',bottom:'auto',left:'auto',right:'auto','inset-inline-start':'auto','inset-inline-end':'auto','grid-area':'1 / 3 / 2 / 4','align-self':'start','justify-self':'center',margin:'4px 0 0',width:'44px',height:'44px','min-width':'44px','max-width':'44px','min-height':'44px','max-height':'44px','pointer-events':'auto','touch-action':'manipulation','z-index':'5',transform:'none',translate:'none'});\n   bindRemoveV5077(rm,removeKey);\n }\n"+'\n'+layout[close:]+s[j:]
if s.count("querySelector('[data-remove]')")<3:sys.exit('Compatibility guard: remove selectors')
s=s.replace("querySelector('[data-remove]')","querySelector('[data-remove],[data-tish-cart-remove]')")
s='// TISH-CART-DIRECT-REMOVE-V5077\n'+s
if v.count('</head>')!=1:sys.exit('Compatibility guard: head')
v=v.replace('</head>','<style id="tish-cart-direct-remove-v5077">\n'+"\n/* TISH DIRECT REMOVE V5077 */\nhtml body.tish-cart-v5069 #cartItems#cartItems .tc69-head{isolation:isolate!important}\nhtml body.tish-cart-v5069 #cartItems#cartItems .cart-row::before,\nhtml body.tish-cart-v5069 #cartItems#cartItems .cart-row::after,\nhtml body.tish-cart-v5069 #cartItems#cartItems .tc69-head::before,\nhtml body.tish-cart-v5069 #cartItems#cartItems .tc69-head::after{pointer-events:none!important}\nhtml body.tish-cart-v5069 #cartItems#cartItems button[data-tish-cart-remove]{\n position:static!important;inset:auto!important;grid-area:1/3/2/4!important;\n align-self:start!important;justify-self:center!important;\n pointer-events:auto!important;touch-action:manipulation!important;cursor:pointer!important;\n animation:none!important;transition:none!important;transform:none!important;\n}\nhtml body.tish-cart-v5069 #cartItems#cartItems button[data-tish-cart-remove]::before,\nhtml body.tish-cart-v5069 #cartItems#cartItems button[data-tish-cart-remove]::after{display:none!important;content:none!important}\nhtml body.tish-cart-v5069 #cartItems#cartItems button[data-tish-cart-remove] *{pointer-events:none!important}\nhtml body.tish-cart-v5069 #cartItems#cartItems button[data-tish-cart-remove]:disabled{opacity:.5!important;cursor:wait!important}\n"+'\n</style>\n</head>')
v,n=re.subn(r'(tish-smart-cart-v5069\.js[^>]*?\?v=)\d+',r'\g<1>5077',v)
if n!=1:sys.exit('JS version anchor missing')
backup=Path('/root/tish-menu-backups')/('cart-direct-remove-v5077-'+datetime.now().strftime('%Y%m%d-%H%M%S'))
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
    for marker in ['tish-smart-cart-v5069.js?v=5077','id="tish-cart-direct-remove-v5077"']:
        if marker not in result.stdout:raise RuntimeError('Cart markup missing: '+marker)
    print('HTTP OK: CART')
    print('SUCCESS: TISH DIRECT REMOVE V5077')
    print('BACKUP:',backup)
    print('DIRECT REMOVE ONLY; ORIGINAL STOCK AND CHECKOUT VALIDATION PRESERVED')
except Exception:
    for p in files:shutil.copy2(backup/p.name,p)
    subprocess.run(['sudo','-u','user','php','artisan','view:clear'],check=False)
    raise
