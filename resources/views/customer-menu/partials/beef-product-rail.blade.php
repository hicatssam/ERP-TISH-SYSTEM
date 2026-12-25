

{{-- TISH-BEEF-CINEMATIC-V515 --}}

@php
    $beefId = (int) $product['product_id'];

    $beefItems = collect($menuItems ?? [])
        ->filter(fn ($row) =>
            (int) ($row['category_id'] ?? 0) === 1
            && (
                (int) $row['product_id'] === $beefId
                || (
                    ($row['available'] ?? false)
                    && !($row['meal_closed'] ?? false)
                )
            )
        )
        ->unique('product_id')
        ->values();

    $beefCount = $beefItems->count();

    $beefIndex = $beefItems->search(
        fn ($row) =>
            (int) $row['product_id'] === $beefId
    );

    $beefEn =
        \App\Support\CustomerMenuLanguage::isEnglish();
@endphp

@if(
    (int) ($product['category_id'] ?? 0) === 1
    && $beefCount > 1
    && $beefIndex !== false
)

@php
    $beefPrev = ($beefIndex - 1 + $beefCount)
        % $beefCount;

    $beefNext = ($beefIndex + 1)
        % $beefCount;

    $beefVisible = array_unique([
        $beefPrev, $beefIndex, $beefNext
    ]);

    $beefUrl = fn ($row) => route(
        'customer-menu.product.show',
        [$location->code, $row['product_id']]
    );
@endphp

{{-- Only use real transparent product assets for depth. --}}

@if(
    $beefCount > 2
    && !empty($product['cutout_image'])
    && !empty($beefItems[$beefPrev]['cutout_image'])
    && !empty($beefItems[$beefNext]['cutout_image'])
)
<div class="tish-beef-depth" aria-hidden="true">
    <img class="tish-beef-ghost previous"
         src="{{ $beefItems[$beefPrev]['cutout_image'] }}"
         alt="" decoding="async">
    <img class="tish-beef-ghost next"
         src="{{ $beefItems[$beefNext]['cutout_image'] }}"
         alt="" decoding="async">
</div>
@endif

<nav id="tishBeefRail"
     data-product="{{ $beefId }}"
     data-branch="{{ $location->code }}"
     aria-label="{{ $beefEn ? 'Beef burgers' : 'برجر اللحم' }}">

    <a class="beef-arrow"
       data-direction="previous"
       data-switch="{{ $beefItems[$beefPrev]['product_id'] }}"
       href="{{ $beefUrl($beefItems[$beefPrev]) }}"
       aria-label="{{ $beefEn ? 'Previous burger' : 'البرجر السابق' }}">
        <i class="fa-solid fa-chevron-up"
           aria-hidden="true"></i>
    </a>

    @foreach($beefVisible as $i)

        @php($burger = $beefItems[$i])

        <a class="beef-thumb"
           data-switch="{{ $burger['product_id'] }}"
           data-depth-src="{{ ($burger['cutout_image'] ?? '') ?: ($burger['image'] ?? '') }}"
           data-depth-cutout="{{ !empty($burger['cutout_image']) ? 1 : 0 }}"

           href="{{ $beefUrl($burger) }}"
           aria-label="{{ $burger['name'] }}"
           @if($i === $beefIndex)
               aria-current="page"
           @endif>

            @if(!empty($burger['image']))
                <img src="{{ $burger['image_small'] ?? $burger['image'] }}"
                     alt=""
                     width="44"
                     height="44"
                     loading="lazy"
                     decoding="async">
            @else
                {{ mb_substr($burger['name'],0,1) }}
            @endif
        </a>

    @endforeach

    <a class="beef-arrow"
       data-direction="next"
       data-switch="{{ $beefItems[$beefNext]['product_id'] }}"
       href="{{ $beefUrl($beefItems[$beefNext]) }}"
       aria-label="{{ $beefEn ? 'Next burger' : 'البرجر التالي' }}">
        <i class="fa-solid fa-chevron-down"
           aria-hidden="true"></i>
    </a>

    <small class="beef-counter" dir="ltr">
        {{ $beefIndex + 1 }}/{{ $beefCount }}
    </small>

