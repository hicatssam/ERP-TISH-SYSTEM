#!/usr/bin/env python3
from pathlib import Path
from datetime import datetime
import shutil,subprocess,sys
v=Path('resources/views/admin/products/raw-material-images-v1.blade.php')
if not v.is_file():sys.exit('Raw image library V1 required')
old=v.read_text()
if 'tishRawCreditsPath' in old:sys.exit('Reference credits already installed')
anchor='<form method="POST" action="{{ route(\'products.raw-images.update\',$m[\'id\']) }}"'
if old.count(anchor)!=1:sys.exit('Image card compatibility guard')
backup=Path('/root/tish-inventory-backups')/('raw-reference-credits-'+datetime.now().strftime('%Y%m%d-%H%M%S'))
backup.mkdir(parents=True);shutil.copy2(v,backup/v.name)
try:
    v.write_text(old.replace(anchor,"@php\n    $tishRawCreditsPath=storage_path('app/private/tish-raw-images/batch-01.json');\n    $tishRawCredits=is_readable($tishRawCreditsPath) ? collect(json_decode(file_get_contents($tishRawCreditsPath),true) ?: [])->keyBy('id') : collect();\n    $tishRawCredit=$tishRawCredits->get($m['id']);\n@endphp\n@if($tishRawCredit && $m['image_path']===$tishRawCredit['path'])\n    <details style=\"font-size:.7rem;line-height:1.55;margin:5px 0\">\n        <summary>صورة مرجعية · المصدر والترخيص</summary>\n        <div>{{ $tishRawCredit['title'] }} — {{ $tishRawCredit['author'] }}</div>\n        <a target=\"_blank\" rel=\"noopener noreferrer\" href=\"{{ $tishRawCredit['source'] }}\">Wikimedia Commons</a>\n        @if(str_starts_with($tishRawCredit['license_url'],'https://') || str_starts_with($tishRawCredit['license_url'],'http://'))\n            · <a target=\"_blank\" rel=\"noopener noreferrer\" href=\"{{ $tishRawCredit['license_url'] }}\">{{ $tishRawCredit['license'] }}</a>\n        @else\n            · {{ $tishRawCredit['license'] }}\n        @endif\n        <div>تم تغيير الحجم والترميز إلى WebP؛ ليست صورة عبوة المورد.</div>\n    </details>\n@endif\n"+'\n                '+anchor,1))
    for cmd in ['view:clear','view:cache']:subprocess.run(['sudo','-u','user','php','artisan',cmd],check=True)
    compiled=[p for p in Path('storage/framework/views').glob('*.php') if str(v.resolve()) in p.read_text(errors='ignore')]
    if not compiled:raise RuntimeError('Compiled view missing')
    for p in compiled:subprocess.run(['php','-l',str(p)],check=True)
    print('SUCCESS: REFERENCE IMAGE ATTRIBUTION IN LIBRARY')
except Exception:
    shutil.copy2(backup/v.name,v)
    subprocess.run(['sudo','-u','user','php','artisan','view:clear'],check=False)
    raise
