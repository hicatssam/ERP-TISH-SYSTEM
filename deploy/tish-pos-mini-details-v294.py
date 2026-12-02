#!/usr/bin/env python3
"""TISH V29.4 - compact editors using existing checkout fields and validation."""
import argparse, shutil, subprocess, tempfile
from pathlib import Path
from datetime import datetime
FILE=Path('resources/views/restaurant/pos/index.blade.php')
MARK='TISH-POS-MINI-DETAILS-V294'
OLD="\n    document.getElementById('tishCheckoutShortcuts')?.addEventListener('click', e => {\n        const button = e.target.closest('[data-tish-checkout-focus]');\n        if (!button) return;\n        const id = button.dataset.tishCheckoutFocus;\n        if (!['rbCustomerSelect','rbDiscountType','notes'].includes(id)) return;\n        // Use the same existing checkout entry point and all its permission checks.\n        openCheckout('bill_payment');\n        if (checkoutModal.hidden) return;\n        requestAnimationFrame(() => {\n            const field = id === 'notes' ? form.querySelector('[name=\"notes\"]') : document.getElementById(id);\n            if (!field || field.disabled || !field.getClientRects().length) return;\n            field.focus({preventScroll:true});\n            field.scrollIntoView({block:'nearest',behavior:'auto'});\n        });\n    });\n"
OLD2="\n    document.getElementById('tishCheckoutShortcuts')?.addEventListener('click', e => {\n        const button = e.target.closest('[data-tish-checkout-focus]');\n        if (!button) return;\n        const id = button.dataset.tishCheckoutFocus;\n        if (!['rbCustomerSelect','rbDiscountType','notes'].includes(id)) return;\n        // Use the same existing checkout entry point and all its permission checks.\n        openCheckout('bill_payment');\n        if (checkoutModal.hidden) return;\n        requestAnimationFrame(() => {\n            const field = id === 'notes' ? form.querySelector('[name=\"notes\"]') : document.getElementById(id === 'rbCustomerSelect' ? 'tishPosCustomerQuery' : id);\n            if (!field || field.disabled || !field.getClientRects().length) return;\n            field.focus({preventScroll:true});\n            field.scrollIntoView({block:'nearest',behavior:'auto'});\n        });\n    });\n"
JS="\n    // TISH-POS-MINI-DETAILS-V294\n    const tishMiniGrid = checkoutModal.querySelector('.rb-modal-grid');\n    const tishMiniClose = checkoutModal.querySelector('.rb-modal-foot [data-close-checkout]');\n    const tishMiniTitle = document.getElementById('rbCheckoutTitle');\n    const tishMiniHint = document.getElementById('rbCheckoutHint');\n    const tishMiniModes = {\n        rbCustomerSelect: { title:'اختيار العميل', hint:'ابحث بالاسم أو رقم الجوال، أو اختر عميلًا نقديًا.', fields:[customerSelect], focus:()=>document.getElementById('tishPosCustomerQuery') || customerSelect },\n        rbDiscountType: { title:'خصم الطلب', hint:'حدد الخصم وسببه. جميع صلاحيات الخصم الحالية تبقى مطبّقة.', fields:[discountType,discountValue,discountReason], focus:()=>discountType },\n        notes: { title:'ملاحظات الطلب', hint:'تُحفظ الملاحظات مع الطلب الحالي عند إتمامه.', fields:[form.querySelector('[name=\"notes\"]')], focus:()=>form.querySelector('[name=\"notes\"]') }\n    };\n    function tishResetMiniDetails() {\n        checkoutModal.removeAttribute('data-tish-mini');\n        if (tishMiniClose) tishMiniClose.textContent = 'إلغاء';\n        tishMiniGrid?.querySelectorAll('[data-tish-mini-field]').forEach(el=>el.removeAttribute('data-tish-mini-field'));\n    }\n    function tishOpenMiniDetails(id) {\n        const mode = tishMiniModes[id];\n        if (!mode || !tishMiniGrid || !tishMiniClose || rbSubmitting) return;\n        if (mode.fields.some(field=>!field || !field.closest('.rb-field'))) return;\n        tishResetMiniDetails();\n        checkoutModal.classList.remove('rb-quick-cash');\n        quickCashExpand.hidden = true;\n        // Do not invoke openCheckout here: this is editing the cart, not initiating payment.\n        for (const field of mode.fields) field.closest('.rb-field').setAttribute('data-tish-mini-field','');\n        checkoutModal.setAttribute('data-tish-mini',id);\n        tishMiniTitle.textContent = mode.title;\n        tishMiniHint.textContent = mode.hint;\n        tishMiniClose.textContent = 'تم';\n        clearCheckoutError();\n        syncDiscountReason();\n        renderSummary();\n        checkoutModal.hidden = false;\n        checkoutModal.setAttribute('aria-hidden','false');\n        document.body.style.overflow = 'hidden';\n        requestAnimationFrame(()=>{\n            if (checkoutModal.getAttribute('data-tish-mini') === id) mode.focus()?.focus({preventScroll:true});\n        });\n    }\n    // Even an accidental keyboard submission cannot charge from a mini editor.\n    form.addEventListener('submit', event=>{\n        if (!checkoutModal.hasAttribute('data-tish-mini')) return;\n        event.preventDefault();\n        event.stopImmediatePropagation();\n    },true);\n    checkoutContinueBtn.addEventListener('click',event=>{\n        if (!checkoutModal.hasAttribute('data-tish-mini')) return;\n        event.preventDefault();event.stopImmediatePropagation();\n    },true);\n    document.getElementById('tishCheckoutShortcuts')?.addEventListener('click', e => {\n        const button = e.target.closest('[data-tish-checkout-focus]');\n        if (!button) return;\n        tishOpenMiniDetails(button.dataset.tishCheckoutFocus);\n    });\n"
CSS="\n<style>\n/* TISH-POS-MINI-DETAILS-V294 */\n#rbCheckoutModal[data-tish-mini] .rb-modal-dialog{\n    width:min(480px,calc(100vw - 24px))!important;max-width:480px!important;\n    max-height:calc(100dvh - 32px)!important;\n}\n#rbCheckoutModal[data-tish-mini] .rb-modal-head{min-height:0!important;padding:12px 16px!important}\n#rbCheckoutModal[data-tish-mini] .rb-modal-head p{font-size:12px;line-height:1.5}\n#rbCheckoutModal[data-tish-mini] .rb-modal-body{padding:12px 16px!important}\n#rbCheckoutModal[data-tish-mini] .rb-modal-grid{grid-template-columns:minmax(0,1fr)!important;gap:10px!important}\n#rbCheckoutModal[data-tish-mini] .rb-modal-grid > :not([data-tish-mini-field]),\n#rbCheckoutModal[data-tish-mini] .rb-modal-grid > [data-tish-mini-field][hidden],\n#rbCheckoutModal[data-tish-mini] .rb-checkout-overview,\n#rbCheckoutModal[data-tish-mini] #rbQuickCashBtn,\n#rbCheckoutModal[data-tish-mini] #rbQuickCashExpand,\n#rbCheckoutModal[data-tish-mini] #rbCheckoutContinueBtn {display:none!important}\n#rbCheckoutModal[data-tish-mini] .rb-modal-grid > [data-tish-mini-field]{grid-column:1/-1;min-width:0}\n#rbCheckoutModal[data-tish-mini] .rb-modal-foot{min-height:0!important;padding:10px 16px!important;gap:12px}\n#rbCheckoutModal[data-tish-mini] .rb-modal-foot [data-close-checkout]{min-width:105px;min-height:44px;background:#16803c;color:white;border-color:#16803c;font-weight:800}\n#rbCheckoutModal[data-tish-mini=\"notes\"] textarea[name=\"notes\"]{min-height:120px;resize:vertical}\n</style>\n"
def once(s,a,b):
    if s.count(a)!=1:raise SystemExit('STOP: expected one anchor: '+a[:140])
    return s.replace(a,b,1)
