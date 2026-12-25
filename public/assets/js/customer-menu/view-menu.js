const CM = window.CustomerMenu;
const PRODUCT_URL_BASE = window.TishMenuData.menu.productUrl;
const popularSet = new Set(Array.from(window.TishMenuData.menu.popular).map(String));
function productUrl(id) { 
    return window.TishMenuNavigation.productLink(
        PRODUCT_URL_BASE.replace('__ID__', encodeURIComponent(id))
    );
 }

const activeMeal = window.TishMenuData.menu.meal;
let activeCat = window.TishMenuData.menu.category;
let priceRange = 'all';
let sortMode = 'default';

const nav = window.TishMenuNavigation;
const savedNav = nav.saved || {};

activeCat = String(savedNav.category || activeCat || 'all');

if (!Array.from(document.querySelectorAll('[data-cat]'))
    .some(b => b.dataset.cat === activeCat)) {
    activeCat = 'all';
}

priceRange = savedNav.priceRange || priceRange;
sortMode = savedNav.sortMode || sortMode;

document.querySelectorAll('[data-cat]').forEach(b => {
    b.classList.toggle('active', b.dataset.cat === activeCat);
});

document.querySelectorAll('[data-price]').forEach(b => {
    b.classList.toggle('active', b.dataset.price === priceRange);
});

document.querySelectorAll('[data-sort]').forEach(b => {
    b.classList.toggle('active', b.dataset.sort === sortMode);
});

const savedSearch = document.getElementById('searchInput');

if (savedSearch && savedNav.search !== undefined) {
    savedSearch.value = savedNav.search;
}

window.addEventListener('pagehide', () => nav.save({
    category: activeCat,
    search: savedSearch?.value || '',
    priceRange,
    sortMode
}));

nav.restoreScroll();


function renderCard(p) {
    return window.TishProductCircleCard.render(p, {
        productUrl: productUrl,
        isPopular: popularSet.has(String(p.id)),
    });
}

function priceMatches(price) {
    if (priceRange === 'all') return true;
    const [min, max] = priceRange.split('-').map(Number);
    return price >= min && price <= max;
}

function revealMenuCards() {
    window.TishPaperMotion?.observe(document.getElementById('productGrid'));
}


    document.addEventListener(
        'tish:availability-changed',
        () => renderProducts()
    );

    // TISH-MEAL-CATALOG-V2874
function tishMealHasCategory(cat) {
    if (!activeMeal || String(cat) === 'all') return true;
    return CM.PRODUCTS.some(p => p.mealPeriod === activeMeal &&
        String(p.category) === String(cat));
}
function renderProducts() {
    // A stale category from a different meal must not hide every meal item.
    if (activeMeal && !tishMealHasCategory(activeCat)) {
        activeCat = 'all';
        document.querySelectorAll('#categories [data-cat]').forEach(btn =>
            btn.classList.toggle('active', btn.dataset.cat === 'all'));
    }
    let rows = CM.sortByState(window.TishMenuSearch.filter(CM.PRODUCTS.filter(p =>
        (!activeMeal || p.mealPeriod === activeMeal) &&
        (activeCat === 'all' || p.category === String(activeCat)) &&
        priceMatches(Number(p.price))
    ), document.getElementById('searchInput').value));

    if (sortMode === 'price_asc') rows = rows.slice().sort((a, b) => a.price - b.price);
    if (sortMode === 'price_desc') rows = rows.slice().sort((a, b) => b.price - a.price);

    // Fries and drinks belong to no meal: offer them under the lunch meals.
    let sides = activeMeal === 'lunch' && activeCat === 'all'
        ? window.TishMenuSearch.filter(CM.PRODUCTS.filter(p => !p.mealPeriod && p.available && priceMatches(Number(p.price))),
            document.getElementById('searchInput').value)
        : [];
    if (sortMode === 'price_asc') sides = sides.slice().sort((a, b) => a.price - b.price);
    if (sortMode === 'price_desc') sides = sides.slice().sort((a, b) => b.price - a.price);

    document.getElementById('resultCount').textContent = window.CustomerMenuI18n.itemCount(rows.length + sides.length);
    document.getElementById('productGrid').innerHTML = rows.length || sides.length
        ? rows.map(renderCard).join('') + (sides.length ? '<h3 class="tish-goes-with">يناسب وجبتك</h3>' + sides.map(renderCard).join('') : '')
        : `<div class="empty tish-empty-search"><p>${activeMeal && !CM.PRODUCTS.some(p => p.mealPeriod === activeMeal) ? 'لا توجد أصناف منشورة لهذه الوجبة.' : 'لا توجد أصناف مطابقة للتصفية الحالية.'}</p><button type="button" data-clear-search>امسح البحث واعرض كل الأصناف</button></div>`;

    document.getElementById('openFilters').classList.toggle('has-filters', priceRange !== 'all' || sortMode !== 'default');
    revealMenuCards();
}

