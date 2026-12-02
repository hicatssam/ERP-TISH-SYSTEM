#!/usr/bin/env python3
"""TISH V29.3.1 - direct cash checkout and change calculator, no automatic settlement."""
import argparse,shutil,subprocess,tempfile
from pathlib import Path
from datetime import datetime
FILE=Path('resources/views/restaurant/pos/index.blade.php')
MARK='TISH-POS-FAST-CASH-V293'
MARKUP="<button type=\"button\" class=\"rb-action tish-fast-cash-action\" id=\"tishFastCashAction\" hidden title=\"فتح التحصيل النقدي مباشرة\">\n                            <svg viewBox=\"0 0 24 24\" aria-hidden=\"true\"><rect x=\"3\" y=\"5\" width=\"18\" height=\"14\" rx=\"3\"/><circle cx=\"12\" cy=\"12\" r=\"3\"/><path d=\"M6 9h1m10 6h1\"/></svg>\n                            <span class=\"rb-action-title\">نقدي سريع</span>\n                            <small class=\"tish-fast-cash-total\" id=\"tishFastCashTotal\">₪0.00</small>\n                        </button>\n                        "
CALC="\n                        <div id=\"tishCashCalculator\" class=\"tish-cash-calculator rb-field-wide\" hidden>\n                            <div class=\"tish-cash-numbers\">\n                                <div><small>المستحق</small><strong id=\"tishCashDue\">₪0.00</strong></div>\n                                <div><small id=\"tishCashChangeLabel\">الباقي للزبون</small><strong id=\"tishCashChange\">₪0.00</strong></div>\n                            </div>\n                            <label for=\"tishCashTendered\">النقد المستلم من الزبون (اختياري)</label>\n                            <input id=\"tishCashTendered\" type=\"number\" class=\"rb-control\" min=\"0\" step=\"0.01\" inputmode=\"decimal\" autocomplete=\"off\" placeholder=\"أدخل المبلغ المستلم\">\n                            <div id=\"tishCashPresets\" class=\"tish-cash-presets\" aria-label=\"مبالغ جاهزة\"></div>\n                            <small id=\"tishCashCalcHint\" role=\"status\" aria-live=\"polite\">المبلغ المستلم للحساب فقط؛ تسجّل الفاتورة صافي المستحق.</small>\n                        </div>\n"
JS="\n    // TISH-POS-FAST-CASH-V293\n    const tishCashAction = document.getElementById('tishFastCashAction');\n    const tishCashBox = document.getElementById('tishCashCalculator');\n    const tishCashInput = document.getElementById('tishCashTendered');\n    const tishCashPresets = document.getElementById('tishCashPresets');\n    const tishCashChange = document.getElementById('tishCashChange');\n    const tishCashDue = document.getElementById('tishCashDue');\n    const tishCashHint = document.getElementById('tishCashCalcHint');\n    const tishCashLabel = document.getElementById('tishCashChangeLabel');\n    let tishPresetSignature = '';\n    var tishCashReady = true;\n    function tishCashOption() {\n        return [...paymentMethod.options].find(o => o.value && !o.disabled\n            && o.dataset.type === 'cash' && o.dataset.verification !== '1' && o.dataset.reference !== '1');\n    }\n    function tishCashActive() {\n        const selected = paymentMethod.selectedOptions[0];\n        return paymentArrangement.value === 'pay_now' && !splitMode()\n            && selected?.dataset.type === 'cash' && selected.dataset.verification !== '1'\n            && selected.dataset.reference !== '1';\n    }\n    function tishCashRefresh() {\n        if (!tishCashReady) return;\n        const due = Math.round(Number(getTotals().total) * 100);\n        const valid = Number.isSafeInteger(due) && due > 0;\n        const enabled = !!tishCashOption() && [...paymentArrangement.options].some(o => o.value === 'pay_now' && !o.disabled);\n        tishCashAction.hidden = !enabled;\n        tishCashAction.disabled = !cart.size || !valid;\n        document.getElementById('tishFastCashTotal').textContent = money(valid ? due / 100 : 0);\n        const active = tishCashActive() && valid;\n        tishCashBox.hidden = !active;\n        if (!active) { tishCashInput.value = ''; return; }\n        tishCashDue.textContent = money(due / 100);\n        const hasTender = tishCashInput.value !== '' || tishCashInput.validity.badInput;\n        const received = Math.round(Number(tishCashInput.value) * 100);\n        const insufficient = hasTender && (tishCashInput.validity.badInput || !Number.isSafeInteger(received) || received < due);\n        tishCashLabel.textContent = insufficient ? 'المبلغ الناقص' : 'الباقي للزبون';\n        tishCashChange.textContent = money(hasTender && Number.isSafeInteger(received) ? Math.abs(received - due) / 100 : 0);\n        tishCashBox.classList.toggle('tish-cash-insufficient', insufficient);\n        tishCashHint.textContent = insufficient ? 'المبلغ المستلم أقل من المستحق.' : 'المبلغ المستلم للحساب فقط؛ تسجّل الفاتورة صافي المستحق.';\n        if (String(due) !== tishPresetSignature) {\n            tishPresetSignature = String(due);\n            tishCashPresets.replaceChildren();\n            const amounts = [due, ...[20,50,100,200].map(n=>Math.ceil(due/(n*100))*n*100)];\n            for (const cents of [...new Set(amounts)].slice(0,4)) {\n                const b = document.createElement('button');\n                b.type = 'button';\n                b.textContent = cents === due ? 'المبلغ بالضبط' : money(cents/100);\n                b.addEventListener('click', () => {tishCashInput.value=String(cents/100);tishCashRefresh();});\n                tishCashPresets.appendChild(b);\n            }\n        }\n    }\n    tishCashInput.addEventListener('input', tishCashRefresh);\n    tishCashInput.addEventListener('keydown', e => {if(e.key==='Enter'){e.preventDefault();e.stopPropagation();}});\n    tishCashAction.addEventListener('click', () => {\n        if (rbSubmitting || !validateOrderBasics()) return;\n        if (!tishCashOption()) return;\n        openCheckout('bill_print');\n        if (checkoutModal.hidden) return;\n        const cash = tishCashOption();\n        if (!cash) return;\n        quickCashBtn.click();\n        // Ensure the explicit shortcut uses the normal cash method, not an alternate requiring review.\n        paymentMethod.value = cash.value;\n        syncPayment();\n        tishCashRefresh();\n        if (!tishCashBox.hidden) tishCashInput.focus();\n    });\n    // Guard the ordinary explicit confirmation, never automatically post money.\n    checkoutContinueBtn.addEventListener('click', event => {\n        if (!tishCashActive() || tishCashBox.hidden || (tishCashInput.value === '' && !tishCashInput.validity.badInput)) return;\n        const received = Math.round(Number(tishCashInput.value)*100);\n        const due = Math.round(Number(getTotals().total)*100);\n        if (tishCashInput.validity.badInput || !Number.isSafeInteger(received) || received < due) {\n            event.preventDefault();event.stopImmediatePropagation();\n            tishCashRefresh();tishCashInput.focus();\n        }\n    }, true);\n"
CSS="\n<style>\n/* TISH-POS-FAST-CASH-V293 */\n#rbPosRoot #tishFastCashAction[hidden],#rbCheckoutModal #tishCashCalculator[hidden]{display:none!important}\n#rbPosRoot #tishFastCashAction{grid-column:1/-1;order:-5;display:flex;flex-direction:row;align-items:center;justify-content:center;gap:8px;background:#eaf7ee;color:#176b37;border:1px solid #b7dfc3;min-height:37px!important}\n#rbPosRoot #tishFastCashAction:disabled{opacity:.48;cursor:not-allowed}\n#rbPosRoot #tishFastCashAction .tish-fast-cash-total{font-weight:800;margin-inline-start:auto;font-size:13px}\n#rbCheckoutModal #tishCashCalculator{padding:12px;border:1px solid var(--rb-border,#ddd);border-radius:10px;display:grid;gap:8px}\n#rbCheckoutModal .tish-cash-numbers{display:grid;grid-template-columns:1fr 1fr;gap:8px}\n#rbCheckoutModal .tish-cash-numbers>div{background:rgba(22,128,61,.07);padding:9px;border-radius:8px;display:grid;gap:4px}\n#rbCheckoutModal .tish-cash-numbers strong{font-size:22px;font-weight:850}\n#rbCheckoutModal #tishCashChange{color:#15803d}\n#rbCheckoutModal .tish-cash-insufficient #tishCashChange{color:#b91c1c}\n#rbCheckoutModal .tish-cash-presets{display:grid;grid-template-columns:repeat(4,minmax(0,1fr));gap:5px}\n#rbCheckoutModal .tish-cash-presets button{font:inherit;font-size:12px;font-weight:750;color:inherit;background:transparent;border:1px solid var(--rb-border,#ddd);border-radius:8px;min-height:40px;cursor:pointer}\n#rbCheckoutModal .tish-cash-presets button:hover{background:rgba(22,128,61,.09)}\n#rbCheckoutModal #tishCashCalcHint{font-size:11px;color:var(--rb-muted,#64748b)}\n</style>\n"
def once(s,a,b):
    if s.count(a)!=1:raise SystemExit('STOP: expected one anchor: '+a[:160])
    return s.replace(a,b,1)
