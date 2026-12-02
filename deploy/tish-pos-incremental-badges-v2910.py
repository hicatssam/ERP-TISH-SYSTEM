#!/usr/bin/env python3
"""TISH V29.10 - update existing product quantity badges instead of rebuilding the catalog on cart edits."""
import argparse,shutil,subprocess,tempfile,re
from pathlib import Path
from datetime import datetime
FILE=Path('resources/views/restaurant/pos/index.blade.php')
MARK='TISH-POS-INCREMENTAL-BADGES-V2910'
ANIMATION="\n        // TISH-POS-CART-ADDITION-FEEDBACK-V292\n        const tishCurrentProductQty = new Map();\n        for (const item of cart.values()) {\n            const key = String(item.id);\n            tishCurrentProductQty.set(key, (tishCurrentProductQty.get(key) || 0) + (Number(item.quantity) || 0));\n        }\n        const tishPreviousProductQty = renderCart.tishPreviousProductQty;\n        renderCart.tishPreviousProductQty = tishCurrentProductQty;\n        if (tishPreviousProductQty && !window.matchMedia('(prefers-reduced-motion: reduce)').matches) {\n            for (const card of productGrid.querySelectorAll('.rb-product-card[data-product-id]')) {\n                const key = String(card.dataset.productId);\n                if ((tishCurrentProductQty.get(key) || 0) <= (tishPreviousProductQty.get(key) || 0)) continue;\n                const badge = card.querySelector('.rb-product-qty-badge:not([hidden])');\n                if (badge && typeof badge.animate === 'function') {\n                    badge.animate([{transform:'scale(.84)'},{transform:'scale(1.13)'},{transform:'scale(1)'}],\n                        {duration:220,easing:'ease-out'});\n                }\n            }\n        }\n"
HELPER="\n    // TISH-POS-INCREMENTAL-BADGES-V2910\n    function tishProductQuantities() {\n        const quantities = new Map();\n        for (const item of cart.values()) {\n            const id = String(item.id);\n            quantities.set(id, (quantities.get(id) || 0) + (Number(item.quantity) || 0));\n        }\n        return quantities;\n    }\n    function tishCatalogRenderState() {\n        return [products, products.length, matchingTotal, hasMoreProducts, catalogLoading, catalogError, activeCategory];\n    }\n    function tishRefreshProductBadges() {\n        const quantities = tishProductQuantities();\n        const previous = renderCart.tishPreviousProductQty;\n        const state = tishCatalogRenderState();\n        const oldState = renderProducts.tishCatalogState;\n        const cards = productGrid.querySelectorAll('.rb-product-card[data-product-id]');\n        // Catalogue changes still use the original full renderer; only cart-only\n        // updates keep the existing cards/images, focus and scroll position.\n        if (!oldState || state.some((value,index)=>value!==oldState[index])\n            || cards.length!==products.length\n            || Array.from(cards).some((card,index)=>card.dataset.productId!==String(products[index].id)\n                || !card.querySelector('.rb-product-qty-badge'))) {\n            renderProducts(quantities);\n        }\n        const reduceMotion = window.matchMedia('(prefers-reduced-motion: reduce)').matches;\n        for (const card of productGrid.querySelectorAll('.rb-product-card[data-product-id]')) {\n            const id = String(card.dataset.productId);\n            const qty = quantities.get(id) || 0;\n            const badge = card.querySelector('.rb-product-qty-badge');\n            if (!badge) continue;\n            const label = qty > 0 ? String(qty) : '';\n            if (badge.textContent.trim() !== label) badge.textContent = label;\n            if (badge.hidden !== (qty<=0)) badge.hidden = qty<=0;\n            if (!reduceMotion && previous && qty>(previous.get(id)||0) && typeof badge.animate==='function') {\n                badge.animate([{transform:'scale(.84)'},{transform:'scale(1.13)'},{transform:'scale(1)'}],\n                    {duration:220,easing:'ease-out'});\n            }\n        }\n        renderCart.tishPreviousProductQty = quantities;\n    }\n"
def once(s,a,b):
    if s.count(a)!=1:raise SystemExit('STOP: expected one anchor: '+a[:140])
    return s.replace(a,b,1)
