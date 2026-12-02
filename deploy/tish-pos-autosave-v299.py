#!/usr/bin/env python3
"""TISH V29.9: continuous local cart recovery with conservative uncertain payment handling."""
import argparse,shutil,subprocess,tempfile
from pathlib import Path
from datetime import datetime
FILE=Path('resources/views/restaurant/pos/index.blade.php')
MARK='TISH-POS-AUTOSAVE-V299'
JS="\n    // TISH-POS-AUTOSAVE-V299\n    const tishRecoveryOwner = window.crypto?.randomUUID?.() || String(Date.now())+'-'+Math.random();\n    let tishRecoverySignature = '';\n    let tishRecoveryWarning = false;\n    var tishRecoveryReady = true;\n    const tishRecoveryStatus = document.getElementById('tishRecoveryStatus');\n    const tishRecoveryOpen = document.getElementById('tishRecoveryOpen');\n    function tishRecoveryAttempt() {\n        try {return JSON.parse(sessionStorage.getItem(posAttemptKey)||'null');} catch (_) {return null;}\n    }\n    function tishRecoveryLabel(text, warning=false) {\n        if (!tishRecoveryStatus) return;\n        tishRecoveryStatus.textContent=text;\n        tishRecoveryStatus.classList.toggle('tish-recovery-warning',warning);\n    }\n    function tishArchiveRecovery(previous) {\n        if (!previous?.items?.length) return;\n        const rows=savedDrafts();\n        // Preserve prior recovery before replacing it, never silently discard it.\n        const id=window.crypto?.randomUUID?.();\n        if (!id) throw new Error('Recovery storage unavailable');\n        localStorage.setItem(savedDraftsKey,JSON.stringify([{...previous,local_id:id},...rows]));\n    }\n    function tishWriteRecovery(draft, adopt=false) {\n        const previous=loadLocalDraft();\n        const same=adopt && !draft.local_id;\n        if(previous?.items?.length && previous.tish_auto_owner!==tishRecoveryOwner && !same) {\n            tishArchiveRecovery(previous);\n        }\n        const attempt=tishRecoveryAttempt();\n        const next={...draft,local_id:null,tish_auto_owner:tishRecoveryOwner,\n            tish_uncertain_token: draft.tish_uncertain_token || attempt?.token || null};\n        localStorage.setItem(draftKey,JSON.stringify(next));\n        return next;\n    }\n    function tishAutoSave() {\n        if(!tishRecoveryReady || rbCheckoutSucceeded) return false;\n        try {\n            if(!cart.size) {\n                const previous=loadLocalDraft();\n                if(previous?.tish_auto_owner===tishRecoveryOwner && !previous.tish_uncertain_token && !tishRecoveryAttempt()) localStorage.removeItem(draftKey);\n                tishRecoverySignature='';\n                tishRecoveryLabel('');\n                tishRecoveryOpen.hidden=!loadLocalDraft()?.items?.length;\n                return false;\n            }\n            const draft=serializeDraft();\n            const attempt=tishRecoveryAttempt();\n            const signature=JSON.stringify([draft.items,draft.fields,attempt?.token||null]);\n            const previous=loadLocalDraft();\n            // Don't overwrite the original uncertain snapshot with edited cart data.\n            if(previous?.tish_auto_owner===tishRecoveryOwner && previous.tish_uncertain_token\n                && (!attempt || attempt.token!==previous.tish_uncertain_token || attempt.fingerprint!==checkoutFingerprint())) {\n                tishRecoveryLabel('محاولة دفع تحتاج تحقق — نسخة الاسترداد محفوظة',true);\n                return false;\n            }\n            if(signature!==tishRecoverySignature || previous?.tish_auto_owner!==tishRecoveryOwner) {\n                tishWriteRecovery(draft);\n                tishRecoverySignature=signature;\n            }\n            tishRecoveryWarning=false;\n            tishRecoveryOpen.hidden=true;\n            tishRecoveryLabel(attempt?.token?'محاولة الدفع محفوظة محليًا':'تم حفظ السلة تلقائيًا',!!attempt?.token);\n            return true;\n        } catch (_) {\n            tishRecoveryLabel('الحفظ المحلي غير متاح',true);\n            if(!tishRecoveryWarning) {\n                tishRecoveryWarning=true;\n                statusMessage('تعذر حفظ نسخة استرداد للسلة على هذا المتصفح. لا تغلق الصفحة قبل إتمام الطلب أو حفظ المسودة.','error');\n            }\n            return false;\n        }\n    }\n    form.addEventListener('input',()=>queueMicrotask(tishAutoSave));\n    form.addEventListener('change',()=>queueMicrotask(tishAutoSave));\n    document.addEventListener('visibilitychange',()=>{if(document.visibilityState==='hidden')tishAutoSave();});\n    tishRecoveryOpen.addEventListener('click',()=>{\n        if(cart.size || rbSubmitting || rbCheckoutSucceeded)return;\n        const draft=loadLocalDraft();\n        if(draft?.items?.length)openDraftPreview(draft,'local');\n    });\n"
MARKUP="<div class=\"tish-recovery-line\">\n                        <span id=\"tishRecoveryStatus\" role=\"status\" aria-live=\"polite\"></span>\n                        <button type=\"button\" id=\"tishRecoveryOpen\" hidden>استرجاع السلة المحفوظة</button>\n                    </div>\n                    "
CSS="\n<style>\n/* TISH-POS-AUTOSAVE-V299 */\n#rbPosRoot .tish-recovery-line{display:flex;align-items:center;justify-content:space-between;gap:6px;margin:0 10px;flex:0 0 auto;min-width:0}\n#rbPosRoot #tishRecoveryStatus{color:#15803d;font-size:10px;line-height:1.4}\n#rbPosRoot #tishRecoveryStatus.tish-recovery-warning{color:#b45309}\n#rbPosRoot #tishRecoveryOpen{font:inherit;font-size:12px;font-weight:750;min-height:34px;padding:4px 9px;border:1px solid var(--rb-border,#ddd);border-radius:7px;color:inherit;background:transparent;cursor:pointer}\n#rbPosRoot #tishRecoveryOpen[hidden],#rbPosRoot .tish-recovery-line:has(#tishRecoveryStatus:empty):has(#tishRecoveryOpen[hidden]){display:none!important}\n</style>\n"
def once(s,a,b):
    if s.count(a)!=1:raise SystemExit('STOP: expected one anchor: '+a[:130])
    return s.replace(a,b,1)
