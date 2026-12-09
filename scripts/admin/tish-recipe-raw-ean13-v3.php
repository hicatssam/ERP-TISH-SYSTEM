<?php
// Convert only current recipe raw material legacy codes. No stock or SKU changes.
if(PHP_SAPI!=='cli')exit(1);
require getcwd().'/vendor/autoload.php';
$app=require getcwd().'/bootstrap/app.php';
$app->make(\Illuminate\Contracts\Console\Kernel::class)->bootstrap();
use App\Http\Controllers\Admin\TishRawMaterialImageController as Library;
use App\Services\ProductCodeService;
use Illuminate\Support\Facades\DB;
$mode=$argv[1]??'--check';
if(!in_array($mode,['--check','--apply'],true))throw new RuntimeException('Use --check or --apply');
$codes=$app->make(ProductCodeService::class);
if(!method_exists(Library::class,'recipeMaterials'))throw new RuntimeException('Recipe raw materials V2 required');
$dir=storage_path('app/private/tish-raw-images');
if(!is_dir($dir)&&!mkdir($dir,0700,true))throw new RuntimeException('Audit directory unavailable');
$lock=fopen($dir.'/recipe-barcode-v3.lock','c');
if(!$lock||!flock($lock,LOCK_EX|LOCK_NB))throw new RuntimeException('Another barcode process is running');
$products=Library::recipeMaterials()->orderBy('id')->get();
if($products->isEmpty())throw new RuntimeException('Empty recipe scope');
$legacy=[];$valid=[];$blockers=[];
foreach($products as $p){
    $b=trim((string)$p->barcode);
    if($codes->isValidEan13($b)){
        if(!$codes->barcodeAvailable($b,(int)$p->id))$blockers[]='Duplicate existing EAN13 #'.$p->id;
        else $valid[]=(int)$p->id;
        continue;
    }
    if(!preg_match('/^(?:BRG-ING-|TISH-RAW-|TISH-SEMI-)[A-Z0-9-]+$/D',$b)){
        $blockers[]='Unexpected existing barcode format #'.$p->id.' '.$b;continue;
    }
    if(!$codes->barcodeAvailable($b,(int)$p->id)){
        $blockers[]='Duplicate legacy barcode #'.$p->id.' '.$b;continue;
    }
    $legacy[(int)$p->id]=['id'=>(int)$p->id,'name'=>$p->name_ar?:$p->name,'sku'=>$p->sku,'old'=>$b];
}
$pattern=$legacy?'/(?<![A-Z0-9-])(?:'.implode('|',array_map(fn($x)=>preg_quote($x['old'],'/'),$legacy)).')(?![A-Z0-9-])/':'';
$references=[];
if($pattern){
    // Read actual deployed source, not stale git files. Historical backup trees excluded.
    foreach(['app','routes','config','resources','database/seeders','public/assets/js'] as $root){
        if(!is_dir($root))continue;
        $it=new RecursiveIteratorIterator(new RecursiveDirectoryIterator($root,FilesystemIterator::SKIP_DOTS));
        foreach($it as $f){
            if(!$f->isFile()||$f->isLink()||!in_array(strtolower($f->getExtension()),['php','js','json','ts','vue'],true))continue;
            if($f->getSize()>16*1024*1024){$blockers[]='Source file too large for compatibility scan: '.$f->getPathname();continue;}
            $data=file_get_contents($f->getPathname());
            if($data===false){$blockers[]='Cannot inspect '.$f->getPathname();continue;}
            // This exact demo seeder predicate refers to the immutable SKU,
            // not the barcode. Keep the seeder and its SKU unchanged.
            if($f->getPathname()==='database/seeders/TishRestaurantOperationsDemoSeeder.php'){
                $skuPredicate="Product::where('sku', 'BRG-ING-BEEF')->where('is_raw_material', true)->exists()";
                if(substr_count($data,$skuPredicate)===1){
                    $data=str_replace($skuPredicate,'/* verified SKU-only predicate */',$data);
                    echo 'PASS: demo seeder BRG-ING-BEEF reference is SKU-only; SKU preserved'.PHP_EOL;
                }
            }
            if(preg_match_all($pattern,$data,$hits)){
                $references[]=['file'=>$f->getPathname(),'codes'=>array_values(array_unique($hits[0]))];
            }
        }
    }
}
foreach($references as $ref)echo 'SOURCE_REFERENCE '.json_encode($ref,JSON_UNESCAPED_SLASHES).PHP_EOL;
foreach($blockers as $b)echo 'BLOCKER '.$b.PHP_EOL;
echo 'RECIPE_RAW_TOTAL='.$products->count().' VALID_EAN13='.count($valid).' LEGACY_TO_CONVERT='.count($legacy).' SOURCE_REFERENCES='.count($references).' BLOCKERS='.count($blockers).PHP_EOL;
if($references||$blockers)throw new RuntimeException('Preflight blocked; no product changes. Review references first.');
if(!$legacy){echo 'SUCCESS: ALL CURRENT RECIPE MATERIALS HAVE UNIQUE EAN13'.PHP_EOL;exit(0);}
if($mode==='--check'){echo 'PASS: source literal scan and barcode uniqueness; no product changes'.PHP_EOL;exit(0);}
$stamp=now()->format('Ymd-His').'-'.bin2hex(random_bytes(3));
$audit=$dir.'/barcode-conversion-'.$stamp.'.json';
$changes=[];
DB::transaction(function()use($legacy,$valid,$codes,$audit,&$changes){
    $current=Library::recipeMaterials()->orderBy('id')->lockForUpdate()->get()->keyBy('id');
    $expected=array_merge(array_keys($legacy),$valid);sort($expected);
    $actual=$current->keys()->map(fn($id)=>(int)$id)->all();sort($actual);
    if($actual!==$expected)throw new RuntimeException('Recipe scope changed since preflight');
    foreach($legacy as $id=>$row){
        $p=$current->get($id);
        if(!$p||$p->barcode!==$row['old']||$p->sku!==$row['sku'])throw new RuntimeException('Material identity changed #'.$id);
        $new=$codes->generateEan13();
        if(!$codes->isValidEan13($new)||!$codes->barcodeAvailable($new))throw new RuntimeException('Generated EAN13 invalid or occupied');
        $p->update(['barcode'=>$new]);
        $changes[]=$row+['new'=>$new];
    }
    foreach($current as $p){
        if(!$codes->isValidEan13((string)$p->barcode)||!$codes->barcodeAvailable((string)$p->barcode,(int)$p->id))throw new RuntimeException('Post-update validation failed #'.$p->id);
    }
    if(file_put_contents($audit,json_encode(['status'=>'prepared_for_commit','scope'=>'active approved and draft recipe materials','changes'=>$changes],JSON_UNESCAPED_UNICODE|JSON_PRETTY_PRINT|JSON_THROW_ON_ERROR),LOCK_EX)===false)throw new RuntimeException('Cannot write rollback audit');
    chmod($audit,0600);
});
foreach($changes as $row)echo 'CONVERTED '.json_encode($row,JSON_UNESCAPED_UNICODE|JSON_UNESCAPED_SLASHES).PHP_EOL;
echo 'SUCCESS: RECIPE RAW EAN13 V3; CONVERTED='.count($changes).PHP_EOL;
echo 'LEGACY_MAPPING='.$audit.PHP_EOL;
echo 'NO SKU, STOCK, RECIPE, IMAGE OR PRICE CHANGES'.PHP_EOL;
