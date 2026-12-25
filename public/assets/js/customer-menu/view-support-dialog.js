(function(){
    const open = document.getElementById('tishSupportOpen');
    const dialog = document.getElementById('tishSupportDialog');
    const close = document.getElementById('tishSupportClose');
    if (!open || !dialog || !close) return;
    let oldOverflow = '';
    open.addEventListener('click', function(){
        if (dialog.open) return;
        dialog.showModal();
        oldOverflow = document.documentElement.style.overflow;
        document.documentElement.style.overflow = 'hidden';
        open.setAttribute('aria-expanded','true');
    });
    close.addEventListener('click', function(){ dialog.close(); });
    dialog.addEventListener('click', function(event){
        if (event.target !== dialog) return;
        const r = dialog.getBoundingClientRect();
        if (event.clientX < r.left || event.clientX > r.right || event.clientY < r.top || event.clientY > r.bottom) dialog.close();
    });
    dialog.addEventListener('close', function(){
        document.documentElement.style.overflow = oldOverflow;
        open.setAttribute('aria-expanded','false');
        open.focus({preventScroll:true});
    });
})();
