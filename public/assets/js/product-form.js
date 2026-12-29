(() => {
    'use strict';

    function imageError(file) {
        if (!file) return '';
        if (file.size > 2 * 1024 * 1024) {
            return 'حجم صورة المنتج يجب ألا يتجاوز 2 ميجابايت. اختر صورة أصغر.';
        }
        const allowedTypes = ['image/jpeg', 'image/png', 'image/webp'];
        const allowedName = /\.(jpe?g|png|webp)$/i.test(file.name || '');
        if ((file.type && !allowedTypes.includes(file.type)) || (!file.type && !allowedName)) {
            return 'صيغة الصورة يجب أن تكون JPEG أو JPG أو PNG أو WebP.';
        }
        return '';
    }

    // Shows the chosen motion in the same round shape before it is saved.
    function setUpMotion(box) {
        const disc = box.querySelector('[data-motion-disc]');
        const choice = box.querySelector('[data-motion-choice]');
        const file = box.querySelector('[data-motion-file]');
        const error = box.querySelector('[data-motion-error]');
        let address = '';

        function show(source, isVideo) {
            disc.replaceChildren();
            if (!source) {
                disc.textContent = 'بدون حركة';
                return;
            }
            const view = document.createElement(isVideo ? 'video' : 'img');
            if (isVideo) {
                view.muted = view.loop = view.autoplay = view.playsInline = true;
            } else {
                view.alt = '';
            }
            view.src = source;
            disc.append(view);
        }

        function refresh() {
            if (address) URL.revokeObjectURL(address);
            address = '';
            const chosen = file.files?.[0];
            const message = chosen && chosen.size > 40 * 1024 * 1024
                ? 'حجم الصورة المتحركة يجب ألا يتجاوز 40 ميجابايت.' : '';
            file.setCustomValidity(message);
            error.textContent = message;
            error.hidden = !message;
            if (chosen && !message) {
                address = URL.createObjectURL(chosen);
                show(address, chosen.type.startsWith('video/'));
            } else {
                show(choice.selectedOptions[0]?.dataset.src, true);
            }
        }

        choice.addEventListener('change', () => { file.value = ''; refresh(); });
        file.addEventListener('change', refresh);
        show(choice.selectedOptions[0]?.dataset.src, true);
    }

    document.addEventListener('DOMContentLoaded', () => {
        document.querySelectorAll('[data-product-motion]').forEach(setUpMotion);
        document.querySelectorAll('.product-form-shell').forEach(shell => {
            const form = shell.closest('form');
            const input = shell.querySelector('[data-product-image]');
            const error = shell.querySelector('[data-product-image-error]');
            if (!form || !input || !error) return;

            function validateImage() {
                const message = imageError(input.files?.[0]);
                input.setCustomValidity(message);
                input.setAttribute('aria-invalid', message ? 'true' : 'false');
                error.textContent = message;
                error.hidden = !message;
                return !message;
            }

            input.addEventListener('change', validateImage);
            form.addEventListener('submit', event => {
                if (!validateImage()) {
                    event.preventDefault();
                    error.scrollIntoView({ behavior: 'smooth', block: 'center' });
                    input.focus();
                }
            });
            input.addEventListener('invalid', () => {
                if (!error.hidden) error.scrollIntoView({ behavior: 'smooth', block: 'center' });
            });

            const summary = form.querySelector('[data-product-errors]');
            if (summary) {
                // Run after the Products page has reopened its creation modal.
                requestAnimationFrame(() => {
                    summary.scrollIntoView({ block: 'center' });
                    summary.focus({ preventScroll: true });
                });
            }
        });
    });
})();
