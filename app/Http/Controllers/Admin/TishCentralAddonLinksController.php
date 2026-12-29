<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\Product;
use App\Models\Modifier;
use App\Models\ModifierGroup;
use App\Support\MenuSuggestions;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;

final class TishCentralAddonLinksController extends Controller
{
    private static function authorizeActor($actor): void
    {
        abort_unless($actor && $actor->isAdmin() && $actor->can('products.update'), 403);
    }

    private static function fail(string $message): never
    {
        throw ValidationException::withMessages(['central_addons' => $message]);
    }

    private static function name(Modifier $m): string
    {
        return trim($m->name_ar ?: $m->name);
    }

    private static function signature(Modifier $m): ?string
    {
        $a = $m->ingredientAdjustments;
        if ($a->count() !== 1) return null;
        $a = $a->first();
        if ((float)$a->quantity_delta <= 0 || (float)$a->conversion_to_stock_unit !== 1.0) return null;
        return hash('sha256', json_encode([
            mb_strtolower(preg_replace('/\s+/u', ' ', self::name($m))),
            (int)$a->ingredient_product_id, (int)$a->unit_id,
            number_format((float)$a->quantity_delta, 6, '.', ''),
        ], JSON_UNESCAPED_UNICODE | JSON_THROW_ON_ERROR));
    }

    private static function data(): array
    {
        $groups = ModifierGroup::query()->where('code', 'like', 'TISH-BUILDER-%')
            ->with(['productLinks.product.category', 'modifiers.ingredientAdjustments'])
            ->orderBy('id')->get();
        $products = Product::query()->where('is_raw_material', false)->where('is_active', true)
            ->where(function ($q) {
                $q->whereHas('restaurantMenuItems')->orWhereHas('modifierGroupLinks', fn($l) =>
                    $l->whereHas('group', fn($g) => $g->where('code', 'like', 'TISH-BUILDER-%')));
            })->with('category')->orderBy('name_ar')->orderBy('id')->get()
            ->filter(fn($p) => TishProductAddonController::supported($p))->keyBy('id');
        $families = []; $perProduct = []; $blocked = []; $seen = [];
        foreach ($groups as $g) {
            $links = $g->productLinks;
            $l = $links->first(); $p = $l?->product;
            if ($links->count() !== 1 || !$p || $l->product_variant_id !== null || $g->code !== 'TISH-BUILDER-'.$p->id) {
                foreach ($links as $bad) $blocked[(int)$bad->product_id] = 'مجموعة غير مستقلة';
                continue;
            }
            $pid = (int)$p->id;
            if ($g->is_required || (int)$g->min_selections !== 0 || $l->is_required_override || (int)$l->min_selections_override > 0 || ($g->selection_type instanceof \BackedEnum ? $g->selection_type->value : $g->selection_type) !== 'multiple') {
                $blocked[$pid] = 'مجموعة إلزامية أو غير متعددة';
                continue;
            }
            // Include inactive historical revisions when finding superseded IDs, but never reuse them.
            // TISH-ADDON-REVISION-INTEGRITY-V5082
            $superseded = TishProductAddonController::historicalIds($g);
            foreach ($g->modifiers as $m) {
                if (!empty($m->configuration['tish_replaced_by']) || in_array((int)$m->id, $superseded, true)) continue;
                $key = self::signature($m);
                $name = self::name($m);
                $effective = $m->is_active && $g->is_active && $l->is_active;
                if ($m->is_active && !$effective) $blocked[$pid] = 'تعارض حالة المجموعة والإضافة';
                $perProduct[$pid][] = ['key'=>$key, 'name'=>$name, 'm'=>$m, 'active'=>$effective];
                if (!$key) continue;
                $families[$key] ??= ['key'=>$key,'name'=>$name,'rows'=>[]];
                $families[$key]['rows'][] = ['m'=>$m,'product'=>$p,'active'=>$effective];
            }
        }
        // Non-builder groups remain independent. Do not add a second option of the same name.
        $foreign = \App\Models\ProductModifierGroup::query()->whereIn('product_id',$products->keys())
            ->with(['group.modifiers'])->get();
        foreach ($foreign as $l) {
            $g = $l->group;
            if (!$g || $g->code === 'TISH-BUILDER-'.$l->product_id) continue;
            foreach ($g->modifiers as $m) if ($m->is_active) $seen[(int)$l->product_id][] = self::name($m);
        }
        foreach ($families as $key => &$f) {
            $rr = collect($f['rows']);
            // Source is a current record, favoring active entries. Its existing price is just a template.
            $source = $rr->sortByDesc(fn($x) => ($x['active'] ? 1000000000000 : 0) + (!empty($x['m']->configuration['tish_central_link']) ? 1000000000 : 0) + (int)$x['m']->id)->first()['m'];
            $f['source'] = $source;
            $f['choices'] = [];
            foreach ($products as $pid => $p) {
                $pid = (int)$pid;
                $all = collect($perProduct[$pid] ?? []);
                $same = $all->where('key',$key)->values();
                $active = $same->where('active',true)->values();
                $reason = $blocked[$pid] ?? null;
                if ($all->contains(fn($x) => $x['name'] === $f['name'] && $x['key'] !== $key)
                    || in_array($f['name'], $seen[$pid] ?? [], true)) $reason = 'إضافة بنفس الاسم واستهلاك مختلف أو مجموعة أخرى';
                if ($active->count() > 1) $reason = 'أكثر من نسخة مفعلة';
                $item = $active->first()['m'] ?? null;
                if (!$item && $same->count()) {
                    $marked = $same->filter(fn($x) => ($x['m']->configuration['tish_central_link'] ?? '') === $key);
                    $draft = $same->filter(fn($x) => !($x['m']->configuration['tish_published'] ?? false));
                    $samePrice = $same->filter(fn($x) => (float)$x['m']->price_delta === (float)$source->price_delta);
                    $candidate = $marked->count() === 1 ? $marked : ($same->count() === 1 ? $same : ($draft->count() === 1 ? $draft : $samePrice));
                    if ($candidate->count() === 1) $item = $candidate->first()['m'];
                    else $reason = 'نسخ قديمة متعددة؛ اختر النسخة من محرر المنتج أولًا';
                }
                $f['choices'][$pid] = ['product'=>$p,'item'=>$item,'active'=>$active->isNotEmpty(),'reason'=>$reason];
            }
            $fingerprint = [];
            foreach ($f['rows'] as $x) {
                $m=$x['m'];
                $fingerprint[] = [(int)$m->id,(int)$x['product']->id,$x['active'],(string)$m->price_delta,(int)$m->max_quantity,$m->configuration,(string)$m->updated_at,self::signature($m)];
            }
            $f['token'] = hash('sha256',json_encode([$fingerprint,array_map(fn($c)=>[(int)$c['product']->id,$c['active'],$c['reason'],$c['item']?->id],$f['choices'])], JSON_THROW_ON_ERROR));
        }
        unset($f);
        uasort($families,fn($a,$b)=>strcmp($a['name'],$b['name']));
        return $families;
    }

