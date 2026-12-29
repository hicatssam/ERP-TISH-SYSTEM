<?php

namespace App\Http\Controllers\Admin;

use App\Enums\ProductType;
use App\Http\Controllers\Controller;
use App\Http\Requests\Admin\StoreProductRequest;
use App\Http\Requests\Admin\UpdateProductRequest;
use App\Models\Brand;
use App\Models\Category;
use App\Models\Location;
use App\Models\Product;
use App\Models\Unit;
use App\Models\User;
use App\Services\ModuleService;
use App\Services\ProductCodeService;
use App\Services\Restaurant\DishMotionService;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Relations\Relation;
use Illuminate\Http\Request;
use Illuminate\Http\UploadedFile;
use League\Flysystem\FilesystemException;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Str;
use Illuminate\Validation\ValidationException;
use App\Notifications\ProductCreatedNotification;
use App\Services\Notifications\NotificationDispatcher;

class ProductController extends Controller
{
    public function __construct(
        private readonly ProductCodeService $codes,
        private readonly ModuleService $modules,
    ) {
    }

    public function index(Request $request)
    {
        $user = $request->user();
        $isAdmin = $this->isSystemAdmin($user);

        // Persist only catalog filter state, not unrelated request parameters.
        $filterKeys = ['q', 'category_id', 'status', 'location_id', 'page'];
        $stateKey = 'products.list.filters.'.$user->id;
        if ($request->boolean('reset_filters')) {
            $request->session()->forget($stateKey);
            return redirect()->route('products.index');
        }
        if (!array_intersect($filterKeys, array_keys($request->query()))) {
            $saved = $this->cleanProductListFilters($request->session()->get($stateKey, []));
            if ($saved !== []) {
                $request->session()->reflash();
                return redirect()->route('products.index', $saved);
            }
        }
        $filters = $this->cleanProductListFilters($request->only($filterKeys));
        $request->session()->put($stateKey, $filters);

        $query = Product::query()
            ->with([
                'category',
                'brand',
                'unitDefinition',
                'locationProducts.location',
            ])
            ->withCount('variants');

        if (! $isAdmin) {
            $location = $this->managedBranch($user);
            $query
                ->whereHas('locationProducts', fn (Builder $locationProducts) => $this->constrainLocationProducts($locationProducts, (int) $location->id))
                ->with([
                    'locationProducts' => fn (Relation $locationProducts) =>
                        $this->constrainLocationProducts($locationProducts, (int) $location->id)->with('location'),
                ]);
        }

        if ($request->filled('q')) {
            $term = trim((string) $request->input('q'));
            $query->where(function (Builder $filter) use ($term) {
                $filter->where('name', 'like', "%{$term}%")
                    ->orWhere('name_ar', 'like', "%{$term}%")
                    ->orWhere('sku', 'like', "%{$term}%")
                    ->orWhere('barcode', 'like', "%{$term}%");
            });
        }

        if ($request->filled('category_id')) {
            $query->where(
                'category_id',
                $request->integer('category_id')
            );
        }

        if ($request->filled('status')) {
            $query->where(
                'is_active',
                $request->input('status') === 'active'
            );
        }

        if ($isAdmin && $request->filled('location_id')) {
            $locationId = $request->integer('location_id');

            $query->whereHas(
                'locationProducts',
                fn (Builder $locationProducts) =>
                    $locationProducts
                        ->where('location_id', $locationId)
                        ->where('is_available', true)
            );
        }

        // Stable system-wide management order: first-added product first.
        // URL query parameters (including old bookmarked ?sort=...) cannot override it.
        $query->orderBy('created_at', 'asc')->orderBy('id', 'asc');

        $products = $query
            ->paginate(25)
            ->appends($request->except(['sort', 'page']));
        if ($products->currentPage() > $products->lastPage()) {
            $filters['page'] = $products->lastPage();
            $request->session()->put($stateKey, $filters);
            $request->session()->reflash();
            return redirect()->route('products.index', $filters);
        }
        $categories = Category::query()->active()->orderBy('sort_order')->get();
        $brands = collect();
        $variantsEnabled = true;

        $filterLocations = $isAdmin
            ? $this->activeProductLocations()
            : collect();

        /*
         * Product creation lives in a modal on the products index.
         * Keep list/filter data separate from creation form data so the
         * existing catalog listing behaviour is not changed.
         */
        [
            $createCategories,
            $locations,
            $managedLocation,
            $canManageLocations,
        ] = $this->formLocationData($user);

        $units = Unit::query()
            ->active()
            ->orderBy('sort_order')
            ->orderBy('name')
            ->get();

        return view('admin.products.index', compact(
            'products',
            'categories',
            'createCategories',
            'brands',
            'variantsEnabled',
            'filterLocations',
            'locations',
            'managedLocation',
            'canManageLocations',
            'units',
            'isAdmin'
        ));
    }

