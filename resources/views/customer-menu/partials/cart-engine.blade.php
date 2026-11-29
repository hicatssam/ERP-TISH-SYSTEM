{{--
    Shared cart + favorites engine.

    There is no customer login on the public menu, so the cart and the
    favorites list both live in the browser's localStorage, keyed by this
    branch's code. Every page (menu, products, product, cart, checkout,
    favorites) includes this partial so they all read/write the *same*
    storage keys and never drift out of sync with each other.

    Cart lines are keyed by product + variant + modifier combination (not
    just product id), so "small cake" and "large cake", or "cake with extra
    chocolate" vs "cake plain", are kept as separate, correctly-priced
    lines instead of being merged together.
--}}
<script>
window.CustomerMenu = (function () {
    const RAW_PRODUCTS = @json($menuItems ?? []);
    const mealEnglish = @json(\App\Support\CustomerMenuLanguage::isEnglish());
    let mealStatus = {{ \Illuminate\Support\Js::from(app(\App\Services\Restaurant\MealScheduleService::class)->publicStatus((int) $location->id)) }};
    let mealStatusClock = performance.now();
    const mealStatusUrl = {{ \Illuminate\Support\Js::from(route('customer-menu.meal-schedules', $location->code, false)) }};
    let mealRefreshRunning = false;
    const mealNow = () => Number(mealStatus.server_ms) + performance.now() - mealStatusClock;
    async function refreshMealWindows() {
        if (mealRefreshRunning) return;
        mealRefreshRunning = true;
        try {
            const response = await fetch(mealStatusUrl, {cache:'no-store',headers:{Accept:'application/json'}});
            if (!response.ok) return;
            const next = await response.json();
            if (!next.windows || !Number.isFinite(Number(next.server_ms))) return;
            mealStatus = next;
            mealStatusClock = performance.now();
        } catch (_) {} finally { mealRefreshRunning = false; }
    }
    const PRODUCTS = (Array.isArray(RAW_PRODUCTS) ? RAW_PRODUCTS : Object.values(RAW_PRODUCTS || {})).map(x => ({
        id: x.product_id ?? x.id ?? null,
        menu_item_id: x.menu_item_id ?? null,
        name: x.name ?? '',
        description: x.description ?? '',
        image: x.image ?? '',
        cutoutImage: x.cutout_image ?? '',
        category: String(x.category_id ?? x.category?.id ?? 'uncategorized'),
        category_name: x.category ?? '',
        price: Number(x.price ?? 0),
        prepTimeMinutes: x.prep_time_minutes ?? null,
        available: x.available !== false && x.available !== 0 && x.available !== '0',
        mealPeriod: x.meal_period || null,
        mealClosed: !!x.meal_closed,
        mealEndsMs: Number(x.meal_ends_ms || 0),
        mealServerMs: Number(x.meal_server_ms || 0),
        isVariantProduct: !!x.is_variant_product,
        variants: Array.isArray(x.variants) ? x.variants : [],
        modifierGroups: Array.isArray(x.modifier_groups) ? x.modifier_groups : [],
        requiresChoices: !!x.requires_choices,
    })).filter(x => x.id !== null);

    const LOCATION_CODE = @json($location->code);
    const CART_KEY = 'dahab_cart_' + LOCATION_CODE;
    const FAV_KEY = 'dahab_favorites_' + LOCATION_CODE;
    const ORDERS_KEY = 'customer_menu_orders';
    const REQUEST_KEY = 'dahab_checkout_request_' + LOCATION_CODE;
    const TABLE_KEY = 'dahab_menu_table_' + LOCATION_CODE;
    const INITIAL_TABLE = @json($selectedTable ?? null);
    try {
        if (INITIAL_TABLE?.id) sessionStorage.setItem(TABLE_KEY, JSON.stringify(INITIAL_TABLE));
    } catch (e) {}

    function selectedTable() {
        try { return JSON.parse(sessionStorage.getItem(TABLE_KEY) || 'null'); } catch (e) { return null; }
    }

    function safeObject(key) {
        try {
            const value = JSON.parse(localStorage.getItem(key) || '{}');
            return value && typeof value === 'object' && !Array.isArray(value) ? value : {};
        } catch (e) { return {}; }
    }

    function safeArray(key) {
        try {
            const value = JSON.parse(localStorage.getItem(key) || '[]');
            return Array.isArray(value) ? value : [];
        } catch (e) { return []; }
    }

    /**
     * Older menu versions stored only product_id/qty (and sometimes used the
     * product id itself as the row key). Rebuild every saved row from the live
     * branch catalog so missing names/prices can never crash checkout or show
     * a misleading 0.00 total. Unknown/deactivated products are discarded.
     */
    function mealState(p) {
        if (!p?.mealPeriod) return 'open';
        const w = mealStatus.windows[p.mealPeriod];
        if (!w?.enabled) return 'disabled';
        const t = mealNow();
        return t < w.starts_ms ? 'upcoming' : t < w.ends_ms ? 'open' : 'ended';
    }
    function mealUnavailable(p) { return mealState(p) !== 'open'; }
    function mealLabel(p) {
        const state = mealState(p);
        return state === 'upcoming' ? (mealEnglish ? 'Coming soon' : 'قريبًا')
            : state === 'ended' ? (mealEnglish ? 'Closed for today' : 'انتهى موعد اليوم')
            : state === 'disabled' ? (mealEnglish ? 'Unavailable' : 'غير متاح حاليًا')
            : (mealEnglish ? 'Available now' : 'متاح الآن');
    }
    function mealMessage(p) {
        const state = mealState(p), w = mealStatus.windows[p?.mealPeriod];
        const meal = p?.mealPeriod === 'breakfast' ? (mealEnglish ? 'Breakfast' : 'الفطور') : (mealEnglish ? 'Lunch' : 'الغداء');
        if (state === 'disabled' || !w) return mealEnglish ? meal + ' is currently unavailable.' : meal + ' غير متاح حاليًا.';
        const target = state === 'upcoming' ? w.starts_ms : w.next_start_ms;
        // An open snapshot has today's start as next_start_ms; refresh at closing
        // rather than guessing the next local calendar day across a DST change.
        if (state === 'ended' && target <= mealNow()) {
            refreshMealWindows();
            return mealEnglish ? meal + ' has ended for today. Next service starts at ' + w.start + '.' : 'انتهى وقت ' + meal + ' اليوم. الموعد القادم الساعة ' + w.start + '.';
        }
        const seconds = Math.max(0, Math.ceil((target-mealNow())/1000));
        const hours = Math.floor(seconds/3600), minutes = Math.floor(seconds%3600/60), remainder = seconds%60;
        const duration = mealEnglish ? [hours && hours+'h',minutes && minutes+'m',remainder+'s'].filter(Boolean).join(' ') : [hours && hours+' ساعة',minutes && minutes+' دقيقة',remainder+' ثانية'].filter(Boolean).join(' و');
        return state === 'upcoming'
            ? (mealEnglish ? meal+' starts in '+duration+' ('+w.start+').' : 'يبدأ '+meal+' بعد '+duration+' • الساعة '+w.start)
            : (mealEnglish ? meal+' has ended. Next service in '+duration+' ('+w.start+').' : 'انتهى وقت '+meal+' اليوم. يبدأ مجددًا بعد '+duration+' • الساعة '+w.start);
    }
    function mealToast(p) { toast(mealMessage(p), 5000); }
    if (PRODUCTS.some(p => p.mealPeriod)) {
        setInterval(refreshMealWindows, 30000);
        document.addEventListener('visibilitychange', () => { if (!document.hidden) refreshMealWindows(); });
    }
    function normalizeCart(savedCart) {
        const normalized = {};

        Object.entries(savedCart || {}).forEach(([savedKey, rawValue]) => {
            const raw = rawValue && typeof rawValue === 'object'
                ? rawValue
                : { quantity: rawValue };

            const productId = raw.product_id ?? raw.id ?? String(savedKey).split(':')[0];
            const p = PRODUCTS.find(item => String(item.id) === String(productId));
            if (!p || (!p.available && !mealUnavailable(p))) return;

            const quantity = Math.max(1, Math.min(50, Number(raw.quantity ?? raw.qty ?? 1) || 1));
            const variantId = raw.variant_id ?? raw.product_variant_id ?? null;
            const variant = variantId
                ? p.variants.find(item => String(item.id) === String(variantId))
                : null;

            // A removed variant makes the old line invalid; do not silently
            // submit it as the base product.
            if (p.isVariantProduct && !variant) return;

            const availableModifiers = (variant?.modifier_groups ?? p.modifierGroups).flatMap(group =>
                group.modifiers.map(modifier => ({
                    ...modifier,
                    group_id: group.id,
                    group_name: group.name,
                }))
            );
            const modifiers = (Array.isArray(raw.modifiers) ? raw.modifiers : [])
                .map(saved => {
                    const id = saved.modifier_id ?? saved.id;
                    const current = availableModifiers.find(item => String(item.id) === String(id));
                    if (!current) return null;

                    return {
                        modifier_id: current.id,
                        name: current.name,
                        price_delta: Number(current.price_delta || 0),
                        quantity: Math.max(1, Math.min(20, Number(saved.quantity || 1) || 1)),
                    };
                })
                .filter(Boolean);

            let price = Number(variant?.price ?? p.price ?? 0);
            price += modifiers.reduce(
                (sum, modifier) => sum + modifier.price_delta * modifier.quantity,
                0
            );

            const modifierSignature = modifiers
                .slice()
                .sort((a, b) => Number(a.modifier_id) - Number(b.modifier_id))
                .map(modifier => `${modifier.modifier_id}:${modifier.quantity}`)
                .join(',');
            const key = `${p.id}:${variant?.id || 0}:${modifierSignature}`;

            if (!normalized[key]) {
                normalized[key] = {
                    product_id: p.id,
                    variant_id: variant?.id ?? null,
                    variant_name: variant?.name ?? null,
                    modifiers,
                    name: [p.name, variant?.name].filter(Boolean).join(' - '),
                    price,
                    quantity: 0,
                    image: p.cutoutImage || p.image || '',
                    original_image: p.image || '',
                    prep_time_minutes: p.prepTimeMinutes ?? null,
                };
            }
            normalized[key].quantity = Math.min(50, normalized[key].quantity + quantity);
        });

        return normalized;
    }

    const savedCart = safeObject(CART_KEY);
    let cart = normalizeCart(savedCart);
    let favorites = safeArray(FAV_KEY);

    // Persist the upgraded shape once, making all following pages consistent.
    try {
        if (JSON.stringify(savedCart) !== JSON.stringify(cart)) {
            localStorage.setItem(CART_KEY, JSON.stringify(cart));
        }
    } catch (e) {
        // Browsers can block storage in private mode; the in-memory cart still works.
    }

    function esc(value) {
        return String(value ?? '').replace(/[&<>"']/g, c => ({ '&': '&amp;', '<': '&lt;', '>': '&gt;', '"': '&quot;', "'": '&#39;' }[c]));
    }

    const currencySymbol = @json(app(\App\Services\PrintThemeService::class)->settings()['currency_symbol']);
    function money(value) { return Number(value || 0).toFixed(2) + ' ' + currencySymbol; }

    function product(id) { return PRODUCTS.find(p => String(p.id) === String(id)); }

    function image(p, cls = '') {
        const initial = esc((p.name || 'د').slice(0, 1));
        const picture = p.cutoutImage || p.image;
        const isCutout = !!p.cutoutImage;
        const photoClass = isCutout ? 'tish-photo-cutout' : 'tish-photo-source';
        const fallback = isCutout && p.image ? esc(p.image) : '';
        return picture
            ? `<img class="${esc(cls)} ${photoClass}" src="${esc(picture)}" data-fallback="${fallback}" alt="${esc(p.name)}" loading="lazy" decoding="async" onerror="if(this.dataset.fallback){const old=this.dataset.fallback;this.dataset.fallback='';this.classList.remove('tish-photo-cutout');this.classList.add('tish-photo-source');this.src=old;}else{this.outerHTML='<div class=&quot;product-placeholder&quot;>${initial}</div>';}">`
            : `<div class="product-placeholder">${initial}</div>`;
    }

    let toastTimer;
    function toast(message, duration = 1500) {
        const el = document.getElementById('toast');
        if (!el) return;
        el.textContent = message;
        el.classList.add('show');
        clearTimeout(toastTimer);
        toastTimer = setTimeout(() => el.classList.remove('show'), duration);
    }

    function cartRows() {
        return Object.entries(cart).map(([key, row]) => ({ ...row, key }));
    }
    function cartCount() { return cartRows().reduce((sum, x) => sum + Number(x.quantity), 0); }
    function cartTotal() { return cartRows().reduce((sum, x) => sum + Number(x.price) * Number(x.quantity), 0); }

    function saveCart() {
        try { localStorage.setItem(CART_KEY, JSON.stringify(cart)); } catch (e) {}
        syncBadges();
        document.dispatchEvent(new CustomEvent('customer-menu:cart-changed'));
    }

    /**
     * Build a stable line key from a product + the exact variant/modifier
     * choice, so different customizations of the same product never merge.
     */
    function lineKey(productId, variantId, modifiers) {
        const modSig = (modifiers || [])
            .slice()
            .sort((a, b) => a.modifier_id - b.modifier_id)
            .map(m => `${m.modifier_id}:${m.quantity || 1}`)
            .join(',');
        return `${productId}:${variantId || 0}:${modSig}`;
    }

    /**
     * options: { variantId: number|null, modifiers: [{modifier_id, quantity}] }
     * Modifier objects are resolved against the product's own modifier_groups
     * so the price/name always comes from trusted catalog data, never from
     * whatever a caller passes in.
     */
    function addToCart(id, qty = 1, options = {}) {
        const p = product(id);
        if (!p || !p.available || mealUnavailable(p)) {
            if (mealUnavailable(p)) mealToast(p);
            return false;
        }

        const variantId = options.variantId ?? null;
        let variantName = null;
        let unitPrice = Number(p.price);

        if (p.isVariantProduct) {
            const variant = p.variants.find(v => String(v.id) === String(variantId));
            if (!variant) { toast('اختر الحجم/المتغير أولاً'); return false; }
            variantName = variant.name;
            unitPrice = Number(variant.price);
        }

        const variant = p.variants.find(v => String(v.id) === String(variantId));
        const allModifiers = (variant?.modifier_groups ?? p.modifierGroups).flatMap(g => g.modifiers.map(m => ({ ...m, group_id: g.id, group_name: g.name })));
        const resolvedModifiers = (options.modifiers || [])
            .map(row => {
                const def = allModifiers.find(m => String(m.id) === String(row.modifier_id));
                if (!def) return null;
                return {
                    modifier_id: def.id,
                    name: def.name,
                    price_delta: Number(def.price_delta || 0),
                    quantity: Math.max(1, Number(row.quantity || 1)),
                };
            })
            .filter(Boolean);

        unitPrice += resolvedModifiers.reduce((sum, m) => sum + m.price_delta * m.quantity, 0);

        const key = lineKey(p.id, variantId, resolvedModifiers);
        const displayName = [p.name, variantName].filter(Boolean).join(' - ');

        if (!cart[key]) {
            cart[key] = {
                product_id: p.id,
                variant_id: variantId,
                variant_name: variantName,
                modifiers: resolvedModifiers,
                name: displayName,
                price: unitPrice,
                quantity: 0,
                image: p.cutoutImage || p.image || '',
                original_image: p.image || '',
                prep_time_minutes: p.prepTimeMinutes ?? null,
            };
        }
        cart[key].quantity = Math.min(50, Number(cart[key].quantity || 0) + Number(qty || 1));
        saveCart();
        toast('تمت الإضافة للسلة');
        return true;
    }

    function changeCart(key, delta) {
        if (!cart[key]) return;
        if (delta > 0 && mealUnavailable(product(cart[key].product_id))) {
            mealToast(product(cart[key].product_id));
            return;
        }
        cart[key].quantity = Math.min(50, cart[key].quantity + delta);
        if (cart[key].quantity <= 0) delete cart[key];
        saveCart();
    }

    function removeFromCart(key) {
        delete cart[key];
        saveCart();
    }

    // Keep the same request token across a refresh after an uncertain network response.
    // A changed cart is a new order; a successful order clears this pending request.
    function checkoutToken(fallback) {
        const signature = JSON.stringify(cartRows().map(row => [row.key, row.quantity]).sort());
        try {
            const pending = JSON.parse(sessionStorage.getItem(REQUEST_KEY) || 'null');
            if (pending?.signature === signature && pending.token) return pending.token;
            sessionStorage.setItem(REQUEST_KEY, JSON.stringify({ signature, token: fallback }));
        } catch (e) {}
        return fallback;
    }

    function clearCart() {
        try { sessionStorage.removeItem(REQUEST_KEY); sessionStorage.removeItem(TABLE_KEY); } catch (e) {}
        cart = {};
        saveCart();
    }

    function isFavorite(id) { return favorites.map(String).includes(String(id)); }

    function toggleFavorite(id) {
        const key = String(id);
        favorites = isFavorite(key) ? favorites.filter(x => String(x) !== key) : [...favorites, key];
        try { localStorage.setItem(FAV_KEY, JSON.stringify(favorites)); } catch (e) {}
        syncBadges();
        document.dispatchEvent(new CustomEvent('customer-menu:favorites-changed'));
    }

    function ordersHistory() {
        return safeArray(ORDERS_KEY).filter(x => x && String(x.location || x.location_code || '') === String(LOCATION_CODE));
    }

    function pushOrder(order) {
        const orders = safeArray(ORDERS_KEY);
        if (!orders.some(saved => saved.url === order.url)) orders.push(order);
        try { localStorage.setItem(ORDERS_KEY, JSON.stringify(orders)); } catch (e) {}
    }

    let previousStickyCount;
    let stickyCartAnimation;

    function updateStickyCartVisibility(bar, count) {
        const previous = previousStickyCount;
        previousStickyCount = count;
        if (previous === count) return;

        stickyCartAnimation?.cancel();
        stickyCartAnimation = null;
        const motion = !window.matchMedia?.('(prefers-reduced-motion: reduce)')?.matches && typeof bar.animate === 'function';
        bar.inert = count === 0;

        if (!count && previous > 0 && motion) {
            const closing = bar.animate([
                {scale: '1', translate: '0 0', opacity: 1},
                {scale: '.92 .16', translate: '0 12px', opacity: 0}
            ], {duration: 210, easing: 'ease-in', fill: 'forwards'});
            stickyCartAnimation = closing;
            closing.finished.then(() => {
                if (stickyCartAnimation !== closing) return;
                bar.hidden = true;
                closing.cancel();
            }).catch(() => {});
            return;
        }

        bar.hidden = count === 0;
        if (!motion || count === 0) return;

        if (previous === undefined || previous === 0) {
            stickyCartAnimation = bar.animate([
                {scale: '.85 .12', translate: '0 16px', opacity: 0},
                {scale: '1.015 1.05', translate: '0 -2px', opacity: 1, offset: .72},
                {scale: '1', translate: '0 0', opacity: 1}
            ], {duration: 420, easing: 'cubic-bezier(.22,1,.36,1)'});
            stickyCartAnimation.finished.catch(() => {});
        } else if (count > previous) {
            stickyCartAnimation = bar.animate([
                {scale: '1'}, {scale: '1.035 .94', offset: .3},
                {scale: '.995 1.035', offset: .62}, {scale: '1'}
            ], {duration: 340, easing: 'ease-out'});
            stickyCartAnimation.finished.catch(() => {});
            bar.querySelectorAll('.cm-sticky-cart-icon, #cmStickyCartCount').forEach(element => {
                element.animate([{scale: '1'}, {scale: '1.24', offset: .34}, {scale: '1'}],
                    {duration: 280, easing: 'ease-out'});
            });
        }
    }

    function syncBadges() {
        const c = cartCount();
        const f = favorites.length;
        document.querySelectorAll('#cartBadgeTop, #cartBadgeNav').forEach(el => el.textContent = c);
        document.querySelectorAll('#favBadgeTop, #favBadgeNav').forEach(el => el.textContent = f);
        const detailCount = document.getElementById('detailCartCount');
        if (detailCount) detailCount.textContent = c;

        const stickyCart = document.getElementById('cmStickyCart');
        if (stickyCart) {
            const countLabel = c === 1 ? 'قطعة واحدة' : (c === 2 ? 'قطعتان' : c + ' قطع');
            const totalLabel = money(cartTotal());
            stickyCart.setAttribute('aria-label', 'عرض السلة، ' + countLabel + '، الإجمالي ' + totalLabel);
            const stickyCount = document.getElementById('cmStickyCartCount');
            const stickyTotal = document.getElementById('cmStickyCartTotal');
            if (stickyCount) stickyCount.textContent = countLabel;
            if (stickyTotal) stickyTotal.textContent = totalLabel;

            updateStickyCartVisibility(stickyCart, c);

            document.body?.classList?.toggle('cm-has-sticky-cart', c > 0);
            document.querySelector?.('main.menu-area')?.classList?.toggle('cm-has-sticky-cart', c > 0);
        }
    }

    document.addEventListener('DOMContentLoaded', syncBadges);

    return {
        PRODUCTS, LOCATION_CODE, mealUnavailable, mealLabel, mealToast,
        expiredMealRows: () => cartRows().filter(row => mealUnavailable(product(row.product_id))),
        esc, money, product, image, toast,
        cartRows, cartCount, cartTotal, addToCart, changeCart, removeFromCart, clearCart,
        isFavorite, toggleFavorite, favorites: () => favorites.slice(),
        ordersHistory, pushOrder, checkoutToken, selectedTable,
        syncBadges,
    };
})();
</script>
<div class="toast" id="toast" role="status" aria-live="polite"></div>

