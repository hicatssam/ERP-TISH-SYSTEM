#!/usr/bin/env python3
"""TISH V28.8.2 - order list financial breakdown, read-only display."""
import argparse
from datetime import datetime
from pathlib import Path
import re
import shutil
import subprocess

FILE=Path('resources/views/sales/orders/index.blade.php')
MARKER='TISH-ORDER-LIST-DISCOUNT-V2882'
def patch(old):
    if MARKER in old:
        return old
    # Keep the existing amount column and table colspan unchanged.
    pattern=r'(<td\b[^>]*>)(\s*₪\s*\{\{\s*number_format\(\s*(?:\(float\)\s*)?\$o->total_amount,\s*2\s*\)\s*\}\}\s*)(</td>)'
    matches=list(re.finditer(pattern,old))
    if len(matches)!=1:
        raise SystemExit('STOP: Expected one order total cell, found '+str(len(matches)))
    m=matches[0]
    cell=m.group(1)+"""
                    {{-- TISH-ORDER-LIST-DISCOUNT-V2882 --}}
                    <strong style="white-space:nowrap"><bdi>₪{{ number_format((float) $o->total_amount, 2) }}</bdi></strong>
                    @if((float) $o->discount_amount > 0 || (float) ($o->channel_discount_amount ?? 0) > 0)
                        <small style="display:block;color:var(--text-muted);line-height:1.6">
                            المجموع الفرعي: <bdi>₪{{ number_format((float) $o->subtotal, 2) }}</bdi>
                        </small>
                    @endif
                    @if((float) $o->discount_amount > 0)
                        <small style="display:block;color:#15803d;font-weight:700;line-height:1.6">
                            خصم الطلب: <bdi>₪{{ number_format((float) $o->discount_amount, 2) }}</bdi>
                            @if(($o->discount_type instanceof \\BackedEnum ? $o->discount_type->value : $o->discount_type) === 'percentage')
                                <bdi>({{ rtrim(rtrim(number_format((float) $o->discount_value, 3, '.', ''), '0'), '.') }}%)</bdi>
                            @elseif(($o->discount_type instanceof \\BackedEnum ? $o->discount_type->value : $o->discount_type) === 'fixed')
                                (ثابت)
                            @endif
                        </small>
                    @endif
                    @if((float) ($o->channel_discount_amount ?? 0) > 0)
                        <small style="display:block;color:#15803d;line-height:1.6">
                            خصم القناة: <bdi>₪{{ number_format((float) $o->channel_discount_amount, 2) }}</bdi>
                        </small>
                    @endif
                    """+m.group(3)
    return old[:m.start()]+cell+old[m.end():]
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
    print('PASS: existing order total cell')
    if args.check:
        print('CHECK ONLY - no changes')
        return
    backup=Path('/root/tish-backups/order-list-discount-v2882-'+datetime.now().strftime('%Y%m%d-%H%M%S-%f'))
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
    print('SUCCESS: TISH ORDER LIST DISCOUNT V28.8.2')
    print('SUCCESS: Show stored order discount, its type, and separate channel discount')
    print('SUCCESS: Existing table layout and financial calculations unchanged')
    print('BACKUP:',backup)
if __name__=='__main__':
    main()
