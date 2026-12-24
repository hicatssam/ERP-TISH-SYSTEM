@php


$brandNameAr = trim(
    (string) \App\Models\SystemSetting::get(
        'system_name',
        ''
    )
);

$brandNameEn = trim(
    (string) \App\Models\SystemSetting::get(
        'system_name_en',
        ''
    )
);
   $moduleService = app(\App\Services\ModuleService::class);
    $purchasingModuleEnabled = $moduleService->isEnabled('purchasing');
    $suppliersModuleEnabled = $moduleService->isEnabled('suppliers');
    $procurementRoutesAvailable = \Illuminate\Support\Facades\Route::has('procurement.dashboard');

$brandName =
    $brandNameAr !== ''
        ? $brandNameAr
        : (
            $brandNameEn !== ''
                ? $brandNameEn
                : 'اسم النظام'
        );

  

    $brandLogoPath = \App\Models\SystemSetting::get(

        'brand_logo'

    );

    $brandLogoSmallPath = \App\Models\SystemSetting::get(

        'brand_logo_small'

    );

    $brandFaviconPath = \App\Models\SystemSetting::get(

        'brand_favicon'

    );

    $brandLogoUrl = \App\Models\SystemSetting::assetUrl('brand_logo')
        ?: \App\Models\SystemSetting::assetUrl('brand_logo_small')
        ?: (is_file(public_path('assets/images/logo.png')) ? asset('assets/images/logo.png') : null);

    $brandLogoSmallUrl = \App\Models\SystemSetting::assetUrl('brand_logo_small')
        ?: $brandLogoUrl;

    $brandFaviconUrl = \App\Models\SystemSetting::assetUrl('brand_favicon');
    $browserIconUrl = $brandFaviconUrl ?: $brandLogoUrl;

    $pwaBrandVersion = substr(
        sha1(implode('|', [
            (string) $brandLogoPath,
            (string) $brandLogoSmallPath,
            (string) $brandFaviconPath,
            (string) \App\Models\SystemSetting::get('theme_primary', ''),
        ])),
        0,
        12
    );

    $pwaThemePrimary = (string) \App\Models\SystemSetting::get(
        'theme_primary',
        '#0A2948'
    );

    if (! preg_match('/^#[0-9A-Fa-f]{6}$/', $pwaThemePrimary)) {
        $pwaThemePrimary = '#0A2948';
    }

    $moduleService = app(\App\Services\ModuleService::class);

    $moduleEnabled = static fn (string $code): bool => $moduleService->isEnabled($code);

    $hallVisible = $moduleEnabled('restaurant_tables') && auth()->user()?->can('restaurant_tables.view');

    $chatEnabled = $moduleEnabled('chat');

    $notificationSoundEnabled = (bool) \App\Models\SystemSetting::get(
        'notification_sound_enabled',
        true
    );

@endphp

<!DOCTYPE html>

<html lang="ar" dir="rtl">

<head>

    <meta charset="UTF-8">

    <meta name="viewport" content="width=device-width, initial-scale=1.0, viewport-fit=cover">

    <meta name="csrf-token" content="{{ csrf_token() }}">

    <meta
        name="app-timezone"
        content="{{ \App\Support\ArabicDate::timezone() }}"
    >

    <link rel="manifest" href="{{ request()->routeIs('restaurant.pos.*') ? route('pwa.cashier-manifest') : route('pwa.manifest') }}">

    {{-- Capture installability as early as possible; the header button is mounted later. --}}
    <script>
        window.dahabPwaInstall = window.dahabPwaInstall || { prompt: null, installed: false };
        window.addEventListener('beforeinstallprompt', event => {
            event.preventDefault();
            window.dahabPwaInstall.prompt = event;
            window.dispatchEvent(new Event('dahab:pwa-install-ready'));
        });
        window.addEventListener('appinstalled', () => {
            window.dahabPwaInstall.installed = true;
            window.dahabPwaInstall.prompt = null;
        });
    </script>

    <meta name="theme-color" content="{{ $pwaThemePrimary }}">

    <meta name="mobile-web-app-capable" content="yes">

    <meta name="apple-mobile-web-app-capable" content="yes">

    <meta name="apple-mobile-web-app-status-bar-style" content="black-translucent">

    {{-- Direct branding assets also work when PHP GD is unavailable. --}}
    @if($browserIconUrl)
        <link rel="icon" href="{{ $browserIconUrl }}">
        <link rel="shortcut icon" href="{{ $browserIconUrl }}">
    @else
        <link rel="icon" type="image/png" sizes="32x32" href="{{ route('pwa.icon', ['size' => 32, 'v' => $pwaBrandVersion]) }}">
        <link rel="shortcut icon" href="{{ route('pwa.icon', ['size' => 32, 'v' => $pwaBrandVersion]) }}">
    @endif

    <link
        rel="apple-touch-icon"
        sizes="180x180"
        href="{{ route('pwa.icon', ['size' => 180, 'v' => $pwaBrandVersion]) }}"
    >

    <title>@yield('title', $brandName) — نظام الإدارة</title>

    <link rel="preconnect" href="https://fonts.googleapis.com">

    <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>

    <link href="https://fonts.googleapis.com/css2?family=Cairo:wght@300;400;500;600;700;800&family=Amiri:wght@400;700&display=swap" rel="stylesheet">

    @php
        $appCssAssetVersion = @filemtime(
            public_path('assets/css/app.css')
        ) ?: 1;
    @endphp

    <link
        rel="stylesheet"
        href="{{ asset('assets/css/app.css') }}?v={{ $appCssAssetVersion }}"
    >

   <script src="{{ asset('assets/js/live-updates.js') }}" defer></script>

    <style>

        /* =========================================

           Dynamic Branding / Theme bridge

        ========================================= */

        .dahab-body {

            background: var(--theme-bg);

            color: var(--theme-text);

        }

        .dahab-sidebar {

            background: var(--theme-sidebar-bg);

            color: var(--theme-sidebar-text);

        }

        .dahab-sidebar .nav-item {

            color: var(--theme-sidebar-text);

        }

        .dahab-sidebar .nav-section-title {

            color: color-mix(

                in srgb,

                var(--theme-sidebar-text) 48%,

                transparent

            );

        }

        .dahab-sidebar .nav-item:hover {

            background: color-mix(

                in srgb,

                var(--theme-sidebar-text) 7%,

                transparent

            );

        }

        .dahab-sidebar .nav-item.active {

            color: var(--theme-sidebar-active);

            background: color-mix(

                in srgb,

                var(--theme-sidebar-active) 12%,

                transparent

            );

            border-color: color-mix(

                in srgb,

                var(--theme-sidebar-active) 25%,

                transparent

            );

        }

        .dahab-sidebar .nav-item.active::before {

            background: var(--theme-sidebar-active);

        }

        .dahab-topbar {

            background: var(--theme-header-bg);

            color: var(--theme-text);

            border-color: var(--theme-border);

        }

        .dahab-content {

            background: var(--theme-bg);

            color: var(--theme-text);

        }

        .topbar-title {

            color: var(--theme-text);

        }

        .dahab-sidebar .sidebar-footer {

            border-top-color: color-mix(

                in srgb,

                var(--theme-sidebar-active) 18%,

                transparent

            );

        }

        .dahab-sidebar {

            display: flex;

            flex-direction: column;

        }

        .dahab-sidebar .dahab-logo-area {

    min-height: 112px;

    padding: 12px 16px;

}

.dahab-sidebar .dahab-logo-link {

    min-height: 86px;

}

