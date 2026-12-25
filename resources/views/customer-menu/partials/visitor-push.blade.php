<style>
#tvpDialog{
    width:min(400px,calc(100% - 30px));
    max-height:90dvh;
    overflow:auto;
    border:1px solid #ceb18a;
    border-radius:16px;
    padding:26px;
    background:#fff2dc url('/assets/tish-paper/light-1/category-ivory.webp') center/100% 100%;
    color:#503927;
    text-align:center;
    box-shadow:0 20px 70px #38261755;
}
#tvpDialog::backdrop{background:#24170faa}
#tvpDialog h2{color:#a3261d;margin:14px 0}
#tvpDialog p{line-height:1.8;font-size:14px}
#tvpDialog button{font:inherit;cursor:pointer}
#tvpIcon{
    margin:auto;width:60px;height:60px;
    display:grid;place-items:center;
    border-radius:50%;background:#a3261d;
    color:white;font-size:27px
}
#tvpEnable{
    width:100%;padding:13px;margin-top:18px;
    border:0;border-radius:9px;
    background:#a3261d;color:white;font-weight:800
}
#tvpLater{
    border:0;background:transparent;
    color:#80634c;padding:12px
}
#tvpEnable:disabled{opacity:.6}
#tvpManage{
    border:0;background:transparent;
    color:inherit;text-decoration:underline;
    font:inherit;font-size:12px;cursor:pointer;
    padding:12px;display:block;margin:auto
}
#tvpMessage{font-size:12px}
@media print{#tvpDialog,#tvpManage{display:none!important}}

/* TISH-NOTIFICATION-V14 */

#tvpDialog:not([open]),
#tvpToast[hidden],
#tvpManage[hidden]{
    display:none!important;
}

#tvpDialog{
    position:fixed;
    inset:0;
    margin:auto;
    box-sizing:border-box;
    width:min(370px,calc(100% - 32px));
    max-height:85dvh;
    padding:32px 24px 24px;
    border:1px solid #e1c59e;
    border-radius:24px;

    background:
        url('/assets/tish-paper/light-1/background.webp')
        center/cover,
        #f5e4c6;

    color:#50311c;
    text-align:center;
    box-shadow:0 24px 70px #21120866;
    overflow:auto;
}

#tvpDialog[open]{
    animation:tvpAppear .32s
        cubic-bezier(.22,1,.36,1) both;
}

#tvpDialog::backdrop{
    background:rgba(38,24,15,.62);
    backdrop-filter:blur(4px);
}

#tvpDialog::before{
    content:"";
    position:absolute;
    top:0;
    left:0;
    width:105px;
    height:85px;
    background:#a3160d;
    clip-path:polygon(
        0 0,100% 0,83% 15%,65% 20%,
        52% 43%,31% 48%,20% 77%,0 100%
    );
    pointer-events:none;
}

#tvpDialog::after{
    content:"";
    position:absolute;
    right:0;
    top:0;
    width:100px;
    height:100px;
    background:radial-gradient(
        circle,#a3261d 1.5px,transparent 2px
    ) 0 0/9px 9px;
    mask-image:radial-gradient(
        ellipse at top right,#000,transparent 75%
    );
    pointer-events:none;
}

#tvpClose{
    position:absolute;
    left:12px;
    top:12px;
    width:34px;
    height:34px;
    padding:0;
    z-index:3;
    border:1px solid #e1c59e;
    border-radius:50%;
    background:#f9e8cc;
    color:#6b2618;
    font-size:25px!important;
    line-height:1;
    box-shadow:0 3px 8px #47241030;
}

#tvpIcon{
    position:relative;
    width:88px;
    height:88px;
    margin:3px auto 20px;
    display:grid;
    place-items:center;
    border:5px solid #f8e7ce;
    border-radius:50%;
    outline:1px solid #cfae84;
    background:radial-gradient(
        circle at 30% 20%,#c1271b,#94110b
    );
    box-shadow:0 6px 14px #6b301838;
}

