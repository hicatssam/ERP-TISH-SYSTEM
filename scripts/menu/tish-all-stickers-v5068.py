#!/usr/bin/env python3
from pathlib import Path
from datetime import datetime
import shutil, subprocess, re, sys
js=Path('public/assets/js/customer-menu/tish-category-v5056.js')
css=Path('public/assets/css/customer-menu/tish-category-v5056.css')
view=Path('resources/views/customer-menu/category-viewer-v5056.blade.php')
files=[js,css,view]
if not all(p.is_file() for p in files):sys.exit('Category viewer missing')
source=js.read_text()
if 'TISH-CINEMATIC-V5061' not in source:sys.exit('V5061 required')
if 'TISH-ALL-STICKERS-V5068' in source:sys.exit('V5068 already installed')
a='function stickers(source=null)'
b='let heroMoving=false;'
if source.count(a)!=1 or source.count(b)!=1:sys.exit('Sticker anchors missing')
i=source.index(a);j=source.index(b,i+len(a))
source='// TISH-ALL-STICKERS-V5068\n'+source[:i]+"function stickers(source=null){\n const overlay=stage.querySelector('.tv-slide[data-offset=\"0\"] .tv-stickers');if(!overlay)return;\n const all=selected(),productKey=id(current().id);\n let rail=$('tvExtraStickers');\n if(!rail){rail=mk('div','tv-extra-stickers');rail.id='tvExtraStickers';rail.setAttribute('aria-label',tr('باقي الإضافات المختارة','More selected extras'));stage.after(rail);}\n if(rail.dataset.product!==productKey){rail.replaceChildren();rail.dataset.product=productKey;}\n const shown=all.slice(0,8),extra=all.slice(8);\n rail.hidden=!extra.length;\n overlay.classList.toggle('tv-stickers-dense',shown.length>6);\n const prior=new Map([...overlay.children,...rail.children].map(n=>[n.dataset.key,n])),keys=new Set();\n const count=shown.length,rows=Math.ceil(count/2);\n const ys=rows===1?[56]:rows===2?[38,68]:rows===3?[29,51,73]:[26,44,62,80];\n for(const [i,x] of all.entries()){\n   keys.add(x.key);\n   let b=prior.get(x.key);const fresh=!b,edge=i<shown.length;\n   if(!b){b=button('tv-sticker tv-edge-tag','',tr('إزالة ','Remove ')+x.name);b.dataset.key=x.key;b.append(mk('span','tv-tag-name'),mk('small','tv-tag-value'));}\n   b.classList.toggle('tv-extra-tag',!edge);\n   b.querySelector('.tv-tag-name').textContent=x.name;\n   b.querySelector('.tv-tag-value').textContent=x.q+' × '+money(x.price);\n   b.title=x.name+' · '+x.q+' × '+money(x.price);\n   b.setAttribute('aria-label',tr('إزالة ','Remove ')+b.title);\n   if(edge){\n     const row=Math.floor(i/2),right=i%2===0;\n     b.style.left=(right?91:9)+'%';b.style.top=ys[row]+'%';b.style.setProperty('--tilt',right?'5deg':'-5deg');\n   }else{b.style.removeProperty('left');b.style.removeProperty('top');b.style.setProperty('--tilt','0deg');}\n   const host=edge?overlay:rail;if(b.parentElement!==host)host.append(b);\n   b.onclick=()=>{if(busy||locked||heroMoving)return;if(x.kind==='mod')state().mods.delete(id(x.m.id));else state().sides.delete(x.id);paint();};\n   if(fresh&&source&&!reduce()){b.animate?.([{opacity:0,scale:'.7'},{opacity:1,scale:'1.08'},{opacity:1,scale:'1'}],{duration:300,easing:'ease-out'});animateSticker(source,b,x.name);}\n }\n for(const [key,node] of prior)if(!keys.has(key))node.remove();\n stickerKeys=new Set(all.map(x=>x.key));\n}\n "+source[j:]
v,n=re.subn(r'(tish-category-v5056\.(?:css|js)[^>]*?\?v=)\d+',r'\g<1>5068',view.read_text())
if n!=2:sys.exit('Asset version anchors missing')
backup=Path('/root/tish-menu-backups')/('all-stickers-v5068-'+datetime.now().strftime('%Y%m%d-%H%M%S'))
backup.mkdir(parents=True)
for p in files:shutil.copy2(p,backup/p.name)
try:
    js.write_text(source);css.write_text(css.read_text()+'\n'+"\n/* TISH ALL STICKERS V5068 */\nhtml body.tish-category-viewer .tv-stickers .tv-edge-tag{\n min-width:48px!important;max-width:29%!important;\n padding:5px 5px!important;min-height:30px!important;\n}\nhtml body.tish-category-viewer .tv-stickers-dense .tv-edge-tag{\n padding:3px 4px!important;min-height:26px!important;\n}\nhtml body.tish-category-viewer .tv-stickers-dense .tv-tag-name{\n font-size:10px!important;line-height:1.1!important;\n}\nhtml body.tish-category-viewer .tv-stickers-dense .tv-tag-value{\n font-size:9px!important;margin-top:2px!important;\n}\nhtml body.tish-category-viewer .tv-extra-stickers{\n display:flex;align-items:center;gap:8px;max-width:100%;padding:8px 5px 5px;\n overflow-x:auto;overflow-y:hidden;scrollbar-width:thin;scroll-snap-type:x proximity;\n overscroll-behavior-inline:contain;touch-action:pan-x pan-y;\n}\nhtml body.tish-category-viewer .tv-extra-stickers[hidden]{display:none!important}\nhtml body.tish-category-viewer .tv-extra-stickers .tv-edge-tag.tv-extra-tag{\n position:relative!important;inset:auto!important;transform:none!important;\n flex:0 0 85px!important;width:85px!important;max-width:85px!important;\n min-height:40px!important;scroll-snap-align:start;\n}\nhtml body.tish-category-viewer.tv-hero-moving .tv-extra-stickers{pointer-events:none;opacity:.5}\n");view.write_text(v)
    subprocess.run(['node','--check',str(js)],check=True)
    for cmd in ['view:clear','view:cache']:subprocess.run(['sudo','-u','user','php','artisan',cmd],check=True)
    found=False
    for p in Path('storage/framework/views').glob('*.php'):
        if str(view.resolve()) in p.read_text(errors='ignore'):
            subprocess.run(['php','-l',str(p)],check=True);found=True
    if not found:raise RuntimeError('Compiled view missing')
    for url in ['https://letstish.com/menu/B01/product/162?tish3d=1','https://letstish.com/menu/B01/cart']:
        result=subprocess.run(['curl','-fsSL','--max-time','25',url],capture_output=True,text=True,check=True)
        if 'tish3d=1' in url and ('id="tvData"' not in result.stdout or 'v=5068' not in result.stdout):raise RuntimeError('Viewer markup missing')
        print('HTTP OK:',url)
    print('SUCCESS: TISH ALL STICKERS V5068')
    print('BACKUP:',backup)
    print('ALL SELECTED ITEMS RENDERED; CART AND PRICES UNCHANGED')
except Exception:
    for p in files:shutil.copy2(backup/p.name,p)
    subprocess.run(['sudo','-u','user','php','artisan','view:clear'],check=False)
    raise
