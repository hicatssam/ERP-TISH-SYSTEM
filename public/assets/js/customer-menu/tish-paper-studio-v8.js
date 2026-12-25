
(function(){

    'use strict';

    let scheduled = false;

    function apply(){

        const product = window.CustomerMenu?.PRODUCTS?.find(
            p => Number(p.id) === 169
        );

        if(!product || typeof product.image !== 'string'
            || !product.image) return;

        const source = new URL(
            product.image,location.origin
        );

        if(source.origin !== location.origin) return;

        document.querySelectorAll(
            '.tish-circle-card[data-id="169"]'
        ).forEach(card=>{

            if(card.dataset.studio === 'original'
                || card.dataset.studioLoading === '1') return;

            const img = card.querySelector(
                '.tish-circle-image img'
            );

            // Only a cut-out is replaced: a card with the plain photo already has it.
            if(!img || !img.classList.contains('tish-photo-cutout')) return;

            card.dataset.studioLoading = '1';

            const original = new Image();

            original.onload = ()=>{

                delete card.dataset.studioLoading;

                if(!card.isConnected) return;

                card.dataset.studio = 'original';

                img.classList.remove('tish-photo-cutout');
                img.removeAttribute('srcset');
                img.removeAttribute('sizes');
                img.src = source.href;
            };

            original.onerror = ()=>{
                delete card.dataset.studioLoading;
            };

            original.src = source.href;
        });
    }

    function schedule(){

        if(scheduled) return;

        scheduled = true;

        requestAnimationFrame(()=>{
            scheduled = false;
            apply();
        });
    }

    function init(){

        apply();

        new MutationObserver(schedule).observe(
            document.body,
            {childList:true,subtree:true}
        );
    }

    if(document.readyState==='loading'){
        document.addEventListener('DOMContentLoaded',init);
    }else{
        init();
    }

})();
