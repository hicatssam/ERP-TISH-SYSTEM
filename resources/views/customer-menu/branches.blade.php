<!doctype html>
<html lang="{{ \App\Support\CustomerMenuLanguage::current() }}" dir="{{ \App\Support\CustomerMenuLanguage::direction() }}">
<head>
<meta charset="utf-8">
<meta name="viewport" content="width=device-width,initial-scale=1,viewport-fit=cover">
<title>{{ \App\Support\CustomerMenuLanguage::isEnglish() ? 'Choose your branch' : 'اختر فرعك' }} - {{ $branding['name'] ?? config('app.name') }}</title>
@include('customer-menu.partials.meta-description')
@include('customer-menu.partials.styles')
@include('customer-menu.partials.pwa-head')
@include('customer-menu.partials.css', ['bundle' => 'branches'])
{{-- Styles of the parts below: here, so the page does not change its look while it opens. --}}
@include('customer-menu.partials.css', ['bundle' => 'install'])
@include('customer-menu.partials.css', ['bundle' => 'support'])
</head>
<body>
<main class="branch-welcome">
    <div class="branch-brand">
        <img src="{{ asset('assets/tish-paper/brand/logo-disc.webp') }}" alt="">
        <span>{{ $branding['name'] }}</span>
    </div>
    <h1>من أي فرع بدك تطلب؟</h1>
    <p>اختر الفرع المناسب إلك، وبعدها تصفّح المنيو وابدأ طلبك.</p>
    @if($branches->isNotEmpty())
        <input type="search" class="branch-search" data-branch-search placeholder="ابحث عن فرع أو منطقة" aria-label="ابحث عن فرع أو منطقة">
        <div class="branch-grid">
        @foreach($branches as $branch)
            <a class="branch-choice" data-choose-branch data-branch-code="{{ $branch->code }}"
               href="{{ route('customer-menu.show', ['location' => $branch->code, 'branch_selected' => 1]) }}">
                <i class="fa-solid fa-location-dot" aria-hidden="true"></i>
                <span><strong>{{ $branch->name }}</strong>@if($branch->address)<small>{{ $branch->address }}</small>@endif</span>
                <i class="fa-solid fa-arrow-left arrow" aria-hidden="true"></i>
            </a>
        @endforeach
        </div>
        <p class="branch-empty" data-branch-search-empty hidden>لا يوجد فرع مطابق للبحث.</p>
    @else
        <p class="branch-empty">لا توجد فروع متاحة حاليًا. حاول مجدداً لاحقًا.</p>
    @endif
</main>
@include('customer-menu.partials.pwa-install')
<script src="{{ asset('assets/js/customer-menu/branch-picker.js') }}?v=1"></script>

@include('customer-menu.partials.track-paper-support', ['tishSupportPlacement' => 'branches'])
</body>
</html>
