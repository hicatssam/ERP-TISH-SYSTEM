#!/usr/bin/env python3
"""V50.75: expose the existing revision-safe editor from central addon cards."""
import argparse, os, re, shutil, stat, subprocess, tempfile
from datetime import datetime
from pathlib import Path

MARK="TISH-ADDON-CENTER-FULL-EDIT-V5075"
CTRL="app/Http/Controllers/Admin/TishCentralAddonLinksController.php"
VIEW="resources/views/admin/products/partials/tish-central-addon-links-v3.blade.php"
EDITOR="resources/views/admin/products/addon-edit.blade.php"
ROUTE="routes/web.php"
SAVE="app/Http/Controllers/Admin/TishProductAddonController.php"

def atomic(p,data,info):
    fd,tmp=tempfile.mkstemp(prefix=".tish5075-",dir=p.parent)
    try:
        with os.fdopen(fd,"wb") as f: f.write(data)
        os.chmod(tmp,stat.S_IMODE(info.st_mode))
        if os.geteuid()==0: os.chown(tmp,info.st_uid,info.st_gid)
        os.replace(tmp,p)
    finally:
        if os.path.exists(tmp): os.unlink(tmp)

def once(s,pattern,repl,label):
    out,n=re.subn(pattern,repl,s,flags=re.M)
    if n!=1: raise SystemExit(f"Unexpected {label}: {n} matches; no changes")
    return out

