/* Hide only the redundant section heading on products page. */
(function () {
    function hideMealSectionHeading() {
        const section = document.getElementById('tishMealSchedule');
        if (!section) return;

        section.querySelectorAll('h1,h2,h3,h4,strong,span').forEach(el => {
            if (el.closest('.tish-meal-card')) return;

            const label = el.textContent.trim().replace(/\s+/g,' ');

            if ([
                'وجبات اليوم',
                "Today's meals",
                "Today’s meals",
                'Meals today',
                'Daily meals'
            ].includes(label)) {
                el.style.setProperty('display','none','important');

                const parent = el.parentElement;

                if (
                    parent &&
                    parent !== section &&
                    !parent.querySelector('a,button,input,.tish-meal-card') &&
                    parent.textContent.trim().replace(/\s+/g,' ') === label
                ) {
                    parent.style.setProperty('display','none','important');
                }
            }
        });
    }

    if (document.readyState === 'loading') {
        document.addEventListener('DOMContentLoaded', hideMealSectionHeading);
    } else {
        hideMealSectionHeading();
    }
})();
