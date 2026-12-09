#!/usr/bin/env python3
from pathlib import Path
from datetime import datetime
import shutil,subprocess,sys
c=Path('app/Http/Controllers/Admin/TishRawMaterialImageController.php')
v=Path('resources/views/admin/products/raw-material-images-v1.blade.php')
files=[c,v]
if not all(p.is_file() for p in files):sys.exit('Raw material library V1 required')
old={p:p.read_text() for p in files}
if 'TISH-RECIPE-RAW-SCOPE-V2' in old[c]:sys.exit('Recipe material scope already installed; no changes')
def once(s,a,b):
    if s.count(a)!=1:sys.exit('Compatibility guard: '+a[:100])
    return s.replace(a,b,1)
s=old[c]
s=once(s,'    public static function catalog()',"    // TISH-RECIPE-RAW-SCOPE-V2: current recipes, including drafts, not archived history.\n    public static function recipeMaterials()\n    {\n        return Product::query()->where('is_raw_material',true)\n            ->whereHas('recipeIngredientUsages.recipe',function($q){\n                $q->where(function($q){\n                    $q->where('status','draft')\n                      ->orWhere(fn($q)=>$q->where('status','approved')->where('is_active',true));\n                });\n            });\n    }\n\n"+'    public static function catalog()')
s=once(s,"$products=Product::query()->where('is_raw_material',true)\n            ->with('category')","$products=self::recipeMaterials()\n            ->with('category')")
s=once(s,"$products=Product::query()->whereIn('id',array_keys($paths))->where('is_raw_material',true)","$products=self::recipeMaterials()->whereIn('id',array_keys($paths))")
s=once(s,"'id'=>(int)$p->id,'name'=>$p->name_ar ?: $p->name,'en'=>$p->name,'sku'=>$p->sku,","'id'=>(int)$p->id,'name'=>$p->name_ar ?: $p->name,'en'=>$p->name,'sku'=>$p->sku,'barcode'=>$p->barcode,")
s=once(s,"'usage'=>array_keys($used),'actual'=>(bool)$p->is_active||!empty($used),","'usage'=>array_values(array_unique(array_merge(['recipe'],array_keys($used)))),'actual'=>true,")
b=old[v]
b=once(b,'صور الكتالوج الفعلي، بما فيه المواد المستخدمة في المخزون والوصفات والإضافات.','المواد الخام المستخدمة في الوصفات المعتمدة النشطة والمسودات الحالية فقط. لا تشمل الوصفات المؤرشفة.')
b=once(b,'المواد الخام المسجلة','مواد الوصفات')
b=once(b,'نشطة أو مرتبطة بسجلات','ضمن الوصفات الحالية')
b=once(b,"<h3>{{ $m['name'] }}</h3>","<h3>{{ $m['name'] }}</h3>\n                <div style=\"font-size:.78rem;margin:5px 0;direction:ltr;text-align:right;font-variant-numeric:tabular-nums\">{{ $m['barcode'] ?: '—' }} <small style=\"direction:rtl;display:inline-block\">باركود</small></div>")
b=once(b,"$m['id'].' '.$m['sku']","$m['id'].' '.$m['sku'].' '.$m['barcode']")
backup=Path('/root/tish-inventory-backups')/('recipe-raw-images-ean13-v2-'+datetime.now().strftime('%Y%m%d-%H%M%S'))
backup.mkdir(parents=True)
for p in files:shutil.copy2(p,backup/p.name)
try:
    c.write_text(s);v.write_text(b)
    subprocess.run(['php','-l',str(c)],check=True)
    for cmd in ['view:clear','view:cache']:subprocess.run(['sudo','-u','user','php','artisan',cmd],check=True)
    compiled=[p for p in Path('storage/framework/views').glob('*.php') if str(v.resolve()) in p.read_text(errors='ignore')]
    if not compiled:raise RuntimeError('Compiled recipe material view missing')
    for p in compiled:subprocess.run(['php','-l',str(p)],check=True)
    # Keep live code and changes separate. All barcode/image writes are one transaction.
    subprocess.run(['sudo','-u','user','php','-r',"require getcwd().'/vendor/autoload.php';\n$app=require getcwd().'/bootstrap/app.php';\n$app->make(\\Illuminate\\Contracts\\Console\\Kernel::class)->bootstrap();\nuse App\\Http\\Controllers\\Admin\\TishRawMaterialImageController as Library;\nuse App\\Services\\ProductCodeService;\nuse Illuminate\\Support\\Facades\\DB;\nuse Illuminate\\Support\\Facades\\Storage;\nuse App\\Support\\PublicImageUrl;\n$codes=$app->make(ProductCodeService::class);\n$rows=Library::catalog();\nif($rows->isEmpty())throw new RuntimeException('No materials in current recipe scope');\n$stagePath=storage_path('app/private/tish-raw-images/batch-01.json');\n$staged=is_readable($stagePath)?json_decode(file_get_contents($stagePath),true,512,JSON_THROW_ON_ERROR):[];\n$staged=collect($staged)->keyBy('id');\n$disk=Storage::disk('public');\n$dir=storage_path('app/private/tish-raw-images');\nif(!is_dir($dir)&&!mkdir($dir,0700,true))throw new RuntimeException('Cannot create audit directory');\n$stamp=now()->format('Ymd-His').'-'.bin2hex(random_bytes(3));\n$audit=$dir.'/recipe-materials-'.$stamp.'.json';\n$changed=[];$needsReview=[];\nDB::transaction(function()use($codes,$staged,$disk,$audit,&$changed,&$needsReview){\n    $products=Library::recipeMaterials()->orderBy('id')->lockForUpdate()->get();\n    if($products->isEmpty())throw new RuntimeException('Scope changed or no ingredients');\n    foreach($products as $p){\n        $before=['barcode'=>$p->barcode,'image'=>$p->image];\n        $updates=[];\n        if(trim((string)$p->barcode)===''){\n            $barcode=$codes->generateEan13();\n            if(!$codes->isValidEan13($barcode)||!$codes->barcodeAvailable($barcode))throw new RuntimeException('Invalid generated EAN13');\n            $updates['barcode']=$barcode;\n        }elseif(!$codes->isValidEan13((string)$p->barcode)||!$codes->barcodeAvailable((string)$p->barcode,(int)$p->id)){\n            $needsReview[]=['id'=>$p->id,'name'=>$p->name_ar?:$p->name,'barcode'=>$p->barcode,'reason'=>'existing invalid or duplicate: preserved'];\n        }\n        // Only attach the six previously staged, license-checked reference photos if\n        // they still match a material in the recipe scope and the image is still empty.\n        $e=$staged->get((int)$p->id);\n        if($e&&trim((string)$p->image)===''){\n            if(($p->name_ar?:$p->name)!==($e['name']??null))throw new RuntimeException('Staged material identity changed #'.$p->id);\n            $path=(string)($e['path']??'');\n            if(!preg_match('#^products/raw-materials/reference-b01-'.(int)$p->id.'-[a-f0-9-]+\\.webp$#D',$path)\n                ||!$disk->exists($path)\n                ||!hash_equals((string)($e['sha256']??''),hash('sha256',$disk->get($path)))\n                ||!PublicImageUrl::url($path)\n                ||!preg_match('/^(CC0(?: 1\\.0)?|Public domain|CC BY(?:-SA)? (?:2\\.0|2\\.5|3\\.0|4\\.0))$/i',(string)($e['license']??'')))throw new RuntimeException('Staged image validation failed #'.$p->id);\n            $updates['image']=$path;\n        }\n        if(!$updates)continue;\n        $p->update($updates);\n        $changed[]=['id'=>$p->id,'name'=>$p->name_ar?:$p->name,'before'=>$before,'after'=>['barcode'=>$p->barcode,'image'=>$p->image]];\n    }\n    if(file_put_contents($audit,json_encode(['scope'=>'active approved + draft, nondeleted recipes','changes'=>$changed,'barcode_review'=>$needsReview],JSON_UNESCAPED_UNICODE|JSON_UNESCAPED_SLASHES|JSON_PRETTY_PRINT|JSON_THROW_ON_ERROR),LOCK_EX)===false)throw new RuntimeException('Cannot save rollback audit');\n    chmod($audit,0600);\n});\n$rows=Library::catalog();\necho 'RECIPE MATERIALS AUDIT'.PHP_EOL;\nforeach($rows as $x)echo json_encode(['id'=>$x['id'],'name'=>$x['name'],'en'=>$x['en'],'barcode'=>$x['barcode'],'image_status'=>$x['image']?'present':($x['image_path']?'broken':'missing')],JSON_UNESCAPED_UNICODE|JSON_UNESCAPED_SLASHES).PHP_EOL;\necho 'TOTAL='.$rows->count().' PRESENT_IMAGES='.$rows->filter(fn($x)=>!empty($x['image']))->count().' BARCODES_PRESENT='.$rows->filter(fn($x)=>trim((string)$x['barcode'])!=='')->count().PHP_EOL;\necho 'NEW_BARCODES='.count(array_filter($changed,fn($c)=>$c['before']['barcode']!==$c['after']['barcode'])).' NEW_IMAGES='.count(array_filter($changed,fn($c)=>$c['before']['image']!==$c['after']['image'])).PHP_EOL;\nforeach($needsReview as $x)echo 'BARCODE_REVIEW '.json_encode($x,JSON_UNESCAPED_UNICODE).PHP_EOL;\necho 'AUDIT='.$audit.PHP_EOL;\necho 'SUCCESS: RECIPE RAW MATERIAL IMAGES AND EAN13 V2'.PHP_EOL;\n"],check=True)
except Exception:
    for p in files:shutil.copy2(backup/p.name,p)
    subprocess.run(['sudo','-u','user','php','artisan','view:clear'],check=False)
    raise
print('CODE BACKUP:',backup)
print('NO QUANTITY, COST, PRICE, RECIPE OR PRODUCT ACTIVATION CHANGES')