    // TISH-ADDON-CENTER-FULL-EDIT-V5075
    public static function panel(): array
    {
        self::authorizeActor(auth()->user());
        $out=[];
        foreach(self::data() as $f) {
            $s=$f['source'];$a=$s->ingredientAdjustments->first();
            $rows=[];
            foreach($f['choices'] as $pid=>$c) {
                $p=$c['product'];
                $rows[]=['id'=>$pid,'name'=>$p->name_ar ?: $p->name,'category'=>$p->category?->name_ar ?: $p->category?->name ?: 'أخرى',
                    'active'=>$c['active'],'price'=>$c['item'] ? (string)$c['item']->price_delta : null,'reason'=>$c['reason'], 'edit_modifier_id'=>empty($c['reason']) ? $c['item']?->id : null];
            }
            $out[]=['key'=>$f['key'],'token'=>$f['token'],'name'=>$f['name'],'source_price'=>(string)$s->price_delta,
                'quantity'=>(string)$a->quantity_delta,'unit'=>$a->unit_snapshot,'material_id'=>$a->ingredient_product_id,'products'=>$rows,
                'member_ids'=>array_values(array_unique(array_map(fn($x)=>(int)$x['m']->id,$f['rows']))),
                'image_path'=>self::centralImagePath($s),
                'image_token'=>self::imageToken($f),
                'excluded_active'=>collect($f['rows'])->filter(fn($x)=>$x['active']&&!isset($f['choices'][(int)$x['product']->id]))->count()];
        }
        return $out;
    }


