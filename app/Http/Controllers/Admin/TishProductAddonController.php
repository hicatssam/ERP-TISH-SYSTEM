<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\Product;
use App\Models\Modifier;
use App\Models\ModifierGroup;
use App\Models\ProductModifierGroup;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;
use Illuminate\Validation\ValidationException;

final class TishProductAddonController extends Controller
{
    private static function reject(string $message): never
    {
        throw ValidationException::withMessages([
            'tish_addon'=>$message,
        ]);
    }

    public static function supported(Product $product): bool
    {
        return !$product->is_raw_material
            && !$product->isVariantProduct();
    }

    private static function code(Product $product): string
    {
        return 'TISH-BUILDER-'.$product->id;
    }

    private static function exclusive(
        ModifierGroup $group,
        Product $product
    ): bool {

        $links=ProductModifierGroup::query()
            ->where('modifier_group_id',$group->id)
            ->get();

        return $links->count()===1
            && (int)$links->first()->product_id===(int)$product->id
            && $links->first()->product_variant_id===null;
    }


    // TISH-ADDON-REVISION-INTEGRITY-V5082
    // Include reverse revision pointers even if the successor was soft deleted.
    // Do not confuse a disabled current option with a superseded option.
    public static function historicalIdsFromRows(iterable $rows): array
    {
        $ids=[];
        foreach ($rows as $m) {
            $cfg=$m->configuration??[];
            if (!empty($cfg['tish_replaced_by'])) $ids[(int)$m->id]=true;
            foreach (['tish_revision_of','tish_unit_fix_from'] as $key) {
                $previous=(int)($cfg[$key]??0);
                if ($previous>0) $ids[$previous]=true;
            }
        }
        return array_keys($ids);
    }

    public static function historicalIds(ModifierGroup $group): array
    {
        return self::historicalIdsFromRows(
            $group->modifiers()->withTrashed()->get(['id','configuration'])
        );
    }

    public static function currentItems(ModifierGroup $group): \Illuminate\Support\Collection
    {
        $history=array_fill_keys(self::historicalIds($group),true);
        return $group->modifiers()->with('ingredientAdjustments')->get()
            ->reject(fn($m)=>isset($history[(int)$m->id]))->values();
    }

    private static function normalizedAddonName($name): string
    {
        return mb_strtolower(trim(preg_replace('/\s+/u',' ',
            str_replace(['أ','إ','آ'],'ا',
            preg_replace('/[\x{064B}-\x{065F}\x{0670}\x{0640}]/u','',(string)$name)))));
    }

    public static function panel(Product $product): array
    {
        $group=ModifierGroup::query()
            ->where('code',self::code($product))
            ->first();

        if ($group && !self::exclusive($group,$product)) {

            return [
                'items'=>collect(),
                'raw'=>collect(),
                'blocked'=>true,
            ];
        }

        return [
            'items'=>$group
                ? self::currentItems($group): collect(),

            'raw'=>Product::query()
                ->where('is_raw_material',true)
                ->where('is_active',true)
                ->orderBy('name')->get(),

            'blocked'=>false,
        ];
    }

    public static function visualLayers(int $productId): array
    {
        $groupIds=ProductModifierGroup::query()
            ->where('product_id',$productId)
            ->whereNull('product_variant_id')
            ->where('is_active',true)
            ->pluck('modifier_group_id');

        return Modifier::query()
            ->whereIn('modifier_group_id',$groupIds)
            ->where('is_active',true)
            ->whereHas('group',fn($q)=>
                $q->where('is_active',true)
            )
            ->get()
            ->mapWithKeys(function(Modifier $m){

                $layer=$m->configuration['tish_builder_layer']
                    ?? null;

                return is_array($layer)
                    ? [(string)$m->id=>$layer]
                    : [];

            })->all();
    }

    
    // TISH-ADDON-LIBRARY-V486

