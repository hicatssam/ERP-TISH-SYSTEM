#!/usr/bin/env python3
"""TISH V29.8: optional cashier interaction sounds, separate from QR alarms."""
import argparse,shutil,subprocess,tempfile
from pathlib import Path
from datetime import datetime
FILE=Path('resources/views/restaurant/pos/index.blade.php')
MARK='TISH-POS-UI-SOUNDS-V298'
OLD_JS="\n    // TISH-POS-UI-SOUNDS-V298\n    const tishUiSoundButton = document.getElementById('tishPosUiSoundToggle');\n    const tishUiSoundKey = 'tish_pos_ui_sound_v1_'+cashierUserId+'_'+locationId;\n    let tishUiSoundEnabled = true;\n    let tishUiAudio = null;\n    let tishUiLastTone = -Infinity;\n    try { tishUiSoundEnabled = localStorage.getItem(tishUiSoundKey) !== 'off'; } catch (_) {}\n    function tishSyncUiSoundButton() {\n        tishUiSoundButton.textContent = tishUiSoundEnabled ? 'أصوات الكاشير: تشغيل' : 'أصوات الكاشير: كتم';\n        tishUiSoundButton.setAttribute('aria-pressed', String(tishUiSoundEnabled));\n    }\n    function tishUnlockUiSound(event) {\n        if (!event.isTrusted || !tishUiSoundEnabled) return;\n        try {\n            const Context = window.AudioContext || window.webkitAudioContext;\n            if (!Context) return;\n            if (!tishUiAudio || tishUiAudio.state === 'closed') tishUiAudio = new Context();\n            if (tishUiAudio.state === 'suspended') void tishUiAudio.resume().catch(()=>{});\n        } catch (_) {}\n    }\n    function tishPlayUiSound(kind) {\n        if (!tishUiSoundEnabled || !tishUiAudio || tishUiAudio.state !== 'running') return;\n        try {\n            const now=tishUiAudio.currentTime;\n            if (kind !== 'success' && now-tishUiLastTone<0.065) return;\n            tishUiLastTone=now;\n            const tones=kind==='success' ? [[620,0,.085],[880,.09,.12]] : kind==='remove' ? [[360,0,.06]] : [[720,0,.045]];\n            for(const [freq,offset,length] of tones){\n                const osc=tishUiAudio.createOscillator();\n                const gain=tishUiAudio.createGain();\n                const start=now+offset;\n                osc.type='sine';\n                osc.frequency.value=freq;\n                gain.gain.setValueAtTime(0.0001,start);\n                gain.gain.exponentialRampToValueAtTime(0.028,start+.008);\n                gain.gain.exponentialRampToValueAtTime(0.0001,start+length);\n                osc.connect(gain);gain.connect(tishUiAudio.destination);\n                osc.onended=()=>{osc.disconnect();gain.disconnect();};\n                osc.start(start);osc.stop(start+length+.005);\n            }\n        } catch (_) { /* UI sounds must never block sales. */ }\n    }\n    document.addEventListener('pointerdown',tishUnlockUiSound,{capture:true,passive:true});\n    document.addEventListener('keydown',tishUnlockUiSound,true);\n    tishUiSoundButton.addEventListener('click',event=>{\n        if (!event.isTrusted) return;\n        tishUiSoundEnabled=!tishUiSoundEnabled;\n        try {localStorage.setItem(tishUiSoundKey,tishUiSoundEnabled?'on':'off');}catch(_){}\n        tishSyncUiSoundButton();\n        if(tishUiSoundEnabled)tishUnlockUiSound(event);\n    });\n    tishSyncUiSoundButton();\n"
JS="\n    // TISH-POS-UI-SOUNDS-V298\n    // TISH-POS-UI-SOUNDS-REPAIR-V2982\n    const tishUiSoundButton = document.getElementById('tishPosUiSoundToggle');\n    const tishUiSoundTest = document.getElementById('tishPosUiSoundTest');\n    const tishUiSoundKey = 'tish_pos_ui_sound_v1_'+cashierUserId+'_'+locationId;\n    let tishUiSoundEnabled = true;\n    let tishUiAudio = null;\n    let tishUiLastTone = -Infinity;\n    let tishUiUnlock = null;\n    try {tishUiSoundEnabled=localStorage.getItem(tishUiSoundKey)!=='off';}catch(_){}\n    function tishSyncUiSoundButton(){\n        const label=tishUiSoundEnabled?'أصوات الكاشير: تشغيل':'أصوات الكاشير: كتم';\n        if(tishUiSoundButton){\n            tishUiSoundButton.textContent=label;\n            tishUiSoundButton.setAttribute('aria-pressed',String(tishUiSoundEnabled));\n        }\n    }\n    function tishUnlockUiSound(event){\n        if(event && !event.isTrusted)return Promise.resolve(false);\n        if(!tishUiSoundEnabled)return Promise.resolve(false);\n        try{\n            const Context=window.AudioContext||window.webkitAudioContext;\n            if(!Context)return Promise.resolve(false);\n            if(!tishUiAudio||tishUiAudio.state==='closed')tishUiAudio=new Context();\n            if(tishUiAudio.state==='running')return Promise.resolve(true);\n            if(!tishUiUnlock){\n                tishUiUnlock=tishUiAudio.resume().then(()=>tishUiAudio.state==='running',()=>false)\n                    .finally(()=>{tishUiUnlock=null;});\n            }\n            return tishUiUnlock;\n        }catch(_){return Promise.resolve(false);}\n    }\n    function tishEmitUiSound(kind){\n        if(!tishUiSoundEnabled||!tishUiAudio||tishUiAudio.state!=='running')return false;\n        try{\n            const now=tishUiAudio.currentTime;\n            if(kind!=='success'&&kind!=='test'&&now-tishUiLastTone<.05)return true;\n            tishUiLastTone=now;\n            const tones=kind==='test'?[[520,0,.16],[780,.18,.18]]:\n                kind==='success'?[[620,0,.09],[880,.10,.14]]:\n                kind==='remove'?[[440,0,.085]]:[[760,0,.075]];\n            for(const [freq,offset,length] of tones){\n                const osc=tishUiAudio.createOscillator(),gain=tishUiAudio.createGain(),start=now+offset;\n                osc.type='sine';osc.frequency.value=freq;\n                gain.gain.setValueAtTime(.0001,start);\n                gain.gain.exponentialRampToValueAtTime(kind==='test'?.16:.10,start+.012);\n                gain.gain.exponentialRampToValueAtTime(.0001,start+length);\n                osc.connect(gain);gain.connect(tishUiAudio.destination);\n                osc.onended=()=>{osc.disconnect();gain.disconnect();};\n                osc.start(start);osc.stop(start+length+.005);\n            }\n            return true;\n        }catch(_){return false;}\n    }\n    function tishPlayUiSound(kind){\n        if(!tishUiSoundEnabled)return;\n        if(tishUiAudio?.state==='running'){tishEmitUiSound(kind);return;}\n        // Resume can complete after the very first product click.\n        void tishUnlockUiSound().then(ok=>{if(ok)tishEmitUiSound(kind);}).catch(()=>{});\n    }\n    function tishSetUiSound(enabled){\n        tishUiSoundEnabled=enabled;\n        try{localStorage.setItem(tishUiSoundKey,enabled?'on':'off');}catch(_){}\n        tishSyncUiSoundButton();\n    }\n    document.addEventListener('pointerdown',event=>{if(event.isTrusted)void tishUnlockUiSound(event);},{capture:true,passive:true});\n    document.addEventListener('keydown',event=>{if(event.isTrusted)void tishUnlockUiSound(event);},true);\n    document.addEventListener('click',event=>{if(event.isTrusted)void tishUnlockUiSound(event);},true);\n    tishUiSoundButton?.addEventListener('click',event=>{\n        if(!event.isTrusted)return;\n        tishSetUiSound(!tishUiSoundEnabled);\n        if(tishUiSoundEnabled)void tishUnlockUiSound(event).then(ok=>{if(ok)tishEmitUiSound('test');});\n    });\n    tishUiSoundTest?.addEventListener('click',async event=>{\n        if(!event.isTrusted)return;\n        tishSetUiSound(true);\n        let timer;\n        try{\n            const ok=await Promise.race([tishUnlockUiSound(event),new Promise(resolve=>{timer=setTimeout(()=>resolve(false),1800);})]);\n            if(ok&&tishEmitUiSound('test'))statusMessage('تم إرسال نغمة الاختبار. إذا لم تسمعها افحص كتم التبويب وصوت الجهاز.','success');\n            else statusMessage('تعذر تشغيل الصوت في المتصفح. تحقق من السماح بالصوت لهذا الموقع.','error');\n        }finally{clearTimeout(timer);}\n    });\n    tishSyncUiSoundButton();\n"
REPAIR='TISH-POS-UI-SOUNDS-REPAIR-V2982'
TEST_BUTTON='<button type="button" class="rb-btn rb-btn-light" id="tishPosUiSoundTest">اختبار صوت الكاشير</button>'
def once(s,a,b):
    if s.count(a)!=1:raise SystemExit('STOP: expected one anchor: '+a[:140])
    return s.replace(a,b,1)