    // TISH-MAIN-ADDON-CARDS-V5079
    private function mainCardActionV5079(Request $request)
    {
        self::authorizeActor($request->user());
        $v=$request->validate([
            'operation'=>'required|in:card_disable,card_enable,card_delete,card_edit',
            'family'=>'required|string|size:64','snapshot'=>'required|string|size:64',
            'confirmed'=>'accepted',
            'card_name'=>'nullable|string|max:180','card_name_ar'=>'nullable|string|max:180',
            'card_price'=>'nullable|numeric|min:0|max:10000|decimal:0,2',
            'card_material'=>'nullable|integer|min:1',
            'card_quantity'=>'nullable|numeric|min:0.001|max:10000|decimal:0,3',
            'card_max'=>'nullable|integer|min:1|max:20',
            'card_category'=>'nullable|in:auto,addon,sauce',
            'enable_ids'=>'nullable|array|max:200','enable_ids.*'=>'integer|distinct|min:1',
        ]);
        if (!empty($v['card_material']) && !isset($v['card_quantity'])) self::fail('عند تغيير المادة الخام يجب تحديد كمية الاستهلاك بوحدة المادة الجديدة.');
        $initial=self::data()[$v['family']]??null;
        if (!$initial) self::fail('لم تعد الإضافة موجودة. حدّث الصفحة.');
        $ids=array_unique(array_merge(array_keys($initial['choices']),array_map(fn($x)=>(int)$x['product']->id,$initial['rows'])));
        $n=DB::transaction(function() use($request,$v,$ids){
            Product::query()->whereIn('id',$ids)->orderBy('id')->lockForUpdate()->get();
            $f=self::data()[$v['family']]??null;
            if (!$f || !hash_equals($f['token'],$v['snapshot'])) self::fail('تغيرت الإضافة؛ حدّث الصفحة وأعد المحاولة.');
            $targets=[];
            foreach($f['choices'] as $pid=>$c) {
                if (empty($c['reason']) && $c['item']) $targets[(int)$c['item']->id]=$c;
            }
            if (!$targets) self::fail('لا توجد نسخ مؤهلة.');
            // TISH-ADDON-CONSISTENCY-V5081: activation is explicit, not all inactive rows.
            $enableIds=array_map('intval',$v['enable_ids']??[]);
            if ($v['operation']==='card_enable') {
                if (!$enableIds) self::fail('اختر المنتجات التي تريد إعادة تفعيل الإضافة فيها.');
                foreach($enableIds as $enableId) {
                    if (!isset($targets[$enableId]) || $targets[$enableId]['active']) self::fail('تغيرت حالة إحدى النسخ المحددة. حدّث الصفحة.');
                }
            }
            // Refuse a destructive or shared edit if any current row is ambiguous.
            if (in_array($v['operation'],['card_delete','card_edit'],true)) {
                foreach($f['rows'] as $row) {
                    if (!isset($targets[(int)$row['m']->id])) self::fail('توجد نسخ غير مؤهلة أو متعارضة. استخدم إدارة المنتجات أولًا.');
                }
            }
            if ($v['operation']==='card_delete' && DB::table('order_item_modifiers')->whereIn('modifier_id',array_keys($targets))->exists()) {
                self::fail('توجد نسخة مرتبطة بطلب سابق؛ لم يتم حذف أي نسخة. استخدم التعطيل.');
            }
            $count=0;
            foreach($targets as $id=>$c) {
                $p=$c['product'];$m=$c['item'];
                $values=['modifier_id'=>$id,'central_revision'=>1];
                if ($v['operation']==='card_disable') {
                    if (!$c['active']) continue;
                    $values['operation']='disable';
                } elseif ($v['operation']==='card_enable') {
                    if ($c['active'] || !in_array($id,$enableIds,true)) continue;
                    $values+=['operation'=>'publish','confirm_publish'=>1];
                } elseif ($v['operation']==='card_delete') {
                    $values+=['operation'=>'delete','confirm_delete'=>1];
                } else {
                    $a=$m->ingredientAdjustments()->firstOrFail();
                    if (abs((float)$a->quantity_delta-round((float)$a->quantity_delta,3))>0.0000001
                        || (bool)$m->is_default || (bool)$m->allow_quantity!==((int)$m->max_quantity>1)
                        || abs((float)$m->price_delta-round((float)$m->price_delta,2))>0.0000001) {
                        self::fail('إعدادات خاصة في إحدى النسخ؛ استخدم محرر المنتج.');
                    }
                    $layer=$m->configuration['tish_builder_layer']??[];
                    $values+=['operation'=>'save',
                        'name'=>$v['card_name']??$m->name,
                        'name_ar'=>$v['card_name_ar']??($m->name_ar?:$m->name),
                        'price_delta'=>$v['card_price']??(string)round((float)$m->price_delta,2),
                        'ingredient_product_id'=>$v['card_material']??$a->ingredient_product_id,
                        'quantity_delta'=>$v['card_quantity']??(string)round((float)$a->quantity_delta,3),
                        'max_quantity'=>$v['card_max']??$m->max_quantity,
                        'x'=>$layer['x']??15,'y'=>$layer['y']??40,'width'=>$layer['width']??70,'height'=>$layer['height']??15];
                    $same=(string)$values['name']===(string)$m->name
                        && (string)$values['name_ar']===(string)($m->name_ar?:$m->name)
                        && (float)$values['price_delta']===(float)$m->price_delta
                        && (int)$values['ingredient_product_id']===(int)$a->ingredient_product_id
                        && (float)$values['quantity_delta']===(float)$a->quantity_delta
                        && (int)$values['max_quantity']===(int)$m->max_quantity;
                    $category=$v['card_category']??null;
                    $current=$m->configuration['tish_addon_category']??'auto';
                    if ($same && ($category===null || $category===$current)) continue;
                    if ($same) {
                        // Category is presentation metadata, not a new recipe or price revision.
                        $cfg=$m->configuration??[];
                        if ($category==='auto') unset($cfg['tish_addon_category']);
                        elseif ($category!==null) $cfg['tish_addon_category']=$category;
                        $m->update(['configuration'=>$cfg]);
                        $count++;
                        continue;
                    }
                    $this->invoke($request,$p,$values);
                    $old=Modifier::query()->findOrFail($id);
                    $new=!empty($old->configuration['tish_replaced_by'])?Modifier::query()->findOrFail($old->configuration['tish_replaced_by']):$old;
                    $cfg=$new->configuration??[];
                    // Preserve family linkage and per-product layer; classification is presentation metadata.
                    $cfg['tish_central_link']=$f['key'];
                    if ($category==='auto') unset($cfg['tish_addon_category']);
                    elseif ($category!==null) $cfg['tish_addon_category']=$category;
                    $new->update(['configuration'=>$cfg]);
                    $count++;
                    continue;
                }
                $this->invoke($request,$p,$values);
                $count++;
            }
            return $count;
        });
        return redirect()->route('products.addons.index')->with('tish_addon_status','تم تنفيذ العملية على '.$n.' نسخة مؤهلة.');
    }


    // TISH-CENTRAL-ADDON-CREATE-V5085
    private static function createProductsV5085()
    {
        return Product::query()->where('is_raw_material',false)->where('is_active',true)
            ->where(fn($q)=>$q->whereHas('restaurantMenuItems')->orWhereHas('modifierGroupLinks',
                fn($l)=>$l->whereHas('group',fn($g)=>$g->where('code','like','TISH-BUILDER-%'))))
            ->with('category')->orderBy('id')->get()
            ->filter(fn($p)=>TishProductAddonController::supported($p))->keyBy('id');
    }

