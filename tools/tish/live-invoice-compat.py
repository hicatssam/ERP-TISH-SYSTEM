#!/usr/bin/env python3
"""Targeted invoice compatibility patch for the live TISH V5 tracking page."""
import argparse
import datetime
import os
from pathlib import Path
import re
import shutil
import subprocess
import tempfile
import urllib.request

BASE = "5b7da37c46be18ca80de5cc7efa4967a24dca438"
TARGET = "802ace69b689b7c28b7e3752211799623f942932"
RAW = "https://raw.githubusercontent.com/hicatssam/ERP-TISH-SYSTEM/"
TRACK = "resources/views/customer-menu/track.blade.php"
CTRL = "app/Http/Controllers/CustomerOrdering/CustomerMenuController.php"
HELPER = "app/Support/CustomerReceiptOrder.php"
EXPORTER = "public/assets/js/customer-menu/tish-invoice-image-v2.js"
MERGE = [
    "app/Services/Restaurant/CustomerOrderStatusService.php",
    "resources/views/customer-menu/invoice.blade.php",
    "resources/views/finance/invoices/print.blade.php",
]
MARK = "TISH-LIVE-INVOICE-SAVE-COMPAT-V1"

HANDLER = r"""
        const download = document.getElementById('tishInvoicePngDownload');
        const openImage = document.getElementById('tishInvoicePngOpen');
        const share = document.getElementById('tishInvoicePngShare');
        const feedback = document.getElementById('tishInvoicePngFeedback');
        if (!saveInvoiceButton || !download || !openImage || !share || !feedback) return;
        let busy = false, objectUrl = null, file = null;
        const show = el => { el.hidden = false; el.style.removeProperty('display'); };
        const hide = el => { el.hidden = true; el.style.display = 'none'; };
        const say = message => { feedback.textContent = message; };

        share.addEventListener('click', () => {
            if (!file || typeof navigator.share !== 'function') return;
            try {
                Promise.resolve(navigator.share({files:[file], title:file.name})).catch(error => {
                    if (error.name !== 'AbortError') say('استخدم تنزيل الصورة أو فتحها للحفظ.');
                });
            } catch (error) { say('استخدم تنزيل الصورة أو فتحها للحفظ.'); }
        });

        saveInvoiceButton.addEventListener('click', async () => {
            if (busy) return;
            busy = true;
            saveInvoiceButton.disabled = true;
            const oldLabel = saveInvoiceButton.innerHTML;
            saveInvoiceButton.textContent = 'جارٍ تجهيز صورة الفاتورة...';
            say('');
            let timer, renderTimer;
            const abort = new AbortController();
            try {
                if (!window.TishPaperInvoiceImage?.create) throw new Error('PNG exporter unavailable');
                const endpoint = new URL(liveInvoiceUrl, location.href);
                if (endpoint.origin !== location.origin) throw new Error('Unexpected invoice origin');
                endpoint.searchParams.set('json', '1');
                timer = setTimeout(() => abort.abort(), 15000);
                const response = await fetch(endpoint, {
                    credentials:'same-origin', cache:'no-store', signal:abort.signal,
                    headers:{Accept:'application/json'}
                });
                if (!response.ok) throw new Error('Invoice HTTP ' + response.status);
                if (!(response.headers.get('content-type') || '').includes('application/json'))
                    throw new Error('Invoice response is not JSON');
                const receipt = await response.json();
                clearTimeout(timer);
                if (!receipt || !receipt.number || !Array.isArray(receipt.items))
                    throw new Error('Invalid invoice JSON');
                const blob = await Promise.race([
                    window.TishPaperInvoiceImage.create(receipt, receiptArtAssets),
                    new Promise((_, reject) => {
                        renderTimer = setTimeout(() => reject(new Error('PNG rendering timed out')), 25000);
                    })
                ]);
                if (!blob || !blob.size || blob.type !== 'image/png') throw new Error('Invalid PNG');
                const filename = 'Tish-Invoice-' + String(receipt.number).replace(/[^a-zA-Z0-9_-]/g, '_') + '.png';
                const nextUrl = URL.createObjectURL(blob);
                if (objectUrl) URL.revokeObjectURL(objectUrl);
                objectUrl = nextUrl;
                download.href = objectUrl;
                download.download = filename;
                openImage.href = objectUrl;
                show(download);
                show(openImage);
                hide(share);
                file = null;
                try {
                    if (typeof File === 'function' && typeof navigator.share === 'function') {
                        file = new File([blob], filename, {type:'image/png'});
                        if (typeof navigator.canShare !== 'function' || navigator.canShare({files:[file]})) show(share);
                    }
                } catch (error) { file = null; }
                say('الصورة جاهزة. إذا لم يبدأ التنزيل، اضغط تنزيل الصورة أو افتحها للحفظ.');
                try { download.click(); } catch (error) { /* Visible link remains usable. */ }
            } catch (error) {
                console.error('TISH live invoice save:', error);
                say('تعذر تجهيز الصورة. أعد المحاولة أو استخدم عرض الفاتورة.');
            } finally {
                clearTimeout(timer);
                clearTimeout(renderTimer);
                busy = false;
                saveInvoiceButton.disabled = false;
                saveInvoiceButton.innerHTML = oldLabel;
            }
        });
        window.addEventListener('pagehide', event => {
            if (!event.persisted && objectUrl) URL.revokeObjectURL(objectUrl);
        });
"""

