<?php
$tc69Ids = collect($menuItems ?? [])->map(fn($item) => (int) data_get($item,'product_id',data_get($item,'id')))->filter()->unique()->values();
$tc69Ingredients = \App\Models\Product::query()->whereIn('id',$tc69Ids)->pluck(\App\Support\CustomerMenuLanguage::isEnglish()?'ingredients_en':'ingredients_ar','id');
?>
<script type="application/json" id="tc69Data">{!! json_encode($tc69Ingredients, JSON_HEX_TAG|JSON_HEX_AMP|JSON_HEX_APOS|JSON_HEX_QUOT|JSON_INVALID_UTF8_SUBSTITUTE) !!}</script>