    public function create(Request $request)
    {
        $user = $request->user();
        [$categories, $locations, $managedLocation, $canManageLocations] = $this->formLocationData($user);
        $units = Unit::query()->active()->orderBy('sort_order')->orderBy('name')->get();
        $brands = collect();
        $variantsEnabled = true;

        return view('admin.products.create', compact(
            'categories', 'locations', 'managedLocation', 'canManageLocations',
            'units', 'brands', 'variantsEnabled'
        ));
    }

    public function store(StoreProductRequest $request, DishMotionService $motions)
    {
        $data = $request->validated();
        $motions->validate($request);

        // TISH-DESCRIPTION-EN-SAVE-V2
        $data['description_en'] = $request->validate([
            'description_en' => ['nullable', 'string', 'max:3000'],
        ])['description_en'] ?? null;


        // TISH-DISPLAY-INGREDIENTS-V1
        if ($request->exists('ingredients_ar') || $request->exists('ingredients_en')) {
            $data = array_merge($data, $request->validate([
                'ingredients_ar' => ['nullable', 'string', 'max:2000'],
                'ingredients_en' => ['nullable', 'string', 'max:2000'],
            ]));
        }

        $user = $request->user();
        $isAdmin = $this->isSystemAdmin($user);
        $locationIds = $isAdmin
            ? $this->validatedAdminLocationIds(
                $request->input('location_ids', [])
            )
            : [(int) $this->managedBranch($user)->id];

        $this->ensureCategoryAvailableToUser((int) $data['category_id'], $user);

        $data['brand_id'] = null;
        $data['is_raw_material'] = $request->boolean('is_raw_material');

        $this->normalizeCatalogFields($data, $request);
        unset($data['location_id']);

        if ($request->hasFile('image')) {
            $data['image'] = $this->storeProductImage($request->file('image'));
        }
        $data = array_merge($data, $motions->changes($request));

        $product = DB::transaction(function () use ($data, $locationIds) {
            $product = new Product();
            $product->fill($data);
            $product->sku = $this->codes->generateProductSku();
            $product->barcode = $this->codes->generateEan13();
            $product->save();
            $this->syncProductLocations($product, $locationIds, false);
            return $product;
        });

        NotificationDispatcher::notifyByPermissions(
            new ProductCreatedNotification($product),
            ['products.view', 'products.update', 'inventory.view'],
            $locationIds,
            ['products.view_all_locations', 'inventory.view_all_locations'],
            $user->id,
        );

        $message = "تم إنشاء المنتج بنجاح. SKU: {$product->sku} — الباركود: {$product->barcode}";

        if ($product->isVariantProduct() && $user->can('products.update')) {
            return redirect()->route('products.variants.create', $product)
                ->with('success', $message . ' أضف المتغيرات الآن.');
        }

        return redirect()->route('products.index', $this->productListReturnFilters($request))->with('success', $message);
    }

