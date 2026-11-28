@php($galleryRows = app(\App\Services\ProductGalleryService::class)->images((int) $product->id))
<section style="border:1px solid var(--border);border-radius:12px;padding:1rem;display:grid;gap:.75rem" aria-label="معرض صور المنتج">
    <div style="display:flex;justify-content:space-between;align-items:center;gap:.5rem;flex-wrap:wrap">
        <strong>معرض صور المنتج</strong>
        <small>{{ $galleryRows->count() }} / 5 صور إضافية</small>
    </div>
    <small>الصورة الرئيسية تبقى كما هي في المنيو ونقطة البيع. الصور الإضافية تظهر عند فتح تفاصيل المنتج.</small>
    @can('products.update')
    <form action="{{ route('products.gallery.update', $product) }}" method="POST" enctype="multipart/form-data" style="display:grid;gap:.75rem">
        @csrf
        <input type="hidden" name="return_query" value="{{ request('return_query', '') }}">
        @endcan
        <div style="display:grid;grid-template-columns:repeat(auto-fit,minmax(110px,1fr));gap:.65rem">
            @foreach($galleryRows as $row)
            <div style="border:1px solid var(--border);border-radius:10px;padding:.5rem;display:grid;gap:.4rem">
                @if($url = \App\Support\PublicImageUrl::url($row->path))
                <img src="{{ $url }}" alt="صورة إضافية {{ $loop->iteration }}" loading="lazy" style="width:100%;aspect-ratio:1;object-fit:contain;background:var(--surface);border-radius:6px">
                @endif
                @can('products.update')
                <label style="font-size:.85rem">الترتيب <input class="form-control" type="number" min="1" max="5" name="gallery_order[{{ $row->id }}]" value="{{ $loop->iteration }}" required></label>
                <label style="font-size:.85rem"><input type="checkbox" name="gallery_remove[]" value="{{ $row->id }}"> حذف عند الحفظ</label>
                @endcan
            </div>
            @endforeach
        </div>
        @can('products.update')
        <label>إضافة صور متعددة
            <input class="form-control" type="file" name="gallery_photos[]" accept="image/jpeg,image/png,image/webp" multiple>
        </label>
        <small>JPG / PNG / WebP — حتى 2MB لكل صورة، بحد أقصى 2400 × 2400 بكسل.</small>
        @foreach($errors->all() as $error)<small style="color:#b42318" role="alert">{{ $error }}</small>@endforeach
        <button type="submit" class="btn btn-gold">حفظ معرض الصور</button>
    </form>
    @endcan
</section>
