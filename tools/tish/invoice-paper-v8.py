#!/usr/bin/env python3
"""Polish the actual live V7 invoice renderer and restore paid paper color."""
import argparse
import datetime
import os
from pathlib import Path
import shutil
import subprocess
import tempfile

JS = "public/assets/js/customer-menu/tish-invoice-image-v2.js"
TRACK = "resources/views/customer-menu/track.blade.php"
MARK = "TISH-INVOICE-PAPER-V8"
CSS = r"""
<style>
/* TISH-PAID-PAPER-V8 */
html body.tish-paper.tish-paper-track #paymentBadge[data-payment-state="paid"],
html body #paymentBadge[data-payment-state="paid"] {
    background-color:#257d35 !important;
    background-image:linear-gradient(rgba(15,83,31,.36),rgba(15,83,31,.36)),url('/assets/tish-paper/paper/availability-green.webp') !important;
    background-size:100% 100%,100% 100% !important;
    background-position:center !important;
    background-repeat:no-repeat !important;
    background-blend-mode:normal !important;
    color:#fff !important;
    -webkit-text-fill-color:#fff !important;
    font-weight:900 !important;
    opacity:1 !important;
    filter:none !important;
    border:0 !important;
    border-radius:0 !important;
    clip-path:polygon(1% 7%,15% 2%,33% 5%,51% 0,72% 4%,98% 2%,100% 28%,98% 54%,100% 94%,76% 98%,53% 95%,29% 100%,1% 96%,2% 65%,0 39%);
}
</style>
"""
DATE = r"""
    // The server already sends the issue time in Asia/Gaza; never convert it
    // through the visitor's timezone or use the current time.
    function issueDate(value, english) {
        const original = String(value || '');
        const match = /^(\d{4})-(\d{2})-(\d{2})[ T](\d{2}):(\d{2})$/.exec(original);
        if (!match) return [original, ''];
        const [, year, month, day, hh, mm] = match;
        const date = new Date(Date.UTC(+year, +month - 1, +day));
        if (date.getUTCFullYear() !== +year || date.getUTCMonth() !== +month - 1 ||
            date.getUTCDate() !== +day || +hh > 23 || +mm > 59) return [original, ''];
        const days = english
            ? ['Sunday','Monday','Tuesday','Wednesday','Thursday','Friday','Saturday']
            : ['الأحد','الاثنين','الثلاثاء','الأربعاء','الخميس','الجمعة','السبت'];
        const months = english
            ? ['January','February','March','April','May','June','July','August','September','October','November','December']
            : ['يناير','فبراير','مارس','أبريل','مايو','يونيو','يوليو','أغسطس','سبتمبر','أكتوبر','نوفمبر','ديسمبر'];
        const period = +hh < 12 ? (english ? 'AM' : 'صباحًا') : (english ? 'PM' : 'مساءً');
        return [
            days[date.getUTCDay()] + (english ? ', ' : '، ') + Number(day) + ' ' + months[+month - 1] + ' ' + year,
            (english ? '' : 'الساعة ') + ((+hh % 12) || 12) + ':' + mm + ' ' + period
        ];
    }
"""
def replace(s, old, new):
    if s.count(old) != 1:
        raise RuntimeError("Expected exactly one anchor: " + old[:110])
    return s.replace(old, new, 1)

def patch_js(s):
    if MARK in s:
        return s
    if "// TISH-INVOICE-PAPER-V7" not in s:
        raise RuntimeError("Unexpected live renderer version")
    s = replace(s, "// TISH-INVOICE-PAPER-V7", "// TISH-INVOICE-PAPER-V7\n    // " + MARK)
    s = replace(s, "    async function create(receipt, assets) {", DATE + "\n    async function create(receipt, assets) {")
    s = replace(s, "        const tableTop = 570 + customerLines.length * 38;", "        const tableTop = 600 + customerLines.length * 38;")
    s = replace(s, "        drawText(ctx, 'فاتورة رقم ' + String(receipt.number || ''), WIDTH / 2 + 10, 309, 38, 900, INK, 'center', 'rtl');",
        """        const english = receipt.english === true;
        const dir = english ? 'ltr' : 'rtl';
        const invoiceLabel = english ? 'Invoice No. ' : 'فاتورة رقم ';
        drawText(ctx, invoiceLabel + '\\u2066' + String(receipt.number || '') + '\\u2069',
            WIDTH / 2 + 10, 300, 34, 900, INK, 'center', dir);""")
    s = replace(s, "        drawText(ctx, String(receipt.date || ''), WIDTH / 2, 369, 25, 600, '#5d5147', 'center', 'ltr');",
        """        const dates = issueDate(receipt.date, english);
        drawText(ctx, dates[0], WIDTH / 2, 365, 27, 700, '#5d5147', 'center', dir);
        drawText(ctx, dates[1], WIDTH / 2, 400, 25, 700, '#5d5147', 'center', dir);""")
    s = replace(s, "ctx.moveTo(91, 397);", "ctx.moveTo(91, 421);")
    s = replace(s, "ctx.lineTo(WIDTH - 91, 397);", "ctx.lineTo(WIDTH - 91, 421);")
    s = replace(s, "let customerY = 445;", "let customerY = 469;")
    s = replace(s, "const lines = words(ctx, item.name, 385, 34, 900);", "const lines = words(ctx, item.name, 400, 32, 900);")
    s = replace(s, "const cardTop = y - 45;", "const cardTop = y - 55;")
    s = replace(s, "height: Math.max(132, lines.length * 44 + 88)", "height: Math.max(150, lines.length * 44 + 106)")
    s = replace(s, "                    34, 900, INK,", "                    32, 900, INK,")
    s = replace(s, "y + row.lines.length * 44,", "y + row.lines.length * 44 + 3,")
    s = replace(s, "405, y + 12,", "405, y + 6,")
    s = replace(s, "170, y + 12,", "170, y + 6,")
    s = replace(s, "drawText(ctx, money(entry[1]), WIDTH - 600, y, 29, 700, INK, 'left', 'ltr');",
        "drawText(ctx, money(entry[1]), 580, y, 29, 700, INK, 'right', 'ltr');")
    s = replace(s, "drawText(ctx, 'الإجمالي:', WIDTH - 125, grandY + 25, 42, 900, '#fff5e5', 'right', 'rtl');",
        "drawText(ctx, 'الإجمالي:', WIDTH - 170, grandY + 18, 36, 900, '#fff5e5', 'right', 'rtl');")
    s = replace(s, "drawText(ctx, money(receipt.total), 135, grandY + 25, 45, 900, '#fff5e5', 'left', 'ltr');",
        "drawText(ctx, money(receipt.total), 175, grandY + 18, 38, 900, '#fff5e5', 'left', 'ltr');")
    return s

