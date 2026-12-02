#!/usr/bin/env python3
"""TISH V29.5.1: retain only the fast cash shortcut on the main POS."""
import argparse, shutil, subprocess, tempfile
from pathlib import Path
from datetime import datetime
FILE=Path('resources/views/restaurant/pos/index.blade.php')
MARK='TISH-POS-CASH-ONLY-V2951'
OLD_JS="// TISH-POS-PAYMENT-SHORTCUTS-V295\n    const tishPayStrip = document.createElement('div');\n    tishPayStrip.id = 'tishPaymentShortcuts';\n    tishPayStrip.setAttribute('role','group');\n    tishPayStrip.setAttribute('aria-label','طرق التحصيل السريع');\n    tishCashAction.before(tishPayStrip);\n    tishPayStrip.appendChild(tishCashAction);\n    const tishPayButtons = [];\n    function tishSelectPaymentShortcut(value) {\n        if (rbSubmitting || !validateOrderBasics()) return;\n        if (![...paymentArrangement.options].some(o=>o.value==='pay_now' && !o.disabled)) {\n            statusMessage('الدفع الفوري غير متاح لهذا الفرع.','error'); return;\n        }\n        const mixed = value === 'mixed';\n        const option = [...paymentMethod.options].find(o=>o.value===value && !o.disabled);\n        if (mixed ? splitTenderToggle.disabled : !option) return;\n        const previous = paymentMethod.value;\n        openCheckout('bill_payment');\n        if (checkoutModal.hidden) return;\n        paymentArrangement.value = 'pay_now';\n        splitTenderToggle.checked = mixed;\n        if (!mixed) {\n            paymentMethod.value = value;\n            if (previous !== value) {\n                [referenceInput,senderNameInput,senderPhoneInput,senderAccountInput].forEach(field=>{if(field)field.value='';});\n            }\n            manualReceipt.checked = false;\n        } else {\n            splitConfirmations.forEach(field=>{field.checked=false;});\n        }\n        syncPayment();\n        renderSummary();\n        requestAnimationFrame(()=>{\n            if (checkoutModal.hidden || checkoutModal.hasAttribute('data-tish-mini')) return;\n            const target = mixed ? splitMethods[0]\n                : (!referenceGroup.hidden ? referenceInput\n                : (!manualReceiptGroup.hidden ? manualReceipt : checkoutContinueBtn));\n            if (target && !target.disabled) {\n                target.focus({preventScroll:true});\n                target.scrollIntoView({block:'nearest',behavior:'auto'});\n            }\n        });\n    }\n    function tishAddPaymentShortcut(value,label) {\n        const button = document.createElement('button');\n        button.type = 'button';\n        button.className = 'tish-pay-shortcut';\n        button.textContent = label;\n        button.title = 'فتح تحصيل ' + label;\n        button.addEventListener('click',()=>tishSelectPaymentShortcut(value));\n        tishPayStrip.appendChild(button);\n        tishPayButtons.push({button,value});\n    }\n    const tishDefaultCash = tishCashOption()?.value;\n    for (const option of paymentMethod.options) {\n        if (!option.value || option.disabled || option.value === tishDefaultCash) continue;\n        tishAddPaymentShortcut(option.value,option.textContent.trim());\n    }\n    if (!splitTenderToggle.disabled) tishAddPaymentShortcut('mixed','مختلط');\n    function tishRefreshPaymentShortcuts() {\n        if (!tishPayStrip.isConnected) return;\n        const immediate = [...paymentArrangement.options].some(o=>o.value==='pay_now' && !o.disabled);\n        for (const entry of tishPayButtons) {\n            const available = entry.value==='mixed' ? !splitTenderToggle.disabled\n                : [...paymentMethod.options].some(o=>o.value===entry.value && !o.disabled);\n            entry.button.hidden = !immediate || !available;\n            entry.button.disabled = !cart.size || rbSubmitting;\n        }\n        tishPayStrip.hidden = tishCashAction.hidden && tishPayButtons.every(entry=>entry.button.hidden);\n    }\n    tishRefreshPaymentShortcuts();"
NEW_JS="// TISH-POS-PAYMENT-SHORTCUTS-V295\n    // TISH-POS-CASH-ONLY-V2951\n    const tishPayStrip = document.createElement('div');\n    tishPayStrip.id = 'tishPaymentShortcuts';\n    tishPayStrip.setAttribute('role','group');\n    tishPayStrip.setAttribute('aria-label','التحصيل النقدي السريع');\n    tishCashAction.before(tishPayStrip);\n    tishPayStrip.appendChild(tishCashAction);\n    function tishRefreshPaymentShortcuts() {\n        tishPayStrip.hidden = tishCashAction.hidden;\n        tishCashAction.disabled = tishCashAction.disabled || rbSubmitting;\n    }\n    tishRefreshPaymentShortcuts();"
OLD_CSS="\n<style>\n/* TISH-POS-PAYMENT-SHORTCUTS-V295 */\n#rbPosRoot #tishPaymentShortcuts{grid-column:1/-1;order:-5;display:flex;align-items:stretch;gap:5px;overflow-x:auto;max-width:100%;min-width:0;padding:1px 0 3px;scrollbar-width:thin}\n#rbPosRoot #tishPaymentShortcuts[hidden],#rbPosRoot #tishPaymentShortcuts button[hidden]{display:none!important}\n#rbPosRoot #tishPaymentShortcuts #tishFastCashAction,#rbPosRoot #tishPaymentShortcuts .tish-pay-shortcut{flex:1 0 auto;min-width:64px;width:auto;max-width:none;min-height:38px!important;padding:6px 8px!important;border-radius:8px;white-space:nowrap;font:inherit;font-size:12px;font-weight:750;line-height:1.3}\n#rbPosRoot #tishPaymentShortcuts #tishFastCashAction .tish-fast-cash-total{display:none}\n#rbPosRoot #tishPaymentShortcuts #tishFastCashAction svg{width:17px;height:17px;flex:0 0 17px}\n#rbPosRoot #tishPaymentShortcuts .tish-pay-shortcut{border:1px solid var(--rb-border,#ddd);color:var(--rb-text,#272727);background:var(--rb-white,#fff);cursor:pointer}\n#rbPosRoot #tishPaymentShortcuts .tish-pay-shortcut:hover:not(:disabled){border-color:var(--rb-orange,#d41447);color:var(--rb-orange,#d41447)}\n#rbPosRoot #tishPaymentShortcuts button:disabled{opacity:.45;cursor:not-allowed}\n</style>\n"
NEW_CSS="\n<style>\n/* TISH-POS-PAYMENT-SHORTCUTS-V295 — cash only V2951 */\n#rbPosRoot #tishPaymentShortcuts{grid-column:1/-1;order:-5;display:flex;align-items:stretch;min-width:0;max-width:100%;padding:0;overflow:visible}\n#rbPosRoot #tishPaymentShortcuts[hidden],#rbPosRoot #tishPaymentShortcuts button[hidden]{display:none!important}\n#rbPosRoot #tishPaymentShortcuts #tishFastCashAction{box-sizing:border-box;flex:1 1 0;min-width:0;width:100%;max-width:none;min-height:40px!important;padding:6px 10px!important;border-radius:8px;font-size:13px;line-height:1.3}\n#rbPosRoot #tishPaymentShortcuts #tishFastCashAction .tish-fast-cash-total{display:inline}\n#rbPosRoot #tishPaymentShortcuts #tishFastCashAction svg{width:18px;height:18px;flex:0 0 18px}\n</style>\n"
def once(s,a,b):
    if s.count(a)!=1:raise SystemExit('STOP: expected one anchor: '+a[:100])
    return s.replace(a,b,1)
