#!/usr/bin/env python3
"""Expose real invoice preview and save controls in the live tracking WebView."""
import argparse
import datetime
import os
from pathlib import Path
import shutil
import subprocess

PATH = "resources/views/customer-menu/track.blade.php"
MARK = "TISH-INVOICE-VISIBLE-SAVE-V2"
CSS = r"""
<style>
/* TISH-INVOICE-VISIBLE-SAVE-V2 */
body#tishTrack #tishLiveInvoiceActions #tishInvoicePngPanel,
body #tishInvoicePngPanel {
    width:100% !important;
    min-width:0 !important;
    max-width:100% !important;
    box-sizing:border-box !important;
    margin:8px 0 12px !important;
    flex:0 0 100% !important;
    grid-column:1/-1 !important;
}
body #tishInvoicePngPanel[hidden],
body #tishInvoicePngPanel [hidden] {display:none !important;}
body#tishTrack #tishLiveInvoiceActions #tishInvoicePngPanel .tish-png-action,
body #tishInvoicePngPanel .tish-png-action {
    width:100% !important;
    min-height:44px !important;
    max-width:100% !important;
    box-sizing:border-box !important;
    margin:6px 0 !important;
    padding:9px 12px !important;
    align-items:center !important;
    justify-content:center !important;
    gap:8px !important;
    color:#a91c13 !important;
    background:#f5e5c9 url('/assets/tish-paper/paper/category-ivory.webp') center/100% 100% no-repeat !important;
    border:1px solid #a91c13 !important;
    border-radius:5px !important;
    font:900 14px/1.5 Cairo,Tajawal,Arial,sans-serif !important;
    text-decoration:none !important;
    text-align:center !important;
    opacity:1 !important;
    visibility:visible !important;
    pointer-events:auto !important;
    position:relative !important;
    height:auto !important;
    overflow:visible !important;
}
body #tishInvoicePngPreview {
    display:block !important;
    width:100% !important;
    max-width:100% !important;
    height:auto !important;
    object-fit:contain !important;
    margin:10px 0 !important;
    border:1px solid #bda486 !important;
    border-radius:5px !important;
    pointer-events:auto !important;
    -webkit-touch-callout:default !important;
    user-select:auto !important;
}
body #tishInvoicePngFeedback, body #tishInvoicePngHint {
    display:block !important;
    width:100% !important;
    font-size:13px !important;
    line-height:1.6 !important;
    text-align:center !important;
    color:#554231 !important;
    margin:8px 0 !important;
}
</style>
"""
OLD = """                    <a class="action secondary" id="tishInvoicePngDownload" hidden style="display:none">تنزيل الصورة PNG</a>
                    <a class="action secondary" id="tishInvoicePngOpen" hidden style="display:none" target="_blank" rel="noopener">فتح الصورة للحفظ</a>
                    <button class="action secondary" id="tishInvoicePngShare" hidden style="display:none" type="button">مشاركة الصورة</button>
                    <span id="tishInvoicePngFeedback" role="status" aria-live="polite"></span>"""
NEW = """                    <span id="tishInvoicePngFeedback" role="status" aria-live="polite"></span>
                    <div id="tishInvoicePngPanel" hidden style="display:none">
                        <a class="tish-png-action" id="tishInvoicePngDownload" hidden style="display:none"><i class="fa-solid fa-download" aria-hidden="true"></i> {{ \\App\\Support\\CustomerMenuLanguage::isEnglish() ? 'Download PNG' : 'تنزيل الصورة PNG' }}</a>
                        <button class="tish-png-action" id="tishInvoicePngOpen" hidden style="display:none" type="button"><i class="fa-solid fa-image" aria-hidden="true"></i> {{ \\App\\Support\\CustomerMenuLanguage::isEnglish() ? 'View invoice image' : 'عرض صورة الفاتورة' }}</button>
                        <button class="tish-png-action" id="tishInvoicePngShare" hidden style="display:none" type="button"><i class="fa-solid fa-share-nodes" aria-hidden="true"></i> {{ \\App\\Support\\CustomerMenuLanguage::isEnglish() ? 'Share image' : 'مشاركة الصورة' }}</button>
                        <img id="tishInvoicePngPreview" hidden style="display:none" alt="{{ \\App\\Support\\CustomerMenuLanguage::isEnglish() ? 'Invoice image' : 'صورة الفاتورة' }}">
                        <p id="tishInvoicePngHint"></p>
                    </div>"""

