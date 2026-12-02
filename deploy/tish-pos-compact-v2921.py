#!/usr/bin/env python3
"""TISH V29.2.1 - compact cashier controls, visible totals and direct checkout shortcuts."""
import argparse,re,shutil,subprocess,tempfile
from pathlib import Path
from datetime import datetime
FILE=Path('resources/views/restaurant/pos/index.blade.php')
MARKER='TISH-POS-COMPACT-V2921'
CSS="\n<style>\n/* TISH-POS-COMPACT-V2921 */\n#rbPosRoot .rb-order-top-controls.tish-no-table #rbTableSelect,\n#rbPosRoot .rb-order-top-controls.tish-no-table #rbTableChoiceHint,\n#rbPosRoot .rb-order-top-controls.tish-no-table #rbTableSessionAccountLink,\n#rbPosRoot .rb-summary-row[data-tish-zero-discount][hidden] {display:none!important}\n#rbPosRoot .rb-order-top-controls.tish-no-table .rb-order-selects {grid-template-columns:minmax(0,1fr)!important}\n#rbPosRoot .tish-checkout-shortcuts {\n    display:grid;grid-template-columns:repeat(4,minmax(0,1fr));\n    gap:5px;margin:5px 10px;flex:0 0 auto;min-width:0;\n}\n#rbPosRoot .tish-checkout-shortcuts > button {\n    box-sizing:border-box;display:flex;align-items:center;justify-content:center;\n    gap:4px;min-width:0;width:100%;min-height:34px!important;\n    margin:0!important;padding:5px 4px!important;border:1px solid var(--rb-border);\n    border-radius:8px;background:var(--rb-white);color:var(--rb-text);\n    font:inherit;font-size:12px;font-weight:700;cursor:pointer;line-height:1.35;\n}\n#rbPosRoot .tish-checkout-shortcuts > button:hover {border-color:var(--rb-orange);color:var(--rb-orange)}\n#rbPosRoot .tish-checkout-shortcuts > button:focus-visible {outline:2px solid var(--rb-orange);outline-offset:2px}\n#rbPosRoot .tish-checkout-shortcuts svg {width:14px;height:14px;flex:0 0 14px;fill:none;stroke:currentColor;stroke-width:1.7;stroke-linecap:round;stroke-linejoin:round}\n#rbPosRoot .tish-checkout-shortcuts #rbOpenCheckoutBtn > span{display:inline-flex;align-items:center;gap:3px}\n#rbPosRoot .tish-checkout-shortcuts #rbOpenCheckoutBtn > span:last-child{display:none}\n@media(min-width:821px) and (min-height:650px){\n    #rbPosRoot .rb-order-top-controls.tish-no-table{\n        display:grid!important;grid-template-columns:minmax(0,1.65fr) minmax(0,1fr);\n        gap:6px;align-items:center;\n    }\n    #rbPosRoot .rb-order-top-controls.tish-no-table .rb-existing-search{margin:0!important;min-width:0}\n    #rbPosRoot .rb-order-top-controls.tish-no-table .rb-order-selects{min-width:0}\n    #rbPosRoot .rb-order-top-controls.tish-no-table .rb-control{min-height:38px!important}\n    #rbPosRoot .rb-order-panel{min-height:0!important;overflow-y:auto!important}\n    #rbPosRoot .rb-order-card{flex:1 0 auto!important;min-height:0!important}\n    #rbPosRoot #rbCartScroll{\n        flex:1 1 0!important;min-height:180px!important;max-height:none!important;\n        overflow-y:auto!important;\n    }\n    #rbPosRoot .rb-summary{padding:4px 10px!important}\n    #rbPosRoot .rb-summary-total{padding:6px 10px!important}\n    #rbPosRoot .rb-summary-row{line-height:1.4!important;padding-block:1px!important}\n    #rbPosRoot .rb-order-actions{flex:0 0 auto!important;gap:5px!important;padding:5px 10px!important}\n    #rbPosRoot .rb-order-actions .rb-action{min-height:42px!important}\n}\n@media(max-width:380px){#rbPosRoot .tish-checkout-shortcuts{grid-template-columns:repeat(2,minmax(0,1fr))}}\n</style>\n"
SHORTCUTS="\n                    <div class=\"tish-checkout-shortcuts\" id=\"tishCheckoutShortcuts\">\n                        <button type=\"button\" data-tish-checkout-focus=\"rbCustomerSelect\" title=\"اختيار العميل\">\n                            <svg viewBox=\"0 0 24 24\" aria-hidden=\"true\"><circle cx=\"12\" cy=\"8\" r=\"4\"/><path d=\"M4 21v-2a8 8 0 0 1 16 0v2\"/></svg>\n                            العميل\n                        </button>\n                        <button type=\"button\" data-tish-checkout-focus=\"rbDiscountType\" title=\"إضافة أو تعديل الخصم\">\n                            <svg viewBox=\"0 0 24 24\" aria-hidden=\"true\"><path d=\"m5 19 14-14\"/><circle cx=\"7\" cy=\"7\" r=\"2\"/><circle cx=\"17\" cy=\"17\" r=\"2\"/></svg>\n                            الخصم\n                        </button>\n                        <button type=\"button\" data-tish-checkout-focus=\"notes\" title=\"ملاحظات الطلب العامة\">\n                            <svg viewBox=\"0 0 24 24\" aria-hidden=\"true\"><path d=\"M4 4h16v13H9l-5 4zM8 9h8M8 13h6\"/></svg>\n                            ملاحظات\n                        </button>\n"
SERVICE="\n        // TISH-POS-COMPACT-V2921: presentation only; keep existing service validation.\n        const tishControls = serviceType.closest('.rb-order-top-controls');\n        if (tishControls) tishControls.classList.toggle('tish-no-table', !dineIn);\n"
SUMMARY="\n        // Preserve the original summary values; hide only zero discount rows.\n        for (const [element, value] of [[discountAmountEl, totals.discount], [channelDiscountEl, totals.channelDiscount]]) {\n            const row = element.closest('.rb-summary-row');\n            if (row) {\n                row.setAttribute('data-tish-zero-discount', '');\n                row.hidden = Number.isFinite(Number(value)) && Math.abs(Number(value)) < .005;\n            }\n        }\n"
LISTENER="\n    document.getElementById('tishCheckoutShortcuts')?.addEventListener('click', e => {\n        const button = e.target.closest('[data-tish-checkout-focus]');\n        if (!button) return;\n        const id = button.dataset.tishCheckoutFocus;\n        if (!['rbCustomerSelect','rbDiscountType','notes'].includes(id)) return;\n        // Use the same existing checkout entry point and all its permission checks.\n        openCheckout('bill_payment');\n        if (checkoutModal.hidden) return;\n        requestAnimationFrame(() => {\n            const field = id === 'notes' ? form.querySelector('[name=\"notes\"]') : document.getElementById(id);\n            if (!field || field.disabled || !field.getClientRects().length) return;\n            field.focus({preventScroll:true});\n            field.scrollIntoView({block:'nearest',behavior:'auto'});\n        });\n    });\n"

