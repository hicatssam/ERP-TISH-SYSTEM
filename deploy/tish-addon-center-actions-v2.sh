#!/usr/bin/env bash
set -Eeuo pipefail
cd /home/user/htdocs/srv2185190.hstgr.cloud
V=resources/views/admin/products/addons-center.blade.php
C=app/Http/Controllers/Admin/TishAddonCenterController.php
B=$(mktemp -d /root/tish-addon-center-actions-XXXXXXXX)
cp -a "$V" "$B/view"
cp -a "$C" "$B/controller"
rollback(){ trap - ERR; set +e; cp -a "$B/view" "$V"; cp -a "$B/controller" "$C"; sudo -u user php artisan view:clear; sudo -u user php artisan view:cache; echo "ROLLBACK: $B"; exit 1; }
trap rollback ERR
python3 - <<'PY'
from pathlib import Path
p=Path('app/Http/Controllers/Admin/TishAddonCenterController.php')
s=p.read_text()
anchor='$addons=$q->orderBy('
if s.count(anchor)!=1: raise SystemExit('Unexpected query anchor')
s=s.replace(anchor,r"""// Hide only demonstrably superseded versions, never all disabled options.
  $previousIds=Modifier::withTrashed()->get(['id','configuration'])->flatMap(fn($m)=>[
      (int)($m->configuration['tish_revision_of']??0),
      (int)($m->configuration['tish_unit_fix_from']??0)
  ])->filter()->unique()->values();
  $q->where(fn($query)=>$query->where('is_active',true)->orWhereNotIn('id',$previousIds));
  $addons=$q->orderBy(""")
p.write_text(s)
p=Path('resources/views/admin/products/addons-center.blade.php')
s=p.read_text()
if 'data-central-addon-delete' in s: raise SystemExit('Already installed')
anchor='</td></tr>\n@empty'
if s.count(anchor)!=1: raise SystemExit('Unexpected table row anchor')
s=s.replace(anchor,r"""
@if($a->group?->productLinks->count()===1 && $a->group->productLinks->first()->product && $a->group->productLinks->first()->product_variant_id===null)
@if(!\Illuminate\Support\Facades\DB::table('order_item_modifiers')->where('modifier_id',$a->id)->exists())
<form data-central-addon-delete method="POST" action="{{ route('products.tish-addons.store',$a->group->productLinks->first()->product) }}" onsubmit="return confirm('هل تريد حذف هذه الإضافة؟')" style="display:inline-block">
@csrf
<input type="hidden" name="operation" value="delete">
<input type="hidden" name="modifier_id" value="{{ $a->id }}">
<input type="hidden" name="confirm_delete" value="1">
<input type="hidden" name="central_revision" value="1">
<button type="submit" class="btn btn-outline" style="color:#b91c1c;border-color:#b91c1c;margin:3px">حذف</button>
</form>
@endif
@endif
</td></tr>
@empty""")
p.write_text(s)
PY
php -l "$C"
sudo -u user php artisan view:clear
sudo -u user php artisan view:cache
echo "=== COMPILED BLADE PHP SYNTAX ==="
COMPILED=$(sudo -u user php -r 'require "vendor/autoload.php"; $app=require "bootstrap/app.php"; $app->make(Illuminate\Contracts\Console\Kernel::class)->bootstrap(); $path=resource_path("views/admin/products/addons-center.blade.php"); $compiler=$app->make("blade.compiler"); $compiler->compile($path); echo $compiler->getCompiledPath($path);')
test -f "$COMPILED"
php -l "$COMPILED"
trap - ERR
echo "SUCCESS: CENTRAL ADDON ACTIONS DEPLOYED | BACKUP: $B"
