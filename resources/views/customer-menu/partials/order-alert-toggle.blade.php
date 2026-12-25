{{-- Shared device opt-in for future orders. Tracking keeps its order-specific control. --}}
@include('customer-menu.partials.css', ['bundle' => 'order-alert'])
@include('customer-menu.partials.js', ['script' => 'view-order-alert', 'pageKey' => 'orderAlert', 'pageData' => [
    'keyUrl' => route('customer-menu.push.public-key'),
]])
