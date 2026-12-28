<?php

namespace App\Http\Controllers\Restaurant;

use App\Http\Controllers\Controller;
use App\Http\Requests\Restaurant\StoreRestaurantMenuItemRequest;
use App\Http\Requests\Restaurant\UpdateRestaurantMenuItemRequest;
use App\Models\Category;
use App\Models\LocationProduct;
use App\Models\Product;
use App\Models\RestaurantMenuItem;
use App\Services\Restaurant\RestaurantContextService;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Storage;
use Illuminate\Validation\ValidationException;

class RestaurantMenuController extends Controller
{
    public function __construct(
        private readonly RestaurantContextService $context,
    ) {
    }

    public function index(Request $request)
    {
        $location = $this->context->resolveLocation(
            $request->user(),
            $request->integer('location_id') ?: null
        );

        $locations = $this->context->selectableLocations($request->user());

        $missingProductCount = RestaurantMenuItem::query()
            ->forLocation($location->id)
            ->whereDoesntHave('product')
            ->count();

        $query = RestaurantMenuItem::query()
            ->forLocation($location->id)
            ->whereHas('product')
            ->with([
                'product.category:id,name,name_ar',
                'product.locationProducts' => fn ($locationProducts) =>
                    $locationProducts->where('location_id', $location->id),
            ]);


        // TISH-MENU-DELETE-FIX-V510544
        if ($request->input('status') === 'archived') {
            $query->whereNotNull('menu_archived_at');
        } else {
            $query->whereNull('menu_archived_at');
        }

        if ($request->filled('q')) {
            $term = trim((string) $request->input('q'));

            $query->where(function (Builder $menu) use ($term) {
                $menu
                    ->where('display_name', 'like', "%{$term}%")
                    ->orWhere('display_name_ar', 'like', "%{$term}%")
                    ->orWhereHas('product', function (Builder $product) use ($term) {
                        $product
                            ->where('name', 'like', "%{$term}%")
                            ->orWhere('name_ar', 'like', "%{$term}%")
                            ->orWhere('sku', 'like', "%{$term}%")
                            ->orWhere('barcode', 'like', "%{$term}%");
                    });
            });
        }

        if ($request->filled('category_id')) {
            $query->whereHas(
                'product',
                fn (Builder $product) => $product->where('category_id', $request->integer('category_id'))
            );
        }

        if ($request->filled('status')) {
            $status = $request->string('status')->toString();

            if ($status === 'active') {
                $query->where('is_active', true);
            } elseif ($status === 'inactive') {
                $query->where('is_active', false);
            } elseif ($status === 'available') {
                $query->whereHas('product.locationProducts', fn (Builder $locationProducts) =>
                    $locationProducts
                        ->where('location_id', $location->id)
                        ->where('is_available', true)
                );
            } elseif ($status === 'unavailable') {
                $query->whereDoesntHave('product.locationProducts', fn (Builder $locationProducts) =>
                    $locationProducts->where('location_id', $location->id)
                        ->where('is_available', true)
                );
            } elseif ($status === 'takeaway') {
                $query->where('is_takeaway_item', true);
            }
        }

        $menuItems = $query
            ->orderBy('sort_order')
            ->orderBy('id')
            ->paginate(24)
            ->withQueryString();

        $categories = Category::query()
            ->active()
            ->whereHas('products.restaurantMenuItems', fn (Builder $menuItems) =>
                $menuItems->where('location_id', $location->id)
            )
            ->orderBy('sort_order')
            ->orderBy('name')
            ->get(['id', 'name', 'name_ar']);

        $availableProducts = Product::query()
            ->active()
            ->where('is_raw_material', false)
            ->whereHas('locationProducts', fn (Builder $locationProducts) =>
                $locationProducts->where('location_id', $location->id)
            )
            ->whereDoesntHave('restaurantMenuItems', fn (Builder $menuItems) =>
                $menuItems->where('location_id', $location->id)
            )
            ->with([
                'category:id,name,name_ar',
                'locationProducts' => fn ($locationProducts) =>
                    $locationProducts->where('location_id', $location->id),
            ])
            ->orderBy('name')
            ->get([
                'id',
                'category_id',
                'name',
                'name_ar',
                'sku',
                'image',
                'base_selling_price',
            ]);

        $newShown = MenuNewItemsController::shown();
        $newItems = RestaurantMenuItem::query()->with('product')->has('product')->where('location_id', $location->id)
            ->where('new_until', '>', now())->orderBy('new_until')->orderBy('id')->get();

        return view('restaurant.menu.index', compact(
            'newShown',
            'newItems',
            'location',
            'locations',
            'menuItems',
            'missingProductCount',
            'categories',
            'availableProducts',
        ));
    }