#tvpIcon::before{
    content:"";
    position:absolute;
    inset:5px;
    border:1px dashed #e9c39c;
    border-radius:50%;
}

#tvpDialog .tvp-bell{
    display:block;
    font-size:43px;
    line-height:1;
    transform-origin:50% 15%;
    animation:tvpBellBounce 2.5s infinite;
}

#tvpDialog .tvp-ring{
    position:absolute;
    font-size:23px;
    font-weight:800;
    color:#a3160d;
    animation:tvpRingPulse 2.5s infinite;
}

#tvpDialog .tvp-ring-left{left:-25px}
#tvpDialog .tvp-ring-right{right:-25px}

#tvpDialog #tvpTitle{
    position:relative;
    color:#9a170f;
    margin:10px 0 20px;
    font-size:clamp(23px,6vw,28px);
    font-weight:900;
    line-height:1.45;
}

#tvpTitle::after{
    content:"";
    display:block;
    width:80px;
    height:3px;
    margin:10px auto 0;
    background:#a3160d;
    border-radius:50%;
    transform:rotate(-3deg);
}

#tvpDescription{
    margin:0 0 20px;
    color:#62452f;
    font-size:14px;
    line-height:1.9;
}

#tvpEnable,#tvpLater{
    display:block;
    box-sizing:border-box;
    width:100%;
    min-height:49px;
    padding:12px;
    border-radius:12px;
    font-weight:800!important;
    font-size:16px!important;
    cursor:pointer;
}

#tvpEnable{
    margin-top:8px;
    border:1px solid #c64c37;
    color:#fff2da;
    background:
        url('/assets/tish-paper/light-1/category-red.webp')
        center/cover,
        #a3160d;
    box-shadow:
        0 4px 0 #74130b,
        0 8px 15px #7d30182e;
}

#tvpLater{
    margin-top:13px;
    border:1px solid #c6a47c;
    background:#f3dfbe;
    color:#62452f;
    box-shadow:0 3px 6px #7d301818;
}

#tvpEnable:active,#tvpLater:active{
    transform:translateY(2px);
}

#tvpMessage:empty{display:none}

#tvpToast{
    position:fixed;
    bottom:100px;
    left:50%;
    transform:translateX(-50%);
    z-index:99999;
    width:max-content;
    max-width:calc(100% - 32px);
    padding:12px 18px;
    border-radius:10px;
    background:#2e2119;
    color:#fff2da;
    text-align:center;
    box-shadow:0 6px 20px #0003;
}

@keyframes tvpAppear{
    from{opacity:0;transform:translateY(12px) scale(.94)}
    to{opacity:1;transform:none}
}

@keyframes tvpBellBounce{
    0%,58%,100%{transform:translateY(0) rotate(0)}
    10%{transform:translateY(-13px) rotate(-13deg)}
    20%{transform:translateY(0) rotate(13deg)}
    30%{transform:translateY(-7px) rotate(-10deg)}
    40%{transform:translateY(0) rotate(6deg)}
    48%{transform:rotate(0)}
}

@keyframes tvpRingPulse{
    0%,48%,100%{opacity:0}
    12%,32%{opacity:1}
}

@media(prefers-reduced-motion:reduce){
    #tvpDialog,#tvpDialog .tvp-bell,
    #tvpDialog .tvp-ring{
        animation:none!important;
    }
}


/* TISH-FULL-PAPER-V141 */

#tvpDialog{
    border:0!important;
    border-radius:0!important;
    background:transparent!important;
    box-shadow:none!important;
    isolation:isolate;
    overflow:auto!important;
    padding:38px 30px 32px!important;
    filter:drop-shadow(0 12px 16px #21120855);
}

#tvpDialog::before{
    content:""!important;
    position:absolute!important;
    inset:0!important;
    width:100%!important;
    height:100%!important;
    background:
        url('/assets/tish-paper/light-1/background.webp')
        center/cover!important;
    clip-path:none!important;
    -webkit-mask:url('/assets/tish-paper/light-1/category-ivory.webp')
        center/100% 100% no-repeat!important;
    mask:url('/assets/tish-paper/light-1/category-ivory.webp')
        center/100% 100% no-repeat!important;
    z-index:-1;
    pointer-events:none;
}

