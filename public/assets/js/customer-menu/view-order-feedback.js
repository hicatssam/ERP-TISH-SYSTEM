/* "How was your order?" on the tracking page, once the order was received. */
(function () {
    const box = document.getElementById('tishFeedback');
    const form = document.getElementById('tishFeedbackForm');
    const more = document.getElementById('tishFeedbackMore');
    const reasons = document.getElementById('tishFeedbackReasons');
    const message = document.getElementById('tishFeedbackMessage');
    const say = text => window.CustomerMenuI18n?.t(text) ?? text;
    const invited = new URLSearchParams(location.search).get('rate') === '1';
    let sent = false;
    let scrolled = false;

    function update(data) {
        if (sent || !data) return;
        box.hidden = !data.feedback?.open;
        if (!box.hidden && invited && !scrolled) {
            scrolled = true;
            // The status window opens by itself over the page; the customer came to answer.
            document.getElementById('tishPopupDismiss')?.click();
            box.scrollIntoView({block: 'center'});
        }
    }

    form.addEventListener('change', () => {
        const rating = Number(form.elements.rating.value);
        form.dataset.rating = rating;
        more.hidden = !rating;
        reasons.hidden = rating > 3;
    });

    form.addEventListener('submit', async event => {
        event.preventDefault();
        const rating = Number(form.elements.rating.value);
        const button = form.querySelector('button');
        if (!rating || button.disabled) return;
        button.disabled = true;
        message.textContent = '';
        try {
            const response = await fetch(window.TishMenuData.feedback.url, {
                method: 'POST',
                credentials: 'same-origin',
                headers: {Accept: 'application/json', 'Content-Type': 'application/json', 'X-CSRF-TOKEN': window.TishMenuData.feedback.csrf},
                body: JSON.stringify({
                    rating,
                    reasons: rating > 3 ? [] : [...form.querySelectorAll('[name=reasons]:checked')].map(input => input.value),
                    note: form.elements.note.value.trim(),
                }),
            });
            if (!response.ok) throw new Error(String(response.status));
            sent = true;
            form.hidden = true;
            message.textContent = say(rating > 3 ? 'شكرًا! وصل رأيك إلى المدير.' : 'نعتذر عمّا حدث. وصل رأيك إلى المدير وسنعمل على إصلاحه.');
        } catch (error) {
            message.textContent = say('تعذر إرسال التقييم. جرّب مرة ثانية.');
            button.disabled = false;
        }
    });

    document.addEventListener('tish:tracking', event => update(event.detail));
    update(window.tishLatestTracking);
})();
