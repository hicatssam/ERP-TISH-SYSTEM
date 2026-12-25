{{-- Shared device opt-in for future orders. Tracking keeps its order-specific control. --}}
@include('customer-menu.partials.css', ['bundle' => 'order-alert'])
<script>
(function () {
    'use strict';
    if (window.TishFutureOrderAlerts) return;
    window.TishFutureOrderAlerts = true;
    function mount() {
        if (document.body.id === 'tishTrack' || document.querySelector('#enableOrderAlerts')) return;
        const host = document.querySelector('.cart-reference-actions,.cm-unified-header-actions,.tish-drive-hero-actions,.branch-brand,.tish-invoice-toolbar');
        if (!host) return;
        // Replace only the old cart toggle, not the tracking page's own control.
        const previous = host.querySelector('#cartOrderAlerts');
        if (previous) previous.remove();
        host.querySelector('#cartOrderAlertsHint')?.remove();
        host.classList.add('tish-alert-host');
        host.closest('.cm-unified-header')?.classList.add('tish-alert-header');
        const button = document.createElement('button');
        button.type = 'button';
        button.className = 'tish-future-alert';
        button.setAttribute('aria-pressed','false');
        button.innerHTML = '<svg viewBox="0 0 24 24" aria-hidden="true"><path d="M12 2.5a1.5 1.5 0 0 1 1.5 1.5v.3c3 .7 4.8 3 4.8 6.2v3.8l2 2.5c.6.8 0 1.8-.9 1.8H4.6c-.9 0-1.5-1-.9-1.8l2-2.5v-3.8c0-3.2 1.8-5.5 4.8-6.2V4A1.5 1.5 0 0 1 12 2.5ZM9.3 20h5.4a2.8 2.8 0 0 1-5.4 0Z"/><g class="tish-alert-slash"><path d="M3 3 21 21" fill="none" stroke="#f6e7d0" stroke-width="4" stroke-linecap="round"/><path d="M3 3 21 21" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round"/></g></svg>';
        const hint = document.createElement('span');
        hint.className='tish-future-alert-hint';hint.setAttribute('role','status');hint.setAttribute('aria-live','polite');
        const language = host.querySelector('.cm-language-switch,[data-cm-language-host]');
        host.insertBefore(button,language || null);
        host.appendChild(hint);
        const key = 'tish-future-order-push-v1';
        const t = (ar,en) => document.documentElement.lang === 'en' ? en : ar;
        const supported = () => window.isSecureContext && 'Notification' in window && 'serviceWorker' in navigator && 'PushManager' in window;
        let enabled = false, busy = false, epoch = 0, errorTimer;
        function preferred(){try{return localStorage.getItem(key)==='yes';}catch(_){return false;}}
        function render(message=''){
            const label=enabled?t('إيقاف إشعارات الطلبات الجديدة','Turn off notifications for new orders'):t('تفعيل إشعارات الطلبات الجديدة','Turn on notifications for new orders');
            button.setAttribute('aria-pressed',String(enabled));button.setAttribute('aria-label',label);
            button.setAttribute('aria-busy',String(busy));button.disabled=busy;
            button.title=message||label;
            hint.textContent=message||(enabled?t('سيتم ربط الإشعارات بالطلب عند إرساله.','Notifications will be attached when a new order is placed.'):label);
        }
        function showError(message){
            let toast=document.querySelector('.tish-future-alert-error');
            if(!toast){toast=document.createElement('div');toast.className='tish-future-alert-error';document.body.appendChild(toast);}
            toast.textContent=message;clearTimeout(errorTimer);errorTimer=setTimeout(()=>toast.remove(),4500);
        }
        async function sync(){
            if(busy)return;
            const current=++epoch;
            let state=false;
            if(preferred()&&supported()&&Notification.permission==='granted'){
                try{const reg=await navigator.serviceWorker.getRegistration('/');state=!!(await reg?.pushManager?.getSubscription());}catch(_){}
            }
            if(current!==epoch||busy)return;
            enabled=state&&preferred();render();
        }
        async function timed(promise){
            let timeout;
            try{return await Promise.race([promise,new Promise((_,reject)=>{timeout=setTimeout(()=>reject(new Error(t('تعذر تجهيز الإشعارات. حاول مرة أخرى.','Notification setup timed out. Try again.'))),8000);})]);}
            finally{clearTimeout(timeout);}
        }
        button.addEventListener('click',async()=>{
            if(busy)return;
            ++epoch;busy=true;render();
            let message='';
            try{
                if(enabled){localStorage.removeItem(key);enabled=false;}
                else{
                    if(!supported())throw new Error(t('الإشعارات غير مدعومة هنا. على iPhone ثبّت المنيو على الشاشة الرئيسية أولاً.','Notifications are unavailable here. On iPhone install the menu on your Home Screen first.'));
                    const permission=Notification.permission==='granted'?'granted':await Notification.requestPermission();
                    if(permission!=='granted')throw new Error(t('لم يتم منح إذن الإشعارات.','Notification permission was not granted.'));
                    const response=await timed(fetch(@json(route('customer-menu.push.public-key')),{cache:'no-store',credentials:'same-origin'}));
                    if(!response.ok)throw new Error(t('تعذر قراءة إعدادات الإشعارات.','Could not load notification settings.'));
                    const config=await response.json();
                    if(!config.enabled||!config.public_key)throw new Error(t('خدمة الإشعارات غير متاحة.','Notification service unavailable.'));
                    await timed(navigator.serviceWorker.register('/sw.js',{scope:'/'}));
                    const registration=await timed(navigator.serviceWorker.ready);
                    const raw=config.public_key;
                    const bytes=Uint8Array.from(atob(raw.replace(/-/g,'+').replace(/_/g,'/')+'='.repeat((4-raw.length%4)%4)),c=>c.charCodeAt(0));
                    const subscription=await timed(registration.pushManager.getSubscription())||await timed(registration.pushManager.subscribe({userVisibleOnly:true,applicationServerKey:bytes}));
                    if(!subscription)throw new Error(t('تعذر تجهيز اشتراك الجهاز.','Could not prepare device subscription.'));
                    localStorage.setItem(key,'yes');enabled=true;
                }
            }catch(error){message=String(error.message||error);showError(message);console.warn('TISH future order alerts:',error);}
            finally{busy=false;render(message);}
        });
        window.addEventListener('pageshow',sync);
        window.addEventListener('storage',event=>{if(event.key===key)sync();});
        document.addEventListener('visibilitychange',()=>{if(!document.hidden)sync();});
        render();sync();
    }
    if(document.readyState==='loading')document.addEventListener('DOMContentLoaded',mount,{once:true});
    else mount();
})();
</script>
