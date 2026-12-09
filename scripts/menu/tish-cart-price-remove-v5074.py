#!/usr/bin/env python3
from pathlib import Path
from datetime import datetime
import shutil, subprocess, re, sys
js=Path('public/assets/js/customer-menu/tish-smart-cart-v5069.js')
view=Path('resources/views/customer-menu/cart/cart.blade.php')
files=[js,view]
if not all(p.is_file() for p in files):sys.exit('Smart cart missing')
s=js.read_text();v=view.read_text()
if 'TISH-CART-CONTROLS-V5072' not in s:sys.exit('Install V5072 first')
if 'TISH-CART-PRICE-REMOVE-V5074' in s:sys.exit('V5074 already installed')
a=" set(card.querySelector('.tc69-footer'),"
old="copy.append(make('div','tc69-unit',tr('سعر القطعة الأساسي: ','Base unit price: ')+money(base)));"
if s.count(a)!=1 or s.count(old)!=1:sys.exit('Compatibility guard: cart layout or price')
s='// TISH-CART-PRICE-REMOVE-V5074\n'+s.replace(a,"\n const deleteIcon=rm.querySelector('i');\n rm.classList.add('tc74-remove');\n set(rm,{position:'absolute',top:'0',left:en?'auto':'0',right:en?'0':'auto',bottom:'auto',width:'44px',height:'44px','min-width':'44px','min-height':'44px','max-width':'44px','max-height':'44px',display:'inline-flex','align-items':'center','justify-content':'center',background:'#ad190f',color:'#fff4df','border-radius':'50%',border:'0','box-shadow':'none',padding:'0',margin:'0','clip-path':'none',mask:'none',transform:'none',opacity:'1',visibility:'visible','z-index':'5'});\n if(deleteIcon)set(deleteIcon,{color:'#fff4df','font-size':'19px','line-height':'1',margin:'0',padding:'0',opacity:'1',visibility:'visible'});\n set(head,{'grid-template-columns':size+' minmax(0,1fr) 44px'});\n const unit=card.querySelector('.tc69-unit');\n set(unit,{'font-size':'14px','line-height':'1.45',color:'#60442d','font-weight':'600','text-align':'start','white-space':'normal'});\n const unitAmount=unit?.querySelector('.tc74-money');\n set(unitAmount,{display:'inline-block',direction:'ltr','unicode-bidi':'isolate','white-space':'nowrap',color:'#ad190f','font-weight':'800'});\n for(const price of card.querySelectorAll('.tc69-mod-price,.tc69-subtotal')){\n   set(price,{display:'inline-block',direction:'ltr','unicode-bidi':'isolate','white-space':'nowrap','font-size':price.classList.contains('tc69-subtotal')?'22px':'14px','font-weight':'900','line-height':'1.25',color:'#ad190f','flex':'0 0 auto','font-variant-numeric':'tabular-nums'});\n }\n for(const price of card.querySelectorAll('.tc69-mod-copy small'))set(price,{'font-size':'12px','line-height':'1.35',color:'#60442d',direction:'ltr','unicode-bidi':'isolate','white-space':'normal'});\n"+'\n'+a).replace(old,"const unit=make('div','tc69-unit');const amount=make('b','tc74-money',money(base));amount.dir='ltr';unit.append(document.createTextNode(tr('سعر القطعة: ','Unit price: ')),amount);copy.append(unit);")
if v.count('</head>')!=1:sys.exit('Compatibility guard: head')
v=v.replace('</head>','<style id="tish-cart-price-remove-v5074">\n'+"\n/* TISH CART PRICE AND REMOVE V5074 */\nhtml body.tish-cart-v5069 #cartItems#cartItems .tc74-remove::before,\nhtml body.tish-cart-v5069 #cartItems#cartItems .tc74-remove::after{content:none!important;display:none!important}\nhtml body.tish-cart-v5069 #cartItems#cartItems .tc74-remove:focus-visible{outline:2px solid #40291b!important;outline-offset:3px!important}\nhtml body.tish-cart-v5069 #cartItems#cartItems .tc74-remove:active{filter:brightness(.9)}\nhtml body.tish-cart-v5069 #cartItems#cartItems .tc69-footer>span{font-size:13px!important;color:#60442d!important;font-weight:700!important}\nhtml body.tish-cart-v5069 #cartItems#cartItems .tc69-mod-copy{min-width:0!important}\nhtml body.tish-cart-v5069 .tc69-dock #cartTotal{direction:ltr!important;unicode-bidi:isolate!important;white-space:nowrap!important;font-variant-numeric:tabular-nums!important}\n"+'\n</style>\n</head>')
v,n=re.subn(r'(tish-smart-cart-v5069\.js[^>]*?\?v=)\d+',r'\g<1>5074',v)
if n!=1:sys.exit('JS version anchor missing')
backup=Path('/root/tish-menu-backups')/('cart-price-remove-v5074-'+datetime.now().strftime('%Y%m%d-%H%M%S'))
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
    if 'tish-smart-cart-v5069.js?v=5074' not in result.stdout or 'id="tish-cart-price-remove-v5074"' not in result.stdout:raise RuntimeError('Updated markup missing')
    print('HTTP OK: CART')
    print('SUCCESS: TISH CART PRICE & REMOVE V5074')
    print('BACKUP:',backup)
    print('ORIGINAL REMOVE HANDLER, PRICE CALCULATION AND CHECKOUT PRESERVED')
except Exception:
    for p in files:shutil.copy2(backup/p.name,p)
    subprocess.run(['sudo','-u','user','php','artisan','view:clear'],check=False)
    raise