</nav>

<style id="tish-beef-cinematic-v515">

html body.tish-paper #detailMedia:has(>#tishBeefRail){
    overflow:visible!important;
    isolation:isolate;
    touch-action:pan-y pinch-zoom;
    view-transition-name:tish-beef-stage;
}

html body.tish-paper
#detailMedia:has(>#tishBeefRail) > img{
    view-transition-name:tish-beef-photo;
    z-index:2!important;
}

/* Real product depth, only when cutouts exist. */

#detailMedia > .tish-beef-depth{
    position:absolute!important;
    inset:0!important;
    z-index:1;
    pointer-events:none!important;
}

html body.tish-paper
#detailMedia .tish-beef-ghost{
    position:absolute!important;
    width:45%!important;
    height:45%!important;
    object-fit:contain!important;
    opacity:.7;
    pointer-events:none!important;
    margin:0!important;
}

html body.tish-paper
#detailMedia .tish-beef-ghost.previous{
    left:4%!important;
    top:8%!important;
    transform:rotate(-12deg)!important;
}

html body.tish-paper
#detailMedia .tish-beef-ghost.next{
    right:4%!important;
    bottom:13%!important;
    transform:rotate(10deg)!important;
}

/* Vertical torn-paper product selector. */

html body.tish-paper
#detailMedia > #tishBeefRail{

    position:absolute!important;
    right:-43px;
    top:50%;

    transform:translateY(-50%);

    display:flex!important;
    flex-direction:column;
    align-items:center;
    gap:3px;

    width:48px;
    padding:4px 2px;

    background:none!important;
    isolation:isolate;

    box-sizing:border-box;
    z-index:11;
}

#tishBeefRail::before{

    content:"";
    position:absolute;
    inset:0;
    z-index:-1;

    background:
        linear-gradient(#c5a06b22,#c5a06b22),
        url('/assets/tish-paper/light-1/category-ivory.webp')
        center/260% 260% no-repeat,
        #e6cba3;

    clip-path:polygon(
        0 2%,25% 0%,51% 2%,75% 0%,
        100% 2%,98% 25%,100% 49%,
        98% 75%,100% 98%,75% 100%,
        50% 98%,25% 100%,0 98%,
        2% 75%,0 50%,2% 25%
    );

    pointer-events:none;
}

html body.tish-paper #tishBeefRail a{

    display:flex!important;
    align-items:center;
    justify-content:center;

    position:relative!important;
    inset:auto!important;

    flex-shrink:0;
    margin:0!important;
    padding:0!important;

    color:#a71910!important;
    text-decoration:none!important;
    touch-action:manipulation;
}

#tishBeefRail .beef-arrow{
    width:44px;
    height:36px;
    font-size:15px;
}

#tishBeefRail .beef-thumb{

    width:44px;
    height:44px;

    border:2px solid transparent;
    border-radius:50%;

    box-sizing:border-box;
    overflow:hidden;

    opacity:.65;
    transform:scale(.86);
}

#tishBeefRail .beef-thumb[aria-current="page"]{

    opacity:1;
    transform:scale(1);

    border-color:#ad190e!important;
    background:#ad190e;

    filter:drop-shadow(0 2px 2px #60261e30);
}

html body.tish-paper
#detailMedia #tishBeefRail img{

    position:static!important;
    width:100%!important;
    height:100%!important;
    object-fit:contain!important;
    border-radius:50%!important;
    transform:none!important;
    margin:0!important;
    padding:0!important;
}

#tishBeefRail .beef-counter{
    color:#ad190e!important;
    font-size:11px;
    font-weight:900;
    padding-bottom:3px;
}

