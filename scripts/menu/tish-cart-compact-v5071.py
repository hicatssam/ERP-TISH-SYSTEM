#!/usr/bin/env python3
from pathlib import Path
from datetime import datetime
import shutil, subprocess, re, sys
js=Path('public/assets/js/customer-menu/tish-smart-cart-v5069.js')
css=Path('public/assets/css/customer-menu/tish-smart-cart-v5069.css')
view=Path('resources/views/customer-menu/cart/cart.blade.php')
files=[js,css,view]
if not all(p.is_file() for p in files):sys.exit('V5070 missing')
s=js.read_text()
if 'TISH-CART-LAYOUT-V5070' not in s:sys.exit('Install V5070 first')
if 'TISH-CART-COMPACT-V5071' in s:sys.exit('V5071 already installed')
a='function isolateCard(card){'
b='function decorate(card,x){'
if s.count(a)!=1 or s.count(b)!=1:sys.exit('Compatibility guard: layout')
i=s.index(a);j=s.index(b,i)
s=s[:i]+"function isolateCard(card){\n const set=(node,values)=>{if(node)for(const [k,v] of Object.entries(values))node.style.setProperty(k,v,'important');};\n card.classList.add('tc70-card','tc71-card');\n set(card,{display:'flex','flex-direction':'column','flex-wrap':'nowrap','grid-template':'none','align-items':'stretch','justify-content':'flex-start',width:'100%','min-width':'0','max-width':'100%',height:'auto','min-height':'0','max-height':'none',position:'relative',padding:'12px',gap:'7px'});\n for(const child of card.querySelectorAll(':scope > div'))set(child,{'grid-area':'auto',width:'100%','max-width':'100%','min-width':'0','flex':'0 0 auto','align-self':'stretch',position:'relative',inset:'auto',transform:'none',margin:'0',height:'auto','min-height':'0'});\n const head=card.querySelector('.tc69-head'),copy=card.querySelector('.tc69-copy'),thumb=card.querySelector('.tc69-thumb'),rm=card.querySelector('[data-remove]');\n if(!head||!copy||!thumb||!rm)return;\n if(rm.parentElement!==head)head.append(rm);\n const small=window.innerWidth<360,size=small?'68px':'82px';\n set(head,{display:'grid','grid-template-columns':size+' minmax(0,1fr) 32px','grid-template-rows':'auto','align-items':'center',gap:'7px'});\n set(thumb,{'grid-area':'1/1/2/2',width:size,height:size,'min-width':size,'max-width':size,margin:'0'});\n set(copy,{'grid-area':'1/2/2/3',width:'100%','min-width':'0','max-width':'100%',display:'flex','flex-direction':'column','align-items':'stretch',position:'relative',inset:'auto',transform:'none',gap:'3px'});\n set(card.querySelector('.tc69-name'),{width:'100%','min-width':'0','max-width':'none','writing-mode':'horizontal-tb','white-space':'normal','word-break':'normal','overflow-wrap':'break-word','font-size':'17px','line-height':'1.35','text-align':'start'});\n set(rm,{position:'absolute',top:'0',left:en?'auto':'0',right:en?'0':'auto',bottom:'auto','grid-area':'auto',display:'grid','place-items':'center',width:'32px',height:'32px','min-width':'32px','min-height':'32px',margin:'0','z-index':'5',background:'transparent',color:'#ad190f'});\n const qty=card.querySelector('.tc69-qty');\n set(qty,{display:'flex','flex-direction':'row','justify-content':'flex-start','align-items':'center',width:'auto','align-self':'flex-start',background:'none',border:'0','box-shadow':'none',padding:'0',margin:'3px 0 0',gap:'7px'});\n set(card.querySelector('.tc69-footer'),{display:'flex','flex-direction':'row','justify-content':'space-between','align-items':'center',padding:'6px 0 0'});\n}\n"+'\n'+s[j:]
a='dock.append(details,countRow,totalRow);'
if s.count(a)!=1:sys.exit('Compatibility guard: summary')
s=s.replace(a,'details.insertBefore(countRow,breakdown);dock.append(details,totalRow);')
s='// TISH-CART-COMPACT-V5071\n'+s
v,n=re.subn(r'(tish-smart-cart-v5069\.(?:css|js)[^>]*?\?v=)\d+',r'\g<1>5071',view.read_text())
if n!=2:sys.exit('Asset version anchors missing')
backup=Path('/root/tish-menu-backups')/('cart-compact-v5071-'+datetime.now().strftime('%Y%m%d-%H%M%S'))
backup.mkdir(parents=True)
for p in files:shutil.copy2(p,backup/p.name)
try:
    js.write_text(s);css.write_text(css.read_text()+'\n'+"\n/* TISH CART COMPACT V5071 */\nhtml body.tish-cart-v5069 #cartItems#cartItems .tc71-card{border:1px solid #d4b99155!important;border-radius:5px!important;background:#f7ead2 url('/assets/tish-paper/paper/background.webp') center/cover!important;box-shadow:0 2px 4px #4d2f1714!important}\nhtml body.tish-cart-v5069 #cartItems#cartItems .tc71-card .tc69-qty::before,\nhtml body.tish-cart-v5069 #cartItems#cartItems .tc71-card .tc69-qty::after{content:none!important;display:none!important}\nhtml body.tish-cart-v5069 #cartItems#cartItems .tc71-card .tc69-qty button{width:36px!important;height:36px!important;min-width:36px!important;min-height:36px!important;border:0!important;background:transparent!important;box-shadow:none!important;clip-path:none!important}\nhtml body.tish-cart-v5069 #cartItems#cartItems .tc71-card .tc69-qty button::before{border-radius:50%!important;clip-path:none!important;background:#b9140b url('/assets/tish-paper/paper/product-disc.webp') center/100% 100% no-repeat!important;background-blend-mode:multiply!important;mask:url('/assets/tish-paper/paper/product-disc.webp') center/100% 100% no-repeat!important}\nhtml body.tish-cart-v5069 #cartItems#cartItems .tc71-card .tc69-qty button[data-dec]::before{background:#dfc7a1!important}\nhtml body.tish-cart-v5069 #cartItems#cartItems .tc71-card .tc69-unit{font-size:12px!important;color:#74563b!important;line-height:1.35!important;text-align:start!important}\nhtml body.tish-cart-v5069 #cartItems#cartItems .tc71-card .tc69-mods{padding:7px 9px!important;gap:3px!important}\nhtml body.tish-cart-v5069 #cartItems#cartItems .tc71-card .tc69-mod-row{grid-template-columns:34px minmax(0,1fr) auto!important;gap:8px!important;text-align:start!important}\nhtml body.tish-cart-v5069 #cartItems#cartItems .tc71-card .tc69-mod-copy{align-items:flex-start!important;text-align:start!important;font-size:13px!important}\nhtml body.tish-cart-v5069 #cartItems#cartItems .tc71-card .tc69-mod-art{width:34px!important;height:34px!important}\nhtml body.tish-cart-v5069 #cartItems#cartItems .tc71-card .tc69-ingredients{text-align:start!important;margin:0!important;padding:4px 1px!important}\nhtml body.tish-cart-v5069 #cartItems#cartItems .tc71-card .tc69-footer{font-size:12px!important}\nhtml body.tish-cart-v5069 #cartItems#cartItems .tc71-card .tc69-subtotal{font-size:20px!important}\nhtml body.tish-cart-v5069 .tc69-dock{gap:4px!important;padding:8px 12px!important}\nhtml body.tish-cart-v5069 .tc69-dock .tc69-summary>summary{font-size:12px!important;padding:3px 0!important}\nhtml body.tish-cart-v5069 .tc69-dock .tc69-summary .summary-row{padding:5px 0!important}\nhtml body.tish-cart-v5069 .tc69-dock .cart-note{font-size:10px!important;line-height:1.35!important}\nhtml body.tish-cart-v5069 .tc69-dock #checkoutStart{min-height:46px!important;font-size:16px!important}\nhtml body.tish-cart-v5069 #pwaInstallBtn{display:none!important}\n@media(max-width:759px){html body.tish-cart-v5069 .tc69-dock{max-height:45dvh!important}}\n");view.write_text(v)
    subprocess.run(['node','--check',str(js)],check=True)
    for cmd in ['view:clear','view:cache']:subprocess.run(['sudo','-u','user','php','artisan',cmd],check=True)
    found=False
    for p in Path('storage/framework/views').glob('*.php'):
        if str(view.resolve()) in p.read_text(errors='ignore'):
            subprocess.run(['php','-l',str(p)],check=True);found=True
    if not found:raise RuntimeError('Compiled cart missing')
    result=subprocess.run(['curl','-fsSL','--max-time','25','https://letstish.com/menu/B01/cart'],capture_output=True,text=True,check=True)
    if 'tish-smart-cart-v5069.js?v=5071' not in result.stdout:raise RuntimeError('New asset version missing')
    print('HTTP OK: CART')
    print('SUCCESS: TISH COMPACT CART V5071')
    print('BACKUP:',backup)
    print('ORIGINAL CART ENGINE AND CHECKOUT PRESERVED')
except Exception:
    for p in files:shutil.copy2(backup/p.name,p)
    subprocess.run(['sudo','-u','user','php','artisan','view:clear'],check=False)
    raise
