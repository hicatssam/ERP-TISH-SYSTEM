(function () {

    function mountSupportNavigation() {

        const button = document.getElementById(
            'tishSupportOpen'
        );

        const navigation = document.querySelector(
            'nav.tish-drive-hero-actions,.cart-reference-actions,.cm-unified-header-actions'
        );

        if (!button || !navigation) {
            return;
        }

        if (button.parentElement === navigation) {
            return;
        }

        button.classList.add(
            'tish-support-in-nav'
        );

        navigation.appendChild(button);
    }

    if (document.readyState === 'loading') {

        document.addEventListener(
            'DOMContentLoaded',
            mountSupportNavigation,
            {once:true}
        );

    } else {

        mountSupportNavigation();
    }

})();