#tishBeefRail a:focus-visible{
    outline:2px dashed #a71910;
    outline-offset:1px;
}

#tishBeefRail[aria-busy="true"]{
    opacity:.7;
    pointer-events:none;
}

/* Paper transition between real product pages. */

@view-transition {
    navigation:auto;
}

::view-transition-old(root),
::view-transition-new(root){
    animation-duration:.16s;
}

::view-transition-old(tish-beef-stage),
::view-transition-new(tish-beef-stage){
    animation-duration:.18s;
}

::view-transition-old(tish-beef-photo){
    animation:beefPhotoOutV515 .20s ease-in both;
}

::view-transition-new(tish-beef-photo){
    animation:beefPhotoInV515 .30s
        cubic-bezier(.22,.75,.25,1) both;
}

@keyframes beefPhotoOutV515{
    to{
        opacity:0;
        transform:translateY(-12px) scale(.94);
    }
}

@keyframes beefPhotoInV515{
    from{
        opacity:0;
        transform:translateY(12px) scale(.94);
    }
    to{
        opacity:1;
        transform:translateY(0) scale(1);
    }
}

#tishBeefNotice{

    position:fixed;
    left:50%;
    top:65px;

    transform:translateX(-50%);

    z-index:10030;

    width:max-content;
    max-width:88vw;

    padding:9px 14px;

    background:#f4e4c8;
    color:#543622;

    font-size:12px;
    font-weight:800;

    text-align:center;

    box-shadow:0 3px 8px #4b291e30;
}

@media(min-width:900px){

    html body.tish-paper
    #detailMedia > #tishBeefRail{
        right:0;
        width:54px;
    }
}

@media(max-width:600px){

    html.tish-fixed-meal-v500
    body.tish-product-page
    .tish-detail-sheet > #detailMedia:has(>#tishBeefRail){

        width:min(var(--tish-meal-hero),62vw)!important;
        height:min(var(--tish-meal-hero),62vw)!important;
    }
}

@media(max-width:600px) and (max-height:740px){

    #tishBeefRail .beef-thumb:not([aria-current="page"]){
        display:none!important;
    }
}

@media(prefers-reduced-motion:reduce){

    ::view-transition-old(*),
    ::view-transition-new(*){
        animation-duration:0s!important;
    }
}

</style>

