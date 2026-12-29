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
    const choice=document.getElementById('tvpOffers');

    const t=(ar,en)=>document.documentElement.lang==='en'?en:ar;

    const snooze='tish-visitor-push-snooze-'+branch;

    // offers: this phone also said yes to offers and new items.
    // asking: the one question put to somebody who has the meal reminders only.
    let active=false,offers=false,asking=false,busy=false,known=false;

    const offersAsked='tish-offers-asked-'+branch;

    // iPhone gives notifications only to a menu added to the home screen.
    const iphone=(/iPad|iPhone|iPod/i.test(navigator.userAgent)
        || (navigator.platform==='MacIntel' && navigator.maxTouchPoints>1))
        && !window.matchMedia('(display-mode: standalone)').matches
        && navigator.standalone!==true
        && !('PushManager' in window);

    function render(){
        const text=iphone?[
            t('إشعارات تش على الآيفون','TISH notifications on iPhone'),
            t('الآيفون يسمح بالإشعارات فقط بعد إضافة المنيو للشاشة الرئيسية: اضغط زر المشاركة، ثم «إضافة إلى الشاشة الرئيسية»، وافتح المنيو من الأيقونة الجديدة.',
              'iPhone allows notifications only after the menu is on your home screen: tap Share, then “Add to Home Screen”, and open the menu from its new icon.'),
            '',t('فهمت','Got it')
        ]:asking?[
            t('هل ترغب في استلام عروض تش؟','Want TISH offers too?'),
            t('عروض مثل عرض الخميس والأصناف الجديدة، مرتين في الأسبوع كحد أقصى وبدون إزعاج في الليل.',
              'Offers and new items, twice a week at most and never at night.'),
            t('نعم، أرسلوا لي العروض','Yes, send me offers'),
            t('لا، التذكيرات تكفي','No, reminders are enough')
        ]:active?[
            t('إشعارات تش مفعّلة','TISH notifications are on'),
            offers
                ?t('تصلك تذكيرات الوجبات، والعروض والأصناف الجديدة.','You get meal reminders, offers and new items.')
                :t('تصلك تذكيرات الوجبات فقط، بدون العروض.','You get meal reminders only, without offers.'),
            t('إلغاء كل الإشعارات','Turn everything off'),
            t('إغلاق','Close')
        ]:[
            t('ابقَ على تواصل مع تش!','Stay close to TISH!'),
            t('تصلك عروض تش والأصناف الجديدة (مرتين في الأسبوع كحد أقصى) وتذكير الفطور والغداء. يمكنك الإلغاء في أي وقت.',
              'Get TISH offers and new items (twice a week at most) and breakfast and lunch reminders. Turn them off anytime.'),
            t('نعم، فعّلها','Yes, enable notifications'),
            t('لاحقًا','Maybe later')
        ];

        document.getElementById('tvpTitle').textContent=text[0];
        document.getElementById('tvpDescription').textContent=text[1];
        enable.textContent=text[2];
        enable.hidden=iphone;
        later.textContent=text[3];
        choice.hidden=iphone||asking||!active;
        choice.textContent=offers
            ?t('إيقاف العروض فقط','Stop offers only')
            :t('استقبال العروض أيضًا','Get offers too');
        choice.disabled=busy||!known;

        document.getElementById('tvpClose')
            .setAttribute('aria-label',t('إغلاق','Close'));
        manage.textContent=t(
            'إشعارات تش والعروض',
            'TISH notifications and offers'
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
                'X-CSRF-TOKEN':window.TishMenuData.visitorPush.csrf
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
            active=offers=false;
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
        offers=!!result.offers;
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
            if(asking)localStorage.setItem(offersAsked,'1');
            else if(!active)localStorage.setItem(
                snooze,String(Date.now()+7*86400000)
            );
        }catch(_){}

        if(dialog.open)dialog.close();
        asking=false;
        render();
    }

    later.addEventListener('click',dismiss);
    document.getElementById('tvpClose')
        .addEventListener('click',dismiss);
    dialog.addEventListener('cancel',event=>{
        event.preventDefault();
        dismiss();
    });

    manage.addEventListener('click',async()=>{
        message.textContent='';
        if(!dialog.open)dialog.showModal();
        if(iphone)return;
        try{await sync();}
        catch(error){message.textContent=error.message;}
    });

    async function save(sub,wantsOffers){
        const data=sub.toJSON();

        await api(base+'/visitor-push','POST',{
            endpoint:data.endpoint,
            keys:data.keys,
            language:document.documentElement.lang==='en'
                ?'en':'ar',
            consent:true,
            offers:wantsOffers
        });

        active=true;
        offers=wantsOffers;
    }

    // Offers on or off, for a phone that already has the reminders.
    async function changeOffers(wanted){
        if(busy||!known)return;

        busy=true;
        render();
        message.textContent='';

        try{
            const sub=await current();
            if(!sub)throw new Error(
                t('اشتراك الجهاز غير موجود.',
                  'Device subscription unavailable.')
            );

            await save(sub,wanted);
            dismiss();
            notify(wanted
                ?t('تم! ستصلك عروض تش.','Done! TISH offers are on.')
                :t('توقفت العروض. تذكيرات الوجبات مستمرة.','Offers are off. Meal reminders stay on.'));
        }catch(error){
            message.textContent=error.message;
        }finally{
            busy=false;
            render();
        }
    }

    choice.addEventListener('click',()=>changeOffers(!offers));

    enable.addEventListener('click',async()=>{
        if(busy||!known)return;
        if(asking)return changeOffers(true);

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

                active=offers=false;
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
                    window.TishMenuData.visitorPush.keyUrl,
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

                await save(sub,true);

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

    if(!supported&&!(iphone&&typeof dialog.showModal==='function'))return;

    manage.hidden=false;
    render();

    if(iphone)return;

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

        let askedOffers=true;

        try{
            askedOffers=localStorage.getItem(offersAsked)==='1';
        }catch(_){}

        const question=active&&!offers&&!askedOffers;

        if((question||!active&&Date.now()>until)
            && ordered
            && Notification.permission!=='denied'
            && location.pathname.replace(/\/$/,'')===base){

            function showAfterIntro(){
                if(active!==question||offers||busy||dialog.open)return;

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

                if(question){
                    asking=true;
                    render();
                    dialog.showModal();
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
