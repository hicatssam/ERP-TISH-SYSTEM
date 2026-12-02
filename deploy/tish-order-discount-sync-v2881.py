#!/usr/bin/env python3
"""V28.8.1: guard order edit financial consistency; do not modify historical rows."""
import argparse
from datetime import datetime
from pathlib import Path
import shutil
import subprocess

FILE=Path('app/Services/Orders/OrderService.php')
MARKER='TISH-ORDER-DISCOUNT-SYNC-V2881'
def patch(old):
    if MARKER in old:
        return old
    replacements=[
        (
            """                } else {
                    $order->update(['total_amount' => $subtotal]);
                }
                if ($paid > (float) $order->total_amount + 0.004) {""",
            """                } else {
                    // TISH-ORDER-DISCOUNT-SYNC-V2881
                    // Do not silently discard legacy financial components.
                    if (abs((float) $order->discount_amount) > 0.004
                        || abs((float) ($order->channel_discount_amount ?? 0)) > 0.004
                        || abs((float) $order->tax_amount) > 0.004
                        || abs((float) ($order->delivery_fee ?? 0)) > 0.004
                        || abs((float) ($order->discount_value ?? 0)) > 0.004) {
                        throw ValidationException::withMessages([
                            'items' => 'لا يمكن إعادة تسعير طلب بلا قناة بيع يحتوي على خصم أو ضريبة أو رسوم توصيل. راجع المسؤول المالي.',
                        ]);
                    }
                    $order->update(['total_amount' => $subtotal]);
                }
                if ($paid > (float) $order->total_amount + 0.004) {"""
        ),
        (
            """($paid + 0.004 >= (float) $subtotal ? 'paid' : 'partially_paid')""",
            """($paid + 0.004 >= (float) $order->total_amount ? 'paid' : 'partially_paid')"""
        ),
        (
            """                        'subtotal'        => $newSubtotal,
                        'total_amount'    => $newTotal,
                        'remaining_amount'=> $newRemaining,""",
            """                        'subtotal'        => $newSubtotal,
                        'discount_amount' => $freshOrder->discount_amount ?? 0,
                        'tax_amount'      => $freshOrder->tax_amount ?? 0,
                        'total_amount'    => $newTotal,
                        'remaining_amount'=> $newRemaining,"""
        ),
    ]
    for before,after in replacements:
        if old.count(before)!=1:
            raise SystemExit('STOP: Expected exact anchor once: '+before[:150])
        old=old.replace(before,after,1)
    return old

def main():
    ap=argparse.ArgumentParser()
    ap.add_argument('--root',default='/home/user/htdocs/srv2185190.hstgr.cloud')
    ap.add_argument('--check',action='store_true')
    args=ap.parse_args()
    root=Path(args.root).resolve()
    path=root/FILE
    old=path.read_text(encoding='utf-8')
    new=patch(old)
    if new==old:
        print('ALREADY INSTALLED')
        return
    # Lint candidate before touching production.
    php='/usr/bin/php8.5'
    import tempfile
    with tempfile.NamedTemporaryFile(suffix='.php',mode='w',encoding='utf-8') as temp:
        temp.write(new)
        temp.flush()
        subprocess.run([php,'-l',temp.name],check=True)
    print('PASS: three source anchors and candidate PHP syntax')
    if args.check:
        print('CHECK ONLY - no changes')
        return
    backup=Path('/root/tish-backups/discount-sync-v2881-'+datetime.now().strftime('%Y%m%d-%H%M%S-%f'))
    dest=backup/FILE
    dest.parent.mkdir(parents=True,exist_ok=True)
    shutil.copy2(path,dest)
    try:
        path.write_text(new,encoding='utf-8')
        subprocess.run([php,'-l',str(path)],check=True)
    except BaseException:
        shutil.copy2(dest,path)
        raise
    print('SUCCESS: TISH ORDER DISCOUNT SYNC V28.8.1')
    print('SUCCESS: Compare confirmed paid amount with final order total')
    print('SUCCESS: Synchronize invoice discount and tax on order edit')
    print('SUCCESS: Guard legacy no-channel orders with financial components')
    print('DATABASE NOT MODIFIED BY INSTALLER')
    print('BACKUP:',backup)
if __name__=='__main__':
    main()
