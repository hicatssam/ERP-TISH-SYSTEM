@extends('layouts.app')
@section('title', 'المواد التي لها تاريخ انتهاء')
@section('page-title', 'المواد التي لها تاريخ انتهاء')

@push('styles')
<style>
.md-group{padding:0;margin:0;border:0;min-width:0}
.md-group legend{display:flex;width:100%;gap:10px;align-items:center;justify-content:space-between;padding:10px 14px;background:rgba(138,21,56,.05);font-weight:800;font-size:.9rem}
.md-group legend button{min-height:36px;padding:0 10px;border:0;background:none;color:var(--iv-main);font:inherit;font-size:.8rem;font-weight:700;cursor:pointer}
.md-list{display:grid;grid-template-columns:repeat(auto-fill,minmax(min(230px,100%),1fr))}
.md-list label{display:flex;gap:10px;align-items:center;min-height:46px;padding:6px 14px;border-bottom:1px solid var(--border);cursor:pointer}
.md-list label:has(:checked){font-weight:700}
.md-list input{width:20px;height:20px;accent-color:var(--iv-main);flex:0 0 auto}
.md-bar{position:sticky;bottom:0;z-index:5;display:flex;flex-wrap:wrap;gap:10px;align-items:center;justify-content:space-between;padding:12px 14px;border:1px solid var(--border);border-radius:14px;background:var(--surface);box-shadow:0 -6px 20px rgba(0,0,0,.06)}
@media (max-width:720px){.md-bar{bottom:calc(var(--tish-mobile-nav-height,0px) + env(safe-area-inset-bottom))}.md-bar .btn-gold{flex:1 1 100%}}
</style>
@endpush

@section('content')
@if($errors->any())<div class="alert alert-error" role="alert">{{ $errors->first() }}</div>@endif
@include('inventory.partials.ui')
<form class="iv" method="POST" action="{{ route('inventory.expiry.materials.update') }}" id="mdForm" data-confirm-bypass="1">
    @csrf @method('PUT')
    <input type="hidden" name="was" value="{{ $groups->flatten(1)->where('dated', true)->pluck('id')->implode(',') }}">
    <div class="iv-head"><div>
        <h1>أي مواد لها تاريخ انتهاء؟</h1>
        <p>علّم المواد التي تكتب تاريخ انتهائها. الباقي مثل الأكياس والكاسات لن يُطلب تاريخه في الجرد ولا في الاستلام، والرصيد لا يتغير.</p>
    </div></div>
    <input type="search" class="form-input iv-search" id="mdSearch" placeholder="ابحث عن مادة" aria-label="ابحث عن مادة" autocomplete="off">
    <div class="iv-panel">
        @forelse($groups as $category => $items)
            <fieldset class="md-group">
                <legend><span>{{ $category }}</span><button type="button" data-md-all></button></legend>
                <div class="md-list">
                    @foreach($items as $item)
                        <label data-md-name="{{ $item['name'] }}"><input type="checkbox" name="dated[]" value="{{ $item['id'] }}" @checked($item['dated'])> {{ $item['name'] }}</label>
                    @endforeach
                </div>
            </fieldset>
        @empty
            <div class="iv-empty">لا توجد مواد خام مفعّلة.</div>
        @endforelse
    </div>
    <div class="md-bar"><strong id="mdCount" aria-live="polite"></strong><button class="btn btn-gold" type="submit">حفظ</button></div>
</form>
@endsection

@push('scripts')
<script>
(() => {
    const form = document.getElementById('mdForm');
    const groups = [...form.querySelectorAll('.md-group')];
    const shown = (group) => [...group.querySelectorAll('label:not([hidden]) input')];
    function paint() {
        const boxes = [...form.querySelectorAll('[name="dated[]"]')];
        document.getElementById('mdCount').textContent = `${boxes.filter((box) => box.checked).length} من ${boxes.length} مادة لها تاريخ انتهاء`;
        groups.forEach((group) => {
            group.querySelector('[data-md-all]').textContent = shown(group).every((box) => box.checked) ? 'إلغاء الكل' : 'تحديد الكل';
        });
    }
    form.addEventListener('change', paint);
    form.addEventListener('click', (event) => {
        const all = event.target.closest('[data-md-all]');
        if (!all) return;
        const boxes = shown(all.closest('.md-group'));
        const on = !boxes.every((box) => box.checked);
        boxes.forEach((box) => { box.checked = on; });
        paint();
    });
    document.getElementById('mdSearch').addEventListener('input', (event) => {
        const words = event.target.value.trim();
        groups.forEach((group) => {
            group.querySelectorAll('[data-md-name]').forEach((label) => { label.hidden = !label.dataset.mdName.includes(words); });
            group.hidden = !group.querySelector('label:not([hidden])');
        });
        paint();
    });
    document.getElementById('mdSearch').addEventListener('keydown', (event) => { if (event.key === 'Enter') event.preventDefault(); });
    paint();
})();
</script>
@endpush
