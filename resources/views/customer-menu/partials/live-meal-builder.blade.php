{{-- TISH-LIVE-MEAL-V491 --}}

@include('customer-menu.partials.css', ['bundle' => 'meal-builder'])


{{-- TISH-MEAL-UX-V4921 --}}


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


{{-- TISH-DESKTOP-V4942-START --}}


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


{{-- TISH-FLY-STICKER-V501-START --}}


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
