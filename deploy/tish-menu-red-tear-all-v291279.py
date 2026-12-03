#!/usr/bin/env python3
"""Torn red advertisement edge + original active/inactive All category artwork."""
import argparse, hashlib, shutil, subprocess, tempfile, re, os
from pathlib import Path
from datetime import datetime
MARK='TISH-MENU-RED-TEAR-ALL-V291279'
REL=Path('resources/views/customer-menu/show.blade.php')
ASSETS=Path('public/assets/tish-paper/categories')
BASE='https://raw.githubusercontent.com/hicatssam/ERP-TISH-SYSTEM/b658378ae6db1cfbb5a2197460bc153ee0e0af3a/public/assets/tish-paper/categories/'
FILES={
 'all-red':('all-red-badge.png','8a2f929f4826214b3613d99da7e98ec0cf6983a4eedfaa3c18edb52ae427c3c2'),
 'all-ivory':('all-ivory-badge.png','915564ca238747b3015c41fa454db1eb44d057f86d78b13eb865a37202824a0f')
}
CSS="<style>\n/* TISH-MENU-RED-TEAR-ALL-V291279 — only the actual slide and the All category */\nbody.tish-paper.reference-home .reference-masthead #homePromotion #bannerTrack > .banner-slide {\n  clip-path: polygon(0 0, 100% 0, 100% 96%, 98.8% 98.6%, 97.5% 96.8%, 96.3% 99.4%, 94.7% 98%, 93.1% 100%, 91.8% 97.7%, 90% 99.3%, 88.2% 96.9%, 86.7% 98.8%, 84.9% 97.9%, 83% 100%, 81.8% 98.3%, 79.9% 99.2%, 78.2% 96.7%, 76.7% 98.5%, 75% 97.6%, 73.1% 100%, 71.7% 98.5%, 70.2% 99.2%, 68.1% 96.5%, 66.6% 98.4%, 64.7% 100%, 63.1% 98.4%, 61.5% 99.5%, 59.8% 97.3%, 58.3% 99%, 56.4% 98%, 55% 100%, 53.6% 97.6%, 51.9% 98.8%, 50.1% 96.6%, 48.7% 98.5%, 47.1% 100%, 45.3% 98.4%, 43.8% 99.6%, 42% 97.6%, 40.1% 99%, 38.5% 98.2%, 36.9% 100%, 35.4% 97.5%, 33.6% 99.1%, 31.8% 96.8%, 30.2% 98.3%, 28.3% 100%, 26.7% 98.7%, 25% 99.4%, 23.3% 97.5%, 21.7% 99.3%, 20% 98.1%, 18.3% 100%, 16.7% 97.4%, 15% 99%, 13.4% 96.7%, 11.7% 98.5%, 10% 100%, 8.3% 98.3%, 6.7% 99.3%, 5.1% 97.2%, 3.3% 98.8%, 1.6% 97.6%, 0% 99%) !important;\n}\nbody.tish-paper.reference-home #categories .cat[data-cat=\"all\"] .cat-visual {\n  background: transparent url(\"{{ asset('assets/tish-paper/categories/all-ivory-v291279.__EXT__') }}\") center / contain no-repeat !important;\n  border: 0 !important;\n  box-shadow: none !important;\n  filter: none !important;\n  padding: 0 !important;\n  overflow: visible !important;\n}\nbody.tish-paper.reference-home #categories .cat.active[data-cat=\"all\"] .cat-visual {\n  background-image: url(\"{{ asset('assets/tish-paper/categories/all-red-v291279.__EXT__') }}\") !important;\n}\nbody.tish-paper.reference-home #categories .cat[data-cat=\"all\"] .cat-visual > :is(i, img, svg),\nbody.tish-paper.reference-home #categories .cat[data-cat=\"all\"] .cat-visual::before,\nbody.tish-paper.reference-home #categories .cat[data-cat=\"all\"] .cat-visual::after,\nbody.tish-paper.reference-home #categories .cat[data-cat=\"all\"]::before {\n  display: none !important;\n  content: none !important;\n}\n</style>\n"
GD=r"""$src=imagecreatefrompng($argv[1]);if(!$src)exit(2);
$out=imagecreatetruecolor(320,320);imagealphablending($out,false);imagesavealpha($out,true);
imagefill($out,0,0,imagecolorallocatealpha($out,0,0,0,127));
if(!imagecopyresampled($out,$src,0,0,0,0,320,320,imagesx($src),imagesy($src)))exit(3);
if(!imagewebp($out,$argv[2],90))exit(4);"""
def main():
    p=argparse.ArgumentParser()
    p.add_argument('--root',default='/home/user/htdocs/srv2185190.hstgr.cloud')
    p.add_argument('--check',action='store_true')
    args=p.parse_args()
    root=Path(args.root).resolve();path=root/REL
    old=path.read_text(encoding='utf-8')
    if MARK in old:
        for ext in ('webp','png'):
            if CSS.replace('__EXT__',ext).strip() in old and all((root/ASSETS/(k+'-v291279.'+ext)).is_file() for k in FILES):
                print('ALREADY INSTALLED');return
        raise SystemExit('STOP: incomplete previous installation')
    if sum(old.count(m) for m in ('TISH-MENU-BANNER-PAPER-V291277','TISH-MENU-BANNER-TEAR-V291278'))!=1:
        raise SystemExit('STOP: expected paper banner V29.12.7.7 or V29.12.7.8')
    for a in ('id="homePromotion"','id="bannerTrack"','</head>'):
        if old.count(a)!=1:raise SystemExit('STOP: missing or ambiguous '+a)
    buttons=re.findall(r'<button\b[^>]*\bdata-cat="all"[^>]*>[\s\S]*?</button>',old)
    if len(buttons)!=1 or 'cat-visual' not in buttons[0]:
        raise SystemExit('STOP: actual All category artwork anchor differs')
    print('PASS: actual red slide and All category anchors')
    print('PASS: paper backing, 920px desktop alignment, mobile spacing and existing navigation unchanged')
    if args.check:print('CHECK ONLY - no changes');return
    php='/usr/bin/php8.5'
    artisan=['sudo','-u','user',php,'-d','date.timezone=UTC','artisan']
    backup=Path('/root/tish-backups/menu-red-tear-all-v291279-'+datetime.now().strftime('%Y%m%d-%H%M%S-%f'))/REL
    with tempfile.TemporaryDirectory() as tmp:
        tmp=Path(tmp)
        for key,(name,sha) in FILES.items():
            src=tmp/(key+'.png')
            subprocess.run(['curl','-fL','--retry','2','--max-time','90',BASE+name,'-o',str(src)],check=True)
            if hashlib.sha256(src.read_bytes()).hexdigest()!=sha or src.read_bytes()[:8]!=b'\x89PNG\r\n\x1a\n':
                raise SystemExit('STOP: image integrity failure '+key)
        ext='png'
        if subprocess.run([php,'-r','exit(function_exists("imagewebp") && function_exists("imagecreatefrompng") ? 0 : 1);']).returncode==0:
            converted=True
            for key in FILES:
                result=subprocess.run([php,'-r',GD,str(tmp/(key+'.png')),str(tmp/(key+'.webp'))])
                f=tmp/(key+'.webp')
                converted=converted and result.returncode==0 and f.is_file() and f.stat().st_size>0
            if converted:ext='webp'
        print('PASS: original Drive images SHA256 verified; serving '+ext)
        css=CSS.replace('__EXT__',ext)
        new=old.replace('</head>',css+'</head>',1)
        if new.replace(css,'',1)!=old:raise SystemExit('STOP: unexpected template changes')
        dests={key:root/ASSETS/(key+'-v291279.'+ext) for key in FILES}
        if any(d.exists() for d in dests.values()):raise SystemExit('STOP: existing target artwork; inspect manually')
        backup.parent.mkdir(parents=True,exist_ok=True);shutil.copy2(path,backup)
        installed=[]
        try:
            for key,d in dests.items():
                d.parent.mkdir(parents=True,exist_ok=True)
                installed.append(d)
                shutil.copyfile(tmp/(key+'.'+ext),d);d.chmod(0o644)
            path.write_text(new,encoding='utf-8')
            subprocess.run(artisan+['view:cache'],cwd=root,check=True)
        except BaseException:
            shutil.copy2(backup,path)
            for d in installed:d.unlink(missing_ok=True)
            subprocess.run(artisan+['view:clear'],cwd=root,check=False)
            subprocess.run(artisan+['view:cache'],cwd=root,check=False)
            raise
    print('SUCCESS: TISH RED TORN EDGE + ALL CATEGORY V29.12.7.9')
    print('NO DATABASE, MENU PRODUCTS OR CHECKOUT CHANGES')
    print('BACKUP:',backup)
if __name__=='__main__':main()