    public function show(Request $request, Product $product)
    {
        $user = $request->user();
        $this->ensureProductAccess($product, $user);

        $relations = [
            'category', 'brand', 'unitDefinition',
            'variants.size', 'variants.color', 'variants.attributeValues.attribute',
        ];

        $canViewSupplierData = $this->isSystemAdmin($user)
            || $user->can('suppliers.view')
            || $user->can('purchase_orders.create');

        if ($canViewSupplierData) {
            $relations[] = 'supplierProducts.supplier';
            $relations[] = 'supplierProducts.currency';
            $relations[] = 'supplierProducts.purchaseUnit';
        }

        if ($this->isSystemAdmin($user)) {
            $relations[] = 'locationProducts.location';
            $product->load($relations);
        } else {
            $location = $this->managedBranch($user);
            $product->load(array_merge($relations, [
                'locationProducts' => fn (Relation $locationProducts) =>
                    $this->constrainLocationProducts($locationProducts, (int) $location->id)->with('location'),
            ]));
        }

        $variantsEnabled = true;
        return view('admin.products.show', compact(
            'product',
            'variantsEnabled',
            'canViewSupplierData'
        ));
    }

    public function edit(Request $request, Product $product)
    {
        $user = $request->user();
        $this->ensureProductAccess($product, $user);

        $categories = Category::query()->active();
        $locations = collect();
        $managedLocation = null;
        $selectedLocationIds = [];
        $canManageLocations = $this->isSystemAdmin($user);

        if ($canManageLocations) {
    $locations = $this->activeProductLocations();

    $selectedLocationIds = $product
        ->locationProducts()
        ->where('is_available', true)
        ->pluck('location_id')
        ->map(fn ($id) => (int) $id)
        ->all();
}



        $categories = $categories->orderBy('sort_order')->get();
        $units = Unit::query()->active()->orderBy('sort_order')->orderBy('name')->get();
        $brands = collect();
        $variantsEnabled = true;

        return view('admin.products.edit', compact(
            'product', 'categories', 'locations', 'managedLocation', 'selectedLocationIds',
            'canManageLocations', 'units', 'brands', 'variantsEnabled'
        ));
    }

    public function update(UpdateProductRequest $request, Product $product, DishMotionService $motions)
    {
        $user = $request->user();
        $this->ensureProductAccess($product, $user);
        $data = $request->validated();
        $motions->validate($request);

        // TISH-DESCRIPTION-EN-SAVE-V2
        $data['description_en'] = $request->validate([
            'description_en' => ['nullable', 'string', 'max:3000'],
        ])['description_en'] ?? null;


        // TISH-DISPLAY-INGREDIENTS-V1
        if ($request->exists('ingredients_ar') || $request->exists('ingredients_en')) {
            $data = array_merge($data, $request->validate([
                'ingredients_ar' => ['nullable', 'string', 'max:2000'],
                'ingredients_en' => ['nullable', 'string', 'max:2000'],
            ]));
        }

        $isAdmin = $this->isSystemAdmin($user);
        $locationIds = $isAdmin
            ? $this->validatedAdminLocationIds(
                $request->input('location_ids', [])
            )
            : null;

        $this->ensureCategoryAvailableToUser((int) $data['category_id'], $user);

        if ($data['product_type'] === ProductType::STANDARD->value && $product->variants()->exists()) {
            throw ValidationException::withMessages([
                'product_type' => 'لا يمكن تحويل منتج لديه متغيرات إلى منتج عادي.',
            ]);
        }
        $data['brand_id'] = null;
        $data['is_raw_material'] = $request->boolean('is_raw_material');

        $this->normalizeCatalogFields($data, $request);
        unset($data['remove_image'], $data['location_id']);

        $oldImage = $product->image;

        if ($request->hasFile('image')) {
            $data['image'] = $this->storeProductImage($request->file('image'));
        } elseif ($request->boolean('remove_image')) {
            $data['image'] = null;
        } else {
            unset($data['image']);
        }
        $oldMotion = $product->motion;
        $data = array_merge($data, $motions->changes($request, $product));

        DB::transaction(function () use ($product, $data, $isAdmin, $locationIds, $user) {
            // Its dated quantities are opened and closed with the switch, as on the stock pages.
            $dates = app(\App\Services\Inventory\MaterialDatesService::class);
            if ($data['tracks_expiry'] && ! $product->tracks_expiry) {
                $dates->set([$product->id], [], $user);
                $product->refresh();
            } elseif (! $data['tracks_batch'] && ! $data['tracks_expiry']) {
                $dates->set([], [$product->id], $user);
                $product->refresh();
            }
            $product->fill($data);
            if (blank($product->sku)) $product->sku = $this->codes->generateProductSku();
            if (blank($product->barcode)) $product->barcode = $this->codes->generateEan13();
            // TISH-PRODUCT-NAME-SYNC-V1
            $oldName = $product->getOriginal('name');
            $oldNameAr = $product->getOriginal('name_ar');
            $product->save();

            if ($product->wasChanged('name') && filled($oldName)) {
                $product->restaurantMenuItems()
                    ->where('display_name', $oldName)
                    ->update(['display_name' => null]);
            }

            if ($product->wasChanged('name_ar') && filled($oldNameAr)) {
                $product->restaurantMenuItems()
                    ->where('display_name_ar', $oldNameAr)
                    ->update(['display_name_ar' => null]);
            }
            if ($isAdmin) $this->syncProductLocations($product, $locationIds ?? [], true);
        });

        // Delete the old image only after the replacement and DB save succeed.
        if ($oldImage && $oldImage !== $product->image) {
            $oldProduct = new Product();
            $oldProduct->image = $oldImage;
            $this->deleteProductImage($oldProduct);
        }
        if ($oldMotion !== $product->motion) {
            $motions->forget($oldMotion);
        }

        return redirect()->route('products.show', [$product, 'return_query' => $this->productListReturnQuery($request)])->with('success', 'تم تحديث المنتج بنجاح.');
    }

