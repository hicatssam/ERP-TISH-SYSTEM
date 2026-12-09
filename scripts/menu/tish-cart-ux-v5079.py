#!/usr/bin/env python3
from pathlib import Path
from datetime import datetime
import shutil, subprocess, hashlib, sys, re
view=Path('resources/views/customer-menu/cart/cart.blade.php')
js=Path('public/assets/js/customer-menu/tish-smart-cart-v5069.js')
if not view.is_file() or not js.is_file():sys.exit('Smart cart missing')
v=view.read_text()
if 'TISH-CART-DIRECT-REMOVE-V5077' not in js.read_text():sys.exit('V5077 required')
if 'id="tish-cart-ux-v5079"' in v:sys.exit('V5079 already installed')
if v.count('</head>')!=1 or v.count('</body>')!=1:sys.exit('Compatibility guard: document')
# Locate the heading by its stable ID, allowing localization or whitespace changes.
pattern=r'(<div\b[^>]*\bid="cartItemsHeading"[^>]*>.*?</h2>)(\s*</div>)'
matches=list(re.finditer(pattern,v,re.S))
if len(matches)!=1:sys.exit('Compatibility guard: cart heading')
link="<a class=\"tc79-browse\" href=\"{{ route('customer-menu.products', $location->code) }}\"><i class=\"fa-solid fa-utensils\" aria-hidden=\"true\"></i>{{ \\App\\Support\\CustomerMenuLanguage::isEnglish() ? 'Continue browsing' : 'كمّل تسوقك' }}</a>"
m=matches[0]
v=v[:m.end(1)]+link+v[m.end(1):]
v=v.replace('</head>','<style id="tish-cart-ux-v5079">\n'+"\n/* TISH CART UX V5079 — presentation only */\nhtml body.tish-cart-page.tish-cart-v5069 .menu-area .shell > .order-summary[hidden]{\n display:none!important;visibility:hidden!important;min-height:0!important;height:0!important;\n margin:0!important;padding:0!important;border:0!important;background:none!important;filter:none!important;\n}\nhtml body.tish-cart-page.tish-cart-v5069 .menu-area .shell > .order-summary[hidden]::before,\nhtml body.tish-cart-page.tish-cart-v5069 .menu-area .shell > .order-summary[hidden]::after{content:none!important;display:none!important}\nhtml body.tish-cart-page.tish-cart-v5069 #cartItemsHeading:not([hidden]){\n display:flex!important;align-items:center!important;gap:8px!important;flex-wrap:wrap!important;\n}\nhtml body.tish-cart-page.tish-cart-v5069 #cartItemsHeading h2{margin:0!important;min-width:0!important;line-height:1.4!important}\nhtml body.tish-cart-page #cartItemsHeading .tc79-browse{display:none}\nhtml body.tish-cart-page.tish-cart-v5069 #cartItemsHeading .tc79-browse{\n display:inline-flex!important;align-items:center;justify-content:center;gap:6px;\n min-height:44px;max-width:100%;padding:6px 11px;margin-inline-start:auto;\n border:1px solid #ba8e58;border-radius:6px;color:#ad190f;background:#f8ead3a0;\n font-size:13px;font-weight:800;line-height:1.3;text-decoration:none;box-sizing:border-box;\n}\nhtml body.tish-cart-page.tish-cart-v5069 #cartItemsHeading .tc79-browse:focus-visible,\nhtml body.tish-cart-page.tish-cart-v5069 .tc69-dock summary:focus-visible{outline:2px solid #ad190f;outline-offset:2px}\nhtml body.tish-cart-page.tish-cart-v5069 #cartItems#cartItems .tc69-group-title{\n font-size:15px!important;line-height:1.5!important;\n}\nhtml body.tish-cart-page.tish-cart-v5069 #cartItems#cartItems .tc69-content .tc69-ingredients summary{\n min-height:32px;display:flex;align-items:center;gap:6px;cursor:pointer;\n}\nhtml body.tish-cart-page.tish-cart-v5069 #cartItems#cartItems .tc69-content .tc69-ingredients summary::before{\n content:'';width:0;height:0;border:5px solid transparent;border-inline-start-color:#795e40;\n}\nhtml body.tish-cart-page.tish-cart-v5069 #cartItems#cartItems .tc69-content .tc69-ingredients[open] summary::before{transform:rotate(90deg)}\nhtml[dir=\"rtl\"] body.tish-cart-page.tish-cart-v5069 #cartItems#cartItems .tc69-content .tc69-ingredients[open] summary::before{transform:rotate(-90deg)}\nhtml body.tish-cart-page.tish-cart-v5069 #cartItems#cartItems .tc69-ingredients p{\n font-size:13px!important;line-height:1.65!important;\n}\nhtml body.tish-cart-page.tish-cart-v5069 .tc69-dock .tc69-summary > summary{\n min-height:34px;display:flex;align-items:center;gap:7px;cursor:pointer;\n}\nhtml body.tish-cart-page.tish-cart-v5069 .tc69-dock .tc69-summary > summary::before{\n content:'';width:0;height:0;border:5px solid transparent;border-inline-start-color:#795e40;\n}\nhtml body.tish-cart-page.tish-cart-v5069 .tc69-dock .tc69-summary[open] > summary::before{transform:rotate(90deg)}\nhtml[dir=\"rtl\"] body.tish-cart-page.tish-cart-v5069 .tc69-dock .tc69-summary[open] > summary::before{transform:rotate(-90deg)}\nhtml body.tish-cart-page.tish-cart-v5069 .tc69-dock .tc69-summary:not([open]) > :not(summary){display:none!important}\nhtml body.tish-cart-page.tish-cart-v5069 .tc69-dock .tc69-summary > summary::-webkit-details-marker,\nhtml body.tish-cart-page.tish-cart-v5069 .tc69-ingredients > summary::-webkit-details-marker{display:none}\nhtml body.tish-cart-page.tish-cart-v5069 .tc69-dock .cart-note{\n font-size:11px!important;line-height:1.4!important;overflow-wrap:break-word;\n}\nhtml body.tish-cart-page.tish-cart-v5069 .tc69-dock .cart-note .tish-note-next-step{display:inline!important}\nhtml body.tish-cart-page.tish-cart-v5069 .tc69-dock .cart-note .tish-note-next-step::before{content:' '}\nhtml body.tish-cart-page.tish-cart-v5069 .tc69-dock #checkoutStart{min-height:48px!important;font-size:16px!important}\n@media(max-width:959px){\n html body.tish-cart-page.tish-cart-v5069 .tc69-dock{\n   padding:6px 12px 10px!important;gap:4px!important;\n   max-height:48dvh!important;background:#f8ead3!important;\n }\n html body.tish-cart-page.tish-cart-v5069 .tc69-dock .tc69-summary > summary{\n   font-size:13px!important;min-height:32px;margin:0!important;padding:0!important;\n }\n html body.tish-cart-page.tish-cart-v5069 .tc69-dock .cart-total{\n   min-height:36px!important;font-size:14px!important;padding-top:3px!important;\n }\n html body.tish-cart-page.tish-cart-v5069 .tc69-dock #cartTotal{font-size:24px!important}\n html body.tish-cart-page.tish-cart-v5069 .tc69-dock .tc69-line{font-size:13px!important;line-height:1.4!important}\n html body.tish-cart-page.tish-cart-v5069 .menu-area{\n   padding-bottom:calc(var(--tc69-nav,76px) + var(--tc69-dock,150px) + 24px)!important;\n }\n}\n@media(min-width:960px){\n html body.tish-cart-page.tish-cart-v5069 #cartItems#cartItems .tc69-group-title{font-size:18px!important}\n html body.tish-cart-page.tish-cart-v5069 .tc69-dock .cart-note{font-size:12px!important}\n}\n"+'\n</style>\n</head>',1)
v=v.replace('</body>','<script id="tish-cart-responsive-v5079">\n'+"(()=>{\n function init(){\n  if(!document.body.classList.contains('tish-cart-v5069'))return;\n  const details=document.querySelector('.tc69-dock .tc69-summary');\n  const mq=window.matchMedia('(min-width:960px)');\n  if(details){\n    details.open=mq.matches;\n    const change=e=>{details.open=e.matches;};\n    if(mq.addEventListener)mq.addEventListener('change',change);else mq.addListener(change);\n  }\n  // Only remove standalone escaped newline text in the outer visual containers.\n  for(const host of [document.body,document.querySelector('body > .app')].filter(Boolean)){\n    for(const node of Array.from(host.childNodes)){\n      if(node.nodeType===3 && /^(?:\\s|\\\\n)+$/.test(node.nodeValue||'') && (node.nodeValue||'').includes('\\\\n'))node.remove();\n    }\n  }\n }\n if(document.readyState==='complete')requestAnimationFrame(init);\n else window.addEventListener('load',()=>requestAnimationFrame(init),{once:true});\n})();"+'\n</script>\n</body>',1)
digest=hashlib.sha256(js.read_bytes()).hexdigest()
backup=Path('/root/tish-menu-backups')/('cart-ux-v5079-'+datetime.now().strftime('%Y%m%d-%H%M%S'))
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
    for marker in ['id="tish-cart-ux-v5079"','id="tish-cart-responsive-v5079"','class="tc79-browse"','tish-smart-cart-v5069.js?v=5077']:
        if marker not in result.stdout:raise RuntimeError('Cart markup missing: '+marker)
    if hashlib.sha256(js.read_bytes()).hexdigest()!=digest:raise RuntimeError('Unexpected cart JS change')
    print('HTTP OK: CART')
    print('SUCCESS: TISH CART UX V5079')
    print('BACKUP:',backup)
    print('ORIGINAL CART JS SHA256 UNCHANGED:',digest)
    print('LEGACY EMPTY SUMMARY HIDDEN; RESPONSIVE SUMMARY AND BROWSE LINK ADDED')
except Exception:
    shutil.copy2(backup/view.name,view)
    subprocess.run(['sudo','-u','user','php','artisan','view:clear'],check=False)
    raise
