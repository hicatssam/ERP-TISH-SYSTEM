#!/usr/bin/env python3
"""Hide only the two redundant POS toolbar controls; keep keyboard handlers."""
import argparse, shutil, subprocess, re
from pathlib import Path
from datetime import datetime
REL=Path('resources/views/restaurant/pos/index.blade.php')
MARK='TISH-POS-TOOLBAR-CLEAN-V2895'
ap=argparse.ArgumentParser()
ap.add_argument('--root',default='/home/user/htdocs/srv2185190.hstgr.cloud')
ap.add_argument('--check',action='store_true')
args=ap.parse_args()
root=Path(args.root).resolve()
p=root/REL
old=p.read_text(encoding='utf-8')
if MARK in old:
    print('ALREADY INSTALLED')
    raise SystemExit(0)
if old.count('id="rbNewOrderBtn"')!=1 or not re.search(r'<a\b(?:(?!</a>)[\s\S])*?class="[^"]*\brb-back-system\b[^"]*"',old):
    raise SystemExit('STOP: POS toolbar anchors missing')
i=old.rfind('@endsection')
if i<0:raise SystemExit('STOP: Blade section end missing')
css="""
<style>
/* TISH-POS-TOOLBAR-CLEAN-V2895 */
#rbPosRoot #rbNewOrderBtn,
#rbPosRoot .rb-back-system {
    display:none!important;
}
</style>
"""
new=old[:i]+css+'\n'+old[i:]
print('PASS: Both toolbar controls located')
if args.check:
    print('CHECK ONLY - no changes')
    raise SystemExit(0)
backup=Path('/root/tish-backups/pos-toolbar-clean-v2895-'+datetime.now().strftime('%Y%m%d-%H%M%S-%f'))
dest=backup/REL
dest.parent.mkdir(parents=True,exist_ok=True)
shutil.copy2(p,dest)
artisan=['sudo','-u','user','/usr/bin/php8.5','-d','date.timezone=UTC','artisan']
try:
    p.write_text(new,encoding='utf-8')
    subprocess.run(artisan+['view:cache'],cwd=root,check=True)
except BaseException:
    shutil.copy2(dest,p)
    subprocess.run(artisan+['view:clear'],cwd=root,check=False)
    subprocess.run(artisan+['view:cache'],cwd=root,check=False)
    raise
print('SUCCESS: TISH POS TOOLBAR CLEAN V28.9.5')
print('SUCCESS: New order and return-to-system buttons hidden; existing F6 and cart logic retained')
print('BACKUP:',backup)
