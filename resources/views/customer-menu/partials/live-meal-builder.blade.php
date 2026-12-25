{{-- TISH-LIVE-MEAL-V491 --}}

<style id="tish-live-meal-v491">

body.tish-paper #detailMedia {
    isolation:isolate;
}

body.tish-paper #detailMedia.tish-meal-composed
> img.tish-meal-main {
    translate:17% -3%;
    scale:.81;
    transition:
        translate .38s cubic-bezier(.22,.8,.3,1),
        scale .38s cubic-bezier(.22,.8,.3,1);
}

body.tish-paper #detailMedia
> img.tish-meal-main {
    transition:translate .38s ease,scale .38s ease;
}

#tishMealScene {
    position:absolute;
    inset:0;
    z-index:3;
    pointer-events:none;
    overflow:visible;
    direction:ltr;
}

#tishMealScene[hidden] {
    display:none!important;
}

body.tish-paper #detailMedia #detailFav {
    z-index:10;
}

#tishMealScene .tish-meal-object {
    position:absolute;
    margin:0;
    pointer-events:none;
    animation:tishMealArrival .42s
        cubic-bezier(.18,.8,.25,1) both;
}

#tishMealScene .tish-meal-object img {
    position:static!important;
    inset:auto!important;
    width:100%!important;
    height:100%!important;
    object-fit:contain!important;
    object-position:center bottom!important;
    transform:none!important;
    translate:none!important;
    scale:none!important;
    margin:0!important;
    padding:0!important;
    border:0!important;
    border-radius:0!important;
    background:transparent!important;
    filter:drop-shadow(0 5px 4px #45120733);
}

#tishMealScene .tish-meal-object[data-slot="0"] {
    left:7%;
    bottom:12%;
    width:43%;
    height:35%;
    z-index:5;
}

#tishMealScene .tish-meal-object[data-slot="1"] {
    left:13%;
    bottom:32%;
    width:26%;
    height:48%;
    z-index:1;
}

#tishMealScene .tish-meal-object[data-slot="2"] {
    right:2%;
    bottom:5%;
    width:25%;
    height:25%;
    z-index:6;
}

#tishMealScene .tish-meal-object[data-type="drinks"][data-slot="0"] {
    left:10%;
    bottom:16%;
    width:28%;
    height:59%;
}

@keyframes tishMealArrival {
    from {
        opacity:0;
        transform:translate(-28px,24px) scale(.75);
    }
    to {
        opacity:1;
        transform:translate(0,0) scale(1);
    }
}

body.tish-paper .detail-body .tish-complete-meal {
    margin:16px 0!important;
    padding:12px 0!important;
    width:100%!important;
    max-width:100%!important;
    background:transparent!important;
    box-shadow:none!important;
    border:0!important;
    box-sizing:border-box;
}

body.tish-paper .detail-body .tish-addons-grid {
    display:grid!important;
    grid-template-columns:repeat(2,minmax(0,1fr))!important;
    gap:9px!important;
    width:100%;
}

body.tish-paper .detail-body .tish-addon-card {
    min-width:0!important;
    border:1px solid #b3885d55!important;
    border-radius:12px!important;
    background:#f6e8ce40!important;
    padding:8px!important;
    box-shadow:none!important;
    box-sizing:border-box;
}

body.tish-paper .detail-body .tish-addon-card[hidden] {
    display:none!important;
}

body.tish-paper .detail-body
.tish-addon-card.tish-meal-selected {
    border-color:#a61910!important;
    background:#b7190e0b!important;
}

body.tish-paper .detail-body .tish-addon-photo {
    height:clamp(66px,23vw,108px)!important;
    width:100%!important;
    background:transparent!important;
}

body.tish-paper .detail-body .tish-addon-photo img {
    object-fit:contain!important;
}

body.tish-paper .detail-body .tish-addon-info strong {
    display:block!important;
    font-size:13px!important;
    line-height:1.5!important;
    white-space:normal!important;
    height:auto!important;
    max-height:none!important;
    overflow:visible!important;
    text-align:center!important;
    overflow-wrap:anywhere;
}

body.tish-paper .detail-body .tish-addon-actions {
    display:flex!important;
    flex-wrap:wrap;
    align-items:center;
    justify-content:center;
    gap:5px!important;
}

.tish-meal-minus,
.tish-meal-count {
    font:inherit;
}

.tish-meal-minus {
    width:32px;
    height:32px;
    border:1px solid #a61910;
    border-radius:50%;
    color:#a61910;
    background:#f9ebd3;
    cursor:pointer;
}

.tish-meal-count {
    font-size:13px;
    font-weight:800;
    min-width:15px;
    text-align:center;
}

.tish-meal-minus[hidden],
.tish-meal-count[hidden],
#tishMealSummary[hidden] {
    display:none!important;
}

#tishMealSummary {
    display:flex;
    justify-content:center;
    flex-wrap:wrap;
    gap:5px;
    margin:8px 0;
}

#tishMealSummary span {
    background:#e3c69b55;
    color:#69452f;
    border-radius:16px;
    padding:4px 9px;
    font-size:11px;
    line-height:1.55;
}

@media(prefers-reduced-motion:reduce) {
    #tishMealScene .tish-meal-object {
        animation:none!important;
    }

    #detailMedia>img.tish-meal-main {
        transition:none!important;
    }
}

</style>




{{-- TISH-MEAL-UX-V4921 --}}

<style id="tish-meal-ux-v4921">

#tishMealPicked[hidden],
#tishMealPreviewLink[hidden] {
    display:none!important;
}

#tishMealPicked {
    display:flex;
    flex-wrap:wrap;
    justify-content:center;
    gap:7px;
    margin:8px auto 12px;
    padding:0 10px;
}

#tishMealPicked .tish-picked-item {
    display:flex;
    align-items:center;
    gap:6px;
    padding:5px 9px;
    border:1px solid #b78d6255;
    background:#f7e8ce;
    border-radius:12px;
    font-size:11px;
    color:#573b28;
    line-height:1.5;
}

#tishMealPicked img {
    width:34px!important;
    height:34px!important;
    object-fit:contain!important;
    position:static!important;
    transform:none!important;
}

#tishMealPreviewLink {
    display:block;
    margin:4px auto 10px;
    padding:7px 14px;
    border:1px solid #ad8060;
    border-radius:20px;
    background:transparent;
    color:#a61910;
    font:inherit;
    font-size:12px;
    font-weight:700;
}