function showEverything() {
    if (activeMeal) {
        const url = new URL(location.href);
        url.search = '';
        url.hash = '';
        location.assign(url.href);
        return;
    }
    document.getElementById('searchInput').value = '';
    activeCat = 'all';
    document.querySelectorAll('#categories [data-cat]').forEach(btn =>
        btn.classList.toggle('active', btn.dataset.cat === 'all'));
    document.getElementById('resetFilters').click();
}

document.addEventListener('click', e => {
    if (e.target.closest('[data-clear-search]')) { showEverything(); return; }
    const fav = e.target.closest('[data-fav]');
    if (fav) {
        e.preventDefault(); e.stopPropagation();
        CM.toggleFavorite(fav.dataset.fav);
        window.TishPaperMotion?.syncFavorites(fav.dataset.fav, CM.isFavorite(fav.dataset.fav));
        return;
    }

    const add = e.target.closest('[data-add]');
    if (add) {
        e.preventDefault(); e.stopPropagation();
        const p = CM.product(add.dataset.add);
        if (!p || add.disabled) return;
        if (CM.mealUnavailable(p)) { CM.mealToast(p); return; }
        if (!p.available) return;
        window.TishProductCircleCard.addFromButton(add, p, productUrl(p.id));
        return;
    }
});

document.getElementById('categories').addEventListener('click', e => {
    const btn = e.target.closest('[data-cat]');
    if (!btn) return;
    // A category outside the meal scope is a request for the normal catalogue.
    // Reload the server's unrestricted list instead of guessing missing products.
    if (activeMeal && !tishMealHasCategory(btn.dataset.cat)) {
        const url = new URL(location.href);
        url.searchParams.delete('meal');
        url.searchParams.delete('search');
        url.searchParams.delete('q');
        url.searchParams.set('category', btn.dataset.cat);
        url.hash = 'categories';
        location.assign(url.href);
        return;
    }
    activeCat = btn.dataset.cat;
    document.querySelectorAll('.cat').forEach(x => x.classList.toggle('active', x === btn));
    renderProducts();
});

document.getElementById('searchInput').addEventListener('input', renderProducts);

// filter sheet
const filterOverlay = document.getElementById('filterOverlay');
document.getElementById('openFilters').addEventListener('click', () => filterOverlay.classList.add('open'));
document.getElementById('closeFilters').addEventListener('click', () => filterOverlay.classList.remove('open'));
document.getElementById('applyFilters').addEventListener('click', () => { filterOverlay.classList.remove('open'); renderProducts(); });
filterOverlay.addEventListener('click', e => { if (e.target === filterOverlay) filterOverlay.classList.remove('open'); });

document.getElementById('priceChips').addEventListener('click', e => {
    const chip = e.target.closest('[data-price]'); if (!chip) return;
    priceRange = chip.dataset.price;
    document.querySelectorAll('#priceChips .chip').forEach(c => c.classList.toggle('active', c === chip));
});
document.getElementById('sortChips').addEventListener('click', e => {
    const chip = e.target.closest('[data-sort]'); if (!chip) return;
    sortMode = chip.dataset.sort;
    document.querySelectorAll('#sortChips .chip').forEach(c => c.classList.toggle('active', c === chip));
});
document.getElementById('resetFilters').addEventListener('click', () => {
    priceRange = 'all'; sortMode = 'default';
    document.querySelectorAll('#priceChips .chip').forEach(c => c.classList.toggle('active', c.dataset.price === 'all'));
    document.querySelectorAll('#sortChips .chip').forEach(c => c.classList.toggle('active', c.dataset.sort === 'default'));
    renderProducts();
});

renderProducts();
