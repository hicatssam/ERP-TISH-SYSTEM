#!/usr/bin/env python3
from pathlib import Path
from datetime import datetime
import subprocess, shutil, re, sys
js=Path('public/assets/js/customer-menu/tish-category-v5056.js')
css=Path('public/assets/css/customer-menu/tish-category-v5056.css')
view=Path('resources/views/customer-menu/category-viewer-v5056.blade.php')
files=[js,css,view]
if not all(p.is_file() for p in files):sys.exit('V5056 not installed')
if not Path('public/assets/tish-paper/paper/background.webp').is_file():sys.exit('Original paper asset missing')
source=js.read_text()
mark='TISH-CATEGORY-PAPER-V5058'
if mark in source:sys.exit('V5058 already installed')
changes=[
("el.dataset.offset=offset;image(el,photo(p,s),p.image,p.name);","el.dataset.offset=offset;const face=mk('div','tv-disc-face');image(face,photo(p,s),p.image,p.name);el.append(face);"),
("parent.append(mk('span','','+'))","parent.append(mk('span','tv-image-fallback','—'))"),
("const b=r&&r.height&&r.bottom>=innerHeight-24?Math.max(0,innerHeight-r.top):0;","const b=r&&r.height&&r.bottom>=innerHeight-24?Math.max(0,innerHeight-r.top):0;const detail=document.querySelector('.tv-detail')?.getBoundingClientRect();if(detail&&detail.width>0){document.body.style.setProperty('--tv-dock-left',detail.left+'px');document.body.style.setProperty('--tv-dock-width',detail.width+'px');}"),
]
for old,new in changes:
    if old not in source:sys.exit('COMPATIBILITY GUARD: '+old[:110])
    source=source.replace(old,new)