def main():
    ap=argparse.ArgumentParser()
    ap.add_argument('--root',default='/home/user/htdocs/srv2185190.hstgr.cloud')
    ap.add_argument('--check',action='store_true')
    args=ap.parse_args();root=Path(args.root).resolve();p=root/FILE
    old=p.read_text(encoding='utf-8')
    if MARK in old:print('ALREADY INSTALLED');return
    for a in ['id="rbQuickCashBtn"','id="rbCheckoutContinueBtn"','function validateOrderBasics()','const splitMode =','data-verification=','data-reference=','TISH-POS-COMPACT-V2921']:
        if a not in old:raise SystemExit('STOP: missing '+a)
    a='<div class="rb-order-actions">'
    new=once(old,a,a+'\n                        '+MARKUP)
    a='<div class="rb-field" id="rbPaidAmountGroup" hidden>'
    new=once(new,a,CALC+'\n                        '+a)
    # Insert after all initial declarations and before normal startup/listener dispatch.
    a="quickCashBtn.addEventListener('click', () => {"
    new=once(new,a,JS+'\n    '+a)
    a='cartCount.textContent = cart.size;'
    new=once(new,a,a+'\n        tishCashRefresh();')
    # Refresh after the normal payment rule synchronizer, including split path.
    a='function syncPayment() {'
    new=once(new,a,a+'\n        queueMicrotask(tishCashRefresh);')
    a="function closeCheckout() {"
    new=once(new,a,a+"\n        if (tishCashReady) tishCashInput.value = '';")
    end=new.rfind('@endsection')
    if end<0:raise SystemExit('STOP: section end missing')
    new=new[:end]+CSS+'\n'+new[end:]
    node=shutil.which('node')
    if node:
        with tempfile.NamedTemporaryFile(mode='w',suffix='.js',encoding='utf-8') as t:
            t.write(JS);t.flush();subprocess.run([node,'--check',t.name],check=True)
    print('PASS: existing cash checkout, financial confirmation, and compact layout anchors')
    if args.check:print('CHECK ONLY - no changes');return
    backup=Path('/root/tish-backups/pos-fast-cash-v2931-'+datetime.now().strftime('%Y%m%d-%H%M%S-%f'))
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
    print('SUCCESS: TISH POS FAST CASH V29.3.1')
    print('SUCCESS: Direct cash shortcut, exact/rounded tender choices and change calculator')
    print('SUCCESS: Existing manual confirmation, permissions and server checks preserved')
    print('NO DATABASE OR PAYMENT SERVICE CHANGES')
    print('BACKUP:',backup)
if __name__=='__main__':main()
