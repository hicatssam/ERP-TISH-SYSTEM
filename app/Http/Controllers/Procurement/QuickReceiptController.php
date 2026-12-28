<?php

namespace App\Http\Controllers\Procurement;

use App\Http\Controllers\Controller;
use App\Http\Controllers\Procurement\Concerns\ScopesProcurementLocations;
use App\Models\Inventory;
use App\Models\Product;
use App\Models\Supplier;
use App\Models\SupplierProduct;
use App\Models\User;
use App\Services\Inventory\DrinkSupplyService;
use App\Services\Inventory\MaterialDatesService;
use App\Services\Procurement\PurchasePriceService;
use App\Services\Procurement\QuickReceiptService;
use App\Support\StockUnit;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;
use Illuminate\Validation\Rule;
use Illuminate\Validation\ValidationException;
use Illuminate\View\View;

/** Receive goods from a supplier in one page instead of five. */
class QuickReceiptController extends Controller
{
    use ScopesProcurementLocations;

    /** Saving makes all of these documents, so it needs every one of their permissions. */
    private const PERMISSIONS = [
        'purchase_orders.create', 'purchase_orders.approve',
        'goods_receipts.create', 'goods_receipts.approve', 'supplier_invoices.create',
    ];

    public static function allows(User $user): bool
    {
        return $user->isAdmin()
            || collect(self::PERMISSIONS)->every(fn (string $permission): bool => $user->can($permission));
    }

    public function create(Request $request, PurchasePriceService $prices, DrinkSupplyService $supply): View
    {
        $user = $request->user();
        abort_unless(self::allows($user), 403);
        $costs = DB::table('inventories')->whereIn('location_id', $this->permittedLocationIds($user))
            ->where('unit_cost', '>', 0)->orderBy('location_id')->pluck('unit_cost', 'product_id');
        $purchases = $prices->purchases();
        $locations = $this->permittedLocations($user);
        $drinksLocation = $locations->firstWhere('id', (int) old('location_id', $request->integer('location_id'))) ?? $locations->first();
        $drinks = $drinksLocation ? $supply->drinks($drinksLocation->id) : collect();
        $held = Inventory::query()->where('location_id', $drinksLocation?->id)->whereIn('product_id', $drinks->pluck('id'))->get()->keyBy('product_id');

        return view('procurement.receive', [
            'locations' => $locations,
            'drinksLocation' => $drinksLocation,
            'drinks' => $drinks->map(fn (Product $drink): array => [
                'id' => $drink->id,
                'name' => $drink->name_ar ?: $drink->name,
                'quantity' => (float) ($held->get($drink->id)?->quantity ?? 0),
                'cost' => (float) ($held->get($drink->id)?->unit_cost ?? 0),
            ]),
            'drinksOpen' => $drinks->isNotEmpty() && (old('drinks') !== null || $request->boolean('drinks')),
            'suppliers' => Supplier::query()->where('status', 'active')->orderBy('name')->get(['id', 'name']),
            'products' => Product::query()->where('is_active', true)->where('is_raw_material', true)
                ->get()->map(fn (Product $product): array => [
                    'id' => $product->id,
                    'name' => $product->name_ar ?: $product->name,
                    'unit' => StockUnit::label($product->unit),
                    'cost' => (float) ($costs[$product->id] ?? 0),
                    'expiry' => (bool) $product->tracks_expiry,
                    'pack' => $product->pack(),
                    // The last price paid to anyone, in the stock unit.
                    'last' => isset($purchases[$product->id]) ? ['price' => $purchases[$product->id][0]['price'],
                        'supplier' => $purchases[$product->id][0]['supplier'],
                        'day' => $purchases[$product->id][0]['day']] : null,
                ])->sortBy('name')->values(),
            // Price and package the supplier last used, keyed supplier => product.
            'links' => SupplierProduct::query()->with('purchaseUnit')->where('is_active', true)->get()
                ->groupBy('supplier_id')->map(fn ($links) => $links->mapWithKeys(fn (SupplierProduct $link): array => [
                    $link->product_id => [
                        'price' => (float) $link->purchase_price,
                        'factor' => (float) ($link->conversion_factor ?: 1),
                        'unit' => $link->purchaseUnit?->displayName(),
                    ],
                ])),
            'canAddSupplier' => $user->can('create', Supplier::class),
            'canSetUp' => MaterialDatesService::allows($user) && $user->can('inventory.view'),
            'canPay' => $user->isAdmin() || $user->can('supplier_payments.create'),
            // Quantities picked on the shopping list, in stock units.
            'need' => collect((array) $request->query('need', []))->take(200)
                ->map(fn ($quantity): ?float => is_numeric($quantity) && $quantity > 0 ? round((float) $quantity, 3) : null)->all(),
            'locationId' => (int) old('location_id', $request->integer('location_id')),
            'token' => old('token', (string) Str::uuid()),
        ]);
    }

