<?php

namespace App\Http\Controllers\Admin;

use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\Rule;
use Illuminate\Validation\ValidationException;

class TishSupplyCenterController
{
    private const LOCATION = 1;
    private const MATERIALS = [239,240];

    private function guard(Request $request): void
    {
        $user = $request->user();

        abort_unless(
            $user && $user->is_active && $user->isAdmin(),
            403
        );
    }

    private function types(): array
    {
        return array_values(array_unique(array_filter(
            (array) config('tish_packaging.service_types',[]),
            fn($v) => is_string($v) && $v !== ''
        )));
    }

    private function products()
    {
        return DB::table('products as p')
            ->leftJoin('categories as c','c.id','=','p.category_id')
            ->where('p.is_active',1)
            ->where('p.is_raw_material',0)
            ->whereNull('p.deleted_at')
            ->whereExists(function ($q) {
                $q->selectRaw('1')
                    ->from('restaurant_menu_items as m')
                    ->whereColumn('m.product_id','p.id')
                    ->where('m.location_id',self::LOCATION);
            })
            ->select(
                'p.id','p.name','p.name_ar',
                'p.category_id','c.name_ar as category'
            )
            ->orderBy('p.category_id')
            ->orderBy('p.id');
    }

    public function index(Request $request)
    {
        $this->guard($request);

        $id = (int)$request->query('material',240);

        abort_unless(
            in_array($id,self::MATERIALS,true),
            404
        );

        $materials = DB::table('products as p')
            ->leftJoin('inventories as i',function ($j) {
                $j->on('i.product_id','=','p.id')
                    ->where('i.location_id',self::LOCATION);
            })
            ->whereIn('p.id',self::MATERIALS)
            ->whereNull('p.deleted_at')
            ->where('p.is_raw_material',1)
            ->where('p.unit','piece')
            ->select(
                'p.id','p.name_ar','p.is_active',
                'i.quantity','i.unit_cost'
            )
            ->orderByDesc('p.id')
            ->get();

        $material = $materials->firstWhere('id',$id);

        abort_unless($material,404);

        $products = $this->products()->get();

        $groups = $products->groupBy(
            fn($p) => $p->category ?: 'أخرى'
        );

        $types = $this->types();

        $rule = DB::table('tish_supply_rule_sets')
            ->where('location_id',self::LOCATION)
            ->where('material_id',$id)
            ->first();

        $selected = $rule
            ? json_decode($rule->product_ids,true)
            : ($id === 240
                ? $products->whereIn('category_id',[1,2])
                    ->pluck('id')->all()
                : []);

        $selectedTypes = $rule
            ? json_decode($rule->service_types,true)
            : ($id === 240 ? $types : []);

        $qty = $rule->quantity ?? ($id === 240 ? 2 : 1);

        $linked = DB::table('location_products')
            ->where('location_id',self::LOCATION)
            ->where('product_id',$id)
            ->exists();

        return view('inventory.tish-supply-center',compact(
            'materials','material','groups','types',
            'selected','selectedTypes','qty','rule','linked'
        ));
    }

    public function save(Request $request)
    {
        $this->guard($request);

        // TISH-SUPPLY-CENTER-V24

        if ($request->has('rule_action')) {
            return $this->changeActivation($request);
        }

        $data = $request->validate([
            'material_id'=>[
                'required','integer',Rule::in(self::MATERIALS)
            ],
            'quantity'=>['required','integer','min:1','max:1000'],
            'product_ids'=>['required','array','min:1','max:250'],
            'product_ids.*'=>['required','integer','distinct'],
            'service_types'=>['required','array','min:1','max:20'],
            'service_types.*'=>[
                'required','string','distinct',
                Rule::in($this->types())
            ],
        ]);

        $id = (int)$data['material_id'];

        $ids = array_values(array_unique(
            array_map('intval',$data['product_ids'])
        ));

        $services = array_values($data['service_types']);

        sort($ids);
        sort($services);

        DB::transaction(function () use (
            $request,$data,$id,$ids,$services
        ) {

            $material = DB::table('products')
                ->where('id',$id)
                ->whereNull('deleted_at')
                ->lockForUpdate()->first();

            if (!$material ||
                !$material->is_raw_material ||
                $material->unit !== 'piece' ||
                $material->tracks_batch ||
                $material->tracks_expiry) {

                throw ValidationException::withMessages([
                    'material_id'=>'المستلزم غير صالح.'
                ]);
            }

            if ($this->products()->whereIn('p.id',$ids)
                ->count() !== count($ids)) {

                throw ValidationException::withMessages([
                    'product_ids'=>'بعض الأصناف غير متاحة في الفرع.'
                ]);
            }

            $query = DB::table('tish_supply_rule_sets')
                ->where('location_id',self::LOCATION)
                ->where('material_id',$id);

            $existing = (clone $query)->lockForUpdate()->first();

            if ($existing && $existing->enabled) {
                throw ValidationException::withMessages([
                    'material_id'=>'لا يمكن تعديل قاعدة مفعلة من شاشة المسودات.'
                ]);
            }

            $values = [
                'quantity'=>(int)$data['quantity'],
                'product_ids'=>json_encode($ids,JSON_THROW_ON_ERROR),
                'service_types'=>json_encode($services,JSON_THROW_ON_ERROR),
                'enabled'=>false,
                'updated_by'=>$request->user()->id,
                'updated_at'=>now(),
            ];

            if ($existing) {
                $query->update($values);
            } else {
                DB::table('tish_supply_rule_sets')->insert(
                    $values + [
                        'location_id'=>self::LOCATION,
                        'material_id'=>$id,
                        'created_by'=>$request->user()->id,
                        'created_at'=>now(),
                    ]
                );
            }
        });

        return redirect()
            ->route('tish.supply-center.index',['material'=>$id])
            ->with('success','تم حفظ مسودة القاعدة بنجاح.');
    }


