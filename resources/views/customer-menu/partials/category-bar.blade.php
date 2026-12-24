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
<style>
.tish-cat-bar{position:fixed;z-index:60;inset-block-start:0;inset-inline:0;padding:calc(6px + env(safe-area-inset-top,0px)) 0 6px;background:#f5e9d6;box-shadow:0 3px 12px #43201433;transform:translateY(-110%);visibility:hidden;transition:transform .2s ease,visibility 0s .2s}
.tish-cat-bar.is-visible{transform:none;visibility:visible;transition:transform .2s ease}
.tish-cat-bar-track{display:flex;gap:7px;max-width:1120px;margin-inline:auto;padding-inline:12px;overflow-x:auto;overscroll-behavior-x:contain;scrollbar-width:none}
.tish-cat-bar-track::-webkit-scrollbar{display:none}
.tish-cat-bar button{flex:none;min-height:40px;padding:6px 15px;border:1px solid #cfb18d;border-radius:999px;background:#fff8ec;color:#2c221a;font-weight:700;font-size:14px;line-height:1.3;white-space:nowrap;cursor:pointer}
.tish-cat-bar button[aria-pressed="true"]{background:#a91f17;border-color:#a91f17;color:#fff8ed}
.tish-cat-bar button:focus-visible{outline:2px solid #a91f17;outline-offset:2px}
html body #productGrid,html body #menuCatalog{scroll-margin-top:calc(70px + env(safe-area-inset-top,0px))}
@media(prefers-reduced-motion:reduce){.tish-cat-bar,.tish-cat-bar.is-visible{transition:none}}
</style>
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
