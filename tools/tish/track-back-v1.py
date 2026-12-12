#!/usr/bin/env python3
"""Add a paper-style return link to the live tracking page only."""
import argparse
import datetime
import os
from pathlib import Path
import re
import shutil
import subprocess

PATH = "resources/views/customer-menu/track.blade.php"
MARK = "TISH-TRACK-BACK-V1"

MARKUP = r"""
            {{-- TISH-TRACK-BACK-V1 --}}
            <div class="tish-track-back-row">
                <a id="tishTrackBack" class="tish-track-back-link"
                   href="{{ route('customer-menu.my-orders', $order->location->code) }}"
                   aria-label="{{ \App\Support\CustomerMenuLanguage::isEnglish() ? 'Back to previous page' : 'الرجوع للصفحة السابقة' }}">
                    <i class="fa-solid {{ \App\Support\CustomerMenuLanguage::isEnglish() ? 'fa-arrow-left' : 'fa-arrow-right' }}" aria-hidden="true"></i>
                    <span>{{ \App\Support\CustomerMenuLanguage::isEnglish() ? 'Back' : 'رجوع' }}</span>
                </a>
            </div>
"""
STYLE = r"""
<style>
body .tish-track-back-row {
    display:flex;
    justify-content:flex-end;
    align-items:center;
    margin:0 0 10px;
    min-width:0;
}
body #tishTrackBack.tish-track-back-link {
    display:inline-flex !important;
    align-items:center;
    justify-content:center;
    gap:7px;
    min-height:44px;
    padding:6px 17px;
    text-decoration:none;
    color:#a91c13 !important;
    font-weight:900;
    font-size:14px;
    line-height:1.3;
    background:#eddfc5 url('/assets/tish-paper/paper/category-ivory.webp') center/100% 100% no-repeat;
    border:0;
    border-radius:0;
    box-shadow:0 2px 4px #42261525;
    clip-path:polygon(2% 5%,24% 1%,44% 5%,66% 0,98% 4%,100% 48%,98% 96%,71% 99%,46% 95%,23% 100%,1% 96%,0 50%);
}
body #tishTrackBack:focus-visible {outline:2px solid #a91c13;outline-offset:-4px;}
body #tishTrackBack:active {opacity:.8;}
</style>
"""
SCRIPT = r"""
<script>
(function () {
    const back = document.getElementById('tishTrackBack');
    if (!back) return;
    back.addEventListener('click', function (event) {
        if (event.defaultPrevented || event.ctrlKey || event.metaKey || event.shiftKey || event.altKey || event.button !== 0) return;
        try {
            const previous = new URL(document.referrer);
            const current = new URL(location.href);
            // Never send the customer to an external or admin page.
            if (previous.origin === current.origin &&
                (previous.pathname === '/menu' || previous.pathname.startsWith('/menu/')) &&
                previous.pathname !== current.pathname &&
                history.length > 1) {
                event.preventDefault();
                history.back();
            }
        } catch (_) { /* Native link falls back to this branch's My Orders. */ }
    });
})();
</script>
"""

def patch(text):
    if MARK in text:
        if text.count('id="tishTrackBack"') != 1:
            raise RuntimeError("Incomplete existing back button patch")
        return text
    if 'id="tishTrackBack"' in text:
        raise RuntimeError("Back button already exists without marker")
    # Match the existing tracking section; never replace the entire page.
    matches = list(re.finditer(r'<section\b[^>]*\bid=["\']trackingCard["\'][^>]*>', text, re.I))
    if len(matches) != 1:
        raise RuntimeError("Expected one trackingCard section; no files changed")
    pos = matches[0].end()
    text = text[:pos] + "\n" + MARKUP + text[pos:]
    if text.lower().count("</head>") != 1 or text.lower().count("</body>") != 1:
        raise RuntimeError("Unexpected document structure; no files changed")
    pos = text.lower().index("</head>")
    text = text[:pos] + STYLE + text[pos:]
    pos = text.lower().rindex("</body>")
    return text[:pos] + SCRIPT + text[pos:]

def cache(root):
    for cmd in ("view:clear", "view:cache"):
        subprocess.run(["runuser", "-u", "user", "--", "php", "artisan", cmd], cwd=root, check=True)

def main():
    p = argparse.ArgumentParser()
    p.add_argument("--root", required=True)
    p.add_argument("--apply", action="store_true")
    args = p.parse_args()
    root = Path(args.root).resolve()
    if not (root / "artisan").is_file():
        raise RuntimeError("Not a Laravel project")
    path = root / PATH
    original = path.read_bytes()
    changed = patch(original.decode("utf-8")).encode("utf-8")
    print("TRACK_BACK_DRY_RUN_OK")
    if original == changed:
        print("TRACK_BACK_ALREADY_INSTALLED")
        return
    if not args.apply:
        return
    if os.geteuid() != 0:
        raise RuntimeError("Run apply as root")
    if path.read_bytes() != original:
        raise RuntimeError("File changed during inspection")
    backup = Path("/root/tish-menu-backups") / ("track-back-" + datetime.datetime.now().strftime("%Y%m%d-%H%M%S-%f"))
    backup.mkdir(parents=True, mode=0o700)
    shutil.copy2(path, backup / path.name)
    print("BACKUP:", backup, flush=True)
    try:
        path.write_bytes(changed)
        cache(root)
    except BaseException:
        path.write_bytes(original)
        cache(root)
        raise
    print("TISH_TRACK_BACK_INSTALLED")
    print("Only tracking Blade changed; no QR, invoice, payment or database changes.")

if __name__ == "__main__":
    main()