CONTROLS = """
                    <a class="action secondary" id="tishInvoicePngDownload" hidden style="display:none">تنزيل الصورة PNG</a>
                    <a class="action secondary" id="tishInvoicePngOpen" hidden style="display:none" target="_blank" rel="noopener">فتح الصورة للحفظ</a>
                    <button class="action secondary" id="tishInvoicePngShare" hidden style="display:none" type="button">مشاركة الصورة</button>
                    <span id="tishInvoicePngFeedback" role="status" aria-live="polite"></span>
"""

def check(condition, message):
    if not condition:
        raise RuntimeError(message)

def fetch(sha, path):
    with urllib.request.urlopen(RAW + sha + "/" + path, timeout=30) as response:
        return response.read()

def replace_exact(text, old, new, count=1):
    if text.count(old) == 0 and text.count(new) == count:
        return text
    check(text.count(old) == count, "Unexpected count for " + old[:100])
    return text.replace(old, new)

def patch_controller(text):
    check("TISH-LIVE-INVOICE-V5" in text, "Live JSON controller marker missing")
    check("public function invoice(string $token): View|JsonResponse" in text, "Unexpected invoice method")
    start = text.index("public function invoice(string $token): View|JsonResponse")
    end = text.index("public function status(", start)
    part = text[start:end]
    for collection in ("$invoice->items", "$order->items"):
        part = replace_exact(part, "$lines = " + collection + "->map(",
                             "$lines = \\App\\Support\\CustomerReceiptOrder::sort(" + collection + ")->map(")
    return text[:start] + part + text[end:]

def patch_track(text):
    if MARK in text:
        check(text.count(MARK) == 1 and "tishInvoicePngDownload" in text, "Incomplete previous patch")
        return text
    check('id="tishLiveInvoiceActions"' in text, "Live invoice actions missing")
    check("const liveInvoiceUrl" in text, "Live invoice URL missing")
    text = replace_exact(text, "@foreach($order->items as $item)",
                         "@foreach(\\App\\Support\\CustomerReceiptOrder::sort($order->items) as $item)", 2)
    button = re.compile(r'<button\b[^>]*\bid="saveInvoiceImage"[^>]*>.*?</button>', re.S)
    matches = list(button.finditer(text))
    check(len(matches) == 1, "Expected exactly one invoice save button")
    check("tishInvoicePngDownload" not in text, "Save controls already exist")
    m = matches[0]
    text = text[:m.end()] + CONTROLS + text[m.end():]
    start_marker = "        const saveInvoiceButton = document.getElementById('saveInvoiceImage');"
    old_handler = "        saveInvoiceButton?.addEventListener('click', async () => {"
    check(text.count(start_marker) == 1 and text.count(old_handler) == 1, "Unexpected old handler")
    start = text.index(start_marker)
    handler = text.index(old_handler, start)
    end = text.index("        if (initialStatus) {", handler)
    original = text[handler:end]
    for signature in ("endpoint.searchParams.set('json', '1')", "await response.json()", "navigator.share", "saveInvoiceButton.innerHTML = oldLabel"):
        check(signature in original, "Old handler differs: " + signature)
    check(original.strip().endswith("});"), "Unexpected statements after old handler")
    prefix = text[start:handler]
    check("@php" in prefix and "@endphp" in prefix and "const receiptArtAssets" in prefix, "Live receipt setup differs")
    # Move only save setup into its own script; keep the original tracking poll and notifications.
    text = text[:start] + text[end:]
    close = text.rfind("</body>")
    check(close >= 0, "No closing body")
    script = (
        "\n<!-- " + MARK + " -->\n"
        "<script src=\"{{ asset('assets/js/customer-menu/tish-invoice-image-v2.js') }}?v=live-save-compat1\"></script>\n"
        "<script>\n(function () {\n" + prefix + HANDLER + "\n})();\n</script>\n"
    )
    return text[:close] + script + text[close:]