    public static function library(Product $target): array
    {
        $actor=auth()->user();

        abort_unless(
            $actor
            && $actor->isAdmin()
            && $actor->can('products.update'),
            403
        );

        $result=[];

        $groups=ModifierGroup::query()
            ->where('code','like','TISH-BUILDER-%')
            ->with([
                'productLinks.product',
                'modifiers.ingredientAdjustments',
            ])
            ->orderByDesc('id')
            ->limit(200)
            ->get();

        foreach ($groups as $group) {

            if ($group->productLinks->count()!==1) {
                continue;
            }

            $link=$group->productLinks->first();

            $source=$link->product;

            if (
                !$source
                || $link->product_variant_id!==null
                || (int)$source->id===(int)$target->id
                || !self::supported($source)
                || $group->code!==self::code($source)
            ) {
                continue;
            }

            $items=[];

            foreach (self::currentItems($group) as $item) {

                if ($item->ingredientAdjustments->count()!==1) {
                    continue;
                }

                $items[]=[
                    'id'=>$item->id,
                    'name'=>$item->name_ar ?: $item->name,
                    'price'=>rtrim(rtrim(
                        number_format(
                            (float)$item->price_delta,2,'.',''
                        ),'0'
                    ),'.'),
                    'active'=>$item->is_active,
                ];
            }

            if ($items) {

                $result[]=[
                    'product'=>$source->name_ar ?: $source->name,
                    'items'=>$items,
                ];
            }
        }

        return $result;
    }

