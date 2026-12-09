#!/usr/bin/env python3
from pathlib import Path
from datetime import datetime
import hashlib,shutil,subprocess,sys
js=Path('public/assets/js/admin/tish-central-addon-links-v3.js')
css=Path('public/assets/css/admin/tish-central-addon-links-v3.css')
view=Path('resources/views/admin/products/partials/tish-central-addon-links-v3.blade.php')
controller=Path('app/Http/Controllers/Admin/TishCentralAddonLinksController.php')
files=[js,css,view]
if not all(p.is_file() for p in files+[controller]):sys.exit('V4 required')
old={p:p.read_text() for p in files}
if 'TISH CENTRAL ADDONS MODAL V5' in old[css]:sys.exit('Modal V5 already installed')
if 'TISH CENTRAL ADDONS UX V4' not in old[css]:sys.exit('Install UX V4 first')
s=old[js]
def replace_once(a,b):
    global s
    if s.count(a)!=1:sys.exit('V4 compatibility guard: '+a[:100])
    s=s.replace(a,b,1)
start=" const selector=panel.querySelector('.tcad-select');"
end=" select.addEventListener('change',show);"
if s.count(start)!=1 or s.count(end)!=1:sys.exit('V4 modal anchor missing')
a=s.index(start);b=s.index(end,a)+len(end)
s=s[:a]+" const selector=panel.querySelector('.tcad-select');\n let lastTrigger=null;\n const dialog=document.createElement('dialog');\n const supported=typeof dialog.showModal==='function';\n if(supported){\n  dialog.className='tcad-dialog';dialog.dir='rtl';dialog.setAttribute('aria-labelledby','tcad-title');\n  document.body.append(dialog);dialog.append(panel);\n }\n function show(){for(const f of forms)f.hidden=f.dataset.family!==select.value;}\n function reveal(){\n  panel.hidden=false;\n  if(supported&&!dialog.open){dialog.showModal();document.documentElement.classList.add('tcad-modal-open')}\n  title.focus({preventScroll:true});\n  if(!supported)panel.scrollIntoView({block:'start',behavior:'auto'});\n }\n function open(name,trigger){\n  const same=forms.filter(f=>canonical(f.dataset.familyName)===canonical(name));\n  if(!same.length)return false;\n  lastTrigger=trigger||null;\n  selector.hidden=same.length===1;\n  for(const o of select.options)o.hidden=same.length>1&&o.value!==''&&!same.some(f=>f.dataset.family===o.value);\n  select.value=same.length===1?same[0].dataset.family:'';\n  show();reveal();\n  const active=forms.find(f=>!f.hidden);if(active)active.querySelector('.tcad-form-body')?.scrollTo(0,0);\n  return true;\n }\n window.TishCentralAddonUI={open};\n function finishClose(){\n  document.documentElement.classList.remove('tcad-modal-open');\n  panel.hidden=true;\n  if(lastTrigger?.isConnected)lastTrigger.focus();\n }\n function requestClose(){\n  const dirty=forms.filter(f=>f.dataset.dirty==='1');\n  if(dirty.length&&!window.confirm('هل تريد إغلاق النافذة وإلغاء التغييرات غير المحفوظة؟'))return;\n  for(const f of dirty)f.querySelector('.tcad-reset')?.click();\n  if(supported&&dialog.open)dialog.close();else finishClose();\n }\n close.addEventListener('click',requestClose);\n if(supported){\n  dialog.addEventListener('cancel',e=>{e.preventDefault();requestClose()});\n  dialog.addEventListener('close',finishClose);\n  // A backdrop click is not a save/cancel action. Keep selections intact.\n }\n select.addEventListener('change',show);"+s[b:]
replace_once("  f.querySelector('.tcad-footer').insertBefore(resetBtn,save);","  resetBtn.classList.add('tcad-reset');\n  f.querySelector('.tcad-footer').insertBefore(resetBtn,save);\n  if(supported){\n   const body=make('div','tcad-form-body'),bottom=make('div','tcad-form-bottom');\n   const reviewNode=f.querySelector('.tcad-review'),confirmNode=f.querySelector('.tcad-confirm'),footerNode=f.querySelector('.tcad-footer');\n   for(const child of [...f.children]){\n    if(child.matches('input[type=\"hidden\"]'))continue;\n    (child===reviewNode||child===confirmNode||child===footerNode?bottom:body).append(child);\n   }\n   f.append(body,bottom);\n  }")
start=" const preferred=panel.dataset.oldFamily;"
end=" document.addEventListener('tish:addons-catalog-ready',integrate,{once:true});"
if s.count(start)!=1 or s.count(end)!=1:sys.exit('V4 initialization anchor missing')
a=s.index(start);b=s.index(end,a)+len(end)
s=s[:a]+" const preferred=panel.dataset.oldFamily;\n if(preferred&&forms.some(f=>f.dataset.family===preferred))select.value=preferred;\n show();\n if(preferred||panel.querySelector('.tcad-alert[role=\"alert\"],.tcad-success[role=\"status\"]')){\n  selector.hidden=!!preferred&&forms.some(f=>f.dataset.family===preferred);\n  reveal();\n }else panel.hidden=true;"+s[b:]
v=old[view]
for ext in ['css','js']:
    a="tish-central-addon-links-v3."+ext+"') }}?v=4"
    if v.count(a)!=1:sys.exit('Asset version anchor missing: '+ext)
    v=v.replace(a,a.replace('?v=4','?v=5'),1)
