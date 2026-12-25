{{-- Isolated public order support; no order mutations or additional API requests. --}}
{{-- TISH-GLOBAL-SUPPORT-V40.1 --}}
@php

    $tishSupportOrderV401 =
        ($order ?? null) instanceof \App\Models\Order
            ? $order
            : null;

    $tishSupportLocationV401 =
        $tishSupportOrderV401?->location
        ?? ($location ?? null);

    if (
        !$tishSupportLocationV401
        && ($tishSupportPlacement ?? '') === 'branches'
    ) {
        $tishSupportLocationV401 =
            \App\Models\Location::query()
                ->where('code','B01')
                ->first();
    }

    $tishSupportOrderNumberV401 =
        $tishSupportOrderV401?->order_number;


    $supportEnglish = \App\Support\CustomerMenuLanguage::isEnglish();
    $supportMain = $tishSupportLocationV401?->code === 'B01';
    $supportNormalize = static function ($value): ?string {
        $value = preg_replace('/[\s().-]+/', '', trim((string) $value));
        if (str_starts_with($value, '00')) $value = '+'.substr($value, 2);
        if (preg_match('/^05\d{8}$/', $value)) $value = '+972'.substr($value, 1);
        if (preg_match('/^(970|972)\d{9}$/', $value)) $value = '+'.$value;
        return preg_match('/^\+[1-9]\d{7,14}$/', $value) ? $value : null;
    };
    $supportPhone = $supportNormalize(data_get($branding ?? [], 'branch_phone'))
        ?? ($supportMain ? '+972595060888' : null);
    $supportWhatsApp = $supportMain ? '+972595060888' : null;
    $supportInstagramHandle = ltrim(trim((string) \App\Models\SystemSetting::get('customer_menu_support_instagram', 'letstish')), '@');
    $supportInstagram = $supportMain && preg_match('/^[A-Za-z0-9._]{1,30}$/', $supportInstagramHandle)
        ? 'https://www.instagram.com/'.$supportInstagramHandle.'/'
        : null;
    $supportMessage = $supportEnglish
        ? 'Hello TISH, I would like to ask about order #'.$tishSupportOrderNumberV401.'.'
        : 'مرحباً TISH، بدي أستفسر عن طلبي رقم #'.$tishSupportOrderNumberV401.'.';
    
    if (!$tishSupportOrderNumberV401) {

        $supportMessage = $supportEnglish
            ? 'Hello TISH, I would like some assistance.'
            : 'مرحباً TISH، بدي أستفسر عن المنيو والطلبات.';
    }

    $supportWhatsAppUrl = $supportWhatsApp
        ? 'https://wa.me/'.substr($supportWhatsApp, 1).'?text='.rawurlencode($supportMessage)
        : null;