    public function store(StoreRestaurantMenuItemRequest $request)
    {
        $location = $this->context->resolveLocation(
            $request->user(),
            $request->integer('location_id') ?: null
        );

        $data = $request->validated();

        $product = Product::query()
            ->active()
            ->where('is_raw_material', false)
            ->whereKey($data['product_id'])
            ->whereHas('locationProducts', fn (Builder $locationProducts) =>
                $locationProducts->where('location_id', $location->id)
            )
            ->firstOrFail();

        if ($product->restaurantMenuItems()->where('location_id', $location->id)->exists()) {
            throw ValidationException::withMessages([
                'product_id' => 'هذا المنتج موجود بالفعل في منيو هذا الفرع.',
            ]);
        }

        DB::transaction(function () use ($request, $data, $product, $location) {
            $menuItem = new RestaurantMenuItem();

            $menuItem->fill([
                'location_id' => $location->id,
                'product_id' => $product->id,
                'display_name' => $data['display_name'] ?? null,
                'display_name_ar' => $data['display_name_ar'] ?? null,
                'description' => $data['description'] ?? null,
                'sort_order' => (int) ($data['sort_order'] ?? 0),
                'is_active' => $request->boolean('is_active', true),
                'show_in_pos' => $request->boolean('show_in_pos', true),
                'show_in_qr' => $request->boolean('show_in_qr', true),
                'show_in_delivery' => $request->boolean('show_in_delivery', true),
                'is_takeaway_item' => $request->boolean('is_takeaway_item'),
                'inventory_mode' => $data['inventory_mode'] ?? 'auto',
                // TISH-MENU-PREPARATION-V29127321
                ...($request->has('requires_kitchen') ? [
                    'requires_kitchen' => $request->boolean('requires_kitchen'),
                ] : []),
            ]);

            $menuItem->announceAsNew($request->boolean('is_new', true));

            if ($request->hasFile('image')) {
                $menuItem->image = $request->file('image')->store('restaurant-menu', 'public');
            }

            $menuItem->save();

            $locationProduct = LocationProduct::query()
                ->where('location_id', $location->id)
                ->where('product_id', $product->id)
                ->firstOrFail();

            // Blank restores inheritance; an omitted field preserves the existing override.
            if (array_key_exists('selling_price', $data)) {
                $locationProduct->local_selling_price = $data['selling_price'];
            }
            $locationProduct->is_available = $request->boolean('is_available', true);
            $locationProduct->save();
        });

        return redirect()
            ->route('restaurant.menu.index', ['location_id' => $location->id])
            ->with('success', 'تمت إضافة الصنف إلى منيو هذا الفرع بنجاح.');
    }

