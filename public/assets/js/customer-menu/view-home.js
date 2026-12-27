(function () {
    const CM = window.CustomerMenu;
    const productUrlBase = window.TishMenuData.home.productUrl;
    const productsUrl = window.TishMenuData.home.productsUrl;
    const featuredLimit = window.TishMenuData.home.featuredLimit;
    const popularProductIds = window.TishMenuData.home.popular;
    const salesRanking = window.TishMenuData.home.ranking;
    const popularSet = new Set(Array.from(popularProductIds).map(String));
    const showDescriptions = window.TishMenuData.home.descriptions;
    
    const nav = window.TishMenuNavigation;

    const savedNav = nav.saved || {};

    let activeCat = String(savedNav.category || 'all');

    if (!Array.from(document.querySelectorAll('[data-cat]'))
        .some(b => b.dataset.cat === activeCat)) {
        activeCat = 'all';
    }

    document.querySelectorAll('[data-cat]').forEach(b => {
        b.classList.toggle('active', b.dataset.cat === activeCat);
    });

    const savedSearch = document.getElementById('searchInput');

    if (savedSearch && savedNav.search !== undefined) {
        savedSearch.value = savedNav.search;
    }

    window.addEventListener('pagehide', () => nav.save({
        category: activeCat,
        search: savedSearch?.value || ''
    }));

    nav.restoreScroll();


    function productUrl(id) {
        
        return nav.productLink(
            productUrlBase.replace('__ID__', encodeURIComponent(id))
        );

    }

    // Shared ProductCircleCard for homepage catalog and popular carousel.
    function renderCard(product) {
        return window.TishProductCircleCard.render(product, {
            productUrl: productUrl,
            isPopular: popularSet.has(String(product.id)),
        });
    }

    function filteredProducts() {
        const input = document.getElementById('searchInput');
        const rows = CM.PRODUCTS.filter(product => activeCat === 'all' || product.category === String(activeCat));

        return CM.sortByState(window.TishMenuSearch.filter(rows, input ? input.value : ''));
    }

    const reducedMotion = window.matchMedia('(prefers-reduced-motion: reduce)');
    function animateVisibleCards() {
        window.TishPaperMotion?.observe(document.getElementById('featuredGrid'));
        window.TishPaperMotion?.observe(document.getElementById('newGrid'));
        window.TishPaperMotion?.observe(document.getElementById('productGrid'));
    }

    // Best sellers that can be ordered now, then other orderable items, then
    // items whose meal has not started. At most two from one category, unless
    // there is nothing else left to show.
    function pickFeatured(products, ranking, limit) {
        const rank = new Map(ranking.map((id, index) => [String(id), index]));
        const group = p => CM.mealUnavailable(p) ? 2 : (rank.has(String(p.id)) ? 0 : 1);
        const rows = products.filter(p => p.available).map((p, index) => [p, group(p), rank.get(String(p.id)) ?? Infinity, index])
            .sort((a, b) => a[1] - b[1] || (a[2] === b[2] ? 0 : a[2] - b[2]) || a[3] - b[3])
            .map(row => row[0]);
        const used = {};
        const picked = rows.filter(p => (used[p.category] = (used[p.category] || 0) + 1) <= 2);

        return picked.concat(rows.filter(p => !picked.includes(p))).slice(0, limit);
    }

    document.addEventListener(
        'tish:availability-changed',
        () => render()
    );

    function render() {
        const rows = filteredProducts();
        const featured = pickFeatured(CM.PRODUCTS, salesRanking, featuredLimit);
        const featuredGrid = document.getElementById('featuredGrid');
        const featuredSection = document.getElementById('featuredSection');
        const hasFocus = activeCat !== 'all' || Boolean(document.getElementById('searchInput')?.value.trim());

        if (featuredGrid) {
            featuredGrid.innerHTML = featured.length
                ? featured.map(function (product) {
                    return '<div class="cm-showcase-slide" data-showcase-slide data-offset="outside">' +
                        renderCard(product) + '</div>';
                }).join('')
                : '<div class="cm-featured-empty">لا توجد أصناف مميزة متاحة حالياً.</div>';
        }
        if (featuredSection) featuredSection.hidden = hasFocus;
        const promotion = document.getElementById('homePromotion');
        if (promotion) promotion.hidden = hasFocus;
        window.CustomerMenuFeaturedCarousel?.refresh();

        const fresh = CM.PRODUCTS.filter(product => product.isNew && product.available).slice(0, 8);
        document.getElementById('newGrid').innerHTML = fresh.map(product => renderCard(product)).join('');
        document.getElementById('newSection').hidden = hasFocus || !fresh.length;

        document.getElementById('productGrid').innerHTML = rows.length
            ? rows.map(function (product) { return renderCard(product, false); }).join('')
            : '<div class="empty tish-empty-search"><p>لا توجد أصناف مطابقة لبحثك.</p><button type="button" data-clear-search>امسح البحث واعرض كل الأصناف</button></div>';

        const selected = document.querySelector('[data-cat].active');
        document.getElementById('catalogTitle').textContent = activeCat === 'all'
            ? 'كل الأصناف'
            : (selected?.dataset.catName || 'الأصناف');
        document.getElementById('catalogSubtitle').textContent = window.CustomerMenuI18n.itemCount(rows.length);
        animateVisibleCards();
    }

    document.addEventListener('click', function (event) {
        const favorite = event.target.closest('[data-fav]');
        if (favorite) {
            event.preventDefault();
            CM.toggleFavorite(favorite.dataset.fav);
            window.TishPaperMotion?.syncFavorites(favorite.dataset.fav, CM.isFavorite(favorite.dataset.fav));
            return;
        }

        const add = event.target.closest('[data-add]');
        if (add) {
            event.preventDefault();
            const product = CM.product(add.dataset.add);
            if (!product || add.disabled) return;
            if (CM.mealUnavailable(product)) { CM.mealToast(product); return; }
            if (!product.available) return;
            const image = add.closest('.tish-circle-card')?.querySelector('.tish-circle-photo');
            if (window.TishProductCircleCard.addFromButton(add, product, productUrl(product.id))) {
                window.TishMenuCinematic?.flyToCart(image, add);
            }
            return;
        }

        const clear = event.target.closest('[data-clear-search]');
        if (clear) {
            const input = document.getElementById('searchInput');
            if (input) input.value = '';
        }

        if (clear || event.target.closest('[data-show-all]')) {
            activeCat = 'all';
            document.querySelectorAll('[data-cat]').forEach(function (button) {
                button.classList.toggle('active', button.dataset.cat === 'all');
            });
            render();
            document.getElementById('menuCatalog').scrollIntoView({ behavior: 'smooth', block: 'start' });
        }

        if (event.target.closest('[data-scroll-menu]')) {
            document.getElementById('menuCatalog').scrollIntoView({ behavior: 'smooth', block: 'start' });
        }
    });

    document.getElementById('categories')?.addEventListener('click', function (event) {
        const button = event.target.closest('[data-cat]');
        if (!button) return;
        activeCat = button.dataset.cat;
        document.querySelectorAll('[data-cat]').forEach(function (item) {
            item.classList.toggle('active', item === button);
        });
        render();
        document.getElementById('menuCatalog').scrollIntoView({ behavior: 'smooth', block: 'start' });
    });

    document.getElementById('searchInput')?.addEventListener('input', render);
    document.getElementById('openFullMenu')?.addEventListener('click', function () {
        const query = document.getElementById('searchInput')?.value.trim() || '';
        window.location.href = productsUrl + (query ? '?q=' + encodeURIComponent(query) : '');
    });

    const track = document.getElementById('bannerTrack');
    const dots = Array.from(document.querySelectorAll('[data-banner-dot]'));
    const slides = track ? Array.from(track.querySelectorAll('.banner-slide')) : [];
    let bannerIndex = 0;
    let bannerTimer = null;

    function loadBanner(slide) {
        const image = slide.querySelector('img[data-src]');
        if (!image) return;
        if (image.dataset.srcset) image.srcset = image.dataset.srcset;
        image.src = image.dataset.src;
        delete image.dataset.src;
        delete image.dataset.srcset;
    }

    function showBanner(index) {
        if (!slides.length) return;
        bannerIndex = (index + slides.length) % slides.length;
        slides.forEach(function (slide, slideIndex) {
            const active = slideIndex === bannerIndex;
            slide.toggleAttribute('data-banner-active', active);
            slide.inert = !active;
            if (active) loadBanner(slide);
        });
        dots.forEach(function (dot, dotIndex) { dot.classList.toggle('active', dotIndex === bannerIndex); });
    }

    if (track && slides.length > 1) {
        showBanner(0);
        const loadOthers = function () { slides.forEach(loadBanner); };
        if (document.readyState === 'complete') loadOthers();
        else window.addEventListener('load', loadOthers, {once: true});
        const hero = track.closest('.reference-hero');
        let hovered = false;
        let focused = false;

        function syncBannerTimer() {
            clearInterval(bannerTimer);
            bannerTimer = null;
            if (reducedMotion.matches || document.hidden || hovered || focused) return;
            bannerTimer = setInterval(function () { showBanner(bannerIndex + 1); }, 5500);
        }

        if (hero) {
            hero.addEventListener('mouseenter', function () { hovered = true; syncBannerTimer(); });
            hero.addEventListener('mouseleave', function () { hovered = false; syncBannerTimer(); });
            hero.addEventListener('focusin', function () { focused = true; syncBannerTimer(); });
            hero.addEventListener('focusout', function () {
                window.setTimeout(function () {
                    focused = hero.contains(document.activeElement);
                    syncBannerTimer();
                }, 0);
            });
        }
        document.addEventListener('visibilitychange', syncBannerTimer);
        if (typeof reducedMotion.addEventListener === 'function') {
            reducedMotion.addEventListener('change', syncBannerTimer);
        } else if (typeof reducedMotion.addListener === 'function') {
            reducedMotion.addListener(syncBannerTimer);
        }
        dots.forEach(function (dot, index) {
            dot.addEventListener('click', function () {
                showBanner(index);
                syncBannerTimer();
            });
        });
        // Swipe the actual promo banner (touch or mouse drag), keeping dots and
        // autoplay functional. Ignore vertical scrolling and accidental link taps.
        let gesture = null;
        let suppressBannerClick = false;
        track.style.touchAction = 'pan-y';
        track.addEventListener('pointerdown', function (event) {
            if (event.button !== 0 && event.pointerType === 'mouse') return;
            gesture = { x: event.clientX, y: event.clientY };
        });
        track.addEventListener('pointerup', function (event) {
            if (!gesture) return;
            const deltaX = event.clientX - gesture.x;
            const deltaY = event.clientY - gesture.y;
            gesture = null;
            if (Math.abs(deltaX) < 45 || Math.abs(deltaX) <= Math.abs(deltaY) * 1.25) return;
            suppressBannerClick = true;
            showBanner(bannerIndex + (deltaX < 0 ? 1 : -1));
            syncBannerTimer();
        });
        track.addEventListener('pointercancel', function () { gesture = null; });
        track.addEventListener('click', function (event) {
            if (!suppressBannerClick) return;
            event.preventDefault();
            event.stopPropagation();
            suppressBannerClick = false;
        }, true);

        syncBannerTimer();
    }

    function revealFirstProduct() {
        const section = document.querySelector('#featuredSection:not([hidden]):has(.tish-circle-card)')
            || document.getElementById('menuCatalog');
        window.TishMenuCinematic?.revealFirstCard(section);
    }

    const intro = document.getElementById('intro');
    if (intro) {
        const mode = intro.dataset.mode;
        const key = 'tish_menu_intro_seen_' + CM.LOCATION_CODE + '_reel_v2';
        const hasSeenIntro = function () {
            try {
                return sessionStorage.getItem(key) === '1'
                    || (mode === 'first_visit' && localStorage.getItem(key) === '1');
            } catch (error) { return false; }
        };
        const hideIntro = function () {
            try {
                sessionStorage.setItem(key, '1');
                if (mode === 'first_visit') localStorage.setItem(key, '1');
            } catch (error) { /* Storage may be disabled. */ }
            document.documentElement.classList.remove('cm-intro-open');
            intro.querySelector('video')?.pause();
            const opening = window.TishMenuCinematic?.openBooth(intro);
            if (opening) {
                opening.then(() => {
                    intro.remove();
                    revealFirstProduct();
                });
            } else {
                intro.classList.add('hide');
                window.setTimeout(() => intro.remove(), 500);
                revealFirstProduct();
            }
            document.querySelector('main.menu-area')?.focus({preventScroll:true});
        };
        if (hasSeenIntro() || document.documentElement.classList.contains('cm-skip-menu-intro')) {
            intro.remove();
        } else {
            const reel = document.getElementById('introReel');
            const enter = document.getElementById('introEnter');
            let startupTimeout;
            let revealDeadline;
            let revealed = false;
            let dismissed = false;
            let frameObserver;
            // The complete slogan first appears at this cue in menu-reel.mp4.
            const orderButtonCue = 6.2;

            function alignOrderButton() {
                if (!reel.videoWidth || !reel.videoHeight || !reel.clientWidth || !reel.clientHeight) return;

                // Match the stained-glass pane, above “Hear it / Feel it”;
                // object-fit:cover with object-position:center bottom may crop edges.
                const scale = Math.max(reel.clientWidth / reel.videoWidth, reel.clientHeight / reel.videoHeight);
                const fittedWidth = reel.videoWidth * scale;
                const fittedHeight = reel.videoHeight * scale;
                const preferredX = (reel.clientWidth - fittedWidth) / 2 + fittedWidth * .66;
                const preferredY = reel.clientHeight - fittedHeight + fittedHeight * .59;
                const halfWidth = enter.offsetWidth / 2;
                const halfHeight = enter.offsetHeight / 2;
                const insetX = halfWidth + 10;
                const insetY = halfHeight + 12;
                intro.style.setProperty('--intro-order-x',
                    Math.max(insetX, Math.min(reel.clientWidth - insetX, preferredX)) + 'px');
                intro.style.setProperty('--intro-order-y',
                    Math.max(insetY, Math.min(reel.clientHeight - insetY, preferredY)) + 'px');
            }

            function revealOrderButton() {
                if (revealed || dismissed) return;
                revealed = true;
                window.clearTimeout(startupTimeout);
                window.clearTimeout(revealDeadline);
                enter.hidden = false;
                alignOrderButton();
                enter.focus({preventScroll:true});
            }

            document.documentElement.classList.add('cm-intro-open');
            const dismissIntro = () => {
                if (dismissed) return;
                dismissed = true;
                window.clearTimeout(startupTimeout);
                window.clearTimeout(revealDeadline);
                frameObserver?.disconnect();
                hideIntro();
            };
            enter.addEventListener('click', dismissIntro, {once:true});
            document.getElementById('introSkip')?.addEventListener('click', dismissIntro, {once:true});

            if (reducedMotion.matches) {
                revealOrderButton();
            } else {
                reel.addEventListener('playing', () => {
                    window.clearTimeout(startupTimeout);
                    intro.classList.add('has-reel-frame');
                    alignOrderButton();
                });
                reel.addEventListener('loadedmetadata', alignOrderButton, {once:true});
                if ('ResizeObserver' in window) {
                    frameObserver = new ResizeObserver(alignOrderButton);
                    frameObserver.observe(reel);
                }

                function checkOrderButtonCue(time) {
                    if (time >= orderButtonCue && !dismissed) {
        enter.click();
    }
                }

                if (typeof reel.requestVideoFrameCallback === 'function') {
                    const watchFrame = (_, frame) => {
                        checkOrderButtonCue(frame.mediaTime);
                        if (!revealed && !dismissed) reel.requestVideoFrameCallback(watchFrame);
                    };
                    reel.requestVideoFrameCallback(watchFrame);
                } else {
                    reel.addEventListener('timeupdate', () => checkOrderButtonCue(reel.currentTime));
                }
                
// TISH-AUTO-ENTRY-V13
reel.loop = false;

reel.addEventListener('ended', () => {
    if (!dismissed) enter.click();
}, {once:true});

if (reel.ended && !dismissed) {
    enter.click();
}

                reel.addEventListener('error', () => {
                    reel.hidden = true;
                    intro.classList.remove('has-reel-frame');
                    revealOrderButton();
                }, {once:true});
                reel.hidden = false;
                

// TISH-AUDIO-V137

let audioAttempt = 0;

reel.defaultMuted = false;
reel.removeAttribute('muted');
reel.muted = false;
reel.volume = 1;

function enableIntroAudio(event){

    if(!event.isTrusted || dismissed ||
       !intro.isConnected)return;

    if(event.target.closest('#introSkip,#introEnter'))return;

    if(!reel.muted && !reel.paused)return;

    const attempt = ++audioAttempt;

    reel.muted = false;
    reel.defaultMuted = false;
    reel.volume = 1;

    if(reel.readyState >= 1){
        reel.currentTime = 0;
    }

    clearTimeout(revealDeadline);

    revealDeadline = setTimeout(
        revealOrderButton,8500
    );

    reel.play().then(()=>{

        if(attempt !== audioAttempt)return;

        console.info('[TISH] Intro audio enabled');

        removeIntroAudioListeners();

    }).catch(error=>{

        if(attempt !== audioAttempt || dismissed)return;

        console.warn('[TISH] Audio:',error.name);

        reel.muted = true;
        reel.play().catch(()=>{});
    });
}

function removeIntroAudioListeners(){

    document.removeEventListener(
        'click',enableIntroAudio,true
    );

    document.removeEventListener(
        'keydown',enableIntroAudio,true
    );
}

document.addEventListener(
    'click',enableIntroAudio,true
);

document.addEventListener(
    'keydown',enableIntroAudio,true
);

reel.addEventListener('pause',()=>{
    if(dismissed)removeIntroAudioListeners();
});

reel.addEventListener(
    'ended',removeIntroAudioListeners,{once:true}
);

if (!reel.src) reel.src = reel.dataset.src;
                startupTimeout = window.setTimeout(revealOrderButton, 3000);
                revealDeadline = window.setTimeout(revealOrderButton, 8500);
                // Try audible playback first.
                const initialAudioAttempt = ++audioAttempt;

                reel.play().catch(async (error) => {

                    if (dismissed ||
                        initialAudioAttempt !== audioAttempt)return;

                    console.warn(
                        '[TISH] Initial autoplay:',error.name
                    );

                    reel.muted = true;

                    try {
                        await reel.play();
                        return;
                    } catch (_) {}

                    if(initialAudioAttempt !== audioAttempt)return;

                    if (dismissed) return;
                    if (reel.error) {
                        revealOrderButton();
                        return;
                    }
                    revealOrderButton();
                });
            }
        }
    }

    render();
    if (intro?.isConnected) {
        const firstPhoto = document.querySelector('#featuredGrid [data-offset="0"] img.tish-circle-photo, #productGrid .tish-circle-card:first-child img.tish-circle-photo');
        if (firstPhoto) firstPhoto.loading = 'eager';
    } else {
        revealFirstProduct();
    }
})();
