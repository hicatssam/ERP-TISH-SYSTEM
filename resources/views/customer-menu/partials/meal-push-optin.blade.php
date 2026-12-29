<style>
#tishMealPushBox{
    position:relative;
    margin:18px auto;
    padding:20px;
    max-width:440px;
    width:calc(100% - 24px);
    text-align:center;
    color:#503927;
    background:#fff3de;
    border:1px solid #d8c3a6;
    border-radius:12px;
}
#tishMealPushBox h3{
    color:#a3261d;
    font-size:21px;
    margin:8px 0;
}
#tishMealPushBox p{
    font-size:13px;
    line-height:1.8;
}
#tishMealPushButton{
    background:#a3261d;
    color:white;
    border:0;
    border-radius:8px;
    padding:12px 20px;
    font-weight:bold;
    width:100%;
    cursor:pointer;
}
#tishMealPushButton:disabled{
    opacity:.6;
}
#tishMealPushMessage{
    margin-top:10px;
    font-size:12px;
}
</style>

<section id="tishMealPushBox" hidden>
    <div style="font-size:30px">🔔</div>
    <h3 id="tishMealPushTitle"></h3>
    <p id="tishMealPushDescription"></p>
    <button type="button" id="tishMealPushButton"></button>
    <p id="tishMealPushMessage" role="status"
       aria-live="polite"></p>
</section>

<script>
(function(){
    'use strict';

    const match=location.pathname.match(
        /\/menu\/track\/([A-Za-z0-9_-]{20,80})\/?$/
    );

    if(!match)return;

    const token=match[1];
    const box=document.getElementById('tishMealPushBox');
    const button=document.getElementById('tishMealPushButton');
    const message=document.getElementById('tishMealPushMessage');

    const t=(ar,en)=>
        document.documentElement.lang==='en'?en:ar;

    const key='tish-meal-push-preference-v1';

    let enabled=false;
    let busy=false;

    try{
        enabled=localStorage.getItem(key)==='yes'
            && 'Notification' in window
            && Notification.permission==='granted';
    }catch(_){}

    function render(){
        document.getElementById('tishMealPushTitle')
            .textContent=t(
                'ابقَ على تواصل مع تش!',
                'Stay close to TISH!'
            );

        document.getElementById('tishMealPushDescription')
            .textContent=t(
                'اشترك لتصلك تذكيرات افتتاح الفطور والغداء وقبل انتهاء كل وجبة. يمكنك إلغاء الاشتراك في أي وقت.',
                'Receive breakfast and lunch opening and closing reminders. Unsubscribe anytime.'
            );

        button.textContent=enabled
            ?t('إلغاء تذكيرات الوجبات','Unsubscribe')
            :t('فعّل تذكيرات الوجبات','Enable meal reminders');

        button.disabled=busy;
        button.setAttribute('aria-pressed',String(enabled));
    }

    async function send(url,method,payload){
        const response=await fetch(url,{
            method,
            credentials:'same-origin',
            headers:{
                'Accept':'application/json',
                'Content-Type':'application/json',
                'X-CSRF-TOKEN':@json(csrf_token())
            },
            body:JSON.stringify(payload)
        });

        const result=await response.json();

        if(!response.ok||!result.ok){
            throw new Error(t(
                'تعذر حفظ التفضيلات. حاول مجددًا.',
                'Could not save preferences. Try again.'
            ));
        }

        return result;
    }

    button.addEventListener('click',async()=>{
        if(busy)return;

        busy=true;
        render();
        message.textContent='';

        try{
            if(!window.isSecureContext
                || !('Notification' in window)
                || !('serviceWorker' in navigator)
                || !('PushManager' in window)){
                throw new Error(t(
                    'على iPhone أضف المنيو إلى الشاشة الرئيسية أولًا.',
                    'On iPhone, add the menu to your Home Screen first.'
                ));
            }

            if(enabled){
                const reg=await navigator.serviceWorker
                    .getRegistration('/');

                const sub=await reg?.pushManager
                    ?.getSubscription();

                if(!sub)throw new Error(t(
                    'تعذر العثور على اشتراك الجهاز.',
                    'Device subscription not found.'
                ));

                const data=sub.toJSON();

                await send(
                    '/menu/meal-push-subscription',
                    'DELETE',
                    {
                        endpoint:data.endpoint,
                        auth:data.keys.auth
                    }
                );

                enabled=false;
                try{localStorage.removeItem(key);}catch(_){}

                message.textContent=t(
                    'تم إلغاء تذكيرات الوجبات.',
                    'Meal reminders disabled.'
                );

            }else{
                const permission=Notification.permission
                    ==='granted'
                    ?'granted'
                    :await Notification.requestPermission();

                if(permission!=='granted'){
                    throw new Error(t(
                        'لم يتم منح إذن الإشعارات.',
                        'Notification permission denied.'
                    ));
                }

                const response=await fetch(
                    @json(route('customer-menu.push.public-key')),
                    {cache:'no-store'}
                );

                const config=await response.json();

                if(!response.ok||!config.enabled){
                    throw new Error(t(
                        'خدمة الإشعارات غير متاحة.',
                        'Notifications unavailable.'
                    ));
                }

                await navigator.serviceWorker.register(
                    '/sw.js',{scope:'/'}
                );

                const reg=await navigator.serviceWorker.ready;
                const raw=config.public_key;

                const bytes=Uint8Array.from(
                    atob(raw.replace(/-/g,'+')
                        .replace(/_/g,'/')
                        +'='.repeat((4-raw.length%4)%4)),
                    c=>c.charCodeAt(0)
                );

                const sub=await reg.pushManager.getSubscription()
                    ||await reg.pushManager.subscribe({
                        userVisibleOnly:true,
                        applicationServerKey:bytes
                    });

                const data=sub.toJSON();

                await send(
                    '/menu/track/'+encodeURIComponent(token)
                        +'/meal-push-subscription',
                    'POST',
                    {
                        endpoint:data.endpoint,
                        keys:data.keys,
                        language:document.documentElement.lang
                            ==='en'?'en':'ar',
                        consent:true
                    }
                );

                enabled=true;
                try{localStorage.setItem(key,'yes');}catch(_){}

                message.textContent=t(
                    'تم الاشتراك بنجاح! ننتظرك على الفطور والغداء.',
                    'Subscribed successfully!'
                );
            }
        }catch(error){
            message.textContent=error.message;
        }finally{
            busy=false;
            render();
        }
    });

    render();
    box.hidden=false;
})();
</script>
