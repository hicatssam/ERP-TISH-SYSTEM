<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\Product;
use App\Support\PublicImageUrl;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Facades\Schema;
use Illuminate\Validation\ValidationException;
use Illuminate\Support\Str;

final class TishRawMaterialImageController extends Controller
{
    public static function authorizeActor($actor): void
    {
        abort_unless($actor && $actor->isAdmin() && $actor->can('products.view') && $actor->can('products.update'),403);
    }

    // The catalog is authoritative. No synthetic products or stock quantities.
    // TISH-RECIPE-RAW-SCOPE-V2: current recipes, including drafts, not archived history.
    public static function recipeMaterials()
    {
        return Product::query()->where('is_raw_material',true)
            ->whereHas('recipeIngredientUsages.recipe',function($q){
                $q->where(function($q){
                    $q->where('status','draft')
                      ->orWhere(fn($q)=>$q->where('status','approved')->where('is_active',true));
                });
            });
    }

    public static function catalog()
    {
        $products=self::recipeMaterials()
            ->with('category')->orderBy('name_ar')->orderBy('name')->orderBy('id')->get();
        $refs=[];
        foreach([
            ['inventories','product_id','inventory'],
            ['recipe_items','ingredient_product_id','recipe'],
            ['modifier_ingredient_adjustments','ingredient_product_id','addon'],
            ['stock_count_items','product_id','count'],
        ] as [$table,$column,$kind]){
            if(!Schema::hasTable($table)||!Schema::hasColumn($table,$column))continue;
            foreach(DB::table($table)->whereNotNull($column)->distinct()->pluck($column) as $id)$refs[(int)$id][$kind]=true;
        }
        return $products->map(function($p)use($refs){
            $used=$refs[(int)$p->id]??[];
            $url=PublicImageUrl::url($p->image);
            return [
                'id'=>(int)$p->id,'name'=>$p->name_ar ?: $p->name,'en'=>$p->name,'sku'=>$p->sku,'barcode'=>$p->barcode,
                'category'=>$p->category?->name_ar ?: $p->category?->name ?: 'غير مصنفة',
                'unit'=>(string)$p->getRawOriginal('unit'),'active'=>(bool)$p->is_active,
                'usage'=>array_values(array_unique(array_merge(['recipe'],array_keys($used)))),'actual'=>true,
                'image'=>$url,'image_path'=>$p->image,
                'snapshot'=>hash('sha256',(string)$p->image),
            ];
        });
    }

    public function index(Request $request)
    {
        self::authorizeActor($request->user());
        $all=self::catalog();
        return view('admin.products.raw-material-images-v1',[
            'materials'=>$all,'total'=>$all->count(),'actual'=>$all->where('actual',true)->count(),
            'complete'=>$all->filter(fn($x)=>!empty($x['image']))->count(),
        ]);
    }

    private static function fail(string $message): never
    {
        throw ValidationException::withMessages(['images'=>$message]);
    }

    private static function upload($file): string
    {
        // Decode and re-encode actual pixels; never trust the filename or serve executable content.
        if(!function_exists('imagecreatefromstring') || !function_exists('imagewebp'))self::fail('مكتبة معالجة الصور GD/WebP غير متاحة.');
        $bytes=file_get_contents($file->getRealPath());
        $info=@getimagesizefromstring($bytes);
        if(!$info || $info[0]<1 || $info[1]<1 || $info[0]>2400 || $info[1]>2400 || !in_array($info[2],[IMAGETYPE_JPEG,IMAGETYPE_PNG,IMAGETYPE_WEBP],true))self::fail('صورة غير صالحة أو أبعادها أكبر من 2400 بكسل.');
        $source=@imagecreatefromstring($bytes);
        if(!$source)self::fail('تعذر قراءة الصورة.');
        $w=imagesx($source);$h=imagesy($source);$scale=min(1,640/max($w,$h));
        $out=imagecreatetruecolor(max(1,(int)round($w*$scale)),max(1,(int)round($h*$scale)));
        if(!$out){imagedestroy($source);self::fail('تعذر تجهيز الصورة.');}
        imagealphablending($out,false);imagesavealpha($out,true);
        $clear=imagecolorallocatealpha($out,255,255,255,127);imagefill($out,0,0,$clear);
        imagecopyresampled($out,$source,0,0,0,0,imagesx($out),imagesy($out),$w,$h);
        ob_start();
        try{$ok=imagewebp($out,null,86);$data=ob_get_contents();}
        finally{ob_end_clean();imagedestroy($source);imagedestroy($out);}
        if(!$ok||!is_string($data)||strlen($data)<20)self::fail('تعذر ترميز الصورة.');
        $path='products/raw-materials/'.Str::uuid().'.webp';
        if(!Storage::disk('public')->put($path,$data))self::fail('تعذر حفظ ملف الصورة.');
        return $path;
    }

