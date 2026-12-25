@include('customer-menu.partials.css', ['bundle' => 'visitor-push'])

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
