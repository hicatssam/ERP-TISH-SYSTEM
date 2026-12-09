#!/usr/bin/env python3
from pathlib import Path
from datetime import datetime
import shutil,subprocess,sys,hashlib
pos=Path('resources/views/restaurant/pos/index.blade.php')
guard=Path('app/Http/Middleware/EnsureTishCashierWorkspace.php')
login=Path('resources/views/auth/login.blade.php')
if not all(p.is_file() for p in [pos,guard,login]):sys.exit('Cashier V1/V2 required')
old=pos.read_text()
if 'TISH-CASHIER-POS-HISTORY-V3' in old:sys.exit('Cashier POS history V3 already installed')
if 'tish-login-history-v2' not in login.read_text():sys.exit('Install cashier login history V2 first')
if 'tish-cashier-logout' not in old:sys.exit('Cashier V1 POS markup missing')
anchor='let rbCheckoutSucceeded = false;'
if old.count(anchor)!=1 or 'function preserveUnfinishedCart()' not in old or 'let rbSubmitting = false;' not in old:
    sys.exit('POS cart/checkout compatibility guard; no files changed')
snippet="    // TISH-CASHIER-POS-HISTORY-V3\n    @if(\\App\\Support\\TishCashierMode::applies(auth()->user()))\n    (() => {\n        const key = 'tishCashierPosHistoryV3';\n        const currentUrl = window.location.href;\n        let leaving = false;\n        let refreshing = false;\n        function stateWith(position) {\n            const old = history.state;\n            return {...(old && typeof old === 'object' ? old : {}), [key]: position};\n        }\n        function arm() {\n            if (leaving || refreshing) return;\n            try {\n                if (history.state?.[key] === 'top') return;\n                history.replaceState(stateWith('base'), '', currentUrl);\n                history.pushState(stateWith('top'), '', currentUrl);\n            } catch (_) {\n                // Browser restrictions: server-side V1/V2 still protect all routes.\n            }\n        }\n        arm();\n        window.addEventListener('popstate', () => {\n            if (leaving || refreshing) return;\n            // Restore the POS entry immediately before refreshing.\n            arm();\n            // Never interrupt an in-flight sale or discard an unfinished cart.\n            if (rbSubmitting || cart.size || rbCheckoutSucceeded) {\n                if (!rbSubmitting && !rbCheckoutSucceeded) {\n                    statusMessage('أنت داخل نقطة البيع. احتفظنا بالطلب الحالي دون تحديث الصفحة.');\n                }\n                return;\n            }\n            refreshing = true;\n            window.location.reload();\n        });\n        window.addEventListener('pageshow', event => {\n            if (event.persisted && !leaving) {\n                // Revalidate a restored POS page against the existing session.\n                if (!rbSubmitting && !cart.size && !rbCheckoutSucceeded && !refreshing) {\n                    refreshing = true;\n                    window.location.reload();\n                } else {\n                    arm();\n                }\n            }\n        });\n        document.addEventListener('submit', event => {\n            if (event.target?.matches('.tish-cashier-logout')) leaving = true;\n        });\n    })();\n    @endif\n\n"
new=old.replace(anchor,anchor+'\n\n'+snippet,1)
# Validate the injected JavaScript alone (Blade gate is compiled separately).
plain='\n'.join(line for line in snippet.splitlines() if not line.strip().startswith(('@if(', '@endif')))
subprocess.run(['node','--check','-'],input=plain,text=True,check=True)
backup=Path('/root/tish-menu-backups')/('cashier-pos-history-v3-'+datetime.now().strftime('%Y%m%d-%H%M%S'))
backup.mkdir(parents=True)
shutil.copy2(pos,backup/pos.name)
digest=hashlib.sha256(guard.read_bytes()).hexdigest()
try:
    pos.write_text(new)
    for cmd in ['view:clear','view:cache']:subprocess.run(['sudo','-u','user','php','artisan',cmd],check=True)
    compiled=[p for p in Path('storage/framework/views').glob('*.php') if str(pos.resolve()) in p.read_text(errors='ignore')]
    if not compiled:raise RuntimeError('Compiled POS view missing')
    for p in compiled:subprocess.run(['php','-l',str(p)],check=True)
    if hashlib.sha256(guard.read_bytes()).hexdigest()!=digest:raise RuntimeError('Unexpected middleware change')
    print('SUCCESS: TISH CASHIER POS HISTORY V3')
    print('BACKUP:',backup)
    print('BACK: SAME POS URL; REFRESH ONLY WHEN NO CART OR CHECKOUT IN PROGRESS; LOGOUT STILL AVAILABLE')
except Exception:
    shutil.copy2(backup/pos.name,pos)
    subprocess.run(['sudo','-u','user','php','artisan','view:clear'],check=False)
    raise
