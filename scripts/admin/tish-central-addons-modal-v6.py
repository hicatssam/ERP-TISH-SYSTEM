#!/usr/bin/env python3
from pathlib import Path
from datetime import datetime
import hashlib,shutil,subprocess,sys
js=Path('public/assets/js/admin/tish-central-addon-links-v3.js')
css=Path('public/assets/css/admin/tish-central-addon-links-v3.css')
view=Path('resources/views/admin/products/partials/tish-central-addon-links-v3.blade.php')
controller=Path('app/Http/Controllers/Admin/TishCentralAddonLinksController.php')
files=[js,css,view]
if not all(p.is_file() for p in files+[controller]):sys.exit('Modal V5 required')
old={p:p.read_text() for p in files}
if 'TISH CENTRAL ADDONS MODAL V6' in old[css]:sys.exit('V6 already installed')
if 'TISH CENTRAL ADDONS MODAL V5' not in old[css]:sys.exit('Install Modal V5 first')
def rep(s,a,b):
    if s.count(a)!=1:sys.exit('Compatibility guard: '+a[:100])
    return s.replace(a,b,1)
s=rep(old[js],"const close=make('button','tcad-btn tcad-close','إغلاق');close.type='button';","const close=make('button','tcad-btn tcad-close','×');close.type='button';close.setAttribute('aria-label','إغلاق النافذة');close.title='إغلاق';")
s=rep(s,"   f.append(body,bottom);","   const priceSection=body.querySelector('.tcad-price'),products=body.querySelector('.tcad-products');\n   if(priceSection&&products)products.before(priceSection);\n   f.append(body,bottom);")
v=old[view]
v=rep(v,'حدد المنتجات المطلوبة. الفلتر الافتراضي يعرض الفئات المرتبطة حاليًا، ويمكنك عرض جميع الفئات. الحفظ يطبق على الكتالوج العام.','اختر المنتجات المطلوبة وحدد سعرها عند الحاجة. الحفظ يطبق على الكتالوج العام.')
v=rep(v,'أوافق على تطبيق التغييرات على الكتالوج العام. قد تحتاج السلات المفتوحة إلى إعادة اختيار الإضافات المتغيرة.','أوافق على التغييرات العامة؛ قد تتطلب السلات المفتوحة إعادة اختيار الإضافات.')
v=rep(v,'لا تُحذف سجلات الطلبات السابقة. الإضافات الجديدة تخضع للتحقق عند النشر والتوفر عند الطلب.','الطلبات السابقة محفوظة؛ التوفر يُفحص عند الطلب.')
for ext in ['css','js']:
    a="tish-central-addon-links-v3."+ext+"') }}?v=5"
    v=rep(v,a,a.replace('?v=5','?v=6'))
