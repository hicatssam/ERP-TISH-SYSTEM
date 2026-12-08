#!/usr/bin/env bash
set -Eeuo pipefail
cd /home/user/htdocs/srv2185190.hstgr.cloud
I=resources/views/production/recipes/index.blade.php
F=resources/views/production/recipes/form.blade.php
C=app/Http/Controllers/Production/RecipeController.php
P=resources/views/production/recipes/modal-fields.blade.php
B=$(mktemp -d /root/tish-recipe-native-modal-XXXXXXXX)
for f in "$I" "$F" "$C"; do test -f "$f"; mkdir -p "$B/$(dirname "$f")"; cp -a "$f" "$B/$f"; done
test ! -e "$P"
rollback(){ trap - ERR; set +e; for f in "$I" "$F" "$C"; do cp -a "$B/$f" "$f"; done; rm -f "$P"; sudo -u user php artisan view:clear; echo "ROLLBACK: $B"; exit 1; }
trap rollback ERR
python3 - <<'PY'
from pathlib import Path
i=Path('resources/views/production/recipes/index.blade.php')
f=Path('resources/views/production/recipes/form.blade.php')
c=Path('app/Http/Controllers/Production/RecipeController.php')
p=Path('resources/views/production/recipes/modal-fields.blade.php')
s=i.read_text()
a=s.index("@can('recipes.manage')\n<dialog id=\"tish-recipe-dialog\"")
b=s.index('@endcan',a)+len('@endcan')
form=f.read_text()
start=form.index("@section('content')")+len("@section('content')")
end=form.index('@endsection',start)
body=form[start:end]
# reuse the complete form, template and original scripts/styles
body=body.replace('<form method="POST"','<form id="tish-native-recipe-form" method="POST"',1)
body=body.replace('@csrf','@csrf\n    <input type="hidden" name="recipe_modal" value="1">',1)
body=body.replace('<a class="btn btn-ghost" href="{{ route(\'production.recipes.index\') }}">إلغاء</a>','<button type="button" class="btn btn-ghost" data-recipe-close>إلغاء</button>')
p.write_text(body+'\n'+form[end+len('@endsection'):])
modal=r"""
@can('recipes.manage')
<dialog id="tish-recipe-dialog" dir="rtl" aria-labelledby="tish-recipe-title">
<div class="tish-recipe-head"><strong id="tish-recipe-title">إضافة وصفة جديدة</strong><button type="button" class="btn btn-outline" data-recipe-close aria-label="إغلاق">إغلاق ×</button></div>
<div class="tish-recipe-body">
@include('production.recipes.modal-fields',['recipe'=>null,'products'=>$modalProducts])
</div>
</dialog>
<style>
#tish-recipe-dialog{position:fixed!important;inset:0!important;margin:auto!important;width:min(1100px,94vw)!important;max-width:94vw!important;height:auto;max-height:90vh!important;padding:0;border:1px solid var(--border,#ddd);border-radius:16px;background:var(--card-bg,#fff);color:inherit;overflow:auto}
#tish-recipe-dialog::backdrop{background:rgba(0,0,0,.48)}
#tish-recipe-dialog .tish-recipe-head{position:sticky;top:0;z-index:2;background:var(--card-bg,#fff);display:flex;justify-content:space-between;align-items:center;padding:14px 20px;border-bottom:1px solid var(--border,#ddd)}
#tish-recipe-dialog .tish-recipe-body{padding:18px}
#tish-recipe-dialog .page-header{display:none}
</style>
<script>
document.addEventListener('DOMContentLoaded',function(){
 const link=document.getElementById('tish-recipe-open'),d=document.getElementById('tish-recipe-dialog');
 if(!link||!d||typeof d.showModal!=='function')return;
 link.addEventListener('click',function(e){if(e.ctrlKey||e.metaKey||e.altKey||e.shiftKey)return;e.preventDefault();d.showModal();});
 d.querySelectorAll('[data-recipe-close]').forEach(b=>b.addEventListener('click',()=>d.close()));
 if(@json((bool)old('recipe_modal')))d.showModal();
});
</script>
@endcan
"""
s=s[:a]+modal+s[b:]
i.write_text(s)
s=c.read_text()
anchor="return view('production.recipes.index', ["
if s.count(anchor)!=1: raise SystemExit('Unexpected recipe index controller')
s=s.replace(anchor,"""$modalProducts = $request->user()->can('recipes.manage')
            ? Product::query()->active()->with(['unitDefinition','activeVariants.size','activeVariants.attributeValues.attribute'])->orderByRaw('COALESCE(name_ar, name)')->get()
            : collect();

        return view('production.recipes.index', [
            'modalProducts' => $modalProducts,""")
# Keep ordinary creation behavior intact; modal returns to recipe list after success.
start=s.index('public function store(')
end=s.index('public function show(',start)
part=s[start:end]
anchor='return redirect()'
if part.count(anchor)!=1: raise SystemExit('Unexpected store redirect')
part=part.replace(anchor,"""if ($request->boolean('recipe_modal')) {
            return redirect()->route('production.recipes.index')->with('success','تم إنشاء مسودة الوصفة بنجاح.');
        }

        return redirect()""")
s=s[:start]+part+s[end:]
c.write_text(s)
PY
chown user:user "$P"
php -l "$C"
sudo -u user php artisan view:clear
sudo -u user php artisan view:cache
for f in "$I" "$P"; do
 COMPILED=$(sudo -u user php -r 'require "vendor/autoload.php"; $app=require "bootstrap/app.php"; $app->make(Illuminate\Contracts\Console\Kernel::class)->bootstrap(); echo $app->make("blade.compiler")->getCompiledPath(base_path($argv[1]));' "$f")
 test -f "$COMPILED"
 php -l "$COMPILED"
done
trap - ERR
echo "SUCCESS: NATIVE RECIPE MODAL DEPLOYED | BACKUP: $B"
