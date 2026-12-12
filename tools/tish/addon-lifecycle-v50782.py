#!/usr/bin/env python3
"""Expose existing safe addon lifecycle operations from central cards."""
import argparse, os, re, shutil, stat, tempfile, subprocess
from pathlib import Path
from datetime import datetime
MARK="TISH-ADDON-LIFECYCLE-V5078"
VIEW="resources/views/admin/products/partials/tish-central-addon-links-v3.blade.php"
SAVE="app/Http/Controllers/Admin/TishProductAddonController.php"
CTRL="app/Http/Controllers/Admin/TishCentralAddonLinksController.php"
ROUTES="routes/web.php"
ACTIONS=r"""
                        {{-- TISH-ADDON-LIFECYCLE-V5078 --}}
                        <div class="tish-addon-actions-v5078">
                            <form method="POST" action="{{ route('products.tish-addons.store', ['product'=>$editRow['id']]) }}">
                                @csrf
                                <input type="hidden" name="central_revision" value="1">
                                <input type="hidden" name="modifier_id" value="{{ $editRow['edit_modifier_id'] }}">
                                <button type="submit" name="operation" value="{{ $editRow['active'] ? 'disable' : 'publish' }}">
                                    {{ $editRow['active'] ? 'تعطيل' : 'إعادة التفعيل' }}
                                </button>
                            </form>
                            <details>
                                <summary>حذف</summary>
                                <form method="POST" action="{{ route('products.tish-addons.store', ['product'=>$editRow['id']]) }}">
                                    @csrf
                                    <input type="hidden" name="central_revision" value="1">
                                    <input type="hidden" name="modifier_id" value="{{ $editRow['edit_modifier_id'] }}">
                                    <input type="hidden" name="operation" value="delete">
                                    <small>حذف هذه النسخة من هذا المنتج فقط. إذا ارتبطت بطلب سابق، يمنع النظام الحذف؛ استخدم التعطيل.</small>
                                    <label><input type="checkbox" name="confirm_delete" value="1" required> أؤكد الحذف</label>
                                    <button type="submit" class="tish-addon-delete-v5078">تأكيد الحذف</button>
                                </form>
                            </details>
                        </div>
"""
BULK=r"""
                @if(!empty($imageAddon['token']) && collect($imageAddon['products'])->contains(fn($row) => !empty($row['active']) && empty($row['reason'])))
                    <details class="tish-addon-bulk-v5078">
                        <summary>تعطيل الإضافة من كل المنتجات المؤهلة</summary>
                        <p>تُعطّل الروابط المفعلة المؤهلة لهذه البطاقة، دون حذف. الروابط المستثناة أو التي تتطلب مراجعة تبقى كما هي.</p>
                        <form method="POST" action="{{ route('products.addons.central.store') }}">
                            @csrf
                            <input type="hidden" name="family" value="{{ $imageAddon['key'] }}">
                            <input type="hidden" name="snapshot" value="{{ $imageAddon['token'] }}">
                            <label><input type="checkbox" name="confirmed" value="1" required> أؤكد تعطيل جميع الروابط المؤهلة</label>
                            <button type="submit">تعطيل الكل المؤهل</button>
                        </form>
                    </details>
                @endif
"""
CSS=r"""
<style>
.tai-card .tish-full-edit-row-v5075{flex-wrap:wrap}
.tai-card .tish-addon-actions-v5078{display:flex;align-items:flex-start;gap:6px;flex-wrap:wrap;width:100%}
.tai-card .tish-addon-actions-v5078 form,.tai-card .tish-addon-bulk-v5078 form{margin:0}
.tai-card .tish-addon-actions-v5078 button,.tai-card .tish-addon-bulk-v5078 button{width:auto;padding:6px 10px;margin:0;font-size:12px;background:#fff;color:#801831;border:1px solid #801831}
.tai-card .tish-addon-actions-v5078 summary{padding:6px;color:#a52020}
.tai-card .tish-addon-actions-v5078 details[open]{flex-basis:100%}
.tai-card .tish-addon-actions-v5078 details form,.tai-card .tish-addon-bulk-v5078 form{display:grid;gap:8px;padding:8px;background:#fff7f7;border-radius:6px}
.tai-card .tish-addon-actions-v5078 label,.tai-card .tish-addon-bulk-v5078 label{font-size:12px}
.tai-card .tish-addon-actions-v5078 .tish-addon-delete-v5078{background:#a52020;color:white}
.tai-card .tish-addon-bulk-v5078{grid-column:1/-1;margin-top:10px;border-top:1px solid #ead5db;padding-top:8px}
</style>
"""
def main():
    ap=argparse.ArgumentParser()
    ap.add_argument("--root",type=Path,required=True)
    ap.add_argument("--apply",action="store_true")
    a=ap.parse_args();root=a.root.resolve()
    if not (root/"artisan").is_file():raise SystemExit("Laravel root missing")
    paths=[root/x for x in (VIEW,SAVE,CTRL,ROUTES)]
    for p in paths:
        if not p.is_file() or p.is_symlink() or root not in p.resolve().parents:raise SystemExit("Unsafe path "+str(p))
    raw={p:p.read_bytes() for p in paths}
    v,s,c,r=[raw[p].decode() for p in paths]
    if MARK in v:print("V5078_ALREADY_INSTALLED");return
    for token in ("TISH-ADDON-CENTER-FULL-EDIT-V5075","$editRow['edit_modifier_id']","$imageAddon['products']","$family['token']"):
        if token not in v:raise SystemExit("Expected card structure missing: "+token)
    for token in ("central_revision","order_item_modifiers","confirm_delete","isAdmin()","lockForUpdate"):
        if token not in s:raise SystemExit("Existing lifecycle guard missing: "+token)
    # Check the actual Laravel validation list rather than expecting
    # an individual quoted 'disable' literal in the implementation.
    operations=re.search(r"""['"]operation['"]\s*=>\s*['"]required\|in:([^'"]+)['"]""",s)
    if not operations or not {"save","publish","disable","delete"}.issubset(set(operations.group(1).split(","))):
        raise SystemExit("Lifecycle operation validation differs; no changes")
    print("V50782_OPERATION_VALIDATION_OK")
    if not re.search(r"['\"]products['\"]\s*=>\s*['\"]nullable\|array",c) or "hash_equals" not in c or "'confirmed'" not in c:
        raise SystemExit("Central bulk validation differs")
    for token in ("products.addons.central.store","products.tish-addons.store"):
        if token not in r:raise SystemExit("Route missing: "+token)
    anchor="""<a href="{{ route('products.addons.edit', ['modifier'=>$editRow['edit_modifier_id']]) }}">تعديل البيانات</a>"""
    if v.count(anchor)!=1:raise SystemExit("Edit link anchor differs")
    v=v.replace(anchor,anchor+ACTIONS,1)
    anchor="""<p>لا توجد نسخة مؤهلة للتعديل المباشر. راجع محرر المنتج أو الروابط الحالية.</p>"""
    if v.count(anchor)!=1:raise SystemExit("Card empty state differs")
    pattern=re.escape(anchor)+r"\s*@endforelse\s*</details>"
    v,n=re.subn(pattern,lambda m:m.group(0)+BULK,v)
    if n!=1:raise SystemExit("Card boundary differs")
    # Preserve all existing forms and actions; card is outside the central link form.
    if v.count('<div class="tish-addon-actions-v5078">')!=1 or v.count('class="tish-addon-bulk-v5078"')!=1:raise SystemExit("Unexpected generated view")
    v+= "\n"+CSS
    # Compile only the candidate template, then lint its generated PHP.
    # This does not render the template or run any lifecycle operation.
    compile_php=r"""require 'vendor/autoload.php';
$app=require 'bootstrap/app.php';
$app->make(\Illuminate\Contracts\Console\Kernel::class)->bootstrap();
echo $app->make('blade.compiler')->compileString(stream_get_contents(STDIN));"""
    compiled=subprocess.run(["php","-r",compile_php],cwd=root,input=v.encode(),stdout=subprocess.PIPE,check=True).stdout
    with tempfile.TemporaryDirectory() as d:
        candidate=Path(d)/"compiled.php";candidate.write_bytes(compiled)
        subprocess.run(["php","-l",str(candidate)],check=True)
    print("V50782_BLADE_SYNTAX_OK")
    print("PATCH:",VIEW)
    print("V50782_DRY_RUN_OK")
    if not a.apply:return
    p=paths[0];info=p.stat()
    backup=Path("/root/tish-menu-backups")/("addon-lifecycle-v50782-"+datetime.now().strftime("%Y%m%d-%H%M%S-%f"))
    backup.mkdir(parents=True,mode=0o700)
    dst=backup/VIEW;dst.parent.mkdir(parents=True);shutil.copy2(p,dst)
    if any(x.read_bytes()!=raw[x] for x in paths):raise SystemExit("Source changed during patch")
    fd,tmp=tempfile.mkstemp(prefix=".tish5078-",dir=p.parent)
    try:
        with os.fdopen(fd,"wb") as f:f.write(v.encode())
        os.chmod(tmp,stat.S_IMODE(info.st_mode))
        if os.geteuid()==0:os.chown(tmp,info.st_uid,info.st_gid)
        os.replace(tmp,p)
    finally:
        if os.path.exists(tmp):os.unlink(tmp)
    print("V50782_PATCH_INSTALLED")
    print("BACKUP:",backup)
    print("No database writes during installation; existing authorized lifecycle endpoints reused.")
if __name__=="__main__":main()