    private function copyFromLibrary(
        Request $request,
        Product $product
    ) {

        $data=$request->validate([
            'source_modifier_id'=>'required|integer|min:1',
        ]);

        DB::transaction(function() use($product,$data){

            $target=Product::query()
                ->whereKey($product->id)
                ->lockForUpdate()
                ->firstOrFail();

            abort_unless(self::supported($target),422);

            $source=Modifier::query()
                ->whereKey($data['source_modifier_id'])
                ->lockForUpdate()
                ->firstOrFail();

            $sourceGroup=$source->group()->firstOrFail();
            if (in_array((int)$source->id,self::historicalIds($sourceGroup),true)) {
                self::reject('هذه نسخة تاريخية. اختر الإضافة الحالية من المكتبة.');
            }

            $links=ProductModifierGroup::query()
                ->where('modifier_group_id',$sourceGroup->id)
                ->get();

            if ($links->count()!==1) {

                self::reject(
                    'لا يمكن نسخ إضافة من مجموعة مشتركة.'
                );
            }

            $link=$links->first();

            $sourceProduct=$link->product()->firstOrFail();

            if (
                $link->product_variant_id!==null
                || (int)$sourceProduct->id===(int)$target->id
                || $sourceGroup->code!==self::code($sourceProduct)
                || !self::supported($sourceProduct)
            ) {

                self::reject('مصدر الإضافة غير صالح.');
            }

            $adjustments=$source
                ->ingredientAdjustments()->get();

            if ($adjustments->count()!==1) {

                self::reject(
                    'يجب أن تكون الإضافة مرتبطة بمادة خام واحدة.'
                );
            }

            $adj=$adjustments->first();

            $raw=Product::query()
                ->whereKey($adj->ingredient_product_id)
                ->where('is_raw_material',true)
                ->where('is_active',true)
                ->first();

            if (
                !$raw
                || $raw->isVariantProduct()
                || (int)$raw->id===(int)$target->id
                || (int)$raw->unit_id!==(int)$adj->unit_id
                || (float)$adj->conversion_to_stock_unit!==1.0
                || (float)$adj->quantity_delta<0.001
                || (float)$adj->quantity_delta>10000
            ) {

                self::reject(
                    'راجع المادة الخام ووحدة الخصم في الإضافة الأصلية.'
                );
            }

            $price=(float)$source->price_delta;

            if (
                $price<0
                || $price>10000
                || (int)$source->max_quantity<1
                || (int)$source->max_quantity>20
            ) {

                self::reject(
                    'السعر أو الكمية في الإضافة الأصلية غير صالح.'
                );
            }

            // Reuse the image without sharing editable settings.

            $config=[
                'tish_copied_from'=>(int)$source->id,
                'tish_published'=>false,
            ];
            // TISH-ADDON-CONSISTENCY-V5081
            $category=$source->configuration['tish_addon_category']??null;
            if (in_array($category,['addon','sauce'],true)) $config['tish_addon_category']=$category;

            $layer=$source->configuration['tish_builder_layer']
                ?? null;

            if (is_array($layer)) {

                $image=(string)($layer['image'] ?? '');

                if (
                    !preg_match(
                        '~^/assets/tish-paper/builder/[a-zA-Z0-9_-]+\.(png|webp)$~D',
                        $image
                    )
                    || !is_file(public_path(ltrim($image,'/')))
                ) {

                    self::reject(
                        'صورة الإضافة الأصلية غير متاحة.'
                    );
                }

                $x=(float)($layer['x'] ?? 15);
                $y=(float)($layer['y'] ?? 40);
                $width=(float)($layer['width'] ?? 70);
                $height=(float)($layer['height'] ?? 15);

                if (
                    $x<0 || $y<0
                    || $width<1 || $height<1
                    || $x+$width>100
                    || $y+$height>100
                ) {

                    self::reject(
                        'موقع الطبقة الأصلية غير صالح.'
                    );
                }

                $config['tish_builder_layer']=[
                    'image'=>$image,
                    'x'=>$x,
                    'y'=>$y,
                    'width'=>$width,
                    'height'=>$height,
                ];
            }

            $group=ModifierGroup::query()
                ->where('code',self::code($target))
                ->lockForUpdate()
                ->first();

            if (!$group) {

                $group=ModifierGroup::query()->create([
                    'code'=>self::code($target),
                    'name'=>'Customize your order',
                    'name_ar'=>'إضافات على مزاجك',
                    'selection_type'=>'multiple',
                    'min_selections'=>0,
                    'max_selections'=>20,
                    'is_required'=>false,
                    'is_active'=>false,
                    'sort_order'=>100,
                ]);

                ProductModifierGroup::query()->create([
                    'product_id'=>$target->id,
                    'product_variant_id'=>null,
                    'modifier_group_id'=>$group->id,
                    'is_active'=>false,
                    'sort_order'=>100,
                ]);
            }

            abort_unless(
                self::exclusive($group,$target),409
            );

            $existing=self::currentItems($group);

            if ($existing->count()>=50) {

                self::reject(
                    'الحد الأقصى 50 إضافة للمنتج.'
                );
            }

            if ($existing->contains(fn($item)=>
                self::normalizedAddonName($item->name_ar ?: $item->name)
                ===self::normalizedAddonName($source->name_ar ?: $source->name)
            )) {

                self::reject(
                    'توجد نسخة حالية من هذه الإضافة لهذا المنتج؛ عدّلها أو فعّلها بدل إنشاء نسخة أخرى.'
                );
            }

            $copy=$group->modifiers()->create([
                'code'=>'TISH-'.Str::uuid(),
                'name'=>$source->name,
                'name_ar'=>$source->name_ar,
                'price_delta'=>$source->price_delta,
                'allow_quantity'=>$source->allow_quantity,
                'max_quantity'=>$source->max_quantity,
                'is_default'=>false,
                'is_active'=>false,
                'sort_order'=>100,
                'configuration'=>$config,
            ]);

            $copy->ingredientAdjustments()->create([
                'ingredient_product_id'=>$raw->id,
                'unit_id'=>$adj->unit_id,
                'quantity_delta'=>$adj->quantity_delta,
                'conversion_to_stock_unit'=>1,
                'unit_snapshot'=>$adj->unit_snapshot,
                'notes'=>$adj->notes,
            ]);

            // Never activate the copy automatically.
            // Existing active options remain untouched.

        },3);

        return redirect()
            ->route('products.edit',$product)
            ->with(
                'tish_addon_status',
                'تم نسخ الإضافة كمسودة. راجع السعر والطبقة والمخزون قبل التفعيل.'
            );
    }


