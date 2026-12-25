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
<script>
(function () {
    const bar = document.getElementById('tishCatBar');
    const categories = document.getElementById('categories');
    if (!bar || !categories) return;
    const track = bar.firstElementChild;
    const buttons = Array.from(bar.querySelectorAll('[data-bar-cat]'));

    function sync() {
        const current = categories.querySelector('[data-cat].active')?.dataset.cat || 'all';
        buttons.forEach(function (button) {
            const active = button.dataset.barCat === current;
            if (button.getAttribute('aria-pressed') === String(active)) return;
            button.setAttribute('aria-pressed', String(active));
            // Move the strip itself only; scrollIntoView could move the page.
            if (active) track.scrollBy({ left: button.getBoundingClientRect().left + button.offsetWidth / 2 - innerWidth / 2 });
        });
    }

    bar.addEventListener('click', function (event) {
        const button = event.target.closest('[data-bar-cat]');
        if (!button) return;
        Array.from(categories.querySelectorAll('[data-cat]'))
            .find(item => item.dataset.cat === button.dataset.barCat)?.click();
        sync();
        document.getElementById('productGrid')?.scrollIntoView({ block: 'start' });
    });

    new MutationObserver(sync).observe(categories, { subtree: true, attributes: true, attributeFilter: ['class'] });
    new IntersectionObserver(function ([entry]) {
        const show = !entry.isIntersecting && entry.boundingClientRect.bottom <= 0;
        bar.classList.toggle('is-visible', show);
        bar.inert = !show;
        if (show) sync();
    }).observe(categories);
    sync();
})();
</script>