<script>
(function(){

    function init(){

        const rail=document.getElementById('tishBeefRail');
        const media=document.getElementById('detailMedia');

        if(!rail || !media || rail.dataset.ready)return;

        rail.dataset.ready='1';

        const en=document.documentElement.lang
            .toLowerCase().startsWith('en');

        const t=(ar,enText)=>en?enText:ar;

        const product=String(rail.dataset.product);

        const key='tish.beef.transfer.v515.'+
            rail.dataset.branch;

        let busy=false;
        let gesture=null;

        function notice(message){

            document.getElementById(
                'tishBeefNotice'
            )?.remove();

            const el=document.createElement('div');

            el.id='tishBeefNotice';
            el.setAttribute('role','status');
            el.textContent=message;

            document.body.appendChild(el);

            setTimeout(()=>el.remove(),3000);
        }

        function bridge(){
            return window.TishBeefSideDraftV515
                || window.TishBeefSideDraft;
        }

        function readChoices(){

            if(typeof modifierGroups==='undefined' ||
               typeof selectedModifiers==='undefined' ||
               typeof qty==='undefined' ||
               !bridge()){

                throw new Error('Selection engine unavailable');
            }

            const modifiers=[];

            for(const group of modifierGroups){

                for(const mod of group.modifiers||[]){

                    const count=Number(
                        selectedModifiers[mod.id]||0
                    );

                    if(count>0){

                        modifiers.push({
                            group:String(group.id),
                            id:String(mod.id),
                            count
                        });
                    }
                }
            }

            return {
                qty:Number(qty),
                modifiers,
                sides:bridge().read()
            };
        }

        function switchProduct(link){

            if(!link || busy)return;

            const destination=String(link.dataset.switch);

            if(destination===product)return;

            const url=new URL(link.href,location.href);

            if(url.origin!==location.origin)return;

            const transfer=Date.now().toString(36)
                +Math.random().toString(36).slice(2);

            try{

                const draft={
                    token:transfer,
                    to:destination,
                    created:Date.now(),
                    ...readChoices()
                };

                sessionStorage.setItem(
                    key,JSON.stringify(draft)
                );

                url.searchParams.set(
                    'tish_beef_transfer',transfer
                );

            }catch(error){

                notice(t(
                    'تعذر حفظ الاختيارات. أعد المحاولة.',
                    'Could not retain choices. Try again.'
                ));

                return;
            }

            const from=new URL(location.href)
                .searchParams.get('menu_from');

            if(from==='home'){
                url.searchParams.set('menu_from','home');
            }

            busy=true;
            rail.setAttribute('aria-busy','true');

            location.assign(url.href);
        }

        rail.addEventListener('click',event=>{

            const link=event.target.closest('a[data-switch]');

            if(!link)return;

            if(event.ctrlKey || event.metaKey ||
               event.shiftKey || event.altKey)return;

            event.preventDefault();

            switchProduct(link);
        });

        
        /* TISH-BEEF-DRAG-V517 */

        const layer=document.createElement('div');

        layer.className='beef-drag-depth';
        layer.setAttribute('aria-hidden','true');

        const nextSide=en?1:-1;
        const ghosts=[];

        for(const direction of ['previous','next']){

            const arrow=rail.querySelector(
                `[data-direction="${direction}"]`
            );

            const thumb=[...rail.querySelectorAll(
                '.beef-thumb'
            )].find(a=>

                a.dataset.switch===arrow?.dataset.switch

            );

            if(!thumb?.dataset.depthSrc)continue;

            const image=document.createElement('img');

            image.alt='';
            image.draggable=false;
            image.decoding='async';

            image.className='beef-depth-photo';

            if(thumb.dataset.depthCutout==='1'){
                image.classList.add('is-cutout');
            }

            image.addEventListener('error',()=>{

                const original=thumb.querySelector('img');

                const fallback=original?.src;

                if(fallback && image.src!==fallback){

                    image.classList.remove('is-cutout');
                    image.src=fallback;

                }else{

                    image.hidden=true;
                }

            });

            image.src=thumb.dataset.depthSrc;

            layer.appendChild(image);

            ghosts.push({
                image,
                direction,
                side:direction==='next'
                    ?nextSide:-nextSide
            });
        }

        media.appendChild(layer);

        const activeThumb=rail.querySelector(
            '[aria-current="page"]'
        );

        const transparent=
            activeThumb?.dataset.depthCutout==='1';

        media.dataset.beefCutout=
            transparent?'1':'0';

        media.classList.add('beef-3d-ready');

        let dragging=false;

        function paint(dx){

            const width=media.clientWidth||1;

            const progress=Math.min(
                1,Math.abs(dx)/(width*.45)
            );

            const incoming=dx>0?-1:1;

            media.style.setProperty(
                '--beef-shift',
                (dx*.40)+'px'
            );

            media.style.setProperty(
                '--beef-scale',
                String(1-progress*.12)
            );

            for(const ghost of ghosts){

                const approaching=
                    ghost.side===incoming && dx!==0;

                const x=ghost.side*width*.31
                    +(approaching?dx*.27:0);

                const scale=approaching
                    ? .78+progress*.40
                    : .78-progress*.10;

                const rotate=ghost.side*
                    (13-progress*7);

                ghost.image.style.transform=
                    `translate(-50%,-50%)
                     translateX(${x}px)
                     rotateY(${rotate}deg)
                     scale(${scale})`;

                ghost.image.style.opacity=
                    approaching
                    ?String(progress*.95)
                    :'0';
            }
        }

        function reset(){

            gesture=null;
            dragging=false;

            media.classList.remove(
                'beef-is-dragging'
            );

            paint(0);
        }

        paint(0);

        media.addEventListener(
            'pointerdown',event=>{

                if(busy || !event.isPrimary)return;

                if(event.pointerType==='mouse' &&
                   event.button!==0)return;

                if(event.target.closest(
                    'button,a,#tishPaperStickers,#tishBeefRail'
                ))return;

                const gallery=document.getElementById(
                    'tishGalleryControls'
                );

                if(gallery && !gallery.hidden &&
                   gallery.getClientRects().length){

                    return;
                }

                gesture={
                    id:event.pointerId,
                    x:event.clientX,
                    y:event.clientY
                };

            },{passive:true}
        );

        media.addEventListener(
            'pointermove',event=>{

                if(!gesture ||
                   gesture.id!==event.pointerId)return;

                const dx=event.clientX-gesture.x;
                const dy=event.clientY-gesture.y;

                if(!dragging){

                    if(Math.abs(dy)>12 &&
                       Math.abs(dy)>Math.abs(dx)){

                        reset();
                        return;
                    }

                    if(Math.abs(dx)<10)return;

                    dragging=true;

                    media.classList.add(
                        'beef-is-dragging'
                    );

                    try{
                        media.setPointerCapture(
                            event.pointerId
                        );
                    }catch(error){}
                }

                if(event.cancelable){
                    event.preventDefault();
                }

                const limit=media.clientWidth*.55;

                paint(Math.max(
                    -limit,Math.min(limit,dx)
                ));

            },{passive:false}
        );

        media.addEventListener('pointerup',event=>{

            if(!gesture ||
               gesture.id!==event.pointerId)return;

            const dx=event.clientX-gesture.x;
            const dy=event.clientY-gesture.y;

            const threshold=Math.max(
                48,media.clientWidth*.20
            );

            const accepted=dragging &&
                Math.abs(dx)>=threshold &&
                Math.abs(dx)>Math.abs(dy)*1.3;

            if(!accepted){
                reset();
                return;
            }

            gesture=null;
            dragging=false;

            if(accepted){

                const next=en?dx<0:dx>0;

                switchProduct(rail.querySelector(
                    next
                    ?'[data-direction="next"]'
                    :'[data-direction="previous"]'
                ));

                if(!busy)reset();
            }
        });

        media.addEventListener(
            'pointercancel',reset
        );

        media.addEventListener(
            'lostpointercapture',reset
        );

        media.addEventListener('dragstart',event=>{

            if(event.target.matches('img')){
                event.preventDefault();
            }
        });

        window.addEventListener(
            'resize',reset,{passive:true}
        );

        window.addEventListener('pageshow',reset);

        console.info(
            'TISH BEEF 3D DRAG V51.7 ACTIVE'
        );

        function restore(){

            const url=new URL(location.href);

            const token=url.searchParams.get(
                'tish_beef_transfer'
            );

            if(!token)return;

            let draft=null;

            try{

                draft=JSON.parse(
                    sessionStorage.getItem(key)||'null'
                );

                if(!draft ||
                   draft.token!==token ||
                   String(draft.to)!==product ||
                   Date.now()-draft.created>120000){

                    throw new Error('Invalid draft');
                }

                if(!bridge() ||
                   typeof renderPicker!=='function' ||
                   typeof modifierGroups==='undefined' ||
                   typeof selectedModifiers==='undefined'){

                    throw new Error('Engine not ready');
                }

                sessionStorage.removeItem(key);

                let skipped=0;

                /* Restore exact shared modifier identities. */

                for(const old of draft.modifiers||[]){

                    const group=modifierGroups.find(g=>
                        String(g.id)===String(old.group)
                    );

                    const mod=group?.modifiers?.find(m=>
                        String(m.id)===String(old.id)
                    );

                    if(!group || !mod){
                        skipped++;
                        continue;
                    }

                    const single=
                        group.selection_type==='single'
                        || Number(group.max)===1;

                    const selected=(group.modifiers||[])
                        .filter(m=>selectedModifiers[m.id]);

                    if(!single &&
                       Number(group.max)>0 &&
                       selected.length>=Number(group.max) &&
                       !selectedModifiers[mod.id]){

                        skipped++;
                        continue;
                    }

                    if(single){

                        for(const m of group.modifiers||[]){
                            delete selectedModifiers[m.id];
                        }
                    }

                    const wanted=Math.max(
                        1,Math.floor(Number(old.count)||1)
                    );

                    const maximum=mod.allow_quantity
                        ?Math.max(1,Number(mod.max_quantity)||1)
                        :1;

                    selectedModifiers[mod.id]=Math.min(
                        wanted,maximum
                    );

                    if(wanted>maximum)skipped++;
                }

                qty=Math.min(
                    50,Math.max(1,Math.floor(Number(draft.qty)||1))
                );

                document.getElementById('detailQty')
                    .textContent=qty;

                renderPicker();

                /* Restore sides through existing controls. */

                for(const old of draft.sides||[]){

                    const id=String(old.id);

                    if(!/^\d+$/.test(id))continue;

                    const wanted=Math.min(
                        5,Math.max(0,Math.floor(Number(old.count)||0))
                    );

                    const count=()=>{
                        const row=bridge().read().find(r=>
                            String(r.id)===id
                        );
                        return Number(row?.count||0);
                    };

                    for(let i=0;i<5 && count()<wanted;i++){

                        const buttons=[...document.querySelectorAll(
                            '.tish-addon-card button[data-addon-id]'
                        )].filter(b=>b.dataset.addonId===id);

                        if(buttons.length!==1)break;

                        const button=buttons[0];

                        if(button.disabled ||
                           button.getAttribute('aria-disabled')==='true'){

                            break;
                        }

                        const before=count();

                        button.click();

                        if(count()<=before)break;
                    }

                    if(count()<wanted)skipped++;
                }

                if(skipped)notice(t(
                    'تم الاحتفاظ بالإضافات المتوافقة فقط',
                    'Compatible choices retained'
                ));

            }catch(error){

                console.warn(
                    'TISH Beef restore:',error
                );

                notice(t(
                    'راجع إضافات وجبتك قبل الطلب',
                    'Review your meal before ordering'
                ));

            }finally{

                url.searchParams.delete(
                    'tish_beef_transfer'
                );

                history.replaceState(
                    history.state,'',url.href
                );
            }
        }

        requestAnimationFrame(restore);

        window.addEventListener('pageshow',()=>{

            busy=false;
            rail.removeAttribute('aria-busy');
        });

        console.info(
            'TISH BEEF CINEMATIC V51.5 ACTIVE'
        );
    }

    if(document.readyState==='loading'){

        document.addEventListener(
            'DOMContentLoaded',init,{once:true}
        );

    }else{

        init();
    }

})();
</script>