    public function updateGallery(Request $request, Product $product, \App\Services\ProductGalleryService $gallery)
    {
        $this->ensureProductAccess($product, $request->user());
        $gallery->save($product, $request);
        return redirect()->route('products.show', [$product, 'return_query' => $this->productListReturnQuery($request)])->with('success', 'تم حفظ معرض صور المنتج بنجاح.');
    }

    private function productListReturnQuery(Request $request): string
    {
        return http_build_query($this->productListReturnFilters($request));
    }

    private function productListReturnFilters(Request $request): array
    {
        if ($request->has('return_query') && is_string($request->input('return_query'))) {
            parse_str($request->input('return_query'), $params);
            return $this->cleanProductListFilters($params);
        }
        return $this->cleanProductListFilters($request->session()->get('products.list.filters.'.$request->user()->id, []));
    }

    private function cleanProductListFilters(mixed $params): array
    {
        if (!is_array($params)) return [];
        $clean = [];
        if (isset($params['q']) && is_scalar($params['q']) && trim((string) $params['q']) !== '') {
            $clean['q'] = mb_substr(trim((string) $params['q']), 0, 255);
        }
        foreach (['category_id', 'location_id', 'page'] as $key) {
            if (isset($params[$key]) && is_scalar($params[$key]) && filter_var($params[$key], FILTER_VALIDATE_INT, ['options' => ['min_range' => 1]]) !== false) {
                $clean[$key] = (int) $params[$key];
            }
        }
        if (in_array($params['status'] ?? null, ['active', 'inactive'], true)) $clean['status'] = $params['status'];
        return $clean;
    }

    public function destroy(Request $request, Product $product)
    {
        $user = $request->user();

        abort_unless(
            $this->isSystemAdmin($user),
            403,
            'حذف المنتجات متاح لمدير النظام فقط.'
        );

        /*
         * Product uses SoftDeletes.
         * We intentionally keep the product image, location links, order items,
         * invoices, recipes and every historical relation untouched so old
         * reports and financial records remain readable.
         */
        $product->delete();

        return redirect()
            ->route('products.index', $this->productListReturnFilters($request))
            ->with(
                'success',
                'تم حذف المنتج من الكتالوج مع الاحتفاظ بسجلاته السابقة.'
            );
    }

