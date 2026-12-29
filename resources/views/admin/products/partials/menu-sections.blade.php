{{-- What the customer menu offers under every item: one row for a section, and any item may differ. --}}
@php
    $menuSections = \App\Support\MenuSuggestions::panel();
    $sectionName = fn ($category) => $category->name_ar ?: $category->name;
@endphp
<section class="ac-panel ms-panel" id="menu-sections">
    <h2>ما الذي يُعرض مع كل صنف؟</h2>
    <p class="ms-help">حدّد الأقسام التي تظهر للزبون تحت أصناف كل قسم. القسم الذي لا يُحدَّد له شيء لا يعرض أي إضافات، مثل المشروبات. الأصناف المرتبطة بوجبة معينة تبقى كما هي.</p>
    @if(session('menu_sections_status'))<p class="ms-done" role="status">{{ session('menu_sections_status') }}</p>@endif
    @if($errors->hasAny(['sections', 'sections.*', 'own.*', 'items.*']))<p class="ms-done" role="alert">{{ $errors->first() }}</p>@endif
    <form method="POST" action="{{ route('products.addons.central.store') }}" data-confirm-bypass="1">
        @csrf
        <input type="hidden" name="operation" value="menu_sections_save">
        @foreach($menuSections['categories'] as $category)
            <fieldset class="ms-row">
                <legend>مع <strong>{{ $sectionName($category) }}</strong></legend>
                <input type="hidden" name="sections[{{ $category->id }}][]" value="">
                <div class="ms-chips">
                    @foreach($menuSections['categories'] as $offer)
                        @continue($offer->id === $category->id)
                        <label><input type="checkbox" name="sections[{{ $category->id }}][]" value="{{ $offer->id }}" @checked(in_array($offer->id, $menuSections['sections'][$category->id], true))><span>{{ $sectionName($offer) }}</span></label>
                    @endforeach
                </div>
                @php($different = $category->products->whereIn('id', array_keys($menuSections['products']))->count())
                <details @if($different) open @endif>
                    <summary>صنف مختلف عن باقي القسم؟ <small>{{ $different ? $different.' مختلف' : 'كلها مثل القسم' }}</small></summary>
                    @foreach($category->products as $product)
                        @php($own = $menuSections['products'][$product->id] ?? null)
                        <div class="ms-item">
                            <label class="ms-own"><input type="checkbox" name="own[]" value="{{ $product->id }}" @checked($own !== null) data-ms-own><span>{{ $product->name_ar ?: $product->name }}</span></label>
                            <div class="ms-chips" @if($own === null) hidden @endif>
                                @foreach($menuSections['categories'] as $offer)
                                    <label><input type="checkbox" name="items[{{ $product->id }}][]" value="{{ $offer->id }}" @checked(in_array($offer->id, $own ?? $menuSections['sections'][$category->id], true)) @disabled($own === null)><span>{{ $sectionName($offer) }}</span></label>
                                @endforeach
                            </div>
                        </div>
                    @endforeach
                </details>
            </fieldset>
        @endforeach
        <button class="t5085-open">حفظ</button>
    </form>
</section>
<style>
.ms-panel h2{font-size:18px;margin:0 0 5px}
.ms-help{margin:0 0 14px;color:#82717a;font-size:13px;line-height:1.7}
.ms-done{padding:10px 14px;border-radius:8px;background:#e8f5ec;color:#14532d}
.ms-row{margin:0 0 10px;padding:10px 14px 12px;border:1px solid #e9e0e4;border-radius:11px;min-width:0}
.ms-row legend{padding:0 6px;font-size:14px}
.ms-chips{display:flex;flex-wrap:wrap;gap:8px}
.ms-chips[hidden]{display:none}
.ms-chips label{position:relative;cursor:pointer}
.ms-chips input{position:absolute;inset:0;opacity:0;cursor:pointer}
.ms-chips span{display:block;padding:9px 14px;border:1px solid #dcd1d6;border-radius:99px;font-size:13px}
.ms-chips input:checked+span{border-color:#98143c;background:#98143c;color:#fff}
.ms-chips input:checked+span::before{content:'✓ '}
.ms-chips input:focus-visible+span{outline:2px solid #98143c;outline-offset:2px}
.ms-row details{margin-top:10px;font-size:13px}
.ms-row summary{cursor:pointer;color:#98143c;padding:6px 0}
.ms-row summary small{color:#82717a}
.ms-item{padding:8px 0;border-top:1px solid #f0e8eb}
.ms-own{display:flex;align-items:center;gap:8px;min-height:32px;cursor:pointer}
.ms-item .ms-chips{margin:8px 0 4px}
</style>
<script>
document.querySelectorAll('[data-ms-own]').forEach(box=>box.addEventListener('change',()=>{
    const chips=box.closest('.ms-item').querySelector('.ms-chips');
    chips.hidden=!box.checked;
    chips.querySelectorAll('input').forEach(input=>{input.disabled=!box.checked;});
}));
</script>
