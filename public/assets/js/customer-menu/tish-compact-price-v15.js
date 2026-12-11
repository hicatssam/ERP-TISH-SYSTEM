
/* TISH-COMPACT-CART-V152 */
(function(){
    'use strict';

    const icon = `<svg viewBox="0 0 24 24"
      fill="none" stroke="currentColor"
      stroke-width="2" stroke-linecap="round"
      stroke-linejoin="round" aria-hidden="true">
      <path d="M2 3h3l3 13h11l3-10H6"/>
      <path d="M11 10h6M14 7v6"/>
      <circle cx="10" cy="21" r="1"/>
      <circle cx="19" cy="21" r="1"/>
    </svg>`;

    function update(card){

        const price=card.querySelector('.tish-circle-price');
        const add=card.querySelector('.tish-circle-add');

        if(!price || !add)return;

        const original=price.textContent.trim();

        const display=original.replace(
            /(\d+)\.(\d+)/g,
            (_,whole,decimal)=>{
                const d=decimal.replace(/0+$/,'');
                return d ? whole+'.'+d : whole;
            }
        );

        if(!display || !/\d/.test(display))return;

        card.classList.remove('tish-price-v15');
        card.classList.add('tish-price-v152');

        price.style.setProperty(
            'display','none','important'
        );

        const current=add.querySelector('.tish-v152-value');

        if(current && current.textContent===display)return;

        const label=add.getAttribute('aria-label')
            || add.textContent.trim()
            || 'Add to cart';

        const value=document.createElement('span');
        value.className='tish-v152-value';
        value.textContent=display;

        const basket=document.createElement('span');
        basket.className='tish-v152-cart';
        basket.innerHTML=icon;

        add.replaceChildren(value,basket);
        add.setAttribute('aria-label',label);
    }

    document.addEventListener('click',event=>{
        const add=event.target.closest(
            '.tish-price-v152 .tish-circle-add'
        );

        if(!add || add.disabled ||
           add.getAttribute('aria-disabled')==='true')return;

        const basket=add.querySelector('.tish-v152-cart');

        if(!basket || !basket.animate ||
           matchMedia('(prefers-reduced-motion: reduce)').matches)return;

        basket.getAnimations().forEach(a=>a.cancel());

        basket.animate([
            {transform:'scale(1)'},
            {transform:'translateY(-5px) rotate(-15deg) scale(1.3)'},
            {transform:'rotate(10deg) scale(1.08)'},
            {transform:'scale(1)'}
        ],{
            duration:450,
            easing:'ease-out'
        });
    },true);

    let pending=false;

    function refresh(){
        if(pending)return;
        pending=true;

        requestAnimationFrame(()=>{
            pending=false;
            document.querySelectorAll('.tish-circle-card')
                .forEach(update);
        });
    }

    function start(){
        refresh();
        new MutationObserver(refresh).observe(document.body,{
            childList:true,
            subtree:true,
            characterData:true
        });
    }

    if(document.readyState==='loading'){
        document.addEventListener('DOMContentLoaded',start);
    }else{
        start();
    }
})();
