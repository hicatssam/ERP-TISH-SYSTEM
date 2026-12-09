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
if 'TISH-CART-GRID-V5076' in s:sys.exit('V5076 already installed')
# Insert after the older inline footer settings, so these take precedence.
a=" set(card.querySelector('.tc69-footer'),{display:'flex','flex-direction':'row','justify-content':'space-between','align-items':'center',padding:'6px 0 0'});"
old="const unit=make('div','tc69-unit');const amount=make('b','tc74-money',money(base));amount.dir='ltr';unit.append(document.createTextNode(tr('سعر القطعة: ','Unit price: ')),amount);copy.append(unit);"
if s.count(a)!=1 or s.count(old)!=1:sys.exit('Compatibility guard: cart layout')
s='// TISH-CART-GRID-V5076\n'+s.replace(a,a+'\n'+"\n // The remove control participates in the header grid, not an absolute overlay.\n const px=small?'68px':'82px';\n set(head,{'grid-template-columns':px+' minmax(0,1fr) 52px','grid-template-rows':'auto','align-items':'start','justify-items':'stretch','padding':'3px 3px 0','box-sizing':'border-box',gap:'8px'});\n set(thumb,{'align-self':'center'});\n set(copy,{'align-self':'center'});\n set(rm,{position:'static',inset:'auto',top:'auto',bottom:'auto',left:'auto',right:'auto','inset-inline-start':'auto','inset-inline-end':'auto','grid-area':'1 / 3 / 2 / 4','align-self':'start','justify-self':'center',margin:'4px 0 0',width:'44px',height:'44px','min-width':'44px','max-width':'44px','min-height':'44px','max-height':'44px',transform:'none',translate:'none'});\n set(unit,{display:'flex','flex-direction':'row','flex-wrap':'wrap','align-items':'baseline','justify-content':'flex-start',gap:'3px 6px',width:'100%','min-width':'0',margin:'0',padding:'0','font-size':'13px','line-height':'1.5'});\n set(unit?.querySelector('.tc76-unit-label'),{'font-size':'13px','font-weight':'600',color:'#60442d','white-space':'normal'});\n for(const amount of card.querySelectorAll('.tc74-money,.tc69-subtotal,.tc69-mod-price')){\n  set(amount,{'font-family':'Arial, sans-serif','font-size':amount.classList.contains('tc69-subtotal')?'20px':'14px','font-weight':'700','line-height':'1.5','letter-spacing':'0',direction:'ltr','unicode-bidi':'isolate','white-space':'nowrap','font-variant-numeric':'tabular-nums',margin:'0',padding:'0','text-align':'end'});\n }\n const footer=card.querySelector('.tc69-footer');\n set(footer,{display:'flex','align-items':'center','justify-content':'space-between',gap:'8px','min-height':'34px',padding:'8px 3px 0','box-sizing':'border-box'});\n").replace(old,"const unit=make('div','tc69-unit');const amount=make('b','tc74-money',money(base));amount.dir='ltr';const unitLabel=make('span','tc76-unit-label',tr('سعر القطعة:','Unit price:'));unit.append(unitLabel,amount);copy.append(unit);")
if v.count('</head>')!=1:sys.exit('Compatibility guard: head')
v=v.replace('</head>','<style id="tish-cart-grid-v5076">\n'+"\n/* TISH V5076 — grid-contained delete and consistent price typography. */\nhtml body.tish-cart-v5069 #cartItems#cartItems .tc74-remove{\n position:static!important;inset:auto!important;align-self:start!important;justify-self:center!important;\n grid-area:1/3/2/4!important;margin:4px 0 0!important;transform:none!important;\n}\nhtml body.tish-cart-v5069 #cartItems#cartItems .tc69-footer>span{\n line-height:1.5!important;font-size:13px!important;flex:1 1 auto!important;min-width:0!important;\n}\nhtml body.tish-cart-v5069 .tc69-dock #cartTotal,\nhtml body.tish-cart-v5069 .tc69-dock .tc69-line>strong{\n font-family:Arial,sans-serif!important;font-weight:700!important;font-variant-numeric:tabular-nums!important;\n direction:ltr!important;unicode-bidi:isolate!important;white-space:nowrap!important;line-height:1.5!important;letter-spacing:0!important;\n}\nhtml body.tish-cart-v5069 .tc69-dock .tc69-line>strong{font-size:14px!important}\n"+'\n</style>\n</head>')
v,n=re.subn(r'(tish-smart-cart-v5069\.js[^>]*?\?v=)\d+',r'\g<1>5076',v)
if n!=1:sys.exit('JS version anchor missing')
backup=Path('/root/tish-menu-backups')/('cart-grid-v5076-'+datetime.now().strftime('%Y%m%d-%H%M%S'))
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
    for marker in ['tish-smart-cart-v5069.js?v=5076','id="tish-cart-grid-v5076"']:
        if marker not in result.stdout:raise RuntimeError('Cart markup missing: '+marker)
    print('HTTP OK: CART')
    print('SUCCESS: TISH CART GRID V5076')
    print('BACKUP:',backup)
    print('DELETE IN NORMAL GRID; ORIGINAL CART AND PRICE CALCULATIONS PRESERVED')
except Exception:
    for p in files:shutil.copy2(backup/p.name,p)
    subprocess.run(['sudo','-u','user','php','artisan','view:clear'],check=False)
    raise
