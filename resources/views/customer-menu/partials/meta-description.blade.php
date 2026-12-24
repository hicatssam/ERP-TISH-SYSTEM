{{-- One short description per language for search results and shared links. --}}
@php
    $metaEnglish = \App\Support\CustomerMenuLanguage::isEnglish();
    $metaBrand = $branding['name'] ?? config('app.name');
    $metaText = trim(preg_replace('/\s+/u', ' ', strip_tags((string) ($description ?? ''))));
    if ($metaText === '') {
        $metaText = $metaEnglish
            ? "Browse the {$metaBrand} menu, choose your add-ons and order online for pickup, delivery or your table."
            : "تصفّح منيو {$metaBrand} واختر إضافاتك واطلب مباشرة: استلام أو توصيل أو على الطاولة.";
    }
@endphp
<meta name="description" content="{{ \Illuminate\Support\Str::limit($metaText, 155) }}">
