{{-- Minified script; sources are in public/assets/js/customer-menu. The values that
     only the server knows are passed as 'pageData' and read as window.TishMenuData.<pageKey>. --}}
@isset($pageData)
<script>(window.TishMenuData = window.TishMenuData || {}).{{ $pageKey }} = @json($pageData);</script>
@endisset
<script src="{{ \App\Support\CustomerMenuScripts::url($script) }}"></script>
