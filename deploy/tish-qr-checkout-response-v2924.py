#!/usr/bin/env python3
"""TISH V29.2.4 - checkout response recovery and bounded optional push."""
import argparse, shutil, subprocess
from datetime import datetime
from pathlib import Path
FILE=Path('resources/views/customer-menu/checkout/checkout.blade.php')
MARK='TISH-QR-CHECKOUT-RESPONSE-V2924'
def once(s,a,b):
    if s.count(a)!=1:raise SystemExit('STOP: anchor not unique: '+a[:130])
    return s.replace(a,b,1)
def main():
    ap=argparse.ArgumentParser()
    ap.add_argument('--root',default='/home/user/htdocs/srv2185190.hstgr.cloud')
    ap.add_argument('--check',action='store_true')
    args=ap.parse_args();root=Path(args.root).resolve();p=root/FILE
    old=p.read_text(encoding='utf-8')
    if MARK in old:print('ALREADY INSTALLED');return
    a="document.getElementById('checkoutForm').addEventListener('submit', async e => {"
    new=once(old,a,"""// """+MARK+"""
function tishRevealCheckoutError() {
    const field = document.getElementById('checkoutError');
    if (!field || !field.textContent.trim()) return;
    field.setAttribute('role','alert');
    field.setAttribute('tabindex','-1');
    field.focus({preventScroll:true});
    field.scrollIntoView({block:'center',behavior:'smooth'});
}
document.getElementById('checkoutForm').addEventListener('invalid', event => {
    const field = document.getElementById('checkoutError');
    if (field) {
        field.setAttribute('role','alert');
        field.textContent = menuT('راجع الحقول المطلوبة قبل إرسال الطلب.');
    }
}, true);
"""+a)
    # Only change the verified submit block, not loading payment options or queue requests.
    start=new.index(a);end=new.index('// Start checkout infrastructure first.',start)
    part=new[start:end]
    part=once(part,"if (!rows.length) return;","""if (!rows.length) {
        const field = document.getElementById('checkoutError');
        field.textContent = menuT('السلة فارغة. أضف الأصناف قبل إرسال الطلب.');
        tishRevealCheckoutError();
        return;
    }""")
    part=once(part,"""        const response = await fetch(ORDER_URL, {
            method: 'POST',
            headers: { Accept: 'application/json', 'X-CSRF-TOKEN': CSRF },
            body: formData,
        });
        const data = await response.json().catch(() => ({}));""","""        const controller = new AbortController();
        const timeout = setTimeout(() => controller.abort(), 45000);
        let response, data;
        try {
            response = await fetch(ORDER_URL, {
                method: 'POST',
                headers: { Accept: 'application/json', 'X-CSRF-TOKEN': CSRF },
                body: formData,
                credentials: 'same-origin',
                cache: 'no-store',
                signal: controller.signal,
            });
            data = await response.json().catch(() => ({}));
        } catch (networkError) {
            throw new Error(menuT('تعذر التأكد من وصول الطلب. لا تعِد التحويل. أعد المحاولة بنفس السلة والصفحة للتحقق من الطلب.'));
        } finally {
            clearTimeout(timeout);
        }""")
    part=once(part,"if (!data.track_url) throw new Error(menuT('تعذر قراءة نتيجة الطلب. أعد المحاولة بنفس الصفحة.'));","""if (data.ok !== true || !data.order_number || !data.order_id || !data.track_url) {
            throw new Error(menuT('تعذر التأكد من نتيجة الطلب. لا تعِد التحويل. أعد المحاولة بنفس الصفحة.'));
        }
        const tracking = new URL(data.track_url, window.location.origin);
        if (tracking.origin !== window.location.origin || !tracking.pathname.startsWith('/menu/track/')) {
            throw new Error(menuT('تعذر فتح رابط تتبع الطلب. لا تعِد التحويل وتواصل مع المطعم.'));
        }""")
    part=once(part,"""        checkoutSucceeded = true;

        CM.pushOrder({""","""        checkoutSucceeded = true;
        // Navigation must not depend on optional local storage or push registration.
        button.textContent = menuT('تم استلام الطلب') + ' ' + data.order_number;
        const goToTracking = () => { window.location.assign(tracking.href); };
        setTimeout(goToTracking, 2200);
        try {
        CM.pushOrder({""")
    part=once(part,"""        tishClearPaymentDraft();
        CM.clearCart();
        CM.toast('تم استلام طلبك بنجاح');
        await attachPreparedTishPush(data);
        setTimeout(() => { window.location.href = data.track_url || TRACK_BASE; }, 700);""","""        } catch (_) {}
        try { tishClearPaymentDraft(); } catch (_) {}
        try { CM.clearCart(); } catch (_) {}
        try { CM.toast('تم استلام طلبك بنجاح: ' + data.order_number); } catch (_) {}
        // Best effort: the hard navigation deadline above remains active.
        try { await Promise.race([
            Promise.resolve().then(() => attachPreparedTishPush(data)).catch(() => {}),
            new Promise(resolve => setTimeout(resolve, 1000))
        ]); } catch (_) {}
        goToTracking();""")
    part=once(part,"""        error.textContent = menuT(err.message);
        error.focus();""","""        error.textContent = menuT(err.message || 'تعذر إرسال الطلب. لا تعِد التحويل قبل التأكد من حالة الطلب.');
        tishRevealCheckoutError();""")
    new=new[:start]+part+new[end:]
    print('PASS: verified checkout submit, idempotency and tracking anchors')
    if args.check:print('CHECK ONLY - no changes');return
    backup=Path('/root/tish-backups/qr-checkout-response-v2924-'+datetime.now().strftime('%Y%m%d-%H%M%S-%f'))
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
    print('SUCCESS: TISH QR CHECKOUT RESPONSE V29.2.4')
    print('SUCCESS: Verified order receipt and bounded optional push navigation')
    print('SUCCESS: Network timeout and visible submission errors; existing request token retained')
    print('NO DATABASE OR PAYMENT RULE CHANGES')
    print('BACKUP:',backup)
if __name__=='__main__':main()