    private static function createNameV5085($name): string
    {
        return mb_strtolower(trim(preg_replace('/\s+/u',' ',str_replace(['أ','إ','آ'],'ا',
            preg_replace('/[\x{064B}-\x{065F}\x{0670}\x{0640}]/u','',(string)$name)))));
    }

    private static function createBlockV5085(Product $p, ?ModifierGroup $g): ?string
    {
        if (!$g) return null;
        $links=$g->productLinks;
        $l=$links->first();
        if ($links->count()!==1 || (int)$l->product_id!==(int)$p->id || $l->product_variant_id!==null)
            return 'مجموعة إضافات غير مستقلة';
        $type=$g->selection_type instanceof \BackedEnum?$g->selection_type->value:$g->selection_type;
        if ($g->is_required || (int)$g->min_selections!==0 || $l->is_required_override
            || (int)$l->min_selections_override>0 || $type!=='multiple')
            return 'مجموعة إلزامية أو غير متعددة';
        return null;
    }

    public static function createPanelV5085(): array
    {
        self::authorizeActor(auth()->user());
        $groups=ModifierGroup::query()->where('code','like','TISH-BUILDER-%')->with('productLinks')->get()->keyBy('code');
        $products=self::createProductsV5085()->map(function($p)use($groups){
            return ['id'=>(int)$p->id,'name'=>$p->name_ar?:$p->name,
                'category'=>$p->category?->name_ar?:$p->category?->name?:'أخرى',
                'reason'=>self::createBlockV5085($p,$groups->get('TISH-BUILDER-'.$p->id))];
        })->sortBy('name')->values();
        $raw=Product::query()->where('is_raw_material',true)->where('is_active',true)
            ->orderBy('name_ar')->get()->filter(fn($p)=>!$p->isVariantProduct()&&(int)$p->unit_id>0&&filled($p->getRawOriginal('unit')))
            ->map(fn($p)=>['id'=>(int)$p->id,'name'=>$p->name_ar?:$p->name,'unit'=>$p->getRawOriginal('unit')])->values();
        return ['products'=>$products,'raw'=>$raw];
    }