    public function update(UpdateRestaurantMenuItemRequest $request, RestaurantMenuItem $menuItem)
    {
        $location = $this->context->resolveLocation(
            $request->user(),
            $request->integer('location_id') ?: null
        );

        $this->ensureMenuItemAtLocation($menuItem, $location->id);
        $data = $request->validated();

        DB::transaction(function () use ($request, $data, $menuItem, $location) {
            $menuItem->fill([
                'display_name' => $data['display_name'] ?? null,
                'display_name_ar' => $data['display_name_ar'] ?? null,
                'description' => $data['description'] ?? null,
                'sort_order' => (int) ($data['sort_order'] ?? 0),
                'is_active' => $request->boolean('is_active'),
                'show_in_pos' => $request->boolean('show_in_pos'),
                'show_in_qr' => $request->boolean('show_in_qr'),
                'show_in_delivery' => $request->boolean('show_in_delivery'),
                'is_takeaway_item' => $request->boolean('is_takeaway_item'),
                'inventory_mode' => $data['inventory_mode'] ?? 'auto',
                // TISH-MENU-PREPARATION-V29127321
                ...($request->has('requires_kitchen') ? [
                    'requires_kitchen' => $request->boolean('requires_kitchen'),
                ] : []),
            ]);

            if ($request->has('is_new')) {
                $menuItem->announceAsNew($request->boolean('is_new'));
            }

            if ($request->hasFile('image')) {
                $this->deleteMenuImage($menuItem);
                $menuItem->image = $request->file('image')->store('restaurant-menu', 'public');
            } elseif ($request->boolean('remove_image')) {
                $this->deleteMenuImage($menuItem);
                $menuItem->image = null;
            }

            $menuItem->save();

            $locationProduct = LocationProduct::query()
                ->where('location_id', $location->id)
                ->where('product_id', $menuItem->product_id)
                ->firstOrFail();

            // Blank restores inheritance; an omitted field preserves the existing override.
            if (array_key_exists('selling_price', $data)) {
                $locationProduct->local_selling_price = $data['selling_price'];
            }
            $locationProduct->is_available = $request->boolean('is_available');
            $locationProduct->save();
        });

        return redirect()
            ->route('restaurant.menu.index', ['location_id' => $location->id])
            ->with('success', 'تم تحديث صنف المنيو بنجاح.');
    }

    public function toggleAvailability(Request $request, RestaurantMenuItem $menuItem)
    {
        abort_unless($request->user()?->can('restaurant_menu.manage'), 403);

        $validated = $request->validate([
            'location_id' => ['nullable', 'integer', 'exists:locations,id'],
        ]);

        $location = $this->context->resolveLocation(
            $request->user(),
            isset($validated['location_id'])
                ? (int) $validated['location_id']
                : null
        );

        $this->ensureMenuItemAtLocation($menuItem, $location->id);

        $locationProduct = LocationProduct::query()
            ->where('location_id', $location->id)
            ->where('product_id', $menuItem->product_id)
            ->firstOrFail();

        $locationProduct->update([
            'is_available' => ! $locationProduct->is_available,
        ]);

        return back()->with(
            'success',
            $locationProduct->is_available
                ? 'الصنف متاح للبيع الآن.'
                : 'تم إيقاف الصنف مؤقتًا في هذا الفرع.'
        );
    }

    public function toggleStatus(Request $request, RestaurantMenuItem $menuItem)
    {
        abort_unless($request->user()?->can('restaurant_menu.manage'), 403);

        $validated = $request->validate([
            'location_id' => ['nullable', 'integer', 'exists:locations,id'],
        ]);

        $location = $this->context->resolveLocation(
            $request->user(),
            isset($validated['location_id'])
                ? (int) $validated['location_id']
                : null
        );

        $this->ensureMenuItemAtLocation($menuItem, $location->id);

        $menuItem->update([
            'is_active' => ! $menuItem->is_active,
        ]);

        return back()->with('success', 'تم تحديث حالة صنف المنيو لهذا الفرع.');
    }


