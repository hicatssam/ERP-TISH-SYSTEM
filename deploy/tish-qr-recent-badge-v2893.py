#!/usr/bin/env python3
"""TISH V28.9.3 - QR badge counts orders created in the rolling last 10 minutes."""
import argparse
from pathlib import Path
from datetime import datetime
import re
import shutil
import subprocess
import tempfile

CTRL=Path('app/Http/Controllers/Restaurant/RestaurantPosController.php')
VIEW=Path('resources/views/restaurant/pos/partials/live-alerts.blade.php')
MARKER='TISH-QR-RECENT-BADGE-V2893'

def main():
    ap=argparse.ArgumentParser()
    ap.add_argument('--root',default='/home/user/htdocs/srv2185190.hstgr.cloud')
    ap.add_argument('--check',action='store_true')
    args=ap.parse_args()
    root=Path(args.root).resolve()
    ctrl=(root/CTRL).read_text(encoding='utf-8')
    view=(root/VIEW).read_text(encoding='utf-8')
    if MARKER in ctrl and MARKER in view:
        print('ALREADY INSTALLED');return
    if MARKER in ctrl or MARKER in view:
        raise SystemExit('STOP: partial installation')
    pattern=r"(?m)^([ \t]*)'open_qr_count'\s*=>\s*\(clone \$open\)\s*->where\('order_source',\s*'customer_menu'\)\s*->count\(\),"
    matches=list(re.finditer(pattern,ctrl))
    if len(matches)!=1:
        raise SystemExit('STOP: expected exactly one current QR count')
    m=matches[0]
    prefix=ctrl[:m.start()]
    method=prefix[prefix.rfind('public function qrOrders('):]
    if "$qr = (clone $base)" not in method or "->where('order_source', 'customer_menu')" not in method or "->where('location_id', $location->id)" not in method:
        raise SystemExit('STOP: missing branch-scoped QR query')
    indent=m.group(1)
    extra="\n"+indent+"// "+MARKER+"\n"+indent+"'recent_qr_count' => (clone $qr)\n"+indent+"    ->where('status', '!=', 'cancelled')\n"+indent+"    ->where('created_at', '>=', now('UTC')->subMinutes(10))\n"+indent+"    ->where('created_at', '<=', now('UTC'))\n"+indent+"    ->count(),"
    new_ctrl=ctrl[:m.end()]+extra+ctrl[m.end():]
    a='setQrCount(data.open_qr_count);'
    if view.count(a)!=1:
        raise SystemExit('STOP: QR badge update anchor missing or ambiguous')
    new_view=view.replace(a,"/* "+MARKER+" */\n                setQrCount(data.recent_qr_count);",1)
    a="badge(qrButton,'طلبات QR')"
    if new_view.count(a)==1:
        new_view=new_view.replace(a,"badge(qrButton,'طلبات QR خلال آخر 10 دقائق')",1)
    php='/usr/bin/php8.5'
    with tempfile.NamedTemporaryFile(mode='w',suffix='.php',encoding='utf-8') as tmp:
        tmp.write(new_ctrl);tmp.flush()
        subprocess.run([php,'-l',tmp.name],check=True)
    print('PASS: branch-scoped QR query, separate recent count and badge update')
    if args.check:
        print('CHECK ONLY - no changes');return
    backup=Path('/root/tish-backups/qr-recent-badge-v2893-'+datetime.now().strftime('%Y%m%d-%H%M%S-%f'))
    changes={CTRL:new_ctrl,VIEW:new_view}
    for rel in changes:
        dest=backup/rel;dest.parent.mkdir(parents=True,exist_ok=True)
        shutil.copy2(root/rel,dest)
    artisan=['sudo','-u','user',php,'-d','date.timezone=UTC','artisan']
    try:
        for rel,new in changes.items():
            (root/rel).write_text(new,encoding='utf-8')
        subprocess.run([php,'-l',str(root/CTRL)],check=True)
        subprocess.run(artisan+['view:cache'],cwd=root,check=True)
    except BaseException:
        for rel in changes:shutil.copy2(backup/rel,root/rel)
        subprocess.run(artisan+['view:clear'],cwd=root,check=False)
        subprocess.run(artisan+['view:cache'],cwd=root,check=False)
        raise
    print('SUCCESS: TISH QR RECENT BADGE V28.9.3')
    print('SUCCESS: Rolling 10-minute QR count, current branch, excluding cancelled orders')
    print('SUCCESS: Existing open counts, order list, polling and alerts preserved')
    print('DATABASE NOT MODIFIED')
    print('BACKUP:',backup)
if __name__=='__main__':
    main()
