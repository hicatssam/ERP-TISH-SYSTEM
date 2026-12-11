#!/usr/bin/env python3
"""TISH checkout: manual evidence needs sender name only. Dry run by default."""
import argparse
import os
import re
import shutil
import stat
import subprocess
import tempfile
from datetime import datetime
from pathlib import Path

MARK = "TISH-MANUAL-NAME-ONLY-V5071"
VIEW = "resources/views/customer-menu/checkout/checkout.blade.php"
REQUEST = "app/Http/Requests/CustomerOrdering/StoreCustomerMenuOrderRequest.php"
SERVICE = "app/Services/Restaurant/CustomerOrderingService.php"

def unique_replace(text, pattern, replacement, title):
    result, n = re.subn(pattern, replacement, text, flags=re.MULTILINE)
    if n != 1:
        raise SystemExit(f"Unexpected {title}: {n} matches; no files changed")
    return result

def atomic(path, data, info):
    fd, tmp = tempfile.mkstemp(prefix=".tish5071-", dir=path.parent)
    try:
        with os.fdopen(fd, "wb") as out:
            out.write(data)
        os.chmod(tmp, stat.S_IMODE(info.st_mode))
        if os.geteuid() == 0:
            os.chown(tmp, info.st_uid, info.st_gid)
        os.replace(tmp, path)
    finally:
        if os.path.exists(tmp):
            os.unlink(tmp)

def main():
    p = argparse.ArgumentParser()
    p.add_argument("--root", required=True, type=Path)
    p.add_argument("--apply", action="store_true")
    args = p.parse_args()
    root = args.root.resolve()
    if not (root / "artisan").is_file():
        raise SystemExit("Laravel root not found")
    view, request, service = [root / x for x in (VIEW, REQUEST, SERVICE)]
    for path in (view, request, service):
        if not path.is_file() or path.is_symlink() or root not in path.resolve().parents:
            raise SystemExit("Missing or unsafe file: " + str(path))
    files = (view, request)
    raw = {path: path.read_bytes() for path in files}
    old = {path: raw[path].decode("utf-8") for path in files}
    marks = [MARK in old[path] for path in files]
    if all(marks):
        print("V5071_ALREADY_INSTALLED")
        return
    if any(marks):
        raise SystemExit("Partial installation; no files changed")

    v = old[view]
    for token in ("tishSenderName", "tishSenderLast4", "tishTransferTime", "tishTransferTimeNote", "payment_evidence_mode"):
        if token not in v:
            raise SystemExit("Unexpected checkout: " + token)
    # Keep the DOM nodes because existing translation/reset functions reference
    # their IDs. Hide the labels AND disable their inputs in manual mode.
    pattern = (r"(?m)^([ \t]*)last4\.disabled\s*=\s*!showSender;[ \t]*\r?\n"
               r"[ \t]*transferTime\.disabled\s*=\s*!showSender;[ \t]*\r?\n"
               r"(?:[ \t]*\r?\n)*[ \t]*if\s*\(!showSender\)\s*\{[ \t]*\r?\n"
               r"[ \t]*last4\.value\s*=\s*'';[ \t]*\r?\n"
               r"[ \t]*transferTime\.value\s*=\s*'';[ \t]*\r?\n[ \t]*\}")
    def replace(m):
        indent = m.group(1)
        lines = [
            "// " + MARK,
            "const showTransferExtras = showSender && mode === 'reference';",
            "last4.disabled = !showTransferExtras;",
            "transferTime.disabled = !showTransferExtras;",
            "last4.closest('label').hidden = !showTransferExtras;",
            "transferTime.closest('label').hidden = !showTransferExtras;",
            "document.getElementById('tishTransferTimeNote').hidden = !showTransferExtras;",
            "if (!showTransferExtras) {",
            "    last4.value = '';",
            "    transferTime.value = '';",
            "}",
        ]
        return "\n".join(indent + line for line in lines)
    v = unique_replace(v, pattern, replace, "checkout evidence synchronization")
    # Existing paper style explicitly sets display:grid/block. Respect hidden.
    css = """
<style>
/* TISH-MANUAL-NAME-ONLY-V5071 */
html body #checkoutForm .tish-transfer-extra[hidden],
html body #checkoutForm #tishTransferTimeNote[hidden] {
    display:none!important;
}
</style>
"""
    v = unique_replace(v, r"</head\s*>", lambda m: css + m.group(0), "checkout head")
    if not re.search(r"sender\.required\s*=\s*showSender\s*;", v):
        raise SystemExit("Required sender-name check missing; no files changed")

    s = service.read_text(encoding="utf-8")
    if not re.search(r"in_array\(\s*\$mode\s*,\s*\[\s*'reference'\s*,\s*'manual'\s*\]\s*,\s*true\s*\)\s*&&\s*blank\(\$data\['sender_name'\]\s*\?\?\s*null\)", s):
        raise SystemExit("Existing service sender-name guard not verified; no files changed")
    if "PendingVerification" not in s:
        raise SystemExit("Pending payment verification not found")

    # Exclude irrelevant metadata from validated checkout data ONLY for manual.
    # Reference and receipt flows retain their existing validation rules.
    r = old[request]
    for field in ("payment_reference", "sender_account_last4", "claimed_transfer_at"):
        pat = r"('" + field + r"'\s*=>\s*\[)(\s*)('nullable')"
        r = unique_replace(r, pat,
            lambda m: m.group(1) + m.group(2) + "'exclude_if:payment_evidence_mode,manual', " + m.group(3),
            "request rule " + field)
    r = unique_replace(r, r"(?m)^([ \t]*)('payment_evidence_mode'\s*=>)",
        lambda m: m.group(1) + "// " + MARK + "\n" + m.group(1) + m.group(2),
        "request mode")
    if not re.search(r"'sender_name'\s*=>\s*\[", r):
        raise SystemExit("Sender name validation missing")

    changed = {view: v.encode(), request: r.encode()}
    with tempfile.TemporaryDirectory() as directory:
        temp = Path(directory) / "request.php"
        temp.write_bytes(changed[request])
        subprocess.run(["php", "-l", str(temp)], check=True)
    for path in files:
        print("PATCH:", path.relative_to(root))
    print("V5071_SENDER_GUARD_OK")
    if not args.apply:
        print("V5071_DRY_RUN_OK")
        return
    backup = Path("/root/tish-menu-backups") / ("checkout-manual-name-v5071-" + datetime.now().strftime("%Y%m%d-%H%M%S-%f"))
    backup.mkdir(parents=True, mode=0o700)
    info = {path:path.stat() for path in files}
    for path in files:
        dest = backup / path.relative_to(root)
        dest.parent.mkdir(parents=True, exist_ok=True)
        shutil.copy2(path, dest)
    try:
        for path in files:
            if path.read_bytes() != raw[path]:
                raise RuntimeError("Concurrent modification: " + str(path))
        for path in files:
            atomic(path, changed[path], info[path])
    except BaseException:
        for path in files:
            if path.read_bytes() == changed[path]:
                atomic(path, raw[path], info[path])
        raise
    print("V5071_PATCH_INSTALLED")
    print("BACKUP:", backup)
    print("No database or historical payment changes. Browser verification still required.")

if __name__ == "__main__":
    main()