def main():
    ap=argparse.ArgumentParser()
    ap.add_argument('--root',default='/home/user/htdocs/srv2185190.hstgr.cloud')
    ap.add_argument('--check',action='store_true')
    args=ap.parse_args();root=Path(args.root).resolve();p=root/FILE
    old=p.read_text(encoding='utf-8')
    if MARK in old:print('ALREADY INSTALLED');return
    for a in ['TISH-POS-FAST-CASH-V293','id="tishFastCashAction"','id="rbPaymentMethod"','id="rbSplitTenderToggle"','id="rbBillPaymentBtn"']:
        if a not in old:raise SystemExit('STOP: missing '+a)
    new=once(old,OLD_JS,NEW_JS)
    new=once(new,OLD_CSS.strip(),NEW_CSS.strip())
    node=shutil.which('node')
    if node:
        with tempfile.NamedTemporaryFile(mode='w',suffix='.js',encoding='utf-8') as t:
            t.write(NEW_JS);t.flush();subprocess.run([node,'--check',t.name],check=True)
    print('PASS: exact V29.5 shortcut block and CSS; original checkout preserved')
    if args.check:print('CHECK ONLY - no changes');return
    backup=Path('/root/tish-backups/pos-cash-only-v2951-'+datetime.now().strftime('%Y%m%d-%H%M%S-%f'))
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
    print('SUCCESS: TISH POS CASH ONLY V29.5.1')
    print('SUCCESS: Full-width fast cash shortcut; no horizontal payment strip scrolling')
    print('SUCCESS: Other methods and mixed payment remain available inside checkout')
    print('NO DATABASE OR PAYMENT SERVICE CHANGES')
    print('BACKUP:',backup)
if __name__=='__main__':main()
