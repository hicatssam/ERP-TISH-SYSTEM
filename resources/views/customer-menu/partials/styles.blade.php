{{--
    Shared stylesheet for every public customer-menu page — light, card-based
    layout (pill category filters, rounded product cards, flat bottom nav).

    Every color comes from $theme (admin → Customer menu branding settings),
    never hard-coded, so switching the brand's primary/accent color updates
    every one of these pages instantly.
--}}
{{-- Only the values that the settings decide stay in the page. Every rule is in
     a stylesheet that the phone keeps between pages. --}}
<style>
:root{
 --cm-font:{{ $theme['font_family'] ?? 'Tajawal' }};
 --primary:{{ $theme['primary'] ?? '#C40035' }};
 --accent:{{ $theme['accent'] ?? '#FFCF25' }};
 --bg:{{ $theme['background'] ?? '#F7F2E8' }};
 --surface:{{ $theme['surface'] ?? '#FFFFFF' }};
 --text:{{ $theme['text'] ?? '#17130F' }};
 --muted:{{ $theme['muted'] ?? '#8A8177' }};
 --radius:{{ $theme['radius'] ?? 22 }}px;
 --line:{{ $theme['border'] ?? 'color-mix(in srgb, var(--text) 9%, transparent)' }};
 --shadow:0 14px 34px color-mix(in srgb, var(--text) 8%, transparent);
 --safe-bottom:env(safe-area-inset-bottom,0px);
 --on-primary:{{ $theme['on_primary'] ?? '#FFFFFF' }};
}
body.tish-paper{
 --tish-card-on-primary:{{ $theme['on_primary'] ?? '#FFFFFF' }};
 --tish-card-ink:{{ $theme['text'] ?? '#352014' }};
 --tish-card-muted:{{ $theme['muted'] ?? '#9B8068' }};
 --tish-card-paper:{{ $theme['surface'] ?? '#F5E4CD' }};
}
</style>
@include('customer-menu.partials.css', ['bundle' => 'base'])

<script src="{{ asset('assets/js/customer-menu/i18n.js') }}?v=20261229c"></script>

{{-- Shared skin, controls, navigation, header and fonts, in this order. --}}
<script src="{{ asset('assets/js/customer-menu/tish-paper-controls-v12.js') }}?v=14" defer></script>
<script src="{{ asset('assets/js/customer-menu/tish-visuals.js') }}?v=3" defer></script>

@include('customer-menu.partials.order-alert-toggle')

@include('customer-menu.partials.css', ['bundle' => 'base-2'])

{{-- A holiday look, only between its two dates; it sits last and changes nothing when it is absent. --}}
@if(\App\Support\MenuSeason::current(request()))
@include('customer-menu.partials.css', ['bundle' => 'season'])
@endif