@media(max-width:600px){

    /* Explicitly override the original paper card dimensions. */

    html body.tish-paper
    #tishMealOptions .tish-addons-grid {
        display:grid!important;
        grid-template-columns:minmax(0,1fr)!important;
        grid-auto-rows:auto!important;
        gap:7px!important;
        width:100%!important;
        height:auto!important;
    }

    html body.tish-paper
    #tishMealOptions article.tish-addon-card {
        display:grid!important;
        grid-template-columns:72px minmax(0,1fr)!important;
        grid-template-rows:auto!important;
        align-items:center!important;
        aspect-ratio:auto!important;
        width:100%!important;
        height:auto!important;
        min-height:82px!important;
        max-height:none!important;
        gap:9px!important;
        padding:7px!important;
        margin:0!important;
        background:#f8ead244!important;
        border:1px solid #b78d6255!important;
        border-radius:10px!important;
        box-sizing:border-box!important;
        overflow:visible!important;
    }

    html body.tish-paper
    #tishMealOptions article.tish-addon-card[hidden] {
        display:none!important;
    }

    html body.tish-paper
    #tishMealOptions article.tish-meal-selected {
        border-color:#a61910!important;
        background:#ecd4b644!important;
    }

    html body.tish-paper
    #tishMealOptions a.tish-addon-photo {
        grid-column:1!important;
        grid-row:1!important;
        position:relative!important;
        inset:auto!important;
        display:grid!important;
        place-items:center!important;
        aspect-ratio:1!important;
        width:72px!important;
        height:72px!important;
        min-width:0!important;
        min-height:0!important;
        max-width:72px!important;
        max-height:72px!important;
        padding:0!important;
        margin:0!important;
        transform:none!important;
        border-radius:50%!important;
        overflow:hidden!important;
    }

    html body.tish-paper
    #tishMealOptions a.tish-addon-photo img {
        position:relative!important;
        inset:auto!important;
        width:100%!important;
        height:100%!important;
        max-width:100%!important;
        max-height:100%!important;
        min-height:0!important;
        object-fit:contain!important;
        transform:none!important;
        margin:0!important;
    }

    html body.tish-paper
    #tishMealOptions .tish-addon-info {
        position:static!important;
        grid-column:2!important;
        grid-row:1!important;
        width:100%!important;
        min-width:0!important;
        height:auto!important;
        margin:0!important;
        padding:0!important;
    }

    html body.tish-paper
    #tishMealOptions .tish-addon-info strong {
        display:block!important;
        text-align:start!important;
        font-size:14px!important;
        line-height:1.5!important;
        white-space:normal!important;
        overflow:visible!important;
        max-height:none!important;
        height:auto!important;
        -webkit-line-clamp:unset!important;
    }

    html body.tish-paper
    #tishMealOptions .tish-addon-type {
        display:none!important;
    }

    html body.tish-paper
    #tishMealOptions .tish-addon-actions {
        display:flex!important;
        flex-wrap:nowrap!important;
        justify-content:flex-start!important;
        align-items:center!important;
        gap:6px!important;
        width:100%!important;
        margin:5px 0 0!important;
    }

    html body.tish-paper
    #tishMealOptions .tish-addon-price {
        font-size:13px!important;
        margin-inline-end:auto!important;
        white-space:nowrap!important;
    }

    html body.tish-paper
    #tishMealOptions :is(.tish-addon-add,.tish-meal-minus) {
        width:36px!important;
        height:36px!important;
        min-width:36px!important;
        min-height:36px!important;
        margin:0!important;
        padding:0!important;
        flex-shrink:0!important;
    }

    html body.tish-paper
    #tishMealOptions .tish-addons-heading p,
    html body.tish-paper
    #tishMealOptions .tish-addons-eyebrow {
        display:none!important;
    }

    html body.tish-paper
    #tishMealOptions .tish-addons-heading {
        margin:0 0 8px!important;
        padding:0!important;
    }

    html body.tish-paper
    #tishMealOptions #tishCompleteTitle {
        font-size:17px!important;
        line-height:1.5!important;
    }

    /* Original checkout controls in a fixed footer. */

    html body.tish-paper
    #tishMealDock.tish-dock-active {
        position:fixed!important;
        top:auto!important;
        right:auto!important;
        bottom:var(--tish-dock-bottom,0px)!important;
        left:var(--tish-dock-left,0px)!important;
        width:var(--tish-dock-width,100%)!important;
        max-width:none!important;
        height:auto!important;
        z-index:100!important;
        padding:7px 12px!important;
        margin:0!important;
        background:#f3e4c9!important;
        box-sizing:border-box!important;
        border-top:1px solid #b98b61;
        box-shadow:0 -4px 14px #51301320;
        transform:none!important;
        font-family:inherit;
    }

    #tishMealDock .detail-meta {
        display:flex!important;
        align-items:center!important;
        justify-content:space-between!important;
        margin:0 0 5px!important;
        padding:0!important;
        gap:8px!important;
    }

    #tishMealDock #detailPrice {
        font-size:19px!important;
        font-weight:900!important;
        color:#fff8e9!important;
        -webkit-text-fill-color:#fff8e9!important;
        white-space:nowrap!important;
    }

    #tishMealDock #detailAdd {
        display:block!important;
        width:100%!important;
        min-height:43px!important;
        margin:0!important;
        color:white!important;
        background-color:#ad190e;
        font:inherit;
        font-weight:800;
        border:0;
    }

    #tishMealDock #detailAdd:disabled {
        opacity:.55!important;
    }

    #tishMealDock #detailOpenCart {
        display:block!important;
        margin:4px auto 0!important;
        min-height:22px!important;
        font-size:11px!important;
    }

    .tish-install-raised-v4921 {
        bottom:var(--tish-install-bottom)!important;
    }
}

</style>

<script>

(()=>{
    'use strict';

    const section=document.querySelector('.tish-complete-meal');
    const media=document.getElementById('detailMedia');
    const meta=document.querySelector('.detail-meta');
    const add=document.getElementById('detailAdd');
    const openCart=document.getElementById('detailOpenCart');
    const error=document.getElementById('pickerError');
    const summary=document.getElementById('tishMealSummary');
    const main=document.querySelector('main.menu-area');

    if(!section||!media||!meta||!add||!openCart||!error||!main)return;

    section.id='tishMealOptions';

    const parent=meta.parentElement;

    if([add,openCart,error].some(el=>el.parentElement!==parent))return;

    const en=document.documentElement.lang.toLowerCase().startsWith('en');

    const dock=document.createElement('div');
    dock.id='tishMealDock';

    const origin=document.createComment('original-meal-checkout');

    parent.insertBefore(origin,meta);
    parent.insertBefore(dock,meta);
    dock.append(meta,error,add,openCart);

    const spacer=document.createElement('div');
    spacer.setAttribute('aria-hidden','true');
    main.append(spacer);

    const picked=document.createElement('div');
    picked.id='tishMealPicked';
    picked.hidden=true;

    media.after(picked);

    const preview=document.createElement('button');
    preview.type='button';
    preview.id='tishMealPreviewLink';
    preview.textContent=en?'View your meal ↑':'شاهد وجبتك ↑';
    preview.hidden=true;

    section.prepend(preview);

    preview.addEventListener('click',()=>{
        media.scrollIntoView({
            block:'center',
            behavior:matchMedia('(prefers-reduced-motion: reduce)').matches
                ?'instant':'smooth'
        });
    });

    function syncSelected(){

        if(typeof mealEntries!=='function')return;

        const rows=mealEntries();

        preview.hidden=!rows.length;
        picked.hidden=!rows.length;
        picked.replaceChildren();

        for(const row of rows){

            const item=row.item;

            if(!item)continue;

            const chip=document.createElement('span');

            chip.className='tish-picked-item';

            const source=item.cutoutImage||item.imageSmall||item.image;

            if(source){

                const image=document.createElement('img');

                image.src=source;
                image.alt='';

                image.onerror=()=>image.remove();

                chip.append(image);
            }

            const name=document.createElement('span');

            name.textContent=item.name+' × '+(row.count*qty);

            chip.append(name);
            picked.append(chip);
        }
    }

    if(summary){

        new MutationObserver(syncSelected).observe(summary,{
            childList:true,
            attributes:true,
            attributeFilter:['hidden']
        });
    }

    const mq=matchMedia('(max-width:600px)');

    function navRect(){

        const button=document.querySelector('.nav-btn');

        if(!button)return null;

        let el=button.parentElement;

        while(el&&el!==document.body){

            const r=el.getBoundingClientRect();

            if(
                el.querySelectorAll('.nav-btn').length>=3
                &&r.width>100
                &&r.height>=20
                &&r.height<=180
            )return r;

            el=el.parentElement;
        }

        return null;
    }

    let install=null;

    function resetInstall(){

        if(!install)return;

        install.classList.remove('tish-install-raised-v4921');

        install.style.removeProperty('--tish-install-bottom');

        install=null;
    }

    function raiseInstall(bottom){

        resetInstall();

        for(const el of document.querySelectorAll('button,a')){

            const label=(
                el.textContent+' '+(el.getAttribute('aria-label')||'')
            ).replace(/[\u064B-\u065F]/g,'').trim();

            if(!/ثبت المنيو|تثبيت المنيو|install menu/i.test(label))continue;

            let host=el;

            while(host&&host!==document.body){

                if(getComputedStyle(host).position==='fixed'){

                    const r=host.getBoundingClientRect();

                    if(r.width<180&&r.height<180){

                        install=host;

                        host.style.setProperty(
                            '--tish-install-bottom',bottom+'px'
                        );

                        host.classList.add('tish-install-raised-v4921');
                    }

                    return;
                }

                host=host.parentElement;
            }
        }
    }

    function restore(){

        dock.classList.remove('tish-dock-active');

        origin.after(dock);

        spacer.style.height='0px';

        resetInstall();
    }

    function layout(){

        if(!mq.matches){

            restore();
            return;
        }

        const nav=navRect();

        if(!nav){

            restore();
            return;
        }

        const visible=nav.top>=innerHeight-180
            &&nav.top<innerHeight
            &&nav.bottom>innerHeight-100;

        const bottom=visible
            ?Math.max(0,innerHeight-nav.top)
            :0;

        const left=Math.max(0,nav.left);
        const width=Math.min(innerWidth-left,nav.width);

        if(width<240){

            restore();
            return;
        }

        // Portal the actual controls out of transformed ancestors.
        // Existing IDs and click handlers remain attached.

        if(dock.parentElement!==document.body){

            document.body.append(dock);
        }

        dock.style.setProperty('--tish-dock-bottom',bottom+'px');
        dock.style.setProperty('--tish-dock-left',left+'px');
        dock.style.setProperty('--tish-dock-width',width+'px');

        dock.classList.add('tish-dock-active');

        const r=dock.getBoundingClientRect();

        if(
            r.height>innerHeight*.45
            ||Math.abs(r.bottom-(innerHeight-bottom))>6
        ){

            restore();
            return;
        }

        spacer.style.height=(Math.ceil(r.height)+15)+'px';

        raiseInstall(bottom+r.height+8);
    }

    let frame=0;

    function schedule(){

        if(frame)return;

        frame=requestAnimationFrame(()=>{
            frame=0;
            layout();
        });
    }

    window.addEventListener('resize',schedule,{passive:true});
    window.addEventListener('scroll',schedule,{passive:true});
    window.addEventListener('load',schedule);

    window.visualViewport?.addEventListener(
        'resize',schedule,{passive:true}
    );

    if(window.ResizeObserver){

        new ResizeObserver(schedule).observe(dock);
    }

    syncSelected();
    schedule();

    console.info('TISH MEAL UX V49.2.1 ACTIVE');

})();