    private function createFamilyV5085(Request $request)
    {
        self::authorizeActor($request->user());
        $v=$request->validate([
            'create_name_ar'=>'required|string|max:180','create_name'=>'required|string|max:180',
            'create_price'=>'required|numeric|min:0|max:10000|decimal:0,2',
            'create_raw'=>'required|integer|min:1','create_qty'=>'required|numeric|min:0.001|max:10000|decimal:0,3',
            'create_max'=>'required|integer|min:1|max:20','create_category'=>'required|in:addon,sauce',
            'create_state'=>'required|in:draft,publish',
            'create_products'=>'required|array|min:1|max:200','create_products.*'=>'required|integer|distinct|min:1',
            'create_image'=>'nullable|file|image|mimes:png,webp,jpg,jpeg|max:2048|dimensions:max_width=1600,max_height=1600',
            'create_confirmed'=>'accepted',
        ]);
        $ids=array_map('intval',$v['create_products']);sort($ids,SORT_NUMERIC);
        $name=trim($v['create_name']);$ar=trim($v['create_name_ar']);
        $norm=self::createNameV5085($ar);
        if ($norm==='' || $name==='') self::fail('أدخل اسم الإضافة بالعربية والإنجليزية.');
        $file=null;$path=null;
        try {
            if ($request->hasFile('create_image')) {
                if (!function_exists('imagecreatefromstring')||!function_exists('imagepng')) self::fail('معالجة الصور غير متوفرة.');
                $dir=public_path('assets/tish-paper/builder');
                if (!is_dir($dir)||!is_writable($dir)) self::fail('مجلد الصور غير قابل للكتابة.');
                $img=@imagecreatefromstring(file_get_contents($request->file('create_image')->getRealPath()));
                if (!$img) self::fail('تعذر قراءة الصورة.');
                $filename='central-addon-'.bin2hex(random_bytes(16)).'.png';
                $file=$dir.'/'.$filename;$path='/assets/tish-paper/builder/'.$filename;
                try {
                    imagealphablending($img,false);imagesavealpha($img,true);
                    if (!imagepng($img,$file,6)) self::fail('تعذر حفظ الصورة.');
                } finally {imagedestroy($img);}
            }
            $count=DB::transaction(function()use($request,$v,$ids,$norm,$name,$ar,$path){
                // Match central operation lock order, including disjoint create requests.
                // Lock existing candidate rows before the first consistent read.
                $lockIds=Product::query()->where('is_raw_material',false)->where('is_active',true)
                    ->orderBy('id')->lockForUpdate()->pluck('id')->map(fn($id)=>(int)$id)->all();
                $products=self::createProductsV5085();
                foreach($ids as $pid) if (!$products->has($pid)||!in_array($pid,$lockIds,true))
                    self::fail('أحد المنتجات غير مؤهل أو تغيرت بياناته. حدّث الصفحة.');
                $raw=Product::query()->whereKey($v['create_raw'])->where('is_raw_material',true)
                    ->where('is_active',true)->first();
                if (!$raw||$raw->isVariantProduct()||(int)$raw->unit_id<1||blank($raw->getRawOriginal('unit')))
                    self::fail('اختر مادة خام فعالة بوحدة مخزون صالحة.');
                $groups=ModifierGroup::query()->where('code','like','TISH-BUILDER-%')->with('productLinks')->get()->keyBy('code');
                // A new definition must not silently merge with an existing one.
                foreach($groups as $g) foreach(TishProductAddonController::currentItems($g) as $m) {
                    if (self::createNameV5085(self::name($m))===$norm)
                        self::fail('توجد إضافة حالية بهذا الاسم. استخدم إدارة المنتجات في بطاقتها لربط وجبات أخرى.');
                }
                foreach($ids as $pid) {
                    $p=$products->get($pid);
                    if ($reason=self::createBlockV5085($p,$groups->get('TISH-BUILDER-'.$pid))) self::fail($p->name_ar.' — '.$reason);
                    foreach(\App\Models\ProductModifierGroup::query()->where('product_id',$pid)->with('group.modifiers')->get() as $link) {
                        if (!$link->group||$link->group->code==='TISH-BUILDER-'.$pid) continue;
                        foreach($link->group->modifiers as $m) if (self::createNameV5085(self::name($m))===$norm)
                            self::fail('يوجد اسم مطابق في مجموعة إضافات أخرى للمنتج '.$p->name_ar);
                    }
                }
                $made=[];$family=null;
                foreach($ids as $pid) {
                    $p=$products->get($pid);
                    $g=$groups->get('TISH-BUILDER-'.$pid);
                    $before=$g?TishProductAddonController::currentItems($g)->pluck('id')->map(fn($id)=>(int)$id)->all():[];
                    $this->invoke($request,$p,[
                        'operation'=>'save','central_revision'=>1,
                        'name'=>$name,'name_ar'=>$ar,'price_delta'=>$v['create_price'],
                        'ingredient_product_id'=>$raw->id,'quantity_delta'=>$v['create_qty'],'max_quantity'=>$v['create_max'],
                        'x'=>15,'y'=>40,'width'=>70,'height'=>15
                    ]);
                    $g=ModifierGroup::query()->where('code','TISH-BUILDER-'.$pid)->firstOrFail();
                    $new=TishProductAddonController::currentItems($g)->reject(fn($m)=>in_array((int)$m->id,$before,true))->values();
                    if ($new->count()!==1) self::fail('تعذر تحديد النسخة الجديدة. تم إيقاف الحفظ.');
                    $m=$new->first();$key=self::signature($m);
                    if (!$key||($family!==null&&$family!==$key)) self::fail('تعريف الإضافة غير متطابق بين المنتجات.');
                    $family=$key;$cfg=$m->configuration??[];
                    $cfg['tish_central_link']=$key;$cfg['tish_addon_category']=$v['create_category'];
                    if ($path) $cfg=self::withCentralImage($cfg,$path);
                    $m->update(['configuration'=>$cfg]);
                    if ($v['create_state']==='publish') $this->invoke($request,$p,[
                        'operation'=>'publish','central_revision'=>1,'modifier_id'=>$m->id,'confirm_publish'=>1
                    ]);
                    $made[]=(int)$m->id;
                }
                // Verify the exact family and requested scope before committing.
                $f=self::data()[$family]??null;
                if (!$f) self::fail('لم يظهر تعريف الإضافة في الكتالوج المركزي.');
                $actual=array_map(fn($r)=>(int)$r['m']->id,$f['rows']);sort($actual);sort($made);
                if ($actual!==$made) self::fail('نطاق الإضافة غير مطابق للمنتجات المحددة.');
                foreach($ids as $pid) {
                    $choice=$f['choices'][$pid]??null;
                    if (!$choice||$choice['reason']||!$choice['item']||!in_array((int)$choice['item']->id,$made,true)
                        ||(bool)$choice['active']!==($v['create_state']==='publish'))
                        self::fail('تعذر تأكيد حالة إحدى الوجبات. لم يتم حفظ أي رابط.');
                }
                return count($made);
            });
        } catch(\Throwable $e) {
            if ($file&&is_file($file)) @unlink($file);
            throw $e;
        }
        return redirect()->route('products.addons.index')->with('tish_addon_status',
            'تم إنشاء الإضافة وربطها بـ '.$count.' منتج — '.($v['create_state']==='publish'?'منشورة':'مسودة').'.');
    }

    private function invoke(Request $request, Product $product, array $values): void
    {
        $child = $request->duplicate([], $values, [], [], [], $request->server->all());
        $child->setUserResolver(fn() => $request->user());
        $child->setLaravelSession($request->session());
        app(TishProductAddonController::class)->store($child,$product);
    }

    private function revise(Request $request, Product $p, Modifier $m, string $price): Modifier
    {
        $a=$m->ingredientAdjustments()->firstOrFail();
        if (abs((float)$a->quantity_delta-round((float)$a->quantity_delta,3))>0.0000001
            || (bool)$m->is_default || (bool)$m->allow_quantity !== ((int)$m->max_quantity>1)) {
            self::fail('هذه الإضافة تستخدم إعدادات خاصة. عدّلها من محرر المنتج بدل المزامنة الجماعية.');
        }
        $layer=$m->configuration['tish_builder_layer'] ?? [];
        $id=$m->id;
        $this->invoke($request,$p,[
            'operation'=>'save','modifier_id'=>$id,'central_revision'=>1,
            'name'=>$m->name,'name_ar'=>$m->name_ar ?: $m->name,'price_delta'=>$price,
            'max_quantity'=>$m->max_quantity,'ingredient_product_id'=>$a->ingredient_product_id,
            'quantity_delta'=>(string)round((float)$a->quantity_delta,3),
            'x'=>$layer['x']??15,'y'=>$layer['y']??40,'width'=>$layer['width']??70,'height'=>$layer['height']??15,
        ]);
        $old=Modifier::query()->findOrFail($id);
        return !empty($old->configuration['tish_replaced_by'])
            ? Modifier::query()->findOrFail($old->configuration['tish_replaced_by']) : $old;
    }

