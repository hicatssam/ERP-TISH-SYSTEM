#!/usr/bin/env python3
"""Move the live invoice preview into an independent top-layer dialog."""
import argparse
import datetime
import os
from pathlib import Path
import re
import shutil
import subprocess
import tempfile

PATH = "resources/views/customer-menu/track.blade.php"
MARK = "TISH-INVOICE-DIALOG-V3"

CSS = r"""
<style>
/* TISH-INVOICE-DIALOG-V3 */
body #tishInvoicePngPanel {
    position:fixed !important;
    inset:0 !important;
    width:min(94vw,480px) !important;
    max-width:94vw !important;
    height:fit-content !important;
    max-height:85vh !important;
    max-height:85dvh !important;
    margin:auto !important;
    padding:16px !important;
    box-sizing:border-box !important;
    overflow:auto !important;
    overscroll-behavior:contain;
    color:#26201b !important;
    background:#f4e5cc url('/assets/tish-paper/paper/background.webp') center/cover !important;
    border:2px solid #a91c13 !important;
    border-radius:12px !important;
    box-shadow:0 10px 48px #0008 !important;
    z-index:2147483647 !important;
    transform:none !important;
    opacity:1 !important;
    visibility:visible !important;
    pointer-events:auto !important;
    text-align:center !important;
    font:700 14px/1.6 Cairo,Tajawal,Arial,sans-serif !important;
}
body #tishInvoicePngPanel:not([open]) {display:none !important;}
body #tishInvoicePngPanel[open] {display:block !important;}
body #tishInvoicePngPanel::backdrop {background:rgba(25,18,15,.76);}
body #tishInvoicePngPanel[data-fallback][open] {box-shadow:0 0 0 100vmax #211814cc !important;}
body #tishInvoicePngPanel .tish-dialog-header {
    display:flex !important; align-items:center !important;
    justify-content:space-between !important; gap:12px !important;
    margin-bottom:12px !important;
}
body #tishInvoicePngPanel .tish-dialog-title {font-size:19px !important; font-weight:900 !important;}
body #tishInvoicePngPanel .tish-png-action,
body #tishInvoicePngPanel #tishInvoicePngClose {
    min-height:44px !important;
    box-sizing:border-box !important;
    align-items:center !important; justify-content:center !important;
    gap:8px !important;
    margin:5px 0 !important; padding:10px 12px !important;
    color:#a91c13 !important; background:#fff3de !important;
    border:1px solid #a91c13 !important; border-radius:6px !important;
    font:900 14px/1.5 Cairo,Tajawal,Arial,sans-serif !important;
    text-decoration:none !important; text-align:center !important;
    opacity:1 !important; visibility:visible !important; pointer-events:auto !important;
    position:relative !important; inset:auto !important; transform:none !important;
    height:auto !important; overflow:visible !important;
}
body #tishInvoicePngPanel .tish-png-action {width:100% !important; max-width:100% !important;}
body #tishInvoicePngPanel #tishInvoicePngClose {width:44px !important; flex:0 0 44px !important; display:flex !important;}
body #tishInvoicePngPanel #tishInvoicePngDownload {background:#a91c13 !important;color:white !important;}
body #tishInvoicePngPanel #tishInvoicePngPreview {
    width:100% !important; max-width:100% !important; height:auto !important;
    max-height:none !important; object-fit:contain !important; margin:12px 0 !important;
    pointer-events:auto !important; -webkit-touch-callout:default !important;
    user-select:auto !important; border:1px solid #bda486 !important;
    position:static !important; transform:none !important; opacity:1 !important;
}
body #tishInvoicePngPanel [hidden] {display:none !important;}
body #tishInvoicePngPanel #tishInvoicePngHint,
body #tishInvoicePngFeedback {color:#554231 !important; font-size:13px !important; line-height:1.6 !important;}
</style>
"""
HEADER = r"""
                        <div class="tish-dialog-header">
                            <strong class="tish-dialog-title" id="tishInvoiceDialogTitle">{{ \App\Support\CustomerMenuLanguage::isEnglish() ? 'Invoice image' : 'صورة الفاتورة' }}</strong>
                            <button id="tishInvoicePngClose" type="button" autofocus aria-label="{{ \App\Support\CustomerMenuLanguage::isEnglish() ? 'Close' : 'إغلاق' }}">×</button>
                        </div>
"""
DIALOG_JS = r"""
        const closeDialogButton = document.getElementById('tishInvoicePngClose');
        const closeDialog = () => {
            if (typeof panel.close === 'function' && panel.open) {
                panel.close();
            } else {
                panel.removeAttribute('open');
                panel.removeAttribute('data-fallback');
            }
            saveInvoiceButton.focus({preventScroll:true});
        };
        const openDialog = () => {
            if (panel.hasAttribute('open')) return;
            if (typeof panel.showModal === 'function') {
                try { panel.showModal(); }
                catch (_) {
                    panel.setAttribute('data-fallback','');
                    panel.setAttribute('open','');
                }
            } else {
                panel.setAttribute('data-fallback','');
                panel.setAttribute('open','');
            }
            panel.scrollTop = 0;
        };
        closeDialogButton.addEventListener('click', closeDialog);
        panel.addEventListener('cancel', event => { event.preventDefault(); closeDialog(); });
        panel.addEventListener('click', event => {
            if (event.target !== panel) return;
            const rect = panel.getBoundingClientRect();
            if (event.clientX < rect.left || event.clientX > rect.right ||
                event.clientY < rect.top || event.clientY > rect.bottom) closeDialog();
        });
        document.addEventListener('keydown', event => {
            if (event.key === 'Escape' && panel.hasAttribute('data-fallback') && panel.hasAttribute('open')) closeDialog();
        });
"""

