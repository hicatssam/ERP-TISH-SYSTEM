#!/usr/bin/env bash
set -Eeuo pipefail
cd /home/user/htdocs/srv2185190.hstgr.cloud
C=app/Http/Controllers/Admin/TishProductAddonController.php
V=resources/views/admin/products/edit.blade.php
P=resources/views/admin/products/partials/tish-addon-delete.blade.php
B=$(mktemp -d /root/tish-addon-delete-XXXXXXXX)
for f in "$C" "$V"; do test -f "$f"; mkdir -p "$B/$(dirname "$f")"; cp -a "$f" "$B/$f"; done
test ! -e "$P"
rollback(){ trap - ERR; set +e; cp -a "$B/$C" "$C"; cp -a "$B/$V" "$V"; rm -f "$P"; sudo -u user php artisan view:clear; echo "ROLLBACK: $B"; exit 1; }
trap rollback ERR
python3 - <<'PY'
from pathlib import Path
p=Path('app/Http/Controllers/Admin/TishProductAddonController.php')
s=p.read_text()
old="'operation'=>'required|in:save,publish,disable',"
if s.count(old)!=1: raise SystemExit('Unexpected operation validation')
s=s.replace(old,"'operation'=>'required|in:save,publish,disable,delete',")
old="""$item->update(['is_active'=>false]);"""
if s.count(old)!=1: raise SystemExit('Unexpected disable anchor')
s=s.replace(old,"""if ($data['operation'] === 'delete') {
                            $request->validate(['confirm_delete'=>'accepted']);
                            if (DB::table('order_item_modifiers')->where('modifier_id',$item->id)->exists()) {
                                self::reject('لا يمكن حذف إضافة مرتبطة بطلب سابق. يمكنك تعطيلها.');
                            }
                            $item->update(['is_active'=>false]);
                            $item->delete();
                        } else {
                            $item->update(['is_active'=>false]);
                        }""")
# Existing controller already locks product, group and modifier, checks exclusive ownership,
# and recalculates group and product-link active status within its transaction.
p.write_text(s)
p=Path('resources/views/admin/products/edit.blade.php');s=p.read_text()
anchor="@include('admin.products.partials.tish-addons')"
if s.count(anchor)!=1: raise SystemExit('Unexpected addon include')
s=s.replace(anchor,anchor+"\n@include('admin.products.partials.tish-addon-delete')")
p.write_text(s)
PY
cat > "$P" <<'BLADE'
@php
$deleteActor=auth()->user();
$deleteOptions=collect();
if($deleteActor && $deleteActor->isAdmin() && $deleteActor->can('products.update')){
    $deleteOptions=\App\Models\ProductModifierGroup::query()->where('product_id',$product->id)->whereNull('product_variant_id')->with(['group.productLinks','group.modifiers'])->get()->filter(fn($link)=>$link->group && $link->group->productLinks->count()===1)->flatMap(fn($link)=>$link->group->modifiers)->filter(fn($m)=>empty($m->configuration['tish_replaced_by']))->unique('id');
}
$deleteUsed=$deleteOptions->isEmpty()?collect():\Illuminate\Support\Facades\DB::table('order_item_modifiers')->whereIn('modifier_id',$deleteOptions->pluck('id'))->distinct()->pluck('modifier_id')->map(fn($id)=>(int)$id);
@endphp
@if($deleteOptions->isNotEmpty())
<div id="tish-addon-delete-options" dir="rtl" style="margin:12px 0">
<h3>حذف الإضافات</h3>
@foreach($deleteOptions as $deleteOption)
<div data-tish-delete-id="{{ $deleteOption->id }}" style="margin:8px 0">
@if($deleteUsed->contains((int)$deleteOption->id))
<small> {{ $deleteOption->name_ar ?: $deleteOption->name }} — مرتبطة بطلب سابق؛ التعطيل فقط.</small>
@else
<form method="POST" action="{{ route('products.tish-addons.store',$product) }}" onsubmit="return confirm('هل تريد حذف هذه الإضافة من المنتج والمكتبة؟ لن يتم حذف المادة الخام أو الطلبات.')" style="display:inline-block">
@csrf
<input type="hidden" name="operation" value="delete">
<input type="hidden" name="modifier_id" value="{{ $deleteOption->id }}">
<input type="hidden" name="confirm_delete" value="1">
<button type="submit" class="btn btn-outline" style="color:#b91c1c;border:1px solid #b91c1c;margin:6px 0">حذف {{ $deleteOption->name_ar ?: $deleteOption->name }}</button>
</form>
@endif
</div>
@endforeach
</div>
<script>
(function(){
function place(){
 const box=document.getElementById('tish-addon-delete-options');if(!box)return;
 const forms=Array.from(document.querySelectorAll('form')).filter(f=>!box.contains(f));
 for(const node of Array.from(box.querySelectorAll('[data-tish-delete-id]'))){
   const f=forms.find(f=>{const id=f.querySelector('input[name="modifier_id"]'),op=f.querySelector('input[name="operation"]');return id&&op&&id.value===node.dataset.tishDeleteId&&['publish','disable'].includes(op.value);});
   if(f&&!f.parentElement.closest('form'))f.insertAdjacentElement('afterend',node);
 }
 if(!box.querySelector('[data-tish-delete-id]'))box.hidden=true;
}
if(document.readyState==='loading')document.addEventListener('DOMContentLoaded',place);else place();
})();
</script>
@endif
BLADE
chown user:user "$P"
php -l "$C"
sudo -u user php artisan view:clear
sudo -u user php artisan view:cache
trap - ERR
echo "SUCCESS: ADDON DELETE DEPLOYED | BACKUP: $B"
