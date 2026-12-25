@php
    $galleryUrls = app(\App\Services\ProductGalleryService::class)->urls((int) $product['product_id']);
    $galleryEnglish = \App\Support\CustomerMenuLanguage::isEnglish();
@endphp
@if(count($galleryUrls))
@include('customer-menu.partials.css', ['bundle' => 'gallery'])
<div class="tish-gallery-controls" id="tishGalleryControls" hidden role="group" aria-label="{{ $galleryEnglish ? 'Product photos' : 'صور المنتج' }}">
    <button type="button" class="tish-gallery-arrow tish-gallery-prev" aria-label="{{ $galleryEnglish ? 'Previous photo' : 'الصورة السابقة' }}">‹</button>
    <button type="button" class="tish-gallery-arrow tish-gallery-next" aria-label="{{ $galleryEnglish ? 'Next photo' : 'الصورة التالية' }}">›</button>
    <div class="tish-gallery-dots"></div>
    <span class="tish-gallery-live" aria-live="polite" style="position:absolute;width:1px;height:1px;overflow:hidden;clip-path:inset(50%)"></span>
</div>
<script>
(() => {
    const media = document.getElementById('detailMedia');
    const controls = document.getElementById('tishGalleryControls');
    if (!media || !controls) return;
    const extras = {{ \Illuminate\Support\Js::from($galleryUrls) }};
    const name = {{ \Illuminate\Support\Js::from($product['name']) }};
    const photoLabel = {{ \Illuminate\Support\Js::from($galleryEnglish ? 'Photo' : 'صورة') }};
    const primary = {url: {{ \Illuminate\Support\Js::from(($product['cutout_image'] ?? null) ?: ($product['image'] ?? '')) }}, fallback: {{ \Illuminate\Support\Js::from(!empty($product['cutout_image']) ? ($product['image'] ?? '') : '') }}};
    const dots = controls.querySelector('.tish-gallery-dots');
    const live = controls.querySelector('.tish-gallery-live');
    let slides = [], current = 0, target = 0, generation = 0, variantId = null, start = null;
    const motion = !window.matchMedia('(prefers-reduced-motion: reduce)').matches;
    const unique = list => list.filter((entry,i,all) => entry.url && all.findIndex(other => other.url === entry.url) === i);
    function draw() {
        dots.replaceChildren();
        slides.forEach((_,i) => {
            const b = document.createElement('button');
            b.type = 'button'; b.className = 'tish-gallery-dot';
            b.setAttribute('aria-label', photoLabel + ' ' + (i+1));
            b.setAttribute('aria-current', String(i === current));
            b.addEventListener('click', () => show(i)); dots.append(b);
        });
        controls.hidden = slides.length < 2;
        live.textContent = photoLabel + ' ' + (current+1) + ' / ' + slides.length;
    }
    function show(index, animate = true) {
        if (!slides.length) return;
        target = (index + slides.length) % slides.length;
        const wanted = target, entry = slides[wanted], ticket = ++generation;
        const preload = new Image();
        let fallback = entry.fallback;
        preload.onload = () => {
            if (ticket !== generation) return;
            let img = media.querySelector(':scope > img');
            if (!img) { img = document.createElement('img'); media.prepend(img); }
            media.querySelector(':scope > .product-placeholder')?.remove();
            img.onerror = null;
            img.dataset.fallback = '';
            img.src = preload.src; img.alt = name; img.style.display = '';
            current = wanted;
            Array.from(dots.children).forEach((b,i) => b.setAttribute('aria-current',String(i===current)));
            live.textContent = photoLabel + ' ' + (current+1) + ' / ' + slides.length;
            if (motion && animate && img.animate) img.animate([{opacity:.25},{opacity:1}],{duration:260,easing:'ease-out'});
            document.dispatchEvent(new CustomEvent('tish:product-image-changed',{detail:{image:img}}));
        };
        preload.onerror = () => {
            if (ticket !== generation) return;
            if (fallback) {const next = fallback; fallback = ''; preload.src = next;}
            else {target = current; live.textContent = {{ \Illuminate\Support\Js::from($galleryEnglish ? 'Photo unavailable' : 'تعذر تحميل الصورة') }};}
        };
        preload.src = entry.url;
    }
    function setSlides(variant) {
        const v = variant?.image ? {url:variant.cutout_image || variant.image,fallback:variant.cutout_image ? variant.image : ''} : null;
        slides = unique([...(v ? [v] : []),primary,...extras.map(url => ({url,fallback:''}))]);
        current = target = 0; ++generation; draw();
    }
    setSlides(null);
    media.dataset.galleryActive = '1';
    if (!media.querySelector(':scope > img')) show(0,false);
    controls.querySelector('.tish-gallery-prev').addEventListener('click',() => show(target-1));
    controls.querySelector('.tish-gallery-next').addEventListener('click',() => show(target+1));
    controls.addEventListener('keydown',e => {if(e.key==='ArrowRight'||e.key==='ArrowLeft'){e.preventDefault();show(target+(e.key==='ArrowRight'?1:-1));}});
    media.addEventListener('touchstart',e => {if(e.touches.length===1&&!e.target.closest('button'))start={x:e.touches[0].clientX,y:e.touches[0].clientY};else start=null;},{passive:true});
    media.addEventListener('touchcancel',()=>{start=null;},{passive:true});
    media.addEventListener('touchend',e => {if(!start)return;const t=e.changedTouches[0],dx=t.clientX-start.x,dy=t.clientY-start.y;start=null;if(Math.abs(dx)>45&&Math.abs(dx)>Math.abs(dy)*1.5)show(target+(dx<0?1:-1));},{passive:true});
    window.TishProductGallery = {setVariant(variant) {
        const id = variant?.id ?? null;
        if (id === variantId) return;
        variantId = id; setSlides(variant); show(0,false);
    }};
})();
</script>
@endif