@endif


<style id="tish-beef-drag-v517">

html body.tish-paper
#detailMedia.beef-3d-ready{

    perspective:850px;
    touch-action:pan-y pinch-zoom;

    user-select:none;
    -webkit-user-select:none;

    cursor:grab;
}

html body.tish-paper
#detailMedia.beef-is-dragging{

    cursor:grabbing;
}

/* Replace the old static depth effect. */

#detailMedia.beef-3d-ready > .tish-beef-depth{
    display:none!important;
}

#detailMedia > .beef-drag-depth{

    position:absolute!important;
    inset:0!important;

    z-index:3;

    perspective:650px;

    pointer-events:none!important;
}

#detailMedia[data-beef-cutout="1"] > .beef-drag-depth{

    z-index:1;
}

/* The neighboring real burgers. */

html body.tish-paper
#detailMedia .beef-depth-photo{

    position:absolute!important;

    left:50%!important;
    top:40%!important;

    right:auto!important;
    bottom:auto!important;

    width:28%!important;
    height:auto!important;
    aspect-ratio:1;

    max-width:none!important;

    object-fit:contain!important;

    margin:0!important;
    padding:0!important;

    border-radius:50%!important;

    filter:drop-shadow(
        0 4px 4px #42180d30
    );

    transition:
        transform .25s cubic-bezier(.22,.8,.3,1),
        opacity .20s ease;

    pointer-events:none!important;
}