    // TISH-MENU-CENTER-V51051
    public function manageVisibility(
        Request $request,
        RestaurantMenuItem $menuItem
    ) {
        abort_unless(
            $request->user()?->can('restaurant_menu.manage'),
            403
        );

        $data=$request->validate([
            'location_id'=>'required|integer|exists:locations,id',
            'is_active'=>'required|boolean',
            'is_available'=>'required|boolean',
            'show_in_pos'=>'required|boolean',
            'show_in_qr'=>'required|boolean',
            'show_in_delivery'=>'required|boolean',

            'show_as_addon_qr'=>'required|boolean',
            'show_as_addon_pos'=>'required|boolean',
            'expected_state'=>'required|string|size:64',

        ]);

        $location=$this->context->resolveLocation(
            $request->user(),
            (int)$data['location_id']
        );

        $this->ensureMenuItemAtLocation(
            $menuItem,$location->id
        );

        DB::transaction(function() use($menuItem,$data,$location){

            $item=RestaurantMenuItem::query()
                ->where('location_id',$location->id)
                ->lockForUpdate()
                ->findOrFail($menuItem->id);

            $lp=LocationProduct::query()
                ->where('location_id',$location->id)
                ->where('product_id',$item->product_id)
                ->lockForUpdate()
                ->firstOrFail();

            $state=[
                (int)$item->is_active,
                (int)$lp->is_available,
                (int)$item->show_in_pos,
                (int)$item->show_in_qr,
                (int)$item->show_in_delivery
            ];


            // TISH-ADDON-VISIBILITY-V51054
            $state[]=(int)$item->show_as_addon_qr;
            $state[]=(int)$item->show_as_addon_pos;

            if(!hash_equals(
                hash('sha256',json_encode($state)),
                $data['expected_state']
            ))
{
                throw ValidationException::withMessages([
                    'visibility'=>'تغيرت إعدادات المنتج. حدّث الصفحة قبل إعادة المحاولة.'
                ]);
            }

            $item->update([
                'is_active'=>(bool)$data['is_active'],
                'show_in_pos'=>(bool)$data['show_in_pos'],
                'show_in_qr'=>(bool)$data['show_in_qr'],
                'show_in_delivery'=>(bool)$data['show_in_delivery'],
            ]);


            $lp->update([
                'is_available'=>(bool)$data['is_available']
            ]);

            DB::table('restaurant_menu_items')
                ->where('id',$item->id)
                ->where('location_id',$location->id)
                ->update([
                    'show_as_addon_qr'=>(bool)$data['show_as_addon_qr'],
                    'show_as_addon_pos'=>(bool)$data['show_as_addon_pos'],
                    'updated_at'=>now()
                ]);

        });

        return back()->with(
            'success',
            'تم حفظ إعدادات ظهور وتوفر المنتج بنجاح.'
        );
    }