    public function toggleStatus(Request $request, Product $product)
    {
        $this->ensureProductAccess($product, $request->user());

        $validated = $request->validate([
            'expected_active' => ['required', 'boolean'],
        ]);

        $changed = DB::transaction(function () use ($product, $validated): ?bool {
            $locked = Product::query()->lockForUpdate()->findOrFail($product->id);

            if ((bool) $locked->is_active !== (bool) $validated['expected_active']) {
                return null;
            }

            $locked->update(['is_active' => ! $locked->is_active]);

            return (bool) $locked->is_active;
        });

        if ($changed === null) {
            return back()->with('error', 'تغيرت حالة المنتج. حدّث الصفحة قبل إعادة المحاولة.');
        }

        return back()->with('success', $changed ? 'تم تفعيل المنتج.' : 'تم تعطيل المنتج.');
    }

    private function normalizeCatalogFields(array &$data, Request $request): void
    {
        $unit = Unit::query()->active()->findOrFail((int) $data['unit_id']);
        $data['unit'] = $unit->code; // backward compatibility for every existing workflow.
        $data['tracks_batch'] = $request->boolean('tracks_batch') || $request->boolean('tracks_expiry');
        $data['tracks_expiry'] = $request->boolean('tracks_expiry');


    }

    private function formLocationData(User $user): array
    {
        $categories = Category::query()->active();
        $locations = collect();
        $managedLocation = null;
        $canManageLocations = $this->isSystemAdmin($user);

        if ($canManageLocations) {
            $locations = $this->activeProductLocations();
        } else {
            $managedLocation = $this->managedBranch($user);
            // Categories are global catalog definitions. A branch with create
            // permission must be able to use an active category even when it
            // does not already contain a product for that branch.
        }

        return [
            $categories->orderBy('sort_order')->get(),
            $locations,
            $managedLocation,
            $canManageLocations,
        ];
    }

    private function constrainLocationProducts(Builder|Relation $locationProducts, int $locationId): Builder|Relation
    {
        return $locationProducts->where('location_id', $locationId)->where('is_available', true);
    }

    private function isSystemAdmin(User $user): bool
    {
        if (method_exists($user, 'isAdmin') && $user->isAdmin()) return true;
        if ((bool) ($user->is_admin ?? false)) return true;
        if ($user->can('roles.manage')) return true;
        if (method_exists($user, 'getRoleNames')) {
            if ($user->getRoleNames()->contains(fn ($roleName) => $this->isAdminRoleName($roleName))) return true;
        }
        return $this->isAdminRoleName($user->role ?? null);
    }

    private function isAdminRoleName(mixed $role): bool
    {
        if ($role instanceof \BackedEnum) $role = $role->value;
        elseif ($role instanceof \UnitEnum) $role = $role->name;
        elseif (is_object($role)) $role = $role->name ?? $role->slug ?? $role->value ?? null;
        $role = Str::lower(trim((string) $role));
        $role = str_replace(['_', ' '], '-', $role);
        return in_array($role, ['admin','super-admin','administrator','system-admin','system-administrator','مدير-النظام','مسؤول-النظام'], true);
    }

