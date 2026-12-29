window.CustomerMenu = (function () {
    const RAW_PRODUCTS = window.TishMenuData.engine.products;
    const mealEnglish = window.TishMenuData.engine.english;
    let mealStatus = window.TishMenuData.engine.mealStatus;
    let mealStatusClock = performance.now();
    const mealStatusUrl = window.TishMenuData.engine.mealStatusUrl;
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
        searchText: x.search_text ?? '',
        description: x.description ?? '',
        image: x.image ?? '',
        imageSrcset: x.image_srcset ?? '',
        imageSmall: x.image_small ?? x.image ?? '',
        cutoutImage: x.cutout_image ?? '',
        photo: x.photo ?? null,
        motion: x.motion ?? '',
        category: String(x.category_id ?? x.category?.id ?? 'uncategorized'),
        category_name: x.category ?? '',
        price: Number(x.price ?? 0),
        prepTimeMinutes: x.prep_time_minutes ?? null,
        available: x.available !== false && x.available !== 0 && x.available !== '0',
        isNew: !!x.is_new,
        mealPeriod: x.meal_period || null,
        mealClosed: !!x.meal_closed,
        mealEndsMs: Number(x.meal_ends_ms || 0),
        mealServerMs: Number(x.meal_server_ms || 0),
        isVariantProduct: !!x.is_variant_product,
        variants: Array.isArray(x.variants) ? x.variants : [],
        modifierGroups: Array.isArray(x.modifier_groups) ? x.modifier_groups : [],
        requiresChoices: !!x.requires_choices,
    })).filter(x => x.id !== null);

    const LOCATION_CODE = window.TishMenuData.engine.location;
    const CART_KEY = 'dahab_cart_' + LOCATION_CODE;
    const FAV_KEY = 'dahab_favorites_' + LOCATION_CODE;
    const ORDERS_KEY = 'customer_menu_orders';
    const REQUEST_KEY = 'dahab_checkout_request_' + LOCATION_CODE;
    const TABLE_KEY = 'dahab_menu_table_' + LOCATION_CODE;
    const INITIAL_TABLE = window.TishMenuData.engine.table;
    // TISH-QR-CONTEXT-V5072
    if (window.TishMenuData.engine.leaveTable) {
        try { sessionStorage.removeItem(TABLE_KEY); } catch (e) {}
    }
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
    // "12:00" → "12:00 ظهراً" / "12:00 PM". The stored time is the restaurant's
    // own clock, so the visitor's time zone never changes it.
    function mealTime(value) {
        const parts = /^(\d{1,2}):(\d{2})$/.exec(String(value));
        if (!parts) return String(value ?? '');
        const hour = Number(parts[1]);
        const clock = (hour % 12 || 12) + ':' + parts[2];
        if (mealEnglish) return clock + (hour >= 12 ? ' PM' : ' AM');
        return clock + (hour < 12 ? ' صباحاً' : hour < 15 ? ' ظهراً' : hour < 18 ? ' عصراً' : ' مساءً');
    }
    function mealLabel(p) {
        const state = mealState(p), w = mealStatus.windows[p?.mealPeriod];
        if (state === 'open') return mealEnglish ? 'Available now' : 'متاح الآن';
        if (state === 'disabled' || !w) return mealEnglish ? 'Currently unavailable' : 'غير متوفر حالياً';
        const day = state === 'ended' ? (mealEnglish ? w.next_start_day_en : w.next_start_day_ar) : '';
        return mealEnglish
            ? 'Available ' + (day ? day + ' ' : '') + 'from ' + mealTime(w.start)
            : 'متاح ' + (day ? day + ' ' : '') + 'من ' + mealTime(w.start);
    }
    /** One wording for every page: orderable, later, or sold out. */
    function stateLabel(p) {
        if (!p || !p.available || p.liveVisible === false) return mealEnglish ? 'Currently unavailable' : 'غير متوفر حالياً';
        return mealUnavailable(p) ? mealLabel(p) : (mealEnglish ? 'Available' : 'متوفر');
    }
    /** Why an item cannot be ordered right now, in the customer's words. Empty when it can. */
    function blockedReason(p) {
        const label = stateLabel(p);
        if (!p || !p.available || p.liveVisible === false || mealState(p) === 'disabled') return label;
        return mealUnavailable(p) ? (mealEnglish ? 'Not available now · ' : 'غير متاح الآن · ') + label : '';
    }
    const stateRank = p => !p.available || p.liveVisible === false ? 2 : mealUnavailable(p) ? 1 : 0;
    /** The server's order, kept right while the page stays open. */
    const sortByState = rows => rows.slice().sort((a, b) => stateRank(a) - stateRank(b));
    function mealMessage(p) {
        const state = mealState(p), w = mealStatus.windows[p?.mealPeriod];
        const meal = p?.mealPeriod === 'breakfast' ? (mealEnglish ? 'Breakfast' : 'الفطور') : (mealEnglish ? 'Lunch' : 'الغداء');
        if (state === 'disabled' || !w) return mealEnglish ? meal + ' is currently unavailable.' : 'نعتذر، '+meal+' غير متاح حاليًا. تفضل باستكشاف باقي أصنافنا.';
        const target = state === 'upcoming' ? w.starts_ms : w.next_start_ms;
        // An open snapshot has today's start as next_start_ms; refresh at closing
        // rather than guessing the next local calendar day across a DST change.
        if (state === 'ended' && target <= mealNow()) {
            refreshMealWindows();
            return mealEnglish ? meal + ' has ended for today. Next service starts at ' + mealTime(w.start) + '.' : 'نعتذر، انتهى وقت تقديم ' + meal + ' اليوم. يسعدنا استقبال طلبك مجددًا الساعة ' + mealTime(w.start) + '.';
        }
        const seconds = Math.max(0, Math.ceil((target-mealNow())/1000));
        const hours = Math.floor(seconds/3600), minutes = Math.floor(seconds%3600/60), remainder = seconds%60;
        const duration = mealEnglish ? [hours && hours+'h',minutes && minutes+'m',remainder+'s'].filter(Boolean).join(' ') : [hours && hours+' ساعة',minutes && minutes+' دقيقة',remainder+' ثانية'].filter(Boolean).join(' و');
        return state === 'upcoming'
            ? (mealEnglish ? meal+' starts in '+duration+' ('+mealTime(w.start)+').' : 'يسعدنا استقبال طلبات '+meal+' الساعة '+mealTime(w.start)+' (بعد '+duration+').')
            : (mealEnglish ? 'Sorry, '+meal+' service has ended for today. Join us again at '+mealTime(w.start)+' (in '+duration+'). Explore our other available dishes.' : 'نعتذر، انتهى وقت تقديم '+meal+' اليوم. نلتقي مجددًا الساعة '+mealTime(w.start)+' (بعد '+duration+'). يمكنك استكشاف باقي أصنافنا المتوفرة.');
    }
    function mealToast(p) { toast(mealMessage(p), 6500, 'warning'); }
    if (PRODUCTS.some(p => p.mealPeriod)) {
        setInterval(refreshMealWindows, 30000);
        document.addEventListener('visibilitychange', () => { if (!document.hidden) refreshMealWindows(); });
    }

    // TISH-MEAL-SAFE-V51033

    function mealSignatureV51033() {
        return PRODUCTS.filter(p=>p.mealPeriod)
            .map(p=>String(p.id)+':'+mealState(p))
            .join('|');
    }

    let previousMealV51033 = mealSignatureV51033();

    function updateMealUIV51033() {
        const next = mealSignatureV51033();
        if(next === previousMealV51033) return;

        previousMealV51033 = next;

        document.dispatchEvent(
            new CustomEvent('tish:meal-window-changed')
        );

        document.dispatchEvent(
            new CustomEvent('tish:availability-changed')
        );
    }

    if(PRODUCTS.some(p=>p.mealPeriod)){
        setInterval(()=>{
            if(!document.hidden) updateMealUIV51033();
        },1000);

        document.addEventListener(
            'visibilitychange',
            ()=>{
                if(!document.hidden) updateMealUIV51033();
            }
        );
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
                    image: p.cutoutImage || p.imageSmall || p.image || '',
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

    const currencySymbol = window.TishMenuData.engine.currency;
    // One price format on every menu page: whole prices without ".00". Display only.
    function money(value) { return Number(value || 0).toFixed(2).replace(/\.00$/, '') + ' ' + currencySymbol; }

    function product(id) { return PRODUCTS.find(p => String(p.id) === String(id)); }

    /* TISH-PRODUCTS-WEBP-V1 */
    const WEBP_PRODUCTS = window.TishMenuData.engine.webpProducts;

    function toProductWebp(url) {
        if (!url || typeof url !== "string") return null;
        const m = url.match(/\/storage\/products\/([^.?#]+)\.(png|jpe?g)(?:[?#].*)?$/i);
        if (!m) return null;
        const key = m[1];
        if (!Object.prototype.hasOwnProperty.call(WEBP_PRODUCTS, key)) return null;
        return url.replace(/\/storage\/products\/[^.?#]+\.(png|jpe?g)([?#].*)?$/i, `/storage/products-webp/${key}.webp$2`);
    }

    function image(p, cls = '') {
        const initial = esc((p.name || 'د').slice(0, 1));
        const rawPicture = p.cutoutImage || p.image;
        const webpPicture = !p.cutoutImage ? toProductWebp(rawPicture) : null;
        const picture = webpPicture || rawPicture;
        const isCutout = !!p.cutoutImage;
        const photoClass = isCutout ? 'tish-photo-cutout' : 'tish-photo-source';
        const fallbackUrl = webpPicture ? rawPicture : (isCutout && p.image ? p.image : '');
        const fallback = fallbackUrl ? esc(fallbackUrl) : '';
        // The card is about half the phone's width. The smaller size stated here
        // makes sharp screens take the small copy: two dots per point are enough.
        const srcset = !webpPicture && picture === p.image && p.imageSrcset
            ? ` srcset="${esc(p.imageSrcset)}" sizes="(max-width:760px) 34vw, 300px"` : '';
        return picture
            ? `<img class="${esc(cls)} ${photoClass}" src="${esc(picture)}"${srcset} data-fallback="${fallback}" alt="${esc(p.name)}" loading="lazy" decoding="async" onerror="this.removeAttribute('srcset');if(this.dataset.fallback){const old=this.dataset.fallback;this.dataset.fallback='';this.classList.remove('tish-photo-cutout');this.classList.add('tish-photo-source');this.src=old;}else{this.outerHTML='<div class=&quot;product-placeholder&quot;>${initial}</div>';}">`
            : `<div class="product-placeholder">${initial}</div>`;
    }

    let toastTimer;
    var tishMealBatchActive = false;
    function toast(message, duration = 4500, kind = 'info', actions = null) {
        if (tishMealBatchActive) return;
        const el = document.getElementById('toast');
        if (!el) return;

        clearTimeout(toastTimer);

        el.replaceChildren();
        el.dataset.kind = kind;

        const content = document.createElement('span');
        content.className = 'tish-toast-message';
        content.textContent = message;

        const close = document.createElement('button');
        close.type = 'button';
        close.className = 'tish-toast-close';
        close.textContent = '×';
        close.setAttribute('aria-label', 'Close / إغلاق');

        const hide = () => {
            clearTimeout(toastTimer);
            el.classList.remove('show');
            close.tabIndex = -1;
        };

        close.onclick = hide;

        el.append(content, close);
        if (actions) el.append(actions(hide));

        el.classList.add('show');

        toastTimer = setTimeout(hide, duration);
    }

    // Every "added to cart" message leads on to the cart, except on the cart itself.
    function addedToast(message) {
        const cartUrl = document.getElementById('toast')?.dataset.cartUrl;
        if (!cartUrl) return toast(message, 3500, 'success');
        toast(message, 8000, 'success', hide => {
            const row = document.createElement('span');
            row.className = 'tish-toast-actions';
            const pay = document.createElement('a');
            pay.className = 'tish-toast-pay';
            pay.href = cartUrl;
            pay.textContent = mealEnglish ? 'Complete payment' : 'إكمال الدفع';
            const more = document.createElement('button');
            more.type = 'button';
            more.className = 'tish-toast-more';
            more.textContent = mealEnglish ? 'Keep browsing' : 'متابعة التصفح';
            more.onclick = hide;
            row.append(pay, more);
            return row;
        });
    }

    function cartRows() {
        return Object.entries(cart).map(([key, row]) => ({ ...row, key }));
    }
    function cartCount() { return cartRows().reduce((sum, x) => sum + Number(x.quantity), 0); }
    function cartTotal() { return cartRows().reduce((sum, x) => sum + Number(x.price) * Number(x.quantity), 0); }

    function saveCart() {
        if (tishMealBatchActive) return;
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

    // TISH-CART-REASONS-V38.6

    function tishCartRejectV386(code,ar,en){

        const english=
            document.documentElement.lang.startsWith('en');

        window.TishCartFailureV386={
            code,
            message:english?en:ar
        };

        console.warn(
            'TISH CART REJECTED',
            window.TishCartFailureV386
        );

        return false;
    }

    function stageMealLine(cart, id, qty = 1, options = {}) {
        if (!Number.isInteger(qty) || qty<1 || qty>50)
            return tishCartRejectV386(
                'INVALID_QUANTITY',
                'كمية الصنف يجب أن تكون بين 1 و50.',
                'Item quantity must be between 1 and 50.'
            );

        const p = product(id);
        if (!p)
            return tishCartRejectV386(
                'PRODUCT_NOT_FOUND',
                'تعذر العثور على الصنف في المنيو.',
                'Product not found in menu.'
            );

        if (mealUnavailable(p))
            return tishCartRejectV386(
                'MEAL_SCHEDULE',
                p.name+' غير متاح خلال فترة البيع الحالية.',
                p.name+' is outside its current selling period.'
            );

        if (!p.available)
            return tishCartRejectV386(
                'PRODUCT_UNAVAILABLE',
                'الصنف غير متاح حاليًا: '+p.name,
                'Currently unavailable: '+p.name
            );

        const variantId = options.variantId ?? null;
        let variantName = null;
        let unitPrice = Number(p.price);

        if (p.isVariantProduct) {
            const variant = p.variants.find(v => String(v.id) === String(variantId));
            if (!variant)
                return tishCartRejectV386(
                    'VARIANT_REQUIRED',
                    'يرجى اختيار الحجم أو النوع: '+p.name,
                    'Choose a size or option: '+p.name
                );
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

        const requested=options.modifiers||[];

        if (resolvedModifiers.length!==requested.length)
            return tishCartRejectV386(
                'INVALID_MODIFIER',
                'إحدى الإضافات غير مرتبطة بالصنف: '+p.name,
                'An add-on does not belong to: '+p.name
            );

        if (new Set(
            requested.map(m=>String(m.modifier_id))
        ).size!==requested.length)
            return tishCartRejectV386(
                'DUPLICATE_MODIFIER',
                'يوجد اختيار مكرر ضمن الإضافات.',
                'Duplicate add-on selection.'
            );

        for(const row of resolvedModifiers){

            const def=allModifiers.find(
                m=>String(m.id)===String(row.modifier_id)
            );

            const limit=def?.allow_quantity
                ?Number(def.max_quantity||1):1;

            if(
                !Number.isInteger(row.quantity)
                ||row.quantity<1
                ||row.quantity>limit
            ) return tishCartRejectV386(
                'MODIFIER_QUANTITY_LIMIT',
                'الحد المسموح لإضافة '+row.name+
                ' هو '+limit+' لكل قطعة.',
                row.name+' allows up to '+limit+
                ' per item.'
            );
        }

        for(const group of (
            variant?.modifier_groups??p.modifierGroups
        )){

            const count=resolvedModifiers.filter(row=>
                group.modifiers.some(m=>
                    String(m.id)===String(row.modifier_id)
                )
            ).length;

            const min=group.required
                ?Math.max(1,Number(group.min||0))
                :Number(group.min||0);

            if(count<min)
                return tishCartRejectV386(
                    'GROUP_MINIMUM',
                    'اختر '+min+' على الأقل من مجموعة '+
                    (group.name||'الإضافات'),
                    'Choose at least '+min+' from '+
                    (group.name||'add-ons')
                );

            if(Number(group.max)>0&&count>Number(group.max))
                return tishCartRejectV386(
                    'GROUP_MAXIMUM',
                    'مجموعة '+(group.name||'الإضافات')+
                    ' تسمح بـ '+group.max+
                    ' اختيارات فقط. اخترت '+count+'.',
                    (group.name||'Add-ons')+
                    ' allows '+group.max+
                    ' choices. Selected: '+count+'.'
                );
        }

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
                image: p.cutoutImage || p.imageSmall || p.image || '',
                original_image: p.image || '',
                prep_time_minutes: p.prepTimeMinutes ?? null,
            };
        }
        const next=Number(cart[key].quantity||0)+qty;

        if(next>50)
            return tishCartRejectV386(
                'CART_LINE_LIMIT',
                p.name+': يوجد '+cart[key].quantity+
                ' في السلة. الحد الأقصى 50.',
                p.name+': '+cart[key].quantity+
                ' already in cart. Maximum is 50.'
            );

        cart[key].quantity=next;

        return true;
    }



    // TISH-LIVE-MEAL-V491
    function addMealToCart(lines){

        if(!Array.isArray(lines)||!lines.length)return false;

        const staged=JSON.parse(JSON.stringify(cart));

        for(const line of lines){

            if(!stageMealLine(
                staged,
                line.id,
                line.quantity,
                line.options||{}
            ))return false;
        }

        // Persist once, only after every line passed.
        try{

            localStorage.setItem(
                CART_KEY,JSON.stringify(staged)
            );

        }catch(_){

            return false;
        }

        Object.keys(cart).forEach(key=>delete cart[key]);
        Object.assign(cart,staged);

        try{

            syncBadges();

            document.dispatchEvent(
                new CustomEvent('customer-menu:cart-changed')
            );

        }catch(error){

            console.warn('Meal UI refresh:',error);
        }

        addedToast(mealEnglish ? 'Meal added to cart' : 'تمت إضافة الوجبة للسلة');

        return true;
    }

    
    // TISH SMART MEAL V5050 — atomic in-memory cart bundle, one save/event.

    // TISH-ATOMIC-CART-V38.4

    function addMealBundle(
        id,
        qty,
        options = {},
        sides = []
    ) {

        window.TishCartFailureV386=null;

        if(tishMealBatchActive){
            return tishCartRejectV386(
                'BUSY',
                'توجد عملية إضافة جارية.',
                'An addition is already in progress.'
            );
        }

        const english=
            document.documentElement.lang.startsWith('en');

        const tr=(ar,en)=>english?en:ar;

        const fail=(message)=>{

            if(!window.TishCartFailureV386){
                window.TishCartFailureV386={
                    code:'CART_REJECTED',
                    message
                };
            }

            message=window.TishCartFailureV386.message;

            try{
                toast(message,4000,'warning');
            }catch(error){
                console.warn(error);
            }

            return false;
        };

        if(!Array.isArray(sides)){
            return fail(
                tr('بيانات الوجبة غير صالحة.',
                   'Invalid meal data.')
            );
        }

        const rows=[
            {
                id,
                quantity:Number(qty),
                options
            }
        ];

        const ids=new Set([String(id)]);

        for(const row of sides){

            const p=product(row.id);
            const n=Number(row.quantity);

            if(!p||!p.available){

                return fail(
                    tr('الصنف الجانبي غير متاح.',
                       'Side item unavailable.')
                );
            }

            if(
                p.requiresChoices
                ||p.isVariantProduct
                ||(p.modifierGroups||[]).some(
                    g=>g.required
                    ||Number(g.min)>0
                    ||(g.modifiers||[]).some(
                        m=>m.is_default
                    )
                )
            ){

                return fail(
                    tr('الصنف الجانبي يحتاج لاختيار خياراته.',
                       'Side item requires options.')
                );
            }

            if(
                ids.has(String(row.id))
                ||!Number.isInteger(n)
                ||n<1
                ||n>50
            ){

                return fail(
                    tr('كمية الصنف الجانبي غير صالحة.',
                       'Invalid side item quantity.')
                );
            }

            ids.add(String(row.id));

            rows.push({
                id:row.id,
                quantity:n,
                options:{}
            });
        }

        tishMealBatchActive=true;

        let committed=false;

        try{

            // Stage every line without touching
            // the real cart or its stored data.

            const staged=JSON.parse(
                JSON.stringify(cart)
            );

            for(const row of rows){

                const p=product(row.id);
                const n=Number(row.quantity);

                if(!p||!p.available){

                    return fail(
                        tr('الصنف غير متاح في المنيو.',
                           'Product unavailable in menu.')
                    );
                }

                if(mealUnavailable(p)){

                    tishCartRejectV386(
                        'MEAL_SCHEDULE',
                        p.name+' غير متاح خلال فترة البيع الحالية.',
                        p.name+' is outside its selling period.'
                    );

                    return fail(
                        window.TishCartFailureV386.message
                    );
                }

                if(
                    !Number.isInteger(n)
                    ||n<1
                    ||n>50
                ){

                    return fail(
                        tr('كمية الطلب غير صالحة.',
                           'Invalid order quantity.')
                    );
                }

                // Use the existing validated staging
                // engine instead of addToCart + cartCount.

                if(!stageMealLine(
                    staged,
                    row.id,
                    n,
                    row.options||{}
                )){

                    return fail(
                        tr(
                            'راجع خيارات وكمية الصنف: ',
                            'Check options and quantity: '
                        )+p.name
                    );
                }
            }

            // Save once, after all lines succeed.

            localStorage.setItem(
                CART_KEY,
                JSON.stringify(staged)
            );

            Object.keys(cart).forEach(
                key=>delete cart[key]
            );

            Object.assign(cart,staged);

            committed=true;

        }catch(error){

            console.error(
                'TISH CART V38.4:',
                error
            );

            return fail(
                tr('تعذر حفظ السلة. حاول مرة أخرى.',
                   'Unable to save cart. Try again.')
            );

        }finally{

            tishMealBatchActive=false;
        }

        if(!committed)return false;

        // A UI refresh error must never roll back
        // an already saved cart or duplicate its lines.

        try{

            syncBadges();

            document.dispatchEvent(
                new CustomEvent(
                    'customer-menu:cart-changed'
                )
            );

            addedToast(
                tr('تمت إضافة الوجبة للسلة',
                   'Meal added to cart')
            );

        }catch(error){

            console.warn(
                'TISH CART UI refresh:',
                error
            );
        }

        return true;
    }

    /**
     * Put an earlier order's lines in the basket at today's prices. A line that
     * cannot be ordered exactly as it was is left out and reported, never
     * guessed. Doing it twice does not double anything.
     */
    function orderAgain(lines) {
        const staged = {}, missed = [];
        for (const line of lines) {
            if (stageMealLine(staged, line.id, line.quantity, line.options)) continue;
            const p = product(line.id);
            missed.push({ id: p ? p.id : null, name: p?.name || line.name, reason: blockedReason(p) });
        }
        for (const [key, row] of Object.entries(staged)) {
            row.quantity = Math.max(row.quantity, Number(cart[key]?.quantity || 0));
            cart[key] = row;
        }
        if (Object.keys(staged).length) saveCart();
        return { added: Object.keys(staged).length, missed };
    }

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
            if (!variant) { toast(mealEnglish
        ? 'Please choose an option first.'
        : 'يرجى اختيار الحجم أو النوع أولًا.',
        4500, 'warning'); return false; }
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
                image: p.cutoutImage || p.imageSmall || p.image || '',
                original_image: p.image || '',
                prep_time_minutes: p.prepTimeMinutes ?? null,
            };
        }
        cart[key].quantity = Math.min(50, Number(cart[key].quantity || 0) + Number(qty || 1));
        saveCart();
        addedToast(mealEnglish
        ? 'Added to your basket. Enjoy!'
        : 'تمت الإضافة للسلة، بالهناء والشفاء!');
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
            const countLabel = c === 1 ? 'قطعة واحدة' : (c === 2 ? 'قطعتان' : c + (c % 100 >= 3 && c % 100 <= 10 ? ' قطع' : ' قطعة'));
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
        addMealBundle: addMealBundle,
        PRODUCTS, LOCATION_CODE, mealUnavailable, mealLabel, mealToast, stateLabel, sortByState,
        expiredMealRows: () => cartRows().filter(row => mealUnavailable(product(row.product_id))),
        blockedReason,
        blockedRows: () => cartRows().filter(row => blockedReason(product(row.product_id))),
        esc, money, product, image, toast, addedToast,
        cartRows, cartCount, cartTotal, addToCart, addMealToCart, orderAgain, changeCart, removeFromCart, clearCart,
        isFavorite, toggleFavorite, favorites: () => favorites.slice(),
        ordersHistory, pushOrder, checkoutToken, selectedTable,
        syncBadges,
    };
})();
