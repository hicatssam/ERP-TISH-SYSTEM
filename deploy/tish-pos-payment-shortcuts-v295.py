#!/usr/bin/env python3
"""TISH V29.5 - branch-authorized direct payment shortcuts."""
import argparse, shutil, subprocess, tempfile
from pathlib import Path
from datetime import datetime
FILE=Path('resources/views/restaurant/pos/index.blade.php')
MARK='TISH-POS-PAYMENT-SHORTCUTS-V295'
JS="\n    // TISH-POS-PAYMENT-SHORTCUTS-V295\n    const tishPayStrip = document.createElement('div');\n    tishPayStrip.id = 'tishPaymentShortcuts';\n    tishPayStrip.setAttribute('role','group');\n    tishPayStrip.setAttribute('aria-label','طرق التحصيل السريع');\n    tishCashAction.before(tishPayStrip);\n    tishPayStrip.appendChild(tishCashAction);\n    const tishPayButtons = [];\n    function tishSelectPaymentShortcut(value) {\n        if (rbSubmitting || !validateOrderBasics()) return;\n        if (![...paymentArrangement.options].some(o=>o.value==='pay_now' && !o.disabled)) {\n            statusMessage('الدفع الفوري غير متاح لهذا الفرع.','error'); return;\n        }\n        const mixed = value === 'mixed';\n        const option = [...paymentMethod.options].find(o=>o.value===value && !o.disabled);\n        if (mixed ? splitTenderToggle.disabled : !option) return;\n        const previous = paymentMethod.value;\n        openCheckout('bill_payment');\n        if (checkoutModal.hidden) return;\n        paymentArrangement.value = 'pay_now';\n        splitTenderToggle.checked = mixed;\n        if (!mixed) {\n            paymentMethod.value = value;\n            if (previous !== value) {\n                [referenceInput,senderNameInput,senderPhoneInput,senderAccountInput].forEach(field=>{if(field)field.value='';});\n            }\n            manualReceipt.checked = false;\n        } else {\n            splitConfirmations.forEach(field=>{field.checked=false;});\n        }\n        syncPayment();\n        renderSummary();\n        requestAnimationFrame(()=>{\n            if (checkoutModal.hidden || checkoutModal.hasAttribute('data-tish-mini')) return;\n            const target = mixed ? splitMethods[0]\n                : (!referenceGroup.hidden ? referenceInput\n                : (!manualReceiptGroup.hidden ? manualReceipt : checkoutContinueBtn));\n            if (target && !target.disabled) {\n                target.focus({preventScroll:true});\n                target.scrollIntoView({block:'nearest',behavior:'auto'});\n            }\n        });\n    }\n    function tishAddPaymentShortcut(value,label) {\n        const button = document.createElement('button');\n        button.type = 'button';\n        button.className = 'tish-pay-shortcut';\n        button.textContent = label;\n        button.title = 'فتح تحصيل ' + label;\n        button.addEventListener('click',()=>tishSelectPaymentShortcut(value));\n        tishPayStrip.appendChild(button);\n        tishPayButtons.push({button,value});\n    }\n    const tishDefaultCash = tishCashOption()?.value;\n    for (const option of paymentMethod.options) {\n        if (!option.value || option.disabled || option.value === tishDefaultCash) continue;\n        tishAddPaymentShortcut(option.value,option.textContent.trim());\n    }\n    if (!splitTenderToggle.disabled) tishAddPaymentShortcut('mixed','مختلط');\n    function tishRefreshPaymentShortcuts() {\n        if (!tishPayStrip.isConnected) return;\n        const immediate = [...paymentArrangement.options].some(o=>o.value==='pay_now' && !o.disabled);\n        for (const entry of tishPayButtons) {\n            const available = entry.value==='mixed' ? !splitTenderToggle.disabled\n                : [...paymentMethod.options].some(o=>o.value===entry.value && !o.disabled);\n            entry.button.hidden = !immediate || !available;\n            entry.button.disabled = !cart.size || rbSubmitting;\n        }\n        tishPayStrip.hidden = tishCashAction.hidden && tishPayButtons.every(entry=>entry.button.hidden);\n    }\n    tishRefreshPaymentShortcuts();\n"
CSS="\n<style>\n/* TISH-POS-PAYMENT-SHORTCUTS-V295 */\n#rbPosRoot #tishPaymentShortcuts{grid-column:1/-1;order:-5;display:flex;align-items:stretch;gap:5px;overflow-x:auto;max-width:100%;min-width:0;padding:1px 0 3px;scrollbar-width:thin}\n#rbPosRoot #tishPaymentShortcuts[hidden],#rbPosRoot #tishPaymentShortcuts button[hidden]{display:none!important}\n#rbPosRoot #tishPaymentShortcuts #tishFastCashAction,#rbPosRoot #tishPaymentShortcuts .tish-pay-shortcut{flex:1 0 auto;min-width:64px;width:auto;max-width:none;min-height:38px!important;padding:6px 8px!important;border-radius:8px;white-space:nowrap;font:inherit;font-size:12px;font-weight:750;line-height:1.3}\n#rbPosRoot #tishPaymentShortcuts #tishFastCashAction .tish-fast-cash-total{display:none}\n#rbPosRoot #tishPaymentShortcuts #tishFastCashAction svg{width:17px;height:17px;flex:0 0 17px}\n#rbPosRoot #tishPaymentShortcuts .tish-pay-shortcut{border:1px solid var(--rb-border,#ddd);color:var(--rb-text,#272727);background:var(--rb-white,#fff);cursor:pointer}\n#rbPosRoot #tishPaymentShortcuts .tish-pay-shortcut:hover:not(:disabled){border-color:var(--rb-orange,#d41447);color:var(--rb-orange,#d41447)}\n#rbPosRoot #tishPaymentShortcuts button:disabled{opacity:.45;cursor:not-allowed}\n</style>\n"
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
    for a in ['TISH-POS-FAST-CASH-V293','TISH-POS-MINI-DETAILS-V294','const splitMode =','const splitConfirmations =','const senderAccountInput =','const manualReceipt =','function tishCashRefresh()','function tishCashOption()']:
        if a not in old:raise SystemExit('STOP: missing '+a)
    a="quickCashExpand.addEventListener('click', () => {"
    new=once(old,a,JS+'\n    '+a)
    a='tishCashRefresh();'
    # Anchor specifically to the renderSummary call, not other cash refreshes.
    a='cartCount.textContent = cart.size;\n        tishCashRefresh();'
    new=once(new,a,a+'\n        queueMicrotask(() => tishRefreshPaymentShortcuts());')
    end=new.rfind('@endsection')
    if end<0:raise SystemExit('STOP: section end missing')
    new=new[:end]+CSS+'\n'+new[end:]
    node=shutil.which('node')
    if node:
        with tempfile.NamedTemporaryFile(mode='w',suffix='.js',encoding='utf-8') as t:
            t.write(JS);t.flush();subprocess.run([node,'--check',t.name],check=True)
        print('PASS: added payment shortcut JavaScript syntax')
    print('PASS: existing branch payment options, cash shortcut and split payment controls')
    if args.check:print('CHECK ONLY - no changes');return
    backup=Path('/root/tish-backups/pos-payment-shortcuts-v295-'+datetime.now().strftime('%Y%m%d-%H%M%S-%f'))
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
    print('SUCCESS: TISH POS PAYMENT SHORTCUTS V29.5')
    print('SUCCESS: Direct branch payment methods and existing mixed payment entry')
    print('SUCCESS: No automatic settlement; original verification and confirmation retained')
    print('NO DATABASE, PAYMENT SERVICE OR QR ALERT CHANGES')
    print('BACKUP:',backup)
if __name__=='__main__':main()