digest=hashlib.sha256(controller.read_bytes()).hexdigest()
backup=Path('/root/tish-menu-backups')/('central-addons-modal-v5-'+datetime.now().strftime('%Y%m%d-%H%M%S'))
backup.mkdir(parents=True)
for p in files:shutil.copy2(p,backup/p.name)
try:
    js.write_text(s)
    css.write_text(old[css]+'\n'+"\n/* TISH CENTRAL ADDONS MODAL V5 */\nhtml.tcad-modal-open{overflow:hidden!important;overscroll-behavior:none}\ndialog.tcad-dialog{\n box-sizing:border-box;position:fixed;inset:0;margin:auto;\n width:min(920px,calc(100vw - 32px));max-width:calc(100vw - 32px);\n max-height:calc(100dvh - 32px);padding:0;border:0;border-radius:16px;\n color:var(--bs-body-color,inherit);background:var(--bs-body-bg,#fff);\n box-shadow:0 24px 80px #0005;overflow:hidden;\n}\ndialog.tcad-dialog:not([open]){display:none!important}\ndialog.tcad-dialog::backdrop{background:rgba(15,19,24,.58);backdrop-filter:blur(2px)}\ndialog.tcad-dialog[open]{display:flex;flex-direction:column;animation:tcadModalIn .16s ease-out}\n@keyframes tcadModalIn{from{opacity:0;transform:translateY(8px) scale(.99)}to{opacity:1;transform:none}}\n.tcad-dialog .tcad-panel{\n display:flex;flex-direction:column;box-sizing:border-box;\n max-height:calc(100dvh - 32px);min-height:0;\n margin:0;padding:0;border:0;border-radius:0;\n overflow:auto;background:transparent;\n}\n.tcad-dialog .tcad-panel>.tcad-header{\n padding:18px 22px;border-bottom:1px solid var(--bs-border-color,#d7dbe0);gap:8px;flex-shrink:0\n}\n.tcad-dialog .tcad-panel>.tcad-header>div{flex:1;min-width:0}\n.tcad-dialog .tcad-panel>.tcad-header p{max-width:640px}\n.tcad-dialog .tcad-panel>.tcad-chip{display:none}\n.tcad-dialog .tcad-panel>.tcad-alert,.tcad-dialog .tcad-panel>.tcad-success{padding:12px 22px;margin:0;flex-shrink:0}\n.tcad-dialog .tcad-select{padding:10px 22px;margin:0;flex-shrink:0}\n.tcad-dialog .tcad-form:not([hidden]){display:flex;flex-direction:column;min-height:0;flex:1 1 auto;padding:0;border:0;overflow:hidden}\n.tcad-dialog .tcad-form-body{flex:1 1 auto;min-height:0;overflow:auto;overscroll-behavior:contain;padding:16px 22px}\n.tcad-dialog .tcad-products{max-height:none;overflow:visible}\n.tcad-dialog .tcad-form-bottom{\n flex:0 0 auto;padding:12px 22px 16px;\n border-top:1px solid var(--bs-border-color,#d7dbe0);\n background:var(--bs-body-bg,#fff)\n}\n.tcad-dialog .tcad-review{margin:0 0 8px}\n.tcad-dialog .tcad-confirm{margin:8px 0}\n.tcad-dialog .tcad-footer{justify-content:flex-start;gap:8px}\n.tcad-dialog .tcad-footer small{flex-basis:100%;font-size:.75rem}\n.tcad-dialog .tcad-primary{margin-inline-start:auto}\n.tcad-dialog .tcad-close{flex-shrink:0;min-width:42px}\n@media(max-width:700px){\n dialog.tcad-dialog{width:calc(100vw - 16px);max-width:calc(100vw - 16px);max-height:calc(100dvh - 16px);border-radius:12px}\n .tcad-dialog .tcad-panel{max-height:calc(100dvh - 16px)}\n .tcad-dialog .tcad-panel>.tcad-header,.tcad-dialog .tcad-form-body,.tcad-dialog .tcad-form-bottom{padding:12px}\n .tcad-dialog .tcad-select{padding:8px 12px}\n .tcad-dialog .tcad-header h3,.tcad-dialog .tcad-header h4{font-size:1rem}\n .tcad-dialog .tcad-footer .tcad-primary{min-width:0;flex:1}\n}\n@media(max-height:520px){\n .tcad-dialog .tcad-panel{overflow:auto}\n .tcad-dialog .tcad-form:not([hidden]){display:block;overflow:visible;flex-shrink:0}\n .tcad-dialog .tcad-form-body{overflow:visible}\n .tcad-dialog .tcad-form-bottom{position:sticky;bottom:0}\n}\n@media(prefers-reduced-motion:reduce){dialog.tcad-dialog[open]{animation:none}}\n")
    view.write_text(v)
    subprocess.run(['node','--check',str(js)],check=True)
    for cmd in ['view:clear','view:cache']:subprocess.run(['sudo','-u','user','php','artisan',cmd],check=True)
    compiled=[p for p in Path('storage/framework/views').glob('*.php') if str(view.resolve()) in p.read_text(errors='ignore')]
    if not compiled:raise RuntimeError('Compiled addon partial missing')
    for p in compiled:subprocess.run(['php','-l',str(p)],check=True)
    if hashlib.sha256(controller.read_bytes()).hexdigest()!=digest:raise RuntimeError('Unexpected controller change')
    print('SUCCESS: TISH CENTRAL ADDONS MODAL V5')
    print('BACKUP:',backup)
    print('NATIVE CENTERED MODAL; SCROLLABLE FORM; FIXED ACTIONS; SAVE LOGIC UNCHANGED')
except Exception:
    for p in files:shutil.copy2(backup/p.name,p)
    subprocess.run(['sudo','-u','user','php','artisan','view:clear'],check=False)
    raise