    private function changeActivation(Request $request)
    {
        $this->guard($request);

        $data = $request->validate([
            'material_id'=>[
                'required','integer',
                Rule::in(self::MATERIALS)
            ],
            'rule_action'=>[
                'required',
                Rule::in(['enable','disable'])
            ],
        ]);

        $id = (int)$data['material_id'];

        $enable = $data['rule_action'] === 'enable';

        DB::transaction(function () use (
            $request,$id,$enable
        ) {

            $query = DB::table('tish_supply_rule_sets')
                ->where('location_id',self::LOCATION)
                ->where('material_id',$id);

            $rule = (clone $query)
                ->lockForUpdate()->first();

            if (!$rule) {
                throw ValidationException::withMessages([
                    'material_id'=>'احفظ قاعدة الاستهلاك أولاً.'
                ]);
            }

            if ($enable) {

                if (!config('tish_supply_center.enabled',false) ||
                    config('tish_gloves.enabled',false) ||
                    config('tish_packaging.enabled',false)) {

                    throw ValidationException::withMessages([
                        'material_id'=>'محرك الربط المركزي غير جاهز.'
                    ]);
                }

                $material = DB::table('products')
                    ->where('id',$id)
                    ->whereNull('deleted_at')
                    ->lockForUpdate()->first();

                if (!$material ||
                    !$material->is_raw_material ||
                    $material->unit !== 'piece' ||
                    $material->tracks_batch ||
                    $material->tracks_expiry) {

                    throw ValidationException::withMessages([
                        'material_id'=>'المستلزم غير صالح للاستهلاك.'
                    ]);
                }

                if (DB::table('restaurant_menu_items')
                    ->where('product_id',$id)->exists()) {

                    throw ValidationException::withMessages([
                        'material_id'=>'المستلزم مرتبط بالمنيو كمنتج بيع.'
                    ]);
                }

                $mapping = DB::table('location_products')
                    ->where('location_id',self::LOCATION)
                    ->where('product_id',$id)
                    ->lockForUpdate()->first();

                if (!$mapping || $mapping->is_available) {

                    throw ValidationException::withMessages([
                        'material_id'=>'راجع ارتباط المستلزم بالفرع وتوفره للبيع.'
                    ]);
                }

                $ids = json_decode(
                    $rule->product_ids,true,512,
                    JSON_THROW_ON_ERROR
                );

                $types = json_decode(
                    $rule->service_types,true,512,
                    JSON_THROW_ON_ERROR
                );

                if (!is_array($ids) || !$ids ||
                    !is_array($types) || !$types ||
                    array_diff($types,$this->types()) ||
                    $rule->quantity < 1 ||
                    $rule->quantity > 1000) {

                    throw ValidationException::withMessages([
                        'material_id'=>'إعداد القاعدة غير صالح.'
                    ]);
                }

                $ids = array_values(array_unique(
                    array_map('intval',$ids)
                ));

                if ($this->products()
                    ->whereIn('p.id',$ids)->count()
                    !== count($ids)) {

                    throw ValidationException::withMessages([
                        'product_ids'=>'بعض الأصناف غير متاحة في الفرع.'
                    ]);
                }

                if (DB::table('recipe_items')
                    ->where('ingredient_product_id',$id)
                    ->exists() ||

                    DB::table('modifier_ingredient_adjustments')
                    ->where('ingredient_product_id',$id)
                    ->exists()) {

                    throw ValidationException::withMessages([
                        'material_id'=>'يوجد تعريف استهلاك آخر للمستلزم؛ راجعه لمنع الخصم المكرر.'
                    ]);
                }

                $inventory = DB::table('inventories')
                    ->where('location_id',self::LOCATION)
                    ->where('product_id',$id)
                    ->lockForUpdate()->first();

                if (!$inventory ||
                    (float)$inventory->unit_cost <= 0) {

                    throw ValidationException::withMessages([
                        'material_id'=>'يجب تسجيل تكلفة المستلزم أولاً.'
                    ]);
                }

                // Activate for inventory operations only.
                // Do not enable the location selling flag.
                DB::table('products')
                    ->where('id',$id)
                    ->update([
                        'is_active'=>1,
                        'updated_at'=>now()
                    ]);

                $stock = app(
                    \App\Services\Inventory\TishUsableStockService::class
                )->inspect(self::LOCATION,$id);

                if ((float)$stock['available'] <
                    (float)$rule->quantity) {

                    throw ValidationException::withMessages([
                        'material_id'=>'المخزون المتاح غير كافٍ لتفعيل القاعدة.'
                    ]);
                }
            }

            $query->update([
                'enabled'=>$enable,
                'updated_by'=>$request->user()->id,
                'updated_at'=>now(),
            ]);
        });

        return redirect()
            ->route('tish.supply-center.index',[
                'material'=>$id
            ])
            ->with(
                'success',
                $enable
                    ? 'تم تفعيل الاستهلاك التلقائي للمستلزم.'
                    : 'تم تعطيل القاعدة للطلبات الجديدة.'
            );
    }

}