def main():
    ap=argparse.ArgumentParser()
    ap.add_argument("--root",required=True,type=Path)
    ap.add_argument("--apply",action="store_true")
    a=ap.parse_args()
    root=a.root.resolve()
    if not (root/"artisan").is_file(): raise SystemExit("Laravel root missing")
    paths=[root/x for x in (CTRL,VIEW,EDITOR,ROUTE,SAVE)]
    for p in paths:
        if not p.is_file() or p.is_symlink() or root not in p.resolve().parents:
            raise SystemExit("Missing or unsafe file: "+str(p))
    raw={p:p.read_bytes() for p in paths}
    c,v,e,r,s=[raw[p].decode() for p in paths]
    if MARK in c and MARK in v:
        print("V5075_ALREADY_INSTALLED");return
    if MARK in c or MARK in v: raise SystemExit("Partial install; review required")
    for token in ("products.addons.edit","products.tish-addons.store","products.update"):
        if token not in r: raise SystemExit("Required route missing: "+token)
    for token in ("products.tish-addons.store","central_revision","modifier_id"):
        if token not in e: raise SystemExit("Existing editor guard missing: "+token)
    for token in ("tish_replaced_by","central_revision","order_item_modifiers"):
        if token not in s: raise SystemExit("Existing revision guard missing: "+token)
    # Match only the public panel serializer; no writes, family signatures,
    # authorization, revision logic or historical order data are changed.
    start=c.find("public static function panel(): array")
    if start<0: raise SystemExit("Panel serializer not found")
    end=re.search(r"\n\s*(?:public|private|protected)\s+(?:static\s+)?function\s+",c[start+1:])
    if not end: raise SystemExit("Panel boundary not found")
    end=start+1+end.start()
    panel=c[start:end]
    for token in ("$f['choices']","$c['item']","$c['reason']","$rows[]"):
        if token not in panel: raise SystemExit("Unexpected panel data: "+token)
    panel=once(panel,r"'reason'\s*=>\s*\$c\['reason'\]\s*(?=\])",
        lambda m:m.group(0).rstrip()+", 'edit_modifier_id'=>empty($c['reason']) ? $c['item']?->id : null",
        "product choice serializer")
    panel=panel.replace("public static function panel(): array",
        "// "+MARK+"\n    public static function panel(): array",1)
    c=c[:start]+panel+c[end:]
    if "TISH-UNIFIED-ADDON-CENTER-V25.4" not in v or "$imageAddon['products']" not in v:
        raise SystemExit("Expected unified addon card not found")
    html=r"""
            {{-- TISH-ADDON-CENTER-FULL-EDIT-V5075 --}}
            @php($editableAddons = collect($imageAddon['products'])->filter(fn($row) => !empty($row['edit_modifier_id'])))
            <details class="tish-full-edit-v5075">
                <summary>تعديل بيانات الإضافة بالكامل</summary>
                <p>اختر المنتج المرتبط. يتم التعديل من محرر الإضافة الحالي، مع الاحتفاظ بتاريخ الطلبات السابقة.</p>
                <div class="tish-full-edit-meta-v5075">
                    <span>المادة الخام #{{ $imageAddon['material_id'] }}</span>
                    <span>الاستهلاك: {{ $imageAddon['quantity'] }} {{ $imageAddon['unit'] }}</span>
                </div>
                @forelse($editableAddons as $editRow)
                    <div class="tish-full-edit-row-v5075">
                        <div>
                            <strong>{{ $editRow['name'] }}</strong>
                            <small>{{ $editRow['active'] ? 'مفعلة' : 'غير مفعلة' }} · {{ number_format((float)$editRow['price'],2) }} ₪</small>
                        </div>
                        <a href="{{ route('products.addons.edit', ['modifier'=>$editRow['edit_modifier_id']]) }}">تعديل البيانات</a>
                    </div>
                @empty
                    <p>لا توجد نسخة مؤهلة للتعديل المباشر. راجع محرر المنتج أو الروابط الحالية.</p>
                @endforelse
            </details>
"""
    v=once(v,r"(?m)^([ \t]*)</article>[ \t]*$",lambda m:html+m.group(0),"central card")
    css=r"""
<style>
.tai-card .tish-full-edit-v5075{grid-column:1/-1;border:1px solid #e5d7dd;border-radius:8px;padding:10px;background:#fff}
.tish-full-edit-v5075 summary{cursor:pointer;font-weight:700;color:#801831}
.tish-full-edit-v5075 p{font-size:12px;color:#65565d;margin:8px 0}
.tish-full-edit-meta-v5075{display:flex;gap:8px;flex-wrap:wrap;font-size:12px;color:#65565d}
.tish-full-edit-row-v5075{display:flex;align-items:center;justify-content:space-between;gap:8px;padding:8px 0;border-top:1px solid #eee}
.tish-full-edit-row-v5075 strong,.tish-full-edit-row-v5075 small{display:block}
.tish-full-edit-row-v5075 a{display:inline-block;color:#801831;border:1px solid #801831;padding:6px 10px;border-radius:6px;text-decoration:none;white-space:nowrap;font-size:12px}
</style>
"""
    v=once(v,r"(?m)^<style>[ \t]*$",lambda m:css+m.group(0),"central card styles")
    changed={paths[0]:c.encode(),paths[1]:v.encode()}
    with tempfile.TemporaryDirectory() as d:
        t=Path(d)/"controller.php";t.write_bytes(changed[paths[0]])
        subprocess.run(["php","-l",str(t)],check=True)
    for p in changed: print("PATCH:",p.relative_to(root))
    print("V5075_DRY_RUN_OK")
    if not a.apply:return
    backup=Path("/root/tish-menu-backups")/("addon-center-v5075-"+datetime.now().strftime("%Y%m%d-%H%M%S-%f"))
    backup.mkdir(parents=True,mode=0o700)
    info={p:p.stat() for p in changed}
    for p in changed:
        dst=backup/p.relative_to(root);dst.parent.mkdir(parents=True,exist_ok=True);shutil.copy2(p,dst)
    try:
        for p in paths:
            if p.read_bytes()!=raw[p]:raise RuntimeError("Concurrent edit: "+str(p))
        for p,data in changed.items():atomic(p,data,info[p])
    except BaseException:
        for p,data in changed.items():
            if p.read_bytes()==data:atomic(p,raw[p],info[p])
        raise
    print("V5075_PATCH_INSTALLED")
    print("BACKUP:",backup)
    print("No database changes. Existing editor, image upload and link management preserved.")

if __name__=="__main__":main()
