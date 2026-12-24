
(function () {
    'use strict';

    const CM = window.CustomerMenu;

    if (!CM || !CM.LOCATION_CODE) return;

    const endpoint =
        '/menu/' +
        encodeURIComponent(CM.LOCATION_CODE) +
        '/product-availability';

    let pending = null;
    let latest = null;
    let checkoutPass = false;
    let checkingCheckout = false;

    const english =
        document.documentElement.lang === 'en';

    const warning = english
        ? 'Sorry, an item in your basket is no longer available. Please review your basket.'
        : 'نعتذر، أحد أصناف سلتك لم يعد متوفرًا. يرجى مراجعة السلة قبل إتمام الطلب.';

    const baseProduct = CM.product;

    function visibleProduct(id) {
        const p = baseProduct(id);

        if (!p || p.liveVisible === false) {
            return undefined;
        }

        return p;
    }

    function invalidRows() {
        return CM.cartRows().filter(row => {
            const p = baseProduct(row.product_id);

            return !p ||
                p.liveVisible === false ||
                !p.available ||
                CM.mealUnavailable?.(p);
        });
    }

    function updateControls() {

        const blocked = invalidRows();
        const checkout = document.getElementById(
            'checkoutStart'
        );

        if (checkout && blocked.length) {
            checkout.disabled = true;
        }

        document.querySelectorAll('[data-inc]').forEach(btn => {
            const row = CM.cartRows().find(
                x => String(x.key) === btn.dataset.inc
            );

            if (!row) return;

            const p = baseProduct(row.product_id);

            if (!p || !p.available ||
                p.liveVisible === false) {
                btn.disabled = true;
            }
        });

        const detail = document.getElementById('detailAdd');

        const id = location.pathname.match(
            /\/product\/(\d+)\/?$/
        )?.[1];

        if (detail && id) {

            const p = baseProduct(id);

            const unavailable = !p ||
                !p.available ||
                p.liveVisible === false ||
                CM.mealUnavailable?.(p);

            if (unavailable) {

                detail.disabled = true;

                detail.textContent = CM.stateLabel?.(p)
                    || (english ? 'Currently unavailable' : 'غير متوفر حالياً');

                detail.dataset.liveBlocked = '1';

            } else if (detail.dataset.liveBlocked) {

                detail.disabled = false;

                detail.innerHTML = english
                    ? 'Add to basket'
                    : '<i class="fa-solid fa-bag-shopping"></i> إضافة للسلة';

                delete detail.dataset.liveBlocked;
            }
        }
    }

    function apply(data) {

        const states = new Map(
            data.products.map(p => [String(p.id), p])
        );

        let changed = false;

        for (const p of CM.PRODUCTS) {

            const state = states.get(String(p.id));

            const visible = !!state?.visible;
            const available =
                visible && !!state?.available;

            if (
                p.available !== available ||
                (p.liveVisible !== false) !== visible
            ) {
                changed = true;
            }

            p.available = available;
            p.liveVisible = visible;

            p.liveDeliveryAvailable =
                !!state?.delivery_available;
        }

        latest = Date.now();

        if (changed) {

            document.dispatchEvent(
                new CustomEvent(
                    'tish:availability-changed'
                )
            );

            if (invalidRows().length) {
                CM.toast(warning, 6500, 'warning');
            }
        }

        updateControls();
    }

    function refresh() {

        if (pending) return pending;

        pending = (async () => {

            try {

                const response = await fetch(endpoint, {
                    cache: 'no-store',
                    credentials: 'same-origin',
                    signal: globalThis.AbortSignal?.timeout?.(10000),
                    headers: {
                        Accept: 'application/json'
                    }
                });

                if (!response.ok) {
                    throw new Error(
                        'HTTP ' + response.status
                    );
                }

                const data = await response.json();

                if (!Array.isArray(data.products)) {
                    throw new Error('Invalid response');
                }

                apply(data);

                return true;

            } catch (error) {

                console.warn(
                    'TISH availability sync:',
                    error.message
                );

                return false;

            } finally {
                pending = null;
            }

        })();

        return pending;
    }

    CM.refreshAvailability = refresh;

    CM.invalidAvailabilityRows = invalidRows;

    CM.product = visibleProduct;

    document.addEventListener(
        'submit',
        async event => {

            const form = event.target;

            if (form.id !== 'checkoutForm') return;

            if (checkoutPass) return;

            event.preventDefault();
            event.stopImmediatePropagation();

            if (checkingCheckout) return;

            checkingCheckout = true;

            try {

                // Say what is happening; the wording returns before anything is sent.
                const button = event.submitter;
                const wording = button?.innerHTML;

                if (button) {
                    button.disabled = true;
                    button.setAttribute('aria-busy', 'true');
                    button.textContent = english
                        ? 'Checking availability…'
                        : 'جارٍ التحقق من التوفر…';
                }

                const ok = await refresh();

                if (button) {
                    button.innerHTML = wording;
                    button.disabled = false;
                    button.removeAttribute('aria-busy');
                }

                if (!ok) {

                    CM.toast(
                        english
                            ? 'Unable to verify availability. Please try again.'
                            : 'تعذر التحقق من توفر الأصناف. يرجى المحاولة مجددًا.',
                        5000,
                        'warning'
                    );

                    return;
                }

                if (invalidRows().length) {

                    CM.toast(
                        warning,
                        6500,
                        'warning'
                    );

                    return;
                }

                checkoutPass = true;

                form.requestSubmit(
                    event.submitter || undefined
                );

            } finally {

                checkoutPass = false;
                checkingCheckout = false;
            }
        },
        true
    );

    document.addEventListener(
        'visibilitychange',
        () => {
            if (!document.hidden) refresh();
        }
    );

    window.addEventListener('online', refresh);

    setInterval(() => {
        if (!document.hidden) refresh();
    }, 10000);

    refresh();

    console.info('TISH LIVE AVAILABILITY V1 ACTIVE');

})();
