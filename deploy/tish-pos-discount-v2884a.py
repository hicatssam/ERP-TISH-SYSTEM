#!/usr/bin/env python3
"""TISH V28.8.4a: show saved totals on recent order cards in POS."""
import argparse
from pathlib import Path
from datetime import datetime
import re
import shutil
import subprocess

FILE=Path('resources/views/restaurant/pos/partials/recent-orders.blade.php')
MARKER='TISH-POS-DISCOUNT-V2884A'
def patch(old):
    if MARKER in old:
        return old
    matches=list(re.finditer(r'<a\b[^>]*\bdata-server-order\b[^>]*>[\s\S]*?</a>',old))
    # Blade route arrows may contain >, but data-server-order appears on a separate line.
    if len(matches)!=1:
        matches=list(re.finditer(r'<a\b(?:(?!</a>)[\s\S])*?\bdata-server-order\b(?:(?!</a>)[\s\S])*?</a>',old))
    if len(matches)!=1:
        raise SystemExit('STOP: expected one recent-order card')
    m=matches[0]
    block=m.group()
    if '$order->order_number' not in block or 'rb-server-order-meta' not in block:
        raise SystemExit('STOP: unexpected order card')
    html="""
                    {{-- TISH-POS-DISCOUNT-V2884A --}}
                    <div style="display:grid;gap:4px;margin-top:8px;padding-top:8px;border-top:1px solid var(--rb-border);font-size:.78rem">
                        @if((float) $order->discount_amount > 0 || (float) ($order->channel_discount_amount ?? 0) > 0)
                            <div style="display:flex;justify-content:space-between;gap:8px">
                                <span>المجموع الفرعي</span><bdi>₪{{ number_format((float) $order->subtotal, 2) }}</bdi>
                            </div>
                        @endif
                        @if((float) $order->discount_amount > 0)
                            <div style="display:flex;justify-content:space-between;gap:8px;color:#15803d;font-weight:700">
                                <span>خصم الطلب</span><bdi>₪{{ number_format((float) $order->discount_amount, 2) }}</bdi>
                            </div>
                        @endif
                        @if((float) ($order->channel_discount_amount ?? 0) > 0)
                            <div style="display:flex;justify-content:space-between;gap:8px;color:#15803d">
                                <span>خصم القناة</span><bdi>₪{{ number_format((float) $order->channel_discount_amount, 2) }}</bdi>
                            </div>
                        @endif
                        <div style="display:flex;justify-content:space-between;gap:8px;font-weight:800">
                            <span>الإجمالي النهائي</span><bdi>₪{{ number_format((float) $order->total_amount, 2) }}</bdi>
                        </div>
                    </div>
                """
    return old[:m.start()]+block[:-4]+html+'</a>'+old[m.end():]
def main():
    ap=argparse.ArgumentParser()
    ap.add_argument('--root',default='/home/user/htdocs/srv2185190.hstgr.cloud')
    ap.add_argument('--check',action='store_true')
    args=ap.parse_args()
    root=Path(args.root).resolve()
    p=root/FILE
    old=p.read_text(encoding='utf-8')
    new=patch(old)
    if old==new:
        print('ALREADY INSTALLED')
        return
    print('PASS: POS recent order card anchor')
    if args.check:
        print('CHECK ONLY - no changes')
        return
    backup=Path('/root/tish-backups/pos-discount-v2884a-'+datetime.now().strftime('%Y%m%d-%H%M%S-%f'))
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
    print('SUCCESS: TISH POS RECENT ORDER DISCOUNT V28.8.4a')
    print('SUCCESS: Saved discounts and final total visible on recent order cards')
    print('DATABASE AND PAYMENT LOGIC UNCHANGED')
    print('BACKUP:',backup)
if __name__=='__main__':
    main()