</script>


<style id="tish-meal-price-v4922">

html body.tish-paper #tishMealDock #detailPrice,
html body.tish-paper #tishMealDock #detailPrice * {
    color:#fff8e9!important;
    -webkit-text-fill-color:#fff8e9!important;
    visibility:visible!important;
    text-shadow:none!important;
}

html body.tish-paper #tishMealDock #detailPrice {
    min-width:76px!important;
    min-height:32px!important;
    width:auto!important;
    padding:5px 12px!important;
    display:flex!important;
    align-items:center!important;
    justify-content:center!important;
    font-size:18px!important;
    font-weight:900!important;
    line-height:1.4!important;
    box-sizing:border-box!important;
    white-space:nowrap!important;
}

</style>



{{-- TISH-DESKTOP-V4942-START --}}

<style id="tish-desktop-v4942">

@media(min-width:900px){

 html body.tish-paper.tish-product-page
 .tish-detail-sheet:has(>.tish-desktop-preview) {
    display:grid!important;
    grid-template-columns:minmax(0, .95fr) minmax(0, 1.05fr)!important;
    grid-template-rows:auto!important;
    gap:32px!important;
    align-items:start!important;
    width:100%!important;
    max-width:1100px!important;
    margin-inline:auto!important;
    overflow:visible!important;
 }

 html body.tish-paper.tish-product-page
 .tish-desktop-preview {
    grid-column:1!important;
    grid-row:1!important;
    position:sticky!important;
    top:20px!important;
    align-self:start!important;
    min-width:0;
    width:100%;
 }

 html body.tish-paper.tish-product-page
 .tish-desktop-preview #detailMedia {
    position:relative!important;
    top:auto!important;
    width:100%!important;
    max-width:430px!important;
    margin-inline:auto!important;
 }

 html body.tish-paper.tish-product-page
 .tish-detail-sheet>.detail-body {
    grid-column:2!important;
    grid-row:1!important;
    width:100%!important;
    min-width:0!important;
    max-width:none!important;
    box-sizing:border-box!important;
 }

 html body.tish-paper.tish-product-page
 #tishMealOptions .tish-addons-grid {
    display:grid!important;
    grid-template-columns:minmax(0,1fr)!important;
    grid-auto-rows:auto!important;
    gap:10px!important;
 }

 html body.tish-paper.tish-product-page
 #tishMealOptions article.tish-addon-card {
    display:grid!important;
    grid-template-columns:92px minmax(0,1fr)!important;
    grid-template-rows:auto!important;
    align-items:center!important;
    width:100%!important;
    height:auto!important;
    min-height:106px!important;
    aspect-ratio:auto!important;
    margin:0!important;
    padding:10px 14px!important;
    gap:14px!important;
    border:1px solid #b78d6255!important;
    border-radius:12px!important;
    background:#f8ead255!important;
    box-sizing:border-box!important;
    overflow:visible!important;
 }

 html body.tish-paper.tish-product-page
 #tishMealOptions article.tish-addon-card[hidden] {
    display:none!important;
 }

 html body.tish-paper.tish-product-page
 #tishMealOptions article.tish-meal-selected {
    border-color:#a61910!important;
    background:#ecd4b655!important;
 }

 html body.tish-paper.tish-product-page
 #tishMealOptions a.tish-addon-photo {
    position:relative!important;
    inset:auto!important;
    grid-column:1!important;
    grid-row:1!important;
    width:92px!important;
    height:92px!important;
    min-height:0!important;
    max-height:92px!important;
    aspect-ratio:1!important;
    margin:0!important;
    padding:0!important;
    transform:none!important;
    border-radius:50%!important;
    overflow:hidden!important;
 }

 html body.tish-paper.tish-product-page
 #tishMealOptions .tish-addon-photo img {
    width:100%!important;
    height:100%!important;
    max-height:100%!important;
    min-height:0!important;
    object-fit:contain!important;
    transform:none!important;
 }

 html body.tish-paper.tish-product-page
 #tishMealOptions .tish-addon-info {
    position:static!important;
    grid-column:2!important;
    grid-row:1!important;
    min-width:0!important;
    width:100%!important;
    height:auto!important;
    margin:0!important;
    padding:0!important;
 }

 html body.tish-paper.tish-product-page
 #tishMealOptions .tish-addon-info strong {
    display:block!important;
    font-size:17px!important;
    line-height:1.6!important;
    text-align:start!important;
    white-space:normal!important;
    overflow:visible!important;
    max-height:none!important;
 }

 html body.tish-paper.tish-product-page
 #tishMealOptions .tish-addon-type {
    display:none!important;
 }

 html body.tish-paper.tish-product-page
 #tishMealOptions .tish-addon-actions {
    display:flex!important;
    align-items:center!important;
    justify-content:flex-start!important;
    flex-wrap:wrap!important;
    margin:7px 0 0!important;
    gap:10px!important;
 }

 html body.tish-paper.tish-product-page
 #tishMealOptions .tish-addon-price {
    margin-inline-end:auto!important;
    font-size:15px!important;
 }

 html body.tish-paper.tish-product-page
 #tishMealOptions :is(.tish-addon-add,.tish-meal-minus) {
    width:40px!important;
    height:40px!important;
    min-width:40px!important;
    min-height:40px!important;
    margin:0!important;
    flex-shrink:0!important;
 }

 html body.tish-paper.tish-product-page
 #tishMealDock {
    width:100%!important;
    box-sizing:border-box!important;
    margin-top:20px!important;
 }

 html body.tish-paper.tish-product-page
 #detailAdd {
    width:100%!important;
    min-height:48px!important;
 }

}

@media(min-width:1250px){

 html body.tish-product-page .tish-desktop-install {
    left:24px!important;
    right:auto!important;
 }

}

</style>

<script>
(()=>{
    'use strict';

    const mq=matchMedia('(min-width:900px)');
    const media=document.getElementById('detailMedia');
    const sheet=media?.closest('.tish-detail-sheet');
    const body=sheet?.querySelector(':scope > .detail-body');
    const options=document.querySelector('.tish-complete-meal');

    if(!media||!sheet||!body||!options)return;
    if(media.parentElement!==sheet)return;

    options.id='tishMealOptions';

    let wrapper=null;

    function layout(){

        const picked=document.getElementById('tishMealPicked');

        if(mq.matches){

            if(!wrapper){

                wrapper=document.createElement('div');
                wrapper.className='tish-desktop-preview';

                media.before(wrapper);
                wrapper.append(media);
            }

            if(picked&&picked.parentElement!==wrapper){
                wrapper.append(picked);
            }

        }else if(wrapper){

            wrapper.before(media);

            if(picked&&picked.parentElement===wrapper){
                media.after(picked);
            }

            wrapper.remove();
            wrapper=null;
        }
    }

    function installPosition(){

        for(const el of document.querySelectorAll(
            'button,a,[role="button"]'
        )){

            const label=(
                el.textContent+' '+(el.getAttribute('aria-label')||'')
            ).replace(/[\u064B-\u065F]/g,'').trim();

            if(!/ثبت المنيو|تثبيت المنيو|install menu/i.test(label)){
                continue;
            }

            let host=el;

            while(host&&host!==document.body){

                if(getComputedStyle(host).position==='fixed'){

                    const r=host.getBoundingClientRect();

                    if(r.width<180&&r.height<180){
                        host.classList.add('tish-desktop-install');
                    }

                    break;
                }

                host=host.parentElement;
            }
        }
    }

    mq.addEventListener('change',layout);

    window.addEventListener('load',()=>{
        layout();
        installPosition();
    });

    layout();

    console.info('TISH DESKTOP MEAL V49.4.2 ACTIVE');

})();
</script>

{{-- TISH-DESKTOP-V4942-END --}}



{{-- TISH-PAPER-STICKERS-V4952-START --}}

<style id="tish-paper-stickers-v4952">

html body.tish-paper.tish-product-page
.tish-sticker-source-hidden {
    display:none!important;
}

html body.tish-paper.tish-product-page
#detailMedia {
    position:relative!important;
    isolation:isolate;
}

