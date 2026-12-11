#!/usr/bin/env python3
"""V50.71.1: manual checkout evidence = sender name only.
Dry run by default; preserve the installed QR V50.72 and payment review.
"""
import argparse, os, re, shutil, stat, subprocess, tempfile
from pathlib import Path
from datetime import datetime

MARK="TISH-MANUAL-NAME-ONLY-V50711"
VIEW="resources/views/customer-menu/checkout/checkout.blade.php"
REQUEST="app/Http/Requests/CustomerOrdering/StoreCustomerMenuOrderRequest.php"
SERVICE="app/Services/Restaurant/CustomerOrderingService.php"

def once(s,p,repl,label):
    out,n=re.subn(p,repl,s,flags=re.M)
    if n!=1: raise SystemExit(f"Unexpected {label}: {n} matches; no files changed")
    return out

def atomic(p,b,info):
    fd,t=tempfile.mkstemp(prefix=".tish50711-",dir=p.parent)
    try:
        with os.fdopen(fd,"wb") as f: f.write(b)
        os.chmod(t,stat.S_IMODE(info.st_mode))
        if os.geteuid()==0: os.chown(t,info.st_uid,info.st_gid)
        os.replace(t,p)
    finally:
        if os.path.exists(t): os.unlink(t)

def main():
    ap=argparse.ArgumentParser()
    ap.add_argument("--root",required=True,type=Path)
    ap.add_argument("--apply",action="store_true")
    a=ap.parse_args()
    root=a.root.resolve()
    if not (root/"artisan").is_file(): raise SystemExit("Laravel root missing")
    paths=[root/x for x in (VIEW,REQUEST,SERVICE)]
    for p in paths:
        if not p.is_file() or p.is_symlink() or root not in p.resolve().parents:
            raise SystemExit("Missing or unsafe path "+str(p))
    raw={p:p.read_bytes() for p in paths}
    v,r,s=[raw[p].decode() for p in paths]
    if MARK in v and MARK in r:
        print("V50711_ALREADY_INSTALLED");return
    if MARK in v or MARK in r: raise SystemExit("Partial install")
    if "TISH-QR-CONTEXT-V5072" not in v or "TISH-QR-CONTEXT-V5072" not in r:
        raise SystemExit("Expected QR V50.72 missing; no changes")
    if "sender.required = showSender;" not in v:
        raise SystemExit("Sender-name guard missing")
    pattern=r"(?ms)^([ \t]*)// TISH-EVIDENCE-FIELDS-V2[ \t]*\r?\n.*?(?=^[ \t]*if \(!showReference\) reference\.value = '';)"
    m=re.search(pattern,v)
    if not m or not all(x in m.group(0) for x in ("showManualMetadata","validateManual","last4.oninput","transferTime.oninput","tishTransferTimeNote","last4.setCustomValidity")):
        raise SystemExit("Current evidence block not recognized")
    js="""// TISH-MANUAL-NAME-ONLY-V50711
for (const input of [last4, transferTime]) {
    input.disabled = true;
    input.required = false;
    input.value = '';
    input.oninput = null;
    input.setCustomValidity('');
    const label = input.closest('label');
    if (label) {
        label.hidden = true;
        label.style.setProperty('display', 'none', 'important');
    }
}
const timeNote = document.getElementById('tishTransferTimeNote');
if (timeNote) {
    timeNote.hidden = true;
    timeNote.style.setProperty('display', 'none', 'important');
}
"""
    v=once(v,pattern,lambda m:"\n".join(m.group(1)+x for x in js.splitlines())+"\n\n","V2 evidence block")
    v=v.replace("لا أستطيع إرفاق إشعار التحويل","ليس لدي إشعار تحويل").replace("I can't upload a receipt","I do not have a transfer receipt")
    # Preserve existing DOM IDs for localization and reset handlers.
    # No extra metadata was offered in reference/upload mode by the live V2.
    for field in ("payment_reference","sender_account_last4","claimed_transfer_at"):
        pat=r"('"+field+r"'\s*=>\s*\[)(\s*)"
        r=once(r,pat,lambda m:m.group(1)+m.group(2)+"'exclude_if:payment_evidence_mode,manual', ","request "+field)
    r=once(r,r"^([ \t]*)('payment_evidence_mode'\s*=>)",lambda m:m.group(1)+"// "+MARK+"\n"+m.group(1)+m.group(2),"evidence mode")
    # Preserve all existing financial gates. Recognize only a standalone
    # manual metadata requirement; never remove a mixed or unknown guard.
    field=r"\$data\[\s*['\"](?:sender_account_last4|claimed_transfer_at)['\"]\s*\]\s*\?\?\s*null"
    cond=r"\$mode\s*===\s*['\"]manual['\"]\s*&&\s*blank\(\s*("+field+r")\s*\)\s*&&\s*blank\(\s*("+field+r")\s*\)"
    guard=r"(?m)^[ \t]*if\s*\(\s*"+cond+r"\s*\)\s*\{\s*throw\s+ValidationException::withMessages\(\s*\[\s*['\"](?:sender_account_last4|claimed_transfer_at)['\"]\s*=>\s*['\"][^'\"]*['\"]\s*,?\s*\]\s*\)\s*;\s*\}"
    found=list(re.finditer(guard,s))
    if len(found)>1: raise SystemExit("Multiple manual metadata guards; review needed")
    if found:
        hit=found[0]
        if hit.group(1)==hit.group(2): raise SystemExit("Unknown metadata guard")
        s=s[:hit.start()]+"                // "+MARK+": name alone is sufficient in manual mode.\n"+s[hit.end():]
        print("Removed recognized manual-only backend metadata requirement")
    # Catch suspicious manual restrictions in service or request instead of
    # silently bypassing an unknown implementation. Report exact context.
    for label,source in (("request",r),("service",s)):
        lines=source.splitlines()
        for i,line in enumerate(lines):
            if re.search(r"required_without|آخر أربعة أرقام أو وقت|آخر 4 أرقام أو وقت|last four digits or transfer time",line,re.I) and re.search(r"sender_account_last4|claimed_transfer_at|آخر|last four",line,re.I):
                print(label, i+1, "\n".join(lines[max(0,i-6):i+7]))
                raise SystemExit("Unknown metadata requirement; no files changed")
    # Verify the live service retains its required name and pending verification.
    if not re.search(r"in_array\(\s*\$mode\s*,\s*\[\s*'reference'\s*,\s*'manual'\s*\]\s*,\s*true\s*\)\s*&&\s*blank\(\$data\['sender_name'\]\s*\?\?\s*null\)",s):
        raise SystemExit("Live backend sender-name guard differs; no files changed")
    if "PendingVerification" not in s:
        raise SystemExit("Pending verification guard missing")
    changed={p:t.encode() for p,t in zip(paths,(v,r,s)) if t.encode()!=raw[p]}
    with tempfile.TemporaryDirectory() as d:
        d=Path(d)
        for i,p in enumerate(paths[1:]):
            t=d/f"check-{i}.php";t.write_bytes(changed.get(p,raw[p]))
            subprocess.run(["php","-l",str(t)],check=True)
        t=d/"check.js";t.write_text("function check(last4,transferTime){\n"+js+"\n}")
        subprocess.run(["node","--check",str(t)],check=True)
    for p in changed: print("PATCH:",p.relative_to(root))
    print("V50711_DRY_RUN_OK")
    if not a.apply: return
    backup=Path("/root/tish-menu-backups")/("checkout-manual-v50711-"+datetime.now().strftime("%Y%m%d-%H%M%S-%f"))
    backup.mkdir(parents=True,mode=0o700)
    info={p:p.stat() for p in changed}
    for p in changed:
        dst=backup/p.relative_to(root);dst.parent.mkdir(parents=True,exist_ok=True);shutil.copy2(p,dst)
    try:
        for p in paths:
            if p.read_bytes()!=raw[p]: raise RuntimeError("Concurrent edit: "+str(p))
        for p,b in changed.items(): atomic(p,b,info[p])
    except BaseException:
        for p,b in changed.items():
            if p.read_bytes()==b: atomic(p,raw[p],info[p])
        raise
    print("V50711_PATCH_INSTALLED")
    print("BACKUP:",backup)
    print("No database changes. Test manual checkout and payment review before approval.")

if __name__=="__main__":main()