source='\n// '+mark+'\n'+source
styles=css.read_text()+'\n'+"\n/* TISH CATEGORY PAPER FINISH V5058 */\nbody.tish-category-viewer #tvRoot{padding-bottom:calc(var(--tv-buy) + 22px);box-sizing:border-box}\nbody.tish-category-viewer .tv-stage{height:clamp(225px,68vw,335px);overflow:hidden;perspective:800px}\nbody.tish-category-viewer .tv-slide{width:clamp(195px,64vw,300px);height:auto;aspect-ratio:1/1;display:block!important;background:none!important;box-shadow:none!important;overflow:visible!important}\nbody.tish-category-viewer .tv-disc-face{\n position:absolute!important;inset:0!important;width:100%!important;height:100%!important;display:grid!important;place-items:center!important;\n background:#ad190f!important;\n clip-path:polygon(50% 0%,57% 1%,65% 3%,72% 7%,80% 10%,87% 17%,92% 24%,96% 34%,98% 43%,100% 51%,98% 61%,95% 70%,89% 79%,82% 86%,72% 93%,62% 97%,52% 100%,42% 98%,32% 95%,23% 90%,15% 83%,9% 74%,4% 65%,1% 55%,0% 45%,3% 35%,8% 26%,14% 18%,23% 11%,33% 6%,42% 2%)!important;\n overflow:hidden!important;isolation:isolate;\n}\nbody.tish-category-viewer .tv-disc-face::before{content:'';position:absolute;inset:0;background:url('/assets/tish-paper/paper/background.webp') center/cover;opacity:.08;mix-blend-mode:multiply;pointer-events:none}\nbody.tish-category-viewer .tv-disc-face>img{position:absolute!important;inset:0!important;width:100%!important;height:100%!important;min-width:0!important;min-height:0!important;max-width:none!important;max-height:none!important;padding:0!important;margin:0!important;object-fit:contain!important;object-position:center!important;border-radius:0!important;transform:none!important;filter:none!important;pointer-events:none}\nbody.tish-category-viewer .tv-fav{z-index:8;inset:10% auto auto 10%}\nbody.tish-category-viewer .tv-stickers{z-index:9}\nbody.tish-category-viewer .tv-indicator{gap:5px;margin-top:0;min-height:36px}\nbody.tish-category-viewer #tvCounter{direction:ltr;unicode-bidi:isolate;display:inline-block}\nbody.tish-category-viewer .tv-card{background:#f4e5cb url('/assets/tish-paper/paper/background.webp') center/240px auto!important;border:1px solid #d5bc9566!important;border-radius:4px!important;box-shadow:0 2px 3px #50331d16!important;padding:5px 4px!important;height:174px!important;grid-template-rows:64px 27px 17px 39px 12px!important;gap:1px!important}\nbody.tish-category-viewer .tv-card.selected{box-shadow:inset 0 0 0 1.5px #ad190f,0 2px 5px #ad190f25!important}\nbody.tish-category-viewer .tv-image-fallback{display:grid!important;place-items:center!important;font-size:23px!important;color:#fff0d5!important;opacity:.9}\nbody.tish-category-viewer .tv-card.blocked .tv-image-fallback{color:#7d6c58!important;opacity:1!important}\nbody.tish-category-viewer .tv-card.blocked .tv-disc{background:#dfd1b9!important;opacity:.8!important;outline-color:#a8977b!important}\nbody.tish-category-viewer .tv-card-status{font-size:10px!important}\nbody.tish-category-viewer .tv-rail{padding-bottom:9px;scroll-padding-inline:4px}\nbody.tish-category-viewer .tv-price-row{direction:rtl}\nhtml[dir=ltr] body.tish-category-viewer .tv-price-row{direction:ltr}\n@media(max-width:759px){\n body.tish-category-viewer .tv-detail h1{text-align:center!important;margin:4px 0 8px!important}\n body.tish-category-viewer #tvDescription{text-align:center}\n body.tish-category-viewer .tv-stage{height:clamp(220px,66vw,300px)}\n body.tish-category-viewer #tvLayout{gap:5px}\n body.tish-category-viewer #tvCheckout{max-width:480px;left:0;right:0;width:auto}\n}\n@media(min-width:760px){\n body.tish-category-viewer .tv-stage{height:365px}\n body.tish-category-viewer .tv-slide{width:min(76%,345px)}\n body.tish-category-viewer .tv-preview{top:12px}\n body.tish-category-viewer .tv-card{height:180px!important;grid-template-rows:68px 28px 18px 39px 12px!important}\n body.tish-category-viewer #tvCheckout{left:var(--tv-dock-left,0px)!important;right:auto!important;width:var(--tv-dock-width,460px)!important;max-width:none!important;margin:0!important}\n}\n /* END TISH CATEGORY PAPER FINISH V5058 */\n"
v=view.read_text()
v,n=re.subn(r'(tish-category-v5056\.(?:css|js)[^>]*?\?v=)\d+',r'\g<1>5058',v)
if n!=2:sys.exit('Asset version anchors missing: '+str(n))
backup=Path('/root/tish-menu-backups')/('category-paper-v5058-'+datetime.now().strftime('%Y%m%d-%H%M%S'))
backup.mkdir(parents=True)
for p in files:shutil.copy2(p,backup/p.name)
try:
    js.write_text(source);css.write_text(styles);view.write_text(v)
    subprocess.run(['node','--check',str(js)],check=True)
    for cmd in ['view:clear','view:cache']:subprocess.run(['sudo','-u','user','php','artisan',cmd],check=True)
    found=False
    for p in Path('storage/framework/views').glob('*.php'):
        if str(view.resolve()) in p.read_text(errors='ignore'):
            subprocess.run(['php','-l',str(p)],check=True);found=True
    if not found:raise RuntimeError('Compiled view missing')
    for url in ['https://letstish.com/menu/B01/product/161?tish3d=1','https://letstish.com/menu/B01/cart']:
        response=subprocess.run(['curl','-fsSL','--max-time','25',url],capture_output=True,text=True,check=True)
        if 'tish3d=1' in url and ('id="tvData"' not in response.stdout or 'v=5058' not in response.stdout):raise RuntimeError('New viewer markup not found')
        print('HTTP OK:',url)
    print('SUCCESS: TISH CATEGORY PAPER FINISH V5058')
    print('BACKUP:',backup)
    print('SWIPE, STATE, STOCK AND CART LOGIC PRESERVED')
except Exception:
    for p in files:shutil.copy2(backup/p.name,p)
    subprocess.run(['sudo','-u','user','php','artisan','view:clear'],check=False)
    raise