.dahab-sidebar .dahab-main-logo {

    width: auto !important;

    height: auto !important;

    max-width: 185px !important;

    max-height: 88px !important;

    object-fit: contain;

    object-position: center;

}

        .dahab-sidebar .sidebar-nav {

            flex: 1;

            overflow-y: auto;

            overscroll-behavior: contain;

            padding: 14px 12px 22px;

            scrollbar-width: thin;

            scrollbar-color: color-mix(in srgb, var(--theme-sidebar-active) 35%, transparent) transparent;

        }

        .dahab-sidebar .sidebar-nav::-webkit-scrollbar {

            width: 5px;

        }

        .dahab-sidebar .sidebar-nav::-webkit-scrollbar-thumb {

            background: color-mix(in srgb, var(--theme-sidebar-active) 35%, transparent);

            border-radius: 999px;

        }

        .dahab-sidebar .nav-section {

            margin: 0;

            padding: 11px 0;

        }

        .dahab-sidebar .nav-section:first-child {

            padding-top: 0;

        }

        .dahab-sidebar .nav-section+.nav-section {

            border-top: 1px solid rgba(255, 255, 255, 0.06);

        }

        .dahab-sidebar .nav-section-title {

            margin: 0 0 7px;

            padding: 0 12px;

            color: rgba(255, 255, 255, 0.46);

            font-size: 0.7rem;

            font-weight: 700;

            letter-spacing: 0.02em;

        }

        .dahab-sidebar .nav-section.has-collapse {
            padding-block: 7px;
        }

        .dahab-sidebar .nav-section.has-collapse > .nav-section-title {
            position: relative;
            display: flex;
            align-items: center;
            justify-content: space-between;
            width: 100%;
            min-height: 38px;
            margin: 0;
            padding: 8px 12px;
            border: 0;
            border-radius: 10px;
            color: color-mix(in srgb, var(--theme-sidebar-text) 68%, transparent);
            background: transparent;
            font: inherit;
            font-size: 0.72rem;
            font-weight: 800;
            text-align: start;
            cursor: pointer;
            transition: color .18s ease, background-color .18s ease;
        }

        .dahab-sidebar .nav-section.has-collapse > .nav-section-title:hover,
        .dahab-sidebar .nav-section.has-collapse > .nav-section-title:focus-visible {
            color: var(--theme-sidebar-text);
            background: color-mix(in srgb, var(--theme-sidebar-text) 7%, transparent);
            outline: none;
        }

        .dahab-sidebar .nav-section.has-collapse > .nav-section-title::after {
            content: '';
            width: 7px;
            height: 7px;
            flex: 0 0 7px;
            margin-inline-start: 10px;
            border-inline-end: 1.8px solid currentColor;
            border-block-end: 1.8px solid currentColor;
            transform: rotate(45deg);
            transition: transform .2s ease;
        }

        .dahab-sidebar .nav-section.has-collapse.is-open > .nav-section-title {
            color: var(--theme-sidebar-active, var(--gold, #d4af37));
        }

        .dahab-sidebar .nav-section.has-collapse.is-open > .nav-section-title::after {
            transform: rotate(225deg);
        }

        .dahab-sidebar .nav-section-body {
            display: grid;
            grid-template-rows: 0fr;
            opacity: 0;
            transition: grid-template-rows .22s ease, opacity .18s ease;
        }

        .dahab-sidebar .nav-section-body-inner {
            min-height: 0;
            overflow: hidden;
        }

        .dahab-sidebar .nav-section.has-collapse.is-open > .nav-section-body {
            grid-template-rows: 1fr;
            opacity: 1;
        }

        @media (prefers-reduced-motion: reduce) {
            .dahab-sidebar .nav-section-body,
            .dahab-sidebar .nav-section.has-collapse > .nav-section-title::after {
                transition: none;
            }
        }

        .dahab-sidebar .nav-item {

            position: relative;

            display: flex;

            align-items: center;

            min-height: 43px;

            margin: 3px 0;

            padding: 9px 12px;

            gap: 11px;

            border: 1px solid transparent;

            border-radius: 12px;

            transition: background-color 0.2s ease, color 0.2s ease, border-color 0.2s ease, transform 0.2s ease;

        }

        .dahab-sidebar .nav-item:hover {

            background: rgba(255, 255, 255, 0.055);

            transform: translateX(-2px);

        }

        .dahab-sidebar .nav-item.active {

            color: var(--theme-sidebar-active, var(--gold, #d4af37));

            background: color-mix(in srgb, var(--theme-sidebar-active) 12%, transparent);

            border-color: color-mix(in srgb, var(--theme-sidebar-active) 26%, transparent);

        }

        .dahab-sidebar .nav-item.active::before {

            content: '';

            position: absolute;

            inset-block: 9px;

            inset-inline-start: 0;

            width: 3px;

            border-radius: 999px;

            background: var(--theme-sidebar-active, var(--gold, #d4af37));

        }

        .dahab-sidebar .nav-item:focus-visible {

            outline: 2px solid var(--theme-sidebar-active, var(--gold, #d4af37));

            outline-offset: 2px;

        }

        .dahab-sidebar .nav-icon {

            width: 20px;

            height: 20px;

            flex: 0 0 20px;

        }

        .dahab-sidebar .sidebar-footer {

            flex-shrink: 0;

            border-top: 1px solid color-mix(in srgb, var(--theme-sidebar-active) 18%, transparent);

        }

        .user-avatar-sm {

            overflow: hidden;

            flex-shrink: 0;

        }

        .user-avatar-sm img {

            display: block;

            width: 100%;

            height: 100%;

            object-fit: cover;

            border-radius: 50%;

        }

       @media (max-width: 768px) {

    .dahab-sidebar .dahab-logo-area {

        min-height: 100px;

        padding: 10px 14px;

    }

    .dahab-sidebar .dahab-logo-link {

        min-height: 76px;

    }

    .dahab-sidebar .dahab-main-logo {

        max-width: 165px !important;

        max-height: 76px !important;

    }

}

        /* =========================================

   Global Pagination

========================================= */

.app-pagination {

    direction: rtl;

    display: flex;

    align-items: center;

    justify-content: center;

    gap: 7px;

    width: 100%;

    margin-top: 1.4rem;

    padding: .5rem 0;

    flex-wrap: wrap;

}

.app-page-btn {

    width: 38px;

    height: 38px;

    display: inline-flex;

    align-items: center;

    justify-content: center;

    flex: 0 0 38px;

    padding: 0;

    border:

        1px solid

        var(--border);

    border-radius: 9px;

    background:

        var(--surface);

    color:

        var(--text);

    text-decoration: none;

    font-size: .82rem;

    font-weight: 700;

    line-height: 1;

    transition:

        background .18s ease,

        color .18s ease,

        border-color .18s ease,

        transform .18s ease,

        box-shadow .18s ease;

}

a.app-page-btn:hover {

    color:

        var(--gold);

    border-color:

        var(--gold);

    background:

        rgba(212,175,55,.10);

    transform:

        translateY(-2px);

    box-shadow:

        0 4px 12px

        rgba(0,0,0,.08);

}

.app-page-btn.active {

    color: #111;

    background:

        var(--gold);

    border-color:

        var(--gold);

    box-shadow:

        0 4px 12px

        rgba(212,175,55,.25);

    cursor: default;

}

.app-page-arrow {

    width: 40px;

    height: 40px;

    flex-basis: 40px;

}

.app-page-arrow svg {

    display: block;

    width: 14px;

    height: 14px;

}

.app-page-btn.disabled {

    opacity: .35;

    color:

        var(--text-muted);

    cursor:

        not-allowed;

    pointer-events: none;

}

.app-page-dots {

    height: 38px;

    display: inline-flex;

    align-items: center;

    justify-content: center;

    padding: 0 4px;

    color:

        var(--text-muted);

    font-size: .75rem;

}

@media(max-width:600px) {

    .app-pagination {

        gap: 5px;

    }

    .app-page-btn {

        width: 34px;

        height: 34px;

        flex-basis: 34px;

        font-size: .75rem;

    }

    .app-page-arrow {

        width: 36px;

        height: 36px;

        flex-basis: 36px;

    }

}

/* =========================================
   PWA install action
========================================= */
.install-app-btn {
    min-height: 38px;
    display: inline-flex;
    align-items: center;
    justify-content: center;
    gap: 7px;
    padding: 0 13px;
    border: 1px solid var(--theme-border, #d7dde3);
    border-radius: 10px;
    background: var(--theme-card-bg, #ffffff);
    color: var(--theme-text, #0d3150);
    font-size: 12px;
    font-weight: 700;
    white-space: nowrap;
    transition:
        background-color .2s ease,
        border-color .2s ease,
        color .2s ease,
        transform .2s ease;
}

.install-app-btn[hidden] {
    display: none !important;
}

.install-app-btn:disabled {
    opacity: .55;
    cursor: wait;
    transform: none;
}

.install-app-btn:hover:not(:disabled) {
    color: var(--theme-sidebar-active, var(--gold, #d4af37));
    border-color: var(--theme-sidebar-active, var(--gold, #d4af37));
    transform: translateY(-1px);
}

.install-app-btn svg {
    width: 18px;
    height: 18px;
    fill: none;
    stroke: currentColor;
    stroke-width: 2;
    stroke-linecap: round;
    stroke-linejoin: round;
}

@media(max-width:768px) {
    .install-app-btn {
        width: 38px;
        min-width: 38px;
        padding: 0;
    }

    .install-app-btn span {
        display: none;
    }
}

.pwa-install-dialog {
    width: min(92vw, 460px);
    padding: 0;
    border: 0;
    border-radius: 18px;
    background: var(--theme-card-bg, #fff);
    color: var(--theme-text, #0d3150);
    box-shadow: 0 24px 70px rgba(4, 28, 48, .28);
}

.pwa-install-dialog::backdrop {
    background: rgba(3, 20, 35, .62);
    backdrop-filter: blur(3px);
}

.pwa-install-dialog__body {
    padding: 1.35rem;
}

.pwa-install-dialog__head {
    display: flex;
    align-items: flex-start;
    justify-content: space-between;
    gap: 1rem;
    margin-bottom: .8rem;
}

.pwa-install-dialog__head h3 {
    margin: 0;
    font-size: 1rem;
}

.pwa-install-dialog__close {
    width: 34px;
    height: 34px;
    border: 1px solid var(--theme-border, #d7dde3);
    border-radius: 9px;
    background: transparent;
    color: inherit;
    cursor: pointer;
}

.pwa-install-dialog__message {
    margin: 0;
    color: var(--text-muted, #667085);
    font-size: .84rem;
    line-height: 1.9;
}

.pwa-install-dialog__hint {
    margin-top: .85rem;
    padding: .75rem;
    border-radius: 10px;
    background: rgba(212, 175, 55, .1);
    color: var(--theme-text, #0d3150);
    font-size: .75rem;
    line-height: 1.8;
}

    </style>

    <script src="https://cdn.jsdelivr.net/npm/apexcharts@3.54.1/dist/apexcharts.min.js" defer></script>

    @stack('styles')

    {{-- الثيم الديناميكي يجب أن يكون آخر CSS حتى يطبق على النظام كاملاً --}}

    <link rel="stylesheet" href="{{ asset('assets/css/tish-admin-fonts-v1.css') }}?v=1">
    @include('layouts.partials.dynamic-theme')
  

<style id="tish-cashier-only-v1">
html body.tish-cashier-only #sidebar,html body.tish-cashier-only #sidebarOverlay,
html body.tish-cashier-only .dahab-topbar,html body.tish-cashier-only #sidebarToggle{display:none!important}
html body.tish-cashier-only .dahab-main{margin:0!important;width:100%!important;max-width:none!important;min-width:0!important}
html body.tish-cashier-only .dahab-content{margin:0!important;padding:0!important;width:100%!important;max-width:none!important}
html body.tish-cashier-only .rb-pos a.rb-back-system,
html body.tish-cashier-only .rb-pos a[href*="/restaurant/menu"],
html body.tish-cashier-only .rb-pos a[href*="/payment-methods"],
html body.tish-cashier-only #rbDraftPreviewOpen{display:none!important}
html body.tish-cashier-only a.rb-server-order-card:not([data-unified-edit-url]){pointer-events:none!important;cursor:default!important}
html body.tish-cashier-only .tish-cashier-logout{display:inline-flex;margin:0;flex:0 0 auto}
</style>
<script id="tish-cashier-nav-v1">
document.addEventListener('DOMContentLoaded',function(){
 if(!document.body.classList.contains('tish-cashier-only'))return;
 function restrictLinks(root){
  root.querySelectorAll('a[href]').forEach(function(a){
   let u;try{u=new URL(a.href,location.href)}catch(e){return}
   if(u.origin!==location.origin)return;
   if(/^\/orders\/[^/]+\/?$/.test(u.pathname)||a.matches('.rb-back-system')){
    a.removeAttribute('href');a.setAttribute('aria-disabled','true');a.tabIndex=-1;
   }
  });
 }
 restrictLinks(document);
 const root=document.getElementById('rbPosRoot');
 if(root)new MutationObserver(function(records){
  records.forEach(function(r){r.addedNodes.forEach(function(n){
   if(n.nodeType===1){if(n.matches('a[href]'))restrictLinks(n.parentElement||root);else restrictLinks(n);}
  });});
 }).observe(root,{childList:true,subtree:true});
});
</script>
</head>

<body class="dahab-body{{ \App\Support\TishCashierMode::applies(auth()->user()) ? " tish-cashier-only" : "" }}">

    @php

        $headerUser = auth()->user();

        $headerProfileImage = \App\Support\ProfileImage::urlFor($headerUser);

        $headerDisplayName = $headerUser->display_name;

        $headerRoleName = \App\Support\ArabicDisplay::role(
            $headerUser->getRoleNames()->first()
        );

        $headerInitial = mb_strtoupper(mb_substr($headerDisplayName ?: 'م', 0, 1));

    @endphp

    <div class="sidebar-overlay" id="sidebarOverlay"></div>

    <aside class="dahab-sidebar" id="sidebar">

        <div class="sidebar-brand dahab-logo-area">

            <a

                href="{{ auth()->user()->can('dashboard.view') ? route('dashboard') : route('profile.show') }}"

                class="brand-link dahab-logo-link"

                title="{{ $brandName }}"

            >

                @if($brandLogoUrl)

                    <img

                        src="{{ $brandLogoUrl }}"

                        alt="{{ $brandName }}"

                        class="brand-logo dahab-main-logo"

                    >

                @else

                    <div class="brand-text-logo">

                        <span class="brand-ar">{{ $brandName }}</span>

                        <span class="brand-en">{{ $brandNameEn }}</span>

                    </div>

                @endif

            </a>

        </div>

        <nav class="sidebar-nav">

            @if($moduleEnabled('dashboard'))

            @can('dashboard.view')

                <div class="nav-section">

                    <a href="{{ route('dashboard') }}" class="nav-item {{ request()->routeIs('dashboard') ? 'active' : '' }}">

                        <svg class="nav-icon" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2">

                            <rect x="3" y="3" width="7" height="7" />

                            <rect x="14" y="3" width="7" height="7" />

                            <rect x="14" y="14" width="7" height="7" />

                            <rect x="3" y="14" width="7" height="7" />

                        </svg>

                        <span>لوحة التحكم</span>

                    </a>

                </div>

            @endcan

            @endif

            <div class="nav-section">
                <a href="{{ route('assistant.index') }}" class="nav-item {{ request()->routeIs('assistant.*') ? 'active' : '' }}">
                    <svg class="nav-icon" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" aria-hidden="true">
                        <path d="m12 2 1.7 6.3L20 10l-6.3 1.7L12 18l-1.7-6.3L4 10l6.3-1.7L12 2Z" />
                        <path d="m20 17 .8 2.2L23 20l-2.2.8L20 23l-.8-2.2L17 20l2.2-.8L20 17Z" />
                    </svg>
                    <span>المساعد الذكي</span>
                </a>
            </div>

            @if(

                $chatEnabled

                && \Illuminate\Support\Facades\Route::has('chat.index')

                && auth()->user()->is_active

            )

                <div class="nav-section">

                    <a

                        href="{{ route('chat.index') }}"

                        class="nav-item {{ request()->routeIs('chat.*') ? 'active' : '' }}"

                    >

                        <svg

                            class="nav-icon"

                            viewBox="0 0 24 24"

                            fill="none"

                            stroke="currentColor"

                            stroke-width="2"

                        >

                            <path d="M21 15a4 4 0 0 1-4 4H8l-5 3V7a4 4 0 0 1 4-4h10a4 4 0 0 1 4 4z" />

                            <path d="M8 9h8" />

                            <path d="M8 13h5" />

                        </svg>

                        <span>المحادثات</span>

                    </a>

                </div>

            @endif

            @auth
                @if(auth()->user()?->employee_id)
                    <div class="nav-section">
                        <div class="nav-section-title">ملفي الوظيفي</div>
                        <a href="{{ route('my-hr.index') }}" class="nav-item {{ request()->routeIs('my-hr.*') ? 'active' : '' }}">
                            <svg class="nav-icon" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2">
                                <circle cx="12" cy="8" r="4"/>
                                <path d="M4 21c0-4 3-7 8-7s8 3 8 7"/>
                            </svg>
                            <span>بوابة الموظف</span>
                        </a>
                    </div>
                @endif
            @endauth

            @canany(['locations.manage', 'employees.view', 'employees.manage', 'users.view', 'attendance.view', 'attendance.approve', 'attendance.leaves.view', 'hr.dashboard.view', 'hr.organization.view'])

                <div class="nav-section">

                    <div class="nav-section-title">المواقع والموظفون</div>

                    @can('locations.manage')

                        <a href="{{ route('locations.index') }}" class="nav-item {{ request()->routeIs('locations.*') ? 'active' : '' }}">

                            <svg class="nav-icon" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2">

                                <path d="M21 10c0 7-9 13-9 13s-9-6-9-13a9 9 0 0 1 18 0z" />

                                <circle cx="12" cy="10" r="3" />

                            </svg>

                            <span>الفروع والمطابخ</span>

                        </a>

                    @endcan

                    @canany(['employees.view', 'employees.manage'])

                        <a href="{{ route('employees.index') }}" class="nav-item {{ request()->routeIs('employees.*') ? 'active' : '' }}">

                            <svg class="nav-icon" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2">

                                <path d="M17 21v-2a4 4 0 0 0-4-4H5a4 4 0 0 0-4 4v2" />

                                <circle cx="9" cy="7" r="4" />

                                <path d="M23 21v-2a4 4 0 0 0-3-3.87" />

                                <path d="M16 3.13a4 4 0 0 1 0 7.75" />

                            </svg>

                            <span>الموظفون</span>

                        </a>

                    @endcanany

                    @can('hr.dashboard.view')
                        <a href="{{ route('hr.dashboard') }}" class="nav-item {{ request()->routeIs('hr.dashboard') ? 'active' : '' }}">
                            <svg class="nav-icon" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" aria-hidden="true">
                                <rect x="3" y="3" width="18" height="18" rx="2" />
                                <path d="M7 16v-3M12 16V8M17 16v-5" />
                            </svg>
                            <span>ملخص الموارد البشرية</span>
                        </a>
                    @endcan

                    @can('hr.organization.view')
                        <a href="{{ route('hr.organization.index') }}" class="nav-item {{ request()->routeIs('hr.organization.*') ? 'active' : '' }}">
                            <svg class="nav-icon" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" aria-hidden="true">
                                <rect x="9" y="2" width="6" height="5" rx="1" />
                                <rect x="2" y="17" width="6" height="5" rx="1" />
                                <rect x="16" y="17" width="6" height="5" rx="1" />
                                <path d="M12 7v6M5 17v-4h14v4" />
                            </svg>
                            <span>الهيكل الوظيفي ومراكز التكلفة</span>
                        </a>
                    @endcan

                     @include('layouts.partials.payroll-navigation')

                     @include('layouts.partials.attendance-navigation')

                    @can('users.view')

                        <a href="{{ route('users.index') }}" class="nav-item {{ request()->routeIs('users.*') ? 'active' : '' }}">

                            <svg class="nav-icon" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2">

                                <circle cx="12" cy="8" r="4" />

                                <path d="M20 21a8 8 0 1 0-16 0" />

                            </svg>

                            <span>المستخدمون</span>

                        </a>

                    @endcan

                </div>

            @endcanany

            @if($moduleEnabled('products') || $moduleEnabled('categories'))

            @can('products.view')

                <div class="nav-section">

                    <div class="nav-section-title">كتالوج المنتجات</div>

                    <a href="{{ route('categories.index') }}" class="nav-item {{ request()->routeIs('categories.*') ? 'active' : '' }}">

                        <svg class="nav-icon" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2">

                            <path d="M4 20h16a2 2 0 0 0 2-2V8a2 2 0 0 0-2-2h-7.93a2 2 0 0 1-1.66-.9l-.82-1.2A2 2 0 0 0 7.93 3H4a2 2 0 0 0-2 2v13c0 1.1.9 2 2 2z" />

                        </svg>

                        <span>الفئات</span>

                    </a>

                    <a href="{{ route('products.index') }}" class="nav-item {{ (request()->routeIs('products.*') && !request()->routeIs('products.addons.*')) ? 'active' : '' }}">

                        <svg class="nav-icon" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2">

                            <path d="M6 2L3 6v14a2 2 0 0 0 2 2h14a2 2 0 0 0 2-2V6l-3-4z" />

                            <line x1="3" y1="6" x2="21" y2="6" />

                            <path d="M16 10a4 4 0 0 1-8 0" />

                        </svg>

                        <span>المنتجات</span>

                    </a>
@can('products.update')
@if(auth()->user()?->isAdmin())
<a href="{{ route('products.addons.index') }}" class="nav-item {{ request()->routeIs('products.addons.*') ? 'active' : '' }}"><svg class="nav-icon" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"><path d="M8 6h13M8 12h13M8 18h13M3 6h1M3 12h1M3 18h1"/></svg><span>إدارة الإضافات</span></a>
@endif
@endcan


                    @can('products.update')

                        @if(\Illuminate\Support\Facades\Route::has('catalog.index'))

                            <a href="{{ route('catalog.index') }}" class="nav-item {{ request()->routeIs('catalog.*') ? 'active' : '' }}">

                                <svg class="nav-icon" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2">

                                    <circle cx="12" cy="12" r="3" />

                                    <path d="M19.4 15a1.65 1.65 0 0 0 .33 1.82l.06.06-2.83 2.83-.06-.06a1.65 1.65 0 0 0-1.82-.33 1.65 1.65 0 0 0-1 1.51V21h-4v-.09A1.65 1.65 0 0 0 9 19.4a1.65 1.65 0 0 0-1.82.33l-.06.06-2.83-2.83.06-.06A1.65 1.65 0 0 0 4.6 15a1.65 1.65 0 0 0-1.51-1H3v-4h.09A1.65 1.65 0 0 0 4.6 9a1.65 1.65 0 0 0-.33-1.82l-.06-.06 2.83-2.83.06.06A1.65 1.65 0 0 0 9 4.6a1.65 1.65 0 0 0 1-1.51V3h4v.09A1.65 1.65 0 0 0 15 4.6a1.65 1.65 0 0 0 1.82-.33l.06-.06 2.83 2.83-.06.06A1.65 1.65 0 0 0 19.4 9c.12.35.39.64.74.79.24.1.5.16.77.16H21v4h-.09c-.68 0-1.28.42-1.51 1.05z" />

                                </svg>

                                <span>إعدادات المنتجات</span>

                            </a>

                        @endif

                    @endcan

                </div>

            @endcan

            @endif

            @if($moduleEnabled('inventory'))

            @canany([

                'inventory.view',

                'inventory.adjust',

                'inventory.count',

                'stock_requests.view',

                'stock_requests.create',

                'stock_requests.review',

                'stock_transfers.view',

                'stock_transfers.dispatch',

                'stock_transfers.receive',

                'branch_shipments.manage',
                'branch_shipments.view',
            ])

                <div class="nav-section">

                    <div class="nav-section-title">المخزون</div>

                    @can('inventory.view')

                        <a href="{{ route('inventory.index') }}"

                            class="nav-item {{ request()->routeIs('inventory.*')
                                && !request()->routeIs('inventory.movements')
                                && !request()->routeIs('inventory.expiry.index*')
                                && !request()->routeIs('inventory.opening-stock.*')
                                && !request()->routeIs('inventory.entry')
                                && !request()->routeIs('inventory.shopping')
                                && !request()->routeIs('inventory.reconciliation.*')
                                ? 'active'
                                : '' }}">

                            <svg class="nav-icon" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2">

                                <rect x="2" y="7" width="20" height="14" rx="2" ry="2" />

                                <path d="M16 21V5a2 2 0 0 0-2-2h-4a2 2 0 0 0-2 2v16" />

                            </svg>

                            <span>المخزون الحالي</span>

                        </a>
                        <a href="{{ route('inventory.shopping') }}" class="nav-item {{ request()->routeIs('inventory.shopping') ? 'active' : '' }}">
                            <svg class="nav-icon" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"><circle cx="9" cy="20" r="1" /><circle cx="18" cy="20" r="1" /><path d="M2 3h3l2.7 12.4a1 1 0 0 0 1 .8h8.9a1 1 0 0 0 1-.8L21 7H6" /></svg>
                            <span>قائمة الشراء</span>
                        </a>
                        @if(\App\Http\Controllers\Procurement\QuickReceiptController::allows(auth()->user()))
                            <a href="{{ route('procurement.receive') }}" class="nav-item {{ request()->routeIs('procurement.receive') ? 'active' : '' }}">
                                <svg class="nav-icon" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"><path d="M12 3v11" /><path d="m7 10 5 5 5-5" /><path d="M4 16v4h16v-4" /></svg>
                                <span>استلام بضاعة</span>
                            </a>
                        @endif

                        @can('inventory.count')
                            <a href="{{ route('inventory.entry') }}" class="nav-item {{ request()->routeIs('inventory.entry') ? 'active' : '' }}">
                                <svg class="nav-icon" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"><polyline points="9 11 12 14 22 4" /><path d="M21 12v7a2 2 0 0 1-2 2H5a2 2 0 0 1-2-2V5a2 2 0 0 1 2-2h11" /></svg>
                                <span>إدخال وجرد المخزون</span>
                            </a>
                        @endcan

                        <a href="{{ route('inventory.movements') }}" class="nav-item {{ request()->routeIs('inventory.movements') ? 'active' : '' }}">

                            <svg class="nav-icon" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2">

                                <polyline points="17 1 21 5 17 9" />

                                <path d="M3 11V9a4 4 0 0 1 4-4h14" />

                                <polyline points="7 23 3 19 7 15" />

                                <path d="M21 13v2a4 4 0 0 1-4 4H3" />

                            </svg>

                            <span>حركات المخزون</span>

                        </a>

                        {{-- Sprint 14 — Batch & Expiry Management --}}
                        @if(\Illuminate\Support\Facades\Route::has('inventory.expiry.index'))
                            @canany(['inventory.view', 'inventory.expiry-alerts.view'])
                                <a
                                    href="{{ route('inventory.expiry.index') }}"
                                    class="nav-item {{ request()->routeIs('inventory.expiry.index*') ? 'active' : '' }}"
                                >
                                    <svg
                                        class="nav-icon"
                                        viewBox="0 0 24 24"
                                        fill="none"
                                        stroke="currentColor"
                                        stroke-width="2"
                                    >
                                        <path d="M12 8v4l3 2" />
                                        <circle cx="12" cy="12" r="9" />
                                        <path d="M18.5 5.5 20 4" />
                                        <path d="M5.5 5.5 4 4" />
                                    </svg>

                                    <span>صلاحية المخزون</span>
                                </a>
                            @endcanany
                        @endif

                    @endcan

                    <details class="nav-more" @if(request()->routeIs('stock-counts.*', 'inventory.reconciliation.*', 'inventory.opening-stock.*', 'stock-requests.*', 'stock-transfers.*')) open @endif>
                    <summary class="nav-item"><span>عمليات أخرى</span></summary>

                    @can('inventory.count')

                        <a href="{{ route('stock-counts.index') }}" class="nav-item {{ request()->routeIs('stock-counts.*') ? 'active' : '' }}">

                            <svg class="nav-icon" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2">

                                <polyline points="9 11 12 14 22 4" />

                                <path d="M21 12v7a2 2 0 0 1-2 2H5a2 2 0 0 1-2-2V5a2 2 0 0 1 2-2h11" />

                            </svg>

                            <span>جلسات الجرد</span>

                        </a>
@auth
@if(auth()->user()->isAdmin() && auth()->user()->can('inventory.count'))
<a href="{{ route('inventory.reconciliation.index') }}" class="nav-item {{ request()->routeIs('inventory.reconciliation.*') ? 'active' : '' }}">

                            <svg class="nav-icon" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2">

                                <polyline points="9 11 12 14 22 4" />

                                <path d="M21 12v7a2 2 0 0 1-2 2H5a2 2 0 0 1-2-2V5a2 2 0 0 1 2-2h11" />

                            </svg>

                            <span>الجرد والتسوية التأسيسية</span>

                        </a>
@endif
@endauth


                    @endcan

                    @canany(['inventory.view', 'inventory.count', 'reports.view'])
                        
                    @endcanany

                    @canany(['stock_requests.view', 'stock_requests.create', 'stock_requests.review'])

                        <a href="{{ route('stock-requests.index') }}" class="nav-item {{ request()->routeIs('stock-requests.*') ? 'active' : '' }}">

                            <svg class="nav-icon" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2">

                                <path d="M14 2H6a2 2 0 0 0-2 2v16a2 2 0 0 0 2 2h12a2 2 0 0 0 2-2V8z" />

                                <polyline points="14 2 14 8 20 8" />

                                <line x1="12" y1="18" x2="12" y2="12" />

                                <line x1="9" y1="15" x2="15" y2="15" />

                            </svg>

                            <span>طلبات المخزون</span>

                        </a>

                    @endcanany

                    @canany(['stock_transfers.view', 'stock_transfers.dispatch', 'stock_transfers.receive'])

                        <a href="{{ route('stock-transfers.index') }}" class="nav-item {{ request()->routeIs('stock-transfers.*') ? 'active' : '' }}">

                            <svg class="nav-icon" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2">

                                <rect x="1" y="3" width="15" height="13" />

                                <polygon points="16 8 20 8 23 11 23 16 16 16 16 8" />

                                <circle cx="5.5" cy="18.5" r="2.5" />

                                <circle cx="18.5" cy="18.5" r="2.5" />

                            </svg>

                            <span>تحويلات المخزون</span>

                        </a>

                    @endcanany

                    @can('inventory.view')
                            <a href="{{ route('inventory.opening-stock.index') }}" class="nav-item {{ request()->routeIs('inventory.opening-stock.*') ? 'active' : '' }}"><svg class="nav-icon" width="20" height="20" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><path d="M21 8a2 2 0 0 0-1-1.73l-7-4a2 2 0 0 0-2 0l-7 4A2 2 0 0 0 3 8v8a2 2 0 0 0 1 1.73l7 4a2 2 0 0 0 2 0l7-4A2 2 0 0 0 21 16Z"/><path d="m3.3 7 8.7 5 8.7-5"/><path d="M12 22V12"/><circle cx="12" cy="12" r="1.5" fill="currentColor" stroke="none"/></svg><span>سجل الرصيد الافتتاحي</span></a>
                    @endcan

                    </details>

                </div>

            @endcanany

            @endif

            @include('layouts.partials.procurement-navigation')
           
            @if($moduleEnabled('sales'))

            @canany([

                'customers.view',

                'orders.view',

            ])

                <div class="nav-section">

                    <div class="nav-section-title">المبيعات</div>

                    @if($moduleEnabled('customers'))

                    @can('customers.view')

                        <a href="{{ route('customers.index') }}" class="nav-item {{ request()->routeIs('customers.*') ? 'active' : '' }}">

                            <svg class="nav-icon" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2">

                                <path d="M20 21v-2a4 4 0 0 0-4-4H8a4 4 0 0 0-4 4v2" />

                                <circle cx="12" cy="7" r="4" />

                            </svg>

                            <span>العملاء</span>

                        </a>

                    @endcan

                    @endif

                    @if($moduleEnabled('sales'))

                    @can('orders.view')

                        <a href="{{ route('orders.index') }}" class="nav-item {{ request()->routeIs('orders.*') ? 'active' : '' }}">

                            <svg class="nav-icon" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2">

                                <path d="M9 5H7a2 2 0 0 0-2 2v12a2 2 0 0 0 2 2h10a2 2 0 0 0 2-2V7a2 2 0 0 0-2-2h-2" />

                                <rect x="9" y="3" width="6" height="4" rx="2" />

                            </svg>

                            <span>الطلبات</span>

                        </a>

                    @endcan

                    @endif

                    

                    

                    

                </div>

            @endcanany

            @endif

            {{-- Sprint 08 — CRM + Loyalty + Delivery --}}
            @include('layouts.partials.growth-navigation')


        

            @if($moduleEnabled('restaurant'))

            @canany([

                'restaurant.view',

                'restaurant_pos.use',

                'restaurant_menu.view',

                'restaurant_tables.view',

                'kitchen.view',

                'kitchen.stations.manage',

                'kds.view',

            ])

                <div class="nav-section">

                    <div class="nav-section-title">{{ $hallVisible ? 'الصالة' : 'تشغيل الطلبات' }}</div>

                    @can('restaurant.view')

                        @if(\Illuminate\Support\Facades\Route::has('restaurant.dashboard'))

                            <a href="{{ route('restaurant.dashboard') }}" class="nav-item {{ request()->routeIs('restaurant.dashboard') ? 'active' : '' }}">

                                <svg class="nav-icon" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2">

                                    <path d="M3 11h18" />

                                    <path d="M5 11v9h14v-9" />

                                    <path d="M8 11V7a4 4 0 0 1 8 0v4" />

                                </svg>

                                <span>لوحة التشغيل</span>

                            </a>

                        @endif

                    @endcan

                    @if($moduleEnabled('restaurant_pos'))

                    @can('restaurant_pos.use')

                        @if(\Illuminate\Support\Facades\Route::has('restaurant.pos.index'))

                            <a href="{{ route('restaurant.pos.index') }}" class="nav-item {{ request()->routeIs('restaurant.pos.*') ? 'active' : '' }}">

                                <svg class="nav-icon" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2">

                                    <rect x="3" y="3" width="18" height="14" rx="2" />

                                    <path d="M7 21h10" />

                                    <path d="M12 17v4" />

                                </svg>

                                <span>نقطة البيع</span>

                            </a>

                        @endif

                    @endcan

                    @endif

                    @can('restaurant_menu.view')

                        @if(\Illuminate\Support\Facades\Route::has('restaurant.menu.index'))

                            <a href="{{ route('restaurant.menu.index') }}"
                               class="nav-item {{ request()->routeIs('restaurant.menu.*') ? 'active' : '' }}">

                                <svg class="nav-icon" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2">

                                    <path d="M4 4h6a2 2 0 0 1 2 2v14a2 2 0 0 0-2-2H4z" />

                                    <path d="M20 4h-6a2 2 0 0 0-2 2v14a2 2 0 0 1 2-2h6z" />

                                </svg>

                                <span>المنيو</span>

                            </a>

                        @endif

                    @endcan

                    @can('restaurant_menu.view')

                        @if(\Illuminate\Support\Facades\Route::has('restaurant.menu.banners.index'))

                            <a href="{{ route('restaurant.menu.banners.index') }}"
                               class="nav-item {{ request()->routeIs('restaurant.menu.banners.*') ? 'active' : '' }}">

                                <svg class="nav-icon" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2">

                                    <rect x="3" y="5" width="18" height="12" rx="2" />

                                    <path d="M3 9h18" />

                                    <path d="M7 15h4" />

                                </svg>

                                <span>بطاقات إعلانات المنيو</span>

                            </a>

                        @endif

                    @endcan

                    @if($moduleEnabled('restaurant_tables'))

                    @can('restaurant_tables.view')

                        @if(\Illuminate\Support\Facades\Route::has('restaurant.tables.index'))

                            <a href="{{ route('restaurant.tables.index') }}" class="nav-item {{ request()->routeIs('restaurant.tables.*') ? 'active' : '' }}">

                                <svg class="nav-icon" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2">

                                    <rect x="4" y="8" width="16" height="8" rx="2" />

                                    <path d="M7 16v4M17 16v4M7 8V4M17 8V4" />

                                </svg>

                                <span>الصالة والطاولات</span>

                            </a>

                        @endif

                    @endcan

                    @endif

                    @if($moduleEnabled('kds'))

                    @can('kds.view')

                        @if(\Illuminate\Support\Facades\Route::has('kds.index'))

                            <a href="{{ route('kds.index') }}" class="nav-item {{ request()->routeIs('kds.*') ? 'active' : '' }}">

                                <svg class="nav-icon" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2">

                                    <rect x="3" y="4" width="18" height="13" rx="2" />

                                    <path d="M8 21h8M12 17v4" />

                                </svg>

                                <span>شاشة المطبخ</span>

                            </a>

                        @endif

                    @endcan

                    @endif

                    @include('layouts.partials.customer-display-nav')

                    @if($moduleEnabled('kitchen'))

                    @can('kitchen.view')

                        @if(\Illuminate\Support\Facades\Route::has('kitchen.tickets.index'))

                            <a href="{{ route('kitchen.tickets.index') }}" class="nav-item {{ request()->routeIs('kitchen.tickets.*') ? 'active' : '' }}">

                                <svg class="nav-icon" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2">

                                    <path d="M4 12h16M6 12a6 6 0 0 1 12 0M12 6V3" />

                                    <path d="M3 16h18" />

                                </svg>

                                <span>تذاكر المطبخ</span>

                            </a>

                        @endif

                    @endcan

                    @can('kitchen.stations.manage')

                        @if(\Illuminate\Support\Facades\Route::has('kitchen.stations.index'))

                            <a href="{{ route('kitchen.stations.index') }}" class="nav-item {{ request()->routeIs('kitchen.stations.*') ? 'active' : '' }}">

                                <svg class="nav-icon" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2">

                                    <circle cx="12" cy="12" r="3" />

                                    <path d="M19.4 15a1.65 1.65 0 0 0 .33 1.82l.06.06-2.83 2.83-.06-.06a1.65 1.65 0 0 0-1.82-.33 1.65 1.65 0 0 0-1 .98V21h-4v-.09a1.65 1.65 0 0 0-1-.98 1.65 1.65 0 0 0-1.82.33l-.06.06-2.83-2.83.06-.06A1.65 1.65 0 0 0 4.6 15a1.65 1.65 0 0 0-.98-1H3v-4h.62a1.65 1.65 0 0 0 .98-1 1.65 1.65 0 0 0-.33-1.82l-.06-.06L7.04 4.3l.06.06a1.65 1.65 0 0 0 1.82.33h.01a1.65 1.65 0 0 0 .98-1V3h4v.69a1.65 1.65 0 0 0 1 .98 1.65 1.65 0 0 0 1.82-.33l.06-.06 2.83 2.83-.06.06A1.65 1.65 0 0 0 19.4 9c.12.4.48.77.98 1H21v4h-.62a1.65 1.65 0 0 0-.98 1z" />

                                </svg>

                                <span>محطات المطبخ</span>

                            </a>

                        @endif

                    @endcan

                    @endif

                </div>

            @endcanany

            @endif

            @if($moduleEnabled('production') || $moduleEnabled('recipes'))

            @canany([

                'production.view',

                'production.create',

                'production.release',

                'production.start',

                'production.complete',

                'recipes.view',

                'recipes.create',

                'recipes.update',

                'recipes.activate',

                'recipes.cost',

            ])

                <div class="nav-section">

                    <div class="nav-section-title">الإنتاج والوصفات</div>

                    @if($moduleEnabled('production'))

                    @can('production.view')

                        @if(\Illuminate\Support\Facades\Route::has('production.dashboard'))

                            <a href="{{ route('production.dashboard') }}" class="nav-item {{ request()->routeIs('production.dashboard') ? 'active' : '' }}">

                                <svg class="nav-icon" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2">

                                    <path d="M3 21h18" />

                                    <path d="M5 21V9l5 3V9l5 3V4h4v17" />

                                </svg>

                                <span>لوحة الإنتاج</span>

                            </a>

                        @endif

                        @if(\Illuminate\Support\Facades\Route::has('production.orders.index'))

                            <a href="{{ route('production.orders.index') }}" class="nav-item {{ request()->routeIs('production.orders.*') ? 'active' : '' }}">

                                <svg class="nav-icon" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2">

                                    <rect x="4" y="4" width="16" height="16" rx="2" />

                                    <path d="M8 9h8M8 13h8M8 17h5" />

                                </svg>

                                <span>أوامر الإنتاج</span>

                            </a>

                        @endif

                    @endcan

                    @endif

                    @if($moduleEnabled('recipes'))

                    @can('recipes.view')

                        @if(\Illuminate\Support\Facades\Route::has('production.recipes.index'))

                            <a href="{{ route('production.recipes.index') }}" class="nav-item {{ request()->routeIs('production.recipes.*') ? 'active' : '' }}">

                                <svg class="nav-icon" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2">

                                    <path d="M6 2h9l3 3v17H6z" />

                                    <path d="M14 2v4h4M9 11h6M9 15h6M9 19h4" />

                                </svg>

                                <span>الوصفات وBOM</span>

                            </a>

                        @endif

                    @endcan

                    @endif

                </div>

            @endcanany

            @endif

            @if($moduleEnabled('finance') || $moduleEnabled('payments') || $moduleEnabled('invoices') || $moduleEnabled('accounting'))

            @canany([

                'payments.record',

                'payments.verify',

                'payments.correct',

                'payments.refund',

                'financial.branch.view',

                'financial.global.view',

                'financial.collections.view',

                'invoices.view',

                'financial.dashboard.view',

                'financial.reports.view',

                'financial.cash.view',

                'financial.periods.view',

                'accounting.employee_accounts.view',

                'accounting.books.view',

                'accounting.reports.view',

            ])

                <div class="nav-section">

                    <div class="nav-section-title">المالية</div>

                    @if($moduleEnabled('payments'))

                    @canany([

                        'payments.record',

                        'payments.verify',

                        'payments.correct',

                        'payments.refund',

                        'financial.branch.view',

                        'financial.global.view',

                        'financial.collections.view',

                    ])

                        <a href="{{ route('payments.index') }}" class="nav-item {{ request()->routeIs('payments.index') ? 'active' : '' }}">

                            <svg class="nav-icon" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2">

                                <line x1="12" y1="1" x2="12" y2="23" />

                                <path d="M17 5H9.5a3.5 3.5 0 0 0 0 7h5a3.5 3.5 0 0 1 0 7H6" />

                            </svg>

                            <span>الحركات المالية</span>

                        </a>

                        <a
                            href="{{ route('payments.bank-sales') }}"
                            class="nav-item {{ request()->routeIs('payments.bank-sales') ? 'active' : '' }}"
                        >
                            <svg class="nav-icon" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2">
                                <rect x="3" y="10" width="18" height="10" rx="2" />
                                <path d="M7 10V7a5 5 0 0 1 10 0v3" />
                                <path d="M7 15h.01M11 15h2" />
                            </svg>
                            <span>المبيعات البنكية</span>
                        </a>

                        @if(\Illuminate\Support\Facades\Route::has('incoming-bank-transfers.index'))
                            <a
                                href="{{ route('incoming-bank-transfers.index') }}"
                                class="nav-item {{ request()->routeIs('incoming-bank-transfers.*') ? 'active' : '' }}"
                            >
                                <svg class="nav-icon" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2">
                                    <path d="M4 5h16v14H4z" />
                                    <path d="M8 9h8M8 13h5" />
                                    <path d="m15 16 2 2 3-4" />
                                </svg>
                                <span>الحوالات الواردة</span>
                            </a>
                        @endif

                    @endcanany

                    @endif

                    @if($moduleEnabled('invoices'))

                    @can('invoices.view')

                        <a href="{{ route('invoices.index') }}" class="nav-item {{ request()->routeIs('invoices.*') ? 'active' : '' }}">

                            <svg class="nav-icon" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2">

                                <path d="M14 2H6a2 2 0 0 0-2 2v16a2 2 0 0 0 2 2h12a2 2 0 0 0 2-2V8z" />

                                <polyline points="14 2 14 8 20 8" />

                            </svg>

                            <span>الفواتير</span>

                        </a>

                    @endcan

                    @endif

                    
             



                     @if($purchasingModuleEnabled)
            @can('procurement.exchange_rates.view')
                <a href="{{ route('procurement.exchange-rates.index') }}"
                    class="nav-item {{ request()->routeIs('procurement.exchange-rates.*') ? 'active' : '' }}">
                    <svg class="nav-icon" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2">
                        <circle cx="12" cy="12" r="9" />
                        <path d="M15 8h-4a2 2 0 0 0 0 4h2a2 2 0 0 1 0 4H9" />
                        <line x1="12" y1="6" x2="12" y2="18" />
                    </svg>
                    <span>العملات وأسعار الصرف</span>
                </a>
            @endcan
            @endif

                    @if($moduleEnabled('finance'))

                    @can('cash_sessions.manage')

                        <a href="{{ route('cash-sessions.index') }}" class="nav-item {{ request()->routeIs('cash-sessions.*') ? 'active' : '' }}">

                            <svg class="nav-icon" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2">

                                <rect x="2" y="5" width="20" height="14" rx="2" />

                                <line x1="2" y1="10" x2="22" y2="10" />

                            </svg>

                            <span>جلسات الكاشير</span>

                        </a>

                    @endcan

                    @endif

                    @if($moduleEnabled('finance'))

                    @can('financial.dashboard.view')

                        <a href="{{ route('financial.dashboard') }}" class="nav-item {{ request()->routeIs('financial.*') ? 'active' : '' }}">

                            <svg class="nav-icon" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2">

                                <line x1="12" y1="1" x2="12" y2="23" />

                                <path d="M17 5H9.5a3.5 3.5 0 0 0 0 7h5a3.5 3.5 0 0 1 0 7H6" />

                            </svg>

                            <span>لوحة المالية</span>

                        </a>

                    @endcan

                    @endif

                    @if($moduleEnabled('finance'))
                    @can('financial.cash.view')
                        <a href="{{ route('daily-cash.index') }}" class="nav-item {{ request()->routeIs('daily-cash.*') ? 'active' : '' }}">
                            <svg class="nav-icon" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"><rect x="3" y="4" width="18" height="16" rx="2"/><path d="M7 9h10M7 13h6M7 17h10"/></svg>
                            <span>مطابقة خزينة الفرع</span>
                        </a>
                    @endcan
                    @endif

                    @if($moduleEnabled('finance'))

                    @can('financial.periods.view')

                        <a href="{{ route('financial-periods.index') }}" class="nav-item {{ request()->routeIs('financial-periods.*') ? 'active' : '' }}">

                            <svg class="nav-icon" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2">

                                <rect x="3" y="4" width="18" height="18" rx="2" ry="2" />

                                <line x1="16" y1="2" x2="16" y2="6" />

                                <line x1="8" y1="2" x2="8" y2="6" />

                                <line x1="3" y1="10" x2="21" y2="10" />

                            </svg>

                            <span>الفترات المالية</span>

                        </a>

                    @endcan

                    @endif

                    @if($moduleEnabled('accounting'))
                    @can('accounting.books.view')
                        <a href="{{ route('accounting.books.vouchers') }}" class="nav-item {{ request()->routeIs('accounting.books.vouchers*') ? 'active' : '' }}">
                            <svg class="nav-icon" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"><path d="M4 3h16v18H4zM8 8h8M8 12h8M8 16h6"/></svg>
                            <span>سندات القبض والصرف</span>
                        </a>
                        <a href="{{ route('accounting.books.journals') }}" class="nav-item {{ request()->routeIs('accounting.books.journals*') ? 'active' : '' }}">
                            <svg class="nav-icon" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"><path d="M4 4h16v16H4zM8 9h8M8 13h8M8 17h5"/></svg>
                            <span>دفتر القيود المحاسبية</span>
                        </a>
                        <a href="{{ route('accounting.books.accounts') }}" class="nav-item {{ request()->routeIs('accounting.books.accounts*') ? 'active' : '' }}">
                            <svg class="nav-icon" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"><path d="M3 5h18M5 9h14M7 13h10M9 17h6"/></svg>
                            <span>دليل الحسابات</span>
                        </a>
                    @endcan
                    @can('accounting.reports.view')
                        <a href="{{ route('accounting.books.statements') }}" class="nav-item {{ request()->routeIs('accounting.books.statements') ? 'active' : '' }}">
                            <svg class="nav-icon" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"><path d="M3 3v18h18M7 16l4-5 3 2 5-7"/></svg>
                            <span>ميزان المراجعة والقوائم</span>
                        </a>
                    @endcan
                    @can('accounting.employee_accounts.view')
                        <a href="{{ route('accounting.employee-purchases.index') }}" class="nav-item {{ request()->routeIs('accounting.employee-purchases.*') ? 'active' : '' }}">
                            <svg class="nav-icon" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"><rect x="3" y="5" width="18" height="16" rx="2"/><circle cx="9" cy="11" r="2"/><path d="M5 18c1-2 7-2 8 0m2-8h4m-4 4h4"/></svg>
                            <span>مشتريات الموظفين وأقساطهم</span>
                        </a>
                    @endcan
                    @can('financial.reports.view')
                        <a href="{{ route('accounting.ledger.index') }}" class="nav-item {{ request()->routeIs('accounting.ledger.*') ? 'active' : '' }}">
                            <svg class="nav-icon" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"><path d="M4 3h16v18H4zM8 8h8M8 12h8M8 16h5"/></svg>
                            <span>سجل الترحيلات</span>
                        </a>
                    @endcan
                    @endif

                </div>

            @endcanany

            @endif

            @if($moduleEnabled('reports'))

            @can('reports.view')

                <div class="nav-section">

                    <div class="nav-section-title">التحليلات والتقارير</div>

                    <a href="{{ route('reports.index') }}"

                        class="nav-item {{ request()->routeIs('reports.index') || request()->routeIs('reports.show') || request()->routeIs('reports.export.*') ? 'active' : '' }}">

                        <svg class="nav-icon" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2">

                            <path d="M18 20V10" />

                            <path d="M12 20V4" />

                            <path d="M6 20v-6" />

                        </svg>

                        <span>التقارير</span>

                    </a>

                    

                    @can('showroom_cake_daily_reports.view')
                        @if(\Illuminate\Support\Facades\Route::has('showroom-cake-daily-reports.index'))
                            
                        @endif
                    @endcan


                    @if($moduleEnabled('restaurant') && \Illuminate\Support\Facades\Route::has('restaurant.takeaway-report.index'))
                        <a
                            href="{{ route('restaurant.takeaway-report.index') }}"
                            class="nav-item {{ request()->routeIs('restaurant.takeaway-report.*') ? 'active' : '' }}"
                        >
                            <svg class="nav-icon" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2">
                                <path d="M3 6h18v12H3z" />
                                <path d="M7 10h10M7 14h6" />
                            </svg>
                            <span>تقرير Take Away</span>
                        </a>
                    @endif


                    @if($moduleEnabled('bakery') && \Illuminate\Support\Facades\Route::has('reports.showroom-sweets-requests.index'))
                        
                    @endif

                    @can('reports.export')
                        <a href="{{ route('report-schedules.index') }}" class="nav-item {{ request()->routeIs('report-schedules.*') ? 'active' : '' }}">

                            <svg class="nav-icon" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2">

                                <rect x="3" y="4" width="18" height="18" rx="2" />

                                <line x1="16" y1="2" x2="16" y2="6" />

                                <line x1="8" y1="2" x2="8" y2="6" />

                                <line x1="3" y1="10" x2="21" y2="10" />

                                <line x1="8" y1="14" x2="8" y2="14" />

                                <line x1="12" y1="14" x2="16" y2="14" />

                                <line x1="8" y1="18" x2="8" y2="18" />

                                <line x1="12" y1="18" x2="16" y2="18" />

                            </svg>

                            <span>التقارير المجدولة</span>

                        </a>
                    @endcan

                </div>

            @endcan

            @endif

            @canany(['settings.manage', 'payment_methods.view', 'roles.view', 'sales_channels.view'])

                <div class="nav-section">

                    <div class="nav-section-title">النظام</div>

                    @can('roles.view')

                        <a href="{{ route('roles.index') }}" class="nav-item {{ request()->routeIs('roles.*') ? 'active' : '' }}">

                            <svg class="nav-icon" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2">

                                <circle cx="12" cy="12" r="3" />

                                <path d="M19.07 4.93l-1.41 1.41M5.34 5.34L3.93 6.75M19.07 19.07l-1.41-1.41M5.34 18.66L3.93 17.25M21 12h-2M5 12H3M12 21v-2M12 5V3" />

                            </svg>

                            <span>الأدوار والصلاحيات</span>

                        </a>

                    @endcan

                    @if($moduleEnabled('payment_methods'))

                    @can('payment_methods.view')

                        <a href="{{ route('payment-methods.index') }}" class="nav-item {{ request()->routeIs('payment-methods.*') ? 'active' : '' }}">

                            <svg class="nav-icon" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2">

                                <rect x="2" y="5" width="20" height="14" rx="2" />

                                <line x1="2" y1="10" x2="22" y2="10" />

                            </svg>

                            <span>طرق الدفع</span>

                        </a>

                    @endcan

                    @endif

                    @can('settings.manage')

                        <a href="{{ route('banners.index') }}"
                           class="nav-item {{ request()->routeIs('banners.*') ? 'active' : '' }}">
                            <svg class="nav-icon" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2">
                                <rect x="3" y="4" width="18" height="16" rx="2" />
                                <circle cx="8" cy="9" r="1.5" />
                                <path d="M4 17l5-5 4 3 3-4 4 5" />
                            </svg>
                            <span>إعلانات المنيو الإلكتروني</span>
                        </a>

                        <a href="{{ route('settings.index') }}"

                            class="nav-item {{ request()->routeIs('settings.*') && !request()->routeIs('settings.sales-channels.*') ? 'active' : '' }}">

                            <svg class="nav-icon" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2">

                                <circle cx="12" cy="12" r="3" />

                                <path d="M19.07 4.93l-1.41 1.41M5.34 5.34L3.93 6.75M19.07 19.07l-1.41-1.41M5.34 18.66L3.93 17.25M21 12h-2M5 12H3M12 21v-2M12 5V3" />

                            </svg>

                            <span>إعدادات النظام</span>

                        </a>

                        {{-- @if(auth()->user()->isAdmin() && \Illuminate\Support\Facades\Route::has('modules.index'))

                            <a href="{{ route('modules.index') }}" class="nav-item {{ request()->routeIs('modules.*') ? 'active' : '' }}">

                                <svg class="nav-icon" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2">

                                    <rect x="3" y="3" width="7" height="7"/>

                                    <rect x="14" y="3" width="7" height="7"/>

                                    <rect x="3" y="14" width="7" height="7"/>

                                    <rect x="14" y="14" width="7" height="7"/>

                                </svg>

                                <span>إدارة الوحدات</span>

                            </a>

                        @endif --}}


                        @include('layouts.partials.onboarding-navigation')

                        @include('layouts.partials.release-center-navigation')

                        {{-- @if(auth()->user()->isAdmin() && \Illuminate\Support\Facades\Route::has('business-profiles.index'))

                            <a href="{{ route('business-profiles.index') }}" class="nav-item {{ request()->routeIs('business-profiles.*') ? 'active' : '' }}">

                                <svg class="nav-icon" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2">

                                    <path d="M3 21h18" />

                                    <path d="M5 21V7l7-4 7 4v14" />

                                    <path d="M9 21v-6h6v6" />

                                </svg>

                                <span>نوع النشاط</span>

                            </a>

                        @endif --}}

                    @endcan

                    @if($moduleEnabled('sales_channels'))

                    @can('sales_channels.view')

                        <a href="{{ route('settings.sales-channels.index') }}"

                            class="nav-item {{ request()->routeIs('settings.sales-channels.*') ? 'active' : '' }}">

                            <svg class="nav-icon" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2">

                                <path d="M3 9l2-5h14l2 5" />

                                <path d="M5 13v7h14v-7" />

                                <path d="M9 20v-5h6v5" />

                                <path d="M3 9a3 3 0 0 0 6 0 3 3 0 0 0 6 0 3 3 0 0 0 6 0" />

                            </svg>

                            <span>قنوات البيع</span>

                        </a>

                    @endcan

                    @endif

                </div>

            @endcanany

        </nav>

        <div class="sidebar-footer">

            <div class="user-info">

                <div class="user-avatar-sm">

                    @if ($headerProfileImage)

                        <img src="{{ $headerProfileImage }}" alt="{{ $headerDisplayName }}">

                    @else

                        {{ $headerInitial }}

                    @endif

                </div>

                <div class="user-details">

                    <div class="user-name">{{ $headerDisplayName }}</div>

                    <div class="user-role">{{ $headerRoleName }}</div>

                </div>

            </div>

            <form method="POST" action="{{ route('logout') }}" class="logout-form">

                @csrf

                <button type="submit" class="logout-btn" title="تسجيل الخروج">

                    <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2">

                        <path d="M9 21H5a2 2 0 0 1-2-2V5a2 2 0 0 1 2-2h4" />

                        <polyline points="16 17 21 12 16 7" />

                        <line x1="21" y1="12" x2="9" y2="12" />

                    </svg>

                </button>

            </form>

        </div>

    </aside>

    <div class="dahab-main" id="main-content">

        <header class="dahab-topbar">

            <button type="button" class="sidebar-toggle" id="sidebarToggle" aria-label="فتح القائمة الجانبية">

                <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2">

                    <line x1="3" y1="6" x2="21" y2="6" />

                    <line x1="3" y1="12" x2="21" y2="12" />

                    <line x1="3" y1="18" x2="21" y2="18" />

                </svg>

            </button>

            <div class="topbar-title">@yield('page-title', 'لوحة التحكم')</div>

            <div class="topbar-actions">

                <button
                    type="button"
                    class="install-app-btn"
                    id="installAppButton"
                    title="{{ request()->routeIs('restaurant.pos.*') ? 'تثبيت تطبيق كاشير TISH' : 'تحميل التطبيق' }}"
                    aria-label="{{ request()->routeIs('restaurant.pos.*') ? 'تثبيت تطبيق كاشير TISH' : 'تحميل التطبيق' }}"
                    hidden
                >
                    <svg viewBox="0 0 24 24" aria-hidden="true">
                        <path d="M12 3v12" />
                        <path d="m7 10 5 5 5-5" />
                        <path d="M5 21h14" />
                    </svg>

                    <span>{{ request()->routeIs('restaurant.pos.*') ? 'تثبيت تطبيق الكاشير' : 'تحميل التطبيق' }}</span>
                </button>

                <dialog class="pwa-install-dialog" id="pwaInstallHelp">
                    <div class="pwa-install-dialog__body">
                        <div class="pwa-install-dialog__head">
                            <h3 id="pwaInstallHelpTitle">تثبيت التطبيق</h3>
                            <button type="button" class="pwa-install-dialog__close" id="pwaInstallHelpClose" aria-label="إغلاق">×</button>
                        </div>

                        <p class="pwa-install-dialog__message" id="pwaInstallHelpMessage"></p>

                        <div class="pwa-install-dialog__hint" id="pwaInstallHelpHint" hidden>
                            التثبيت يحتاج اتصال HTTPS آمن، أو فتح النظام من localhost على نفس الجهاز.
                        </div>
                    </div>
                </dialog>

                @if($chatEnabled && \Illuminate\Support\Facades\Route::has('chat.index'))

                    @include('layouts.partials.chat-topbar')

                @endif

                <a href="{{ route('orders-app.index') }}" class="notif-btn" aria-label="فتح تطبيق طلبات TISH" title="طلبات TISH" style="position:relative;margin-inline:6px;display:inline-flex;align-items:center;justify-content:center;text-decoration:none">
                    <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" width="22" height="22" aria-hidden="true"><path d="M4 5h16v14H4z"/><path d="M8 9h8M8 13h6"/></svg>
                </a>
                <div class="notif-wrapper" id="notifWrapper">

                    <button type="button" class="notif-btn" id="notifBtn" aria-label="الإشعارات">

                        <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2">

                            <path d="M18 8A6 6 0 0 0 6 8c0 7-3 9-3 9h18s-3-2-3-9" />

                            <path d="M13.73 21a2 2 0 0 1-3.46 0" />

                        </svg>

                        <span class="notif-badge" id="notifCount" style="display:none">0</span>

                    </button>

                    <div class="notif-dropdown" id="notifDropdown">

                        <div class="notif-header">

                            <span>الإشعارات</span>

                            <a href="#" id="markAllRead" class="notif-mark-all">تحديد الكل كمقروء</a>

                        </div>

                        <div class="notif-list" id="notifList">

                            <div class="notif-empty">لا توجد إشعارات جديدة</div>

                        </div>

                        <div class="notif-footer">

                            <a href="{{ route('notifications.index') }}">عرض كل الإشعارات</a>

                        </div>

                    </div>

                </div>

                <div class="user-menu-wrapper" id="userMenuWrapper">

                    <button type="button" class="user-menu-btn" id="userMenuBtn" aria-label="قائمة المستخدم">

                        <div class="user-avatar-sm">

                            @if ($headerProfileImage)

                                <img src="{{ $headerProfileImage }}" alt="{{ $headerDisplayName }}">

                            @else

                                {{ $headerInitial }}

                            @endif

                        </div>

                        <svg class="chevron" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2">

                            <polyline points="6 9 12 15 18 9" />

                        </svg>

                    </button>

                    <div class="user-dropdown" id="userDropdown">

                        <a href="{{ route('profile.show') }}" class="dropdown-item">

                            <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2">

                                <path d="M20 21v-2a4 4 0 0 0-4-4H8a4 4 0 0 0-4 4v2" />

                                <circle cx="12" cy="7" r="4" />

                            </svg>

                            الملف الشخصي

                        </a>

                        <a href="{{ route('auth.change-password') }}" class="dropdown-item">

                            <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2">

                                <rect x="3" y="11" width="18" height="11" rx="2" ry="2" />

                                <path d="M7 11V7a5 5 0 0 1 10 0v4" />

                            </svg>

                            تغيير كلمة المرور

                        </a>

                        <div class="dropdown-divider"></div>

                        <form method="POST" action="{{ route('logout') }}">

                            @csrf

                            <button type="submit" class="dropdown-item dropdown-item-danger">

                                <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2">

                                    <path d="M9 21H5a2 2 0 0 1-2-2V5a2 2 0 0 1 2-2h4" />

                                    <polyline points="16 17 21 12 16 7" />

                                    <line x1="21" y1="12" x2="9" y2="12" />

                                </svg>

                                تسجيل الخروج

                            </button>

                        </form>

                    </div>

                </div>

            </div>

        </header>

        <div class="flash-container" id="flashContainer">

            @if (session('error'))
                <div class="toast toast-error" data-auto-dismiss>
                    <span>{{ session('error') }}</span>
                </div>
            @endif

            @if (isset($errors) && $errors->any())
                <div class="toast toast-error">
                    <div>
                        @foreach ($errors->all() as $err)
                            <div>{{ $err }}</div>
                        @endforeach
                    </div>
                </div>
            @endif

            @if (session('success'))

                <div class="toast toast-success" data-auto-dismiss>

                    <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2">

                        <polyline points="20 6 9 17 4 12" />

                    </svg>

                    <span>{{ session('success') }}</span>

                    <button type="button" class="toast-close" aria-label="إغلاق" onclick="this.parentElement.remove()">×</button>

                </div>

            @endif

            @if (session('error'))

                <div class="toast toast-error" data-auto-dismiss>

                    <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2">

                        <circle cx="12" cy="12" r="10" />

                        <line x1="12" y1="8" x2="12" y2="12" />

                        <line x1="12" y1="16" x2="12.01" y2="16" />

                    </svg>

                    <span>{{ session('error') }}</span>

                    <button type="button" class="toast-close" aria-label="إغلاق" onclick="this.parentElement.remove()">×</button>

                </div>

            @endif

            @if (session('warning'))

                <div class="toast toast-warning" data-auto-dismiss>

                    <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2">

                        <path d="M10.29 3.86L1.82 18a2 2 0 0 0 1.71 3h16.94a2 2 0 0 0 1.71-3L13.71 3.86a2 2 0 0 0-3.42 0z" />

                        <line x1="12" y1="9" x2="12" y2="13" />

                        <line x1="12" y1="17" x2="12.01" y2="17" />

                    </svg>

                    <span>{{ session('warning') }}</span>

                    <button type="button" class="toast-close" aria-label="إغلاق" onclick="this.parentElement.remove()">×</button>

                </div>

            @endif

        </div>

        <main class="dahab-content">

            @include('layouts.partials.tish-raw-material-images-v1')
            @yield('content')

        </main>

    </div>

    <div
        class="modal-overlay dahab-confirm-overlay"
        id="confirmModal"
        style="display:none"
        aria-hidden="true"
    >
        <div
            class="modal-box dahab-confirm-box"
            role="dialog"
            aria-modal="true"
            aria-labelledby="confirmTitle"
            aria-describedby="confirmBody"
        >
            <button
                type="button"
                class="dahab-confirm-close"
                id="confirmCloseBtn"
                aria-label="إغلاق"
            >
                ×
            </button>

            <div
                class="modal-icon modal-icon-danger dahab-confirm-icon"
                id="confirmIcon"
                aria-hidden="true"
            >
                <svg
                    class="confirm-icon-danger"
                    viewBox="0 0 24 24"
                    fill="none"
                    stroke="currentColor"
                    stroke-width="2"
                >
                    <path d="M3 6h18" />
                    <path d="M8 6V4h8v2" />
                    <path d="M19 6l-1 14H6L5 6" />
                    <path d="M10 11v5M14 11v5" />
                </svg>

                <svg
                    class="confirm-icon-success"
                    viewBox="0 0 24 24"
                    fill="none"
                    stroke="currentColor"
                    stroke-width="2.2"
                >
                    <circle cx="12" cy="12" r="9" />
                    <path d="m8 12 2.6 2.6L16.5 9" />
                </svg>

                <svg
                    class="confirm-icon-warning"
                    viewBox="0 0 24 24"
                    fill="none"
                    stroke="currentColor"
                    stroke-width="2"
                >
                    <path d="M10.3 3.9 1.8 18a2 2 0 0 0 1.7 3h17a2 2 0 0 0 1.7-3L13.7 3.9a2 2 0 0 0-3.4 0z" />
                    <path d="M12 9v4" />
                    <path d="M12 17h.01" />
                </svg>

                <svg
                    class="confirm-icon-info"
                    viewBox="0 0 24 24"
                    fill="none"
                    stroke="currentColor"
                    stroke-width="2"
                >
                    <circle cx="12" cy="12" r="9" />
                    <path d="M12 11v5" />
                    <path d="M12 8h.01" />
                </svg>
            </div>

            <span class="dahab-confirm-eyebrow" id="confirmEyebrow">
                تأكيد الإجراء
            </span>

            <h3 class="modal-title" id="confirmTitle">
                تأكيد العملية
            </h3>

            <p class="modal-body" id="confirmBody">
                هل أنت متأكد من تنفيذ هذه العملية؟
            </p>

            {{-- Receipt-only summary; hidden for all other system confirmations. --}}
            <div class="dahab-confirm-receipt" id="confirmReceiptSummary" hidden>
                <div class="dahab-confirm-receipt__invoice">
                    <span>فاتورة الاستلام</span>
                    <strong id="confirmReceiptInvoiceNumber">—</strong>
                </div>
                <div class="dahab-confirm-receipt__stats">
                    <div>
                        <span>أصناف الطلبية</span>
                        <strong id="confirmReceiptItemsCount">0</strong>
                    </div>
                    <div>
                        <span>أصناف فيها فرق</span>
                        <strong id="confirmReceiptDifferencesCount">0</strong>
                    </div>
                </div>
                <p class="dahab-confirm-receipt__hint" id="confirmReceiptHint"></p>
            </div>

            <div class="modal-actions dahab-confirm-actions">
                <button
                    type="button"
                    class="btn btn-secondary"
                    id="confirmCancelBtn"
                >
                    رجوع
                </button>

                <button
                    type="button"
                    class="btn btn-danger"
                    id="confirmBtn"
                >
                    تأكيد
                </button>
            </div>
        </div>
    </div>

    @php
        $dateFormatAssetVersion = @filemtime(
            public_path(
                'assets/js/date-format.js'
            )
        ) ?: 1;

        $appJsAssetVersion = @filemtime(
            public_path(
                'assets/js/app.js'
            )
        ) ?: 1;
    @endphp

    <script
        src="{{ asset('assets/js/date-format.js') }}?v={{ $dateFormatAssetVersion }}"
    ></script>

    <script
        src="{{ asset('assets/js/app.js') }}?v={{ $appJsAssetVersion }}"
    ></script>

    <script>

        document.addEventListener('DOMContentLoaded', () => {

            const checkUrl = @json(route('notifications.check-new'));

            const recentUrl = @json(route('notifications.recent'));

            const readAllUrl = @json(route('notifications.read-all'));

            const csrfToken = document.querySelector('meta[name="csrf-token"]')?.content;

            const notifBtn = document.getElementById('notifBtn');

            const badge = document.getElementById('notifCount');

            const list = document.getElementById('notifList');

            const markAllRead = document.getElementById('markAllRead');

            if (!notifBtn || !badge || !list) return;

            let latestNotificationId = null;

            let requestRunning = false;

            let audioContext = null;

            let audioUnlocked = false;

            const notificationSoundGloballyEnabled = @json($notificationSoundEnabled);
            const storedSoundPreference = localStorage.getItem('dahab_notification_sound');

            let soundEnabled =
                notificationSoundGloballyEnabled
                && storedSoundPreference !== 'off';

            const escapeHtml = (value) => {

                const element = document.createElement('div');

                element.textContent = value ?? '';

                return element.innerHTML;

            };

            const updateBadge = (count) => {

                count = Number(count || 0);

                badge.textContent = count > 99 ? '99+' : String(count);

                badge.style.display = count > 0 ? 'inline-flex' : 'none';

            };

            const unlockAudio = async () => {

                if (!soundEnabled || audioUnlocked) return;

                const AudioContextClass = window.AudioContext || window.webkitAudioContext;

                if (!AudioContextClass) return;

                audioContext ??= new AudioContextClass();

                if (audioContext.state === 'suspended') {

                    await audioContext.resume();

                }

                audioUnlocked = audioContext.state === 'running';

            };

            const playNotificationSound = async () => {

                if (!soundEnabled) return;

                await unlockAudio();

                if (!audioUnlocked || !audioContext) return;

                const now = audioContext.currentTime;

                const gain = audioContext.createGain();

                gain.connect(audioContext.destination);

                gain.gain.setValueAtTime(0.0001, now);

                gain.gain.exponentialRampToValueAtTime(0.24, now + 0.015);

                gain.gain.exponentialRampToValueAtTime(0.0001, now + 0.55);

                [880, 1174].forEach((frequency, index) => {

                    const oscillator = audioContext.createOscillator();

                    oscillator.type = 'sine';

                    oscillator.frequency.value = frequency;

                    oscillator.connect(gain);

                    oscillator.start(now + (index * 0.12));

                    oscillator.stop(now + 0.42 + (index * 0.12));

                });

            };

            const renderNotifications = (items) => {

                if (!Array.isArray(items) || items.length === 0) {

                    list.innerHTML = '<div class="notif-empty">لا توجد إشعارات جديدة</div>';

                    return;

                }

                list.innerHTML = items.map((item) => `

            <a class="notif-item" href="${escapeHtml(item.url || '#')}">

                <div class="notif-item-content">

                    <strong>${escapeHtml(item.title)}</strong>

                    <span>${escapeHtml(item.message)}</span>

                    <small>${escapeHtml(item.time)}</small>

                </div>

            </a>

        `).join('');

            };

            const loadRecent = async () => {

                try {

                    const response = await fetch(recentUrl, {

                        headers: {

                            'Accept': 'application/json',

                            'X-Requested-With': 'XMLHttpRequest'

                        },

                        credentials: 'same-origin',

                        cache: 'no-store',

                    });

                    if (!response.ok) throw new Error(`HTTP ${response.status}`);

                    const data = await response.json();

                    renderNotifications(data.items || []);

                } catch (error) {

                    console.debug('Loading recent notifications failed.', error);

                }

            };

            const checkNewNotifications = async () => {

                if (requestRunning || document.hidden) return;

                requestRunning = true;

                try {

                    const url = new URL(checkUrl, window.location.origin);

                    if (latestNotificationId) url.searchParams.set('after_id', latestNotificationId);

                    const response = await (window.tishPulse?.fetch || fetch)(url, {

                        headers: {

                            'Accept': 'application/json',

                            'X-Requested-With': 'XMLHttpRequest'

                        },

                        credentials: 'same-origin',

                        cache: 'no-store',

                    });

                    if (!response.ok) throw new Error(`HTTP ${response.status}`);

                    const data = await response.json();

                    updateBadge(data.unread_count);

                    if (data.has_new && latestNotificationId !== null) {

                        await playNotificationSound();

                        await loadRecent();

                    }

                    latestNotificationId = data.latest_id || latestNotificationId;

                    if (latestNotificationId) notifBtn.dataset.latestId = latestNotificationId;

                } catch (error) {

                    console.debug('Notification check failed.', error);

                } finally {

                    requestRunning = false;

                }

            };

            window.addEventListener('pointerdown', unlockAudio, {

                once: true

            });

            window.addEventListener('keydown', unlockAudio, {

                once: true

            });

            notifBtn?.addEventListener('click', loadRecent);

            markAllRead?.addEventListener('click', async (event) => {

                event.preventDefault();

                try {

                    const response = await fetch(readAllUrl, {

                        method: 'POST',

                        headers: {

                            'Accept': 'application/json',

                            'X-Requested-With': 'XMLHttpRequest',

                            'X-CSRF-TOKEN': csrfToken || '',

                        },

                        credentials: 'same-origin',

                    });

                    if (!response.ok) throw new Error(`HTTP ${response.status}`);

                    updateBadge(0);

                    renderNotifications([]);

                } catch (error) {

                    console.debug('Marking notifications as read failed.', error);

                }

            });

            window.setDahabNotificationSound = (enabled) => {

                const userEnabled = Boolean(enabled);

                localStorage.setItem(
                    'dahab_notification_sound',
                    userEnabled ? 'on' : 'off'
                );

                soundEnabled =
                    notificationSoundGloballyEnabled
                    && userEnabled;

                if (soundEnabled) unlockAudio();

            };

            checkNewNotifications();

            window.setInterval(checkNewNotifications, 5000);

            document.addEventListener('visibilitychange', () => {

                if (!document.hidden) checkNewNotifications();

            });

        });

    </script>


    {{-- =========================================================
         أقسام Sidebar قابلة للفتح والإغلاق
    ========================================================= --}}
    <script>
        document.addEventListener('DOMContentLoaded', function () {
            const sidebarNav = document.querySelector('.dahab-sidebar .sidebar-nav');

            if (!sidebarNav) {
                return;
            }

            const storageKey = 'dahab_sidebar_collapsed_sections_v1';
            let savedState = {};

            try {
                savedState = JSON.parse(localStorage.getItem(storageKey) || '{}');
            } catch (error) {
                savedState = {};
            }

            const persistState = function () {
                const state = {};

                sidebarNav.querySelectorAll('.nav-section.has-collapse').forEach(function (section) {
                    state[section.dataset.collapseKey] = section.classList.contains('is-open');
                });

                localStorage.setItem(storageKey, JSON.stringify(state));
            };

            sidebarNav.querySelectorAll('.nav-section').forEach(function (section, index) {
                const originalTitle = section.querySelector(':scope > .nav-section-title');

                if (!originalTitle) {
                    return;
                }

                const titleText = originalTitle.textContent.trim();
                const sectionKey = originalTitle.dataset.collapseKey
                    || titleText.replace(/\s+/g, '-').toLowerCase()
                    || 'section-' + index;
                const button = document.createElement('button');
                const body = document.createElement('div');
                const bodyInner = document.createElement('div');
                const panelId = 'sidebar-collapse-' + index;

                button.type = 'button';
                button.className = originalTitle.className;
                button.innerHTML = originalTitle.innerHTML;
                button.setAttribute('aria-controls', panelId);

                body.className = 'nav-section-body';
                body.id = panelId;
                bodyInner.className = 'nav-section-body-inner';

                while (originalTitle.nextSibling) {
                    bodyInner.appendChild(originalTitle.nextSibling);
                }

                body.appendChild(bodyInner);
                originalTitle.replaceWith(button);
                section.appendChild(body);
                section.classList.add('has-collapse');
                section.dataset.collapseKey = sectionKey;

                const containsActiveLink = Boolean(body.querySelector('.nav-item.active'));
                const shouldOpen = containsActiveLink
                    || (Object.prototype.hasOwnProperty.call(savedState, sectionKey)
                        ? Boolean(savedState[sectionKey])
                        : false);

                section.classList.toggle('is-open', shouldOpen);
                button.setAttribute('aria-expanded', shouldOpen ? 'true' : 'false');
                body.hidden = false;

                button.addEventListener('click', function () {
                    const willOpen = !section.classList.contains('is-open');

                    section.classList.toggle('is-open', willOpen);
                    button.setAttribute('aria-expanded', willOpen ? 'true' : 'false');
                    persistState();
                });
            });

            persistState();
        });
    </script>

    {{-- =========================================================
         حفظ موضع تمرير القائمة الجانبية أثناء التنقل
         يمنع Sidebar من القفز للأعلى/الأسفل بين صفحات المالية وغيرها
    ========================================================= --}}
    <script>
        document.addEventListener('DOMContentLoaded', function () {
            const sidebarNav = document.querySelector('.dahab-sidebar .sidebar-nav');

            if (!sidebarNav) {
                return;
            }

            const storageKey = 'dahab_sidebar_scroll_position';

            const readSavedPosition = function () {
                const saved = Number(sessionStorage.getItem(storageKey));

                return Number.isFinite(saved) && saved >= 0
                    ? saved
                    : 0;
            };

            const savePosition = function () {
                sessionStorage.setItem(
                    storageKey,
                    String(Math.max(0, sidebarNav.scrollTop))
                );
            };

            const restorePosition = function () {
                const savedPosition = readSavedPosition();

                const maxScroll = Math.max(
                    0,
                    sidebarNav.scrollHeight - sidebarNav.clientHeight
                );

                sidebarNav.scrollTop = Math.min(
                    savedPosition,
                    maxScroll
                );
            };

            /*
             * نعيد الموضع أكثر من مرة لأن عناصر القائمة تتغير حسب
             * الصلاحيات والموديولات وقد يتغير ارتفاعها أثناء رسم الصفحة.
             */
            restorePosition();

            requestAnimationFrame(function () {
                restorePosition();

                requestAnimationFrame(function () {
                    restorePosition();
                });
            });

            window.addEventListener('load', restorePosition);

            let saveFrame = null;

            sidebarNav.addEventListener(
                'scroll',
                function () {
                    if (saveFrame !== null) {
                        cancelAnimationFrame(saveFrame);
                    }

                    saveFrame = requestAnimationFrame(function () {
                        savePosition();
                        saveFrame = null;
                    });
                },
                { passive: true }
            );

            /*
             * نحفظ المكان قبل فتح أي رابط في السايدبار.
             */
            sidebarNav.addEventListener('click', function (event) {
                const link = event.target.closest('a.nav-item');

                if (!link) {
                    return;
                }

                savePosition();
            });

            /*
             * دعم Refresh / Back / Forward.
             */
            window.addEventListener('pagehide', savePosition);
            window.addEventListener('beforeunload', savePosition);

            window.addEventListener('pageshow', function () {
                requestAnimationFrame(restorePosition);
            });
        });
    </script>

    <script>
        (() => {
            const installButton = document.getElementById('installAppButton');
            const helpDialog = document.getElementById('pwaInstallHelp');
            const helpTitle = document.getElementById('pwaInstallHelpTitle');
            const helpMessage = document.getElementById('pwaInstallHelpMessage');
            const helpClose = document.getElementById('pwaInstallHelpClose');
            const helpHint = document.getElementById('pwaInstallHelpHint');

            const installState = window.dahabPwaInstall || { prompt: null, installed: false };
            let deferredInstallPrompt = installState.prompt;

            const isStandalone =
                window.matchMedia('(display-mode: standalone)').matches
                || window.navigator.standalone === true;

            const isIos = /iphone|ipad|ipod/i.test(navigator.userAgent);
            const isAndroid = /android/i.test(navigator.userAgent);
            const isSamsungInternet = /SamsungBrowser\//i.test(navigator.userAgent);
            const isLocalHost = ['localhost', '127.0.0.1', '::1'].includes(location.hostname);
            const isSecureInstallContext = window.isSecureContext || isLocalHost;
            const installedDisplay = window.matchMedia('(display-mode: standalone)');

            // On Android, show the direct install button only when Chrome (or
            // another Chromium browser) has actually supplied a native prompt.
            // Never send Android users to device settings or an extra guide.
            const updateInstallButton = () => {
                if (! installButton) return;

                if (isStandalone || installedDisplay.matches || installState.installed) {
                    installButton.hidden = true;
                    return;
                }

                const ready = Boolean(installState.prompt || deferredInstallPrompt);
                if (isAndroid) {
                    installButton.hidden = false;
                    installButton.disabled = !ready;
                    installButton.title = ready
                        ? 'تثبيت التطبيق على الشاشة الرئيسية'
                        : 'بانتظار جاهزية التثبيت المباشر من المتصفح';
                    installButton.setAttribute('aria-busy', ready ? 'false' : 'true');
                    installButton.setAttribute('aria-label', ready
                        ? 'تثبيت التطبيق على الشاشة الرئيسية'
                        : 'جاري تجهيز تثبيت التطبيق');
                } else {
                    installButton.hidden = !isIos && !ready;
                    installButton.disabled = false;
                }
            };

            const openHelp = () => {
                if (! helpDialog || ! helpMessage || ! helpTitle) {
                    return;
                }

                if (helpHint) {
                    helpHint.hidden = isSecureInstallContext;
                }

                if (! isSecureInstallContext) {
                    helpTitle.textContent = 'يلزم رابط آمن لتثبيت التطبيق';
                    helpMessage.textContent =
                        'أنت تفتح النظام عبر عنوان شبكة HTTP. المتصفح يمنع تثبيت التطبيق وتسجيل Service Worker في هذه الحالة. افتح النظام عبر HTTPS، أو من localhost على جهاز السيرفر.';
                } else if (isIos) {
                    helpTitle.textContent = 'تثبيت التطبيق على iPhone أو iPad';
                    helpMessage.textContent =
                        'افتح الصفحة في Safari، اضغط زر المشاركة، ثم اختر «إضافة إلى الشاشة الرئيسية».';
                } else if (isAndroid && isSamsungInternet) {
                    helpTitle.textContent = 'تثبيت التطبيق من Samsung Internet';
                    helpMessage.textContent =
                        'افتح قائمة المتصفح واختر «إضافة الصفحة إلى» ثم «الشاشة الرئيسية»، أو استخدم أيقونة الإضافة في شريط العنوان إن ظهرت. إذا لم يتوفر الخيار، جرّب Chrome على جوالك.';
                } else if (isAndroid) {
                    helpTitle.textContent = 'تثبيت التطبيق على Android';
                    helpMessage.textContent =
                        'إذا لم تظهر نافذة التثبيت، افتح قائمة المتصفح واختر «تثبيت التطبيق» أو «إضافة إلى الشاشة الرئيسية». إذا لم يتوفر الخيار، افتح الرابط مباشرة في Chrome على جوالك.';
                } else {
                    helpTitle.textContent = 'تثبيت التطبيق على الكمبيوتر';
                    helpMessage.textContent =
                        'استخدم Chrome أو Edge، ثم اضغط أيقونة التثبيت في شريط العنوان. إذا لم تظهر، تأكد من فتح النظام عبر HTTPS.';
                }

                if (typeof helpDialog.showModal === 'function') {
                    helpDialog.showModal();
                } else {
                    helpDialog.setAttribute('open', 'open');
                }
            };

            updateInstallButton();

            window.addEventListener('dahab:pwa-install-ready', () => {
                deferredInstallPrompt = installState.prompt;
                updateInstallButton();
            });

            window.addEventListener('beforeinstallprompt', event => {
                event.preventDefault();
                installState.prompt = event;
                deferredInstallPrompt = event;
                updateInstallButton();
            });

            installButton?.addEventListener('click', async () => {
                const promptEvent = installState.prompt || deferredInstallPrompt;

                if (!promptEvent) {
                    if (!isAndroid) openHelp();
                    return;
                }

                // prompt() is triggered directly by the tap, without another
                // system/custom dialog and without opening Android settings.
                installState.prompt = null;
                deferredInstallPrompt = null;
                updateInstallButton();

                try {
                    const result = await promptEvent.prompt();
                    const choice = promptEvent.userChoice
                        ? await promptEvent.userChoice
                        : result;

                    if (choice?.outcome === 'accepted') {
                        installState.installed = true;
                        installButton.hidden = true;
                    }
                } catch (error) {
                    console.warn('Native app installation is unavailable:', error);
                }

                // A dismissed prompt cannot be reused. Chrome may dispatch a
                // new beforeinstallprompt event on a later visit.
                updateInstallButton();
            });

            installedDisplay.addEventListener?.('change', updateInstallButton);

            helpClose?.addEventListener('click', () => {
                if (typeof helpDialog?.close === 'function') {
                    helpDialog.close();
                } else {
                    helpDialog?.removeAttribute('open');
                }
            });

            helpDialog?.addEventListener('click', event => {
                if (event.target === helpDialog && typeof helpDialog.close === 'function') {
                    helpDialog.close();
                }
            });

            window.addEventListener('appinstalled', () => {
                installState.installed = true;
                installState.prompt = null;
                deferredInstallPrompt = null;
                updateInstallButton();

                if (helpDialog?.open && typeof helpDialog.close === 'function') {
                    helpDialog.close();
                }
            });

            if ('serviceWorker' in navigator && isSecureInstallContext) {
                window.addEventListener('load', () => {
                    navigator.serviceWorker.register(
                        @json(asset('sw.js'))
                    ).catch(error => {
                        console.error(
                            'Service Worker registration failed:',
                            error
                        );
                    });
                });
            }
        })();
    </script>

    {{-- =========================================================
         تمرير أفقي بالجداول باستخدام عجلة الماوس
         يمنع الحاجة للنزول إلى شريط التمرير السفلي في الجداول العريضة.
    ========================================================= --}}
    <script>
        document.addEventListener('DOMContentLoaded', function () {
            const selector = [
                '.table-wrap',
                '.table-responsive',
                '.ssr-table-wrap'
            ].join(',');

            document.querySelectorAll(selector).forEach(function (scroller) {
                if (scroller.dataset.wheelHorizontalReady === '1') {
                    return;
                }

                scroller.dataset.wheelHorizontalReady = '1';

                scroller.addEventListener(
                    'wheel',
                    function (event) {
                        /*
                         * نفعّل الحركة فقط عندما يوجد Overflow أفقي فعلي.
                         * اللمس/Trackpad الأفقي الطبيعي يبقى كما هو.
                         */
                        const maxScroll = Math.max(
                            0,
                            scroller.scrollWidth - scroller.clientWidth
                        );

                        if (maxScroll < 2) {
                            return;
                        }

                        const verticalDelta = event.deltaY;
                        const horizontalDelta = event.deltaX;

                        if (
                            Math.abs(horizontalDelta)
                            > Math.abs(verticalDelta)
                        ) {
                            return;
                        }

                        const direction =
                            getComputedStyle(scroller).direction === 'rtl'
                                ? -1
                                : 1;

                        const before = scroller.scrollLeft;

                        scroller.scrollLeft +=
                            verticalDelta * direction;

                        const moved =
                            Math.abs(scroller.scrollLeft - before) > 0.5;

                        /*
                         * إذا الجدول تحرك فعلاً، نمنع Scroll الصفحة.
                         * عند الوصول لنهاية الجدول يرجع Scroll الصفحة طبيعي.
                         */
                        if (moved) {
                            event.preventDefault();
                        }
                    },
                    { passive: false }
                );
            });
        });
    </script>

    @stack('scripts')


<!-- TISH-GLOBAL-SEARCH-V2912716 -->

<style>
#tishGlobalSearchTrigger,
#tishGlobalSearchDialog {
    --gs-accent: var(--theme-sidebar-active, #a51840);
    --gs-bg: var(--theme-header-bg, #fff);
    --gs-text: var(--theme-header-text, #302129);
    font-family: inherit;
}

#tishGlobalSearchTrigger {
    display:flex;
    align-items:center;
    justify-content:flex-start;
    gap:10px;
    width:min(340px, 30vw);
    min-height:40px;
    padding:8px 13px;
    margin-inline:12px;
    background:color-mix(in srgb, var(--gs-bg) 95%, var(--gs-text));
    color:var(--gs-text);
    border:1px solid color-mix(in srgb, var(--gs-text) 14%, transparent);
    border-radius:10px;
    cursor:pointer;
    transition:background .18s, border-color .18s;
}

#tishGlobalSearchTrigger:hover {
    border-color:var(--gs-accent);
}

#tishGlobalSearchTrigger svg {
    flex-shrink:0;
    width:19px;
    height:19px;
}

#tishGlobalSearchTrigger .gs-label {
    flex:1;
    text-align:start;
    font-size:13px;
    opacity:.8;
    white-space:nowrap;
}

#tishGlobalSearchTrigger kbd {
    border:1px solid #8884;
    padding:3px 6px;
    border-radius:5px;
    font-size:10px;
    white-space:nowrap;
    direction:ltr;
}

#tishGlobalSearchDialog {
    position:fixed;
    inset:0;
    margin:min(14vh, 110px) auto auto;
    width:min(560px, calc(100vw - 24px));
    max-height:76dvh;
    padding:0;
    border:1px solid #8883;
    border-radius:16px;
    background:var(--gs-bg);
    color:var(--gs-text);
    box-shadow:0 24px 80px #0003;
    overflow:hidden;
    box-sizing:border-box;
}

#tishGlobalSearchDialog[open] {
    display:flex;
    flex-direction:column;
    animation:tishGsEnter .18s ease-out;
}

#tishGlobalSearchDialog::backdrop {
    background:rgba(24,16,20,.35);
    backdrop-filter:blur(3px);
}

@keyframes tishGsEnter {
    from {opacity:0; transform:translateY(-8px) scale(.985)}
    to {opacity:1; transform:none}
}

#tishGlobalSearchDialog .gs-input-row {
    display:flex;
    align-items:center;
    gap:12px;
    padding:18px;
    border-bottom:1px solid #8882;
}

#tishGlobalSearchDialog .gs-input-row svg {
    width:22px;
    height:22px;
    color:var(--gs-accent);
    flex-shrink:0;
}

#tishGlobalSearchInput {
    flex:1;
    width:100%;
    min-width:0;
    padding:5px 0;
    background:transparent;
    color:inherit;
    font:inherit;
    font-size:16px;
    border:0;
    outline:none;
    box-shadow:none;
}

#tishGlobalSearchClose {
    background:transparent;
    color:inherit;
    border:1px solid #8883;
    border-radius:6px;
    padding:5px 9px;
    cursor:pointer;
}

#tishGlobalSearchCaption {
    padding:12px 18px 6px;
    font-size:12px;
    opacity:.7;
}

#tishGlobalSearchResults {
    padding:5px 10px 12px;
    overflow:auto;
    min-height:0;
    overscroll-behavior:contain;
}

#tishGlobalSearchResults .gs-result {
    display:flex;
    align-items:center;
    gap:12px;
    width:100%;
    padding:12px;
    text-decoration:none;
    color:inherit;
    border:1px solid transparent;
    border-radius:9px;
    box-sizing:border-box;
}

#tishGlobalSearchResults .gs-result:hover,
#tishGlobalSearchResults .gs-result.gs-active {
    background:color-mix(in srgb, var(--gs-accent) 10%, var(--gs-bg));
    border-color:color-mix(in srgb, var(--gs-accent) 24%, transparent);
}

#tishGlobalSearchResults .gs-icon {
    width:36px;
    height:36px;
    flex-shrink:0;
    display:grid;
    place-items:center;
    border-radius:9px;
    color:var(--gs-accent);
    background:color-mix(in srgb, var(--gs-accent) 12%, var(--gs-bg));
}

#tishGlobalSearchResults .gs-icon svg {
    width:18px;
    height:18px;
}

#tishGlobalSearchResults .gs-copy {
    display:flex;
    flex:1;
    min-width:0;
    flex-direction:column;
    gap:4px;
}

#tishGlobalSearchResults .gs-name {
    font-size:14px;
    font-weight:700;
    overflow-wrap:anywhere;
}

