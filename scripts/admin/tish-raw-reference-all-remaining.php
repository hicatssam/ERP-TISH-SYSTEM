<?php
// TISH raw reference image all remaining; prepare first, then explicitly apply.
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


$spec=json_decode('[[181,"أصابع جبنة","mozzarella cheese sticks","mozzarella sticks|cheese sticks"],[142,"أفوكادو","avocado fruit cut","avocado"],[273,"أوريغانو","dried oregano herb","oregano"],[268,"بابريكا مدخنة","smoked paprika powder","paprika|pimenton"],[124,"برتقال","orange fruit cut","orange|citrus"],[144,"بسطرمة للفطور","sliced pastrami cured meat","pastrami|pastirma|basturma"],[98,"بصل","yellow onion bulb","onion|allium cepa"],[271,"بصل بودرة","onion powder spice","onion powder"],[184,"بصل مكرمل","caramelized onions","caramelized onion|caramelised onion|fried onion"],[107,"بطاطا","raw potato tubers","potato"],[112,"بقسماط","bread crumbs ingredient","breadcrumb|bread crumb|panko"],[93,"بلو تشيز","blue cheese wedge","blue cheese|roquefort|gorgonzola|queso azul"],[143,"بيض","raw chicken eggs","egg"],[127,"بيوريه مانجو","mango puree","mango puree|mango purée|mango pulp"],[95,"تركي مدخن","smoked turkey slices","smoked turkey|turkey breast"],[110,"توابل وملح","mixed spices salt seasoning","spice|seasoning"],[149,"تونا","canned tuna flakes","tuna"],[272,"ثوم بودرة","garlic powder","garlic powder"],[266,"ثوم مهروس","crushed garlic paste","garlic paste|crushed garlic|minced garlic"],[148,"جبنة بلدية فلسطينية","akkawi white cheese","akkawi|akawi|nabulsi cheese"],[216,"جبنة رومي فلمنك","flemish cheese block","flemish cheese|flamengo cheese"],[91,"جبنة شيدر","cheddar cheese block","cheddar"],[94,"جبنة موزاريلا","mozzarella cheese","mozzarella"],[150,"جرجير","arugula rocket leaves","arugula|rocket salad|eruca"],[195,"حلقات بصل - مادة خام","breaded frozen onion rings","onion ring"],[130,"حليب","milk glass jug","milk"],[289,"حمص","chickpeas dry beans","chickpea|garbanzo"],[138,"خبز باغيت","baguette bread","baguette"],[136,"خبز توست","sliced white sandwich bread","sliced bread|white bread|toast bread"],[137,"خبز رول / تورتيلا","flour tortilla flatbread","tortilla"],[84,"خبز ميني برجر","slider buns mini burger buns","slider bun|mini burger|mini hamburger"],[192,"خل","vinegar glass bottle","vinegar"],[151,"خيار","cucumber sliced","cucumber"],[113,"رقائق ناتشوز","tortilla chips nachos plain","tortilla chip|nacho"],[187,"زبدة","butter block","butter"],[140,"زعتر","zaatar spice mix","za\'atar|zaatar|za\'atar|zatar|za’atar"],[141,"زيت زيتون","olive oil bottle","olive oil"],[109,"زيت قلي","vegetable cooking oil","vegetable oil|cooking oil|sunflower oil"],[186,"سكر","granulated white sugar","sugar"],[104,"صوص بافلو","buffalo wing sauce bowl","buffalo sauce|buffalo wing sauce"],[101,"صوص برجر","burger sauce bowl","burger sauce|hamburger sauce|fry sauce"],[106,"صوص ترافل","truffle sauce","truffle sauce|truffle cream"],[285,"صوص تيش - إنتاج داخلي","burger sauce bowl","burger sauce|hamburger sauce|fry sauce"],[117,"صوص ثوم","garlic sauce toum","garlic sauce|toum"],[278,"صوص ديناميت - إنتاج داخلي","spicy mayonnaise sauce","spicy mayo|spicy mayonnaise"],[103,"صوص رانش","ranch dressing","ranch dressing|ranch sauce"],[182,"صوص سماش","burger sauce bowl","burger sauce|hamburger sauce|fry sauce"],[231,"صوص سويت تشيلي","sweet chili sauce","sweet chili sauce|sweet chilli sauce"],[146,"صوص كريمي للفطور","cream sauce bowl","cream sauce|creamy sauce"],[279,"صوص كوبن - إنتاج داخلي","cuban sandwich sauce","cuban sauce|cuban sandwich sauce"],[105,"صوص هاني مسترد","honey mustard sauce","honey mustard"],[230,"صوص هوت تشيلي","hot chili sauce","hot sauce|chili sauce|chilli sauce"],[277,"صويا صوص","soy sauce bowl","soy sauce"],[111,"طحين تغليف","wheat flour bowl","wheat flour|flour"],[265,"عسل","honey jar spoon","honey"],[267,"عصير ليمون","lemon juice glass","lemon juice"],[276,"فانيلا بودرة","vanilla powder spice","vanilla powder"],[128,"فراولة","strawberry fruit","strawberr"],[90,"فطر طازج","button mushrooms raw","button mushroom|agaricus bisporus|champignon"],[269,"فلفل أبيض","white pepper powder","white pepper"],[290,"فلفل أحمر مطحون","ground red chili pepper powder","chili powder|chilli powder|ground red pepper"],[270,"فلفل أسود","black pepper ground","black pepper"],[213,"قطعة برجر مجهزة 140 غرام","raw beef hamburger patty","raw hamburger patt|raw beef patt|uncooked hamburger|raw burger"],[212,"قطعة برجر مجهزة 90 غرام","raw beef hamburger patty","raw hamburger patt|raw beef patt|uncooked hamburger|raw burger"],[222,"كريمة طبخ","cooking cream liquid","cooking cream|cream in|cream jug"],[118,"كولا خام للمشروب","cola drink glass","cola"],[119,"كولا زيرو خام للمشروب","zero sugar cola","zero sugar cola|coca-cola zero|coke zero"],[288,"لايت مايو - إنتاج داخلي","mayonnaise bowl","mayonnaise|mayonaise"],[275,"لبن رايب","fermented milk laban","laban|fermented milk|buttermilk"],[125,"ليمون","lemon fruit cut","lemon"],[286,"مايونيز بالثوم - إنتاج داخلي","garlic mayonnaise aioli","aioli|garlic mayonnaise"],[99,"مخلل خيار","pickled cucumbers","pickled cucumber|pickle|gherkin"],[129,"مركز شاي خوخ","peach iced tea","peach tea|peach iced tea"],[229,"مستردة","yellow mustard condiment","mustard"],[121,"مشروب برتقال غازي","orange soda drink","orange soda|orange soft drink|fanta orange"],[120,"مشروب ليمون غازي","lemon soda drink","lemon soda|lemon soft drink|lemonade"],[274,"ملح","table salt crystals","salt"],[123,"مياه غازية خام","sparkling water glass","sparkling water|carbonated water|soda water"],[122,"مياه للشرب","drinking water glass","drinking water|glass of water|water glass"],[126,"نعنع","fresh mint leaves","mint|mentha"],[100,"هالبينو","jalapeno peppers","jalapeno|jalapeño"]]',true,512,JSON_THROW_ON_ERROR);
$byId=array_column($spec,null,0);
$mode=$argv[1]??'--prepare';
if(!in_array($mode,['--prepare','--apply'],true))throw new RuntimeException('Use --prepare or --apply');
$dir=storage_path('app/private/tish-raw-images');
if(!is_dir($dir)&&!mkdir($dir,0700,true))throw new RuntimeException('Cannot create private stage');
$manifest=$dir.'/batch-all-remaining.json';
$lock=fopen($dir.'/batch-all-remaining.lock','c');
if(!$lock||!flock($lock,LOCK_EX|LOCK_NB))throw new RuntimeException('Another batch process is running');
$disk=Storage::disk('public');
$entries=is_file($manifest)?json_decode(file_get_contents($manifest),true,512,JSON_THROW_ON_ERROR):[];
$staged=collect($entries)->keyBy('id')->all();