def patch(s):
    if MARK in s:return s
    for a in ['const draftKey =','const savedDraftsKey =','const posAttemptKey =','function checkoutFingerprint()','function serializeDraft()','function loadLocalDraft()','function openDraftPreview(draft, kind)','let rbCheckoutSucceeded = false;']:
        if a not in s:raise SystemExit('STOP: missing '+a)
    a='<div id="rbHiddenItems"></div>'
    s=once(s,a,MARKUP+a)
    # Place declarations after checkout flags, before the first user interaction.
    a='let rbCheckoutSucceeded = false;'
    s=once(s,a,a+'\n'+JS)
    start=s.index('function preserveUnfinishedCart() {');end=s.index('function saveLocalDraft()',start)
    s=s[:start]+"""function preserveUnfinishedCart() {
        return tishAutoSave();
    }

    """+s[end:]
    a='cartCount.textContent = cart.size;'
    s=once(s,a,a+'\n        if (tishRecoveryReady) tishAutoSave();')
    a='item.kitchen_notes = noteInput.value.slice(0, 500);\n        syncHiddenItems();'
    s=once(s,a,a+'\n        tishAutoSave();')
    a='async function restoreLocalDraft(draft = loadLocalDraft()) {'
    s=once(s,a,a+"""
        if (draft?.tish_uncertain_token && tishRecoveryAttempt()?.token!==draft.tish_uncertain_token) {
            statusMessage('هذه مسودة لمحاولة دفع غير محسومة من جلسة سابقة. افحص الطلبات والدفعات مع المدير قبل حذفها أو إعادة إدخال الطلب.','error');
            return;
        }
""")
    a='localStorage.setItem(draftKey, JSON.stringify(draft));\n            if (draft.local_id)'
    s=once(s,a,'tishWriteRecovery(draft,true);\n            if (draft.local_id)')
    # Never restore a previous cashier acknowledgement for a new unsent draft.
    a='splitConfirmations[i].checked = Boolean(part.payment_received_confirmed);'
    s=once(s,a,"splitConfirmations[i].checked = Boolean(draft.tish_uncertain_token && part.payment_received_confirmed);")
    a='const response = await fetch(\n            form.action,'
    s=once(s,a,'preserveUnfinishedCart(); // Save cart and attempt marker before the POST.\n        '+a)
    a='localStorage.setItem(draftKey, JSON.stringify(serializeDraft()));\n                renderLocalDraftCard();'
    s=once(s,a,'preserveUnfinishedCart();\n                renderLocalDraftCard();')
    # Ask for explicit verification before discarding an uncertain recovery.
    a="card.querySelector('.rb-draft-delete').onclick = () => {"
    s=once(s,a,a+"""
                if(draft.tish_uncertain_token && !window.confirm('هذه المسودة مرتبطة بمحاولة دفع غير محسومة. هل تحققت من الطلب والدفعة في النظام وتريد حذف النسخة المحلية فقط؟'))return;
""")
    a='function clearOrder(ask = true) {'
    # The actual function is async; the substring remains unique.
    s=once(s,a,a+"\n        if (ask && tishRecoveryAttempt() && !window.confirm('تحقق أولًا من نتيجة محاولة الدفع السابقة. هل تريد ترك الطلب الحالي؟')) return;")
    end=s.rfind('@endsection')
    if end<0:raise SystemExit('STOP: section end missing')
    return s[:end]+CSS+'\n'+s[end:]
def main():
    ap=argparse.ArgumentParser()
    ap.add_argument('--root',default='/home/user/htdocs/srv2185190.hstgr.cloud')
    ap.add_argument('--check',action='store_true')
    args=ap.parse_args();root=Path(args.root).resolve();p=root/FILE
    old=p.read_text(encoding='utf-8');new=patch(old)
    if old==new:print('ALREADY INSTALLED');return
    node=shutil.which('node')
    if node:
        with tempfile.NamedTemporaryFile(mode='w',suffix='.js',encoding='utf-8') as t:
            t.write(JS);t.flush();subprocess.run([node,'--check',t.name],check=True)
        print('PASS: autosave JavaScript syntax')
    print('PASS: existing draft storage, restore and checkout anchors')
    if args.check:print('CHECK ONLY - no changes');return
    backup=Path('/root/tish-backups/pos-autosave-v299-'+datetime.now().strftime('%Y%m%d-%H%M%S-%f'))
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
    print('SUCCESS: TISH POS AUTOSAVE V29.9')
    print('SUCCESS: Continuous local cart snapshots and explicit restore entry')
    print('SUCCESS: Prior recovery archived; uncertain payment drafts not replayed across sessions')
    print('NO DATABASE, PAYMENT SERVICE OR QR ALARM CHANGES')
    print('BACKUP:',backup)
if __name__=='__main__':main()