html body.tish-paper.tish-product-page
#detailMedia #tishPaperStickers {
    position:absolute!important;
    top:auto!important;
    bottom:7%!important;
    left:11%!important;
    right:11%!important;
    width:78%!important;
    max-width:none!important;
    max-height:30%!important;
    margin:0!important;
    padding:9px 8px!important;
    box-sizing:border-box!important;
    z-index:7!important;

    display:flex;
    flex-wrap:wrap;
    align-items:center;
    align-content:flex-start;
    justify-content:center;
    gap:9px 8px;

    overflow-x:hidden!important;
    overflow-y:auto!important;
    scrollbar-width:thin;
}

html body.tish-paper.tish-product-page
#detailMedia #tishPaperStickers[hidden] {
    display:none!important;
}

/* Original paper sticker material */

#tishPaperStickers .tish-paper-sticker {
    position:relative;
    isolation:isolate;
    display:flex;
    flex-direction:column;
    align-items:center;
    justify-content:center;
    flex:0 0 auto;
    gap:1px;

    min-width:76px;
    max-width:100%;
    min-height:40px;
    padding:8px 12px 6px;
    box-sizing:border-box;

    color:#50301e;
    text-align:center;
    font-family:inherit;

    transform:rotate(-5deg);
    filter:drop-shadow(2px 4px 2px #45090055);
}

#tishPaperStickers
.tish-paper-sticker:nth-child(even) {
    transform:rotate(4deg);
}

#tishPaperStickers .tish-paper-sticker::before {
    content:'';
    position:absolute;
    inset:0;
    z-index:-1;

    background:
        #f5e5c7
        url('/assets/tish-paper/light-1/category-ivory.webp')
        center/100% 100% no-repeat;

    clip-path:polygon(
        1% 8%,12% 3%,25% 6%,39% 2%,
        57% 5%,73% 2%,88% 5%,99% 3%,
        97% 28%,100% 51%,97% 73%,99% 94%,
        82% 97%,68% 94%,54% 99%,36% 95%,
        20% 99%,2% 95%,4% 69%,0% 47%
    );
}

#tishPaperStickers .tish-paper-sticker::after {
    content:'';
    position:absolute;
    width:30px;
    height:10px;
    top:-5px;
    left:50%;
    transform:translateX(-50%) rotate(-8deg);
    background:#d3b17c;
    opacity:.85;
    pointer-events:none;
}

#tishPaperStickers .tish-sticker-name {
    display:block;
    font-size:13px;
    font-weight:900;
    line-height:1.4;
    white-space:normal;
    overflow-wrap:anywhere;
}

#tishPaperStickers .tish-sticker-meta {
    display:flex;
    flex-wrap:wrap;
    align-items:center;
    justify-content:center;
    gap:5px;
    font-size:11px;
    font-weight:800;
    color:#a61910;
    line-height:1.4;
}

#tishPaperStickers .tish-sticker-meta:empty {
    display:none;
}

#tishPaperStickers .tish-paper-sticker.is-new {
    animation:tishStickerAttachV4952 .38s
        cubic-bezier(.2,.8,.2,1.1) both;
}

@keyframes tishStickerAttachV4952 {
    0% {
        opacity:0;
        translate:0 -20px;
        scale:1.18;
    }

    75% {
        opacity:1;
        translate:0 2px;
        scale:.97;
    }

    100% {
        opacity:1;
        translate:0 0;
        scale:1;
    }
}

/* Keep existing gallery and favorite buttons usable. */

#detailMedia #detailFav {
    z-index:12!important;
}

#detailMedia .tish-gallery-controls {
    z-index:10!important;
}

#detailMedia:has(
    #tishGalleryControls:not([hidden])
) #tishPaperStickers {
    bottom:15%!important;
    max-height:24%!important;
}

@media(max-width:600px){

    #detailMedia #tishPaperStickers
    .tish-paper-sticker {
        min-width:60px;
        min-height:31px;
        padding:6px 8px 5px;
    }

    #detailMedia #tishPaperStickers
    .tish-sticker-name {
        font-size:11px;
    }

    #detailMedia #tishPaperStickers
    .tish-sticker-meta {
        font-size:10px;
    }
}

@media(prefers-reduced-motion:reduce){

    #tishPaperStickers .tish-paper-sticker {
        animation:none!important;
    }
}



/* TISH-STICKER-MOTION-V4953 */

#detailMedia #tishPaperStickers .tish-paper-sticker {
    --sticker-angle:-4deg;

    transform:rotate(var(--sticker-angle));

    padding:8px 11px 7px;

    filter:drop-shadow(1px 2px 1px #45090038);

    transform-origin:center center;

    backface-visibility:hidden;
}

#detailMedia #tishPaperStickers
.tish-paper-sticker:nth-child(even) {
    --sticker-angle:3deg;
    transform:rotate(var(--sticker-angle));
}

/* Remove the extra artificial beige backing. */

#detailMedia #tishPaperStickers
.tish-paper-sticker::before {
    background-color:transparent;
    clip-path:none;
    border:0;
}

/* Natural translucent masking tape. */

#detailMedia #tishPaperStickers
.tish-paper-sticker::after {
    width:24px;
    height:8px;
    top:-3px;

    background:linear-gradient(
        110deg,
        #d4b17d85,
        #d9ba8eaa,
        #c6a16b90
    );

    border:0;
    opacity:.85;

    transform:translateX(-50%) rotate(-7deg);

    clip-path:polygon(
        0 0,100% 3%,97% 30%,
        100% 65%,96% 100%,
        0 97%,3% 65%,0 30%
    );
}

#detailMedia #tishPaperStickers
.tish-sticker-name {
    letter-spacing:normal;
    line-height:1.45;
    font-weight:800;
}

/* Lightweight paper attachment. */

#detailMedia #tishPaperStickers
.tish-paper-sticker.is-new {
    animation:tishPaperAttachV4953 380ms
        cubic-bezier(.18,.72,.25,1) backwards;
}

@keyframes tishPaperAttachV4953 {

    0% {
        opacity:0;
        transform:
            translateY(-9px)
            rotate(-10deg)
            scale(1.10);
    }

    62% {
        opacity:1;
        transform:
            translateY(1px)
            rotate(var(--sticker-angle))
            scale(.96);
    }

    83% {
        transform:
            translateY(-1px)
            rotate(var(--sticker-angle))
            scale(1.015);
    }

    100% {
        opacity:1;
        transform:
            translateY(0)
            rotate(var(--sticker-angle))
            scale(1);
    }
}

/* The sticker gently peels away when removed. */

#detailMedia #tishPaperStickers
.tish-paper-sticker.is-removing {
    pointer-events:none;

    animation:tishPaperPeelV4953 180ms
        ease-in forwards;
}

@keyframes tishPaperPeelV4953 {

    from {
        opacity:1;
        transform:rotate(var(--sticker-angle)) scale(1);
    }

    to {
        opacity:0;
        transform:translateY(-7px) rotate(-9deg) scale(.88);
    }
}

@media(max-width:600px){

    #detailMedia #tishPaperStickers
    .tish-paper-sticker {
        padding:6px 8px 5px;
        min-height:31px;
    }

    #detailMedia #tishPaperStickers
    .tish-paper-sticker::after {
        width:20px;
        height:7px;
    }
}

@media(prefers-reduced-motion:reduce){

    #detailMedia #tishPaperStickers
    .tish-paper-sticker {
        animation:none!important;
    }
}


</style>

