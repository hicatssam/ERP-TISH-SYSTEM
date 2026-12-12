#!/usr/bin/env python3
"""V50.79.1: keep one explicit confirmation for main addon dialog."""
import argparse, os, re, shutil, stat, subprocess, tempfile
from pathlib import Path
from datetime import datetime
MARK="TISH-ADDON-DIALOG-V50791"
VIEW="resources/views/admin/products/partials/tish-central-addon-links-v3.blade.php"
def main():
    ap=argparse.ArgumentParser();ap.add_argument("--root",required=True,type=Path);ap.add_argument("--apply",action="store_true")
    a=ap.parse_args();root=a.root.resolve()
    p=root/VIEW;app=root/"public/assets/js/app.js"
    for f in (p,app):
        if not f.is_file() or f.is_symlink() or root not in f.resolve().parents:raise SystemExit("Unsafe or missing file: "+str(f))
    raw=p.read_bytes();v=raw.decode();global_js=app.read_text()
    if MARK in v:print("V50791_ALREADY_INSTALLED");return
    if "TISH-MAIN-ADDON-CARDS-V5079" not in v:raise SystemExit("V5079 required")
    if not re.search(r"""form\.dataset\.confirmBypass\s*===\s*['"]1['"]""",global_js):
        raise SystemExit("Global confirmation opt-out differs; no files changed")
    old="const form=el('form');form.method='POST';form.action=post;"
    new=old+"""
   // TISH-ADDON-DIALOG-V50791: this dialog already explicitly confirms scope.
   // Use the supported local opt-out; do not change global protection.
   form.dataset.confirmBypass='1';
"""
    if v.count(old)!=1:raise SystemExit("Dialog form anchor differs")
    v=v.replace(old,new,1)
    old="form.append(submit,cancel);dialog.append(form);dialog.showModal();"
    new="""form.append(submit,cancel);
   form.addEventListener('submit',event=>{
     if(!check.checked || !form.checkValidity() || form.dataset.tishSubmitting==='1'){
       event.preventDefault();return;
     }
     form.dataset.tishSubmitting='1';submit.disabled=true;
   });
   dialog.append(form);dialog.showModal();"""
    if v.count(old)!=1:raise SystemExit("Dialog submit anchor differs")
    v=v.replace(old,new,1)
    old="#tish5079-dialog{width:min(520px,94vw);"
    new="#tish5079-dialog{position:fixed!important;inset:0!important;margin:auto!important;height:fit-content;box-sizing:border-box;width:min(520px,94vw);"
    if v.count(old)!=1:raise SystemExit("Dialog style anchor differs")
    v=v.replace(old,new,1)
    php=r"""require 'vendor/autoload.php';$app=require 'bootstrap/app.php';$app->make(\Illuminate\Contracts\Console\Kernel::class)->bootstrap();echo $app->make('blade.compiler')->compileString(stream_get_contents(STDIN));"""
    compiled=subprocess.run(["runuser","-u","user","--","php","-r",php],cwd=root,input=v.encode(),stdout=subprocess.PIPE,check=True).stdout
    with tempfile.TemporaryDirectory() as d:
        t=Path(d)/"compiled.php";t.write_bytes(compiled);subprocess.run(["php","-l",str(t)],check=True)
        section=v[v.index("{{-- TISH-MAIN-ADDON-CARDS-V5079 --}}"):]
        js=section.split("<script>",1)[1].split("</script>",1)[0]
        js=re.sub(r"\{\{.*?\}\}","null",js)
        t=Path(d)/"dialog.js";t.write_text(js);subprocess.run(["node","--check",str(t)],check=True)
    print("V50791_GLOBAL_CONFIRM_CONTRACT_OK")
    print("V50791_BLADE_JS_SYNTAX_OK")
    print("V50791_DRY_RUN_OK")
    if not a.apply:return
    backup=Path("/root/tish-menu-backups")/("addon-dialog-v50791-"+datetime.now().strftime("%Y%m%d-%H%M%S-%f"))
    backup.mkdir(parents=True,mode=0o700);dst=backup/VIEW;dst.parent.mkdir(parents=True,exist_ok=True);shutil.copy2(p,dst)
    if p.read_bytes()!=raw:raise SystemExit("Concurrent view change")
    info=p.stat();fd,tmp=tempfile.mkstemp(prefix=".tish50791-",dir=p.parent)
    try:
        with os.fdopen(fd,"wb") as f:f.write(v.encode())
        os.chmod(tmp,stat.S_IMODE(info.st_mode))
        if os.geteuid()==0:os.chown(tmp,info.st_uid,info.st_gid)
        os.replace(tmp,p)
    finally:
        if os.path.exists(tmp):os.unlink(tmp)
    print("V50791_PATCH_INSTALLED")
    print("BACKUP:",backup)
    print("Required confirmation, CSRF, snapshot and server deletion checks preserved.")
if __name__=="__main__":main()