#tvpDialog::after{
    display:none!important;
}

#tvpIcon{
    border:0!important;
    outline:0!important;
    border-radius:0!important;
    background:transparent!important;
    box-shadow:none!important;
    isolation:isolate;
    width:100px!important;
    height:100px!important;
}

#tvpIcon::before{
    content:""!important;
    position:absolute;
    inset:0!important;
    border:0!important;
    border-radius:0!important;
    background:
        url('/assets/tish-paper/light-1/product-disc.webp')
        center/contain no-repeat,
        #a3160d;
    background-blend-mode:multiply;
    -webkit-mask:url('/assets/tish-paper/light-1/product-disc.webp')
        center/contain no-repeat;
    mask:url('/assets/tish-paper/light-1/product-disc.webp')
        center/contain no-repeat;
    z-index:-1;
}

#tvpClose{
    top:19px!important;
    left:19px!important;
    width:37px!important;
    height:37px!important;
    border:0!important;
    border-radius:0!important;
    box-shadow:none!important;
    background:
        url('/assets/tish-paper/light-1/favorite-disc.webp')
        center/contain no-repeat!important;
}

#tvpEnable,#tvpLater{
    border:0!important;
    border-radius:0!important;
    box-shadow:none!important;
    min-height:58px!important;
    padding:14px 20px!important;
    background-color:transparent!important;
    filter:drop-shadow(0 4px 3px #44200c30);
}

#tvpEnable{
    background:
        url('/assets/tish-paper/light-1/category-red.webp')
        center/100% 100% no-repeat!important;
    color:#fff2da!important;
}

#tvpLater{
    background:
        url('/assets/tish-paper/light-1/category-ivory.webp')
        center/100% 100% no-repeat!important;
    color:#62452f!important;
}

#tvpDialog #tvpTitle{
    font-weight:900!important;
}

#tvpTitle::after{
    border-radius:0!important;
    height:7px!important;
    width:100px!important;
    background:
        url('/assets/tish-paper/light-1/category-red.webp')
        center/100% 100% no-repeat!important;
}

#tvpDialog::backdrop{
    backdrop-filter:blur(3px);
    background:#24170f99;
}

/* TISH-FULL-PAPER-V141 END */


/* TISH-PAPER-POLISH-V142 */

#tvpDialog{
    width:min(390px,calc(100% - 24px))!important;
    padding:54px 35px 58px!important;
    max-height:94dvh!important;
}

#tvpDialog::before{
    background-size:cover!important;
}

#tvpClose{
    top:43px!important;
    left:35px!important;
    width:32px!important;
    height:32px!important;

    display:grid!important;
    place-items:center!important;

    padding:0!important;
    line-height:1!important;
    font-size:22px!important;
    color:#8d170d!important;
}

#tvpClose:focus-visible{
    outline:2px dashed #a3160d!important;
    outline-offset:3px;
}

#tvpIcon{
    width:84px!important;
    height:84px!important;
    margin:0 auto 20px!important;
}

#tvpDialog .tvp-bell{
    font-size:40px!important;
}

#tvpDialog #tvpTitle{
    font-size:clamp(21px,5.5vw,26px)!important;
    margin:0 0 16px!important;
}

#tvpDescription{
    font-size:14px!important;
    line-height:1.9!important;
    margin:0 0 20px!important;
}

#tvpEnable,#tvpLater{
    min-height:54px!important;
    padding:12px 18px!important;
}

#tvpLater{
    margin-top:10px!important;
    color:#56351f!important;
}

@media(max-width:360px){
    #tvpDialog{
        padding:46px 26px 48px!important;
    }

    #tvpClose{
        left:27px!important;
        top:35px!important;
    }
}


/* TISH-PAPER-POLISH-V143 */

#tvpDialog{
    width:min(400px,calc(100% - 20px))!important;
    padding:64px 39px 70px!important;
}

