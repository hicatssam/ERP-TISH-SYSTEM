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
