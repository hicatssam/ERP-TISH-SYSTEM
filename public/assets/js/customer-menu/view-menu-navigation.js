window.TishMenuNavigation = (() => {

    const path = location.pathname.replace(/\/+$/, '');
    const key = 'tish-menu-navigation-v1:' + path;
    const url = new URL(location.href);

    let saved = null;

    try {
        if (url.searchParams.get('menu_return') === '1') {
            saved = JSON.parse(sessionStorage.getItem(key) || 'null');
        } else {
            saved = history.state?.tishMenu || null;
        }
    } catch (_) {}

    if (saved && Date.now() - saved.savedAt > 7200000) {
        saved = null;
    }

    if (url.searchParams.has('menu_return')) {
        url.searchParams.delete('menu_return');
        history.replaceState(history.state,'',url);
    }

    function save(state) {
        const snapshot = {
            ...state,
            scrollY: window.scrollY,
            savedAt: Date.now()
        };

        try {
            sessionStorage.setItem(key, JSON.stringify(snapshot));

            history.replaceState({
                ...(history.state || {}),
                tishMenu: snapshot
            }, '', location.href);
        } catch (_) {}
    }

    function productLink(value, state) {
        const target = new URL(value, location.origin);

        target.searchParams.set(
            'menu_from',
            path.endsWith('/products') ? 'products' : 'home'
        );

        return target.toString();
    }

    function restoreScroll() {
        if (!saved) return;

        const restore = () => {
            window.scrollTo({
                top: Number(saved.scrollY) || 0,
                behavior: 'instant'
            });
        };

        requestAnimationFrame(() => {
            requestAnimationFrame(restore);
        });
    }

    return { saved, save, productLink, restoreScroll };

})();