#tvpDialog::before{
    background:
        url('/assets/tish-paper/light-1/background.webp')
        center/cover!important;

    -webkit-mask:none!important;
    mask:none!important;

    clip-path:polygon(
        3% 5%,8% 6%,12% 3%,17% 5%,22% 2%,
        28% 4%,34% 1%,40% 4%,46% 2%,53% 5%,
        60% 2%,67% 4%,73% 1%,80% 4%,87% 2%,
        94% 6%,97% 12%,98% 30%,97% 48%,
        99% 67%,97% 85%,94% 96%,87% 98%,
        80% 96%,72% 99%,64% 97%,56% 100%,
        48% 97%,40% 99%,32% 96%,24% 98%,
        16% 96%,8% 99%,3% 95%,2% 77%,
        3% 58%,1% 40%,3% 20%
    )!important;
}

#tvpClose{
    top:45px!important;
    left:34px!important;
    width:40px!important;
    height:40px!important;
    border-radius:50%!important;
    background:#e8d1ad
        url('/assets/tish-paper/light-1/background.webp')
        center/cover!important;
    font-size:25px!important;
}

#tvpClose:focus:not(:focus-visible){
    outline:none!important;
}

#tvpIcon{
    width:91px!important;
    height:91px!important;
    margin-bottom:22px!important;
}

#tvpIcon::before{
    background:
        url('/assets/tish-paper/light-1/background.webp')
        center/cover,
        #a3160d!important;
    background-blend-mode:multiply!important;
}

#tvpDialog .tvp-bell{
    font-size:46px!important;
}

#tvpDialog .tvp-ring{
    font-size:0!important;
    width:16px;
    height:30px;
    border:3px solid #a3160d;
    border-top-color:transparent;
    border-bottom-color:transparent;
    border-radius:50%;
}

#tvpDialog .tvp-ring-left{
    border-right-color:transparent;
}

#tvpDialog .tvp-ring-right{
    border-left-color:transparent;
}

#tvpEnable,#tvpLater{
    min-height:61px!important;
    filter:drop-shadow(0 3px 2px #51301940);
}

#tvpLater{
    margin-top:8px!important;
}

@media(max-width:360px){
    #tvpDialog{
        padding:55px 29px 58px!important;
    }
}

@media(max-height:580px){
    #tvpDialog{
        padding-top:40px!important;
        padding-bottom:40px!important;
    }

    #tvpIcon{
        width:65px!important;
        height:65px!important;
    }
}

</style>

<dialog id="tvpDialog" aria-labelledby="tvpTitle" aria-describedby="tvpDescription">
    <button type="button" id="tvpClose" aria-label="إغلاق">×</button>
    <div id="tvpIcon" aria-hidden="true">
    <span class="tvp-ring tvp-ring-left">((</span>
    <span class="tvp-bell">🔔</span>
    <span class="tvp-ring tvp-ring-right">))</span>
</div>
    <h2 id="tvpTitle">خليك قريب من تش!</h2>
    <p id="tvpDescription"></p>
    <button type="button" id="tvpEnable"></button>
    <button type="button" id="tvpLater"></button>
    <p id="tvpMessage" role="status" aria-live="polite"></p>
</dialog>

<button type="button" id="tvpManage" hidden></button>
<div id="tvpToast" role="status" aria-live="polite" hidden></div>

