<?php
// TISH raw reference image quality review 01; prepare first, then explicitly apply.
if(PHP_SAPI!=='cli')exit(1);
require getcwd().'/vendor/autoload.php';
$app=require getcwd().'/bootstrap/app.php';
$app->make(\Illuminate\Contracts\Console\Kernel::class)->bootstrap();
use App\Models\Product;
use App\Http\Controllers\Admin\TishRawMaterialImageController as Library;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Str;

$spec=json_decode('[[84,"خبز ميني برجر","Burger bun.jpg","missing"],[110,"توابل وملح","Salt, Sugar, Chili Powder and Tumeric.jpg","missing"],[119,"كولا زيرو خام للمشروب","Coca Cola Zero bottle.png","missing"],[127,"بيوريه مانجو","Alphonso mango pulp (2026).jpg","missing"],[212,"قطعة برجر مجهزة 90 غرام","Five raw beef patties.jpg","missing"],[213,"قطعة برجر مجهزة 140 غرام","Five raw beef patties.jpg","missing"],[222,"كريمة طبخ","Milk heavy cream.jpg","missing"],[95,"تركي مدخن","Smoked Turkey meat 01.jpg","repair"],[101,"صوص برجر","Frysauce.JPG","repair"],[109,"زيت قلي","2022-05-30 21 06 43 A bottle of Wesson vegetable oil in the Mountainville section of Ewing Township, Mercer County, New Jersey.jpg","repair"],[113,"رقائق ناتشوز","Tortilla Chips.jpg","repair"],[140,"زعتر","Zatar.jpg","repair"],[144,"بسطرمة للفطور","Pastrami.jpg","repair"],[149,"تونا","Tuna can (2).jpg","repair"],[195,"حلقات بصل - مادة خام","Onion Rings.JPG","repair"],[182,"صوص سماش","Frysauce.JPG","repair"],[267,"عصير ليمون","عصير ليمون.jpg","repair"],[277,"صويا صوص","Bowl of soy sauce, the sequel.jpg","repair"],[285,"صوص تيش - إنتاج داخلي","Frysauce.JPG","repair"],[288,"لايت مايو - إنتاج داخلي","Mayonnaise in the bowl.jpg","repair"],[290,"فلفل أحمر مطحون","Redchilipepperpowder.JPG","repair"]]',true,512,JSON_THROW_ON_ERROR);
$mode=$argv[1]??'--prepare';
if(!in_array($mode,['--prepare','--apply'],true))throw new RuntimeException('Use --prepare or --apply');
$dir=storage_path('app/private/tish-raw-images');
if(!is_dir($dir)&&!mkdir($dir,0700,true))throw new RuntimeException('Cannot create private stage');
$manifest=$dir.'/batch-quality-01.json';
$lock=fopen($dir.'/batch-quality-01.lock','c');
if(!$lock||!flock($lock,LOCK_EX|LOCK_NB))throw new RuntimeException('Another batch process is running');
$disk=Storage::disk('public');
$oldManifest=$dir.'/batch-all-remaining.json';
$oldEntries=is_readable($oldManifest)?collect(json_decode(file_get_contents($oldManifest),true,512,JSON_THROW_ON_ERROR))->keyBy('id'):collect();
function eligible($p,array $row,$oldEntries): bool {
    if(!verifyMaterial($p,$row))return false;
    if($row[3]==='missing')return trim((string)$p->image)==='';
    $old=$oldEntries->get((int)$p->id);
    return $old&&$p->image===($old['path']??null)&&str_starts_with((string)$p->image,'products/raw-materials/reference-all-'.(int)$p->id.'-');
}
function verifyMaterial($p,array $row): bool {
    return $p && $p->is_raw_material && trim((string)($p->name_ar?:$p->name))===$row[1];
}
function webp(string $data): string {
    $info=@getimagesizefromstring($data);
    if(!$info||$info[0]<1||$info[1]<1||$info[0]>6000||$info[1]>6000||$info[0]*$info[1]>18000000||!in_array($info[2],[IMAGETYPE_JPEG,IMAGETYPE_PNG,IMAGETYPE_WEBP],true))throw new RuntimeException('Unexpected image type or dimensions');
    $src=@imagecreatefromstring($data);
    if(!$src)throw new RuntimeException('Image decode failed');
    $w=imagesx($src);$h=imagesy($src);$s=min(1,640/max($w,$h));
    $out=imagecreatetruecolor(max(1,(int)round($w*$s)),max(1,(int)round($h*$s)));
    imagealphablending($out,false);imagesavealpha($out,true);
    imagefill($out,0,0,imagecolorallocatealpha($out,255,255,255,127));
    imagecopyresampled($out,$src,0,0,0,0,imagesx($out),imagesy($out),$w,$h);
    ob_start();
    try{$ok=imagewebp($out,null,86);$bytes=ob_get_contents();}
    finally{ob_end_clean();imagedestroy($src);imagedestroy($out);}
    if(!$ok||!is_string($bytes)||strlen($bytes)<20)throw new RuntimeException('WebP encode failed');
    return $bytes;
}
function clean($s): string {return trim(html_entity_decode(strip_tags((string)$s),ENT_QUOTES|ENT_HTML5,'UTF-8'));}
function trustedUpload($value): ?string {
    if(!is_string($value))return null;
    $url=trim(html_entity_decode($value,ENT_QUOTES|ENT_HTML5,'UTF-8'));
    if(str_starts_with($url,'//'))$url='https:'.$url;
    elseif(preg_match('#^http://upload\.wikimedia\.org/#i',$url))$url='https://'.substr($url,7);
    $parts=parse_url($url);
    if(!$parts||strtolower($parts['scheme']??'')!=='https'||strtolower($parts['host']??'')!=='upload.wikimedia.org'
        ||isset($parts['user'])||isset($parts['pass'])||isset($parts['port'])
        ||!str_starts_with($parts['path']??'','/wikipedia/commons/'))return null;
    return $url;
}
if($mode==='--prepare'){
    if(is_file($manifest))throw new RuntimeException('Batch already staged; use --apply after review. No files overwritten.');
    $titles=implode('|',array_unique(array_map(fn($r)=>'File:'.$r[2],$spec)));
    $response=Http::withHeaders(['User-Agent'=>'TISH-RawMaterialCatalog/1.0 (https://letstish.com; reference image attribution)'])
        ->timeout(25)->get('https://commons.wikimedia.org/w/api.php',[
            'action'=>'query','titles'=>$titles,'prop'=>'imageinfo','iiprop'=>'url|size|extmetadata',
            'iiurlwidth'=>330,'format'=>'json','formatversion'=>2,'redirects'=>1,
        ])->throw()->json();
    $pages=$response['query']['pages']??[];
    $normalize=fn($s)=>str_replace('_',' ',mb_strtolower($s));
    $lookup=[];foreach($pages as $page)$lookup[$normalize($page['title']??'')]=$page;
    foreach(array_reverse($response['query']['redirects']??[]) as $redirect){
        if(isset($lookup[$normalize($redirect['to'])]))$lookup[$normalize($redirect['from'])]=$lookup[$normalize($redirect['to'])];
    }
    foreach(array_reverse($response['query']['normalized']??[]) as $alias){
        if(isset($lookup[$normalize($alias['to'])]))$lookup[$normalize($alias['from'])]=$lookup[$normalize($alias['to'])];
    }
    $entries=[];$paths=[];
    try{
        foreach($spec as $row){
            [$id,$name,$title]=$row;
            $p=Library::recipeMaterials()->find($id);
            if(!verifyMaterial($p,$row)){echo "SKIP #$id NAME OR RAW MATERIAL MISMATCH\n";continue;}
            if(!eligible($p,$row,$oldEntries)){echo "SKIP #$id ALREADY FIXED OR MANUAL IMAGE\n";continue;}
            try{
                $page=$lookup[$normalize('File:'.$title)]??null;
                $info=$page['imageinfo'][0]??[];
                $meta=$info['extmetadata']??[];
                $license=clean($meta['LicenseShortName']['value']??'');
                $author=clean($meta['Artist']['value']??'');
                $licenseUrl=$meta['LicenseUrl']['value']??'';
                $canonical=$page['title']??'';
                if(!is_string($canonical)||!str_starts_with($canonical,'File:')||empty($info))throw new RuntimeException('File not found in Commons metadata');
                // Generate the attribution link from the verified canonical Commons title.
                $src='https://commons.wikimedia.org/wiki/File:'.rawurlencode(str_replace(' ','_',substr($canonical,5)));
                $urls=array_values(array_unique(array_filter([trustedUpload($info['thumburl']??null),trustedUpload($info['url']??null)])));
                if(!preg_match('/^(CC0(?: 1\.0)?|Public domain|CC BY(?:-SA)? (?:2\.0|2\.5|3\.0|4\.0))$/i',$license))throw new RuntimeException('License not on verified allowlist: '.$license);
                if(stripos($license,'CC BY')===0 && (!$author||!preg_match('#^https?://creativecommons\.org/licenses/#i',$licenseUrl)))throw new RuntimeException('Attribution metadata incomplete');
                if(!$urls)throw new RuntimeException('No trusted download URL: thumb='.json_encode($info['thumburl']??null,JSON_UNESCAPED_SLASHES).' original='.json_encode($info['url']??null,JSON_UNESCAPED_SLASHES));
                $bytes=null;$lastError='No suitable image';
                foreach($urls as $url){
                    try {
                        // Avoid fetching an oversized original as fallback.
                        if($url===trustedUpload($info['url']??null) && (max((int)($info['width']??0),(int)($info['height']??0))>6000 || (int)($info['width']??0)*(int)($info['height']??0)>18000000 || (int)($info['size']??0)>6*1024*1024))throw new RuntimeException('Original dimensions too large');
                        $res=Http::withHeaders(['User-Agent'=>'TISH-RawMaterialCatalog/1.1 (https://letstish.com)'])->timeout(20)->withOptions(['allow_redirects'=>false])->get($url);
                        if(!$res->successful())throw new RuntimeException('Image HTTP '.$res->status());
                        $data=$res->body();
                        if(strlen($data)>6*1024*1024)throw new RuntimeException('Image too large');
                        $bytes=webp($data);break;
                    }catch(\Throwable $e){$lastError.=' | '.$e->getMessage();}
                }
                if($bytes===null)throw new RuntimeException($lastError);
                $path='products/raw-materials/reference-quality01-'.$id.'-'.Str::uuid().'.webp';
                if(!$disk->put($path,$bytes))throw new RuntimeException('Cannot stage image');
                $paths[]=$path;
                $entry=['id'=>$id,'name'=>$name,'title'=>substr($canonical,5),'path'=>$path,'sha256'=>hash('sha256',$bytes),'author'=>$author?:'See source','license'=>$license,'license_url'=>$licenseUrl,'source'=>$src,'old_image'=>$p->image,'modified'=>'Representative ingredient image, resized and encoded as WebP; not an exact supplier, portion weight or house sauce photograph'];
                $entries[]=$entry;
                $preview=\App\Support\PublicImageUrl::url($path);
                if(!$preview)throw new RuntimeException('Stored image URL unavailable');
                echo 'PREVIEW #'.$id.' '.$name.' '.(str_starts_with($preview,'/')?'https://letstish.com'.$preview:$preview).' | '.$license.' | '.$author.PHP_EOL;
            }catch(\Throwable $e){echo "SKIP #$id ".$e->getMessage().PHP_EOL;}
        }
        if(!$entries)throw new RuntimeException('No images successfully staged');
        if(file_put_contents($manifest,json_encode($entries,JSON_UNESCAPED_UNICODE|JSON_UNESCAPED_SLASHES|JSON_PRETTY_PRINT|JSON_THROW_ON_ERROR),LOCK_EX)===false)throw new RuntimeException('Cannot save stage manifest');
        chmod($manifest,0600);
    }catch(\Throwable $e){foreach($paths as $path)$disk->delete($path);throw $e;}
    echo 'STAGED='.count($entries).' / '.count($spec).' ; NO PRODUCT CHANGES'.PHP_EOL;
    echo 'Review the PREVIEW links, then run --apply to attach the staged references.'.PHP_EOL;
    exit(0);
}
if(!is_file($manifest))throw new RuntimeException('Run --prepare first');
$entries=json_decode(file_get_contents($manifest),true,512,JSON_THROW_ON_ERROR);
$byId=array_column($spec,null,0);
$approved=isset($argv[2])?array_map('intval',explode(',',$argv[2])):null;
if($approved!==null)$entries=array_values(array_filter($entries,fn($e)=>in_array((int)$e['id'],$approved,true)));
if(!$entries)throw new RuntimeException('No approved entries');
$applied=[];$changes=[];
$audit=$dir.'/quality-rollback-'.now()->format('Ymd-His').'-'.bin2hex(random_bytes(3)).'.json';
DB::transaction(function()use($entries,$byId,$disk,$oldEntries,$audit,&$applied,&$changes){
    $products=Library::recipeMaterials()->whereIn('id',array_column($entries,'id'))->orderBy('id')->lockForUpdate()->get()->keyBy('id');
    foreach($entries as $e){
        $id=$e['id'];$p=$products->get($id);
        if(!isset($byId[$id])||!verifyMaterial($p,$byId[$id]))throw new RuntimeException('Material changed #'.$id);
        if(!eligible($p,$byId[$id],$oldEntries)||$p->image!==($e['old_image']??null)){echo 'SKIP #'.$id.' IMAGE CHANGED OR MANUAL'.PHP_EOL;continue;}
        if(!$disk->exists($e['path'])||!hash_equals($e['sha256'],hash('sha256',$disk->get($e['path']))))throw new RuntimeException('Staged image missing or modified #'.$id);
        $changes[]=['id'=>$id,'name'=>$p->name_ar?:$p->name,'old'=>$p->image,'new'=>$e['path']];
        $p->update(['image'=>$e['path']]);
        $applied[]=$id;
    }
    if(file_put_contents($audit,json_encode($changes,JSON_UNESCAPED_UNICODE|JSON_PRETTY_PRINT|JSON_THROW_ON_ERROR),LOCK_EX)===false)throw new RuntimeException('Rollback mapping save failed');
    chmod($audit,0600);
});
foreach($applied as $id)echo 'LINKED #'.$id.PHP_EOL;
echo 'SUCCESS: RAW MATERIAL REFERENCES QUALITY REVIEW 01; LINKED='.count($applied).PHP_EOL;
echo 'Only products.image and updated_at changed. Attribution: '.$manifest.PHP_EOL;
echo 'ROLLBACK_MAPPING='.$audit.PHP_EOL;
$rows=Library::catalog();
echo 'PRESENT='.$rows->filter(fn($x)=>!empty($x['image']))->count().' TOTAL='.$rows->count().PHP_EOL;
foreach($rows as $row)if(empty($row['image']))echo 'MISSING #'.$row['id'].' '.$row['name'].PHP_EOL;
echo 'REVIEW OTHER IMPORTED PHOTOS: #104 #105 #106 #118 #121 #122 #123 #129 #136 #146 #184 #192 #266 #268 #278 #289; no verified exact replacement in this batch.'.PHP_EOL;