<script>
(()=>{
    'use strict';

    const media=document.getElementById('detailMedia');
    const sheet=media?.closest('.tish-detail-sheet');

    if(!media||!sheet)return;

    const host=document.createElement('div');

    host.id='tishPaperStickers';
    host.hidden=true;

    host.setAttribute('role','region');

    const en=document.documentElement.lang
        .toLowerCase().startsWith('en');

    host.setAttribute(
        'aria-label',
        en?'Selected extras':'الإضافات المختارة'
    );

    host.setAttribute('aria-live','polite');
    host.tabIndex=0;

    // Place stickers directly on the original product disc.

    media.append(host);

    const stickers=new Map();

    let frame=0;

    function render(){

        frame=0;

        try{

            if(host.parentElement!==media){

                media.append(host);
            }

            const sources=Array.from(
                sheet.querySelectorAll(
                    '[data-tish-sticker-source="modifier"]'
                )
            );

            const internal=[];
            const occurrences=new Map();

            for(const source of sources){

                if(source.hidden)continue;

                for(const child of source.children){

                    if(child.hidden)continue;

                    const name=child.textContent.trim();

                    if(!name)continue;

                    const n=(occurrences.get(name)||0)+1;

                    occurrences.set(name,n);

                    internal.push({
                        key:'modifier:'+name+':'+n,
                        name:name,
                        meta:''
                    });
                }
            }

            const sides=typeof mealEntries==='function'
                ?mealEntries().filter(row=>
                    row.item&&row.count>0
                ).map(row=>{

                    const count=row.count*qty;

                    const price=Number(row.item.price)*count;

                    return {
                        key:'side:'+row.id,
                        name:row.item.name,
                        meta:'× '+count+(
                            Number.isFinite(price)
                                ?' · +'+builderMoney(price)
                                :''
                        )
                    };
                })
                :[];

            const rows=[...internal,...sides];

            const wanted=new Set(
                rows.map(row=>row.key)
            );

            for(const [key,sticker] of stickers){

                if(!wanted.has(key)){

                    stickers.delete(key);

                    const el=sticker.el;

                    if(matchMedia(
                        '(prefers-reduced-motion: reduce)'
                    ).matches){

                        el.remove();

                    }else{

                        el.classList.remove('is-new');
                        el.classList.add('is-removing');

                        setTimeout(()=>{

                            el.remove();

                            if(!host.children.length){
                                host.hidden=true;
                            }

                        },200);
                    }
                }
            }

            rows.forEach((row,index)=>{

                let sticker=stickers.get(row.key);

                if(!sticker){

                    const el=document.createElement('span');

                    
                    el.className='tish-paper-sticker';

                    if(!matchMedia(
                        '(prefers-reduced-motion: reduce)'
                    ).matches){

                        el.classList.add('is-new');

                        el.addEventListener(
                            'animationend',
                            event=>{

                                if(
                                    event.target===el
                                    &&event.animationName===
                                    'tishPaperAttachV4953'
                                ){
                                    el.classList.remove('is-new');
                                }
                            }
                        );
                    }


                    const name=document.createElement('span');

                    name.className='tish-sticker-name';

                    const meta=document.createElement('span');

                    meta.className='tish-sticker-meta';

                    el.append(name,meta);

                    sticker={el,name,meta};

                    stickers.set(row.key,sticker);
                }

                if(sticker.name.textContent!==row.name){

                    sticker.name.textContent=row.name;
                }

                if(sticker.meta.textContent!==row.meta){

                    const hadValue=
                        sticker.meta.textContent.length>0;

                    sticker.meta.textContent=row.meta;

                    if(
                        hadValue
                        && sticker.meta.animate
                        && !matchMedia(
                            '(prefers-reduced-motion: reduce)'
                        ).matches
                    ){

                        sticker.meta.getAnimations()
                            .forEach(a=>a.cancel());

                        sticker.meta.animate([
                            {transform:'scale(1)'},
                            {transform:'scale(1.12)'},
                            {transform:'scale(1)'}
                        ],{
                            duration:180,
                            easing:'ease-out'
                        });
                    }
                }

                
                for(const [identity,entry] of stickers){

                    if(entry.el===sticker.el){

                        sticker.el.dataset.tishStickerKey=
                            String(identity);

                        sticker.el.setAttribute('role','button');
                        sticker.el.tabIndex=0;
                        sticker.el.setAttribute(
                            'aria-haspopup','dialog'
                        );

                        break;
                    }
                }

                const active=Array.from(host.children)
                    .filter(el=>
                        !el.classList.contains('is-removing')
                    );

                if(active[index]!==sticker.el){

                    host.insertBefore(
                        sticker.el,
                        active[index]||null
                    );
                }
            });

            host.hidden=rows.length===0
                && !host.querySelector('.is-removing');

            for(const source of sources){

                source.classList.toggle(
                    'tish-sticker-source-hidden',
                    internal.length>0
                );
            }

            for(const id of [
                'tishMealPicked',
                'tishMealSummary'
            ]){

                document.getElementById(id)
                    ?.classList.toggle(
                        'tish-sticker-source-hidden',
                        sides.length>0
                    );
            }

        }catch(error){

            // Restore original labels if enhancement fails.

            host.hidden=true;

            document.querySelectorAll(
                '.tish-sticker-source-hidden'
            ).forEach(el=>{

                el.classList.remove(
                    'tish-sticker-source-hidden'
                );
            });

            console.warn('Paper stickers:',error);
        }
    }

    function schedule(){

        if(!frame){

            frame=requestAnimationFrame(render);
        }
    }

    new MutationObserver(records=>{

        if(records.some(record=>

            record.target!==host
            &&!host.contains(record.target)

        ))schedule();

    }).observe(sheet,{

        subtree:true,
        childList:true,
        characterData:true,
        attributes:true,
        attributeFilter:[
            'hidden',
            'data-tish-sticker-source'
        ]
    });

    document.addEventListener('click',schedule);

    document.addEventListener('change',schedule);

    document.addEventListener(
        'tish:availability-changed',schedule
    );

    window.addEventListener('resize',schedule,{
        passive:true
    });

    window.addEventListener('load',schedule);

    schedule();

    console.info(
        'TISH PAPER STICKERS V49.5.3 ACTIVE'
    );

})();
</script>

{{-- TISH-PAPER-STICKERS-V4952-END --}}



{{-- TISH-STICKER-POLISH-V4954 --}}

<style id="tish-sticker-polish-v4954">

#detailMedia #tishPaperStickers {
    gap:8px 6px!important;
    touch-action:pan-y;
    scrollbar-width:thin;
    padding-top:10px!important;
}

#detailMedia #tishPaperStickers
.tish-paper-sticker:nth-child(3n+1) {
    --sticker-angle:-4deg;
}

#detailMedia #tishPaperStickers
.tish-paper-sticker:nth-child(3n+2) {
    --sticker-angle:3deg;
}

#detailMedia #tishPaperStickers
.tish-paper-sticker:nth-child(3n+3) {
    --sticker-angle:-1deg;
}

#detailMedia #tishPaperStickers
.tish-paper-sticker {
    min-width:64px;
    min-height:34px;
    padding:7px 11px 6px;
    max-width:92%!important;
    filter:drop-shadow(1px 2px 1px #45090040);
}

#detailMedia #tishPaperStickers
.tish-sticker-name {
    font-size:12px;
    font-weight:800;
    line-height:1.4;
    overflow-wrap:anywhere;
}

#detailMedia #tishPaperStickers
.tish-sticker-meta {
    font-size:10px;
    line-height:1.3;
}

@media(max-width:600px){

    #detailMedia #tishPaperStickers {
        gap:7px 5px!important;
        padding:8px 4px!important;
    }

    #detailMedia #tishPaperStickers
    .tish-paper-sticker {
        min-width:48px;
        min-height:27px;
        padding:5px 8px 4px;
    }

    #detailMedia #tishPaperStickers
    .tish-sticker-name {
        font-size:11px;
    }

    #detailMedia #tishPaperStickers
    .tish-sticker-meta {
        font-size:9px;
    }

    #detailMedia #tishPaperStickers
    .tish-paper-sticker::after {
        width:18px;
        height:6px;
    }
}

</style>



<style id="tish-paper-refinement-v499">

body.tish-paper:has(#detailMedia){
    --tish-ink:#38291e;
    --tish-red:#ae170e;
    --tish-paper-light:#f7e8cd;
    --tish-torn:polygon(
        0 3%,8% 1%,17% 3%,27% 0%,
        39% 2%,51% 0%,64% 2%,75% 0%,
        89% 3%,99% 1%,98% 26%,100% 49%,
        98% 75%,100% 98%,86% 96%,
        73% 100%,61% 97%,47% 99%,
        33% 96%,20% 100%,1% 97%,
        2% 73%,0% 49%,1% 24%
    );
}

/* Product heading */

body.tish-paper .tish-detail-sheet .detail-body h1{
    position:relative;
    width:fit-content;
    max-width:100%;
    font-size:clamp(25px,3.4vw,40px)!important;
    line-height:1.35!important;
    letter-spacing:normal!important;
    margin:0 0 18px!important;
    color:var(--tish-ink)!important;
}

body.tish-paper .tish-detail-sheet .detail-body h1::after{
    content:"";
    position:absolute;
    inset-inline:0;
    bottom:-7px;
    height:4px;
    background:var(--tish-red);
    clip-path:var(--tish-torn);
    transform:rotate(-1deg);
}

/* Ingredient paper scraps */

body.tish-paper .tish-detail-sheet
.tish-ingredients-simple{
    margin:4px 0 18px!important;
}

body.tish-paper .tish-ingredient-tags{
    display:flex!important;
    flex-wrap:wrap!important;
    gap:6px!important;
    margin-top:7px!important;
}

body.tish-paper .tish-ingredient-tag{
    display:inline-block!important;
    background:#dcc29d70!important;
    color:var(--tish-ink)!important;
    padding:5px 9px!important;
    border:0!important;
    border-radius:0!important;
    clip-path:var(--tish-torn);
    font-size:12px!important;
    line-height:1.4!important;
    transform:rotate(-1deg);
}

body.tish-paper .tish-ingredient-tag:nth-child(even){
    transform:rotate(1deg);
}

/* Modifier groups */

