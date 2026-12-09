#!/usr/bin/env python3
from pathlib import Path
from datetime import datetime
import subprocess,shutil,sys
p=Path('resources/views/admin/products/raw-material-images-v1.blade.php')
old=p.read_text()
a="""    $tishRawCreditsPath=storage_path('app/private/tish-raw-images/batch-01.json');
    $tishRawCredits=is_readable($tishRawCreditsPath) ? collect(json_decode(file_get_contents($tishRawCreditsPath),true) ?: [])->keyBy('id') : collect();
    $tishRawCredit=$tishRawCredits->get($m['id']);"""
b="""    $tishRawCredit=null;
    foreach(glob(storage_path('app/private/tish-raw-images/batch-*.json')) ?: [] as $tishRawCreditsPath){
        if(!is_readable($tishRawCreditsPath)) continue;
        foreach(json_decode(file_get_contents($tishRawCreditsPath),true) ?: [] as $tishCreditEntry){
            if(($tishCreditEntry['id']??null)===$m['id'] && ($tishCreditEntry['path']??null)===$m['image_path']){
                $tishRawCredit=$tishCreditEntry;
                break 2;
            }
        }
    }"""
if b in old:print('Multi-batch credits already installed');sys.exit(0)
if old.count(a)!=1:sys.exit('Credits compatibility guard')
backup=Path('/root/tish-inventory-backups')/('raw-credits-multi-'+datetime.now().strftime('%Y%m%d-%H%M%S'))
backup.mkdir(parents=True);shutil.copy2(p,backup/p.name)
try:
    p.write_text(old.replace(a,b,1))
    for cmd in ['view:clear','view:cache']:subprocess.run(['sudo','-u','user','php','artisan',cmd],check=True)
    compiled=[f for f in Path('storage/framework/views').glob('*.php') if str(p.resolve()) in f.read_text(errors='ignore')]
    if not compiled:raise RuntimeError('Compiled view missing')
    for f in compiled:subprocess.run(['php','-l',str(f)],check=True)
except Exception:
    shutil.copy2(backup/p.name,p)
    subprocess.run(['sudo','-u','user','php','artisan','view:clear'],check=False)
    raise
print('SUCCESS: MULTI-BATCH PHOTO CREDITS')