def merge(path, root, work):
    local = root / path
    base = work / "base"
    remote = work / "remote"
    base.write_bytes(fetch(BASE, path))
    remote.write_bytes(fetch(TARGET, path))
    proc = subprocess.run(["git", "merge-file", "-p", str(local), str(base), str(remote)], capture_output=True)
    check(proc.returncode == 0, "Local conflict: " + path + " (no files changed)")
    return proc.stdout

def run():
    parser = argparse.ArgumentParser()
    parser.add_argument("--root", required=True)
    parser.add_argument("--apply", action="store_true")
    args = parser.parse_args()
    root = Path(args.root).resolve()
    check((root / "artisan").is_file(), "Not a Laravel root")
    check((root / EXPORTER).is_file(), "Local PNG renderer missing")
    original = {}
    planned = {}
    for path in [*MERGE, TRACK, CTRL, HELPER]:
        p = root / path
        original[path] = p.read_bytes() if p.exists() else None
        check(original[path] is not None or path == HELPER, "Missing " + path)
    with tempfile.TemporaryDirectory(prefix="tish-live-invoice-") as tmp:
        work = Path(tmp)
        for path in MERGE:
            planned[path] = merge(path, root, work)
        planned[CTRL] = patch_controller(original[CTRL].decode()).encode()
        planned[TRACK] = patch_track(original[TRACK].decode()).encode()
        planned[HELPER] = fetch(TARGET, HELPER)
        check(original[HELPER] in (None, planned[HELPER]), "Existing helper differs")
        check("TISH-LIVE-INVOICE-V5" in planned[CTRL].decode(), "Live controller lost")
        for path in (CTRL, HELPER, MERGE[0]):
            staged = work / "lint.php"
            staged.write_bytes(planned[path])
            subprocess.run(["php", "-l", str(staged)], check=True)
        if shutil.which("node"):
            js = work / "handler.js"
            js.write_text("(function(){\n" + HANDLER + "\n})();")
            subprocess.run(["node", "--check", str(js)], check=True)
        changed = [p for p in planned if planned[p] != original[p]]
        for path in changed:
            print("PATCH:" if original[path] is not None else "CREATE:", path)
        print("LOCAL_PNG_RENDERER: PRESERVED")
        print("LIVE_JSON_ENDPOINT: PRESERVED")
        print("DRY_RUN_OK")
        if not args.apply or not changed:
            return
        check(os.geteuid() == 0, "Apply as root")
        backup = Path("/root/tish-menu-backups") / ("live-invoice-compat-" + datetime.datetime.now().strftime("%Y%m%d-%H%M%S-%f"))
        backup.mkdir(parents=True, mode=0o700)
        for path in changed:
            p = root / path
            check((p.read_bytes() if p.exists() else None) == original[path], "File changed during staging: " + path)
            if original[path] is not None:
                dest = backup / path
                dest.parent.mkdir(parents=True, exist_ok=True)
                shutil.copy2(p, dest)
        print("BACKUP:", backup, flush=True)
        # Helper first, so templates never reference a missing class.
        order = sorted(changed, key=lambda path: path != HELPER)
        touched = []
        def cache():
            for cmd in ("view:clear", "view:cache"):
                subprocess.run(["runuser", "-u", "user", "--", "php", "artisan", cmd], cwd=root, check=True)
        try:
            for path in order:
                p = root / path
                touched.append(path)
                p.write_bytes(planned[path])
                if original[path] is None:
                    owner = p.parent.stat()
                    os.chown(p, owner.st_uid, owner.st_gid)
                    p.chmod(0o644)
            cache()
        except BaseException:
            for path in reversed(touched):
                p = root / path
                if original[path] is None:
                    p.unlink(missing_ok=True)
                else:
                    p.write_bytes(original[path])
            cache()
            raise
        print("TISH_LIVE_INVOICE_COMPAT_INSTALLED")
        print("No database, order, payment, QR or renderer changes.")

if __name__ == "__main__":
    run()