    private function apply(Request $request,array $files,array $snapshots,bool $replace): int
    {
        $paths=[];$changes=[];
        try{
            // Stage files before taking database locks.
            foreach($files as $id=>$file)$paths[$id]=self::upload($file);
            DB::transaction(function()use($request,$paths,$snapshots,$replace,&$changes){
                $products=self::recipeMaterials()->whereIn('id',array_keys($paths))
                    ->orderBy('id')->lockForUpdate()->get()->keyBy('id');
                if($products->count()!==count($paths))self::fail('إحدى الصور لا تطابق مادة خام موجودة.');
                foreach($paths as $id=>$path){
                    $p=$products->get($id);
                    if(isset($snapshots[$id])&&!hash_equals(hash('sha256',(string)$p->image),$snapshots[$id]))self::fail('تغيرت صورة المادة #'.$id.' منذ فتح الصفحة.');
                    if(!$replace && trim((string)$p->image)!=='')self::fail('المادة #'.$id.' لديها صورة محفوظة؛ لن يتم استبدالها ضمن الرفع الجماعي.');
                    $changes[]=['id'=>$id,'old'=>$p->image,'new'=>$path];
                    // Only the image field and standard updated_at are changed.
                    $p->update(['image'=>$path]);
                }
            });
        }catch(\Throwable $e){
            foreach($paths as $path)Storage::disk('public')->delete($path);
            throw $e;
        }
        // Old assets intentionally retained for safe rollback / shared image references.
        foreach($changes as $c)\App\Services\ActivityLogger::log(
            userId:(int)$request->user()->id,action:'raw_material.image.updated',module:'products',
            recordType:'products',recordId:(int)$c['id'],
            oldValues:['image'=>$c['old']],newValues:['image'=>$c['new']]
        );
        return count($changes);
    }

    public function update(Request $request,Product $product)
    {
        self::authorizeActor($request->user());
        abort_unless($product->is_raw_material,404);
        $v=$request->validate([
            'image'=>'required|file|image|mimes:jpg,jpeg,png,webp|max:4096|dimensions:max_width=2400,max_height=2400',
            'snapshot'=>'required|string|size:64',
        ]);
        $this->apply($request,[(int)$product->id=>$v['image']],[(int)$product->id=>$v['snapshot']],true);
        return redirect()->route('products.raw-images.index')->with('raw_image_status','تم حفظ صورة المادة #'.$product->id.'.');
    }

    public function bulk(Request $request)
    {
        self::authorizeActor($request->user());
        $v=$request->validate([
            'images'=>'required|array|min:1|max:20',
            'images.*'=>'required|file|image|mimes:jpg,jpeg,png,webp|max:4096|dimensions:max_width=2400,max_height=2400',
            'confirm'=>'accepted',
        ]);
        $files=[];
        foreach($v['images'] as $file){
            if(!preg_match('/^([1-9][0-9]*)\.(jpg|jpeg|png|webp)$/iD',$file->getClientOriginalName(),$m))self::fail('سمّ كل ملف برقم المادة فقط، مثل 194.webp.');
            $id=(int)$m[1];
            if(isset($files[$id]))self::fail('رقم مادة مكرر: '.$id);
            $files[$id]=$file;
        }
        $count=$this->apply($request,$files,[],false);
        return redirect()->route('products.raw-images.index')->with('raw_image_status','تم حفظ '.$count.' صورة دون استبدال الصور السابقة.');
    }
}