def patch(s):
    if MARK in s:return s
    if 'TISH-POS-CART-ADDITION-FEEDBACK-V292' not in s:raise SystemExit('STOP: V29.2 quantity feedback missing')
    a='function renderProducts() {'
    s=once(s,a,HELPER+'\n    function renderProducts(quantities = tishProductQuantities()) {\n        renderProducts.tishCatalogState = tishCatalogRenderState();')
    a="""const qty = [...cart.values()]
                .filter(item => Number(item.id) === Number(product.id))
                .reduce((total, item) => total + Number(item.quantity), 0);"""
    s=once(s,a,'const qty = quantities.get(String(product.id)) || 0;')
    start=s.index('function renderCart() {')
    end=s.index('function addProduct(',start)
    part=s[start:end]
    part=once(part,ANIMATION.strip(),'// Product quantity feedback is updated in-place by V29.10.')
    part=once(part,'renderProducts();','tishRefreshProductBadges();')
    return s[:start]+part+s[end:]
def main():
    ap=argparse.ArgumentParser()
    ap.add_argument('--root',default='/home/user/htdocs/srv2185190.hstgr.cloud')
    ap.add_argument('--check',action='store_true')
    args=ap.parse_args();root=Path(args.root).resolve();p=root/FILE
    old=p.read_text(encoding='utf-8');new=patch(old)
    if old==new:print('ALREADY INSTALLED');return
    node=shutil.which('node')
    if node:
        test=r"""
const cart = new Map([['a',{id:4,quantity:2}],['b',{id:4,quantity:3}],['c',{id:8,quantity:1}]]);
const q=tishProductQuantities();
if(q.get('4')!==5 || q.get('8')!==1 || q.size!==2)throw new Error('Quantity aggregation mismatch');
cart.clear();
if(tishProductQuantities().size!==0)throw new Error('Empty cart mismatch');
console.log('PASS: quantity aggregation and empty cart');
"""
        with tempfile.NamedTemporaryFile(mode='w',suffix='.js',encoding='utf-8') as t:
            t.write(HELPER+'\n'+test);t.flush();subprocess.run([node,'--check',t.name],check=True);subprocess.run([node,t.name],check=True)
    else:print('NOTE: Node unavailable; JS tests skipped')
    print('PASS: existing cart render, product badge and V29.2 animation anchors')
    if args.check:print('CHECK ONLY - no changes');return
    backup=Path('/root/tish-backups/pos-incremental-badges-v2910-'+datetime.now().strftime('%Y%m%d-%H%M%S-%f'))
    dest=backup/FILE;dest.parent.mkdir(parents=True,exist_ok=True);shutil.copy2(p,dest)
    artisan=['sudo','-u','user','/usr/bin/php8.5','-d','date.timezone=UTC','artisan']
    try:
        p.write_text(new,encoding='utf-8')
        subprocess.run(artisan+['view:cache'],cwd=root,check=True)
    except BaseException:
        shutil.copy2(dest,p)
        subprocess.run(artisan+['view:clear'],cwd=root,check=False)
        subprocess.run(artisan+['view:cache'],cwd=root,check=False)
        raise
    print('SUCCESS: TISH POS INCREMENTAL BADGES V29.10')
    print('SUCCESS: Cart-only updates retain existing product cards and images')
    print('SUCCESS: Single-pass quantity aggregation; full catalog refresh preserved')
    print('NO DATABASE, PAYMENT, CART TOTAL, RECOVERY OR QR ALARM CHANGES')
    print('BACKUP:',backup)
if __name__=='__main__':main()