body.tish-paper #pickerContainer .picker-group{
    margin:12px 0!important;
    padding:0!important;
    background:transparent!important;
    border:0!important;
    box-shadow:none!important;
}

body.tish-paper #pickerContainer .picker-group-head{
    margin-bottom:10px!important;
    gap:8px!important;
}

body.tish-paper #pickerContainer .picker-group-head h4{
    color:var(--tish-ink)!important;
    font-size:17px!important;
    font-weight:900!important;
}

/* Paper cards without clipping interactive controls */

body.tish-paper #pickerContainer .option-row,
body.tish-paper:has(#detailMedia)
.tish-complete-meal article.tish-addon-card{
    position:relative!important;
    isolation:isolate;
    background:transparent!important;
    border:0!important;
    border-radius:0!important;
    box-shadow:none!important;
}

body.tish-paper #pickerContainer .option-row::before,
body.tish-paper:has(#detailMedia)
.tish-complete-meal article.tish-addon-card::before{
    content:"";
    position:absolute;
    inset:0;
    z-index:-1;
    pointer-events:none;

    background:
        linear-gradient(#fff5e51a,#b9916014),
        var(--tish-paper-light);

    clip-path:var(--tish-torn);
}

body.tish-paper #pickerContainer .option-row{
    min-height:55px!important;
    padding:10px 13px!important;
    margin-bottom:7px!important;
    filter:drop-shadow(0 2px 1px #61401b18);
}

body.tish-paper #pickerContainer .option-row.selected::before{
    background-color:#eacfa9;
    box-shadow:inset 0 0 0 2px var(--tish-red);
}

body.tish-paper #pickerContainer .opt-copy{
    font-weight:800!important;
    color:var(--tish-ink)!important;
}

body.tish-paper #pickerContainer .has-cost{
    color:var(--tish-red)!important;
    font-weight:800!important;
}

/* Complete meal — red paper headline */

