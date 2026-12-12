#!/usr/bin/env python3
"""Give fully paid active PNG receipts the original TISH green paper badge."""
import argparse
import datetime
import os
from pathlib import Path
import shutil
import subprocess
import tempfile

JS = "public/assets/js/customer-menu/tish-invoice-image-v2.js"
TRACK = "resources/views/customer-menu/track.blade.php"
MARK = "TISH-INVOICE-PAID-PAPER-V9"

OLD = """        drawText(ctx, paymentLabel, 580,
            y, 27, 800,
            receipt.active !== false &&
            receipt.payment_status === 'paid'
                ? '#286044' : RED,
            'right', 'rtl');"""

NEW = """        if (receipt.active !== false && receipt.payment_status === 'paid') {
            // TISH-INVOICE-PAID-PAPER-V9
            const badgeX = 350, badgeY = y - 39, badgeW = 230, badgeH = 54;
            ctx.save();
            paperPath(ctx, badgeX, badgeY, badgeX + badgeW, badgeY + badgeH);
            ctx.shadowColor = '#25432b45';
            ctx.shadowBlur = 5;
            ctx.shadowOffsetY = 3;
            ctx.fillStyle = '#257d35';
            ctx.fill();
            ctx.shadowBlur = 0;
            ctx.shadowOffsetY = 0;
            ctx.clip();
            if (art[9]) {
                ctx.globalAlpha = .65;
                ctx.drawImage(art[9], badgeX, badgeY, badgeW, badgeH);
                ctx.globalAlpha = 1;
                ctx.fillStyle = 'rgba(14,77,28,.30)';
                ctx.fillRect(badgeX, badgeY, badgeW, badgeH);
            }
            ctx.restore();
            ctx.save();
            ctx.direction = 'rtl';
            ctx.textAlign = 'center';
            ctx.textBaseline = 'middle';
            ctx.font = '900 26px ' + FAMILY;
            ctx.fillStyle = '#ffffff';
            ctx.fillText(paymentLabel, badgeX + badgeW / 2, badgeY + badgeH / 2);
            ctx.restore();
        } else {
            drawText(ctx, paymentLabel, 580, y, 27, 800, RED, 'right', 'rtl');
        }"""

def replace(s, old, new):
    if s.count(old) != 1:
        raise RuntimeError("Unexpected anchor: " + old[:120])
    return s.replace(old, new, 1)

def patch_js(s):
    if MARK in s:
        return s
    if "TISH-INVOICE-PAPER-V8" not in s:
        raise RuntimeError("V8 renderer required")
    s = replace(s, "            fetchArt(assets.logoDisc),",
        """            fetchArt(assets.logoDisc),
            // Optional local artwork; a blocked texture must not stall export.
            new Promise(function (resolve) {
                const timer = setTimeout(function () { resolve(null); }, 2500);
                fetchArt('/assets/tish-paper/paper/availability-green.webp').then(function (image) {
                    clearTimeout(timer);
                    resolve(image);
                }, function () {
                    clearTimeout(timer);
                    resolve(null);
                });
            }),""")
    return replace(s, OLD, NEW)

def patch_track(s):
    if "?v=paper-v9-20261212" in s:
        return s
    if "TISH-PAID-PAPER-V8" not in s:
        raise RuntimeError("V8 tracking view required")
    return replace(s, "?v=paper-v8-20261212", "?v=paper-v9-20261212")

def cache(root):
    for cmd in ("view:clear", "view:cache"):
        subprocess.run(["runuser", "-u", "user", "--", "php", "artisan", cmd], cwd=root, check=True)

def main():
    parser = argparse.ArgumentParser()
    parser.add_argument("--root", required=True)
    parser.add_argument("--apply", action="store_true")
    args = parser.parse_args()
    root = Path(args.root).resolve()
    if not (root / "artisan").is_file():
        raise RuntimeError("Not Laravel root")
    patches = {JS: patch_js, TRACK: patch_track}
    originals = {n:(root / n).read_bytes() for n in patches}
    changed = {n:fn(originals[n].decode()).encode() for n,fn in patches.items()}
    for n,fn in patches.items():
        if fn(changed[n].decode()).encode() != changed[n]:
            raise RuntimeError("Idempotence failed: " + n)
    if shutil.which("node"):
        with tempfile.TemporaryDirectory() as d:
            p = Path(d) / "invoice.js"
            p.write_bytes(changed[JS])
            subprocess.run(["node","--check",str(p)],check=True)
            print("JS_SYNTAX_OK")
    print("TISH_PAID_PAPER_V9_DRY_RUN_OK")
    if originals == changed:
        print("TISH_PAID_PAPER_V9_ALREADY_INSTALLED")
        return
    if not args.apply:
        return
    if os.geteuid() != 0 or any((root / n).read_bytes() != v for n,v in originals.items()):
        raise RuntimeError("Run as root with unchanged source")
    backup = Path("/root/tish-menu-backups") / ("invoice-paid-paper-v9-" + datetime.datetime.now().strftime("%Y%m%d-%H%M%S-%f"))
    backup.mkdir(parents=True,mode=0o700)
    for n in originals:
        dest = backup / n
        dest.parent.mkdir(parents=True,exist_ok=True)
        shutil.copy2(root / n,dest)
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
    print("TISH_PAID_PAPER_V9_INSTALLED")
    print("Only active fully paid PNG badge and asset version changed.")

if __name__ == "__main__":
    main()
