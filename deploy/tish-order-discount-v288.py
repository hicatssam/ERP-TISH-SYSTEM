#!/usr/bin/env python3
"""TISH V28.8 - show stored order financial breakdown in dashboard."""
import argparse
from datetime import datetime
from pathlib import Path
import re
import shutil
import subprocess

PARTIAL = Path('resources/views/sales/orders/show.blade.php')
MARKER = 'TISH-ORDER-DISCOUNT-V288'
ROWS = """
                    {{-- TISH-ORDER-DISCOUNT-V288: display saved amounts, never recompute --}}
                    <tr>
                        <td style="color:var(--text-muted)">المجموع الفرعي</td>
                        <td><bdi>₪{{ number_format((float) $order->subtotal, 2) }}</bdi></td>
                    </tr>
                    <tr>
                        <td style="color:var(--text-muted)">خصم الطلب</td>
                        <td>
                            <strong style="{{ (float) $order->discount_amount > 0 ? 'color:#15803d' : 'color:var(--text-muted)' }}">
                                <bdi>₪{{ number_format((float) $order->discount_amount, 2) }}</bdi>
                            </strong>
                        </td>
                    </tr>
                    <tr>
                        <td style="color:var(--text-muted)">الضريبة</td>
                        <td><bdi>₪{{ number_format((float) $order->tax_amount, 2) }}</bdi></td>
                    </tr>

"""

def patch(old):
    if MARKER in old:
        return old
    # Anchor specifically to the order total row (not an item or invoice).
    pattern = re.compile(r'(<tr\b[^>]*>\s*<td style="color:var\(--text-muted\)">\s*الإجمالي\s*</td>\s*<td>\s*<strong>\s*₪\s*\{\{\s*number_format\(\(float\)\s*\$order->total_amount,\s*2\)\s*\}\}\s*</strong>\s*</td>\s*</tr>)')
    matches = list(pattern.finditer(old))
    if len(matches) != 1:
        raise SystemExit('STOP: expected one order total row; found '+str(len(matches)))
    m = matches[0]
    total = re.sub(r'(?<=>)\s*الإجمالي\s*(?=</td>)', '\n                            الإجمالي النهائي\n                        ', m.group(0), count=1)
    return old[:m.start()] + ROWS.strip('\n') + '\n                    ' + total + old[m.end():]

def main():
    ap = argparse.ArgumentParser()
    ap.add_argument('--root', default='/home/user/htdocs/srv2185190.hstgr.cloud')
    ap.add_argument('--check', action='store_true')
    args = ap.parse_args()
    root = Path(args.root).resolve()
    p = root / PARTIAL
    old = p.read_text(encoding='utf-8')
    new = patch(old)
    for model in ['Order.php','Invoice.php']:
        model_text = (root / 'app/Models' / model).read_text(encoding='utf-8')
        for field in ['subtotal','discount_amount','tax_amount','total_amount']:
            if field not in model_text:
                raise SystemExit('STOP: missing '+field+' in '+model)
    print('PASS: Order financial fields and total row')
    if args.check or new == old:
        print('CHECK ONLY - no changes' if args.check else 'ALREADY INSTALLED')
        return
    backup = Path('/root/tish-backups/order-discount-v288-' + datetime.now().strftime('%Y%m%d-%H%M%S-%f'))
    dest = backup / PARTIAL
    dest.parent.mkdir(parents=True, exist_ok=True)
    shutil.copy2(p, dest)
    artisan = ['sudo','-u','user','/usr/bin/php8.5','-d','date.timezone=UTC','artisan']
    try:
        p.write_text(new, encoding='utf-8')
        subprocess.run(artisan+['view:cache'], cwd=root, check=True)
    except BaseException:
        shutil.copy2(dest, p)
        subprocess.run(artisan+['view:clear'], cwd=root, check=False)
        subprocess.run(artisan+['view:cache'], cwd=root, check=False)
        raise
    print('SUCCESS: TISH ORDER DISCOUNT V28.8')
    print('SUCCESS: Stored subtotal, discount, tax and final total visible')
    print('SUCCESS: No financial logic or database changes')
    print('BACKUP:', backup)

if __name__ == '__main__':
    main()