    public function store(Request $request,Product $product)
    {
        $actor=$request->user();

        abort_unless(
            $actor
            && $actor->isAdmin()
            && $actor->can('products.update'),
            403
        );

        abort_unless(self::supported($product),422);

        
        if ($request->input('operation')==='copy') {

            return $this->copyFromLibrary(
                $request,$product
            );
        }

        $data=$request->validate([
            'operation'=>'required|in:save,publish,disable,delete',
            'modifier_id'=>'nullable|integer|min:1',
        ]);

        $filePath=null;

        try {

            DB::transaction(function() use(
                $request,$product,$data,&$filePath
            ){

                $product=Product::query()
                    ->whereKey($product->id)
                    ->lockForUpdate()->firstOrFail();

                abort_unless(self::supported($product),422);

                $group=ModifierGroup::query()
                    ->where('code',self::code($product))
                    ->lockForUpdate()->first();

                if (!$group) {

                    abort_unless(
                        $data['operation']==='save'
                        && empty($data['modifier_id']),
                        404
                    );

                    $group=ModifierGroup::query()->create([
                        'code'=>self::code($product),
                        'name'=>'Customize your order',
                        'name_ar'=>'إضافات على مزاجك',
                        'selection_type'=>'multiple',
                        'min_selections'=>0,
                        'max_selections'=>20,
                        'is_required'=>false,
                        'is_active'=>false,
                        'sort_order'=>100,
                    ]);

                    ProductModifierGroup::query()->create([
                        'product_id'=>$product->id,
                        'product_variant_id'=>null,
                        'modifier_group_id'=>$group->id,
                        'is_active'=>false,
                        'sort_order'=>100,
                    ]);
                }

                abort_unless(
                    self::exclusive($group,$product),409
                );

                $item=empty($data['modifier_id'])
                    ? null
                    : $group->modifiers()
                        ->whereKey($data['modifier_id'])
                        ->lockForUpdate()
                        ->firstOrFail();

                if ($item && in_array((int)$item->id,self::historicalIds($group),true)) {
                    self::reject('هذه نسخة قديمة من الإضافة. حدّث الصفحة واستخدم النسخة الحالية.');
                }

                if ($data['operation']==='save') {

                    if (
                        $item
                        && (
                            $item->is_active
                            || ($item->configuration['tish_published'] ?? false)
                            || DB::table('order_item_modifiers')
                                ->where('modifier_id',$item->id)
                                ->exists()
                        )
                    ) {

                        if (!$request->boolean('central_revision')) {
                            self::reject('لا يمكن تعديل إضافة سبق نشرها. استخدم إدارة الإضافات.');
                        }
                    }

                    if (
                        !$item
                        && self::currentItems($group)->count()>=50
                    ) {
                        self::reject('الحد الأقصى 50 إضافة.');
                    }

                    if ($request->boolean('central_revision') && $request->input('quantity_input_unit') === 'g') {
                        $rawForConversion = Product::query()->findOrFail($request->integer('ingredient_product_id'));
                        $request->validate(['quantity_delta'=>'required|numeric|min:1|max:10000000|decimal:0,0']);
                        if ($rawForConversion->getRawOriginal('unit') !== 'kg') {
                            self::reject('الغرام متاح فقط للمادة المخزنة بالكيلو.');
                        }
                        $request->merge(['quantity_delta'=>number_format((float)$request->input('quantity_delta')/1000,3,'.','')]);
                    }
                    $v=$request->validate([
                        'name'=>'required|string|max:180',
                        'name_ar'=>'required|string|max:180',
                        'price_delta'=>'required|numeric|min:0|max:10000|decimal:0,2',
                        'max_quantity'=>'required|integer|min:1|max:20',

                        'ingredient_product_id'=>'required|integer|min:1',
                        'quantity_delta'=>'required|numeric|min:0.001|max:10000|decimal:0,3',

                        'layer'=>'nullable|image|mimes:png,webp|max:2048|dimensions:max_width=1600,max_height=1600',

                        'x'=>'required|numeric|min:0|max:100',
                        'y'=>'required|numeric|min:0|max:100',
                        'width'=>'required|numeric|min:1|max:100',
                        'height'=>'required|numeric|min:1|max:100',
                    ]);

                    $raw=Product::query()
                        ->whereKey($v['ingredient_product_id'])
                        ->where('is_raw_material',true)
                        ->where('is_active',true)
                        ->firstOrFail();

                    if (
                        $raw->isVariantProduct()
                        || (int)$raw->id===(int)$product->id
                    ) {
                        self::reject(
                            'اختر مادة خام بسيطة بوحدة المخزون.'
                        );
                    }

                    if (
                        (float)$v['x']+(float)$v['width']>100
                        || (float)$v['y']+(float)$v['height']>100
                    ) {
                        self::reject(
                            'موقع الطبقة يتجاوز حدود الصورة.'
                        );
                    }

                    $revision = $item && $request->boolean('central_revision') && (
                        $item->is_active || ($item->configuration['tish_published'] ?? false)
                        || DB::table('order_item_modifiers')->where('modifier_id',$item->id)->exists()
                    );
                    $previous = $revision ? $item : null;
                    $candidateName=self::normalizedAddonName($v['name_ar'] ?: $v['name']);
                    $existingName=$item ? self::normalizedAddonName($item->name_ar ?: $item->name) : null;
                    if ((!$item || $candidateName!==$existingName)
                        && self::currentItems($group)->contains(fn($other)=>
                            (int)$other->id!==(int)($item?->id??0)
                            && self::normalizedAddonName($other->name_ar ?: $other->name)===$candidateName)) {
                        self::reject('توجد نسخة حالية بنفس الاسم لهذا المنتج؛ استخدم النسخة الحالية أو اختر اسمًا مختلفًا.');
                    }

                    if ($revision && $previous->is_active && !$product->is_active) {
                        self::reject('المنتج الأساسي غير نشط.');
                    }

                    // A revision does not consume an additional current addon slot.
                    $config=$item?->configuration ?? [];
                    if ($revision) {
                        $config['tish_revision_of'] = $previous->id;
                    }

                    if ($request->hasFile('layer')) {

                        $upload=$request->file('layer');

                        if (!function_exists('imagecreatefromstring')) {
                            self::reject('مكتبة GD غير متوفرة.');
                        }

                        $image=@imagecreatefromstring(
                            file_get_contents($upload->getRealPath())
                        );

                        if (!$image) {
                            self::reject('تعذر قراءة صورة الطبقة.');
                        }

                        imagealphablending($image,false);
                        imagesavealpha($image,true);

                        $filename='modifier-'.Str::uuid().'.png';

                        $filePath=public_path(
                            'assets/tish-paper/builder/'.$filename
                        );

                        $ok=imagepng($image,$filePath,6);

                        imagedestroy($image);

                        if (!$ok) {
                            self::reject('تعذر حفظ الصورة.');
                        }

                        chmod($filePath,0644);

                        $config['tish_builder_layer']=[
                            'image'=>'/assets/tish-paper/builder/'.$filename,
                        ];
                    }

                    if (isset($config['tish_builder_layer'])) {

                        foreach (['x','y','width','height'] as $key) {

                            $config['tish_builder_layer'][$key]
                                =(float)$v[$key];
                        }
                    }

                    $values=[
                        'name'=>$v['name'],
                        'name_ar'=>$v['name_ar'],
                        'price_delta'=>$v['price_delta'],
                        'max_quantity'=>$v['max_quantity'],
                        'allow_quantity'=>(int)$v['max_quantity']>1,
                        'is_default'=>false,
                        'is_active'=>$revision ? (bool)$previous->is_active : false,
                        'configuration'=>$config,
                    ];

                    if ($revision) {
                        $item = $group->modifiers()->create($values + [
                            'code'=>'TISH-'.Str::uuid(),
                            'sort_order'=>$previous->sort_order,
                        ]);
                        $oldConfig = $previous->configuration ?? [];
                        $oldConfig['tish_replaced_by'] = $item->id;
                        $previous->update(['is_active'=>false,'configuration'=>$oldConfig]);
                    } elseif ($item) {

                        $item->update($values);

                    } else {

                        $item=$group->modifiers()->create(
                            $values+[
                                'code'=>'TISH-'.Str::uuid(),
                                'sort_order'=>100,
                            ]
                        );
                    }

                    $item->ingredientAdjustments()->delete();

                    $item->ingredientAdjustments()->create([
                        'ingredient_product_id'=>$raw->id,
                        'unit_id'=>$raw->unit_id,
                        'quantity_delta'=>$v['quantity_delta'],
                        'conversion_to_stock_unit'=>1,
                        'unit_snapshot'=>mb_substr(
                            (string)(
                                $raw->getRawOriginal('unit')
                                ?: 'وحدة المخزون'
                            ),0,80
                        ),
                    ]);

                } else {

                    abort_unless($item,404);

                    if ($data['operation']==='publish') {

                        $request->validate([
                            'confirm_publish'=>'accepted',
                        ]);

                        if (!$product->is_active) {
                            self::reject('المنتج الأساسي غير نشط.');
                        }

                        $adjustments=$item
                            ->ingredientAdjustments()->get();

                        if ($adjustments->count()!==1) {
                            self::reject(
                                'يجب ربط الإضافة بمادة خام واحدة.'
                            );
                        }

                        $adjustment=$adjustments->first();

                        $raw=Product::query()
                            ->whereKey($adjustment->ingredient_product_id)
                            ->where('is_raw_material',true)
                            ->where('is_active',true)
                            ->first();

                        if (
                            !$raw
                            || $raw->isVariantProduct()
                            || $adjustment->stockQuantityDelta()<=0
                            || (int)$raw->unit_id!==(int)$adjustment->unit_id
                        ) {
                            self::reject(
                                'راجع المادة الخام ووحدتها قبل النشر.'
                            );
                        }

                        if (
                            !$item->is_active
                            && $group->modifiers()
                                ->where('is_active',true)
                                ->count()>=20
                        ) {
                            self::reject('الحد الأقصى 20 إضافة مفعلة.');
                        }

                        $normalizeAddonName=static fn($name)=>mb_strtolower(trim(preg_replace('/\s+/u',' ',str_replace(['أ','إ','آ'],'ا',preg_replace('/[\x{064B}-\x{065F}\x{0670}\x{0640}]/u','',(string)$name)))));
                        $candidateName=$normalizeAddonName($item->name_ar ?: $item->name);
                        if ($group->modifiers()->where('is_active',true)->where('id','!=',$item->id)->get()->contains(fn($other)=>$normalizeAddonName($other->name_ar ?: $other->name)===$candidateName)) {
                            self::reject('توجد إضافة مفعلة بنفس الاسم لهذا المنتج. استخدم النسخة الحالية أو عدّل الاسم.');
                        }
                        $config=$item->configuration ?? [];
                        $config['tish_published']=true;

                        $item->update([
                            'is_active'=>true,
                            'configuration'=>$config,
                        ]);

                    } else {

                        if ($data['operation'] === 'delete') {
                            $request->validate(['confirm_delete'=>'accepted']);
                            if (DB::table('order_item_modifiers')->where('modifier_id',$item->id)->exists()) {
                                self::reject('لا يمكن حذف إضافة مرتبطة بطلب سابق. يمكنك تعطيلها.');
                            }
                            $item->update(['is_active'=>false]);
                            $item->delete();
                        } else {
                            $item->update(['is_active'=>false]);
                        }
                    }
                }

                $active=$group->modifiers()
                    ->where('is_active',true)->exists();

                $group->update([
                    'is_active'=>$active,
                ]);

                ProductModifierGroup::query()
                    ->where('modifier_group_id',$group->id)
                    ->where('product_id',$product->id)
                    ->whereNull('product_variant_id')
                    ->update(['is_active'=>$active]);
            });

        } catch (\Throwable $e) {

            if ($filePath && is_file($filePath)) {
                @unlink($filePath);
            }

            throw $e;
        }

        return redirect()
            ->route($request->boolean('central_revision') && !$request->boolean('product_inline') ? 'products.addons.index' : 'products.edit',
                $request->boolean('central_revision') && !$request->boolean('product_inline') ? [] : $product)
            ->with('tish_addon_status','تم حفظ إعداد الإضافة.');
    }
}