def once(s,a,b):
    if s.count(a)!=1:raise SystemExit('STOP: expected one anchor: '+a[:140])
    return s.replace(a,b,1)

def patch(old):
    if MARKER in old:return old
    if 'TISH-POS-FLUID-UX-V292' not in old:raise SystemExit('STOP: install V29.1/V29.2 first')
    for a in ['id="rbServiceType"','id="rbTableSelect"','id="rbTableChoiceHint"','id="rbCartScroll"','id="rbDiscountType"','id="rbCustomerSelect"','name="notes"','id="rbCheckoutModal"','id="rbChannelDiscount"']:
        if a not in old:raise SystemExit('STOP: missing '+a)
    pattern=r'<button\b[^>]*\bid="rbOpenCheckoutBtn"[^>]*>[\s\S]*?</button>'
    matches=list(re.finditer(pattern,old))
    if len(matches)!=1:raise SystemExit('STOP: checkout shortcut anchor not unique')
    m=matches[0];button=m.group()
    if 'العميل، الخصم، قناة البيع والدفع' not in button:raise SystemExit('STOP: original details text changed')
    button=button.replace('العميل، الخصم، قناة البيع والدفع','التفاصيل')
    button=button.replace('<button','<button title="جميع تفاصيل الطلب والدفع"',1)
    new=old[:m.start()]+SHORTCUTS+button+'\n                    </div>'+old[m.end():]
    anchor="function syncServiceType() {\n        const dineIn = serviceType.value === 'dine_in';"
    new=once(new,anchor,anchor+'\n'+SERVICE)
    a='channelDiscountEl.textContent = money(totals.channelDiscount);'
    new=once(new,a,a+'\n'+SUMMARY)
    a="openCheckoutBtn.addEventListener('click', () => openCheckout('bill_payment'));"
    new=once(new,a,a+'\n'+LISTENER)
    end=new.rfind('@endsection')
    if end<0:raise SystemExit('STOP: section end missing')
    return new[:end]+CSS+'\n'+new[end:]

def main():
    ap=argparse.ArgumentParser()
    ap.add_argument('--root',default='/home/user/htdocs/srv2185190.hstgr.cloud')
    ap.add_argument('--check',action='store_true')
    args=ap.parse_args()
    root=Path(args.root).resolve();p=root/FILE
    old=p.read_text(encoding='utf-8');new=patch(old)
    if new==old:print('ALREADY INSTALLED');return
    # Validate added JavaScript snippets if Node is available; do not compile Blade as raw JS.
    node=shutil.which('node')
    if node:
        for snippet in (SERVICE,SUMMARY,LISTENER):
            with tempfile.NamedTemporaryFile(mode='w',suffix='.js',encoding='utf-8') as t:
                t.write(snippet);t.flush();subprocess.run([node,'--check',t.name],check=True)
    print('PASS: existing service, summary, checkout and cart anchors')
    if args.check:print('CHECK ONLY - no changes');return
    backup=Path('/root/tish-backups/pos-compact-v2921-'+datetime.now().strftime('%Y%m%d-%H%M%S-%f'))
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
    print('SUCCESS: TISH POS COMPACT V29.2.1')
    print('SUCCESS: Hide irrelevant table fields and zero discount rows')
    print('SUCCESS: Larger cart area and compact controls')
    print('SUCCESS: Customer, discount and order notes shortcuts use original checkout')
    print('SUCCESS: No database, pricing, payment or QR alarm changes')
    print('BACKUP:',backup)
if __name__=='__main__':main()