def patch_track(s):
    if "TISH-PAID-PAPER-V8" in s:
        return s
    if 'TISH-INVOICE-DIALOG-V3' not in s:
        raise RuntimeError("Expected working V3 invoice dialog")
    s = replace(s, "?v=live-save-compat1", "?v=paper-v8-20261212")
    if s.lower().count("</head>") != 1:
        raise RuntimeError("Unexpected head structure")
    i = s.lower().index("</head>")
    return s[:i] + CSS + s[i:]

def cache(root):
    for cmd in ("view:clear", "view:cache"):
        subprocess.run(["runuser", "-u", "user", "--", "php", "artisan", cmd], cwd=root, check=True)

def main():
    p = argparse.ArgumentParser()
    p.add_argument("--root", required=True)
    p.add_argument("--apply", action="store_true")
    a = p.parse_args()
    root = Path(a.root).resolve()
    if not (root / "artisan").is_file():
        raise RuntimeError("Not Laravel root")
    patches = {JS:patch_js, TRACK:patch_track}
    originals = {name:(root / name).read_bytes() for name in patches}
    changed = {name:fn(originals[name].decode()).encode() for name,fn in patches.items()}
    for name,fn in patches.items():
        if fn(changed[name].decode()).encode() != changed[name]:
            raise RuntimeError("Idempotence failed: " + name)
    if shutil.which("node"):
        with tempfile.TemporaryDirectory() as tmp:
            path = Path(tmp) / "renderer.js"
            path.write_bytes(changed[JS])
            subprocess.run(["node","--check",str(path)],check=True)
            # Test the actual date helper with timezone-independent sample times.
            source = changed[JS].decode()
            start = source.index("    function issueDate(")
            end = source.index("    async function create(",start)
            test = Path(tmp) / "date-test.js"
            test.write_text(source[start:end] + """
const assert = require('node:assert/strict');
assert.deepEqual(issueDate('2026-12-12 10:22', false), ['السبت، 12 ديسمبر 2026','الساعة 10:22 صباحًا']);
assert.deepEqual(issueDate('2026-12-12 00:05', true), ['Saturday, 12 December 2026','12:05 AM']);
assert.deepEqual(issueDate('2026-12-12 12:05', true), ['Saturday, 12 December 2026','12:05 PM']);
assert.deepEqual(issueDate('2026-12-12 19:35', false), ['السبت، 12 ديسمبر 2026','الساعة 7:35 مساءً']);
console.log('ISSUE_DATE_TESTS_PASS');
""")
            subprocess.run(["node",str(test)],check=True)
    print("TISH_PAPER_V8_DRY_RUN_OK")
    if changed == originals:
        print("TISH_PAPER_V8_ALREADY_INSTALLED")
        return
    if not a.apply:
        return
    if os.geteuid() != 0 or any((root / n).read_bytes() != v for n,v in originals.items()):
        raise RuntimeError("Run as root; source must remain unchanged")
    backup = Path("/root/tish-menu-backups") / ("invoice-paper-v8-" + datetime.datetime.now().strftime("%Y%m%d-%H%M%S-%f"))
    backup.mkdir(parents=True,mode=0o700)
    for n in originals:
        target = backup / n
        target.parent.mkdir(parents=True,exist_ok=True)
        shutil.copy2(root / n,target)
    print("BACKUP:",backup,flush=True)
    try:
        for n,v in changed.items():
            (root / n).write_bytes(v)
        cache(root)
    except BaseException:
        for n,v in originals.items():
            (root / n).write_bytes(v)
        cache(root)
        raise
    print("TISH_PAPER_V8_INSTALLED")
    print("Only PNG typography and paid badge CSS changed; no payment, QR, date storage or invoice totals changes.")

if __name__ == "__main__":
    main()