    private function activeProductLocations(): Collection
{
    return Location::query()
        ->active()
        ->whereIn('type', [
            'branch',
            'factory',
        ])
        ->orderByRaw("
            CASE
                WHEN type = 'factory' THEN 0
                WHEN type = 'branch' THEN 1
                ELSE 2
            END
        ")
        ->orderBy('name')
        ->get();
}

    private function validatedAdminLocationIds(array|string|null $locationSelection): array
    {
        /*
         * The product is one record in products, while availability is many-to-many
         * through location_products. The admin may therefore select any subset
         * of active branches/factories.
         */
        $requestedIds = collect(
            is_array($locationSelection)
                ? $locationSelection
                : ($locationSelection === 'all' ? ['all'] : [$locationSelection])
        )
            ->filter(fn ($value) => $value !== null && $value !== '')
            ->values();

        $activeLocationIds = $this->activeProductLocations()
            ->pluck('id')
            ->map(fn ($id) => (int) $id)
            ->values();

        if ($requestedIds->contains('all')) {
            if ($activeLocationIds->isEmpty()) {
                throw ValidationException::withMessages([
                    'location_ids' => 'لا توجد فروع أو مصانع فعالة.',
                ]);
            }

            return $activeLocationIds->all();
        }

        $locationIds = $requestedIds
            ->map(fn ($id) => (int) $id)
            ->filter(fn ($id) => $id > 0)
            ->unique()
            ->values();

        if ($locationIds->isEmpty()) {
            throw ValidationException::withMessages([
                'location_ids' => 'يجب اختيار فرع أو مصنع واحد على الأقل.',
            ]);
        }

        $invalidIds = $locationIds->diff($activeLocationIds);

        if ($invalidIds->isNotEmpty()) {
            throw ValidationException::withMessages([
                'location_ids' => 'أحد الفروع أو المصانع المحددة غير صالح أو غير فعال.',
            ]);
        }

        return $locationIds->all();
    }

    private function syncProductLocations(Product $product, array $locationIds, bool $disableUnselected): void
    {
        $locationIds = collect($locationIds)->map(fn ($id) => (int) $id)->unique()->values();
        foreach ($locationIds as $locationId) {
            $locationProduct = $product->locationProducts()->where('location_id', $locationId)->first();
            if (! $locationProduct) {
                $product->locationProducts()->create([
                    'location_id' => $locationId,
                    'is_available' => true,
                    'local_selling_price' => null, // Inherit the catalog price until explicitly overridden.
                    'minimum_stock_level' => 0,
                ]);
                continue;
            }
            $locationProduct->is_available = true;
            // A null local price deliberately inherits the current catalog price.
            if ($locationProduct->minimum_stock_level === null) $locationProduct->minimum_stock_level = 0;
            $locationProduct->save();
        }
        if (! $disableUnselected) return;
        $unselected = $product->locationProducts();
        if ($locationIds->isNotEmpty()) $unselected->whereNotIn('location_id', $locationIds->all());
        $unselected->update(['is_available' => false]);
    }

    private function ensureProductAccess(Product $product, User $user): void
    {
        if ($this->isSystemAdmin($user)) return;
        $location = $this->managedBranch($user);
        $canAccess = $product->locationProducts()->where('location_id', $location->id)->where('is_available', true)->exists();
        abort_unless($canAccess, 403, 'لا يمكنك الوصول إلى منتج لا يخص فرعك.');
    }

    private function ensureCategoryAvailableToUser(int $categoryId, User $user): void
    {
        if ($this->isSystemAdmin($user)) {
            return;
        }

        $this->managedBranch($user);

        $canUse = Category::query()
            ->active()
            ->whereKey($categoryId)
            ->exists();

        abort_unless(
            $canUse,
            403,
            'الفئة المحددة غير متاحة.'
        );
    }

    private function managedBranch(User $user): Location
    {
        $primaryLocation = $user->primaryLocation();
        $isActiveBranch = $primaryLocation && $primaryLocation->isBranch() && Location::active()->whereKey($primaryLocation->id)->exists();
        abort_unless($isActiveBranch, 403, 'لا يوجد فرع رئيسي فعال مرتبط بحسابك.');
        return $primaryLocation;
    }

    private function storeProductImage(UploadedFile $file): string
    {
        try {
            $path = $file->store('products', 'public');
        } catch (FilesystemException $exception) {
            report($exception);
            $path = false;
        }

        if (! is_string($path) || $path === '') {
            throw ValidationException::withMessages([
                'image' => 'تعذر حفظ صورة المنتج على الخادم. لم يتم حفظ التغييرات. حاول مجدداً، وإذا استمرت المشكلة تواصل مع مسؤول النظام.',
            ]);
        }

        return $path;
    }

    private function deleteProductImage(Product $product): void
    {
        $image = trim((string) $product->image);

        if (
            $image === ''
            || str_starts_with($image, 'http://')
            || str_starts_with($image, 'https://')
            || str_starts_with($image, '//')
        ) {
            return;
        }

        if (Storage::disk('public')->exists($image)) {
            Storage::disk('public')->delete($image);
        }
    }
}