def patch(s):
    if REPAIR in s:return s
    if MARK in s:
        s=once(s,OLD_JS.strip(),JS.strip())
    else:
        s=install_original_hooks(s)
    a='<div class="rb-pos-more-tools-items">'
    return once(s,a,a+'\n                    '+TEST_BUTTON)
def install_original_hooks(s):
    for a in ['const cashierUserId =','const locationId =','id="rbPosMoreTools"','function addCartItem(row) {','function renderCart() {']:
        if a not in s:raise SystemExit('STOP: missing '+a)
    a='<div class="rb-pos-more-tools-items">'
    s=once(s,a,a+'\n                    <button type="button" class="rb-btn rb-btn-light" id="tishPosUiSoundToggle" aria-pressed="true" title="أصوات إضافة وحذف الأصناف ونجاح الطلب، مستقلة عن صوت QR">أصوات الكاشير: تشغيل</button>')
    a='function addCartItem(row) {'
    # All user interaction handlers run after the synchronous initialization.
    s=once(s,a,JS+'\n    '+a)
    start=s.index(a);end=s.index('function closeProductOptions()',start)
    part=s[start:end]
    part=once(part,'renderCart();',"renderCart();\n        tishPlayUiSound('add');")
    s=s[:start]+part+s[end:]
    start=s.index("cartItems.addEventListener('click', event => {");end=s.index("cartItems.addEventListener('input', event => {",start)
    part=s[start:end]
    a="            renderCart();"
    part=once(part,a,a+"\n            if (['plus','minus','remove'].includes(actionButton.dataset.cartAction)) tishPlayUiSound(actionButton.dataset.cartAction === 'plus' ? 'add' : 'remove');")
    s=s[:start]+part+s[end:]
    # Scope the success anchor to submitOrder, not local draft saving.
    start=s.index('async function submitOrder(action) {')
    end=s.index("productGrid.addEventListener('click', event => {",start)
    part=s[start:end]
    a='rbCheckoutSucceeded = true;'
    part=once(part,a,a+"\n        tishPlayUiSound('success');")
    s=s[:start]+part+s[end:]
    return s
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
        print('PASS: sound JavaScript syntax')
    print('PASS: cart actions, successful checkout and independent sound control anchors')
    if args.check:print('CHECK ONLY - no changes');return
    backup=Path('/root/tish-backups/pos-ui-sounds-v2982-'+datetime.now().strftime('%Y%m%d-%H%M%S-%f'))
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
    print('SUCCESS: TISH POS UI SOUNDS V29.8.2')
    print('SUCCESS: Audible add/remove tones, confirmed order success tone and manual audio test')
    print('SUCCESS: Independent sound toggle in More tools, saved per cashier/branch/browser')
    print('NO DATABASE, PAYMENT SERVICE OR QR ALARM CHANGES')
    print('BACKUP:',backup)
if __name__=='__main__':main()
