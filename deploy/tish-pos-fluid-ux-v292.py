#!/usr/bin/env python3
"""TISH V29.1/29.2: larger cart workspace and existing quantity badge feedback."""
import argparse, re, shutil, subprocess
from pathlib import Path
from datetime import datetime
FILE=Path('resources/views/restaurant/pos/index.blade.php')
MARKER='TISH-POS-FLUID-UX-V292'
CSS="\n<style>\n/* TISH-POS-FLUID-UX-V292 */\n#rbPosRoot .rb-product-card:has(.rb-product-qty-badge:not([hidden])) {\n    border-color:#15803d!important;\n    box-shadow:inset 0 0 0 1px #15803d!important;\n}\n#rbPosRoot .rb-product-card .rb-product-qty-badge:not([hidden]){\n    background:#15803d!important;\n    color:white!important;\n    font-size:13px!important;\n    min-width:28px!important;\n    height:28px!important;\n    z-index:2;\n}\n#rbPosRoot .rb-cart-empty {\n    min-height:78px!important;\n    height:auto!important;\n    padding:8px 6px!important;\n    gap:4px!important;\n}\n#rbPosRoot .rb-cart-empty[hidden]{display:none!important}\n#rbPosRoot .rb-cart-empty-icon {\n    width:32px!important;height:32px!important;margin:0!important;\n}\n#rbPosRoot .rb-cart-empty-icon svg{width:22px!important;height:22px!important}\n#rbPosRoot .rb-cart-empty strong{font-size:13px!important}\n#rbPosRoot .rb-cart-empty span{font-size:11px!important}\n#rbPosRoot .rb-cart-item-name{min-width:0;overflow-wrap:anywhere}\n#rbPosRoot .rb-cart-item-price-line{flex-wrap:wrap}\n@media(min-width:821px) and (min-height:650px){\n    #rbPosRoot .rb-order-panel {\n        display:flex!important;flex-direction:column!important;\n        min-height:0!important;overflow-y:auto!important;overscroll-behavior:contain;\n    }\n    #rbPosRoot .rb-order-top-controls{\n        flex:0 0 auto!important;padding:6px 10px!important;\n    }\n    #rbPosRoot .rb-order-title-row{flex:0 0 auto!important;padding:6px 10px!important}\n    #rbPosRoot .rb-order-card {\n        display:flex!important;flex-direction:column!important;\n        flex:1 1 auto!important;min-height:0!important;overflow:visible!important;\n    }\n    #rbPosRoot #rbCartScroll {\n        flex:1 1 0!important;min-height:112px!important;max-height:none!important;\n        overflow-y:auto!important;overscroll-behavior:contain;\n        padding:0 10px!important;\n    }\n    #rbPosRoot .rb-cart-empty:not([hidden]){min-height:100%!important}\n    #rbPosRoot .rb-more-details {\n        flex:0 0 auto!important;min-height:34px!important;\n        margin:4px 10px!important;padding:6px 9px!important;\n    }\n    #rbPosRoot .rb-summary {\n        flex:0 0 auto!important;padding:4px 10px!important;\n    }\n    #rbPosRoot .rb-summary-row{\n        padding-block:2px!important;margin:0!important;line-height:1.5!important;\n    }\n    #rbPosRoot .rb-summary-total {\n        padding:7px 10px!important;margin-top:4px!important;\n    }\n    #rbPosRoot .rb-order-actions {\n        flex:0 0 auto!important;position:static!important;\n        display:grid!important;grid-template-columns:repeat(2,minmax(0,1fr))!important;\n        gap:6px!important;padding:6px 10px!important;\n    }\n    #rbPosRoot .rb-order-actions .rb-action{\n        min-height:43px!important;width:100%!important;padding:6px!important;\n    }\n}\n</style>\n"
ANIMATION="\n        // TISH-POS-CART-ADDITION-FEEDBACK-V292\n        const tishCurrentProductQty = new Map();\n        for (const item of cart.values()) {\n            const key = String(item.id);\n            tishCurrentProductQty.set(key, (tishCurrentProductQty.get(key) || 0) + (Number(item.quantity) || 0));\n        }\n        const tishPreviousProductQty = renderCart.tishPreviousProductQty;\n        renderCart.tishPreviousProductQty = tishCurrentProductQty;\n        if (tishPreviousProductQty && !window.matchMedia('(prefers-reduced-motion: reduce)').matches) {\n            for (const card of productGrid.querySelectorAll('.rb-product-card[data-product-id]')) {\n                const key = String(card.dataset.productId);\n                if ((tishCurrentProductQty.get(key) || 0) <= (tishPreviousProductQty.get(key) || 0)) continue;\n                const badge = card.querySelector('.rb-product-qty-badge:not([hidden])');\n                if (badge && typeof badge.animate === 'function') {\n                    badge.animate([{transform:'scale(.84)'},{transform:'scale(1.13)'},{transform:'scale(1)'}],\n                        {duration:220,easing:'ease-out'});\n                }\n            }\n        }\n"
def main():
    ap=argparse.ArgumentParser()
    ap.add_argument('--root',default='/home/user/htdocs/srv2185190.hstgr.cloud')
    ap.add_argument('--check',action='store_true')
    args=ap.parse_args()
    root=Path(args.root).resolve()
    p=root/FILE
    old=p.read_text(encoding='utf-8')
    if MARKER in old:
        print('ALREADY INSTALLED');return
    for a in ['id="rbPosRoot"', 'id="rbCartScroll"', 'class="rb-order-card"', 'class="rb-summary"', 'class="rb-order-actions"', 'rb-product-qty-badge', 'data-product-id=', 'const cart = new Map()']:
        if a not in old:raise SystemExit('STOP: missing '+a)
    pattern=r'(?m)^[ \t]*function renderCart\(\)\s*\{[\s\S]*?(?=^[ \t]*function addProduct\()'
    matches=list(re.finditer(pattern,old))
    if len(matches)!=1:raise SystemExit('STOP: renderCart/addProduct anchors not unique')
    m=matches[0];section=m.group()
    a='renderProducts();'
    if section.count(a)!=1:raise SystemExit('STOP: unexpected cart render sequence')
    section=section.replace(a,a+'\n'+ANIMATION,1)
    new=old[:m.start()]+section+old[m.end():]
    end=new.rfind('@endsection')
    if end<0:raise SystemExit('STOP: section end missing')
    new=new[:end]+CSS+'\n'+new[end:]
    print('PASS: existing cart layout, product badge and cart render anchors')
    if args.check:
        print('CHECK ONLY - no changes');return
    backup=Path('/root/tish-backups/pos-fluid-ux-v292-'+datetime.now().strftime('%Y%m%d-%H%M%S-%f'))
    dest=backup/FILE
    dest.parent.mkdir(parents=True,exist_ok=True)
    shutil.copy2(p,dest)
    artisan=['sudo','-u','user','/usr/bin/php8.5','-d','date.timezone=UTC','artisan']
    try:
        p.write_text(new,encoding='utf-8')
        subprocess.run(artisan+['view:cache'],cwd=root,check=True)
    except BaseException:
        shutil.copy2(dest,p)
        subprocess.run(artisan+['view:clear'],cwd=root,check=False)
        subprocess.run(artisan+['view:cache'],cwd=root,check=False)
        raise
    print('SUCCESS: TISH POS FLUID UX V29.1/V29.2')
    print('SUCCESS: Expanded desktop cart area and compact financial/action sections')
    print('SUCCESS: Existing quantity badge highlighted and animated on actual increases')
    print('SUCCESS: Cart, pricing, payment, permissions and option selection unchanged')
    print('BACKUP:',backup)
if __name__=='__main__':
    main()