body.tish-paper:has(#detailMedia)
.tish-complete-meal{
    margin-top:20px!important;
    padding-top:0!important;
}

body.tish-paper:has(#detailMedia)
.tish-addons-heading{
    margin:0 0 16px!important;
    padding:0!important;
    text-align:start!important;
}

body.tish-paper:has(#detailMedia)
#tishCompleteTitle{
    display:block!important;
    position:relative;
    isolation:isolate;

    color:#fff4e3!important;
    font-size:clamp(19px,2.2vw,25px)!important;
    line-height:1.5!important;
    padding:8px 16px!important;
    margin:5px 0 7px!important;
    font-weight:900!important;
}

body.tish-paper:has(#detailMedia)
#tishCompleteTitle::before{
    content:"";
    position:absolute;
    inset:0;
    z-index:-1;
    background:var(--tish-red);
    clip-path:var(--tish-torn);
}

body.tish-paper:has(#detailMedia)
.tish-addons-heading p{
    font-size:12px!important;
    margin:5px 0!important;
}

body.tish-paper:has(#detailMedia)
.tish-addon-group{
    margin:14px 0!important;
}

body.tish-paper:has(#detailMedia)
.tish-addon-group-title{
    border-bottom:1px dashed #a98b65!important;
    padding-bottom:7px!important;
    margin-bottom:9px!important;
}

body.tish-paper:has(#detailMedia)
.tish-addon-category-label h3{
    font-size:16px!important;
    font-weight:900!important;
}

body.tish-paper:has(#detailMedia)
.tish-complete-meal article.tish-addon-card{
    filter:drop-shadow(0 2px 1px #61401b20);
}

body.tish-paper:has(#detailMedia)
.tish-complete-meal article.tish-addon-card[hidden]{
    display:none!important;
}

/* Desktop balance */

@media(min-width:900px){

    body.tish-paper .tish-detail-sheet:has(>.tish-desktop-preview){
        column-gap:clamp(24px,4vw,48px)!important;
        align-items:start!important;
    }

    body.tish-paper .tish-detail-sheet .detail-body{
        padding-top:8px!important;
    }
}

/* Mobile compactness */

@media(max-width:600px){

    body.tish-paper .tish-detail-sheet .detail-body h1{
        font-size:25px!important;
    }

    body.tish-paper .tish-ingredient-tag{
        font-size:11px!important;
        padding:4px 7px!important;
    }

    body.tish-paper #pickerContainer .picker-group-head h4{
        font-size:15px!important;
    }

    body.tish-paper:has(#detailMedia)
    #tishCompleteTitle{
        font-size:20px!important;
    }
}

</style>

{{-- TISH-FLY-STICKER-V501-START --}}

<style id="tish-fly-sticker-v501">

body.tish-product-page .tish-flying-sticker{

    position:fixed!important;
    z-index:10000!important;

    width:76px;
    min-height:40px;

    display:flex;
    align-items:center;
    justify-content:center;
    flex-direction:column;

    padding:7px 6px;
    box-sizing:border-box;

    gap:2px;

    color:#432b1c;

    font-family:inherit;
    font-size:12px;
    font-weight:900;
    line-height:1.3;

    text-align:center;

    pointer-events:none!important;
    user-select:none;

    isolation:isolate;

    filter:drop-shadow(1px 3px 2px #502b2240);

    will-change:transform,opacity;

    transform:translate(-50%,-50%);
}

body.tish-product-page .tish-flying-sticker::before{

    content:"";

    position:absolute;
    inset:0;

    z-index:-1;

    background:
        url('/assets/tish-paper/light-1/category-ivory.webp')
        center/240% 240% no-repeat,
        #eddbbd;

    clip-path:polygon(
        0 5%,18% 1%,35% 4%,52% 0%,
        76% 3%,99% 1%,97% 45%,
        100% 96%,80% 98%,59% 95%,
        35% 100%,17% 96%,0 98%
    );
}

body.tish-product-page .tish-flying-sticker::after{

    content:"";

    position:absolute;

    width:25px;
    height:8px;

    top:-4px;
    left:50%;

    background:#c9a16d99;

    transform:translateX(-50%) rotate(-6deg);
}

body.tish-product-page .tish-flying-sticker img{

    display:block;

    width:35px;
    height:35px;

    border-radius:50%;

    object-fit:cover;
}

#detailMedia #tishPaperStickers
.tish-paper-sticker.tish-waiting-flight{

    opacity:0!important;
}

@media(prefers-reduced-motion:reduce){

    .tish-flying-sticker{

        display:none!important;
    }

    #detailMedia #tishPaperStickers
    .tish-paper-sticker.tish-waiting-flight{

        opacity:1!important;
    }
}

</style>

<script>

(function(){

    if(window.__tishFlyStickerV501)return;

    window.__tishFlyStickerV501=true;

    const pending=new Map();

    let watchedHost=null;
    let observer=null;
    let activeFlights=0;

    const reduced=matchMedia(
        '(prefers-reduced-motion: reduce)'
    );

    function normalize(value){

        return String(value||'')
            .replace(/[\u064B-\u065F\u0640]/g,'')
            .replace(/[\u200B-\u200F]/g,'')
            .replace(/\s+/g,' ')
            .trim()
            .toLowerCase();
    }

    function rows(host){

        return [...host.querySelectorAll(
            '.tish-paper-sticker'
        )].filter(el=>

            !el.classList.contains('is-removing')

        );
    }

    function nameOf(el){

        return normalize(

            el.querySelector('.tish-sticker-name')
                ?.textContent

        );
    }

    function matches(el,name){

        const current=nameOf(el);

        if(current===name)return true;

        if(!current.startsWith(name))return false;

        return /^[\s×x+·(\d]/i.test(
            current.slice(name.length)
        );
    }

    function center(rect){

        return {
            x:rect.left+rect.width/2,
            y:rect.top+rect.height/2
        };
    }

    function visible(rect){

        return rect.width>0 &&
            rect.height>0 &&
            rect.bottom>0 &&
            rect.right>0 &&
            rect.left<window.innerWidth &&
            rect.top<window.innerHeight;
    }

    function fly(entry,target,isNew){

        if(reduced.matches ||
            activeFlights>=3 ||
            !Element.prototype.animate){

            return;
        }

        const host=target.closest('#tishPaperStickers');

        const media=document.getElementById('detailMedia');

        if(!host || !media)return;

        const targetRect=target.getBoundingClientRect();

        const hostRect=host.getBoundingClientRect();

        if(!visible(targetRect))return;

        const end=center(targetRect);

        // Do not fly to a clipped or off-screen sticker.

        if(end.y<hostRect.top ||
            end.y>hostRect.bottom ||
            end.x<hostRect.left ||
            end.x>hostRect.right){

            return;
        }

        const start=entry.start;

        const dx=end.x-start.x;
        const dy=end.y-start.y;

        const piece=document.createElement('div');

        piece.className='tish-flying-sticker';

        piece.setAttribute('aria-hidden','true');

        piece.style.left=start.x+'px';
        piece.style.top=start.y+'px';

        if(entry.image){

            const img=document.createElement('img');

            img.alt='';
            img.src=entry.image;

            piece.appendChild(img);
        }

        const label=document.createElement('span');

        label.textContent=entry.label;

        piece.appendChild(label);

        document.body.appendChild(piece);

        if(isNew){

            target.classList.remove('is-new');

            target.classList.add('tish-waiting-flight');
        }

        activeFlights++;

        let done=false;
        let timer;
        let animation;

        function finish(){

            if(done)return;
            done=true;

            clearTimeout(timer);

            piece.remove();

            target.classList.remove(
                'tish-waiting-flight'
            );

            activeFlights=Math.max(0,activeFlights-1);

            if(target.isConnected &&
                !target.classList.contains('is-removing') &&
                !reduced.matches){

                target.animate([

                    {scale:'1.08'},

                    {scale:'.96'},

                    {scale:'1'}

                ],{

                    duration:150,

                    easing:'ease-out'

                });
            }
        }

        function transform(x,y,rotate,scale){

            return `translate3d(${x}px,${y}px,0)
                translate(-50%,-50%)
                rotate(${rotate}deg)
                scale(${scale})`;
        }

        const curve=Math.min(
            65,
            Math.max(20,Math.abs(dy)*.14)
        );

        try{

            animation=piece.animate([

                {
                    transform:transform(0,0,-6,1),
                    opacity:1,
                    offset:0
                },

                {
                    transform:transform(
                        dx*.28,
                        dy*.28-curve,
                        14,
                        1.04
                    ),
                    opacity:1,
                    offset:.35
                },

                {
                    transform:transform(
                        dx*.78,
                        dy*.78-curve*.35,
                        -8,
                        .85
                    ),
                    opacity:1,
                    offset:.78
                },

                {
                    transform:transform(
                        dx,dy,-4,.65
                    ),
                    opacity:.7,
                    offset:1
                }

            ],{

                duration:450,

                easing:'cubic-bezier(.22,.65,.24,1)',

                fill:'forwards'

            });

            animation.finished.then(finish,finish);

            timer=setTimeout(finish,650);

        }catch(error){

            finish();
        }
    }

    function reconcile(){

        if(!watchedHost)return;

        const current=rows(watchedHost);

        for(const [key,entry] of pending){

            const target=current.find(el=>

                matches(el,entry.name) &&

                (
                    !entry.before.has(el) ||

                    entry.before.get(el)!==
                        el.textContent
                )

            );

            if(!target)continue;

            pending.delete(key);

            fly(

                entry,

                target,

                !entry.before.has(target)

            );
        }
    }

    function watch(host){

        if(watchedHost===host)return;

        observer?.disconnect();

        pending.clear();

        watchedHost=host;

        observer=new MutationObserver(reconcile);

        observer.observe(host,{

            childList:true,

            subtree:true,

            characterData:true

        });
    }

    document.addEventListener('click',event=>{

        if(reduced.matches)return;

        const el=event.target instanceof Element
            ? event.target
            : event.target?.parentElement;

        if(!el)return;

        const host=document.getElementById(
            'tishPaperStickers'
        );

        if(!host)return;

        let row;
        let name;
        let image;

        const modifier=el.closest(
            '#pickerContainer .option-row[data-modifier]'
        );

        const side=el.closest(
            'button[data-addon-id]'
        );

        if(modifier){

            // No flight when removing a modifier.

            if(el.closest('[data-qty-minus]'))return;

            if(modifier.classList.contains('selected') &&
                !el.closest('[data-qty-plus]')){

                return;
            }

            row=modifier;

            name=row.querySelector('.opt-copy')
                ?.textContent;

            image=row.querySelector(
                '.tish-modifier-art'
            );

        }else if(side){

            if(side.disabled ||
                side.getAttribute('aria-disabled')==='true'){

                return;
            }

            row=side.closest('.tish-addon-card');

            if(!row)return;

            name=row.querySelector(
                '.tish-addon-info strong'
            )?.textContent;

            image=row.querySelector(
                '.tish-addon-photo img'
            );

        }else{

            return;
        }

        if(!name?.trim())return;

        const sourceRect=(
            image || row
        ).getBoundingClientRect();

        if(!visible(sourceRect))return;

        watch(host);

        const key=normalize(name);

        const entry={

            name:key,

            label:name.trim(),

            start:center(sourceRect),

            image:image?.currentSrc ||
                  image?.src || '',

            before:new Map(

                rows(host).map(el=>[

                    el,

                    el.textContent

                ])

            )
        };

        pending.set(key,entry);

        // Wait for the existing sticker engine to
        // confirm that the addition was accepted.

        requestAnimationFrame(reconcile);

        setTimeout(()=>{

            if(pending.get(key)===entry){

                pending.delete(key);
            }

        },400);

    },true);

    console.info('TISH FLY TO STICKER V50.1 ACTIVE');

})();

</script>
{{-- TISH-FLY-STICKER-V501-END --}}

{{-- TISH-SMART-STICKERS-V502 --}}

<style id="tish-smart-stickers-v502">

#detailMedia #tishPaperStickers
.tish-paper-sticker[data-tish-sticker-key]{

    cursor:pointer;
    pointer-events:auto!important;
    touch-action:manipulation;
    -webkit-tap-highlight-color:transparent;
}

#detailMedia #tishPaperStickers
.tish-paper-sticker[data-tish-sticker-key]:focus-visible{

    outline:2px dashed #fff4df;
    outline-offset:4px;
}

#detailMedia #tishPaperStickers
.tish-paper-sticker.is-removing{

    pointer-events:none!important;
}

body.tish-product-page #tishStickerEditor{

    position:fixed;
    z-index:10020;

    width:min(225px,calc(100vw - 24px));

    box-sizing:border-box;
    padding:14px;

    border:1px solid #b89a7055;
    border-radius:7px 5px 9px 4px;

    background:
        url('/assets/tish-paper/light-1/category-ivory.webp')
        center/260% 260% no-repeat,
        #f5e4c7;

    color:#42291b;

    box-shadow:0 5px 15px #57351f30;

    font-family:inherit;
    text-align:start;

    animation:tishStickerEditorInV502 .16s ease-out;
}

#tishStickerEditor[hidden]{
    display:none!important;
}

#tishStickerEditor .tish-editor-head{

    display:flex;
    align-items:center;
    justify-content:space-between;

    font-size:15px;
    font-weight:900;
    gap:8px;
}

#tishStickerEditor .tish-editor-qty{

    display:flex;
    align-items:center;
    justify-content:center;

    gap:12px;
    padding:10px 0;
}

#tishStickerEditor button{

    font-family:inherit;
    cursor:pointer;

    background:#e6cda7;
    color:#ad190e;

    border:0;
    border-radius:5px 8px 6px 4px;

    min-width:40px;
    min-height:40px;

    font-size:18px;
    font-weight:900;
}

#tishStickerEditor button[hidden]{
    display:none!important;
}

#tishStickerEditor button:disabled{

    opacity:.35;
    cursor:default;
}

#tishStickerEditor [data-action="remove"]{

    width:100%;

    background:#ad190e;
    color:#fff3df;

    font-size:12px;
    padding:8px;
}

#tishStickerEditor .tish-editor-meta{

    font-size:12px;
    font-weight:800;

    text-align:center;
    color:#ad190e;

    margin:4px 0;
}

#tishStickerEditor .tish-editor-hint{

    text-align:center;
    font-size:11px;
    line-height:1.5;
}

@keyframes tishStickerEditorInV502{

    from{
        opacity:0;
        transform:translateY(5px) scale(.98);
    }

    to{
        opacity:1;
        transform:translateY(0) scale(1);
    }
}

@media(prefers-reduced-motion:reduce){

    #tishStickerEditor{
        animation:none!important;
    }
}

</style>

<script>

