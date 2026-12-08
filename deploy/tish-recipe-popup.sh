#!/usr/bin/env bash
set -Eeuo pipefail
cd /home/user/htdocs/srv2185190.hstgr.cloud
I=resources/views/production/recipes/index.blade.php
F=resources/views/production/recipes/form.blade.php
O=app/Http/Controllers/Production/ProductionOrderController.php
B=$(mktemp -d /root/tish-recipe-modal-XXXXXXXX)
for f in "$I" "$F" "$O"; do test -f "$f"; mkdir -p "$B/$(dirname "$f")"; cp -a "$f" "$B/$f"; done
rollback(){ trap - ERR; set +e; for f in "$I" "$F" "$O"; do cp -a "$B/$f" "$f"; done; sudo -u user php artisan view:clear; echo "ROLLBACK: $B"; exit 1; }
trap rollback ERR
python3 - <<'PY'
from pathlib import Path
p=Path('app/Http/Controllers/Production/ProductionOrderController.php')
s=p.read_text()
a=s.index('public function create(')
b=s.index('public function store(',a)
part=s[a:b]
old="'outputUnit',"
if part.count(old)!=1: raise SystemExit('Unexpected production create relation')
s=s[:a]+part.replace(old,'')+s[b:]
p.write_text(s)
p=Path('resources/views/production/recipes/index.blade.php')
s=p.read_text()
old='<a href="{{ route(\'production.recipes.create\') }}" class="btn btn-gold">+ إضافة وصفة</a>'
if s.count(old)!=1: raise SystemExit('Unexpected recipe create button')
s=s.replace(old,'''<a id="tish-recipe-open" href="{{ route('production.recipes.create') }}" class="btn btn-gold">+ إضافة وصفة</a>''')
anchor='@endsection'
if s.count(anchor)!=1: raise SystemExit('Unexpected index section')
s=s.replace(anchor,r"""
@can('recipes.manage')
<dialog id="tish-recipe-dialog" dir="rtl" style="width:min(1100px,96vw);max-width:96vw;height:min(850px,92vh);max-height:92vh;padding:0;border:1px solid var(--border,#ddd);border-radius:16px;background:var(--card-bg,#fff);color:inherit;overflow:hidden">
<div style="height:100%;display:flex;flex-direction:column">
<div style="display:flex;justify-content:space-between;align-items:center;padding:14px 20px;border-bottom:1px solid var(--border,#ddd)">
<strong style="font-size:18px">إضافة وصفة جديدة</strong>
<button type="button" class="btn btn-outline" id="tish-recipe-close" aria-label="إغلاق">إغلاق ×</button>
</div>
<iframe id="tish-recipe-frame" title="نموذج إضافة وصفة" style="width:100%;flex:1;min-height:0;border:0;background:white"></iframe>
</div>
</dialog>
<style>#tish-recipe-dialog::backdrop{background:rgba(0,0,0,.48)}</style>
<script>
(function(){
 const link=document.getElementById('tish-recipe-open'),dialog=document.getElementById('tish-recipe-dialog'),frame=document.getElementById('tish-recipe-frame');
 if(!link||!dialog||!frame||typeof dialog.showModal!=='function')return;
 let loaded=false;
 link.addEventListener('click',function(e){
 if(e.ctrlKey||e.metaKey||e.shiftKey||e.altKey)return;
 e.preventDefault();
 if(!loaded){const url=new URL(link.href,location.href);url.searchParams.set('recipe_popup','1');frame.src=url.href;loaded=true;}
 dialog.showModal();
 });
 document.getElementById('tish-recipe-close').addEventListener('click',()=>dialog.close());
 // The iframe retains its draft when closed. Refresh the list explicitly after saving.
 window.addEventListener('message',function(e){
 if(e.origin!==location.origin||e.source!==frame.contentWindow||e.data!=='tish-recipe-saved')return;
 dialog.close();location.reload();
 });
 frame.addEventListener('load',function(){
 try{
 const url=new URL(frame.contentWindow.location.href);
 const base=new URL(link.href,location.href);
 if(url.origin===location.origin && /^\/recipes\/[0-9]+\/?$/.test(url.pathname) && url.pathname!==base.pathname){dialog.close();location.reload();}
 }catch(e){}
 });
})();
</script>
@endcan

"""+anchor)
p.write_text(s)
p=Path('resources/views/production/recipes/form.blade.php')
s=p.read_text()
# Preserve existing full-page form and all of its JS; only use a light layout when embedded.
old="@extends('layouts.app')"
if s.count(old)!=1: raise SystemExit('Unexpected recipe form layout')
s=s.replace(old,"@extends(request()->boolean('recipe_popup') && !$recipe ? 'layouts.tish-recipe-popup' : 'layouts.app')")
p.write_text(s)
PY
P=resources/views/layouts/tish-recipe-popup.blade.php
test ! -e "$P" || { echo "Popup layout already exists"; false; }
cat > "$P" <<'BLADE'
<!doctype html>
<html lang="ar" dir="rtl"><head><meta charset="utf-8"><meta name="viewport" content="width=device-width,initial-scale=1"><title>إضافة وصفة</title>
<style>
*{box-sizing:border-box}body{margin:0;padding:18px;font-family:Arial,sans-serif;color:#30242a;background:#faf7f8;--border:#e8dce0}.page-header{display:none}.card{border:1px solid var(--border);border-radius:12px;background:white}.card-header,.card-body,.card-footer{padding:14px}.card-header{border-bottom:1px solid var(--border);font-weight:bold}.form-grid{display:grid;grid-template-columns:repeat(2,minmax(0,1fr));gap:14px}.form-label{display:block;font-weight:600;margin-bottom:6px}.form-input{width:100%;padding:10px;border:1px solid var(--border);border-radius:8px;font:inherit;background:white;color:inherit}.btn{display:inline-block;padding:10px 14px;border-radius:8px;border:1px solid #8d153b;color:#8d153b;background:white;text-decoration:none;cursor:pointer;font:inherit}.btn-gold{background:#8d153b;color:white}.alert-danger{background:#fee2e2;padding:12px;border-radius:8px;color:#991b1b}small{color:#71656a}@media(max-width:600px){.form-grid{grid-template-columns:1fr}}
</style>@stack('styles')</head><body>@yield('content')@stack('scripts')
<script>
document.addEventListener('DOMContentLoaded',function(){
 const form=document.querySelector('form[method="POST"]');
 if(form){
 const url=new URL(form.action,location.href);url.searchParams.set('recipe_popup','1');form.action=url.href;
 }
 document.querySelectorAll('a.btn-ghost').forEach(a=>{a.addEventListener('click',function(e){if(window.parent!==window){e.preventDefault();window.parent.document.getElementById('tish-recipe-dialog')?.close();}});});
});
</script></body></html>
BLADE
chown user:user "$P"
php -l "$O"
sudo -u user php artisan view:clear
sudo -u user php artisan view:cache
for f in "$I" "$F" "$P"; do
 COMPILED=$(sudo -u user php -r 'require "vendor/autoload.php"; $app=require "bootstrap/app.php"; $app->make(Illuminate\Contracts\Console\Kernel::class)->bootstrap(); $c=$app->make("blade.compiler"); echo $c->getCompiledPath(base_path($argv[1]));' "$f")
 test -f "$COMPILED"
 php -l "$COMPILED"
done
trap - ERR
echo "SUCCESS: RECIPE POPUP AND PRODUCTION CREATE FIX | BACKUP: $B"
