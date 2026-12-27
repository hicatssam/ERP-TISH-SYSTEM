<!doctype html>
<html lang="{{ \App\Support\CustomerMenuLanguage::current() }}" dir="{{ \App\Support\CustomerMenuLanguage::direction() }}">
<head>
<meta charset="utf-8">
<meta name="viewport" content="width=device-width,initial-scale=1,viewport-fit=cover">
<meta name="csrf-token" content="{{ csrf_token() }}">
@php
    $brandLogo = $branding['logo'] ?? $branding['logo_small'] ?? $branding['favicon'] ?? null;
    $brandName = $branding['name'] ?? 'طلباتك';
@endphp
<title>{{ \App\Support\CustomerMenuLanguage::isEnglish() ? 'My orders' : 'طلباتي' }} — {{ $brandName }}</title>
@if(!empty($branding['favicon']))<link rel="icon" href="{{ $branding['favicon'] }}">@endif
@include('customer-menu.partials.styles')
@include('customer-menu.partials.css', ['bundle' => 'my-orders'])
{{-- Styles of the parts below: here, so the page does not change its look while it opens. --}}
@include('customer-menu.partials.css', ['bundle' => 'bottom-nav'])
@include('customer-menu.partials.css', ['bundle' => 'support'])
</head>
<body class="cm-my-orders tish-paper">
@include('customer-menu.partials.season')
<header class="topbar cm-unified-header-outer"><div class="wrap">
@include('customer-menu.partials.unified-header', ['backUrl' => route('customer-menu.show',$location->code)])
</div></header>
<main class="wrap">
<div class="titleRow"><h1>طلباتي<span class="tish-orders-spark" aria-hidden="true"></span></h1></div>
<section id="orders" class="orders" aria-live="polite"></section>
</main>
@include('customer-menu.partials.bottom-nav', ['activeNav' => 'orders'])
@include('customer-menu.partials.nav-badge-sync')
@include('customer-menu.partials.js', ['script' => 'view-my-orders', 'pageKey' => 'myOrders', 'pageData' => [
    'location' => $location->code,
    'cartUrl' => route('customer-menu.cart',$location->code),
    'menuUrl' => route('customer-menu.show',$location->code),
]])

@include('customer-menu.partials.track-paper-support', ['tishSupportPlacement' => 'floating'])
</body></html>
