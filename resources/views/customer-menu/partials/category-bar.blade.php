{{-- Slim category bar: appears once the round categories scroll away, so the
     visitor can switch category anywhere in the list. It presses the matching
     round button; filtering stays in one place. --}}
<nav class="tish-cat-bar" id="tishCatBar" aria-label="{{ \App\Support\CustomerMenuLanguage::isEnglish() ? 'Categories' : 'التصنيفات' }}" inert>
 <div class="tish-cat-bar-track">
  <button type="button" data-bar-cat="all">{{ \App\Support\CustomerMenuLanguage::isEnglish() ? 'All' : 'الكل' }}</button>
  @foreach($barCategories as $category)
  <button type="button" data-bar-cat="{{ $category['id'] }}">{{ $category['name'] }}</button>
  @endforeach
 </div>
</nav>
@include('customer-menu.partials.css', ['bundle' => 'category-bar'])
@include('customer-menu.partials.js', ['script' => 'view-category-bar'])
