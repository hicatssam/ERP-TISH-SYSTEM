#!/usr/bin/env python3
"""TISH V29.0.1a - compatible with existing retry alerts; repeat sound for new QR orders until cashier acknowledgment."""
import argparse, re, shutil, subprocess
from pathlib import Path
from datetime import datetime
FILE=Path('resources/views/restaurant/pos/partials/live-alerts.blade.php')
MARKER='TISH-QR-ACK-ALARM-V291'
ALARM="\n        // TISH-QR-ACK-ALARM-V291\n        const qrAlarm = (() => {\n            const Audio = window.AudioContext || window.webkitAudioContext;\n            const key = 'tish-qr-alarm-v291:' + String(branch) + ':' + String(@json(auth()->id()));\n            const pendingIds = new Set();\n            try {\n                const saved = JSON.parse(sessionStorage.getItem(key) || '[]');\n                if (Array.isArray(saved)) saved.forEach(id => {\n                    if (/^[1-9]\\d*$/.test(String(id))) pendingIds.add(String(id));\n                });\n            } catch (_) {}\n            let audio = null, output = null, loop = null, lastTone = -Infinity, unlocking = false;\n            const control = document.createElement('button');\n            control.type = 'button';\n            control.className = 'rb-btn rb-btn-light tish-qr-alarm-control';\n            control.style.cssText = 'font-size:12px;min-height:36px;white-space:normal;line-height:1.3';\n            control.setAttribute('aria-live', 'polite');\n            qrButton.insertAdjacentElement('afterend', control);\n            function save(){\n                try { sessionStorage.setItem(key, JSON.stringify([...pendingIds])); } catch (_) {}\n            }\n            function render(){\n                const ready = audio?.state === 'running';\n                control.hidden = !!ready && pendingIds.size === 0;\n                control.style.setProperty('display', control.hidden ? 'none' : 'inline-flex', 'important');\n                control.textContent = !Audio ? 'الصوت غير مدعوم' :\n                    !ready ? 'تفعيل صوت QR' + (pendingIds.size ? ' (' + pendingIds.size + ')' : '') :\n                    'إيقاف صوت QR (' + pendingIds.size + ')';\n                control.disabled = !Audio;\n                control.title = !ready ? 'اضغط لتفعيل التنبيه الصوتي في هذا المتصفح' :\n                    'إيقاف صوت التنبيهات الحالية فقط، الطلبات الجديدة ستنبه مجددًا';\n            }\n            function ring(force=false){\n                if (!pendingIds.size || audio?.state !== 'running' || !output) return;\n                const now = audio.currentTime;\n                if (!force && now - lastTone < 1) return;\n                lastTone = now;\n                output.gain.cancelScheduledValues(now);\n                output.gain.setValueAtTime(.28, now);\n                [880, 1175, 880].forEach((hz, i) => {\n                    const t = now + i * .24;\n                    const osc = audio.createOscillator(), envelope = audio.createGain();\n                    osc.type = 'sine'; osc.frequency.value = hz;\n                    envelope.gain.setValueAtTime(.001, t);\n                    envelope.gain.exponentialRampToValueAtTime(.8, t + .025);\n                    envelope.gain.exponentialRampToValueAtTime(.001, t + .18);\n                    osc.connect(envelope); envelope.connect(output);\n                    osc.start(t); osc.stop(t + .20);\n                    osc.onended = () => { osc.disconnect(); envelope.disconnect(); };\n                });\n            }\n            function sync(immediate=false){\n                if (!pendingIds.size) {\n                    if (loop !== null) clearInterval(loop);\n                    loop = null;\n                    if (output && audio) {\n                        output.gain.cancelScheduledValues(audio.currentTime);\n                        output.gain.setValueAtTime(0, audio.currentTime);\n                    }\n                } else if (audio?.state === 'running') {\n                    if (loop === null) loop = setInterval(() => ring(), 4000);\n                    if (immediate) ring();\n                }\n                render();\n            }\n            async function unlock(){\n                if (!Audio || unlocking || audio?.state === 'running') return;\n                unlocking = true;\n                try {\n                    if (!audio) {\n                        audio = new Audio();\n                        output = audio.createGain();\n                        output.gain.value = 0;\n                        output.connect(audio.destination);\n                        audio.addEventListener('statechange', () => sync(audio.state === 'running'));\n                    }\n                    await audio.resume();\n                } catch (_) {} finally {\n                    unlocking = false;\n                    sync(true);\n                }\n            }\n            function ack(id){\n                if (pendingIds.delete(String(id))) { save(); sync(); }\n            }\n            control.addEventListener('click', () => {\n                if (audio?.state !== 'running') { void unlock(); return; }\n                pendingIds.clear(); save(); sync();\n            });\n            // A real cashier interaction unlocks the browser audio policy.\n            document.addEventListener('click', e => {\n                if (!e.isTrusted) return;\n                if (e.target !== control) void unlock();\n                const row = e.target.closest?.('[data-qr-order-id]');\n                if (row && (e.target.closest('summary') || e.target.closest('button,a'))) {\n                    ack(row.dataset.qrOrderId);\n                }\n            }, true);\n            document.addEventListener('keydown', e => {\n                if (e.isTrusted && !e.repeat) void unlock();\n            }, true);\n            render();\n            return {\n                arrive(orders, previousCursor) {\n                    let added = false;\n                    for (const order of orders) {\n                        const id = Number(order.id);\n                        if (!Number.isSafeInteger(id) || id <= Number(previousCursor) || order.status === 'cancelled') continue;\n                        if (!pendingIds.has(String(id))) { pendingIds.add(String(id)); added = true; }\n                    }\n                    if (added) { save(); sync(true); }\n                },\n                decorate(toast, order) {\n                    // Only actual cashier interactions acknowledge this order.\n                    // Programmatic toast replacement or removal never acknowledges.\n                    toast.addEventListener('click', e => { if (e.isTrusted) ack(order.id); }, true);\n                }\n            };\n        })();\n"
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
    anchor=r'(?m)^[ \t]*function notify\(\s*orders\s*(?:,\s*retryAlert\s*=\s*false\s*)?\)\s*\{'
    matches=list(re.finditer(anchor,old))
    if len(matches)!=1 or 'const branch=' not in old or 'const setQrCount=' not in old:
        raise SystemExit('STOP: live alert context not found')
    m=matches[0]
    new=old[:m.start()]+ALARM+'\n'+old[m.start():]
    pattern=r"(?m)^([ \t]*)toast\.className\s*=\s*'tish-live-toast';"
    matches=list(re.finditer(pattern,new))
    if len(matches)!=1:
        raise SystemExit('STOP: toast anchor not unique')
    m=matches[0]
    new=new[:m.end()]+'\n'+m.group(1)+'qrAlarm.decorate(toast, latest);'+new[m.end():]
    pattern=r'if\s*\(\s*cursor\s*!==\s*null\s*&&\s*Array\.isArray\(data\.incoming\)\s*\)\s*\{\s*notify\(data\.incoming\);'
    matches=list(re.finditer(pattern,new))
    if len(matches)!=1:
        raise SystemExit('STOP: new-arrival poll anchor not unique')
    m=matches[0]
    segment=m.group().replace('notify(data.incoming);','qrAlarm.arrive(data.incoming, cursor);\n                    notify(data.incoming);')
    new=new[:m.start()]+segment+new[m.end():]
    # Cursor persistence recovers orders received during reload/disconnection.
    # First ever POS open still starts with the server baseline, not old orders.
    a='let cursor=null;'
    b='cursor=Number(data.next_cursor)||0;'
    if new.count(a)!=1 or new.count(b)!=1:
        raise SystemExit('STOP: live cursor anchors missing')
    new=new.replace(a,"""let cursor=null;
        const qrCursorKey='tish-qr-cursor-v291:'+String(branch)+':'+String(@json(auth()->id()));
        try {
            const saved=sessionStorage.getItem(qrCursorKey);
            if(saved!==null && /^\\d+$/.test(saved) && Number.isSafeInteger(Number(saved))) cursor=Number(saved);
        } catch (_) {}""",1)
    new=new.replace(b,b+"""
                try { sessionStorage.setItem(qrCursorKey,String(cursor)); } catch (_) {}""",1)
    print('PASS: live poll, toast and cursor anchors')
    if args.check:
        print('CHECK ONLY - no changes');return
    backup=Path('/root/tish-backups/qr-ack-alarm-v2901a-'+datetime.now().strftime('%Y%m%d-%H%M%S-%f'))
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
    print('SUCCESS: TISH QR ACK ALARM V29.0.1a')
    print('SUCCESS: Repeat 3-tone alarm every 4 seconds for unacknowledged arrivals')
    print('SUCCESS: Acknowledge individual toast/order or silence current pending alarms')
    print('SUCCESS: Session-scoped cursor and pending IDs retained during refresh')
    print('SUCCESS: No changes to financial operations, QR badge or polling frequency')
    print('BACKUP:',backup)
if __name__=='__main__':
    main()