    /** Which menu sections are offered under the items of each section, and the items that differ. */
    private function saveMenuSections(Request $request)
    {
        $data = $request->validate([
            'sections' => ['present', 'array'], 'sections.*' => ['array'], 'sections.*.*' => ['nullable', 'integer', 'exists:categories,id'],
            'own' => ['nullable', 'array'], 'own.*' => ['integer'],
            'items' => ['nullable', 'array'], 'items.*' => ['array'], 'items.*.*' => ['nullable', 'integer', 'exists:categories,id'],
        ]);
        $ids = static fn (mixed $list): array => array_values(array_unique(array_map('intval', array_filter((array) $list))));
        $onMenu = MenuSuggestions::menuProductIds()->flip();
        $categories = $products = [];
        // Every row sends an empty value, so a section with nothing ticked is saved as "nothing".
        foreach ($data['sections'] as $category => $chosen) $categories[(int) $category] = $ids($chosen);
        foreach ($data['own'] ?? [] as $product) {
            if ($onMenu->has((int) $product)) $products[(int) $product] = $ids($data['items'][$product] ?? []);
        }
        $known = \App\Models\Category::query()->whereKey(array_keys($categories))->pluck('id')->flip();
        MenuSuggestions::save(['categories' => array_intersect_key($categories, $known->all()) + MenuSuggestions::rules()['categories'], 'products' => $products]);

        return redirect()->to(route('products.addons.index').'#menu-sections')->with('menu_sections_status', 'تم الحفظ. أصبح المنيو يعرض هذه الأقسام مع الأصناف.');
    }

    public function store(Request $request)
    {
        self::authorizeActor($request->user());
        // TISH-LINKED-PRODUCTS-V5087
        if ($request->input('operation')==='linked_product_save') return \App\Support\TishLinkedProductsV5087::store($request);
        if ($request->input('operation')==='menu_sections_save') return $this->saveMenuSections($request);
        if ($request->input('operation')==='create_family') return $this->createFamilyV5085($request);
        if (in_array($request->input('operation'),['card_disable','card_enable','card_delete','card_edit'],true)) {
            return $this->mainCardActionV5079($request);
        }

        // TISH-CENTRAL-ADDON-IMAGES-V25

        if ($request->input('operation') === 'central_image') {
            return $this->saveCentralImage($request);
        }

        $v=$request->validate([
            'family'=>'required|string|size:64','snapshot'=>'required|string|size:64',
            'products'=>'nullable|array|max:200','products.*'=>'integer|distinct|min:1',
            'sync_price'=>'nullable|boolean','price'=>'nullable|numeric|min:0|max:10000|decimal:0,2',
            'confirmed'=>'accepted',
        ]);
        if ($request->boolean('sync_price') && !isset($v['price'])) self::fail('أدخل سعر البيع الجديد.');
        $chosen=collect($v['products']??[])->map(fn($x)=>(int)$x)->all();
        $initial=self::data()[$v['family']]??null;
        if(!$initial) self::fail('الإضافة غير موجودة؛ حدّث الصفحة.');
        $ids=array_unique(array_merge(array_keys($initial['choices']),
            array_map(fn($x)=>(int)$x['product']->id,$initial['rows'])));
        $result=DB::transaction(function() use($request,$v,$chosen,$ids) {
            // Acquire existing product locks before opening a consistent-read snapshot.
            Product::query()->whereIn('id',$ids)->orderBy('id')->lockForUpdate()->get();
            $f=self::data()[$v['family']]??null;
            if(!$f || !hash_equals($f['token'],$v['snapshot'])) self::fail('تغيرت الإضافات أو المنتجات؛ حدّث الصفحة قبل الحفظ.');
            foreach($chosen as $pid) if(!isset($f['choices'][$pid]) || $f['choices'][$pid]['reason']) self::fail('منتج غير صالح للربط أو يحتاج مراجعة.');
            $source=$f['source'];
            $pending=[];$disable=[];$keep=[];$counts=['linked'=>0,'disabled'=>0,'revised'=>0];
            // Copies must happen before revisions/disable of their source.
            foreach($f['choices'] as $pid=>$c) {
                if($c['reason']) continue;
                $selected=in_array((int)$pid,$chosen,true);
                $p=$c['product'];$m=$c['item'];
                if(!$selected){if($c['active'])$disable[]=[$p,$m];continue;}
                if(!$m) {
                    if($source->is_default || (bool)$source->allow_quantity !== ((int)$source->max_quantity>1)) self::fail('مصدر الإضافة يستخدم إعدادات خاصة؛ راجع محرر المنتج.');
                    $this->invoke($request,$p,['operation'=>'copy','source_modifier_id'=>$source->id]);
                    $g=ModifierGroup::query()->where('code','TISH-BUILDER-'.$pid)->firstOrFail();
                    $m=$g->modifiers()->where('configuration->tish_copied_from',$source->id)->orderByDesc('id')->firstOrFail();
                    if($m->is_active) self::fail('نسخة جديدة غير متوقعة.');
                }
                if(!$c['active'])$pending[]=[$p,$m];else $keep[]=[$p,$m];
            }
            foreach($disable as [$p,$m]) {
                $this->invoke($request,$p,['operation'=>'disable','modifier_id'=>$m->id]);
                $cfg=$m->fresh()->configuration??[];$cfg['tish_central_link']=$f['key'];
                $m->update(['configuration'=>$cfg]);$counts['disabled']++;
            }
            foreach(array_merge($keep,$pending) as [$p,$m]) {
                $wasActive=(bool)$m->is_active;
                if($request->boolean('sync_price') && abs((float)$m->price_delta-(float)$v['price'])>0.0001) {
                    $m=$this->revise($request,$p,$m,(string)$v['price']);$counts['revised']++;
                }
                if(!$wasActive) {
                    $this->invoke($request,$p,['operation'=>'publish','modifier_id'=>$m->id,'confirm_publish'=>1]);
                    $counts['linked']++;
                }
                // Metadata only; immutable historical ingredient/price data remains untouched.
                $m=$m->fresh();
                $cfg=$m->configuration??[];
                $before=$cfg;

                $cfg['tish_central_link']=$f['key'];

                $centralImage=$source->configuration['tish_central_image']??null;

                if (self::validCentralImage($centralImage)) {

                    if (self::imageIdentity($m)
                        !=self::imageIdentity($source)) {

                        self::fail(
                            'لا يمكن نقل صورة بين إضافتين مختلفتين.'
                        );
                    }

                    $cfg=self::withCentralImage(
                        $cfg,$centralImage
                    );
                }

                if ($before!==$cfg) {
                    $m->update(['configuration'=>$cfg]);
                }
            }
            return $counts;
        });
        return redirect()->route('products.addons.index')->with('tish_addon_status',
            'تم الحفظ: ربط '.$result['linked'].'، تعطيل '.$result['disabled'].'، تحديث سعر '.$result['revised'].'.');
    }