function checkpoint(string $path,array $entries): void {
    $tmp=$path.'.tmp';
    if(file_put_contents($tmp,json_encode(array_values($entries),JSON_UNESCAPED_UNICODE|JSON_UNESCAPED_SLASHES|JSON_PRETTY_PRINT|JSON_THROW_ON_ERROR),LOCK_EX)===false)throw new RuntimeException('Manifest write failed');
    chmod($tmp,0600);
    if(!rename($tmp,$path))throw new RuntimeException('Manifest replace failed');
}
function commons(array $params): array {
    $res=Http::withHeaders(['User-Agent'=>'TISH-RawMaterialCatalog/2.0 (https://letstish.com; licensed reference image curation)'])
        ->timeout(20)->withOptions(['allow_redirects'=>false])->get('https://commons.wikimedia.org/w/api.php',$params+['action'=>'query','format'=>'json','formatversion'=>2,'maxlag'=>5]);
    if($res->status()===429||$res->status()===503)throw new RuntimeException('COMMONS_RATE_LIMIT: HTTP '.$res->status());
    $data=$res->throw()->json();
    if(isset($data['error']))throw new RuntimeException('Commons API: '.($data['error']['code']??'unknown'));
    return $data;
}
function candidate(array $page,array $row): ?array {
    $info=$page['imageinfo'][0]??[];
    $meta=$info['extmetadata']??[];
    $canonical=$page['title']??'';
    if(!str_starts_with($canonical,'File:')||!preg_match('/\.(?:jpe?g|png|webp)$/i',$canonical))return null;
    $title=substr($canonical,5);
    $norm=mb_strtolower(str_replace(['_','-'],' ',$title));
    $terms=explode('|',$row[3]);$matched=false;
    foreach($terms as $term){
        if(str_contains($norm,mb_strtolower($term))){$matched=true;break;}
    }
    if(!$matched||preg_match('/\b(?:logo|diagram|map|flag|icon|label|advertisement|recipe card|menu board)\b/i',$norm))return null;
    $license=clean($meta['LicenseShortName']['value']??'');
    $author=clean($meta['Artist']['value']??'');
    $licenseUrl=(string)($meta['LicenseUrl']['value']??'');
    if(str_starts_with($licenseUrl,'//'))$licenseUrl='https:'.$licenseUrl;
    if(!preg_match('/^(CC0(?: 1\.0)?|Public domain|CC BY(?:-SA)? (?:2\.0|2\.5|3\.0|4\.0))$/i',$license))return null;
    if(stripos($license,'CC BY')===0&&(!$author||!preg_match('#^https?://creativecommons\.org/licenses/#i',$licenseUrl)))return null;
    $urls=array_values(array_unique(array_filter([trustedUpload($info['thumburl']??null),trustedUpload($info['url']??null)])));
    if(!$urls)return null;
    foreach($urls as $url){
        if($url===trustedUpload($info['url']??null)&&(max((int)($info['width']??0),(int)($info['height']??0))>6000||(int)($info['width']??0)*(int)($info['height']??0)>18000000||(int)($info['size']??0)>6*1024*1024))continue;
        try{
            $res=Http::withHeaders(['User-Agent'=>'TISH-RawMaterialCatalog/2.0 (https://letstish.com)'])
                ->timeout(18)->withOptions(['allow_redirects'=>false])->get($url);
            if($res->status()===429||$res->status()===503)throw new RuntimeException('COMMONS_RATE_LIMIT: HTTP '.$res->status());
            if(!$res->successful())continue;
            $data=$res->body();
            if(strlen($data)>6*1024*1024)continue;
            $bytes=webp($data);
            return ['bytes'=>$bytes,'title'=>$title,'author'=>$author?:'See source','license'=>$license,'license_url'=>$licenseUrl,'source'=>'https://commons.wikimedia.org/wiki/File:'.rawurlencode(str_replace(' ','_',$title))];
        }catch(\Throwable $e){
            if(str_starts_with($e->getMessage(),'COMMONS_RATE_LIMIT:'))throw $e;
        }
        usleep(200000);
    }
    return null;
}
if($mode==='--prepare'){
    $missing=Library::recipeMaterials()->orderBy('id')->get()->filter(fn($p)=>trim((string)$p->image)==='');
    echo 'LIVE_MISSING='.count($missing).PHP_EOL;
    $failed=[];$unmapped=[];$done=0;$halt=false;
    // Reuse already staged batch-03 files if a prior prepare ran, but do not overwrite existing images.
    $priorPath=$dir.'/batch-03.json';
    $prior=is_readable($priorPath)?collect(json_decode(file_get_contents($priorPath),true,512,JSON_THROW_ON_ERROR))->keyBy('id'):collect();
    foreach($missing as $p){
        $id=(int)$p->id;$name=trim((string)($p->name_ar?:$p->name));
        if(isset($staged[$id])){
            $e=$staged[$id];
            if(($e['name']??null)===$name&&$disk->exists($e['path'])&&hash_equals($e['sha256'],hash('sha256',$disk->get($e['path'])))){
                echo 'ALREADY_STAGED #'.$id.' '.$name.PHP_EOL;continue;
            }
            unset($staged[$id]);
        }
        if(!isset($byId[$id])||!verifyMaterial($p,$byId[$id])){
            $unmapped[]=$id;echo 'MANUAL_REVIEW #'.$id.' '.$name.' (unknown or unspecified ingredient)'.PHP_EOL;continue;
        }
        $row=$byId[$id];
        $previous=$prior->get($id);
        if($previous&&($previous['name']??null)===$name&&$disk->exists($previous['path'])&&hash_equals($previous['sha256'],hash('sha256',$disk->get($previous['path'])))){
            $staged[$id]=$previous;checkpoint($manifest,$staged);echo 'REUSED_STAGE #'.$id.' '.$name.PHP_EOL;continue;
        }
        try{
            $query=$row[2];
            $data=commons(['generator'=>'search','gsrnamespace'=>6,'gsrsearch'=>$query.' filetype:bitmap','gsrlimit'=>8,'prop'=>'imageinfo','iiprop'=>'url|size|extmetadata','iiurlwidth'=>330]);
            $pages=$data['query']['pages']??[];
            usort($pages,fn($a,$b)=>($a['index']??999)<=>($b['index']??999));
            $photo=null;$attempts=0;
            foreach($pages as $page){
                if(++$attempts>8)break;
                $photo=candidate($page,$row);
                if($photo)break;
            }
            if(!$photo){
                $term=explode('|',$row[3])[0];
                usleep(700000);
                $data=commons(['generator'=>'search','gsrnamespace'=>6,'gsrsearch'=>'intitle:"'.$term.'" filetype:bitmap','gsrlimit'=>8,'prop'=>'imageinfo','iiprop'=>'url|size|extmetadata','iiurlwidth'=>330]);
                $pages=$data['query']['pages']??[];
                usort($pages,fn($a,$b)=>($a['index']??999)<=>($b['index']??999));
                foreach($pages as $page){$photo=candidate($page,$row);if($photo)break;}
            }
            if(!$photo)throw new RuntimeException('No suitable licensed candidate; manual image required');
            $bytes=$photo['bytes'];unset($photo['bytes']);
            $path='products/raw-materials/reference-all-'.$id.'-'.Str::uuid().'.webp';
            if(!$disk->put($path,$bytes))throw new RuntimeException('Cannot stage image');
            $preview=\App\Support\PublicImageUrl::url($path);
            if(!$preview){$disk->delete($path);throw new RuntimeException('Stored preview unavailable');}
            $staged[$id]=['id'=>$id,'name'=>$name,'path'=>$path,'sha256'=>hash('sha256',$bytes),'modified'=>'Representative photo, resized and encoded as WebP; not supplier packaging or actual internal recipe']+$photo;
            checkpoint($manifest,$staged);$done++;
            echo 'PREVIEW #'.$id.' '.$name.' '.(str_starts_with($preview,'/')?'https://letstish.com'.$preview:$preview).' | '.$photo['title'].' | '.$photo['license'].PHP_EOL;
        }catch(\Throwable $e){
            $failed[]=$id;echo 'SKIP #'.$id.' '.$name.' — '.$e->getMessage().PHP_EOL;
            if(str_starts_with($e->getMessage(),'COMMONS_RATE_LIMIT:')){$halt=true;break;}
        }
        usleep(800000);
    }
    $stagedLive=count(array_intersect(array_keys($staged),$missing->pluck('id')->map(fn($x)=>(int)$x)->all()));
    echo 'STAGED='.$stagedLive.' / '.count($missing).' NEW='.$done.' MANUAL_REVIEW='.count($unmapped).' FAILED='.count($failed).PHP_EOL;
    if($halt)echo 'Paused after source rate limit; same --prepare resumes without downloading staged files again.'.PHP_EOL;
    echo 'No product changes. Review candidates before --apply; use --apply [comma-separated IDs] to apply an approved subset or --apply for all staged candidates.'.PHP_EOL;
    exit(0);
}
if(!$staged)throw new RuntimeException('No staged images; run --prepare first');
$approved=isset($argv[2])?array_map('intval',explode(',',$argv[2])):null;
if($approved!==null)$staged=array_intersect_key($staged,array_flip($approved));
$applied=[];$skipped=[];
DB::transaction(function()use($staged,$byId,$disk,&$applied,&$skipped){
    $products=Library::recipeMaterials()->whereIn('id',array_keys($staged))->orderBy('id')->lockForUpdate()->get()->keyBy('id');
    foreach($staged as $id=>$e){
        $p=$products->get($id);
        if(!isset($byId[$id])||!verifyMaterial($p,$byId[$id])||($e['name']??null)!==trim((string)($p->name_ar?:$p->name))){$skipped[]=$id;continue;}
        if(trim((string)$p->image)!==''){$skipped[]=$id;continue;}
        if(!$disk->exists($e['path'])||!hash_equals($e['sha256'],hash('sha256',$disk->get($e['path'])))||!\App\Support\PublicImageUrl::url($e['path']))throw new RuntimeException('Staged image missing or modified #'.$id);
        $p->update(['image'=>$e['path']]);$applied[]=$id;
    }
});
foreach($applied as $id)echo 'LINKED #'.$id.PHP_EOL;
foreach($skipped as $id)echo 'SKIP #'.$id.' no longer eligible or already has image'.PHP_EOL;
$rows=Library::catalog();$present=$rows->filter(fn($x)=>!empty($x['image']))->count();
echo 'SUCCESS: RECIPE MATERIAL PHOTO BATCH ALL; LINKED='.count($applied).' PRESENT='.$present.' TOTAL='.$rows->count().' REMAINING='.($rows->count()-$present).PHP_EOL;
foreach($rows as $x)if(empty($x['image']))echo 'MISSING #'.$x['id'].' '.$x['name'].PHP_EOL;
echo 'NO BARCODE, SKU, QUANTITY, PRICE OR RECIPE CHANGES'.PHP_EOL;