digest=hashlib.sha256(controller.read_bytes()).hexdigest()
backup=Path('/root/tish-menu-backups')/('central-addons-modal-v6-'+datetime.now().strftime('%Y%m%d-%H%M%S'))
backup.mkdir(parents=True)
for p in files:shutil.copy2(p,backup/p.name)
try:
    js.write_text(s)
    css.write_text(old[css]+'\n'+"\n/* TISH CENTRAL ADDONS MODAL V6 — compact workspace */\nhtml dialog.tcad-dialog{\n width:min(1040px,calc(100vw - 40px))!important;\n max-width:calc(100vw - 40px)!important;\n max-height:calc(100dvh - 48px)!important;\n border-radius:14px!important;\n}\nhtml .tcad-dialog .tcad-panel{\n width:100%!important;max-height:calc(100dvh - 48px)!important;\n padding:0!important;gap:0!important;border:0!important;\n}\nhtml .tcad-dialog .tcad-panel>.tcad-header{\n padding:12px 18px!important;gap:10px!important;\n flex-wrap:nowrap!important;align-items:center!important;\n}\nhtml .tcad-dialog .tcad-panel>.tcad-header h3{font-size:1.05rem!important;line-height:1.4!important;margin:0!important}\nhtml .tcad-dialog .tcad-panel>.tcad-header p{font-size:.76rem!important;line-height:1.45!important;margin:3px 0 0!important}\nhtml .tcad-dialog .tcad-panel>.tcad-header .tcad-chip{display:none!important}\nhtml .tcad-dialog .tcad-close{\n display:inline-flex!important;align-items:center!important;justify-content:center!important;\n min-width:36px!important;width:36px!important;min-height:36px!important;height:36px!important;\n padding:0!important;font-size:23px!important;font-weight:400!important;line-height:1!important;border-radius:8px!important;\n}\nhtml .tcad-dialog .tcad-form-body{padding:12px 18px!important}\nhtml .tcad-dialog .tcad-form-body>.tcad-header{gap:8px!important;margin:0 0 8px!important}\nhtml .tcad-dialog .tcad-form-body>.tcad-header h4{font-size:1.08rem!important;line-height:1.4!important;margin:0!important}\nhtml .tcad-dialog .tcad-form-body>.tcad-header p{font-size:.78rem!important;line-height:1.45!important;margin:3px 0 0!important}\nhtml .tcad-dialog .tcad-count{padding:5px 9px!important;font-size:.78rem!important;white-space:nowrap}\nhtml .tcad-dialog .tcad-tools{\n display:grid!important;grid-template-columns:minmax(140px,1.4fr) minmax(130px,1fr) auto auto!important;\n gap:6px!important;margin:10px 0 7px!important;\n}\nhtml .tcad-dialog :is(.tcad-search,.tcad-category,.tcad-tools .tcad-btn,.tcad-price-input){\n box-sizing:border-box!important;min-height:36px!important;height:36px!important;\n padding:5px 9px!important;border:1px solid var(--bs-border-color,#d5d9df)!important;\n border-radius:7px!important;font-size:.78rem!important;line-height:1.4!important;\n}\nhtml .tcad-dialog .tcad-visible{font-size:.73rem!important;margin:5px 0 8px!important;line-height:1.5!important}\nhtml .tcad-dialog .tcad-products{\n grid-template-columns:repeat(3,minmax(0,1fr))!important;gap:7px!important;\n padding:0!important;max-height:none!important;\n}\nhtml .tcad-dialog .tcad-product{\n min-height:54px!important;padding:7px 9px!important;gap:8px!important;\n border-radius:8px!important;box-sizing:border-box!important;\n}\nhtml .tcad-dialog .tcad-product-copy{gap:1px!important}\nhtml .tcad-dialog .tcad-product-copy strong{font-size:.81rem!important;line-height:1.45!important}\nhtml .tcad-dialog .tcad-product-copy small{font-size:.7rem!important;line-height:1.35!important;opacity:.8}\nhtml .tcad-dialog .tcad-product-price{font-size:.73rem!important}\nhtml .tcad-dialog .tcad-price{\n margin:9px 0 5px!important;padding:7px 10px!important;gap:5px 10px!important;\n grid-template-columns:minmax(0,1fr) 116px!important;font-size:.8rem!important;\n}\nhtml .tcad-dialog .tcad-price label{display:flex!important;align-items:center!important;gap:7px!important;line-height:1.5!important}\nhtml .tcad-dialog .tcad-price small{font-size:.72rem!important;line-height:1.45!important}\nhtml .tcad-dialog .tcad-price:has(.tcad-sync:not(:checked)) small{display:none!important}\nhtml .tcad-dialog .tcad-form-bottom{padding:9px 18px 12px!important}\nhtml .tcad-dialog .tcad-review{\n border:0!important;background:#9b211b08!important;padding:6px 9px!important;margin:0 0 6px!important;\n font-size:.78rem!important;line-height:1.45!important;min-height:0!important;\n}\nhtml .tcad-dialog .tcad-confirm{font-size:.75rem!important;line-height:1.45!important;margin:6px 0 9px!important;gap:7px!important}\nhtml .tcad-dialog .tcad-footer{gap:7px!important;justify-content:flex-end!important;flex-wrap:wrap!important}\nhtml .tcad-dialog .tcad-footer button{min-height:36px!important;padding:6px 14px!important;font-size:.8rem!important}\nhtml .tcad-dialog .tcad-footer .tcad-primary{margin-inline-start:0!important;min-width:145px!important}\nhtml .tcad-dialog .tcad-footer small{flex-basis:100%!important;font-size:.69rem!important;line-height:1.4!important;margin-top:1px!important}\n@media(max-width:950px){\n html .tcad-dialog .tcad-products{grid-template-columns:repeat(2,minmax(0,1fr))!important}\n}\n@media(max-width:680px){\n html dialog.tcad-dialog{width:calc(100vw - 16px)!important;max-width:calc(100vw - 16px)!important;max-height:calc(100dvh - 16px)!important}\n html .tcad-dialog .tcad-panel{max-height:calc(100dvh - 16px)!important}\n html .tcad-dialog .tcad-panel>.tcad-header,html .tcad-dialog .tcad-form-body,html .tcad-dialog .tcad-form-bottom{padding:10px 12px!important}\n html .tcad-dialog .tcad-tools{grid-template-columns:repeat(2,minmax(0,1fr))!important}\n html .tcad-dialog .tcad-products{grid-template-columns:1fr!important}\n html .tcad-dialog .tcad-product{min-height:48px!important}\n html .tcad-dialog .tcad-price{grid-template-columns:minmax(0,1fr) 100px!important}\n}\n@media(max-height:520px){html .tcad-dialog .tcad-form-bottom{position:static!important}}\n")
    view.write_text(v)
    subprocess.run(['node','--check',str(js)],check=True)
    for cmd in ['view:clear','view:cache']:subprocess.run(['sudo','-u','user','php','artisan',cmd],check=True)
    compiled=[p for p in Path('storage/framework/views').glob('*.php') if str(view.resolve()) in p.read_text(errors='ignore')]
    if not compiled:raise RuntimeError('Compiled addon partial missing')
    for p in compiled:subprocess.run(['php','-l',str(p)],check=True)
    if hashlib.sha256(controller.read_bytes()).hexdigest()!=digest:raise RuntimeError('Unexpected controller change')
    print('SUCCESS: TISH CENTRAL ADDONS MODAL V6')
    print('BACKUP:',backup)
    print('COMPACT HEADER / 3-COLUMN DESKTOP / VISIBLE PRICE OPTION / COMPACT FOOTER; SAVE LOGIC UNCHANGED')
except Exception:
    for p in files:shutil.copy2(backup/p.name,p)
    subprocess.run(['sudo','-u','user','php','artisan','view:clear'],check=False)
    raise
