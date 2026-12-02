#!/usr/bin/env python3
"""TISH V29.7: undo the latest cart removal or decrement, without financial writes."""
import argparse,shutil,subprocess,tempfile
from pathlib import Path
from datetime import datetime
FILE=Path('resources/views/restaurant/pos/index.blade.php')
MARK='TISH-POS-CART-UNDO-V297'
MARKUP="<div id=\"tishCartUndo\" class=\"tish-cart-undo\" hidden>\n                        <span id=\"tishCartUndoMessage\" role=\"status\" aria-live=\"polite\"></span>\n                        <button type=\"button\" id=\"tishCartUndoButton\">تراجع</button>\n                    </div>\n                    "
JS="\n    // TISH-POS-CART-UNDO-V297\n    const tishUndoBar = document.getElementById('tishCartUndo');\n    const tishUndoMessage = document.getElementById('tishCartUndoMessage');\n    const tishUndoButton = document.getElementById('tishCartUndoButton');\n    let tishUndoState = null;\n    let tishUndoTimer = null;\n    var tishUndoReady = true;\n    function tishClearCartUndo() {\n        if (!tishUndoReady) return;\n        clearTimeout(tishUndoTimer);\n        tishUndoTimer = null;\n        tishUndoState = null;\n        tishUndoBar.hidden = true;\n        tishUndoMessage.textContent = '';\n    }\n    function tishUndoAllowed() {\n        if (rbSubmitting || rbCheckoutSucceeded) return false;\n        try { return !sessionStorage.getItem(posAttemptKey); } catch (_) { return false; }\n    }\n    function tishCaptureCartUndo(key, item, action) {\n        if (!['minus','remove'].includes(action) || !tishUndoAllowed()) return null;\n        // Snapshot only the affected row, not payment or customer fields.\n        return {\n            key,\n            index: [...cart.keys()].indexOf(key),\n            row: {...item, modifiers: item.modifiers.map(m=>({...m}))},\n            action,\n        };\n    }\n    function tishCartUndoSignature() {\n        return JSON.stringify([...cart.values()].map(row=>[row.key,row.quantity,row.price,row.kitchen_notes]));\n    }\n    function tishShowCartUndo(state) {\n        if (!state || !tishUndoAllowed()) return;\n        state.signature = tishCartUndoSignature();\n        tishUndoState = state;\n        tishUndoMessage.textContent = (state.action === 'remove' || !cart.has(state.key)\n            ? 'تم حذف ' : 'تم تقليل كمية ') + state.row.name;\n        tishUndoBar.hidden = false;\n        tishUndoTimer = setTimeout(tishClearCartUndo,10000);\n    }\n    tishUndoButton.addEventListener('click',()=>{\n        const state=tishUndoState;\n        if (!state || !tishUndoAllowed() || state.signature!==tishCartUndoSignature()) {\n            tishClearCartUndo();\n            return;\n        }\n        const entries=[...cart.entries()].filter(([key])=>key!==state.key);\n        entries.splice(Math.max(0,state.index),0,[state.key,state.row]);\n        tishClearCartUndo();\n        cart.clear();\n        entries.forEach(([key,row])=>cart.set(key,row));\n        renderCart();\n        statusMessage('تم استرجاع الصنف والكمية السابقة.','success');\n    });\n"
CSS="\n<style>\n/* TISH-POS-CART-UNDO-V297 */\n#rbPosRoot #tishCartUndo[hidden]{display:none!important}\n#rbPosRoot #tishCartUndo{display:flex;flex:0 0 auto;align-items:center;gap:8px;margin:3px 10px;padding:5px 8px;border:1px solid var(--rb-border,#ddd);border-radius:8px;background:rgba(128,128,128,.07);min-width:0}\n#rbPosRoot #tishCartUndoMessage{flex:1;min-width:0;overflow:hidden;text-overflow:ellipsis;white-space:nowrap;font-size:12px}\n#rbPosRoot #tishCartUndoButton{flex:0 0 auto;min-height:32px;padding:4px 12px;border-radius:6px;border:1px solid #15803d;background:transparent;color:#15803d;font:inherit;font-size:12px;font-weight:750;cursor:pointer}\n#rbPosRoot #tishCartUndoButton:focus-visible{outline:2px solid #15803d;outline-offset:2px}\n</style>\n"
def once(s,a,b):
    if s.count(a)!=1:raise SystemExit('STOP: expected one anchor: '+a[:140])
    return s.replace(a,b,1)
def patch(old):
    if MARK in old:return old
    for a in ['id="rbCartScroll"','const posAttemptKey =','let rbCheckoutSucceeded =','function renderCart()','TISH-POS-COMPACT-V2921']:
        if a not in old:raise SystemExit('STOP: missing '+a)
    a='<div id="rbHiddenItems"></div>'
    new=once(old,a,MARKUP+a)
    a="cartItems.addEventListener('click', event => {"
    new=once(new,a,JS+'\n    '+a)
    a="if (actionButton.dataset.cartAction === 'plus') {"
    new=once(new,a,"const tishUndoCandidate = tishCaptureCartUndo(key,item,actionButton.dataset.cartAction);\n            "+a)
    a="            renderCart();\n            return;\n        }\n\n        const noteButton = event.target.closest('[data-note-toggle]');"
    new=once(new,a,a.replace("renderCart();","renderCart();\n            tishShowCartUndo(tishUndoCandidate);",1))
    a="function renderCart() {"
    new=once(new,a,a+"\n        tishClearCartUndo();")
    a="item.kitchen_notes = noteInput.value.slice(0, 500);"
    new=once(new,a,"tishClearCartUndo();\n        "+a)
    a="async function submitOrder(action) {"
    new=once(new,a,a+"\n    tishClearCartUndo();")
    end=new.rfind('@endsection')
    if end<0:raise SystemExit('STOP: section end missing')
    return new[:end]+CSS+'\n'+new[end:]
def main():
    ap=argparse.ArgumentParser()
    ap.add_argument('--root',default='/home/user/htdocs/srv2185190.hstgr.cloud')
    ap.add_argument('--check',action='store_true')
    args=ap.parse_args();root=Path(args.root).resolve();p=root/FILE
    old=p.read_text(encoding='utf-8');new=patch(old)
    if new==old:print('ALREADY INSTALLED');return
    node=shutil.which('node')
    if node:
        with tempfile.NamedTemporaryFile(mode='w',suffix='.js',encoding='utf-8') as t:
            t.write(JS);t.flush();subprocess.run([node,'--check',t.name],check=True)
        print('PASS: undo JavaScript syntax')
    print('PASS: cart decrement, removal, note and submission anchors')
    if args.check:print('CHECK ONLY - no changes');return
    backup=Path('/root/tish-backups/pos-cart-undo-v297-'+datetime.now().strftime('%Y%m%d-%H%M%S-%f'))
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
    print('SUCCESS: TISH POS CART UNDO V29.7')
    print('SUCCESS: Undo latest decrement/removal within 10 seconds, preserving row options and notes')
    print('SUCCESS: Undo invalidated by subsequent cart changes or checkout submission')
    print('NO DATABASE, PAYMENT SERVICE OR QR ALERT CHANGES')
    print('BACKUP:',backup)
if __name__=='__main__':main()
