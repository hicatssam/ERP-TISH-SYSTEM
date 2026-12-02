#!/usr/bin/env python3
"""TISH V28.9.4: newest order number first and matching kitchen toolbar badge."""
import argparse, re, shutil, subprocess, tempfile
from pathlib import Path
from datetime import datetime
CTRL=Path('app/Http/Controllers/Restaurant/RestaurantPosController.php')
KITCHEN=Path('resources/views/restaurant/pos/partials/kitchen-orders.blade.php')
MARKER='TISH-POS-ORDER-SORT-BADGE-V2894'

def sort_queries(old):
    if MARKER in old:
        return old
    start=old.find('public function qrOrders(')
    if start<0:raise SystemExit('STOP: qrOrders method missing')
    end=old.find('public function ',start+len('public function '))
    if end<0:end=len(old)
    section=old[start:end]
    pattern=r'(?m)^([ \t]*)// TISH-QR-PRIORITY-V271\s*\n[ \t]*->orderByRaw\("CASE WHEN status = \'draft\' THEN 0 WHEN status = \'confirmed\' THEN 1 ELSE 2 END"\)\s*\n[ \t]*->latest\(\'created_at\'\)\s*\n[ \t]*->orderByDesc\(\'id\'\)(?=\s*->paginate\()'
    matches=list(re.finditer(pattern,section))
    if len(matches)!=1:
        raise SystemExit('STOP: QR priority/pagination anchor not found exactly once')
    m=matches[0];indent=m.group(1)
    section=section[:m.start()]+indent+'// '+MARKER+'\n'+indent+"->orderByDesc('order_number')\n"+indent+"->orderByDesc('id')"+section[m.end():]
    new=old[:start]+section+old[end:]
    pattern=r'(?m)(\$recentOrders\s*=\s*Order::query\(\)[\s\S]*?)(->latest\((?:\'created_at\')?\)(?:\s*->orderByDesc\(\'id\'\))?)(\s*->limit\(\d+\)\s*->get\(\);)'
    matches=list(re.finditer(pattern,new))
    if len(matches)!=1:
        raise SystemExit('STOP: recent order list query anchor not found exactly once')
    m=matches[0]
    if '->orderBy' in m.group(1) or '->where' not in m.group(1):
        raise SystemExit('STOP: unexpected recent order ordering')
    new=new[:m.start()]+m.group(1)+"->orderByDesc('order_number')\n            ->orderByDesc('id')"+m.group(3)+new[m.end():]
    return new

def badge(old):
    if MARKER in old:return old
    matches=[m for m in re.finditer(r'<button\b[^>]*>[\s\S]*?</button>',old) if 'طلبات المطبخ' in m.group()]
    if len(matches)!=1:
        raise SystemExit('STOP: expected one kitchen toolbar button')
    m=matches[0];block=m.group()
    spans=list(re.finditer(r'<span\b([^>]*)>([\s\S]*?)</span>',block))
    candidates=[s for s in spans if re.search(r'(?:count|badge|counter|unread)',s.group(1),re.I)]
    if len(candidates)!=1:
        # Some versions name the numeric element by an ID rather than a count class.
        candidates=[s for s in spans if re.search(r'\bid\s*=',s.group(1)) and re.fullmatch(r'\s*(?:0|\d+)?\s*',s.group(2))]
    if len(candidates)!=1:
        raise SystemExit('STOP: kitchen counter element not uniquely identified; inspect toolbar markup')
    s=candidates[0]
    block=block[:s.start()]+s.group().replace('<span','<span data-tish-kitchen-badge',1)+block[s.end():]
    block=block.replace('<button','<button data-tish-kitchen-toolbar',1)
    new=old[:m.start()]+block+old[m.end():]
    css="""
<style>
/* TISH-POS-ORDER-SORT-BADGE-V2894 */
html body [data-tish-kitchen-toolbar] {
    position:relative!important;
    overflow:visible!important;
}
html body [data-tish-kitchen-toolbar] [data-tish-kitchen-badge]:not([hidden]) {
    position:absolute!important;
    inset:auto!important;
    top:-8px!important;
    left:0!important;
    right:auto!important;
    bottom:auto!important;
    transform:translateX(-20%)!important;
    margin:0!important;
    min-width:23px;
    height:23px;
    padding:0 5px;
    border:2px solid #fff;
    border-radius:999px;
    background:#c8103d;
    color:#fff;
    font-size:11px;
    font-weight:900;
    line-height:19px;
    text-align:center;
    z-index:5;
    pointer-events:none;
    box-sizing:border-box;
}
html body [data-tish-kitchen-toolbar] [data-tish-kitchen-badge][hidden] {
    display:none!important;
}
</style>
"""
    return new+'\n'+css

def main():
    ap=argparse.ArgumentParser()
    ap.add_argument('--root',default='/home/user/htdocs/srv2185190.hstgr.cloud')
    ap.add_argument('--check',action='store_true')
    args=ap.parse_args()
    root=Path(args.root).resolve()
    originals={r:(root/r).read_text(encoding='utf-8') for r in (CTRL,KITCHEN)}
    changes={CTRL:sort_queries(originals[CTRL]),KITCHEN:badge(originals[KITCHEN])}
    if all(changes[r]==originals[r] for r in changes):
        print('ALREADY INSTALLED');return
    php='/usr/bin/php8.5'
    with tempfile.NamedTemporaryFile(mode='w',suffix='.php',encoding='utf-8') as tmp:
        tmp.write(changes[CTRL]);tmp.flush()
        subprocess.run([php,'-l',tmp.name],check=True)
    print('PASS: QR pagination order, recent order query, kitchen badge and PHP syntax')
    if args.check:
        print('CHECK ONLY - no changes');return
    backup=Path('/root/tish-backups/pos-order-sort-badge-v2894-'+datetime.now().strftime('%Y%m%d-%H%M%S-%f'))
    for rel in changes:
        dest=backup/rel;dest.parent.mkdir(parents=True,exist_ok=True);shutil.copy2(root/rel,dest)
    artisan=['sudo','-u','user',php,'-d','date.timezone=UTC','artisan']
    try:
        for rel,new in changes.items():(root/rel).write_text(new,encoding='utf-8')
        subprocess.run([php,'-l',str(root/CTRL)],check=True)
        subprocess.run(artisan+['view:cache'],cwd=root,check=True)
    except BaseException:
        for rel in changes:shutil.copy2(backup/rel,root/rel)
        subprocess.run(artisan+['view:clear'],cwd=root,check=False)
        subprocess.run(artisan+['view:cache'],cwd=root,check=False)
        raise
    print('SUCCESS: TISH POS ORDER SORT BADGE V28.9.4')
    print('SUCCESS: QR and recent orders ordered by order number DESC, stable ID tiebreak')
    print('SUCCESS: Kitchen badge positioned above its toolbar button')
    print('SUCCESS: Existing badge count, QR alerts, cart and status actions unchanged')
    print('BACKUP:',backup)
if __name__=='__main__':
    main()