<script>
(function(){
    'use strict';

    const match=location.pathname.match(
        /^\/menu\/([A-Za-z0-9_-]+)(?:\/|$)/
    );

    if(!match || ['track','push','meal-push-subscription']
        .includes(match[1]))return;

    const branch=match[1];
    const base='/menu/'+encodeURIComponent(branch);

    const dialog=document.getElementById('tvpDialog');
    const enable=document.getElementById('tvpEnable');
    const later=document.getElementById('tvpLater');
    const manage=document.getElementById('tvpManage');
    const message=document.getElementById('tvpMessage');

    const t=(ar,en)=>document.documentElement.lang==='en'?en:ar;

    const snooze='tish-visitor-push-snooze-'+branch;

    let active=false,busy=false,known=false;

    function render(){
        document.getElementById('tvpTitle').textContent=
            t('خليك قريب من تش!','Stay close to TISH!');

        document.getElementById('tvpDescription').textContent=
            t(
                'فعّل تذكيرات افتتاح الفطور والغداء وقبل انتهاء كل وجبة. يمكنك إلغاء الاشتراك بأي وقت.',
                'Get breakfast and lunch reminders. Unsubscribe anytime.'
            );

        enable.textContent=active
            ?t('إلغاء الاشتراك','Unsubscribe')
            :t('نعم، فعّلها','Yes, enable notifications');

        later.textContent=active
            ?t('إغلاق','Close')
            :t('لاحقًا','Maybe later');

        document.getElementById('tvpClose')
            .setAttribute('aria-label',t('إغلاق','Close'));
        manage.textContent=t(
            'إعدادات تذكيرات الوجبات',
            'Meal notification settings'
        );

        enable.disabled=busy||!known;
    }

    async function api(url,method,data){
        const response=await fetch(url,{
            method,
            credentials:'same-origin',
            cache:'no-store',
            headers:{
                'Accept':'application/json',
                'Content-Type':'application/json',
                'X-CSRF-TOKEN':@json(csrf_token())
            },
            body:JSON.stringify(data)
        });

        const result=await response.json();

        if(!response.ok||!result.ok)throw new Error(
            t('تعذر حفظ الإعدادات. حاول مجددًا.',
              'Could not save settings. Try again.')
        );

        return result;
    }

    async function current(){
        const reg=await navigator.serviceWorker
            .getRegistration('/');

        return await reg?.pushManager?.getSubscription();
    }

    async function sync(){
        known=false;
        render();

        const sub=await current();

        if(!sub){
            active=false;
            known=true;
            render();
            return;
        }

        const data=sub.toJSON();

        const result=await api(
            base+'/visitor-push/status','POST',
            {endpoint:data.endpoint,auth:data.keys.auth}
        );

        active=result.subscribed;
        known=true;
        render();
    }

    function notify(text){
        if(window.CustomerMenu?.toast){
            window.CustomerMenu.toast(text);
        }else{
            const toast=document.getElementById('tvpToast');
            toast.textContent=text;
            toast.hidden=false;
            clearTimeout(notify.timer);
            notify.timer=setTimeout(()=>toast.hidden=true,4000);
        }
    }

    function dismiss(){
        try{
            if(!active)localStorage.setItem(
                snooze,String(Date.now()+7*86400000)
            );
        }catch(_){}

        if(dialog.open)dialog.close();
    }

    later.addEventListener('click',dismiss);
    document.getElementById('tvpClose')
        .addEventListener('click',dismiss);
    dialog.addEventListener('cancel',event=>{
        event.preventDefault();
        dismiss();
    });

    manage.addEventListener('click',async()=>{
        if(!dialog.open)dialog.showModal();
        try{await sync();}
        catch(error){message.textContent=error.message;}
    });

    enable.addEventListener('click',async()=>{
        if(busy||!known)return;

        busy=true;
        render();
        message.textContent='';

        try{
            if(active){
                const sub=await current();
                if(!sub)throw new Error(
                    t('اشتراك الجهاز غير موجود.',
                      'Device subscription unavailable.')
                );

                const data=sub.toJSON();

                await api('/menu/meal-push-subscription','DELETE',{
                    endpoint:data.endpoint,
                    auth:data.keys.auth
                });

                active=false;
                dismiss();

            }else{
                dismiss();
                const permission=Notification.permission==='granted'
                    ?'granted'
                    :await Notification.requestPermission();

                if(permission!=='granted')throw new Error(
                    t('فعّل إذن الإشعارات من إعدادات المتصفح.',
                      'Allow notifications in browser settings.')
                );

                const response=await fetch(
                    @json(route('customer-menu.push.public-key')),
                    {cache:'no-store'}
                );

                const config=await response.json();

                if(!response.ok||!config.enabled)
                    throw new Error(
                        t('الإشعارات غير متاحة حاليًا.',
                          'Notifications unavailable.')
                    );

                await navigator.serviceWorker.register('/sw.js',{
                    scope:'/'
                });

                const reg=await navigator.serviceWorker.ready;

                const raw=config.public_key;

                const bytes=Uint8Array.from(
                    atob(raw.replace(/-/g,'+').replace(/_/g,'/')
                    +'='.repeat((4-raw.length%4)%4)),
                    c=>c.charCodeAt(0)
                );

                const sub=await reg.pushManager.getSubscription()
                    ||await reg.pushManager.subscribe({
                        userVisibleOnly:true,
                        applicationServerKey:bytes
                    });

                const data=sub.toJSON();

                await api(base+'/visitor-push','POST',{
                    endpoint:data.endpoint,
                    keys:data.keys,
                    language:document.documentElement.lang==='en'
                        ?'en':'ar',
                    consent:true
                });

                active=true;

                try{localStorage.removeItem(snooze);}catch(_){}

                notify(t(
                    'تم تفعيل إشعارات تش بنجاح!',
                    'TISH notifications enabled!'
                ));
            }

        }catch(error){
            if(dialog.open){
                message.textContent=error.message;
            }else{
                notify(error.message);
            }
        }finally{
            busy=false;
            render();
        }
    });

    const supported=window.isSecureContext
        && 'Notification' in window
        && 'PushManager' in window
        && 'serviceWorker' in navigator
        && typeof dialog.showModal==='function';

    if(!supported)return;

    manage.hidden=false;
    render();

    sync().then(()=>{
        let until=0;

        try{
            until=Number(localStorage.getItem(snooze)||0);
        }catch(_){}

        // Ask only someone who has already ordered from this device.
        let ordered=false;

        try{
            ordered=JSON.parse(
                localStorage.getItem('customer_menu_orders')||'[]'
            ).length>0;
        }catch(_){}

        if(!active
            && ordered
            && Notification.permission!=='denied'
            && Date.now()>until
            && location.pathname.replace(/\/$/,'')===base){

            function showAfterIntro(){
                if(active||busy||dialog.open)return;

                const intro=document.getElementById('intro');

                if(intro && !intro.classList.contains('hide')
                    && getComputedStyle(intro).display!=='none'
                    && getComputedStyle(intro).visibility!=='hidden'){
                    setTimeout(showAfterIntro,500);
                    return;
                }

                if(document.hidden){
                    setTimeout(showAfterIntro,1500);
                    return;
                }

                try{
                    if(Date.now()<Number(
                        localStorage.getItem(snooze)||0
                    ))return;
                }catch(_){}

                if(Notification.permission!=='denied'){
                    dialog.showModal();
                }
            }

            setTimeout(showAfterIntro,2500);
        }
    }).catch(console.warn);
})();
</script>



<script>
// TISH-SERVICE-BELL-V145
(function(){

    const dialog=document.getElementById('tvpDialog');
    const bell=dialog?.querySelector('.tvp-bell');

    if(!dialog||!bell)return;

    const sound=new Audio(
        '/assets/tish-paper/intro/service-bell.mp3?v=145'
    );

    // 200 KB: fetched only when the bell really rings.
    sound.preload='none';
    sound.volume=0.45;

    let timer;

    function stop(){
        clearTimeout(timer);
        sound.pause();
        sound.currentTime=0;
    }

    function ring(){
        if(!dialog.open||document.hidden)return;

        stop();

        sound.play().then(()=>{
            if(!dialog.open||document.hidden){
                stop();
                return;
            }

            timer=setTimeout(stop,1800);

        }).catch(()=>{});
    }

    bell.addEventListener('animationstart',ring);
    bell.addEventListener('animationiteration',ring);

    dialog.addEventListener('close',stop);

    dialog.addEventListener('pointerdown',event=>{
        if(!event.target.closest('button')){
            ring();
        }
    });

    document.addEventListener('visibilitychange',()=>{
        if(document.hidden)stop();
    });

})();
</script>
