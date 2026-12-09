#!/usr/bin/env python3
from pathlib import Path
from datetime import datetime
import subprocess,shutil,re,sys
js=Path('public/assets/js/customer-menu/tish-category-v5056.js')
css=Path('public/assets/css/customer-menu/tish-category-v5056.css')
view=Path('resources/views/customer-menu/category-viewer-v5056.blade.php')
files=[js,css,view]
if not all(p.is_file() for p in files):sys.exit('V5056 missing')
source=js.read_text()
if 'TISH-CATEGORY-PAPER-V5058' not in source:sys.exit('V5058 required')
if 'TISH-FOCUS-V5059' in source:sys.exit('Already installed')
a=source.index('function positions(')
b=source.index('function stageRender()',a)
source=source[:a]+"function slideStep(){return stage.clientWidth*.80;}\n function positions(dx=0,animated=false){\n const step=Math.max(1,slideStep()),sign=document.documentElement.dir==='rtl'?-1:1;\n for(const el of stage.querySelectorAll('.tv-slide')){\n const offset=Number(el.dataset.offset),x=offset*step*sign+dx,dist=Math.min(1.3,Math.abs(x/step));\n const opacity=Math.max(0,Math.min(1,(1-dist)/.45));\n el.style.transition=animated&&!reduce()?'transform 320ms cubic-bezier(.22,.8,.3,1),opacity 320ms ease-out':'none';\n el.style.transform='translate3d(calc(-50% + '+x+'px),-50%,'+(-dist*95)+'px) rotateY('+(-x/step*20)+'deg) scale('+(1-dist*.17)+')';\n el.style.opacity=String(opacity);\n el.style.pointerEvents=offset===0?'auto':'none';\n el.style.zIndex=String(10-Math.round(dist*4));\n }}\n "+source[b:]
old='positions(step*stage.clientWidth*.67*sign,true)'
if source.count(old)!=1:sys.exit('Swipe animation anchor missing')
source=source.replace(old,'positions(step*slideStep()*sign,true)')
# Clamp to one slide width so a long drag cannot overshoot.
source=source.replace('Math.max(-stage.clientWidth*.85,Math.min(stage.clientWidth*.85,x))','Math.max(-slideStep(),Math.min(slideStep(),x))')
source='// TISH-FOCUS-V5059\n'+source
# Keep the status row explicit for unavailable items, even with the fixed checkout.
styles=css.read_text()+'\n'+"\n/* V5059: focused paper carousel */\nbody.tish-category-viewer #tvLayout{padding-top:0!important;gap:5px}\nbody.tish-category-viewer .tv-stage{height:clamp(214px,60vw,315px)!important;overflow:hidden!important}\nbody.tish-category-viewer .tv-slide{width:clamp(192px,58vw,285px)!important;aspect-ratio:1/1}\nbody.tish-category-viewer .tv-disc-face{\n background:#ac140b!important;\n clip-path:polygon(50% 0%,54% 1%,58% 0.8%,62% 3%,67% 4%,70% 6%,75% 8%,78% 11%,82% 13%,85% 17%,89% 20%,91% 25%,94% 29%,95% 33%,97% 37%,98% 42%,99% 46%,100% 50%,98.7% 55%,99% 59%,96% 63%,96% 68%,93% 72%,91% 76%,87% 80%,85% 83%,81% 86%,76% 90%,72% 92%,67% 94%,63% 96%,58% 97%,54% 99%,50% 100%,45% 98.5%,41% 98%,36% 96%,32% 95%,28% 92%,24% 90%,20% 86%,17% 84%,13% 79%,11% 76%,8% 72%,6% 68%,4% 64%,3% 59%,1% 54%,0% 50%,1% 45%,2% 41%,3% 36%,5% 32%,7% 28%,10% 24%,13% 20%,17% 17%,20% 14%,24% 11%,28% 8%,32% 6%,37% 4%,41% 3%,45% 1%)!important\n}\nbody.tish-category-viewer .tv-disc-face>img{object-fit:contain!important;width:100%!important;height:100%!important}\nbody.tish-category-viewer .tv-indicator{min-height:26px!important;gap:4px!important;margin:0 auto 3px!important}\nbody.tish-category-viewer .tv-indicator>small{font-size:10px!important}\nbody.tish-category-viewer #tvCounter{font-size:11px!important}\nbody.tish-category-viewer .tv-detail h1{margin:3px 0 5px!important;line-height:1.2!important}\nbody.tish-category-viewer #tvDescription:empty,body.tish-category-viewer #tvVariants:empty,body.tish-category-viewer #tvNotice:empty{display:none!important}\nbody.tish-category-viewer #tvIngredients{margin:5px 0!important;padding:6px 0!important}\nbody.tish-category-viewer .tv-section{padding:6px 0!important;margin:3px 0!important}\nbody.tish-category-viewer .tv-heading{margin:0 0 4px!important}\nbody.tish-category-viewer .tv-rail{gap:6px!important;padding:4px 3px 6px!important}\nbody.tish-category-viewer .tv-card{height:166px!important;grid-template-rows:61px 27px 17px 33px 13px!important;gap:1px!important;padding:5px 4px!important;align-content:start!important;box-shadow:0 2px 4px #4f301c20!important;border:1px solid #c8ad823b!important;background:#f5e6cc url('/assets/tish-paper/paper/background.webp') center/260px auto!important}\nbody.tish-category-viewer .tv-card.selected{box-shadow:inset 0 0 0 1.5px #ad190f,0 2px 4px #ad190f22!important}\nbody.tish-category-viewer .tv-disc{width:60px!important;height:60px!important}\nbody.tish-category-viewer .tv-controls{min-height:33px!important;height:33px!important}\nbody.tish-category-viewer .tv-controls button{width:32px!important;height:32px!important;min-width:32px!important}\nbody.tish-category-viewer .tv-card.blocked .tv-disc{background:#e8d7b9!important;border:1px solid #b9a17e!important;outline:none!important;opacity:.85!important}\nbody.tish-category-viewer .tv-card-status{color:#735b40!important;font-size:10px!important;line-height:1.1!important}\nbody.tish-category-viewer .tv-image-fallback{font-size:18px!important}\n@media(min-width:760px){\n body.tish-category-viewer #tvLayout{gap:24px}\n body.tish-category-viewer .tv-stage{height:355px!important}\n body.tish-category-viewer .tv-slide{width:min(78%,340px)!important}\n body.tish-category-viewer .tv-card{height:178px!important;grid-template-rows:68px 28px 18px 34px 13px!important}\n body.tish-category-viewer .tv-disc{width:66px!important;height:66px!important}\n}\n"
v,n=re.subn(r'(tish-category-v5056\.(?:css|js)[^>]*?\?v=)\d+',r'\g<1>5059',view.read_text())
if n!=2:sys.exit('Asset version anchors missing')
backup=Path('/root/tish-menu-backups')/('category-focus-v5059-'+datetime.now().strftime('%Y%m%d-%H%M%S'))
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
    for url in ['https://letstish.com/menu/B01/product/164?tish3d=1','https://letstish.com/menu/B01/cart']:
        result=subprocess.run(['curl','-fsSL','--max-time','25',url],capture_output=True,text=True,check=True)
        if 'tish3d=1' in url and ('id="tvData"' not in result.stdout or 'v=5059' not in result.stdout):raise RuntimeError('New viewer markup missing')
        print('HTTP OK:',url)
    print('SUCCESS: TISH FOCUS CAROUSEL V5059')
    print('BACKUP:',backup)
except Exception:
    for p in files:shutil.copy2(backup/p.name,p)
    subprocess.run(['sudo','-u','user','php','artisan','view:clear'],check=False)
    raise
