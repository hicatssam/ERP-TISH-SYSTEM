(function () {
    const bar = document.getElementById('tishCatBar');
    const categories = document.getElementById('categories');
    if (!bar || !categories) return;
    const track = bar.firstElementChild;
    const buttons = Array.from(bar.querySelectorAll('[data-bar-cat]'));

    function sync() {
        const current = categories.querySelector('[data-cat].active')?.dataset.cat || 'all';
        buttons.forEach(function (button) {
            const active = button.dataset.barCat === current;
            if (button.getAttribute('aria-pressed') === String(active)) return;
            button.setAttribute('aria-pressed', String(active));
            // Move the strip itself only; scrollIntoView could move the page.
            if (active) track.scrollBy({ left: button.getBoundingClientRect().left + button.offsetWidth / 2 - innerWidth / 2 });
        });
    }

    bar.addEventListener('click', function (event) {
        const button = event.target.closest('[data-bar-cat]');
        if (!button) return;
        Array.from(categories.querySelectorAll('[data-cat]'))
            .find(item => item.dataset.cat === button.dataset.barCat)?.click();
        sync();
        document.getElementById('productGrid')?.scrollIntoView({ block: 'start' });
    });

    new MutationObserver(sync).observe(categories, { subtree: true, attributes: true, attributeFilter: ['class'] });
    new IntersectionObserver(function ([entry]) {
        const show = !entry.isIntersecting && entry.boundingClientRect.bottom <= 0;
        bar.classList.toggle('is-visible', show);
        bar.inert = !show;
        if (show) sync();
    }).observe(categories);
    sync();

    // A mouse cannot swipe: both strips are dragged by it, and the round one gets two arrows.
    // Touch screens keep their own scrolling and get nothing extra.
    if (!matchMedia('(hover: hover) and (pointer: fine)').matches) return;

    [categories, track].forEach(function (strip) {
        let from = null;
        let dragged = false;
        strip.addEventListener('pointerdown', function (event) {
            dragged = false;
            if (event.pointerType !== 'mouse' || event.button !== 0 || strip.scrollWidth <= strip.clientWidth) return;
            from = { x: event.clientX, left: strip.scrollLeft };
        });
        window.addEventListener('pointermove', function (event) {
            if (!from) return;
            if (!(event.buttons & 1)) { stop(); return; }
            const moved = event.clientX - from.x;
            if (!dragged && Math.abs(moved) < 6) return;
            dragged = true;
            strip.classList.add('is-dragged');
            strip.scrollLeft = from.left - moved;
        });
        function stop() {
            from = null;
            strip.classList.remove('is-dragged');
        }
        window.addEventListener('pointerup', stop);
        window.addEventListener('pointercancel', stop);
        strip.addEventListener('dragstart', function (event) { event.preventDefault(); });
        // Letting go over a category after a drag must not choose it.
        strip.addEventListener('click', function (event) {
            if (!dragged) return;
            dragged = false;
            event.preventDefault();
            event.stopPropagation();
        }, true);
    });

    const arrows = document.createElement('div');
    arrows.className = 'tish-cat-arrows';
    const english = document.documentElement.lang === 'en';
    const [left, right] = [[-1, 'left', 'fa-chevron-left', english ? 'Categories to the left' : 'التصنيفات على اليسار'],
        [1, 'right', 'fa-chevron-right', english ? 'Categories to the right' : 'التصنيفات على اليمين']].map(function ([way, side, icon, label]) {
        const button = document.createElement('button');
        button.type = 'button';
        button.className = `is-${side}`;
        button.hidden = true;
        button.setAttribute('aria-label', label);
        button.innerHTML = `<i class="fa-solid ${icon}" aria-hidden="true"></i>`;
        button.addEventListener('click', function () {
            categories.scrollBy({ left: way * categories.clientWidth * 0.7, behavior: matchMedia('(prefers-reduced-motion: reduce)').matches ? 'auto' : 'smooth' });
        });
        arrows.append(button);
        return button;
    });
    categories.after(arrows);

    function place() {
        // Measured by where the ends are, so it is right in both directions of writing.
        const box = categories.getBoundingClientRect();
        const ends = Array.from(categories.querySelectorAll('[data-cat]')).map(item => item.getBoundingClientRect());
        left.hidden = !(Math.min(...ends.map(end => end.left)) < box.left - 8);
        right.hidden = !(Math.max(...ends.map(end => end.right)) > box.right + 8);
        const picture = categories.querySelector('.cat-visual')?.getBoundingClientRect();
        if (picture) arrows.style.setProperty('--tish-cat-middle', `${Math.round(picture.top + picture.height / 2 - arrows.getBoundingClientRect().top)}px`);
        categories.classList.toggle('can-drag', !left.hidden || !right.hidden);
    }
    let waiting = 0;
    categories.addEventListener('scroll', function () {
        cancelAnimationFrame(waiting);
        waiting = requestAnimationFrame(place);
    }, { passive: true });
    new ResizeObserver(place).observe(categories);
})();