def main():
    ap=argparse.ArgumentParser()
    ap.add_argument('--root',default='/home/user/htdocs/srv2185190.hstgr.cloud')
    ap.add_argument('--check',action='store_true')
    args=ap.parse_args();root=Path(args.root).resolve();p=root/FILE
    old=p.read_text(encoding='utf-8')
    if MARK in old:print('ALREADY INSTALLED');return
    for a in ['TISH-POS-COMPACT-V2921','TISH-POS-CUSTOMER-SEARCH-V2925','id="rbCheckoutModal"','id="rbDiscountReason"','function syncDiscountReason()','id="rbCheckoutContinueBtn"','name="notes"']:
        if a not in old:raise SystemExit('STOP: missing '+a)
    # Match the exact previous shortcut handler, including its customer search focus variant.
    candidates=[a for a in [OLD.strip(),OLD2.strip()] if old.count(a)==1]
    if len(candidates)!=1:raise SystemExit('STOP: previous shortcut handler not unique')
    new=once(old,candidates[0],JS.strip())
    a="function openCheckout(action = 'bill_payment') {"
    new=once(new,a,a+'\n        tishResetMiniDetails();')
    a='function closeCheckout() {'
    new=once(new,a,a+'\n        tishResetMiniDetails();')
    end=new.rfind('@endsection')
    if end<0:raise SystemExit('STOP: missing section end')
    new=new[:end]+CSS+'\n'+new[end:]
    node=shutil.which('node')
    if node:
        with tempfile.NamedTemporaryFile(mode='w',suffix='.js',encoding='utf-8') as t:
            t.write(JS);t.flush();subprocess.run([node,'--check',t.name],check=True)
        print('PASS: mini editor JavaScript syntax')
    print('PASS: previous shortcuts, original checkout fields and discount controls')
    if args.check:print('CHECK ONLY - no changes');return
    backup=Path('/root/tish-backups/pos-mini-details-v294-'+datetime.now().strftime('%Y%m%d-%H%M%S-%f'))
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
    print('SUCCESS: TISH POS MINI DETAILS V29.4')
    print('SUCCESS: Independent customer, discount and notes editors; same original fields')
    print('SUCCESS: Mini editors cannot submit payments; normal checkout preserved')
    print('NO DATABASE, PAYMENT SERVICE OR QR ALERT CHANGES')
    print('BACKUP:',backup)
if __name__=='__main__':main()