    public function store(Request $request, QuickReceiptService $service, PurchasePriceService $prices): RedirectResponse
    {
        $user = $request->user();
        abort_unless(self::allows($user), 403);
        $data = $request->validate([
            'token' => ['required', 'uuid'],
            'location_id' => ['required', 'integer', 'exists:locations,id'],
            'supplier_id' => ['nullable', 'required_without:new_supplier_name', 'integer',
                Rule::exists('suppliers', 'id')->where('status', 'active')->whereNull('deleted_at')],
            'new_supplier_name' => ['nullable', 'required_without:supplier_id', 'string', 'max:255'],
            'new_supplier_phone' => ['nullable', 'string', 'max:30'],
            'invoice_number' => ['nullable', 'string', 'max:80'],
            'note' => ['nullable', 'string', 'max:500'],
            'paid_cash' => ['nullable', 'boolean'],
            'items' => ['required', 'array', 'min:1', 'max:200'],
            'items.*.product_id' => ['required', 'integer', 'distinct',
                Rule::exists('products', 'id')->where('is_active', true)->where('is_raw_material', true)->whereNull('deleted_at')],
            'items.*.unit' => ['nullable', Rule::in(['base', 'pack', 'link'])],
            'items.*.factor' => ['nullable', 'numeric', 'gt:0'],
            'items.*.quantity' => ['required', 'numeric', 'gt:0', 'max:999999', 'decimal:0,3'],
            'items.*.unit_price' => ['required', 'numeric', 'gt:0', 'max:999999', 'decimal:0,4'],
            'items.*.expiry_date' => ['nullable', 'date_format:Y-m-d', 'after:today'],
        ], [
            'supplier_id.required_without' => 'اختر المورد أو اكتب اسم مورد جديد.',
            'new_supplier_name.required_without' => 'اختر المورد أو اكتب اسم مورد جديد.',
            'items.required' => 'أضف مادة واحدة على الأقل.',
            'items.*.product_id.distinct' => 'المادة نفسها مكررة. اجمع كميتها في سطر واحد.',
            'items.*.product_id.*' => 'اختر المادة من القائمة.',
            'items.*.quantity.*' => 'اكتب كمية أكبر من صفر، حتى 3 خانات عشرية.',
            'items.*.unit_price.*' => 'اكتب سعراً أكبر من صفر.',
            'items.*.expiry_date.*' => 'تاريخ الانتهاء يجب أن يكون بعد اليوم.',
        ]);
        $this->ensurePermittedLocation($user, (int) $data['location_id']);

        if (empty($data['supplier_id'])) {
            unset($data['supplier_id']);
            abort_unless($user->can('create', Supplier::class), 403);
        }
        if ($data['paid_cash'] ?? false) {
            abort_unless($user->isAdmin() || $user->can('supplier_payments.create'), 403);
        }
        $data['items'] = array_values($data['items']);
        $receipt = $service->receive($data, $user);

        return redirect()->route('procurement.receive')->with('success',
            "دخلت البضاعة إلى المخزون. السند {$receipt->receipt_number}"
            .(($data['paid_cash'] ?? false) ? '، ومدفوعة نقداً.' : '، والمبلغ على حساب المورد.')
            .rtrim(' '.$prices->sentences($receipt)->implode(' ')));
    }

    /** Cold drinks that came, by their quantity alone. */
    public function storeDrinks(Request $request, DrinkSupplyService $supply): RedirectResponse
    {
        $user = $request->user();
        abort_unless(self::allows($user), 403);
        $data = $request->validate([
            'token' => ['required', 'uuid'],
            'location_id' => ['required', 'integer', 'exists:locations,id'],
            'note' => ['nullable', 'string', 'max:500'],
            'drinks' => ['required', 'array', 'max:100'],
            'drinks.*.quantity' => ['nullable', 'integer', 'min:1', 'max:99999'],
            'drinks.*.unit_price' => ['nullable', 'numeric', 'min:0', 'max:9999', 'decimal:0,4'],
        ], [
            'drinks.required' => 'اكتب كمية مشروب واحد على الأقل.',
            'drinks.*.quantity.*' => 'اكتب عدد الحبات رقماً صحيحاً أكبر من صفر.',
            'drinks.*.unit_price.*' => 'اكتب سعر الحبة رقماً، أو اتركه فارغاً.',
        ]);
        $this->ensurePermittedLocation($user, (int) $data['location_id']);

        $came = collect($data['drinks'])->filter(fn (array $row): bool => ! empty($row['quantity']))
            ->map(fn (array $row): array => ['quantity' => (int) $row['quantity'], 'unit_price' => ((float) ($row['unit_price'] ?? 0)) ?: null])->all();
        if ($came === []) {
            throw ValidationException::withMessages(['drinks' => 'اكتب كمية مشروب واحد على الأقل.']);
        }

        $added = $supply->receive((int) $data['location_id'], $came, $data['token'], $data['note'] ?? null, $user);

        return redirect()->route('procurement.receive', ['drinks' => 1, 'location_id' => $data['location_id']])->with('success',
            $added > 0 ? 'دخل التوريد إلى المخزون: '.array_sum(array_column($came, 'quantity')).' حبة.' : 'هذا التوريد محفوظ من قبل، ولم يُضَف مرة ثانية.');
    }
}
