const CM = window.CustomerMenu;
const PRODUCT_URL_BASE = window.TishMenuData.favorites.productUrl;
const PRODUCTS_URL = window.TishMenuData.favorites.productsUrl;

const items = document.getElementById('favoritesItems');
const feedback = document.getElementById('favoritesFeedback');
const english = window.TishMenuData.favorites.english;
const copy = english
    ? {add:'Add to cart', options:'Choose options', remove:'Remove from favorites', unavailable:'Unavailable', empty:'No favorites yet', browse:'Browse the menu', added:'Added to cart', removed:'Removed from favorites'}
    : {add:'إضافة للسلة', options:'اختر التفاصيل', remove:'إزالة من المفضلة', unavailable:'غير متوفر حالياً', empty:'لا توجد أصناف في المفضلة بعد', browse:'تصفّح المنيو', added:'تمت الإضافة للسلة', removed:'تمت الإزالة من المفضلة'};


    document.addEventListener(
        'tish:availability-changed',
        () => renderFavorites()
    );

    function renderFavorites() {
    const rows = CM.favorites().map(id => CM.product(id)).filter(Boolean);
    items.innerHTML = rows.length
        ? 
rows.map(product =>
    window.TishProductCircleCard.render(product,{
        productUrl: id => PRODUCT_URL_BASE.replace(
            '__ID__',encodeURIComponent(id)
        )
    })
).join('')

        : `<div class="favorite-empty"><i class="fa-regular fa-heart" aria-hidden="true"></i><h2>${copy.empty}</h2><a class="favorite-action" href="${CM.esc(PRODUCTS_URL)}">${copy.browse}</a></div>`;
}

items.addEventListener('click', event => {
    const favorite = event.target.closest('button[data-fav]');
    if (favorite) {
        const index = Array.from(items.querySelectorAll('button[data-fav]')).indexOf(favorite);
        CM.toggleFavorite(favorite.dataset.fav);
        renderFavorites();
        const remaining = items.querySelectorAll('button[data-fav]');
        const next = remaining[Math.min(index, remaining.length - 1)] || items.querySelector('.favorite-action');
        next?.focus({preventScroll:true});
        feedback.textContent = copy.removed;
        return;
    }

    const add = event.target.closest('button[data-add]');
    
if (add) {
    const product = CM.product(add.dataset.add);
    if (!product || !product.available) return;

    const url = PRODUCT_URL_BASE.replace(
        '__ID__',encodeURIComponent(product.id)
    );

    if(product.requiresChoices || product.isVariantProduct) {
        window.location.href = url;
        return;
    }

    if (!window.TishProductCircleCard.addFromButton(
        add,product,url
    )) return;

        feedback.textContent = copy.added;
        if (!window.matchMedia('(prefers-reduced-motion: reduce)').matches) {
            add.animate?.([{scale:'1'}, {scale:'.95'}, {scale:'1.04'}, {scale:'1'}], {duration:280});
        }
    }
});

renderFavorites();
