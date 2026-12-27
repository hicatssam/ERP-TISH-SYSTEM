{{-- Installation is native where the browser exposes a prompt, manual otherwise. --}}
<button type="button" class="pwa-install-btn tish-paper-pin-control tish-reference-pin" id="pwaInstallBtn" aria-label="{{ \App\Support\CustomerMenuLanguage::isEnglish() ? 'Pin menu' : 'ثبّت المنيو' }}" title="{{ \App\Support\CustomerMenuLanguage::isEnglish() ? 'Pin menu' : 'ثبّت المنيو' }}" hidden>
    <img class="tish-reference-pin-art" src="{{ asset(\App\Support\CustomerMenuLanguage::isEnglish() ? 'assets/tish-paper/decor/install-pin-english.webp' : 'assets/tish-paper/decor/install-pin-reference.webp') }}?v=1" width="128" height="128" alt="" aria-hidden="true">
    @include('customer-menu.partials.season-string', ['ring' => true])
</button>

<div class="pwa-ios-sheet" id="pwaIosSheet" role="dialog" aria-modal="true" aria-labelledby="pwaInstallTitle" hidden>
    <div class="pwa-ios-card">
        <button type="button" class="pwa-ios-close" id="pwaIosClose" aria-label="إغلاق"><i class="fa-solid fa-xmark"></i></button>
        <h3 id="pwaInstallTitle">تثبيت تطبيق المنيو</h3>
        <ol id="pwaInstallSteps"></ol>
    </div>
</div>

@include('customer-menu.partials.js', ['script' => 'view-install'])
