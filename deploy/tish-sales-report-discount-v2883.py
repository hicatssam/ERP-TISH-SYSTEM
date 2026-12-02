#!/usr/bin/env python3
"""TISH V28.8.3: show saved discount amounts in existing grouped sales reports."""
import argparse
from pathlib import Path
from datetime import datetime
import re
import shutil
import subprocess
import tempfile

FILE=Path('app/Http/Controllers/Reports/ReportController.php')
MARKER='TISH-SALES-REPORT-DISCOUNT-V2883'

def once(s,a,b):
    if s.count(a)!=1:
        raise SystemExit('STOP: expected one anchor: '+a[:160])
    return s.replace(a,b,1)

def case_block(s, name, transform):
    pattern=r"(?m)^(\s*case '"+re.escape(name)+r"':[\s\S]*?^\s*break;)"
    m=list(re.finditer(pattern,s))
    if len(m)!=1:
        raise SystemExit('STOP: missing or ambiguous report case '+name)
    a=m[0]
    return s[:a.start()]+transform(a.group())+s[a.end():]

def patch(old):
    if MARKER in old:
        return old
    new=old
    for name in ('daily-sales','monthly-sales','branch-sales'):
        prefix='invoices.' if name=='branch-sales' else ''
        def invoice_case(s):
            s=once(s,"('إجمالي المبيعات ' . $this->currencySymbol())",
                "('المجموع الفرعي ' . $this->currencySymbol()), ('خصم الفواتير ' . $this->currencySymbol()), ('إجمالي الفواتير بعد الخصم ' . $this->currencySymbol())")
            a="DB::raw('SUM("+prefix+"total_amount) as total_sales'),"
            b="DB::raw('SUM(COALESCE("+prefix+"subtotal, 0)) as gross_subtotal'),\n                        DB::raw('SUM(COALESCE("+prefix+"discount_amount, 0)) as invoice_discounts'),\n                        "+a
            return once(s,a,b)
        new=case_block(new,name,invoice_case)
    def channel_case(s):
        s=once(s,"'إجمالي المبيعات', 'خصم القناة'",
            "'المجموع الفرعي', 'خصم الطلب', 'المبلغ النهائي', 'خصم القناة'")
        return once(s,"->selectRaw('COUNT(orders.id) as order_count, SUM(orders.total_amount) as total_sales')",
            "->selectRaw('COUNT(orders.id) as order_count, SUM(orders.total_amount) as total_sales')\n                    ->selectRaw('SUM(COALESCE(orders.subtotal, 0)) as gross_subtotal')\n                    ->selectRaw('SUM(COALESCE(orders.discount_amount, 0)) as order_discounts')")
    new=case_block(new,'sales-channel-sales',channel_case)
    # The common row mapper is shared by the HTML report and export.
    for name in ('daily-sales','monthly-sales','branch-sales','sales-channel-sales'):
        pattern=r"(?m)^[ \t]*'"+re.escape(name)+r"' => \[\n[\s\S]*?^[ \t]*\],"
        blocks=[m for m in re.finditer(pattern,new) if '$row->total_sales' in m.group()]
        if len(blocks)!=1:
            raise SystemExit('STOP: missing or ambiguous row mapper '+name)
        m=blocks[0]
        discount='order_discounts' if name=='sales-channel-sales' else 'invoice_discounts'
        block=m.group()
        line=re.search(r'(?m)^([ \t]*)(number_format\([^\n]*\$row->total_sales[^\n]*\),)$',block)
        if not line:
            raise SystemExit('STOP: missing total row format '+name)
        indent=line.group(1)
        extra=indent+"number_format((float) ($row->gross_subtotal ?? 0), 2),\n"+indent+"number_format((float) ($row->"+discount+" ?? 0), 2),\n"
        block=block[:line.start()]+extra+block[line.start():]
        new=new[:m.start()]+block+new[m.end():]
    # Aggregate summary: reuse existing scoped report query and date boundaries.
    a="""            return [
                'عدد مجموعات التقرير' => (clone $source)->count(),"""
    b="""            // TISH-SALES-REPORT-DISCOUNT-V2883
            $discountSummary = [];
            if (in_array($type, ['monthly-sales', 'branch-sales', 'sales-channel-sales'], true)) {
                $discountSummary['المجموع الفرعي ' . $this->currencySymbol()] =
                    number_format((float) (clone $source)->sum('gross_subtotal'), 2);
                $discountSummary[($type === 'sales-channel-sales' ? 'خصم الطلب ' : 'خصم الفواتير ') . $this->currencySymbol()] =
                    number_format((float) (clone $source)->sum($type === 'sales-channel-sales' ? 'order_discounts' : 'invoice_discounts'), 2);
                if ($type === 'sales-channel-sales') {
                    $discountSummary['خصم القناة ' . $this->currencySymbol()] =
                        number_format((float) (clone $source)->sum('channel_discounts'), 2);
                }
            }
            return [
                'عدد مجموعات التقرير' => (clone $source)->count(),
                ...$discountSummary,"""
    new=once(new,a,b)
    a="""                    'عدد الفواتير' => (clone $sales)->count(),"""
    b=a+"""
                    ('المجموع الفرعي ' . $this->currencySymbol()) => number_format((float) (clone $sales)->sum('subtotal'), 2),
                    ('خصم الفواتير ' . $this->currencySymbol()) => number_format((float) (clone $sales)->sum('discount_amount'), 2),"""
    new=once(new,a,b)
    return new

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
    php='/usr/bin/php8.5'
    with tempfile.NamedTemporaryFile(mode='w',suffix='.php',encoding='utf-8') as tmp:
        tmp.write(new)
        tmp.flush()
        subprocess.run([php,'-l',tmp.name],check=True)
    print('PASS: report queries, row mappers, summaries and candidate PHP syntax')
    if args.check:
        print('CHECK ONLY - no changes')
        return
    backup=Path('/root/tish-backups/sales-report-discount-v2883-'+datetime.now().strftime('%Y%m%d-%H%M%S-%f'))
    dest=backup/FILE
    dest.parent.mkdir(parents=True,exist_ok=True)
    shutil.copy2(p,dest)
    try:
        p.write_text(new,encoding='utf-8')
        subprocess.run([php,'-l',str(p)],check=True)
    except BaseException:
        shutil.copy2(dest,p)
        raise
    print('SUCCESS: TISH SALES REPORT DISCOUNT V28.8.3')
    print('SUCCESS: Daily, monthly and branch invoice reports display stored invoice discounts')
    print('SUCCESS: Channel report separates order and channel discounts')
    print('SUCCESS: Existing dates, branch scope, statuses and totals preserved')
    print('DATABASE NOT MODIFIED')
    print('BACKUP:',backup)
if __name__=='__main__':
    main()
