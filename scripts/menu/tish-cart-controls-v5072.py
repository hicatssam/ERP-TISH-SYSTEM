#!/usr/bin/env python3
from pathlib import Path
from datetime import datetime
import shutil, subprocess, re, sys
js=Path('public/assets/js/customer-menu/tish-smart-cart-v5069.js')
view=Path('resources/views/customer-menu/cart/cart.blade.php')
files=[js,view]
if not all(p.is_file() for p in files):sys.exit('V5071 missing')
s=js.read_text()
if 'TISH-CART-COMPACT-V5071' not in s:sys.exit('Install V5071 first')
if 'TISH-CART-CONTROLS-V5072' in s:sys.exit('V5072 already installed')
a=" set(card.querySelector('.tc69-footer'),"
b="observer=new MutationObserver(schedule);"
if s.count(a)!=1 or s.count(b)!=1:sys.exit('Compatibility guard: controls')
s='// TISH-CART-CONTROLS-V5072\n'+s.replace(a,"\n const controls=card.querySelector('.tc69-qty');\n for(const [attr,label,background,color] of [['data-inc','+','#ad190f','#fff7e7'],['data-dec','−','#dfc7a1','#ad190f']]){\n   const btn=controls?.querySelector('['+attr+']');if(!btn)continue;\n   btn.classList.add('tc72-quantity-button');btn.textContent=label;\n   set(btn,{display:'inline-flex','align-items':'center','justify-content':'center',position:'relative',inset:'auto',width:'40px',height:'40px','min-width':'40px','min-height':'40px','max-width':'40px','max-height':'40px',flex:'0 0 40px',padding:'0',margin:'0',background:background,color:color,border:'0','border-radius':'50%','box-shadow':'none','font-size':'23px','font-weight':'900','line-height':'1','text-indent':'0','text-shadow':'none',opacity:'1',visibility:'visible',overflow:'visible','clip-path':'none',mask:'none',transform:'none'});\n }\n set(controls?.querySelector('b'),{display:'inline-flex','align-items':'center','justify-content':'center',width:'23px','min-width':'23px',height:'40px',flex:'0 0 23px',background:'none',border:'0','font-size':'17px','font-weight':'900',color:'#40291b',margin:'0',padding:'0'});\n"+'\n'+a).replace(b,"\nconst pin=document.getElementById('pwaInstallBtn');\nif(pin){pin.hidden=true;pin.style.setProperty('display','none','important');pin.setAttribute('aria-hidden','true');pin.tabIndex=-1;}\n"+'\n'+b)
v=view.read_text()
if v.count('</head>')!=1:sys.exit('Compatibility guard: head')
v=v.replace('</head>','<style id="tish-cart-controls-v5072">\n'+"\n/* V5072: actual button backgrounds, independent of legacy paper pseudos */\nhtml body.tish-cart-page #pwaInstallBtn,\nhtml body.tish-cart-page .pwa-install-btn,\nhtml body.tish-cart-page .tish-paper-pin-control{display:none!important;visibility:hidden!important;pointer-events:none!important}\nhtml body.tish-cart-page #cartItems#cartItems .tc72-quantity-button::before,\nhtml body.tish-cart-page #cartItems#cartItems .tc72-quantity-button::after{content:none!important;display:none!important}\nhtml body.tish-cart-page #cartItems#cartItems .tc72-quantity-button:disabled{opacity:.45!important;cursor:not-allowed!important}\nhtml body.tish-cart-page #cartItems#cartItems .tc72-quantity-button:focus-visible{outline:2px solid #48301e!important;outline-offset:3px!important}\nhtml body.tish-cart-page #cartItems#cartItems .tc72-quantity-button:active:not(:disabled){filter:brightness(.92)!important}\n"+'\n</style>\n</head>')
v,n=re.subn(r'(tish-smart-cart-v5069\.js[^>]*?\?v=)\d+',r'\g<1>5072',v)
if n!=1:sys.exit('JS version anchor missing')
backup=Path('/root/tish-menu-backups')/('cart-controls-v5072-'+datetime.now().strftime('%Y%m%d-%H%M%S'))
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
    if 'tish-smart-cart-v5069.js?v=5072' not in result.stdout or 'id="tish-cart-controls-v5072"' not in result.stdout:raise RuntimeError('Updated cart markup missing')
    print('HTTP OK: CART')
    print('SUCCESS: TISH CART CONTROLS V5072')
    print('BACKUP:',backup)
    print('ORIGINAL QUANTITY HANDLERS AND CHECKOUT PRESERVED')
except Exception:
    for p in files:shutil.copy2(backup/p.name,p)
    subprocess.run(['sudo','-u','user','php','artisan','view:clear'],check=False)
    raise