    private static function validCentralImage($path): bool
    {
        return is_string($path) &&
            preg_match(
                '~^/assets/tish-paper/builder/[a-zA-Z0-9_-]+\.png$~D',
                $path
            ) === 1 &&
            is_file(public_path(ltrim($path,'/')));
    }

    private static function centralImagePath(Modifier $m): ?string
    {
        $cfg=$m->configuration??[];

        $path=$cfg['tish_central_image']
            ?? $cfg['tish_builder_layer']['image']
            ?? null;

        return self::validCentralImage($path)
            ? $path
            : null;
    }

    private static function withCentralImage(
        array $cfg,
        string $path
    ): array {

        $layer=$cfg['tish_builder_layer']??[];

        if (!is_array($layer)) {
            self::fail('إعدادات صورة الإضافة غير صالحة.');
        }

        // Preserve existing layer geometry.
        $layer=array_replace([
            'x'=>15,
            'y'=>40,
            'width'=>70,
            'height'=>15,
        ],$layer);

        $layer['image']=$path;

        $cfg['tish_builder_layer']=$layer;
        $cfg['tish_central_image']=$path;

        return $cfg;
    }



    // TISH-IMAGE-TOKEN-V25.1

    private static function imageToken(array $f): string
    {
        $normalize = function ($value) use (&$normalize) {

            if (!is_array($value)) {
                return $value;
            }

            if (!array_is_list($value)) {
                ksort($value, SORT_STRING);
            }

            foreach ($value as $key => $item) {
                $value[$key] = $normalize($item);
            }

            return $value;
        };

        $rows = [];

        foreach ($f['rows'] as $x) {

            $m = $x['m'];

            $cfg = $m->configuration ?? [];

            $key = (int)$x['product']->id
                .':'.(int)$m->id;

            $rows[$key] = [

                'modifier_id'=>(int)$m->id,

                'product_id'=>(int)$x['product']->id,

                'active'=>(bool)$x['active'],

                'modifier_active'=>(bool)$m->is_active,

                'replaced_by'=>$cfg['tish_replaced_by']??null,

                'central_image'=>$cfg['tish_central_image']??null,

                'layer'=>$cfg['tish_builder_layer']??null,

            ];
        }

        $choices = [];

        foreach ($f['choices'] as $pid=>$choice) {

            $choices[(int)$pid] = [

                'modifier_id'=>$choice['item']?->id,

                'active'=>(bool)$choice['active'],

                'reason'=>$choice['reason'],

            ];
        }

        ksort($rows,SORT_STRING);
        ksort($choices,SORT_NUMERIC);

        return hash(
            'sha256',
            json_encode(
                $normalize([
                    'family'=>$f['key'],
                    'source_id'=>(int)$f['source']->id,
                    'rows'=>$rows,
                    'choices'=>$choices,
                ]),
                JSON_THROW_ON_ERROR
            )
        );
    }



    // TISH-ADDON-IMAGE-ISOLATION-V25.2

    private static function imageIdentity(Modifier $m): array
    {
        $name=trim((string)($m->name_ar ?: $m->name));

        $name=preg_replace('/\s+/u',' ',$name);

        return [
            'name'=>mb_strtolower($name),
            'signature'=>self::signature($m),
        ];
    }