(function(){

    if(window.__tishSmartStickersV502)return;

    window.__tishSmartStickersV502=true;

    let target=null;
    let panel=null;
    let observer=null;
    let acting=false;
    let frame=0;

    const english=document.documentElement.lang
        .toLowerCase().startsWith('en');

    const t=(ar,en)=>english?en:ar;

    function normalize(value){

        return String(value||'')
            .normalize('NFKC')
            .replace(/[\u064B-\u065F\u0640]/g,'')
            .replace(/[\u200E\u200F]/g,'')
            .replace(/\s+/g,' ')
            .trim()
            .toLowerCase();
    }

    function matches(label,name){

        const a=normalize(label);
        const b=normalize(name);

        if(!b)return false;

        if(a===b)return true;

        return a.startsWith(b) &&
            /^\s*(?:[×x+·(]|\d)/i.test(
                a.slice(b.length)
            );
    }

    function integer(value){

        const m=String(value||'').trim()
            .match(/^(?:×\s*)?(\d+)$/);

        return m?Number(m[1]):null;
    }

    function enabled(button){

        return !!button &&
            !button.disabled &&
            button.getAttribute('aria-disabled')!=='true';
    }

    function resolve(sticker){

        if(!sticker?.isConnected)return null;

        const key=sticker.dataset.tishStickerKey||'';

        // Side products use the exact product ID.

        if(/^side:\d+$/.test(key)){

            const id=key.slice(5);

            const cards=[...document.querySelectorAll(
                '.tish-addon-card'
            )].filter(card=>

                [...card.querySelectorAll(
                    'button[data-addon-id]'
                )].some(b=>b.dataset.addonId===id)

            );

            if(cards.length!==1)return null;

            const card=cards[0];

            const minus=card.querySelector(
                'button.tish-meal-minus,'+
                'button[data-addon-minus],'+
                'button[data-meal-minus]'
            );

            const plus=[...card.querySelectorAll(
                'button[data-addon-id]'
            )].find(b=>
                b.dataset.addonId===id &&
                b!==minus
            );

            const count=integer(
                card.querySelector('.tish-meal-count')
                    ?.textContent
            );

            return {
                type:'side',
                plus,minus,count
            };
        }

        // Internal modifiers: only act on a unique
        // matching selected option.

        if(key.startsWith('modifier:')){

            const label=sticker.querySelector(
                '.tish-sticker-name'
            )?.textContent;

            const candidates=[...document.querySelectorAll(
                '#pickerContainer .option-row'+
                '[data-modifier].selected'
            )].filter(row=>

                matches(
                    label,
                    row.querySelector('.opt-copy')
                        ?.textContent
                )

            );

            if(candidates.length!==1)return null;

            const row=candidates[0];

            const plus=row.querySelector('[data-qty-plus]');
            const minus=row.querySelector('[data-qty-minus]');

            const count=integer(
                row.querySelector('.modifier-qty > span')
                    ?.textContent
            ) ?? 1;

            return {
                type:'modifier',
                row,plus,minus,count
            };
        }

        return null;
    }

    function close(restoreFocus=false){

        observer?.disconnect();
        observer=null;

        const previous=target;

        target=null;

        if(panel){

            panel.remove();
            panel=null;
        }

        if(previous){

            previous.setAttribute(
                'aria-expanded','false'
            );

            if(restoreFocus && previous.isConnected){
                previous.focus({preventScroll:true});
            }
        }
    }

    function position(){

        if(!panel || !target)return;

        const r=target.getBoundingClientRect();

        const w=panel.offsetWidth;
        const h=panel.offsetHeight;

        const left=Math.max(
            12,
            Math.min(
                innerWidth-w-12,
                r.left+r.width/2-w/2
            )
        );

        let top=r.bottom+8;

        if(top+h>innerHeight-12){
            top=r.top-h-8;
        }

        panel.style.left=left+'px';

        panel.style.top=Math.max(8,top)+'px';
    }

    function refresh(){

        frame=0;

        if(!panel || !target)return;

        if(!target.isConnected ||
            target.classList.contains('is-removing')){

            close();

            return;
        }

        const source=resolve(target);

        const plus=panel.querySelector('[data-action="plus"]');
        const minus=panel.querySelector('[data-action="minus"]');
        const remove=panel.querySelector('[data-action="remove"]');

        panel.querySelector('.tish-editor-name')
            .textContent=target.querySelector(
                '.tish-sticker-name'
            )?.textContent||'';

        panel.querySelector('.tish-editor-meta')
            .textContent=target.querySelector(
                '.tish-sticker-meta'
            )?.textContent||'';

        panel.querySelector('.tish-editor-count')
            .textContent=source?.count??'';

        plus.hidden=!source?.plus;
        minus.hidden=!source?.minus;

        plus.disabled=!enabled(source?.plus);
        minus.disabled=!enabled(source?.minus);

        if(source?.type==='modifier' &&
            source.count<=1){

            minus.disabled=true;
        }

        if(source?.plus?.dataset.max &&
            source.count>=Number(source.plus.dataset.max)){

            plus.disabled=true;
        }

        remove.hidden=!(
            source?.type==='modifier' ||
            (
                source?.type==='side' &&
                enabled(source.minus) &&
                source.count>=1 &&
                source.count<=5
            )
        );

        panel.querySelector('.tish-editor-qty').hidden=
            !source?.plus && !source?.minus;

        panel.querySelector('.tish-editor-hint').textContent=
            source
            ? (
                source.type==='side'
                ? t('الكمية لكل وجبة','Quantity per meal')
                : ''
            )
            : t(
                'عدّل هذا الخيار من قائمة الإضافات.',
                'Edit this choice in the options list.'
            );

        position();
    }

    function schedule(){

        if(frame)return;

        frame=requestAnimationFrame(refresh);
    }

    function perform(action){

        const source=resolve(target);

        if(!source)return;

        acting=true;

        try{

            if(action==='plus' &&
                enabled(source.plus)){

                source.plus.click();

            }else if(action==='minus' &&
                enabled(source.minus)){

                if(source.type==='side' ||
                    source.count>1){

                    source.minus.click();
                }

            }else if(action==='remove'){

                if(source.type==='modifier'){

                    source.row.click();

                    close();

                }else if(
                    source.count>=1 &&
                    source.count<=5
                ){

                    // Reuse the actual decrement control.
                    // Stop if the original UI rejects a change.

                    for(let i=0;i<5;i++){

                        const current=resolve(target);

                        if(!current ||
                            !enabled(current.minus) ||
                            !current.count)break;

                        const before=current.count;

                        current.minus.click();

                        const after=resolve(target);

                        if(!after ||
                            after.count===null ||
                            after.count>=before)break;
                    }

                    schedule();
                }
            }

        }finally{

            acting=false;

            schedule();
        }
    }

    function open(sticker){

        if(target===sticker){

            close();

            return;
        }

        close();

        target=sticker;

        panel=document.createElement('div');

        panel.id='tishStickerEditor';
        panel.setAttribute('role','dialog');
        panel.setAttribute(
            'aria-label',
            t('تعديل الإضافة','Edit addition')
        );

        panel.dir=document.documentElement.dir||
            (english?'ltr':'rtl');

        panel.innerHTML=`
            <div class="tish-editor-head">
                <span class="tish-editor-name"></span>
                <button type="button"
                    data-action="close"
                    aria-label="${t('إغلاق','Close')}">×</button>
            </div>

            <div class="tish-editor-meta"></div>

            <div class="tish-editor-qty">
                <button type="button"
                    data-action="minus"
                    aria-label="${t('تقليل','Decrease')}">−</button>

                <strong class="tish-editor-count"></strong>

                <button type="button"
                    data-action="plus"
                    aria-label="${t('زيادة','Increase')}">+</button>
            </div>

            <button type="button" data-action="remove">
                ${t('إزالة من الوجبة','Remove from meal')}
            </button>

            <div class="tish-editor-hint"></div>
        `;

        panel.addEventListener('click',event=>{

            const button=event.target.closest('[data-action]');

            if(!button || button.disabled)return;

            const action=button.dataset.action;

            if(action==='close'){

                close(true);

            }else{

                perform(action);
            }
        });

        document.body.appendChild(panel);

        target.setAttribute('aria-expanded','true');

        const host=target.closest('#tishPaperStickers');

        if(host){

            observer=new MutationObserver(schedule);

            observer.observe(host,{
                childList:true,
                subtree:true,
                characterData:true
            });
        }

        refresh();

        panel.querySelector('[data-action="close"]')
            .focus({preventScroll:true});
    }

    document.addEventListener('click',event=>{

        if(acting)return;

        if(panel?.contains(event.target))return;

        const sticker=event.target.closest?.(
            '#detailMedia #tishPaperStickers '+
            '.tish-paper-sticker[data-tish-sticker-key]'
        );

        if(sticker &&
            !sticker.classList.contains('is-removing')){

            event.preventDefault();
            event.stopPropagation();

            open(sticker);

        }else if(panel){

            close();
        }

    },true);

    document.addEventListener('keydown',event=>{

        if(event.key==='Escape' && panel){

            event.preventDefault();

            close(true);

            return;
        }

        const sticker=event.target.closest?.(
            '#tishPaperStickers '+
            '.tish-paper-sticker[data-tish-sticker-key]'
        );

        if(sticker &&
            (event.key==='Enter'||event.key===' ')){

            event.preventDefault();

            open(sticker);
        }
    });

    document.addEventListener('scroll',event=>{

        if(panel && !panel.contains(event.target)){
            close();
        }

    },{capture:true,passive:true});

    window.addEventListener('resize',schedule,{passive:true});

    console.info('TISH SMART STICKERS V50.2 ACTIVE');

})();

</script>