html body.tish-paper
#detailMedia .beef-depth-photo.is-cutout{

    width:44%!important;
    border-radius:0!important;
}

/* Move only a real transparent foreground product. */

html body.tish-paper
#detailMedia[data-beef-cutout="1"] > img{

    z-index:2!important;

    transition:
        translate .25s ease,
        scale .25s ease;

    translate:var(--beef-shift,0px) 0;

    scale:var(--beef-scale,1);
}

#detailMedia.beef-is-dragging .beef-depth-photo,

#detailMedia.beef-is-dragging[data-beef-cutout="1"] > img{

    transition:none!important;
}

/* Keep stickers and navigation above the products. */

#detailMedia #tishPaperStickers{
    z-index:7!important;
}

#detailMedia #tishBeefRail{
    z-index:11!important;
}

#detailMedia #detailFav{
    z-index:12!important;
}

@media(prefers-reduced-motion:reduce){

    #detailMedia .beef-depth-photo,
    #detailMedia[data-beef-cutout="1"] > img{

        transition:none!important;
    }

    #detailMedia .beef-depth-photo{
        display:none!important;
    }

    #detailMedia[data-beef-cutout="1"] > img{

        translate:none!important;
        scale:1!important;
    }
}

</style>



{{-- TISH-SMOOTH-BEEF-V518 --}}