#tishGlobalSearchResults .gs-group {
    font-size:11px;
    opacity:.7;
}

#tishGlobalSearchResults .gs-arrow {
    font-size:15px;
    opacity:.5;
}

#tishGlobalSearchResults .gs-empty {
    text-align:center;
    padding:30px 15px;
    opacity:.7;
}

#tishGlobalSearchDialog .gs-footer {
    display:flex;
    justify-content:space-between;
    gap:10px;
    padding:12px 18px;
    border-top:1px solid #8882;
    font-size:11px;
    opacity:.8;
}

@media(max-width:767px) {
    #tishGlobalSearchTrigger {
        width:38px;
        min-width:38px;
        min-height:38px;
        padding:8px;
        margin-inline:4px;
        justify-content:center;
    }

    #tishGlobalSearchTrigger .gs-label,
    #tishGlobalSearchTrigger kbd {
        display:none;
    }

    #tishGlobalSearchDialog {
        margin:7vh auto auto;
        max-height:80dvh;
    }
}

@media(prefers-reduced-motion:reduce) {
    #tishGlobalSearchDialog,
    #tishGlobalSearchTrigger {
        animation:none!important;
        transition:none!important;
    }
}
</style>

<script>
(function () {
    'use strict';

    function initGlobalSearch() {
        const topbar = document.querySelector('.dahab-topbar');
        const sidebar = document.querySelector('.dahab-sidebar');

        if (!topbar || !sidebar ||
            document.getElementById('tishGlobalSearchTrigger')) return;

        const searchIcon = '<svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8" stroke-linecap="round"><circle cx="11" cy="11" r="7"/><path d="m16 16 5 5"/></svg>';

        const pageIcon = '<svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.7"><rect x="4" y="4" width="16" height="16" rx="3"/><path d="M8 9h8M8 13h8M8 17h5"/></svg>';

        const trigger = document.createElement('button');
        trigger.id = 'tishGlobalSearchTrigger';
        trigger.type = 'button';
        trigger.setAttribute('aria-label', 'البحث في النظام');
        trigger.setAttribute('aria-haspopup', 'dialog');
        trigger.innerHTML = searchIcon +
            '<span class="gs-label">ابحث في النظام...</span>' +
            '<kbd>Ctrl K</kbd>';

        if (topbar.children.length >= 2) {
            topbar.insertBefore(trigger, topbar.lastElementChild);
        } else {
            topbar.appendChild(trigger);
        }

        const dialog = document.createElement('dialog');
        dialog.id = 'tishGlobalSearchDialog';
        dialog.dir = document.documentElement.dir || 'rtl';
        dialog.setAttribute('aria-label', 'البحث في صفحات النظام');

        dialog.innerHTML =
            '<div class="gs-input-row">' + searchIcon +
            '<input id="tishGlobalSearchInput" type="search" autocomplete="off" placeholder="ابحث عن صفحة أو قسم..." aria-label="البحث في صفحات النظام">' +
            '<button type="button" id="tishGlobalSearchClose" aria-label="إغلاق البحث">ESC</button>' +
            '</div>' +
            '<div id="tishGlobalSearchCaption" aria-live="polite"></div>' +
            '<div id="tishGlobalSearchResults"></div>' +
            '<div class="gs-footer"><span>↑ ↓ للتنقل</span><span>Enter لفتح الصفحة</span><span>ESC للإغلاق</span></div>';

        document.body.appendChild(dialog);

        const input = document.getElementById('tishGlobalSearchInput');
        const results = document.getElementById('tishGlobalSearchResults');
        const caption = document.getElementById('tishGlobalSearchCaption');

        let pages = [];
        let shown = [];
        let selected = 0;

        function normalize(value) {
            return String(value || '')
                .toLowerCase()
                .replace(/[\u064b-\u065f\u0670]/g, '')
                .replace(/[أإآ]/g, 'ا')
                .replace(/ى/g, 'ي')
                .replace(/ة/g, 'ه')
                .replace(/ـ/g, '')
                .replace(/\s+/g, ' ')
                .trim();
        }

        const aliases = [
            [/نقطه البيع|\/pos\b/, 'POS كاشير cashier'],
            [/المطبخ|kitchen|kds/, 'KDS kitchen مطبخ'],
            [/طلبات|orders/, 'orders طلب تشغيل'],
            [/المخزون|inventory|stock/, 'inventory stock مستودع'],
            [/المنتجات|products/, 'products اصناف'],
            [/الفواتير|invoices/, 'invoice فاتوره'],
            [/المنيو|menu/, 'menu قائمه الطعام'],
            [/اعلانات|banners/, 'banner بانر عروض'],
            [/اعدادات|settings/, 'settings ضبط'],
            [/الموظفون|employees/, 'employees staff HR موظف'],
            [/المشتريات|purchases/, 'purchases شراء'],
            [/الموردون|suppliers/, 'suppliers مورد'],
            [/التقارير|reports/, 'reports تقرير'],
            [/المحاسبه|finance|accounting/, 'finance accounting ماليه']
        ];

        function collectPages() {
            const unique = new Map();

            sidebar.querySelectorAll('a[href]').forEach(link => {
                const raw = link.getAttribute('href') || '';

                if (!raw || raw.startsWith('#') ||
                    link.hasAttribute('download') ||
                    link.getAttribute('aria-disabled') === 'true') return;

                let url;

                try {
                    url = new URL(raw, location.origin);
                } catch (_) { return; }

                if (url.origin !== location.origin ||
                    !['http:', 'https:'].includes(url.protocol) ||
                    /\/(logout|delete|destroy)(\/|$)/i.test(url.pathname)) return;

                const name = link.textContent.replace(/\s+/g, ' ').trim();

                if (!name || unique.has(url.href)) return;

                const section = link.closest('.nav-section');
                const heading = section?.querySelector('.nav-section-title');

                const group = heading
                    ? heading.textContent.replace(/\s+/g, ' ').trim()
                    : 'النظام';

                const base = normalize(name + ' ' + group + ' ' + url.pathname);
                const extra = aliases
                    .filter(([pattern]) => pattern.test(base))
                    .map(([, words]) => words)
                    .join(' ');

                unique.set(url.href, {
                    name,
                    group,
                    url: url.href,
                    search: normalize(base + ' ' + extra)
                });
            });

            return Array.from(unique.values());
        }

        const recentKey = 'tish_dashboard_recent_search_v1';

        function recent() {
            try {
                const value = JSON.parse(sessionStorage.getItem(recentKey) || '[]');
                return Array.isArray(value) ? value : [];
            } catch (_) {
                return [];
            }
        }

        function remember(url) {
            try {
                const list = [url, ...recent().filter(x => x !== url)].slice(0, 8);
                sessionStorage.setItem(recentKey, JSON.stringify(list));
            } catch (_) {}
        }

        function highlight(index) {
            if (!shown.length) return;

            selected = (index + shown.length) % shown.length;

            results.querySelectorAll('.gs-result').forEach((el, i) => {
                el.classList.toggle('gs-active', i === selected);
            });

            results.children[selected]?.scrollIntoView({block:'nearest'});
        }

        function render() {
            const q = normalize(input.value);
            const words = q.split(' ').filter(Boolean);

            if (q) {
                shown = pages
                    .filter(page => words.every(word => page.search.includes(word)))
                    .sort((a,b) => {
                        const rank = p =>
                            normalize(p.name) === q ? 0 :
                            normalize(p.name).startsWith(q) ? 1 :
                            normalize(p.name).includes(q) ? 2 : 3;
                        return rank(a) - rank(b);
                    })
                    .slice(0, 12);

                caption.textContent = 'نتائج البحث';
            } else {
                const saved = recent()
                    .map(url => pages.find(page => page.url === url))
                    .filter(Boolean);

                shown = saved.length ? saved : pages.slice(0, 8);
                caption.textContent = saved.length ? 'آخر الصفحات' : 'الوصول السريع';
            }

            selected = 0;
            results.replaceChildren();

            if (!shown.length) {
                const empty = document.createElement('div');
                empty.className = 'gs-empty';
                empty.textContent = 'لا توجد صفحات مطابقة لبحثك';
                results.appendChild(empty);
                return;
            }

            shown.forEach((page, i) => {
                const anchor = document.createElement('a');

                anchor.className = 'gs-result' + (i === 0 ? ' gs-active' : '');
                anchor.href = page.url;
                anchor.innerHTML =
                    '<span class="gs-icon">' + pageIcon + '</span>' +
                    '<span class="gs-copy"><span class="gs-name"></span><span class="gs-group"></span></span>' +
                    '<span class="gs-arrow" aria-hidden="true">↖</span>';

                anchor.querySelector('.gs-name').textContent = page.name;
                anchor.querySelector('.gs-group').textContent = page.group;

                anchor.addEventListener('click', () => remember(page.url));

                results.appendChild(anchor);
            });
        }

        function openSearch() {
            if (dialog.open) return;
            pages = collectPages();
            input.value = '';
            render();
            dialog.showModal();
            input.focus();
        }

        trigger.addEventListener('click', openSearch);

        document.getElementById('tishGlobalSearchClose')
            .addEventListener('click', () => dialog.close());

        input.addEventListener('input', render);

        dialog.addEventListener('click', event => {
            if (event.target === dialog) dialog.close();
        });

        dialog.addEventListener('close', () => trigger.focus());

        input.addEventListener('keydown', event => {
            if (event.key === 'ArrowDown') {
                event.preventDefault();
                highlight(selected + 1);
            } else if (event.key === 'ArrowUp') {
                event.preventDefault();
                highlight(selected - 1);
            } else if (event.key === 'Enter' && shown[selected]) {
                event.preventDefault();
                remember(shown[selected].url);
                location.assign(shown[selected].url);
            }
        });

        document.addEventListener('keydown', event => {
            if ((event.ctrlKey || event.metaKey) &&
                event.key.toLowerCase() === 'k') {
                event.preventDefault();
                openSearch();
            }
        });

        console.info('TISH GLOBAL SEARCH V29.12.7.16 ACTIVE');
    }

    if (document.readyState === 'loading') {
        document.addEventListener('DOMContentLoaded', initGlobalSearch);
    } else {
        initGlobalSearch();
    }
})();
</script>


<style>
#flashContainer.flash-container{position:fixed;top:16px;left:16px;right:auto;max-width:min(460px,calc(100vw - 32px));z-index:9999;display:flex;flex-direction:column;gap:8px;}
#flashContainer .toast{max-width:100%;box-sizing:border-box;word-break:break-word;}
</style>
</body>

</html>
