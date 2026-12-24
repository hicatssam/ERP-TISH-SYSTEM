{{-- Product pages: return to where the visitor came from (home or the full menu). --}}
<script>
// TISH-MENU-BACK-V2
(function () {

    const back = document.querySelector('.cm-unified-header-back');
    if (!back) return;

    const current = new URL(location.href);
    const base = current.pathname.split('/product/')[0];

    const from = current.searchParams.get('menu_from');

    let target = base + '/products';
    let previous = null;

    try {
        previous = new URL(document.referrer);
    } catch (_) {}

    if (from === 'home') {
        target = base;
    } else if (from === 'products') {
        target = base + '/products';
    } else if (
        previous &&
        previous.origin === location.origin &&
        previous.pathname === base
    ) {
        target = base;
    }

    const returnUrl = new URL(target, location.origin);
    returnUrl.searchParams.set('menu_return', '1');

    back.href = returnUrl.toString();

    back.addEventListener('click', function (event) {

        event.preventDefault();
        event.stopImmediatePropagation();

        if (
            previous &&
            previous.origin === location.origin &&
            previous.pathname === target &&
            history.length > 1
        ) {
            history.back();
        } else {
            location.assign(returnUrl.toString());
        }

    }, true);

})();
</script>
