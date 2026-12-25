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
@include('customer-menu.partials.css', ['bundle' => 'support'])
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
