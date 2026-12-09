#!/usr/bin/env python3
from pathlib import Path
from datetime import datetime
import shutil,subprocess,re,sys
js=Path('public/assets/js/customer-menu/tish-category-v5056.js')
css=Path('public/assets/css/customer-menu/tish-category-v5056.css')
view=Path('resources/views/customer-menu/category-viewer-v5056.blade.php')
files=[js,css,view]
if not all(p.is_file() for p in files):sys.exit('V5056 missing')
source=js.read_text()
if 'TISH-CINEMATIC-V5061' not in source:sys.exit('V5061 required')
if 'TISH-CENTERED-V5064' in source:sys.exit('Already installed')
anchor="$('tvDescription').textContent=p.description||'';"
if source.count(anchor)!=1:sys.exit('Description JS anchor missing')
source=source.replace(anchor,"$('tvDescription').textContent=String(data.descriptions?.[id(p.id)]||p.description||'').trim();")
source='// TISH-CENTERED-V5064\n'+source
v=view.read_text()
anchor="$tvIngredients = \\App\\Models\\Product::query()->whereIn('id',$tvIds)->pluck($tvEnglish?'ingredients_en':'ingredients_ar','id');"
if v.count(anchor)!=1:sys.exit('Description query anchor missing')
v=v.replace(anchor,anchor+"\n$tvDescriptions = \\App\\Models\\Product::query()->whereIn('id',$tvIds)->pluck($tvEnglish?'description_en':'description','id')->map(fn($value) => trim(html_entity_decode(strip_tags((string) $value), ENT_QUOTES | ENT_HTML5, 'UTF-8')));")
anchor="'ingredients'=>$tvIngredients,'english'=>$tvEnglish"
if v.count(anchor)!=1:sys.exit('JSON description anchor missing')
v=v.replace(anchor,"'ingredients'=>$tvIngredients,'descriptions'=>$tvDescriptions,'english'=>$tvEnglish")
anchor='<h1 id="tvName"></h1><div id="tvDescription"></div>'
if v.count(anchor)!=1:sys.exit('Description markup anchor missing')
v=v.replace(anchor,'<h1 id="tvName"></h1>')
anchor='<details id="tvIngredients">'
if v.count(anchor)!=1:sys.exit('Ingredients markup anchor missing')
v=v.replace(anchor,'<div id="tvDescription"></div>\n'+anchor)
v,n=re.subn(r'(tish-category-v5056\.(?:css|js)[^>]*?\?v=)\d+',r'\g<1>5064',v)
if n!=2:sys.exit('Asset version anchors missing')
styles=css.read_text()+'\n'+"\n/* V5064: centered hero, real description, uniform red paper mini discs */\nhtml body.tish-category-viewer .tv-card-art{\n height:79%!important;inset:0 0 auto 0!important;\n -webkit-mask-image:linear-gradient(#000 0%,#000 87%,transparent 100%)!important;\n mask-image:linear-gradient(#000 0%,#000 87%,transparent 100%)!important;\n}\nhtml body.tish-category-viewer .tv-card-art>img{\n transform:translateY(6%) scale(.94)!important;\n transform-origin:50% 50%!important;object-position:center top!important;\n}\nhtml body.tish-category-viewer .tv-card-caption{top:72%!important;height:17%!important}\nhtml body.tish-category-viewer #tvDescription{\n display:block;text-align:start!important;color:#503728!important;font-size:14px!important;line-height:1.75!important;\n padding:5px 0 9px!important;margin:2px 0 0!important;white-space:pre-line;overflow-wrap:anywhere;\n}\nhtml body.tish-category-viewer #tvDescription:empty{display:none!important}\nhtml body.tish-category-viewer #tvCounter{display:none!important}\nhtml body.tish-category-viewer .tv-indicator{gap:5px!important;min-height:24px!important}\nhtml body.tish-category-viewer #tvDots{display:flex!important;justify-content:center!important;gap:8px!important;margin:3px auto 0!important}\nhtml body.tish-category-viewer #tvDots .tv-dot{width:11px!important;min-width:11px!important;height:11px!important;border-radius:999px!important;background:#c9b79b!important;padding:0!important;transition:width .2s,background-color .2s}\nhtml body.tish-category-viewer #tvDots .tv-dot[aria-current=true]{width:21px!important;background:#ad190f!important}\nhtml body.tish-category-viewer .tv-card-badge.tv-badge-available{display:none!important}\nhtml body.tish-category-viewer #tvSections .tv-rail{\n --tv-mini-width:94px;--tv-mini-disc:72px;--tv-mini-height:170px;\n gap:7px!important;padding:6px 4px 9px!important;align-items:start!important;\n}\nhtml body.tish-category-viewer #tvSections .tv-card{\n box-sizing:border-box!important;flex:0 0 var(--tv-mini-width)!important;width:var(--tv-mini-width)!important;min-width:var(--tv-mini-width)!important;max-width:var(--tv-mini-width)!important;\n height:var(--tv-mini-height)!important;min-height:var(--tv-mini-height)!important;\n display:grid!important;grid-template-rows:var(--tv-mini-disc) 28px 17px 36px 11px!important;gap:1px!important;\n align-items:center!important;justify-items:center!important;align-content:start!important;\n background:none!important;border:0!important;border-radius:0!important;box-shadow:none!important;padding:2px 1px!important;opacity:1!important;\n}\nhtml body.tish-category-viewer #tvSections .tv-disc{\n position:relative!important;isolation:isolate!important;\n display:grid!important;place-items:center!important;width:var(--tv-mini-disc)!important;height:var(--tv-mini-disc)!important;min-width:var(--tv-mini-disc)!important;min-height:var(--tv-mini-disc)!important;max-width:var(--tv-mini-disc)!important;max-height:var(--tv-mini-disc)!important;\n border:0!important;outline:0!important;border-radius:0!important;padding:0!important;margin:0!important;overflow:visible!important;\n background:transparent!important;filter:none!important;opacity:1!important;\n}\nhtml body.tish-category-viewer #tvSections .tv-disc::before{\n content:'';position:absolute;inset:0;z-index:-1;\n background:#b21910 url('/assets/tish-paper/paper/product-disc.webp') center/100% 100% no-repeat!important;background-blend-mode:multiply;\n -webkit-mask:url('/assets/tish-paper/paper/product-disc.webp') center/100% 100% no-repeat;mask:url('/assets/tish-paper/paper/product-disc.webp') center/100% 100% no-repeat;mask-mode:alpha;\n pointer-events:none;\n}\nhtml body.tish-category-viewer #tvSections .tv-disc img{\n width:86%!important;height:86%!important;max-width:86%!important;max-height:86%!important;object-fit:contain!important;object-position:center!important;\n padding:0!important;margin:0!important;border:0!important;border-radius:0!important;\n -webkit-mask-image:radial-gradient(ellipse closest-side,#000 84%,transparent 100%)!important;mask-image:radial-gradient(ellipse closest-side,#000 84%,transparent 100%)!important;\n}\nhtml body.tish-category-viewer #tvSections .tv-card.selected .tv-disc::after{content:'✓';position:absolute!important;top:2px!important;left:2px!important;background:#f9ead0!important;color:#ad190f!important;box-shadow:0 1px 4px #38170c33;width:19px!important;height:19px!important;display:grid!important;place-items:center;font-size:13px!important;z-index:2}\nhtml body.tish-category-viewer #tvSections .tv-card.blocked .tv-disc::before{filter:saturate(.45);opacity:.55}\nhtml body.tish-category-viewer #tvSections .tv-card.blocked .tv-disc img{opacity:.55!important;filter:grayscale(.45)!important}\nhtml body.tish-category-viewer #tvSections .tv-disc .tv-image-fallback{color:#fff0d8!important;font-size:20px!important;position:relative;z-index:1}\nhtml body.tish-category-viewer #tvSections .tv-card-name{font-size:12px!important;text-align:center;line-height:1.2;min-height:28px;display:-webkit-box;-webkit-line-clamp:2;-webkit-box-orient:vertical;overflow:hidden}\nhtml body.tish-category-viewer #tvSections .tv-card-price{font-size:12px!important;font-weight:900}\nhtml body.tish-category-viewer #tvSections .tv-controls{height:36px!important;min-height:36px!important;gap:2px!important}\nhtml body.tish-category-viewer #tvSections .tv-controls button{width:33px!important;height:33px!important;min-width:33px!important;flex:0 0 33px!important}\nhtml body.tish-category-viewer #tvSections .tv-card-status{font-size:10px!important;line-height:1.1!important;color:#755c40!important}\n@media(min-width:760px){\n html body.tish-category-viewer #tvSections .tv-rail{--tv-mini-width:104px;--tv-mini-disc:80px;--tv-mini-height:178px}\n html body.tish-category-viewer #tvDescription{font-size:15px!important}\n}\n@media(prefers-reduced-motion:reduce){html body.tish-category-viewer #tvDots .tv-dot{transition:none!important}}\n"
backup=Path('/root/tish-menu-backups')/('centered-red-paper-v5064-'+datetime.now().strftime('%Y%m%d-%H%M%S'))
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
    for url in ['https://letstish.com/menu/B01/product/161?tish3d=1','https://letstish.com/menu/B01/product/164?tish3d=1','https://letstish.com/menu/B01/cart']:
        result=subprocess.run(['curl','-fsSL','--max-time','25',url],capture_output=True,text=True,check=True)
        if 'tish3d=1' in url and ('id="tvData"' not in result.stdout or 'v=5064' not in result.stdout or '"descriptions"' not in result.stdout):raise RuntimeError('Viewer data missing')
        print('HTTP OK:',url)
    print('SUCCESS: TISH CENTERED RED PAPER V5064')
    print('BACKUP:',backup)
    print('CINEMATIC SWIPE, STICKERS, LIVE STOCK AND CART PRESERVED')
except Exception:
    for p in files:shutil.copy2(backup/p.name,p)
    subprocess.run(['sudo','-u','user','php','artisan','view:clear'],check=False)
    raise