def replace(text, old, new):
    if text.count(old) != 1:
        raise RuntimeError("Expected one exact anchor: " + old[:120])
    return text.replace(old, new, 1)

def patch(text):
    if MARK in text:
        if text.count('id="tishInvoicePngPanel"') != 1 or 'panel.showModal()' not in text:
            raise RuntimeError("Incomplete V3")
        return text
    if "TISH-INVOICE-VISIBLE-SAVE-V2" not in text:
        raise RuntimeError("V2 not installed")
    # Remove only V2's own style. Preserve every unrelated local rule.
    pattern = r'<style>\s*/\* TISH-INVOICE-VISIBLE-SAVE-V2 \*/[\s\S]*?</style>'
    text, count = re.subn(pattern, lambda _: CSS.strip(), text)
    if count != 1:
        raise RuntimeError("Expected exactly one V2 style")
    # The V2 panel has no nested div. Move it out of the old invoice actions.
    pattern = r'<div id="tishInvoicePngPanel" hidden style="display:none">[\s\S]*?</div>'
    panels = list(re.finditer(pattern, text))
    if len(panels) != 1:
        raise RuntimeError("Expected exactly one V2 panel")
    match = panels[0]
    panel = match.group()
    for id_ in ("tishInvoicePngDownload", "tishInvoicePngOpen", "tishInvoicePngShare", "tishInvoicePngPreview", "tishInvoicePngHint"):
        if panel.count('id="' + id_ + '"') != 1:
            raise RuntimeError("Missing control: " + id_)
    panel = panel.replace('<div id="tishInvoicePngPanel" hidden style="display:none">', '<dialog id="tishInvoicePngPanel" aria-labelledby="tishInvoiceDialogTitle" aria-modal="true">' + HEADER, 1)
    panel = panel[:panel.rfind("</div>")] + "</dialog>"
    text = text[:match.start()] + text[match.end():]
    # Insert before the independent save script, so all controls exist at binding time.
    anchor = "<!-- TISH-LIVE-INVOICE-SAVE-COMPAT-V1 -->"
    text = replace(text, anchor, panel + "\n" + anchor)
    text = replace(text, "        let busy = false, objectUrl = null, file = null;",
                   DIALOG_JS + "\n        let busy = false, objectUrl = null, file = null;")
    text = replace(text, "                show(panel);\n", "")
    text = replace(text, "                panel.scrollIntoView({block:'nearest', behavior:'smooth'});",
                   "                openDialog();")
    # Do not let the old V2 show helper set inline display on the dialog.
    text = replace(text, "el === panel || el === preview ? 'block' : 'flex'",
                   "el === preview ? 'block' : 'flex'")
    if text.count('id="tishInvoicePngPanel"') != 1 or text.index('<dialog id="tishInvoicePngPanel"') > text.index(anchor):
        raise RuntimeError("Invalid dialog placement")
    return text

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
        raise RuntimeError("Not Laravel root")
    path = root / PATH
    original = path.read_bytes()
    changed = patch(original.decode()).encode()
    if patch(changed.decode()).encode() != changed:
        raise RuntimeError("Idempotence check failed")
    if shutil.which("node"):
        with tempfile.TemporaryDirectory() as d:
            js = Path(d) / "dialog.js"
            js.write_text("(function(){\n" + DIALOG_JS + "\n})();")
            subprocess.run(["node", "--check", str(js)], check=True)
    print("INVOICE_DIALOG_V3_DRY_RUN_OK")
    if changed == original:
        print("INVOICE_DIALOG_V3_ALREADY_INSTALLED")
        return
    if not args.apply:
        return
    if os.geteuid() != 0 or path.read_bytes() != original:
        raise RuntimeError("Run as root; file must not change during staging")
    backup = Path("/root/tish-menu-backups") / ("invoice-dialog-v3-" + datetime.datetime.now().strftime("%Y%m%d-%H%M%S-%f"))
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
    print("TISH_INVOICE_DIALOG_V3_INSTALLED")
    print("Live JSON, PNG renderer, back button, QR and database unchanged.")

if __name__ == "__main__":
    main()
