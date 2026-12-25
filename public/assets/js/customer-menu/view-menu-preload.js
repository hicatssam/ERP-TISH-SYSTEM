// TISH-MENU-PRELOAD-V2
(function () {

    const CM = window.CustomerMenu;

    if (!CM || !Array.isArray(CM.PRODUCTS)) return;

    const connection = navigator.connection;

    if (connection?.saveData) return;

    if (['slow-2g','2g'].includes(connection?.effectiveType)) {
        return;
    }

    const urls = new Set();

    for (const product of CM.PRODUCTS) {

        const source = product.cutoutImage;

        if (!source) continue;

        try {
            const url = new URL(source, location.origin);

            if (url.origin !== location.origin) continue;

            if (!/^\/menu-assets\/menu-cutouts\/[a-f0-9]{40}\.v1-[0-9]+-[0-9]+\/webp$/.test(url.pathname)) {
                continue;
            }

            urls.add(url.href);

        } catch (_) {}
    }

    const queue = Array.from(urls);

    if (!queue.length) return;

    const workers = 3;

    let cursor = 0;
    let completed = 0;
    let failed = 0;

    function loadNext() {

        if (cursor >= queue.length) return;

        const source = queue[cursor++];

        const image = new Image();

        image.decoding = 'async';
        image.fetchPriority = 'low';

        image.onload = () => {
            completed++;
            loadNext();
        };

        image.onerror = () => {
            failed++;
            loadNext();
        };

        image.src = source;
    }

    function start() {

        for (let i = 0; i < workers; i++) {
            loadNext();
        }

    }

    window.TishMenuPreload = {
        status: () => ({
            total: queue.length,
            started: cursor,
            completed,
            failed
        })
    };

    // These photos are for the next pages: this page comes first.
    if (document.readyState === 'complete') setTimeout(start, 150);
    else window.addEventListener('load', () => setTimeout(start, 150), {once: true});

})();
