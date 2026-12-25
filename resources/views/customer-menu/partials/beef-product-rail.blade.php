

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

@include('customer-menu.partials.css', ['bundle' => 'beef-rail'])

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


@include('customer-menu.partials.css', ['bundle' => 'beef-rail-2'])


{{-- TISH-SMOOTH-BEEF-V518 --}}

