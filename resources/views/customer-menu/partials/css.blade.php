{{-- Merged stylesheet; sources are listed in resources/css/customer-menu-bundles.json. --}}
@foreach(\App\Support\CustomerMenuCss::urls($bundle) as $stylesheet)
<link rel="stylesheet" href="{{ $stylesheet }}">
@endforeach
