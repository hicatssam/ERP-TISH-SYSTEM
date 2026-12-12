#!/usr/bin/env python3
"""Expose existing safe addon lifecycle operations from central cards."""
import argparse, os, re, shutil, stat, tempfile, subprocess
from pathlib import Path
from datetime import datetime
MARK="TISH-ADDON-CONTROLS-V50783"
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

NEW_ACTIONS=r"""
                        {{-- TISH-ADDON-CONTROLS-V50783 --}}
                        @php($actionId = 'tish50783-'.$imageAddon['key'].'-'.$editRow['edit_modifier_id'])
                        <div class="tish-addon-actions-v5078">
                            <button type="submit" form="{{ $actionId }}-toggle">
                                {{ $editRow['active'] ? 'تعطيل لهذا المنتج' : 'إعادة التفعيل' }}
                            </button>
                            <details>
                                <summary>حذف من هذا المنتج</summary>
                                <small>الحذف غير متاح إذا استُخدمت النسخة في طلب سابق. يمكنك تعطيلها.</small>
                                <label><input type="checkbox" form="{{ $actionId }}-delete" name="confirm_delete" value="1" required> أؤكد الحذف</label>
                                <button type="submit" form="{{ $actionId }}-delete" class="tish-addon-delete-v5078">تأكيد الحذف</button>
                            </details>
                        </div>
"""
NEW_BULK=r"""
                @if(!empty($imageAddon['token']) && collect($imageAddon['products'])->contains(fn($row) => !empty($row['active']) && empty($row['reason'])))
                    <div class="tish-addon-bulk-v5078 tish-bulk-visible-v50783">
                        <strong>تعطيل الإضافة من جميع المنتجات المؤهلة</strong>
                        <small>الروابط المستثناة أو التي تحتاج مراجعة تبقى دون تغيير.</small>
                        <label><input type="checkbox" name="confirmed" value="1" form="tish50783-{{ $imageAddon['key'] }}-bulk" required> أؤكد تعطيل الروابط المؤهلة</label>
                        <button type="submit" form="tish50783-{{ $imageAddon['key'] }}-bulk">تعطيل الكل المؤهل</button>
                    </div>
                @endif
"""
FORMS=r"""
{{-- TISH-ADDON-CONTROLS-V50783: independent forms, outside card and settings forms --}}
@foreach($centralAddons as $formAddon)
    @foreach(collect($formAddon['products'])->filter(fn($row) => !empty($row['edit_modifier_id'])) as $formRow)
        @php($formId = 'tish50783-'.$formAddon['key'].'-'.$formRow['edit_modifier_id'])
        <form hidden id="{{ $formId }}-toggle" method="POST" action="{{ route('products.tish-addons.store', ['product'=>$formRow['id']]) }}">
            @csrf
            <input type="hidden" name="central_revision" value="1">
            <input type="hidden" name="modifier_id" value="{{ $formRow['edit_modifier_id'] }}">
            <input type="hidden" name="operation" value="{{ $formRow['active'] ? 'disable' : 'publish' }}">
        </form>
        <form hidden id="{{ $formId }}-delete" method="POST" action="{{ route('products.tish-addons.store', ['product'=>$formRow['id']]) }}">
            @csrf
            <input type="hidden" name="central_revision" value="1">
            <input type="hidden" name="modifier_id" value="{{ $formRow['edit_modifier_id'] }}">
            <input type="hidden" name="operation" value="delete">
        </form>
    @endforeach
    @if(!empty($formAddon['token']) && collect($formAddon['products'])->contains(fn($row) => !empty($row['active']) && empty($row['reason'])))
        <form hidden id="tish50783-{{ $formAddon['key'] }}-bulk" method="POST" action="{{ route('products.addons.central.store') }}">
            @csrf
            <input type="hidden" name="family" value="{{ $formAddon['key'] }}">
            <input type="hidden" name="snapshot" value="{{ $formAddon['token'] }}">
        </form>
    @endif
@endforeach
"""
NEW_CSS=r"""
<style>
.tish-images-v253 .tish-bulk-visible-v50783{display:grid;gap:6px;grid-column:1/-1;background:#fff6f6;padding:10px;border:1px solid #d4a5ae;border-radius:8px}
.tish-images-v253 .tish-bulk-visible-v50783 strong{font-size:13px;color:#801831}
.tish-images-v253 .tish-bulk-visible-v50783 label,.tish-images-v253 .tish-addon-actions-v5078 label{display:flex;align-items:center;gap:6px;cursor:pointer}
.tish-images-v253 .tish-bulk-visible-v50783 button{background:#801831;color:#fff;width:100%}
.tish-images-v253 .tish-addon-actions-v5078 details[open]{display:grid;gap:6px}
.tish-images-v253 .tish-addon-actions-v5078 button{display:inline-block;visibility:visible;opacity:1}
</style>
"""
def main():
    ap=argparse.ArgumentParser()
    ap.add_argument("--root",required=True,type=Path)
    ap.add_argument("--apply",action="store_true")
    a=ap.parse_args();root=a.root.resolve()
    if not (root/"artisan").is_file():raise SystemExit("Laravel root missing")
    p=root/VIEW
    if not p.is_file() or p.is_symlink() or root not in p.resolve().parents:raise SystemExit("Unsafe view path")
    raw=p.read_bytes();v=raw.decode()
    if MARK in v:print("V50783_ALREADY_INSTALLED");return
    def swap(old,new,label):
        nonlocal v
        # Exact old blocks, tolerate whitespace and trailing spaces only.
        pattern=r"\s*".join(re.escape(line.strip()) for line in old.strip().splitlines() if line.strip())
        v,n=re.subn(pattern,lambda m:new.strip(),v)
        if n!=1:raise SystemExit("Expected one "+label+"; found "+str(n)+"; no changes")
    swap(ACTIONS,NEW_ACTIONS,"installed lifecycle block")
    swap(BULK,NEW_BULK,"installed bulk block")
    anchor="{{-- Independent image upload forms --}}"
    if v.count(anchor)!=1:raise SystemExit("Independent form anchor missing; no changes")
    v=v.replace(anchor,FORMS+"\n"+anchor,1)
    old='<summary>تعديل بيانات الإضافة بالكامل</summary>'
    if v.count(old)!=1:raise SystemExit("Edit summary missing")
    v=v.replace(old,'<summary>تعديل / تعطيل / حذف حسب المنتج</summary>',1)
    v+="\n"+NEW_CSS
    compile_php=r"""require 'vendor/autoload.php';
$app=require 'bootstrap/app.php';
$app->make(\Illuminate\Contracts\Console\Kernel::class)->bootstrap();
echo $app->make('blade.compiler')->compileString(stream_get_contents(STDIN));"""
    compiled=subprocess.run(["runuser","-u","user","--","php","-r",compile_php],cwd=root,input=v.encode(),stdout=subprocess.PIPE,check=True).stdout
    with tempfile.TemporaryDirectory() as d:
        t=Path(d)/"compiled.php";t.write_bytes(compiled)
        subprocess.run(["php","-l",str(t)],check=True)
    print("V50783_BLADE_SYNTAX_OK")
    print("V50783_DRY_RUN_OK")
    if not a.apply:return
    backup=Path("/root/tish-menu-backups")/("addon-controls-v50783-"+datetime.now().strftime("%Y%m%d-%H%M%S-%f"))
    backup.mkdir(parents=True,mode=0o700)
    dst=backup/VIEW;dst.parent.mkdir(parents=True,exist_ok=True);shutil.copy2(p,dst)
    info=p.stat()
    if p.read_bytes()!=raw:raise SystemExit("Source changed during patch")
    fd,tmp=tempfile.mkstemp(prefix=".tish50783-",dir=p.parent)
    try:
        with os.fdopen(fd,"wb") as f:f.write(v.encode())
        os.chmod(tmp,stat.S_IMODE(info.st_mode))
        if os.geteuid()==0:os.chown(tmp,info.st_uid,info.st_gid)
        os.replace(tmp,p)
    finally:
        if os.path.exists(tmp):os.unlink(tmp)
    print("V50783_PATCH_INSTALLED")
    print("BACKUP:",backup)
    print("No addon state changes during installation; existing endpoints reused.")
if __name__=="__main__":main()