def replace(text, old, new):
    if text.count(old) != 1:
        raise RuntimeError("Expected one anchor: " + old[:100])
    return text.replace(old, new, 1)

def patch(text):
    if MARK in text:
        if text.count('id="tishInvoicePngPanel"') != 1:
            raise RuntimeError("Incomplete V2")
        return text
    if "TISH-LIVE-INVOICE-SAVE-COMPAT-V1" not in text:
        raise RuntimeError("Install live invoice compatibility V1 first")
    text = replace(text, OLD, NEW)
    text = replace(text,
        "        if (!saveInvoiceButton || !download || !openImage || !share || !feedback) return;",
        """        const panel = document.getElementById('tishInvoicePngPanel');
        const preview = document.getElementById('tishInvoicePngPreview');
        const hint = document.getElementById('tishInvoicePngHint');
        if (!saveInvoiceButton || !download || !openImage || !share || !feedback || !panel || !preview || !hint) return;
        const english = document.documentElement.lang.toLowerCase().startsWith('en');
        const embedded = /Instagram|FBAN|FBAV|FB_IAB/i.test(navigator.userAgent);
        const localized = (ar, en) => english ? en : ar;
        openImage.addEventListener('click', () => {
            preview.hidden = false;
            preview.style.setProperty('display', 'block', 'important');
            preview.scrollIntoView({block:'center', behavior:'smooth'});
        });""")
    text = replace(text,
        "        const show = el => { el.hidden = false; el.style.removeProperty('display'); };",
        """        const show = el => {
            el.hidden = false;
            el.style.setProperty('display', el === panel || el === preview ? 'block' : 'flex', 'important');
            el.style.setProperty('visibility', 'visible', 'important');
        };""")
    text = replace(text,
        "        const hide = el => { el.hidden = true; el.style.display = 'none'; };",
        "        const hide = el => { el.hidden = true; el.style.setProperty('display', 'none', 'important'); };")
    text = replace(text, "                openImage.href = objectUrl;",
        """                preview.src = objectUrl;
                show(panel);
                show(preview);
                hint.textContent = embedded
                    ? localized('إذا منع إنستغرام الحفظ، افتح القائمة ⋮ واختر فتح في المتصفح، ثم احفظ الفاتورة. يمكنك أيضاً تصوير الفاتورة المعروضة.',
                        'If Instagram blocks saving, use ⋮ to open in your browser and save, or screenshot the preview.')
                    : localized('يمكنك الضغط مطولاً على الصورة أو استخدام زر التنزيل أو المشاركة.',
                        'Long-press the image or use Download or Share.');""")
    text = replace(text,
        "                say('الصورة جاهزة. إذا لم يبدأ التنزيل، اضغط تنزيل الصورة أو افتحها للحفظ.');\n                try { download.click(); } catch (error) { /* Visible link remains usable. */ }",
        """                say(localized('صورة الفاتورة جاهزة للحفظ.', 'Invoice image is ready.'));
                // In-app WebViews frequently ignore asynchronous blob downloads.
                // Keep the image in the current page and require a fresh tap.
                panel.scrollIntoView({block:'nearest', behavior:'smooth'});""")
    if text.lower().count("</head>") != 1:
        raise RuntimeError("Unexpected head structure")
    pos = text.lower().index("</head>")
    return text[:pos] + CSS + text[pos:]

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
    path = root / PATH
    original = path.read_bytes()
    changed = patch(original.decode()).encode()
    print("INVOICE_VISIBLE_SAVE_DRY_RUN_OK")
    if changed == original:
        print("INVOICE_VISIBLE_SAVE_ALREADY_INSTALLED")
        return
    if not args.apply:
        return
    if os.geteuid() != 0 or path.read_bytes() != original:
        raise RuntimeError("Run as root; file must not change during staging")
    backup = Path("/root/tish-menu-backups") / ("invoice-visible-save-" + datetime.datetime.now().strftime("%Y%m%d-%H%M%S-%f"))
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
    print("TISH_INVOICE_VISIBLE_SAVE_INSTALLED")
    print("PNG renderer, JSON, payment, QR and database unchanged.")

if __name__ == "__main__":
    main()
