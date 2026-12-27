// The holiday lights twinkle only where the customer is looking. Lights further down
// the page stand still, so a phone does not spend its battery on what nobody sees.
(()=>{
    'use strict';
    if(!('IntersectionObserver' in window))return;
    const wanted='.tish-circle-card,.season-string,.season-foot,.season-year';
    const seen=new WeakSet();
    const near=new IntersectionObserver(entries=>{
        for(const entry of entries)entry.target.classList.toggle('is-lit',entry.isIntersecting);
    },{rootMargin:'60px'});
    let waiting=0;
    const look=()=>{
        waiting=0;
        document.querySelectorAll(wanted).forEach(item=>{if(!seen.has(item)){seen.add(item);near.observe(item);}});
    };
    const start=()=>{
        look();
        // Cards are drawn again on a search or another section.
        new MutationObserver(changes=>{
            if(!waiting&&changes.some(change=>[...change.addedNodes].some(node=>node.nodeType===1)))waiting=requestAnimationFrame(look);
        }).observe(document.body,{childList:true,subtree:true});
    };
    if(document.readyState==='loading')document.addEventListener('DOMContentLoaded',start,{once:true});else start();
})();
