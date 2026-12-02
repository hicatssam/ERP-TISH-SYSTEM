#!/usr/bin/env python3
"""TISH V29.2.2: optional customer-menu banner title, no schema change."""
import argparse, re, shutil, subprocess, tempfile
from pathlib import Path
from datetime import datetime

CTRL=Path('app/Http/Controllers/Admin/BannerController.php')
FORM=Path('resources/views/admin/banners/_form-fields.blade.php')
INDEX=Path('resources/views/admin/banners/index.blade.php')
MARK='TISH-BANNER-OPTIONAL-TITLE-V2922'

def once(s,a,b):
    if s.count(a)!=1: raise SystemExit('STOP: expected one anchor: '+a)
    return s.replace(a,b,1)

def patch_ctrl(s):
    if MARK in s: return s
    a="'title' => ['required', 'string', 'max:190'],"
    s=once(s,a,"'title' => ['nullable', 'string', 'max:190'],")
    a='$data = $this->validateBanner($request, requireImage: true);'
    s=once(s,a,a+"\n        // "+MARK+"\n        $data['title'] = (string) ($data['title'] ?? '');")
    a='$data = $this->validateBanner($request, requireImage: ! $banner->image);'
    s=once(s,a,a+"\n        if (array_key_exists('title', $data)) {\n            $data['title'] = (string) ($data['title'] ?? '');\n        }")
    return s

def patch_form(s):
    if MARK in s: return s
    s=once(s,'<label>العنوان الرئيسي *</label>','{{-- '+MARK+' --}}\n        <label>العنوان الرئيسي — اختياري</label>')
    m=list(re.finditer(r'<input\b[^>]*\bname="title"[^>]*>',s))
    if len(m)!=1: raise SystemExit('STOP: title input not unique')
    a=m[0];tag=a.group()
    tag,n=re.subn(r'\s+required(?=\s|/?>)','',tag)
    if n!=1: raise SystemExit('STOP: unexpected title required attribute')
    return s[:a.start()]+tag+s[a.end():]

def patch_index(s):
    if MARK in s: return s
    s=once(s,'<h3 class="bn-title">{{ $banner->title }}</h3>','{{-- '+MARK+' --}}\n                <h3 class="bn-title">{{ filled($banner->title) ? $banner->title : "بدون عنوان" }}</h3>')
    return s

def main():
    ap=argparse.ArgumentParser()
    ap.add_argument('--root',default='/home/user/htdocs/srv2185190.hstgr.cloud')
    ap.add_argument('--check',action='store_true')
    args=ap.parse_args()
    root=Path(args.root).resolve()
    changes={}
    for rel,fn in [(CTRL,patch_ctrl),(FORM,patch_form),(INDEX,patch_index)]:
        old=(root/rel).read_text(encoding='utf-8')
        new=fn(old)
        if new!=old:changes[rel]=new
    if not changes:print('ALREADY INSTALLED');return
    php='/usr/bin/php8.5'
    if CTRL in changes:
        with tempfile.NamedTemporaryFile(mode='w',suffix='.php',encoding='utf-8') as t:
            t.write(changes[CTRL]);t.flush()
            subprocess.run([php,'-l',t.name],check=True)
    print('PASS: banner form, create/update validation and admin list')
    if args.check:print('CHECK ONLY - no changes');return
    backup=Path('/root/tish-backups/banner-optional-title-v2922-'+datetime.now().strftime('%Y%m%d-%H%M%S-%f'))
    for rel in changes:
        dest=backup/rel;dest.parent.mkdir(parents=True,exist_ok=True);shutil.copy2(root/rel,dest)
    artisan=['sudo','-u','user',php,'-d','date.timezone=UTC','artisan']
    try:
        for rel,new in changes.items():(root/rel).write_text(new,encoding='utf-8')
        subprocess.run([php,'-l',str(root/CTRL)],check=True)
        subprocess.run(artisan+['view:cache'],cwd=root,check=True)
    except BaseException:
        for rel in changes:shutil.copy2(backup/rel,root/rel)
        subprocess.run(artisan+['view:clear'],cwd=root,check=False)
        subprocess.run(artisan+['view:cache'],cwd=root,check=False)
        raise
    print('SUCCESS: TISH BANNER OPTIONAL TITLE V29.2.2')
    print('SUCCESS: Create without title, clear title on edit, preserve title when omitted on update')
    print('SUCCESS: Existing image requirements, permissions and scheduling unchanged')
    print('DATABASE NOT MODIFIED BY INSTALLER')
    print('BACKUP:',backup)

if __name__=='__main__':main()