<style id="tish-smooth-beef-v518">

/* Only the product participates in the transition. */

::view-transition-old(root),
::view-transition-new(root),
::view-transition-group(root){

    animation:none!important;
}

::view-transition-old(root){
    display:none!important;
}

::view-transition-group(tish-beef-stage){

    animation:none!important;
}

::view-transition-old(tish-beef-stage){

    display:none!important;
}

::view-transition-new(tish-beef-stage){

    animation:none!important;
}

/* Smooth product-only motion. */

::view-transition-old(tish-beef-photo){

    animation:beefExitV518
        .18s ease-in both!important;
}

::view-transition-new(tish-beef-photo){

    animation:beefEnterV518
        .26s cubic-bezier(.2,.75,.25,1)
        both!important;
}

@keyframes beefExitV518{

    to{
        opacity:0;
        transform:scale(.96);
    }
}

@keyframes beefEnterV518{

    from{
        opacity:0;
        transform:scale(.94);
    }

    to{
        opacity:1;
        transform:scale(1);
    }
}

/* Clean stage when idle. */

#detailMedia:not(.beef-is-dragging)
.beef-depth-photo{

    opacity:0!important;
}

/* Neighbor grows naturally during the gesture. */

html body.tish-paper
#detailMedia.beef-is-dragging
.beef-depth-photo{

    transition:none!important;

    filter:drop-shadow(
        0 5px 5px #35170d30
    );
}

/* Less visual noise in the selector. */

#tishBeefRail .beef-thumb{

    opacity:.85;
}

#tishBeefRail .beef-thumb[aria-current="page"]{

    opacity:1;
}

#tishBeefRail[aria-busy="true"]{

    opacity:1!important;
}

@media(prefers-reduced-motion:reduce){

    ::view-transition-old(*),
    ::view-transition-new(*),
    ::view-transition-group(*){

        animation:none!important;
    }
}

</style>