    // TISH-MENU-LIFECYCLE-V51052
    public function manageLifecycle(
        Request $request,
        RestaurantMenuItem $menuItem
    ) {
        $actor = $request->user();

        abort_unless(
            $actor && $actor->can('restaurant_menu.manage'),
            403
        );

        $data = $request->validate([
            'location_id' => 'required|integer|exists:locations,id',
            'operation' => 'required|in:remove,archive,restore',
            'expected_active' => 'required|boolean',
            'confirmed' => 'accepted',
        ]);

        $location = $this->context->resolveLocation(
            $actor,
            (int)$data['location_id']
        );

        $this->ensureMenuItemAtLocation(
            $menuItem,
            $location->id
        );

        if ($data['operation'] === 'archive') {
            abort_unless(
                method_exists($actor,'isAdmin')
                && $actor->isAdmin()
                && $actor->can('products.update'),
                403,
                'أرشفة الكتالوج متاحة لمدير النظام المخول فقط.'
            );
        }

        DB::transaction(function () use (
            $menuItem,$location,$data
        ) {
            $product = Product::query()
                ->lockForUpdate()
                ->findOrFail($menuItem->product_id);

            $item = RestaurantMenuItem::query()
                ->where('location_id',$location->id)
                ->lockForUpdate()
                ->findOrFail($menuItem->id);

            if (
                (bool)$item->is_active
                !== (bool)$data['expected_active']
            ) {
                throw ValidationException::withMessages([
                    'lifecycle' =>
                        'تغيرت حالة المنتج. حدّث الصفحة أولاً.'
                ]);
            }


            if ($data['operation'] === 'restore') {

                DB::table('restaurant_menu_items')
                    ->where('id',$item->id)
                    ->where('location_id',$location->id)
                    ->update([
                        'menu_archived_at'=>null,
                        'is_active'=>false,
                        'updated_at'=>now()
                    ]);

                return;
            }

            if ($data['operation'] === 'remove') {

                DB::table('restaurant_menu_items')
                    ->where('id',$item->id)
                    ->where('location_id',$location->id)
                    ->update([
                        'is_active'=>false,
                        'menu_archived_at'=>now(),
                        'updated_at'=>now()
                    ]);

                return;
            }


            $productId = (int)$product->id;

            $openOrders = DB::table('order_items')
                ->join(
                    'orders',
                    'orders.id',
                    '=',
                    'order_items.order_id'
                )
                ->where('order_items.product_id',$productId)
                ->whereNotIn(
                    'orders.status',
                    ['completed','cancelled']
                )
                ->exists();

            if ($openOrders) {
                throw ValidationException::withMessages([
                    'lifecycle' =>
                        'المنتج مرتبط بطلبات غير مغلقة. استخدم الإزالة من المنيو بدلاً من الأرشفة.'
                ]);
            }

            $hasStock = DB::table('inventories')
                ->where('product_id',$productId)
                ->where(function($q){
                    $q->where('quantity','!=',0)
                      ->orWhere('reserved_quantity','!=',0)
                      ->orWhere('damaged_quantity','!=',0)
                      ->orWhere('in_transit_quantity','!=',0);
                })
                ->exists();

            if ($hasStock) {
                throw ValidationException::withMessages([
                    'lifecycle' =>
                        'يوجد رصيد مخزني للمنتج. يمكن إخفاؤه دون أرشفته.'
                ]);
            }

            $pending = DB::table(
                'order_inventory_consumptions as c'
            )
                ->where(function($q) use($productId){
                    $q->where('c.stock_product_id',$productId)
                      ->orWhere('c.sold_product_id',$productId);
                })
                ->where('c.inventory_mode','pos_deferred')
                ->whereNull('c.restored_at')
                ->where('c.consumed_quantity', '>', 0)
                // Settlements only exist once the reconciliation module is
                // installed; before that every deferred quantity is pending.
                ->when(\Illuminate\Support\Facades\Schema::hasTable(
                    'inventory_reconciliation_deferred_settlements'
                ), fn ($q) => $q->whereRaw(
                    'c.consumed_quantity > COALESCE((
                        SELECT SUM(s.settled_quantity)
                        FROM inventory_reconciliation_deferred_settlements s
                        WHERE s.consumption_id = c.id
                        AND s.location_id = c.location_id
                        AND s.product_id = c.stock_product_id
                    ), 0)'
                ))
                ->exists();

            if ($pending) {
                throw ValidationException::withMessages([
                    'lifecycle' =>
                        'يوجد استهلاك مخزني معلق لهذا المنتج.'
                ]);
            }

            $ingredient = DB::table('recipe_items')
                ->join(
                    'recipes',
                    'recipes.id',
                    '=',
                    'recipe_items.recipe_id'
                )
                ->where(
                    'recipe_items.ingredient_product_id',
                    $productId
                )
                ->where('recipes.is_active',1)
                ->whereNull('recipes.deleted_at')
                ->exists();

            $modifier = DB::table(
                'modifier_ingredient_adjustments'
            )
                ->where(
                    'ingredient_product_id',
                    $productId
                )
                ->exists();

            if ($ingredient || $modifier) {
                throw ValidationException::withMessages([
                    'lifecycle' =>
                        'المنتج مرتبط بمكونات أو إضافات. راجع الربط قبل الأرشفة.'
                ]);
            }

            if (
                \Illuminate\Support\Facades\Schema::hasTable(
                    'tish_product_addon_links'
                )
                && DB::table('tish_product_addon_links')
                    ->where('state','active')
                    ->where(function($q) use($productId){
                        $q->where('source_product_id',$productId)
                          ->orWhere('parent_product_id',$productId);
                    })
                    ->exists()
            ) {
                throw ValidationException::withMessages([
                    'lifecycle' =>
                        'المنتج مرتبط بإضافات منشورة. عطّل الروابط أولاً.'
                ]);
            }

            // Catalog-wide SoftDelete.
            // Preserve historical and financial records.

            $product->delete();

        });

        return back()->with(
            'success',
            $data['operation']==='archive'
                ? 'تمت أرشفة المنتج مع الاحتفاظ بسجلاته السابقة.'

                : ($data['operation']==='restore'
                    ? 'تمت استعادة الصنف إلى إدارة المنيو. يمكنك تفعيله الآن.'
                    : 'تمت إزالة الصنف من المنيو بنجاح. يمكنك استعادته من الأصناف المحذوفة.')
        );
    }


    // TISH-MENU-BULK-V51053
    public function bulkManage(Request $request)
    {
        abort_unless(
            $request->user()?->can('restaurant_menu.manage'),
            403
        );

        $data=$request->validate([
            'location_id'=>'required|integer|exists:locations,id',
            'items'=>'required|array|min:1|max:100',
            'items.*'=>'required|integer|distinct',
            'operation'=>'required|in:hide,enable,pause,resume,pos_off,pos_on,qr_off,qr_on,delivery_off,delivery_on',
            'confirmed'=>'accepted',
        ]);

        $location=$this->context->resolveLocation(
            $request->user(),
            (int)$data['location_id']
        );

        $ids=array_map('intval',$data['items']);
        sort($ids);

        $result=DB::transaction(function() use(
            $ids,$location,$data
        ){

            $items=RestaurantMenuItem::query()
                ->where('location_id',$location->id)
                ->whereIn('id',$ids)
                ->orderBy('id')
                ->lockForUpdate()
                ->get();

            abort_unless(
                $items->count()===count($ids),
                403
            );

            $result=[];

            foreach($items as $item){

                $this->ensureMenuItemAtLocation(
                    $item,$location->id
                );

                $product=Product::query()
                    ->findOrFail($item->product_id);

                $lp=LocationProduct::query()
                    ->where('location_id',$location->id)
                    ->where('product_id',$item->product_id)
                    ->lockForUpdate()
                    ->firstOrFail();

                switch($data['operation']){

                    case 'hide':
                        $item->is_active=false;
                        break;

                    case 'enable':
                        $item->is_active=true;
                        break;

                    case 'pause':
                        $lp->is_available=false;
                        break;

                    case 'resume':
                        $lp->is_available=true;
                        break;

                    case 'pos_off':
                        $item->show_in_pos=false;
                        break;

                    case 'pos_on':
                        $item->show_in_pos=true;
                        break;

                    case 'qr_off':
                        $item->show_in_qr=false;
                        break;

                    case 'qr_on':
                        $item->show_in_qr=true;
                        break;

                    case 'delivery_off':
                        $item->show_in_delivery=false;
                        break;

                    case 'delivery_on':
                        $item->show_in_delivery=true;
                        break;
                }

                if($item->isDirty()) $item->save();
                if($lp->isDirty()) $lp->save();

                $state=[
                    (int)$item->is_active,
                    (int)$lp->is_available,
                    (int)$item->show_in_pos,
                    (int)$item->show_in_qr,
                    (int)$item->show_in_delivery
                ];

                $result[]=[
                    'id'=>(int)$item->id,
                    'product_active'=>(bool)$product->is_active,
                    'active'=>$state[0],
                    'available'=>$state[1],
                    'pos'=>$state[2],
                    'qr'=>$state[3],

                    'delivery'=>$state[4],
                    'addonQr'=>(int)$item->show_as_addon_qr,
                    'addonPos'=>(int)$item->show_as_addon_pos,
                    'snapshot'=>hash(
                        'sha256',json_encode(array_merge(
                            $state,
                            [
                                (int)$item->show_as_addon_qr,
                                (int)$item->show_as_addon_pos
                            ]
                        ))
                    )

                ];
            }

            return $result;
        },3);

        return response()->json([
            'success'=>true,
            'message'=>'تم تحديث إعدادات '.count($result).' صنف بنجاح.',
            'items'=>$result
        ]);
    }

    private function ensureMenuItemAtLocation(RestaurantMenuItem $menuItem, int $locationId): void
    {
        abort_unless(
            (int) $menuItem->location_id === $locationId,
            403,
            'هذا الصنف لا يخص الفرع الحالي.'
        );


        if ($menuItem->menu_archived_at !== null) {

            $route = request()->route()?->getName();

            abort_unless(
                $route === 'restaurant.menu.manage-lifecycle',
                422,
                'استعد الصنف من المحذوفات أولاً قبل تعديله أو تفعيله.'
            );
        }

        $allowed = $menuItem->product()
            ->whereHas('locationProducts', fn (Builder $locationProducts) =>
                $locationProducts->where('location_id', $locationId)
            )
            ->exists();

        abort_unless($allowed, 403, 'المنتج غير مرتبط بالفرع الحالي.');
    }

    private function deleteMenuImage(RestaurantMenuItem $menuItem): void
    {
        if ($menuItem->image && Storage::disk('public')->exists($menuItem->image)) {
            Storage::disk('public')->delete($menuItem->image);
        }
    }
}