    private static function imageTargets(array $f): array
    {
        $source=$f['source'];
        $identity=self::imageIdentity($source);

        $members=[];
        $targets=[];

        foreach ($f['rows'] as $row) {

            $m=$row['m'];

            // Never cross addon definitions.
            if (self::imageIdentity($m)!=$identity) {

                self::fail(
                    'يوجد تداخل بين تعريفات الإضافات؛ تم إيقاف حفظ الصورة.'
                );
            }

            $members[(int)$m->id]=$m;

            $cfg=$m->configuration??[];

            if ($m->is_active &&
                empty($cfg['tish_replaced_by'])) {

                $targets[(int)$m->id]=$m;
            }
        }

        foreach ($f['choices'] as $choice) {

            $m=$choice['item']??null;

            if (!$m || $choice['reason']) {
                continue;
            }

            $id=(int)$m->id;

            if (!isset($members[$id]) ||
                self::imageIdentity($m)!=$identity) {

                self::fail(
                    'تم منع تحديث صورة إضافة مختلفة.'
                );
            }

            if (empty(
                $m->configuration['tish_replaced_by']
            )) {

                $targets[$id]=$m;
            }
        }

        if (empty(
            $source->configuration['tish_replaced_by']
        )) {

            $targets[(int)$source->id]=$source;
        }

        if (!$targets) {
            self::fail('لا توجد نسخة صالحة للإضافة.');
        }

        ksort($targets);

        return $targets;
    }

    private function saveCentralImage(Request $request)
    {
        self::authorizeActor($request->user());

        $v=$request->validate([
            'image_family'=>[
                'required','string',
                'regex:/^[a-f0-9]{64}:[a-f0-9]{64}$/'
            ],
            'central_image'=>[
                'required','file','image',
                'mimes:png,webp,jpg,jpeg',
                'max:2048',
                'dimensions:max_width=1600,max_height=1600'
            ],
        ]);

        [$key,$token]=explode(':',$v['image_family'],2);

        $initial=self::data()[$key]??null;

        if (!$initial ||
            !hash_equals(self::imageToken($initial),$token)) {

            self::fail('تغيرت بيانات الإضافة؛ حدّث الصفحة.');
        }

        if (!function_exists('imagecreatefromstring') ||
            !function_exists('imagepng')) {

            self::fail('معالجة الصور غير متوفرة على السيرفر.');
        }

        $dir=public_path('assets/tish-paper/builder');

        if (!is_dir($dir) || !is_writable($dir)) {
            self::fail('مجلد صور الإضافات غير قابل للكتابة.');
        }

        $image=@imagecreatefromstring(
            file_get_contents(
                $request->file('central_image')->getRealPath()
            )
        );

        if (!$image) {
            self::fail('تعذر قراءة الصورة المرفوعة.');
        }

        $filename='central-addon-'.
            bin2hex(random_bytes(16)).'.png';

        $file=$dir.'/'.$filename;

        $path='/assets/tish-paper/builder/'.$filename;

        try {

            imagealphablending($image,false);
            imagesavealpha($image,true);

            if (!imagepng($image,$file,6)) {
                self::fail('تعذر حفظ الصورة.');
            }

        } finally {
            imagedestroy($image);
        }

        $ids=array_unique(array_merge(
            array_keys($initial['choices']),
            array_map(
                fn($x)=>(int)$x['product']->id,
                $initial['rows']
            )
        ));

        try {

        $count=DB::transaction(function() use(
            $key,$token,$ids,$path
        ) {

            Product::query()
                ->whereIn('id',$ids)
                ->orderBy('id')
                ->lockForUpdate()
                ->get();

            $f=self::data()[$key]??null;

            if (!$f ||
                !hash_equals(self::imageToken($f),$token)) {

                self::fail(
                    'تغيرت بيانات الإضافة؛ حدّث الصفحة.'
                );
            }


            $targets=self::imageTargets($f);

            // No target may belong to another family.
            foreach (self::data() as $otherKey=>$other) {

                if ((string)$otherKey===(string)$key) {
                    continue;
                }

                foreach ($other['rows'] as $row) {

                    if (isset(
                        $targets[(int)$row['m']->id]
                    )) {

                        self::fail(
                            'تم اكتشاف تداخل بين الإضافات؛ لم يتم حفظ الصورة.'
                        );
                    }
                }
            }

            ksort($targets);

            $count=0;

            foreach ($targets as $id=>$candidate) {

                $m=Modifier::query()
                    ->lockForUpdate()
                    ->findOrFail($id);

                $cfg=$m->configuration??[];

                if (self::imageIdentity($m)
                    !=self::imageIdentity($f['source'])) {

                    self::fail(
                        'تم منع تغيير صورة إضافة أخرى.'
                    );
                }

                if (!empty($cfg['tish_replaced_by'])) {
                    self::fail(
                        'تغيرت نسخة الإضافة أثناء الحفظ.'
                    );
                }

                $m->update([
                    'configuration'=>self::withCentralImage(
                        $cfg,$path
                    )
                ]);

                $count++;
            }

            if (!isset(self::data()[$key])) {
                self::fail(
                    'تغير تعريف الإضافة بصورة غير متوقعة.'
                );
            }

            return $count;
        });

        } catch (\Throwable $e) {

            if (is_file($file)) {
                @unlink($file);
            }

            throw $e;
        }

        // Keep previous files because historical order
        // snapshots may still reference them.

        return redirect()
            ->route('products.addons.index')
            ->with(
                'tish_addon_status',
                'تم تحديث صورة الإضافة مركزيًا في '.
                $count.' نسخة دون تغيير الأسعار.'
            );
    }

}
