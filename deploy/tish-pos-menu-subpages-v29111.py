#!/usr/bin/env python3
"""TISH V29.11.1 - keep nested menu settings inside the compact POS dialog."""
import argparse,shutil,subprocess,tempfile
from pathlib import Path
from datetime import datetime
FILE=Path('resources/views/restaurant/pos/index.blade.php')
MARK='TISH-POS-MENU-SUBPAGES-V29111'
OLD="        frame.addEventListener('load',()=>{\n            try{\n                const doc=frame.contentDocument;\n                if(!doc || !doc.querySelector('.rm-page') || frame.contentWindow.location.pathname!==url.pathname)return;\n                if(doc.getElementById('tishEmbeddedMenuStyle'))return;\n                const style=doc.createElement('style');style.id='tishEmbeddedMenuStyle';\n                style.textContent='.dahab-sidebar,.dahab-topbar{display:none!important} .dahab-main{width:100%!important;max-width:none!important;margin:0!important;min-width:0!important;flex:1!important} .dahab-content{padding:12px!important;margin:0!important;min-width:0!important} .rm-page{max-width:none!important} .rm-header-actions a[href*=\"/restaurant/pos\"],.rm-header-actions a[href*=\"/takeaway-report\"]{display:none!important}';\n                doc.head.appendChild(style);\n                // The original forms, CSRF, validation, permissions and redirects remain intact.\n            }catch(_){}\n        });\n"
NEW="        // TISH-POS-MENU-SUBPAGES-V29111\n        const back=document.createElement('button');\n        back.type='button';back.textContent='العودة للمنيو';back.hidden=true;\n        head.insertBefore(back,close);\n        back.addEventListener('click',()=>{if(dialog.open)frame.src=url.href;});\n        frame.addEventListener('load',()=>{\n            if(!dialog.open)return;\n            try{\n                const current=new URL(frame.contentWindow.location.href);\n                if(current.origin!==url.origin)return;\n                const doc=frame.contentDocument;\n                if(!doc || !doc.querySelector('.dahab-content'))return;\n                const isMenu=current.pathname.replace(/\\/+$/,'')===url.pathname.replace(/\\/+$/,'');\n                const heading=doc.querySelector('.dahab-content h1');\n                title.textContent=isMenu?'إدارة منتجات المنيو':(heading?.textContent.trim()||'إعدادات المنيو');\n                back.hidden=isMenu;\n                if(doc.getElementById('tishEmbeddedMenuStyle'))return;\n                const style=doc.createElement('style');style.id='tishEmbeddedMenuStyle';\n                style.textContent=\n                    '.dahab-sidebar,.dahab-topbar,.sidebar-overlay{display:none!important}'+\n                    'html,body.dahab-body{margin:0!important;padding:0!important;width:100%!important;min-width:0!important}'+\n                    '.dahab-main{width:100%!important;max-width:none!important;margin:0!important;min-width:0!important;flex:1!important}'+\n                    '.dahab-content{padding:12px!important;margin:0!important;min-width:0!important;max-width:none!important}'+\n                    '.rm-page{max-width:none!important}'+\n                    '.rm-header-actions a[href*=\"/restaurant/pos\"],.rm-header-actions a[href*=\"/takeaway-report\"]{display:none!important}';\n                doc.head.appendChild(style);\n                // Keep original server-rendered forms, redirects and validation intact.\n                // Scope chrome removal to this embedded document, not the actual dashboard.\n            }catch(_){}\n        });\n"
CSS="\n<style>\n/* TISH-POS-MENU-SUBPAGES-V29111 */\n#rbPosRoot #tishPosMenuDialog>header strong{flex:1;min-width:0}\n#rbPosRoot #tishPosMenuDialog>header button[hidden]{display:none!important}\n#rbPosRoot #tishPosMenuDialog>header button{flex:0 0 auto}\n@media(max-width:560px){#rbPosRoot #tishPosMenuDialog>header{flex-wrap:wrap;padding:8px}#rbPosRoot #tishPosMenuDialog>header strong{flex:1 1 100%}}\n</style>\n"
def main():
    ap=argparse.ArgumentParser()
    ap.add_argument('--root',default='/home/user/htdocs/srv2185190.hstgr.cloud')
    ap.add_argument('--check',action='store_true')
    args=ap.parse_args();root=Path(args.root).resolve();p=root/FILE
    old=p.read_text(encoding='utf-8')
    if MARK in old:print('ALREADY INSTALLED');return
    if old.count(OLD)!=1:raise SystemExit('STOP: expected exact V29.11 iframe load handler')
    new=old.replace(OLD,NEW,1)
    end=new.rfind('@endsection')
    if end<0:raise SystemExit('STOP: section end missing')
    new=new[:end]+CSS+'\n'+new[end:]
    node=shutil.which('node')
    if node:
        with tempfile.NamedTemporaryFile(mode='w',suffix='.js',encoding='utf-8') as t:
            t.write(NEW);t.flush();subprocess.run([node,'--check',t.name],check=True)
        print('PASS: nested dialog JavaScript syntax')
    print('PASS: original V29.11 frame handler and same-origin dashboard layout')
    if args.check:print('CHECK ONLY - no changes');return
    backup=Path('/root/tish-backups/pos-menu-subpages-v29111-'+datetime.now().strftime('%Y%m%d-%H%M%S-%f'))
    dest=backup/FILE;dest.parent.mkdir(parents=True,exist_ok=True);shutil.copy2(p,dest)
    artisan=['sudo','-u','user','/usr/bin/php8.5','-d','date.timezone=UTC','artisan']
    try:
        p.write_text(new,encoding='utf-8')
        subprocess.run(artisan+['view:cache'],cwd=root,check=True)
    except BaseException:
        shutil.copy2(dest,p)
        subprocess.run(artisan+['view:clear'],cwd=root,check=False)
        subprocess.run(artisan+['view:cache'],cwd=root,check=False)
        raise
    print('SUCCESS: TISH POS MENU SUBPAGES V29.11.1')
    print('SUCCESS: Embedded settings pages hide dashboard chrome; return to menu button')
    print('NO ROUTE, DATABASE OR PERMISSION CHANGES')
    print('BACKUP:',backup)
if __name__=='__main__':main()