@endphp
@if($supportPhone || $supportWhatsAppUrl || $supportInstagram)
<style>
body .tish-support-fab{
    position:fixed; right:max(13px, env(safe-area-inset-right, 0px)); bottom:calc(94px + env(safe-area-inset-bottom, 0px));
    z-index:105; width:56px; height:56px; padding:0; display:grid; place-items:center;
    border:2px solid #f8e6c7; border-radius:49% 51% 46% 54% / 50% 45% 55% 50%;
    color:#fff4df; background:var(--tish-paper-red,#aa201a);
    box-shadow:0 4px 0 #6f1915,0 7px 16px #38170e55; cursor:pointer;
    transition:transform .15s ease; -webkit-tap-highlight-color:transparent;
}
body .tish-support-fab svg{width:29px;height:29px}
body .tish-support-fab:active{transform:scale(.93)}
body .tish-support-fab:focus-visible,
.tish-support-dialog button:focus-visible,.tish-support-dialog a:focus-visible{outline:3px solid #352018;outline-offset:3px}
@media(min-width:850px){body .tish-support-fab{right:max(18px,calc((100vw - 820px)/2 + 12px))}}
.tish-support-dialog{
    position:fixed; inset:auto 0 0; margin:0 auto; width:min(100%,460px); max-width:100%;
    max-height:calc(100% - 24px); max-height:calc(100dvh - 24px);
    overflow:auto; overscroll-behavior:contain; padding:21px 22px calc(22px + env(safe-area-inset-bottom,0px));
    border:0; border-top:2px solid #fff4dd; border-radius:18px 18px 0 0;
    background:#f3e2c5 url('/assets/tish-paper/light-1/background.webp') center/cover;
    color:#261b13; box-shadow:0 -10px 36px #26130d55; text-align:center;
    font-family:inherit; box-sizing:border-box;
}
.tish-support-dialog:not([open]){display:none}
.tish-support-dialog::backdrop{background:rgba(28,18,13,.63)}
.tish-support-dialog[open]{animation:tishSupportSlide .24s ease-out both}
@keyframes tishSupportSlide{from{transform:translateY(35px);opacity:0}to{transform:translateY(0);opacity:1}}
.tish-support-dialog .tish-support-handle{width:36px;height:4px;background:#8c6b50;border-radius:4px;margin:0 auto 13px}
.tish-support-dialog .tish-support-close{position:absolute;top:13px;inset-inline-end:13px;min-width:44px;min-height:44px;border:0;background:transparent;color:#261b13;cursor:pointer;font-size:27px;line-height:1}
.tish-support-dialog .tish-support-seal{display:grid;place-items:center;margin:2px auto 13px;width:68px;height:68px;background:var(--tish-paper-red,#aa201a);color:#fff4df;border:2px solid #fff4df;border-radius:47% 53% 49% 51%;box-shadow:0 3px 0 #71342a}
.tish-support-dialog .tish-support-seal svg{width:35px;height:35px}
.tish-support-dialog .tish-support-title{margin:0 auto 10px;display:inline-block;padding:9px 23px;color:#fff4df;background:var(--tish-paper-red,#aa201a);font-size:1.45rem;font-weight:900;line-height:1.3;clip-path:polygon(1% 6%,15% 2%,30% 5%,48% 0,70% 4%,98% 1%,100% 92%,83% 98%,60% 95%,40% 100%,20% 95%,0 97%)}
.tish-support-dialog .tish-support-copy{margin:0 auto 18px;max-width:30ch;font-size:.92rem;line-height:1.6;color:#4d382b}
.tish-support-dialog .tish-support-links{display:grid;gap:10px}
.tish-support-dialog .tish-support-link{display:flex;align-items:center;gap:12px;min-height:72px;padding:11px 12px;text-align:start;color:#261b13;background:#faedda url('/assets/tish-paper/light-1/category-ivory.webp') center/cover;border:1px solid #cbb494;border-radius:8px 13px 9px 12px;box-shadow:0 3px 0 #78573b24;text-decoration:none;font:inherit}
.tish-support-dialog .tish-support-link:active{transform:translateY(1px)}
.tish-support-dialog .tish-support-channel-icon{display:grid;place-items:center;width:44px;height:44px;flex:0 0 44px;border-radius:12px;color:#fff}
.tish-support-dialog .tish-support-channel-icon svg{width:25px;height:25px}
.tish-support-dialog .tish-support-wa{background:#19783f}
.tish-support-dialog .tish-support-ig{background:linear-gradient(145deg,#7334b7,#c63173,#e38138)}
.tish-support-dialog .tish-support-tel{background:var(--tish-paper-red,#aa201a)}
.tish-support-dialog .tish-support-label{display:grid;gap:3px;flex:1;min-width:0}
.tish-support-dialog .tish-support-label strong{font-size:1rem;font-weight:900}
.tish-support-dialog .tish-support-label small{font-size:.8rem;line-height:1.4;color:#594335;overflow-wrap:anywhere}
.tish-support-dialog .tish-support-arrow{width:18px;height:18px;flex:0 0 18px;color:var(--tish-paper-red,#aa201a)}
[dir="rtl"] .tish-support-arrow{transform:scaleX(-1)}
@media(min-width:600px){.tish-support-dialog{inset:0;margin:auto;border-radius:15px;max-height:90vh}}
@media(prefers-reduced-motion:reduce){.tish-support-dialog[open]{animation:none}.tish-support-fab{transition:none}}


/* TISH global support placement */

body .tish-support-fab {
    position: fixed;
    z-index: 1050;
    right: max(14px, env(safe-area-inset-right, 0px));
    left: auto;
    bottom: calc(100px + env(safe-area-inset-bottom, 0px));
    width: 52px;
    height: 52px;
    flex-shrink: 0;
    touch-action: manipulation;
}

body .tish-support-fab svg {
    width: 27px;
    height: 27px;
    pointer-events: none;
}

body.tish-paper-track .tish-support-fab {
    bottom: calc(94px + env(safe-area-inset-bottom, 0px));
}

body .tish-support-fab.tish-support-in-nav {
    position: relative !important;
    inset: auto !important;
    transform: none !important;
    margin: 0 !important;
    width: 42px !important;
    height: 42px !important;
    min-width: 42px !important;
    min-height: 42px !important;
    flex: 0 0 42px !important;
    display: inline-grid !important;
    place-items: center;
    align-self: center;
    border: 2px solid #f8e6c7;
    border-radius: 49% 51% 46% 54%;
    color: #fff4df;
    background: var(--tish-paper-red,#aa201a);
    box-shadow: 0 3px 0 #6f1915;
}

body .tish-support-in-nav svg {
    width: 23px;
    height: 23px;
}

.tish-support-dialog {
    z-index: 2147483000;
}

@media(max-width:480px) {

    body .tish-support-fab {
        width: 48px;
        height: 48px;
        bottom: calc(100px + env(safe-area-inset-bottom,0px));
    }

    body .tish-support-fab.tish-support-in-nav {
        width: 39px !important;
        height: 39px !important;
        min-width: 39px !important;
        min-height: 39px !important;
        flex-basis: 39px !important;
    }
}

@media(max-width:365px) {
    body :is(.cart-reference-actions,.cm-unified-header-actions) .tish-support-fab.tish-support-in-nav {
        width: 36px !important;
        height: 36px !important;
        min-width: 36px !important;
        min-height: 36px !important;
        flex-basis: 36px !important;
    }
}

@media(min-width:850px) {

    body:not(.tish-paper-track) .tish-support-fab:not(.tish-support-in-nav) {
        right: 22px;
    }
}

@media print {

    .tish-support-fab,
    .tish-support-dialog {
        display: none !important;
    }
}


</style>
<button type="button" id="tishSupportOpen" class="tish-support-fab" aria-label="{{ $supportEnglish ? 'Contact support' : 'الدعم الفني' }}" aria-haspopup="dialog" aria-controls="tishSupportDialog" aria-expanded="false">
    <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.9" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><path d="M3 14v-3a9 9 0 0 1 18 0v3M3 12h2a2 2 0 0 1 2 2v3a2 2 0 0 1-2 2H4a2 2 0 0 1-2-2v-3a2 2 0 0 1 1-2Zm18 0h-2a2 2 0 0 0-2 2v3a2 2 0 0 0 2 2h1a2 2 0 0 0 2-2v-3a2 2 0 0 0-1-2ZM20 19c0 2-2 3-5 3h-2"/><path d="M11 22h2"/></svg>
</button>
<dialog id="tishSupportDialog" class="tish-support-dialog" aria-labelledby="tishSupportTitle">
    <div class="tish-support-handle" aria-hidden="true"></div>
    <button type="button" class="tish-support-close" id="tishSupportClose" aria-label="{{ $supportEnglish ? 'Close' : 'إغلاق' }}" autofocus>×</button>
    <div class="tish-support-seal" aria-hidden="true">
        <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.9" stroke-linecap="round" stroke-linejoin="round"><path d="M3 14v-3a9 9 0 0 1 18 0v3M3 12h2a2 2 0 0 1 2 2v3a2 2 0 0 1-2 2H4a2 2 0 0 1-2-2v-3a2 2 0 0 1 1-2Zm18 0h-2a2 2 0 0 0-2 2v3a2 2 0 0 0 2 2h1a2 2 0 0 0 2-2v-3a2 2 0 0 0-1-2ZM20 19c0 2-2 3-5 3h-2"/></svg>
    </div>
    <h2 class="tish-support-title" id="tishSupportTitle">{{ $supportEnglish ? 'Customer support' : 'الدعم الفني' }}</h2>
    <p class="tish-support-copy">{{ $supportEnglish ? 'Need help with your order? Contact us through your preferred channel.' : 'عندك استفسار عن طلبك؟ تواصل معنا بالطريقة اللي بتناسبك.' }}</p>
    <div class="tish-support-links">
        @if($supportWhatsAppUrl)
            <a class="tish-support-link" href="{{ $supportWhatsAppUrl }}" target="_blank" rel="noopener noreferrer">
                <span class="tish-support-channel-icon tish-support-wa" aria-hidden="true"><svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8" stroke-linejoin="round"><path d="M20.8 11.7a8.8 8.8 0 0 1-13 7.8L3 21l1.5-4.6A8.8 8.8 0 1 1 20.8 11.7Z"/><path d="M8 7.8c.4-.5 1-.4 1.3.2l1 2c.2.4-.5 1-.7 1.3.6 1.5 1.7 2.5 3.1 3.1.4-.2 1-1 1.4-.8l2 1c.5.3.6.8.2 1.3-1 1.3-3.5.6-5.8-1.6-2.2-2.2-3.6-5-2.5-6.5Z" fill="currentColor" stroke="none"/></svg></span>
                <span class="tish-support-label"><strong>{{ $supportEnglish ? 'WhatsApp' : 'واتساب' }}</strong><small>{{ $supportEnglish ? 'Message us about your order' : 'راسلنا مباشرة بخصوص طلبك' }}</small></span>
                <svg class="tish-support-arrow" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.5" aria-hidden="true"><path d="m9 5 7 7-7 7"/></svg>
            </a>
        @endif
        @if($supportInstagram)
            <a class="tish-support-link" href="{{ $supportInstagram }}" target="_blank" rel="noopener noreferrer">
                <span class="tish-support-channel-icon tish-support-ig" aria-hidden="true"><svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"><rect x="3" y="3" width="18" height="18" rx="5"/><circle cx="12" cy="12" r="4"/><circle cx="17.5" cy="6.5" r="1" fill="currentColor" stroke="none"/></svg></span>
                <span class="tish-support-label"><strong>{{ $supportEnglish ? 'Instagram' : 'إنستغرام' }}</strong><small dir="ltr">{{ '@'.$supportInstagramHandle }}</small></span>
                <svg class="tish-support-arrow" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.5" aria-hidden="true"><path d="m9 5 7 7-7 7"/></svg>
            </a>
        @endif
        @if($supportPhone)
            <a class="tish-support-link" href="tel:{{ $supportPhone }}">
                <span class="tish-support-channel-icon tish-support-tel" aria-hidden="true"><svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><path d="M21 16v3a2 2 0 0 1-2.2 2A19 19 0 0 1 3 5.2 2 2 0 0 1 5 3h3a2 2 0 0 1 2 1.7l.5 2.5a2 2 0 0 1-.6 2L8 11a15 15 0 0 0 5 5l1.8-1.9a2 2 0 0 1 2-.6l2.5.5A2 2 0 0 1 21 16Z"/></svg></span>
                <span class="tish-support-label"><strong>{{ $supportEnglish ? 'Phone call' : 'اتصال هاتفي' }}</strong><small><bdi dir="ltr">{{ $supportPhone }}</bdi></small></span>
                <svg class="tish-support-arrow" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.5" aria-hidden="true"><path d="m9 5 7 7-7 7"/></svg>
            </a>
        @endif
    </div>
</dialog>
<script>
(function(){
    const open = document.getElementById('tishSupportOpen');
    const dialog = document.getElementById('tishSupportDialog');
    const close = document.getElementById('tishSupportClose');
    if (!open || !dialog || !close) return;
    let oldOverflow = '';
    open.addEventListener('click', function(){
        if (dialog.open) return;
        dialog.showModal();
        oldOverflow = document.documentElement.style.overflow;
        document.documentElement.style.overflow = 'hidden';
        open.setAttribute('aria-expanded','true');
    });
    close.addEventListener('click', function(){ dialog.close(); });
    dialog.addEventListener('click', function(event){
        if (event.target !== dialog) return;
        const r = dialog.getBoundingClientRect();
        if (event.clientX < r.left || event.clientX > r.right || event.clientY < r.top || event.clientY > r.bottom) dialog.close();
    });
    dialog.addEventListener('close', function(){
        document.documentElement.style.overflow = oldOverflow;
        open.setAttribute('aria-expanded','false');
        open.focus({preventScroll:true});
    });
})();
</script>

{{-- In the header wherever the page has one: a floating button covered items and the order button. --}}
@if(in_array($tishSupportPlacement ?? '', ['navigation', 'floating'], true))

<script>
(function () {

    function mountSupportNavigation() {

        const button = document.getElementById(
            'tishSupportOpen'
        );

        const navigation = document.querySelector(
            'nav.tish-drive-hero-actions,.cart-reference-actions,.cm-unified-header-actions'
        );

        if (!button || !navigation) {
            return;
        }

        if (button.parentElement === navigation) {
            return;
        }

        button.classList.add(
            'tish-support-in-nav'
        );

        navigation.appendChild(button);
    }

    if (document.readyState === 'loading') {

        document.addEventListener(
            'DOMContentLoaded',
            mountSupportNavigation,
            {once:true}
        );

    } else {

        mountSupportNavigation();
    }

})();
</script>

@endif


@endif
