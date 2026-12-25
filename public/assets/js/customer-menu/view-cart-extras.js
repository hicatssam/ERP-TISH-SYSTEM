(function(){

    const root=document.getElementById('cartItems');
    if(!root)return;

    function formatMoney(text){
        return text.replace(
            /(\d+)\.(\d+)/g,
            (_,whole,decimal)=>{
                const d=decimal.replace(/0+$/,'');
                return d?whole+'.'+d:whole;
            }
        );
    }

    function formatElement(el){
        if(!el)return;
        const before=el.textContent;
        const after=formatMoney(before);

        if(before!==after){
            el.textContent=after;
        }
    }

    function refresh(){

        root.querySelectorAll('.cart-row').forEach(row=>{

            const price=row.querySelector(
                '.tish-cart-line-price'
            );

            const inc=row.querySelector('[data-inc]');
            const dec=row.querySelector('[data-dec]');
            const remove=row.querySelector('[data-remove]');

            const info=price?.parentElement;
            const qty=inc?.parentElement;

            if(info && info!==row){
                info.classList.add('tish-v17-info');
            }

            if(qty && qty!==row && qty.contains(dec)){
                qty.classList.add('tish-v17-qty');
            }

            if(remove && remove.parentElement!==row){
                row.appendChild(remove);
            }

            formatElement(price);
        });

        formatElement(
            document.getElementById('cartTotal')
        );
    }

    let pending=false;

    function schedule(){
        if(pending)return;
        pending=true;

        requestAnimationFrame(()=>{
            pending=false;
            refresh();
        });
    }

    refresh();

    new MutationObserver(schedule).observe(root,{
        childList:true,
        subtree:true,
        characterData:true
    });

    const total=document.getElementById('cartTotal');

    if(total){
        new MutationObserver(schedule).observe(total,{
            childList:true,
            characterData:true,
            subtree:true
        });
    }

})();
