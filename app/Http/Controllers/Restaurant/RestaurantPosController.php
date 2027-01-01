<?php

namespace App\Http\Controllers\Restaurant;

use App\Enums\PaymentArrangement;
use App\Enums\RestaurantServiceType;
use App\Http\Controllers\Controller;
use App\Http\Controllers\Finance\InvoiceController;
use App\Http\Requests\Restaurant\StoreRestaurantPosOrderRequest;
use App\Models\Customer;
use App\Models\Order;
use App\Models\PaymentMethod;
use App\Models\Product;
use App\Models\RestaurantTable;
use App\Models\SalesChannel;
use App\Services\Restaurant\RestaurantContextService;
use App\Services\Restaurant\RestaurantPosCatalogService;
use App\Services\Restaurant\RestaurantTableAccountService;
use App\Services\Restaurant\RestaurantOrderService;
use App\Services\ModuleService;
use App\Services\Payments\PaymentCheckoutSettings;
use Illuminate\Http\Request;
use Illuminate\Validation\ValidationException;

class RestaurantPosController extends Controller
{
    public function __construct(
        private readonly RestaurantContextService $context,
        private readonly RestaurantOrderService $restaurantOrders,
        private readonly RestaurantPosCatalogService $catalog,
    ) {
    }

    public function diningGroupAccount(Request $request, \App\Models\RestaurantDiningGroup $restaurantDiningGroup, \App\Services\Restaurant\RestaurantDiningGroupService $groups)
    {
        \App\Support\PosPermissions::require($request->user(), 'tables.account');

        $location = $this->context->resolveLocation(
            $request->user(),
            $request->integer('location_id') ?: null
        );
        abort_unless((int) $restaurantDiningGroup->location_id === (int) $location->id, 403);


        if ($request->expectsJson()) {
            $summary = $groups->statement($restaurantDiningGroup);
            $openOrders = $summary['summaries']->sum(fn ($entry) =>
                    $entry['session']->orders()
                        ->whereNotIn('status', ['completed','cancelled'])
                        ->count());

            return response()->json([
                'total_cents' => $summary['total_cents'],
                'paid_cents' => $summary['paid_cents'],
                'outstanding_cents' => $summary['outstanding_cents'],
                'requires_review' => $summary['requires_review'],
                'open_orders' => $openOrders,
            ])->header('Cache-Control', 'no-store');
        }


        if ($request->query('format') === 'thermal') {
            return response()->view('restaurant.tables.thermal-account', [
                'location' => $location,
                'group' => $restaurantDiningGroup,
                'account' => $groups->statement($restaurantDiningGroup),
                'paperWidth' => $request->query('width') === '58' ? 58 : 80,
            ])->header('Cache-Control', 'no-store');
        }

        return view('restaurant.tables.group-account', [
            'location' => $location,
            'group' => $restaurantDiningGroup,
            'account' => $groups->statement($restaurantDiningGroup),
        ]);
    }

    public function tableAccount(Request $request, \App\Models\RestaurantTable $restaurantTable, RestaurantTableAccountService $accounts)
    {

        // TISH-TABLE-PRINT-V37.2
        // Normalize legacy thermal links without changing authorization.

        if ($request->query('format') === 'thermal') {

            $paper = (string)$request->query('width') === '58'
                ? 58 : 80;

            $request->query->set('print','1');
            $request->query->set('paper',(string)$paper);

            $request->query->remove('format');
            $request->query->remove('width');
        }


        \App\Support\PosPermissions::require($request->user(), 'tables.account');

        $location = $this->context->resolveLocation(
            $request->user(),
            $request->integer('location_id') ?: null
        );
        abort_unless((int) $restaurantTable->location_id === (int) $location->id, 403);
        $session = $restaurantTable->activeSession()->first();
        abort_unless($session, 404, 'لا توجد جلسة مفتوحة للطاولة.');


        if ($request->expectsJson()) {
            $summary = $accounts->summary($session);
            $openOrders = $session->orders()
                    ->whereNotIn('status', ['completed','cancelled'])
                    ->count();

            return response()->json([
                'total_cents' => $summary['total_cents'],
                'paid_cents' => $summary['paid_cents'],
                'outstanding_cents' => $summary['outstanding_cents'],
                'requires_review' => $summary['requires_review'],
                'open_orders' => $openOrders,
            ])->header('Cache-Control', 'no-store');
        }


        if ($request->query('format') === 'thermal') {
            return response()->view('restaurant.tables.thermal-account', [
                'location' => $location,
                'table' => $restaurantTable,
                'session' => $session,
                'account' => $accounts->summary($session),
                'paperWidth' => $request->query('width') === '58' ? 58 : 80,
            ])->header('Cache-Control', 'no-store');
        }

        return view('restaurant.tables.account', [
            'location' => $location,
            'table' => $restaurantTable,
            'session' => $session,
            'account' => $accounts->summary($session),
        ]);
    }

    public function transferTable(Request $request, Order $order): \Illuminate\Http\JsonResponse
    {
        \App\Support\PosPermissions::require($request->user(), 'tables.transfer');

        if ($request->boolean('accept_occupied')) {
            \App\Support\PosPermissions::require(
                $request->user(), 'tables.transfer_occupied'
            );
        }

        $location = $this->context->resolveLocation($request->user(), (int) $order->location_id);
        abort_unless($order->isRestaurantOrder()
            && $order->order_source === 'restaurant_pos'
            && (int) $order->location_id === (int) $location->id
            && ((int) $order->created_by === (int) $request->user()->id
                || $request->user()->can('orders.update')), 403);

        $validated = $request->validate([
            'restaurant_table_id' => ['required', 'integer', 'exists:restaurant_tables,id'],
            'reason' => ['required', 'string', 'min:8', 'max:300'],
            'accept_occupied' => ['sometimes', 'boolean'],
        ]);
        $target = RestaurantTable::query()
            ->where('location_id', $location->id)
            ->whereKey($validated['restaurant_table_id'])->firstOrFail();

        $updated = $this->restaurantOrders->transferPosOrderTable(
            $order,
            $target,
            $request->user(),
            trim($validated['reason']),
            (bool) ($validated['accept_occupied'] ?? false)
        );
        return response()->json([
            'ok' => true,
            'order_id' => $updated->id,
            'table_id' => $updated->restaurant_table_id,
            'table_name' => $updated->restaurantTable?->displayName(),
            'order_number' => $updated->order_number,
        ]);
    }

    // TISH-THERMAL-DEFAULT-V39.3
    public function printInvoice(Request $request, Order $order, InvoiceController $invoices)
    {
        \App\Support\PosPermissions::require($request->user(), 'invoice.print');

        if ($request->boolean('kitchen')) {
            \App\Support\PosPermissions::require($request->user(), 'kitchen.print');
            \App\Support\PosPermissions::require($request->user(), 'invoice.combined_print');
        }

        $this->authorizePosPrint($request, $order);

        $original = $invoices->printForAuthorizedPos($order->invoice()->firstOrFail());
        if ($request->query('format', 'thermal') !== 'thermal') return $original;
        $order->load(['location','restaurantTable','payments.paymentMethod','kitchenTickets.station','kitchenTickets.items']);
        return view('restaurant.pos.thermal-print', [
            'order'=>$order, 'invoice'=>$original->getData()['invoice'],
            'includeKitchen'=>$request->boolean('kitchen'),
            'paperWidth'=>$request->query('width') === '58' ? 58 : 80,
        ]);
    }

    public function printKitchen(Request $request, Order $order)
    {
        \App\Support\PosPermissions::require($request->user(), 'kitchen.print');

        $this->authorizePosPrint($request, $order);
        $order->load(['location', 'restaurantTable', 'kitchenTickets.station', 'kitchenTickets.items']);
        abort_unless($order->kitchenTickets->isNotEmpty(), 404);

        // Only the thermal layout can print additions alone. Never fall back to
        // the full ticket: the kitchen would prepare the old items twice.
        if ($request->query('format') === 'thermal' || $request->filled('addition_token')) {
            return view('restaurant.pos.thermal-print', [
                'order'=>$order,'invoice'=>null,'includeKitchen'=>true,
                'paperWidth'=>$request->query('width') === '58' ? 58 : 80,
            ]);
        }
        return view('restaurant.pos.kitchen-print', compact('order'));
    }

    private function authorizePosPrint(Request $request, Order $order): void
    {
        $location = $this->context->resolveLocation($request->user(), (int) $order->location_id);
        abort_unless($order->isRestaurantOrder()
            && (int) $order->location_id === (int) $location->id
            && \App\Support\PosInvoiceAccess::allows($request->user(), $order), 403);
    }

    /**
     * Explicit cancellation with a documented reason and the existing
     * accounting/inventory/kitchen compensation service.
     */
    public function cancelDraft(
        Request $request, Order $order, \App\Services\Orders\OrderService $orders
    ): \Illuminate\Http\JsonResponse {
        \App\Support\PosPermissions::require($request->user(), 'drafts.cancel');

        $location = $this->context->resolveLocation($request->user(), (int) $order->location_id);
        abort_unless($order->isRestaurantOrder()
            && (int) $order->location_id === (int) $location->id, 403);
        $this->authorize('cancel', $order);
        $data = $request->validate([
            'cancellation_reason' => ['required', 'string', 'min:8', 'max:500'],
        ]);
        if ($order->statusValue() !== 'draft') {
            throw ValidationException::withMessages([
                'order' => 'إلغاء الطلبات المرسلة للمطبخ يحتاج إجراءات الإلغاء المخصصة لها.',
            ]);
        }
        $cancelled = $orders->cancelOrder($order, $data['cancellation_reason'], $request->user());

        return response()->json([
            'ok' => true,
            'order_id' => $cancelled->id,
            'status' => $cancelled->statusValue(),
        ]);
    }

    /**
     * POS stage B: update only unpaid, unsent drafts. Keep the row lock
     * throughout the permission/status check and nested order update.
     */
    public function updateDraftItems(
        Request $request, Order $order, \App\Services\Orders\OrderService $orders
    ): \Illuminate\Http\JsonResponse {
        \App\Support\PosPermissions::require($request->user(), 'drafts.update');

        if ((int) $order->created_by !== (int) $request->user()->id) {
            \App\Support\PosPermissions::require(
                $request->user(), 'drafts.update_others'
            );
        }

        if (! empty($request->input('remove_item_ids'))) {
            \App\Support\PosPermissions::require(
                $request->user(), 'drafts.remove_items'
            );
        }

        $location = $this->context->resolveLocation($request->user(), (int) $order->location_id);
        abort_unless($order->isRestaurantOrder()
            && (int) $order->location_id === (int) $location->id
            && ((int) $order->created_by === (int) $request->user()->id
                || $request->user()->can('orders.update')), 403);
        $data = $request->validate([
            'items' => ['required', 'array', 'min:1', 'max:100'],
            'items.*.id' => ['required', 'integer', 'distinct',
                \Illuminate\Validation\Rule::exists('order_items', 'id')->where('order_id', $order->id)],
            'items.*.quantity' => ['required', 'numeric', 'min:0.001', 'max:10000'],
            'items.*.kitchen_notes' => ['nullable', 'string', 'max:500'],
            'remove_item_ids' => ['nullable', 'array', 'max:100'],
            'remove_item_ids.*' => ['required', 'integer', 'distinct',
                \Illuminate\Validation\Rule::exists('order_items', 'id')->where('order_id', $order->id)],
        ]);

        $updated = \Illuminate\Support\Facades\DB::transaction(function () use ($order, $orders, $data, $request): Order {
            $locked = Order::query()->lockForUpdate()->findOrFail($order->id);
            if ($locked->statusValue() !== 'draft'
                || $locked->payments()->exists()
                || $locked->kitchenTickets()->exists()
                || $locked->invoice()->exists()) {
                throw ValidationException::withMessages([
                    'order' => 'الطلب مرتبط بدفع أو مطبخ أو فاتورة، ولا يمكن تعديله كمسودة.',
                ]);
            }
            $existing = $locked->items()->pluck('id')->map(fn ($id) => (int) $id)->sort()->values()->all();
            $submitted = collect($data['items'])->pluck('id')->map(fn ($id) => (int) $id)->sort()->values()->all();
            $removed = collect($data['remove_item_ids'] ?? [])->map(fn ($id) => (int) $id)->sort()->values()->all();
            if (array_intersect($submitted, $removed)
                || $existing !== collect(array_merge($submitted, $removed))->sort()->values()->all()) {
                throw ValidationException::withMessages([
                    'items' => 'عناصر التعديل أو الإلغاء لا تتطابق مع المسودة المحفوظة.',
                ]);
            }

            if ($removed) {
                $lines = $locked->items()->whereIn('id', $removed)->get();
                foreach ($lines as $line) {
                    $line->modifiers()->delete();
                    $line->delete();
                }
                \App\Services\ActivityLogger::log(
                    userId: $request->user()->id,
                    action: 'restaurant.pos.draft.items_cancelled',
                    module: 'restaurant',
                    recordType: 'orders',
                    recordId: $locked->id,
                    metadata: ['location_id' => $locked->location_id, 'removed_item_ids' => $removed],
                );
            }

            return $orders->updateOrder($locked, [
                'customer_id' => $locked->customer_id,
                'payment_arrangement' => $locked->payment_arrangement?->value ?? $locked->payment_arrangement,
                'notes' => $locked->notes,
                'items' => $data['items'],
            ], $request->user());
        }, 3);

        return response()->json([
            'ok' => true,
            'order_id' => $updated->id,
            'total' => (float) $updated->total_amount,
            'message' => 'تم تحديث المسودة دون إنشاء بيع أو دفعة جديدة.',
        ]);
    }

    /**
     * Draft previews for the current POS branch, without leaving the cashier.
     * This is read-only; a persisted draft must not be treated as a fresh cart
     * or posted again with a new request token.
     */
    public function draftOrders(Request $request): \Illuminate\Http\JsonResponse
    {
        \App\Support\PosPermissions::require($request->user(), 'drafts.view');

        $location = $this->context->resolveLocation(
            $request->user(),
            $request->integer('location_id') ?: null
        );
        $data = $request->validate([
            'page' => ['nullable', 'integer', 'min:1'],
            'q' => ['nullable', 'string', 'max:150'],
        ]);

        $query = Order::query()
            ->where('location_id', $location->id)
            ->whereNotNull('restaurant_service_type')
            ->where('status', 'draft')
            ->with(['customer:id,name', 'items:id,order_id,product_name,quantity,line_total,kitchen_notes', 'payments:id,order_id', 'kitchenTickets:id,order_id', 'invoice:id,order_id']);

        if (! empty($data['q'])) {
            $search = trim($data['q']);
            $query->where(function ($q) use ($search): void {
                $q->where('order_number', 'like', "%{$search}%")
                    ->orWhereHas('customer', fn ($customer) => $customer->where('name', 'like', "%{$search}%"));
            });
        }

        $orders = $query->latest()->paginate(20);

        return response()->json([
            'orders' => $orders->getCollection()->map(fn (Order $order): array => [
                'id' => $order->id,
                'number' => $order->order_number,
                'customer' => $order->customer?->name ?? 'عميل نقدي',
                'total' => (float) $order->total_amount,
                'status' => 'draft',
                'cancelable' => ($request->user()->can('cancel', $order) && $order->statusValue() === 'draft'),
                'editable' => ($order->payments->isEmpty()
                    && $order->kitchenTickets->isEmpty()
                    && $order->invoice === null
                    && ((int) $order->created_by === (int) $request->user()->id
                        || $request->user()->can('orders.update'))),
                'items' => $order->items->map(fn ($item): array => [
                    'id' => $item->id,
                    'name' => $item->product_name,
                    'quantity' => (float) $item->quantity,
                    'line_total' => (float) $item->line_total,
                    'notes' => $item->kitchen_notes ?? '',
                ])->all(),
                'url' => $request->user()->can('orders.view')
                    ? route('orders.show', $order)
                    : null,
            ])->all(),
            'has_more' => $orders->hasMorePages(),
        ]);
    }

    public function index(Request $request)
    {
        $location = $this->context->resolveLocation(
            $request->user(),
            $request->integer('location_id') ?: null
        );

        $salesChannels = SalesChannel::forPos();

        // The list is large, so the page opens without it and the drawer asks for it.
        $recentOrders = ! $request->boolean('recent_orders_only') ? collect() : Order::query()
            ->when(!\App\Support\PosPermissions::allows($request->user(), 'orders.recent'), fn ($q) => $q->whereRaw('1 = 0'))
            ->where('location_id', $location->id)
            ->whereNotNull('restaurant_service_type')
            // TISH-POS-HIDE-CANCELLED-V1
            ->where('status', '!=', 'cancelled')
            ->with([
                'restaurantTable.area',
                'customer',
                'invoice',
                'kitchenTickets',
                'payments.paymentMethod',
                'payments.refunds',
            ])
            ->orderByDesc('order_number')
            ->orderByDesc('id')
            ->limit(30)
            ->get();

        if ($request->boolean('recent_orders_only')) {
            // TISH-POS-ACCESS-CONTROL-V29127294
            \App\Support\PosPermissions::require(
                $request->user(), 'orders.recent'
            );

            return response()->view('restaurant.pos.partials.recent-orders', compact('recentOrders', 'salesChannels'))
                ->header('Cache-Control', 'private, no-store');
        }

        $locations = $this->context->selectableLocations(
            $request->user()
        );

        $firstPage = $this->catalog->page($location->id);
        $facets = $this->catalog->facets($location->id);

        $customers = $this->posCustomers((int) $location->id);

        $paymentMethods = PaymentMethod::query()
            ->active()
            ->where(function ($query) use ($location): void {
                $query->whereDoesntHave('locationPaymentMethods')
                    ->orWhereHas('locationPaymentMethods', fn ($assignment) => $assignment
                        ->where('location_id', $location->id)
                        ->where('is_active', true));
            })
            ->orderBy('sort_order')
            ->orderBy('name')
            ->get();



        $tables = RestaurantTable::query()
            ->forLocation($location->id)
            ->active()
            ->with([
                'area:id,name',
                'activeSession.diningGroup',
            ])
            ->orderBy('area_id')
            ->orderBy('sort_order')
            ->orderBy('name')
            ->orderBy('code')
            ->get();



        return view(
            'restaurant.pos.index',
            [
                'location' => $location,
                'locations' => $locations,
                'productPayload' => $this->catalog->payload($firstPage->getCollection()),
                'catalogTotal' => $firstPage->total(),
                'catalogHasMore' => $firstPage->hasMorePages(),
                'catalogFacets' => $facets,
                'customers' => $customers,
                'paymentMethods' => $paymentMethods,
                'quickPaymentMethods' => $this->quickPaymentMethods($paymentMethods, $location->id),
                'salesChannels' => $salesChannels,
                'channelDiscountRules' => $salesChannels->mapWithKeys(fn ($channel) => [
                    $channel->id => [
                        'discount_type' => $channel->discount_type?->value,
                        'discount_value' => (float) $channel->discount_value,
                    ],
                ]),
                'tables' => $tables,
                'recentOrders' => $recentOrders,
                'serviceTypes' => RestaurantServiceType::cases(),
                'paymentArrangements' => app(PaymentCheckoutSettings::class)->posOptions(),
            ]
        );
    }

    /** The branch's customers as they are now, for a cashier page that has been open a while. */
    public function customers(Request $request): \Illuminate\Http\JsonResponse
    {
        $location = $this->context->resolveLocation(
            $request->user(),
            $request->integer('location_id') ?: null
        );

        return response()->json(['customers' => $this->posCustomers((int) $location->id)])
            ->header('Cache-Control', 'no-store, private');
    }

    private function posCustomers(int $locationId): \Illuminate\Support\Collection
    {
        return Customer::query()
            ->availableAt($locationId)
            ->orderBy('name')
            ->get(['id', 'name', 'phone']);
    }

    /**
     * Create a walk-in customer while keeping the active POS draft intact.
     * The POS module and customers.create permission are enforced by the route.
     */
    // TISH-OPTIONAL-PHONE-V191
    public function quickStoreCustomer(Request $request): \Illuminate\Http\JsonResponse
    {
        \App\Support\PosPermissions::require($request->user(), 'customers.create');

        $user = $request->user();
        $location = $this->context->resolveLocation(
            $user,
            $request->integer('location_id') ?: null
        );
        $canManageCentral = $user->isAdmin()
            || $user->can('customers.view_all')
            || $user->can('financial.global.view');

        $validated = $request->validate([
            'name' => ['required', 'string', 'max:150'],
            'phone' => [
                'nullable', 'string', 'max:20',
                \Illuminate\Validation\Rule::unique('customers', 'phone')
                    ->where(fn ($query) => $query->where('location_id', $location->id)),
            ],
            'customer_type' => ['sometimes', \Illuminate\Validation\Rule::in([
                Customer::TYPE_INDIVIDUAL,
                Customer::TYPE_INSTITUTION,
                Customer::TYPE_COMPANY,
                Customer::TYPE_GOVERNMENT,
            ])],
            'secondary_phone' => ['nullable', 'string', 'max:20'],
            'contact_person' => ['nullable', 'string', 'max:150'],
            'tax_number' => ['nullable', 'string', 'max:100'],
            'address' => ['nullable', 'string', 'max:500'],
            'notes' => ['nullable', 'string'],
            'scope' => ['sometimes', \Illuminate\Validation\Rule::in([
                Customer::SCOPE_BRANCH, Customer::SCOPE_SELECTED, Customer::SCOPE_GLOBAL,
            ])],
            'location_ids' => ['nullable', 'array'],
            'location_ids.*' => [
                'integer', 'distinct',
                \Illuminate\Validation\Rule::exists('locations', 'id')->where('is_active', true),
            ],
            'allow_credit' => ['nullable', 'boolean'],
            'credit_limit' => ['nullable', 'numeric', 'min:0'],
            'billing_cycle' => ['sometimes', \Illuminate\Validation\Rule::in(['immediate', 'weekly', 'monthly'])],
            'payment_terms_days' => ['sometimes', 'integer', 'min:0', 'max:365'],
        ]);

        $type = $validated['customer_type'] ?? Customer::TYPE_INDIVIDUAL;
        $scope = $validated['scope'] ?? Customer::SCOPE_BRANCH;
        $creditRequested = (bool) ($validated['allow_credit'] ?? false);

        // POS cashiers can create complete branch customer profiles but may
        // not grant cross-branch access or credit without central permissions.
        if (! $canManageCentral && ($scope !== Customer::SCOPE_BRANCH
            || $creditRequested || ! empty($validated['location_ids'])
            || array_key_exists('credit_limit', $validated)
            || (($validated['billing_cycle'] ?? 'immediate') !== 'immediate')
            || ((int) ($validated['payment_terms_days'] ?? 0) !== 0))) {
            throw ValidationException::withMessages([
                'scope' => 'إتاحة العميل لفروع أخرى أو تفعيل البيع الآجل تتطلب صلاحية إدارة العملاء المركزية.',
            ]);
        }

        if ($scope !== Customer::SCOPE_BRANCH && $type === Customer::TYPE_INDIVIDUAL) {
            throw ValidationException::withMessages([
                'customer_type' => 'العميل المتاح لأكثر من فرع يجب أن يكون مؤسسة أو شركة أو جهة.',
            ]);
        }
        if ($scope === Customer::SCOPE_SELECTED && empty($validated['location_ids'])) {
            throw ValidationException::withMessages([
                'location_ids' => 'اختر فرعًا واحدًا على الأقل للعميل متعدد الفروع.',
            ]);
        }

        $customer = \Illuminate\Support\Facades\DB::transaction(function () use (
            $validated, $location, $type, $scope, $creditRequested, $canManageCentral
        ): Customer {
            $credit = $canManageCentral && $creditRequested;
            $customer = Customer::query()->create([
                'location_id' => $location->id,
                'customer_type' => $type,
                'scope' => $scope,
                'name' => $validated['name'],
                'phone' => $validated['phone'] ?? null,
                'secondary_phone' => $validated['secondary_phone'] ?? null,
                'contact_person' => $validated['contact_person'] ?? null,
                'tax_number' => $validated['tax_number'] ?? null,
                'address' => $validated['address'] ?? null,
                'notes' => $validated['notes'] ?? null,
                'allow_credit' => $credit,
                'credit_limit' => $credit ? ($validated['credit_limit'] ?? null) : null,
                'billing_cycle' => $credit ? ($validated['billing_cycle'] ?? 'immediate') : 'immediate',
                'payment_terms_days' => $credit ? (int) ($validated['payment_terms_days'] ?? 0) : 0,
            ]);

            if ($scope === Customer::SCOPE_SELECTED) {
                $ids = array_unique(array_merge(
                    [$location->id], array_map('intval', $validated['location_ids'])
                ));
                $availableIds = \App\Models\Location::query()->branches()->active()
                    ->whereIn('id', $ids)->pluck('id')->all();
                if (count($availableIds) !== count($ids)) {
                    throw ValidationException::withMessages([
                        'location_ids' => 'أحد الفروع المحددة غير متاح.',
                    ]);
                }
                $customer->locations()->sync(collect($availableIds)->mapWithKeys(
                    fn ($id) => [(int) $id => ['is_active' => true]]
                )->all());
            }

            return $customer;
        });

        return response()->json([
            'customer' => [
                'id' => $customer->id,
                'name' => $customer->name,
                'phone' => $customer->phone,
                'customer_type' => $customer->customer_type,
                'scope' => $customer->scope,
            ],
        ], 201);
    }

    /**
     * Preview the current KDS line states. Only a privileged user may cancel
     * an unpaid queued line; preparing and paid items are read-only.
     */

    // TISH-UNIFIED-EDIT-API-V1

    public function unifiedEditSnapshot(
        Request $request,
        Order $order,
        \App\Services\Restaurant\PosUnifiedEditService $service
    ): \Illuminate\Http\JsonResponse {
        \App\Support\PosPermissions::require(
            $request->user(),
            'drafts.update'
        );

        $location = $this->context->resolveLocation(
            $request->user(),
            (int) $order->location_id
        );

        abort_unless(
            $order->isRestaurantOrder()
            && (int) $order->location_id === (int) $location->id,
            403
        );

        $this->authorize('view', $order);
        $this->authorize('update', $order);

        return response()->json([
            'ok' => true,
            'snapshot' => $service->snapshot(
                $order,
                $request->user()
            ),
        ])->header('Cache-Control', 'no-store, private');
    }

    public function unifiedEditSave(
        Request $request,
        Order $order,
        \App\Services\Restaurant\PosUnifiedEditService $service
    ): \Illuminate\Http\JsonResponse {
        \App\Support\PosPermissions::require(
            $request->user(),
            'drafts.update'
        );

        $location = $this->context->resolveLocation(
            $request->user(),
            (int) $order->location_id
        );

        abort_unless(
            $order->isRestaurantOrder()
            && (int) $order->location_id === (int) $location->id,
            403
        );

        $this->authorize('view', $order);
        $this->authorize('update', $order);

        $result = $service->save(
            $order,
            $request->user(),
            $request->only([
                'revision',
                'token',
                'cancel_items',
                'reduce_items',
                'append_items',
                'reason',
            ])
        );

        return response()->json($result)
            ->header('Cache-Control', 'no-store, private');
    }

    public function unifiedEditDetails(
        Request $request,
        Order $order,
        \App\Services\Restaurant\PosUnifiedEditService $service
    ): \Illuminate\Http\JsonResponse {
        \App\Support\PosPermissions::require(
            $request->user(),
            'drafts.update'
        );

        $location = $this->context->resolveLocation(
            $request->user(),
            (int) $order->location_id
        );

        abort_unless(
            $order->isRestaurantOrder()
            && (int) $order->location_id === (int) $location->id,
            403
        );

        $this->authorize('view', $order);
        $this->authorize('update', $order);

        $result = $service->saveDetails(
            $order,
            $request->user(),
            $request->only([
                'revision', 'customer_id', 'notes',
                'discount_type', 'discount_value', 'discount_reason',
            ])
        );

        return response()->json($result)
            ->header('Cache-Control', 'no-store, private');
    }

    public function queuedKitchenLines(Request $request, Order $order): \Illuminate\Http\JsonResponse
    {
        \App\Support\PosPermissions::require($request->user(), 'kitchen.view_queued');

        $location = $this->context->resolveLocation($request->user(), (int) $order->location_id);
        abort_unless($order->isRestaurantOrder()
            && (int) $order->location_id === (int) $location->id, 403);
        $this->authorize('cancel', $order);

        $order->load(['items.kitchenTicketItems.ticket', 'invoice']);
        $positiveLines = $order->items->filter(fn ($item) => (float) $item->quantity > 0);
        $canModify = $order->statusValue() === 'confirmed'
            && ! $order->payments()->exists()
            && (float) ($order->invoice?->paid_amount ?? 0) <= 0.004
            && $positiveLines->count() > 1;

        return response()->json([
            'number' => $order->order_number,
            'total' => (float) $order->total_amount,
            'items' => $positiveLines->map(function ($item) use ($canModify): array {
                $ticketLines = $item->kitchenTicketItems;
                $eligible = $canModify && $ticketLines->isNotEmpty()
                    && $ticketLines->every(fn ($line) =>
                        ($line->status instanceof \BackedEnum ? $line->status->value : (string) $line->status) === 'queued'
                        && $line->ticket?->statusValue() === 'queued');
                return [
                    'id' => $item->id,
                    'name' => $item->product_name,
                    'quantity' => (float) $item->quantity,
                    'eligible' => $eligible,
                    'status' => $eligible ? 'بانتظار التحضير' : 'غير متاح للإلغاء السريع',
                ];
            })->values()->all(),
        ]);
    }

    public function cancelQueuedKitchenLine(
        Request $request,
        Order $order,
        \App\Services\Kitchen\KitchenTicketService $kitchen,
        \App\Services\Orders\OrderService $orders
    ): \Illuminate\Http\JsonResponse {
        \App\Support\PosPermissions::require($request->user(), 'kitchen.cancel_line');

        $location = $this->context->resolveLocation($request->user(), (int) $order->location_id);
        abort_unless($order->isRestaurantOrder()
            && (int) $order->location_id === (int) $location->id, 403);
        $this->authorize('cancel', $order);
        $data = $request->validate([
            'order_item_id' => ['required', 'integer',
                \Illuminate\Validation\Rule::exists('order_items', 'id')->where('order_id', $order->id)],
            'cancellation_reason' => ['required', 'string', 'min:8', 'max:500'],
        ]);
        $updated = $kitchen->cancelQueuedLine(
            $order,
            (int) $data['order_item_id'],
            trim($data['cancellation_reason']),
            $request->user(),
            $orders
        );

        return response()->json([
            'ok' => true,
            'order_id' => $updated->id,
            'total' => (float) $updated->total_amount,
            'message' => 'تم إلغاء عنصر المطبخ قبل التحضير وتحديث الفاتورة والمخزون.',
        ]);
    }

    /**
     * A supervisor can find active menu listings, including temporarily
     * unavailable ones, without leaving POS.
     */
    public function menuAvailability(Request $request): \Illuminate\Http\JsonResponse
    {
        \App\Support\PosPermissions::require($request->user(), 'availability.manage');

        
// TISH-POS-FINAL-DEPENDENCIES-V29127295
$actor = $request->user();

if (!$actor->isAdmin() &&
    !\App\Support\PosPermissions::granular($actor)) {
    abort_unless(
        $actor->can('restaurant_menu.manage'), 403
    );
}

        $data = $request->validate(['q' => ['nullable', 'string', 'max:100']]);
        $location = $this->context->resolveLocation(
            $request->user(), $request->integer('location_id') ?: null
        );
        $query = \App\Models\RestaurantMenuItem::query()
            ->where('location_id', $location->id)
            ->where('is_active', true)
            // What the manager took off both screens is not offered back here.
            ->where(fn ($shown) => $shown->where('show_in_pos', true)->orWhere('show_in_qr', true))
            ->whereHas('product', fn ($product) => $product->where('is_active', true))
            ->with(['product:id,name,name_ar,category_id', 'product.category:id,name,name_ar']);
        if (! empty($data['q'])) {
            $term = trim($data['q']);
            $query->where(function ($builder) use ($term): void {
                $builder->where('display_name', 'like', "%{$term}%")
                    ->orWhere('display_name_ar', 'like', "%{$term}%")
                    ->orWhereHas('product', fn ($p) => $p
                        ->where('name', 'like', "%{$term}%")
                        ->orWhere('name_ar', 'like', "%{$term}%")
                        ->orWhere('sku', 'like', "%{$term}%"));
            });
        }
        $menu = $query->orderBy('sort_order')->orderBy('id')->limit(500)->get();
        $available = \App\Models\LocationProduct::query()
            ->where('location_id', $location->id)
            ->whereIn('product_id', $menu->pluck('product_id'))
            ->pluck('is_available', 'product_id');

        return response()->json([
            'products' => $menu->map(fn ($item) => [
                'id' => (int) $item->product_id,
                'name' => $item->display_name_ar ?: $item->display_name
                    ?: $item->product?->name_ar ?: $item->product?->name,
                'category' => $item->product?->category?->name_ar ?: $item->product?->category?->name ?: 'أخرى',
                'available' => (bool) ($available[$item->product_id] ?? false),
                'in_menu' => (bool) $item->show_in_qr,
                // Sold through the menu only: hiding it there would leave nowhere to bring it back from.
                'can_hide' => (bool) $item->show_in_pos,
            ])->all(),
        ]);
    }

    /**
     * An explicit status setting, not a toggle, so duplicate taps are safe.
     * The required audit entry rolls back together with the status change.
     */
    public function setMenuAvailability(Request $request): \Illuminate\Http\JsonResponse
    {
        \App\Support\PosPermissions::require($request->user(), 'availability.manage');

        
// TISH-POS-FINAL-DEPENDENCIES-V29127295
$actor = $request->user();

if (!$actor->isAdmin() &&
    !\App\Support\PosPermissions::granular($actor)) {
    abort_unless(
        $actor->can('restaurant_menu.manage'), 403
    );
}

        $data = $request->validate([
            'product_id' => ['required', 'integer', 'min:1'],
            'is_available' => ['required_without:show_in_menu', 'boolean'],
            'show_in_menu' => ['required_without:is_available', 'prohibits:is_available', 'boolean'],
            'reason' => ['nullable', 'string', 'max:500'],
        ]);
        $location = $this->context->resolveLocation(
            $request->user(), $request->integer('location_id') ?: null
        );
        $productId = (int) $data['product_id'];
        // Selling stops everywhere; showing concerns the customers' menu alone.
        $forMenu = array_key_exists('show_in_menu', $data);
        $value = (bool) ($forMenu ? $data['show_in_menu'] : $data['is_available']);

        \Illuminate\Support\Facades\DB::transaction(function () use (
            $location, $productId, $forMenu, $value, $data, $request
        ): void {
            $item = \App\Models\RestaurantMenuItem::query()
                ->where('location_id', $location->id)
                ->where('product_id', $productId)
                ->where('is_active', true)
                ->where(fn ($shown) => $shown->where('show_in_pos', true)->when(! $forMenu, fn ($q) => $q->orWhere('show_in_qr', true)))
                ->whereHas('product', fn ($product) => $product->where('is_active', true))
                ->lockForUpdate()->first();
            abort_unless($item !== null, 404);
            $row = $forMenu ? $item : \App\Models\LocationProduct::query()
                ->where('location_id', $location->id)
                ->where('product_id', $productId)
                ->lockForUpdate()->firstOrFail();
            $field = $forMenu ? 'show_in_qr' : 'is_available';
            $before = (bool) $row->{$field};
            if ($before === $value) return;
            $row->update([$field => $value]);
            // Mandatory operational audit: never silently hide/reopen menu.
            \App\Models\ActivityLog::query()->create([
                'user_id' => $request->user()->id,
                'action' => $forMenu ? 'restaurant.pos.menu_visibility_changed' : 'restaurant.pos.menu_availability_changed',
                'module' => 'restaurant',
                'record_type' => $row->getTable(),
                'record_id' => $row->id,
                'old_values' => [$field => $before],
                'new_values' => [$field => $value],
                'metadata' => [
                    'location_id' => $location->id,
                    'product_id' => $productId,
                    'reason' => trim((string) ($data['reason'] ?? '')) ?: null,
                ],
                'created_at' => now(),
            ]);
        }, 3);

        return response()->json([
            'ok' => true,
            'product_id' => $productId,
            $forMenu ? 'show_in_menu' : 'is_available' => $value,
            'message' => match (true) {
                $forMenu => $value ? 'الصنف ظاهر في منيو الزبون.' : 'اختفى الصنف من منيو الزبون فقط.',
                default => $value ? 'تمت إعادة إتاحة الصنف في هذا الفرع.' : 'تم إيقاف الصنف مؤقتًا في هذا الفرع.',
            },
        ]);
    }

    /**
     * Search older saved receipts without needing access to the orders page.
     * The print endpoint independently enforces these branch/user rules.
     */
    public function receiptSearch(Request $request): \Illuminate\Http\JsonResponse
    {
        \App\Support\PosPermissions::require($request->user(), 'receipts.search');

        $data = $request->validate([
            'q' => ['nullable', 'string', 'max:150'],
            'period' => ['nullable', 'in:today,yesterday,week,all'],
            'state' => ['nullable', 'in:all,paid,open,refunded,cancelled'],
            'before' => ['nullable', 'integer', 'min:1'],
        ]);
        $location = $this->context->resolveLocation(
            $request->user(), $request->integer('location_id') ?: null
        );

        return response()->json(
            app(\App\Services\Restaurant\PosReceiptHistory::class)->search($location, $request->user(), $data)
        )->header('Cache-Control', 'no-store, private');
    }

    /**
     * Read-only current menu availability check for items already in the cart.
     * A client-side result does not replace final transactional stock checks.
     */
    public function cartAvailability(Request $request): \Illuminate\Http\JsonResponse
    {
        $data = $request->validate([
            'ids' => ['required', 'array', 'min:1', 'max:100'],
            'ids.*' => ['required', 'integer', 'distinct', 'min:1'],
            'items' => ['sometimes', 'array', 'min:1', 'max:100'],
            'items.*.product_id' => ['required', 'integer', 'min:1'],
            'items.*.product_variant_id' => ['nullable', 'integer', 'min:1'],
            'items.*.quantity' => ['required', 'numeric', 'min:0.001', 'max:10000'],

            // TISH-CART-DEMAND-V12
            'items.*.modifiers' =>
                ['sometimes','array','max:50'],
            'items.*.modifiers.*.modifier_id' =>
                ['required','integer','min:1'],
            'items.*.modifiers.*.quantity' =>
                ['required','integer','min:1','max:100'],
            'service_type' =>
                ['sometimes','in:dine_in,takeaway,delivery,outdoor'],

        ]);
        $location = $this->context->resolveLocation(
            $request->user(),
            $request->integer('location_id') ?: null
        );
        $ids = array_map('intval', $data['ids']);
        $available = $this->catalog->byIds($location->id, $ids)
            ->pluck('id')->map(fn ($id) => (int) $id)->all();

        // Advisory ingredient check for the exact selected product/variant
        // quantities. No reservations or stock writes. The order service
        // remains the authoritative atomic check, including modifiers.

        // TISH-POS-NEGATIVE-STOCK-V32
        $allowNegative = \App\Support\TishPosNegativeStock::actor($request->user());

        $shortages = [];
        $stockWarnings = [];

        if (
            !empty($data['items']) &&
            !array_diff($ids,$available)
        ) {

            foreach ($data['items'] as $item) {

                if (!in_array(
                    (int)$item['product_id'],
                    $ids,
                    true
                )) {

                    throw \Illuminate\Validation\ValidationException::withMessages([
                        'items'=>'منتج غير صالح في السلة.',
                    ]);
                }
            }

            $preview = app(
                \App\Services\Inventory\TishCartDemandService::class
            )->inspect(
                (int)$location->id,
                $data['items'],
                $data['service_type'] ?? 'dine_in',
                $allowNegative
            );

            foreach ($preview['ingredient_shortages'] as $row) {

                if (
                    $allowNegative
                    && (float) ($row['shortage'] ?? 0) > 0
                    && \App\Support\TishPosNegativeStock::canDefer(
                        (int) $location->id,
                        (int) ($row['stock_product_id'] ?? 0)
                    )
                ) {
                    $stockWarnings[] = $row;
                } else {
                    $shortages[] = $row;
                }
            }
        }

        // TISH MODIFIER STOCK STATUS
        // Preserve the existing response fields.

        $modifierAvailability = [];

        $modifierIds = \Illuminate\Support\Facades\DB::table(
            'product_modifier_groups as link'
        )
            ->join(
                'modifier_groups as g',
                'g.id','=','link.modifier_group_id'
            )
            ->join(
                'modifiers as m',
                'm.modifier_group_id','=','g.id'
            )
            ->whereIn('link.product_id',$ids)
            ->where('link.is_active',1)
            ->where('g.is_active',1)
            ->where('m.is_active',1)
            ->whereNull('g.deleted_at')
            ->whereNull('m.deleted_at')
            ->distinct()
            ->pluck('m.id');

        $availabilityService = app(
            \App\Services\Inventory\TishMenuAvailabilityService::class
        );

        foreach ($modifierIds as $modifierId) {

            $result = $availabilityService->modifier(
                (int) $location->id,
                (int) $modifierId
            );

            $modifierWarning = false;

            if (
                $allowNegative
                && !$result['available']
                && ($result['reason'] ?? null) === 'INSUFFICIENT_STOCK'
            ) {

                $missing = collect($result['requirements'] ?? [])
                    ->filter(
                        fn ($row) => (float) ($row['shortage'] ?? 0) > 0
                    );

                if ($missing->isNotEmpty() && $missing->every(
                    fn ($row) => \App\Support\TishPosNegativeStock::canDefer(
                        (int) $location->id,
                        (int) ($row['product_id'] ?? 0)
                    )
                )) {
                    $result['available'] = true;
                    $result['reason'] = null;
                    $modifierWarning = true;
                }
            }

            $modifierAvailability[] = [
                'stock_warning' => $modifierWarning,
                'modifier_id' => (int) $modifierId,
                'available' => $result['available'],
                'reason' => $result['reason'],
                'requires_order_context' =>
                    $result['requires_order_context'] ?? false,
            ];
        }

        return response()->json([
            'available_ids' => $available,
            'unavailable_ids' => array_values(array_diff($ids, $available)),
            'ingredient_shortages' => $shortages,
            'stock_warnings' => $stockWarnings,
            'negative_stock_allowed' => $allowNegative,
            'modifier_availability' => $modifierAvailability,
        ]);
    }

    public function catalog(Request $request)
    {
        $data = $request->validate([
            'q' => ['nullable', 'string', 'max:150'],
            'category_id' => ['nullable', 'integer', 'min:1'],
            'brand_id' => ['nullable', 'integer', 'min:1'],
            'popular' => ['sometimes', 'boolean'],
            'page' => ['nullable', 'integer', 'min:1'],
            'ids' => ['nullable', 'array', 'max:100'],
            'ids.*' => ['integer', 'distinct', 'min:1'],
        ]);

        $location = $this->context->resolveLocation(
            $request->user(),
            $request->integer('location_id') ?: null
        );


        // TISH-LIVE-CATALOG-V18
        if ($request->boolean('live_sync')) {

            $page = $this->catalog->page(
                $location->id, 1
            );

            $payload = [
                'products' => $this->catalog->payload(
                    $page->getCollection()
                ),
                'total' => $page->total(),
                'has_more' => $page->hasMorePages(),
                'facets' => $this->catalog->facets(
                    $location->id
                ),
            ];

            $response = response()->json($payload);

            $response->setPrivate();

            $response->headers->set(
                'Cache-Control',
                'private, no-cache'
            );

            $response->setEtag(
                hash(
                    'sha256',
                    $response->getContent()
                )
            );

            $response->isNotModified($request);

            return $response;
        }

        if (isset($data['ids'])) {
            return response()->json([
                'products' => $this->catalog->payload(
                    $this->catalog->byIds($location->id, $data['ids'])
                ),
            ]);
        }

        $page = $this->catalog->page(
            $location->id,
            (int) ($data['page'] ?? 1),
            $data['q'] ?? null,
            isset($data['category_id']) ? (int) $data['category_id'] : null,
            isset($data['brand_id']) ? (int) $data['brand_id'] : null,
            $request->boolean('popular'),
        );

        return response()->json([
            'products' => $this->catalog->payload($page->getCollection()),
            'total' => $page->total(),
            'page' => $page->currentPage(),
            'has_more' => $page->hasMorePages(),
        ]);
    }

    public function orderStatus(Request $request, Order $order, \App\Services\Orders\OrderService $orders, \App\Services\Kitchen\KitchenTicketService $kitchen): \Illuminate\Http\JsonResponse
    {
        $location = $this->context->resolveLocation($request->user(), (int) $order->location_id);
        abort_unless($order->isRestaurantOrder() && (int) $order->location_id === (int) $location->id, 403);
        $data = $request->validate([
            'action' => ['required', 'in:confirm,complete,serve_complete,approve_legacy,reject_legacy,approve_qr_transfer,reject_qr_transfer'],
            'payment_id' => ['required_if:action,approve_legacy,reject_legacy,approve_qr_transfer,reject_qr_transfer', 'nullable', 'integer'],
            'received' => ['exclude_unless:action,approve_legacy,approve_qr_transfer', 'required', 'accepted'],

            'incoming_transfer_id' => [
                'exclude_unless:action,approve_qr_transfer',
                'nullable',
                'integer',
                'min:1',
            ],
            'reason' => ['required_if:action,reject_legacy,reject_qr_transfer', 'nullable', 'string', 'min:8', 'max:500'],
        ]);
        $actor = $request->user();
        $updated = \Illuminate\Support\Facades\DB::transaction(function () use ($order, $orders, $kitchen, $data, $actor) {
            $locked = Order::query()->lockForUpdate()->findOrFail($order->id);
            $action = $data['action'];

            $requiredPosPermission = match ($action) {
                'confirm' => 'orders.confirm',
                'complete', 'serve_complete' => 'orders.complete',
                'approve_legacy', 'approve_qr_transfer' => 'payments.approve',
                'reject_legacy', 'reject_qr_transfer' => 'payments.reject',
            };

            \App\Support\PosPermissions::require(
                $actor, $requiredPosPermission
            );

            if ($action === 'serve_complete') {
                \App\Support\PosPermissions::require($actor, 'kitchen.serve');
            }


            // TISH-QR-TRANSFER-V4
            if (in_array($action, ['approve_qr_transfer', 'reject_qr_transfer'], true)) {

                abort_unless(
                    $locked->order_source === 'customer_menu'
                    && $actor->can('payments.verify'), 403
                );

                $approved = $action === 'approve_qr_transfer';

                abort_if(
                    $approved && $locked->statusValue() === 'cancelled',
                    422,
                    'لا يمكن اعتماد تحويل طلب ملغى.'
                );

                $payment = $locked->payments()
                    ->whereKey($data['payment_id'])
                    ->where('location_id', $locked->location_id)
                    ->where('status', 'pending_verification')
                    ->firstOrFail();

                $this->authorize('verify', $payment);

                // TISH-QR-APPROVAL-V273
                if ($approved) {
                    abort_unless(
                        filled($payment->payment_proof)
                        || filled($payment->sender_name),
                        422,
                        'يجب توفر إشعار التحويل أو اسم المحوّل.'
                    );
                }

                app(\App\Services\Payments\PaymentService::class)
                    ->verify(
                        $payment,
                        $approved,
                        $data['reason'] ?? null,
                        $actor,
                        isset($data['incoming_transfer_id'])
                            ? (int) $data['incoming_transfer_id']
                            : null
                    );

                $locked->refresh();

                return $locked;
            }


            if (in_array($action, ['approve_legacy', 'reject_legacy'], true)) {
                abort_unless($locked->order_source === 'restaurant_pos' && $actor->can('payments.verify'), 403);
                $this->authorize('confirm', $locked);
                $payment = $locked->payments()->whereKey($data['payment_id'])
                    ->where('location_id', $locked->location_id)->where('status', 'pending_verification')->firstOrFail();
                $approved = $action === 'approve_legacy';
                app(\App\Services\Payments\PaymentService::class)->verify($payment, $approved, $data['reason'] ?? null, $actor);
                $locked->refresh();
                if ($approved && ($locked->payment_status?->value ?? $locked->payment_status) === 'paid'
                    && ! $locked->payments()->where('status', 'pending_verification')->exists()) {
                    return $orders->confirmOrder($locked, $actor);
                }
                return $locked;
            }
            $this->authorize($action === 'confirm' ? 'confirm' : 'complete', $locked);
            $orders->assertPaymentAllows($locked, $action);
            if ($action === 'confirm') {
                return $orders->confirmOrder($locked, $actor);
            }
            if ($action === 'serve_complete') {
                abort_unless($actor->can('kitchen.ticket.serve'), 403);
                $tickets = $locked->kitchenTickets()->orderBy('id')->lockForUpdate()->get();
                if ($tickets->contains(fn ($ticket) => in_array($ticket->statusValue(), ['queued', 'preparing'], true))) {
                    throw ValidationException::withMessages(['order' => 'الطلب ما زال قيد التحضير.']);
                }
                foreach ($tickets as $ticket) {
                    if ($ticket->statusValue() === 'ready') $kitchen->serve($ticket, $actor);
                }
            }
            return $orders->completeOrder($locked, $actor);
        });
        return response()->json(['ok' => true, 'status' => $updated->statusValue(),
            'status_label' => $updated->status?->label() ?? $updated->statusValue(),
            'payment_status' =>
                $updated->payment_status?->value,
            // An accepted QR order prints by itself on the screen that accepted it.
            'print_urls' => $data['action'] === 'confirm'
                ? \App\Support\PosAcceptedOrderPrints::urls($updated, $actor) : []]);
    }

    // TISH-POS-FOLLOWUP-V29123
    public function followupOrders(Request $request): \Illuminate\Http\JsonResponse
    {
        \App\Support\PosPermissions::require($request->user(), 'followup.view');

        $this->authorize('viewAny', Order::class);
        $actor = $request->user();
        $location = $this->context->resolveLocation($actor, $request->integer('location_id') ?: null);
        abort_unless($actor->isAdmin() || (int) $actor->primaryLocation()?->id === (int) $location->id, 403);
        $request->validate(['page' => ['nullable','integer','min:1']]);
        $base = Order::query()->where('location_id', $location->id)
            ->whereNotNull('restaurant_service_type')->whereIn('status',['draft','confirmed','completed']);
        // Mutually exclusive display categories, with financial review taking precedence.
        $rules = [
            'paid_draft' => fn ($q) => $q->where('status','draft')->where('payment_status','paid'),
            'verification' => fn ($q) => $q->whereHas('payments',fn ($p) => $p->where('status','pending_verification')),
            'refund_review' => fn ($q) => $q->whereIn('status',['confirmed','completed'])
                ->whereHas('payments',fn ($p) => $p->where('status','refunded')->orWhereHas('refunds')),
            'served_paid' => fn ($q) => $q->where('status','confirmed')->where('payment_status','paid')
                ->whereHas('kitchenTickets',fn ($t) => $t->where('status','served'))
                ->whereDoesntHave('kitchenTickets',fn ($t) => $t->whereNotIn('status',['served','cancelled'])),
            'completed_balance' => fn ($q) => $q->where('status','completed')
                ->whereHas('invoice',fn ($i) => $i->where('status','active')->where('remaining_amount','>',0)),
            'rejected_draft' => fn ($q) => $q->where('status','draft')
                ->whereHas('payments',fn ($p) => $p->where('status','rejected'))
                ->whereDoesntHave('payments',fn ($p) => $p->whereIn('status',['confirmed','corrected','pending_verification'])),
            'qr_draft' => fn ($q) => $q->where('order_source','customer_menu')->where('status','draft'),
        ];
        $category = $request->query('category','all');
        abort_unless(is_string($category) && ($category==='all' || isset($rules[$category])),422);
        $counts=[]; $preceding=[]; $queries=[];
        foreach($rules as $key=>$rule){
            $query=(clone $base)->where($rule);
            foreach($preceding as $prior){
                $query->whereNot($prior);
            }
            $counts[$key]=(clone $query)->count();
            $queries[$key]=$query;
            $preceding[]=$rule;
        }
        $query=$category==='all'
            ? (clone $base)->where(function($q) use($rules){
                foreach($rules as $rule)$q->orWhere($rule);
            })
            : $queries[$category];
        $orders=$query->with(['invoice','payments.refunds','kitchenTickets'])
            ->orderByRaw("CASE WHEN status='draft' AND payment_status='paid' THEN 0 WHEN status='draft' THEN 1 ELSE 2 END")
            ->orderBy('id')->paginate(30);
        $rows=[];
        foreach($orders as $order){
            if(!$actor->can('view',$order))continue;
            $status=$order->statusValue();
            $payment=(string)$order->getRawOriginal('payment_status');
            $pending=$order->payments->contains(fn($p)=>$p->statusValue()==='pending_verification');
            $refund=$order->payments->contains(fn($p)=>$p->statusValue()==='refunded'||$p->refunds->isNotEmpty());
            $served=$order->kitchenTickets->contains(fn($t)=>$t->statusValue()==='served')
                && $order->kitchenTickets->every(fn($t)=>in_array($t->statusValue(),['served','cancelled'],true));
            $rejected=$order->payments->contains(fn($p)=>$p->statusValue()==='rejected')
                && !$order->payments->contains(fn($p)=>in_array($p->statusValue(),['confirmed','corrected','pending_verification'],true));
            $kind=match(true){
                $status==='draft' && $payment==='paid'=>'paid_draft',
                $pending=>'verification',
                in_array($status,['confirmed','completed'],true) && $refund=>'refund_review',
                $status==='confirmed' && $payment==='paid' && $served=>'served_paid',
                $status==='completed' && $order->invoice?->isActive() && (float)$order->invoice->remaining_amount>0=>'completed_balance',
                $status==='draft' && $rejected=>'rejected_draft',
                default=>'qr_draft',
            };
            $rows[]=[
                'number'=>$order->order_number,'kind'=>$kind,
                'source'=>$order->order_source==='customer_menu'?'QR':'POS',
                'total'=>(string)$order->total_amount,
                'remaining'=>$order->invoice?->isActive()?(string)$order->invoice->remaining_amount:null,
                'status'=>$order->status?->label()??$status,
                'payment'=>$order->payment_status?->label()??$payment,
                'url'=>route('orders.show',$order,false),
            ];
        }
        return response()->json(['location_id'=>(int)$location->id,'counts'=>$counts,
            'total'=>array_sum($counts),'orders'=>$rows,'page'=>$orders->currentPage(),
            'last_page'=>$orders->lastPage()])->header('Cache-Control','private, no-store');
    }


    // TISH-KITCHEN-READY-FEED-V1
    public function kitchenReadyOrders(
        Request $request
    ): \Illuminate\Http\JsonResponse {

        $actor = $request->user();

        $request->validate([
            'location_id' => [
                'nullable', 'integer', 'min:1'
            ],
        ]);

        $this->authorize('viewAny', Order::class);

        $location = $this->context->resolveLocation(
            $actor,
            $request->integer('location_id') ?: null
        );

        $orders = Order::query()
            ->where('location_id', $location->id)
            ->whereNotNull('restaurant_service_type')
            ->whereIn('status', ['confirmed', 'completed'])
            ->whereHas('kitchenTickets', fn ($query) =>
                $query->where('status', 'ready')
                    ->where('location_id', $location->id)
            )
            ->whereDoesntHave('kitchenTickets', fn ($query) =>
                $query->where(function ($ticket) use ($location) {
                    $ticket->whereNotIn('status', [
                        'ready', 'served', 'cancelled'
                    ])->orWhere(
                        'location_id', '!=', $location->id
                    );
                })
            )
            ->with([
                'restaurantTable.area',
                'kitchenTickets.station',
            ])
            ->orderBy('id')
            ->get();

        $rows = $orders
            ->filter(fn ($order) =>
                $actor->can('view', $order)
            )
            ->map(function ($order) {

                $ready = $order->kitchenTickets
                    ->filter(fn ($ticket) =>
                        $ticket->statusValue() === 'ready'
                    );

                if ($ready->isEmpty() ||
                    !$order->kitchenTickets->every(
                        fn ($ticket) => in_array(
                            $ticket->statusValue(),
                            ['ready', 'served', 'cancelled'],
                            true
                        )
                    )) {
                    return null;
                }

                $table = $order->restaurantTable;

                $stations = $ready
                    ->map(fn ($ticket) =>
                        $ticket->station?->name
                    )
                    ->filter()
                    ->unique()
                    ->values();

                // TISH-KITCHEN-READY-STABLE-KEY-V1
                $signature = $order->kitchenTickets
                    ->filter(fn ($ticket) =>
                        in_array(
                            $ticket->statusValue(),
                            ['ready', 'served'],
                            true
                        )
                    )
                    ->sortBy('id')
                    ->map(fn ($ticket) =>
                        $ticket->id . ':' .
                        ($ticket->ready_at?->timestamp ?? 0)
                    )
                    ->implode('|');

                return [
                    'id' => (int) $order->id,
                    'number' => $order->order_number,
                    'table' => $table?->displayName(),
                    'area' => $table?->area?->name,
                    'service' =>
                        $order->restaurant_service_type?->label(),
                    'stations' => $stations,
                    'ready_at' => $ready
                        ->max('ready_at')?->toIso8601String(),
                    'ready_key' => hash(
                        'sha256',
                        $order->id . ':' . $signature
                    ),
                    'url' => route(
                        'orders.show', $order, false
                    ),
                ];
            })
            ->filter()
            ->values();

        return response()->json([
            'ok' => true,
            'location_id' => (int) $location->id,
            'count' => $rows->count(),
            'orders' => $rows,
        ])->header('Cache-Control', 'private, no-store');
    }

    public function qrOrders(Request $request)
    {
        \App\Support\PosPermissions::require($request->user(), 'qr.view');

        $data = $request->validate([
            'q' => ['nullable', 'string', 'max:100'],
            'page' => ['nullable', 'integer', 'min:1'],
        ]);
        $location = $this->context->resolveLocation(
            $request->user(), $request->integer('location_id') ?: null
        );

        // TISH-POS-LIVE-ALERTS-V1
        if ($request->boolean('live_alerts')) {
            $request->validate([
                'after_id' => ['nullable', 'integer', 'min:0'],
                'detail_id' => ['nullable', 'integer', 'min:1'],
                'ringing' => ['nullable', 'string', 'max:1500', 'regex:/^\d+(,\d+)*$/'],
            ]);

            $base = Order::query()
                ->where('location_id', $location->id);

            $open = (clone $base)
                ->whereIn('status', ['draft', 'confirmed']);

            $qr = (clone $base)
                ->where('order_source', 'customer_menu');

            $after = $request->integer('after_id');

            $latestId = (int) (clone $qr)->max('id');

            // TISH-QR-APPROVAL-V3
            $detailId = $request->integer('detail_id');

            $incoming = $detailId > 0
                ? (clone $qr)
                    ->whereKey($detailId)
                    ->with(['customer','restaurantTable','items.modifiers','payments.paymentMethod'])
                    ->get()
                : ($request->has('after_id')
                ? (clone $qr)
                    ->where('id', '>', $after)
                    ->where('id', '<=', $latestId)
                    ->orderBy('id')
                    ->limit(100)
                    ->with(['customer', 'restaurantTable', 'items.modifiers','payments.paymentMethod'])
                    ->get([
                        'id',
                        'order_number',
                        'status',
                        'restaurant_service_type',
                        'customer_id',
                        'guest_name',
                        'restaurant_table_id',
                        'payment_status',
                        'total_amount',
                        'notes',
                        'location_id',
                        'order_source',
                        'payment_arrangement',
                    ])
                : collect());

            return response()->json([
                'ok' => true,
                'location_id' => $location->id,
                'open_orders_count' => (clone $open)->count(),
                'open_qr_count' => (clone $open)
                    ->where('order_source', 'customer_menu')
                    ->count(),
                // TISH-QR-RECENT-BADGE-V2893
                'recent_qr_count' => (clone $qr)
                    ->where('status', '!=', 'cancelled')
                    ->where('created_at', '>=', now('UTC')->subMinutes(10))
                    ->where('created_at', '<=', now('UTC'))
                    ->count(),
                // TISH-PAYMENT-RETRY-WORKFLOW-V283

                'retry_alerts' =>
                    ! $detailId
                    && $request->user()->can('payments.verify')

                    ? \App\Models\Payment::query()
                        ->where('order_type', 'order')
                        ->where('location_id', $location->id)
                        ->whereNotNull('retry_of_payment_id')
                        ->where('status', 'pending_verification')
                        ->whereIn(
                            'order_id',
                            (clone $qr)
                                ->whereIn('status', ['draft', 'confirmed'])
                                ->select('id')
                        )
                        ->orderBy('id')
                        ->get()
                        ->filter(fn ($payment) =>
                            $request->user()->can('view', $payment)
                            && $request->user()->can('verify', $payment)
                        )
                        ->map(fn ($payment) => [
                            'payment_id' => (int) $payment->id,
                            'order_id' => (int) $payment->order_id,
                        ])
                        ->values()

                    : [],

                // Of the orders this screen still rings for, those nobody has accepted or cancelled yet.
                'still_ringing' => $request->filled('ringing')
                    ? (clone $qr)->whereKey(array_map('intval', explode(',', $request->input('ringing'))))
                        ->where('status', 'draft')->pluck('id')
                    : [],
                'latest_id' => $latestId,
                'next_cursor' => $incoming->count() === 100
                    ? (int) $incoming->last()->id
                    : max($after, $latestId),
                'incoming' => $incoming
                    ->reject(fn ($order) =>
                        !$detailId && $order->statusValue() === 'cancelled')
                    ->map(fn ($order) => [
                        'id' => $order->id,
                        'number' => $order->order_number,
                        'status' => $order->statusValue(),
                        // TISH-POS-ALERT-DETAILS-V2
                        'confirm_url' => route('restaurant.pos.orders.status', $order),
                        // TISH-QR-PAYMENT-PAYLOAD-V4
                        'transfers' => $order->payments
                            ->filter(fn ($payment) =>
                                (
                                    filled($payment->payment_proof)
                                    || $payment->isPendingVerification()
                                    || filled($payment->sender_name)
                                    || filled($payment->reference_number)
                                )
                                && $request->user()->can('view', $payment)
                            )
                            ->map(fn ($payment) => [
                                'id' => $payment->id,
                                'method' => $payment->paymentMethod?->name,
                                'amount' => $payment->amount,
                                'reference' => $payment->reference_number,
                                'status' => $payment->statusValue(),
                                'status_label' => $payment->status?->label(),
                                // TISH-QR-FLEX-TRANSFER-V272
                                'sender_name' => $payment->sender_name,

                                // TISH-TRANSFER-MATCHING-V2792

                                'incoming_bank_transfer_id' =>
                                    $payment->incoming_bank_transfer_id,

                                'retry_attempt' =>
                                    $payment->retry_of_payment_id ? 2 : 1,

                                'matching_candidates' =>
                                    $request->integer('detail_id') > 0
                                    && $payment->statusValue() === 'pending_verification'
                                    && $request->user()->can('verify', $payment)

                                    ? app(\App\Services\Payments\IncomingTransferMatchingService::class)
                                        ->candidates($payment, $request->user())

                                    : null,

                                'evidence_mode' =>
                                    $payment->customer_evidence_mode,

                                'sender_last4' =>
                                    $payment->sender_account_last4,

                                'claimed_transfer_at' =>
                                    $payment->claimed_transfer_at
                                        ?->copy()
                                        ->timezone(\App\Support\BusinessTime::timezone())
                                        ->format('d/m/Y H:i'),
                                'has_proof' => filled($payment->payment_proof),
                                'proof_url' => filled($payment->payment_proof)
                                    ? route('payments.proof', ['payment' => $payment->id, 'gallery' => 1])
                                    : null,
                                'can_verify' =>
                                    $request->user()->can('payments.verify')
                                    && $request->user()->can('verify', $payment)
                                    && $order->statusValue() !== 'cancelled',
                                'can_reject' =>
                                    $request->user()->can('payments.verify')
                                    && $request->user()->can('verify', $payment),
                            ])->values(),


                        'can_confirm' =>
                            $order->isRestaurantOrder()
                            && $order->statusValue() === 'draft'
                            && $request->user()->can('confirm', $order)
                            && !$order->payments->contains(
                                fn ($payment) => $payment->isPendingVerification()
                            )
                            && (
                                !in_array(
                                    ($order->payment_arrangement?->value ?? $order->payment_arrangement),
                                    [
                                        'pay_now',
                                        \App\Enums\PaymentArrangement::PendingVerification->value
                                    ],
                                    true
                                )
                                || ($order->payment_status?->value ?? $order->payment_status) === 'paid'
                            ),
                        'payment_pending' =>
                            $order->payments->contains(
                                fn ($payment) => $payment->isPendingVerification()
                            ),
                        'status_label' => $order->status?->label()
                            ?? $order->statusValue(),
                        'payment_status' =>
                            $order->payment_status?->value,
                        'customer' => $order->customer?->name
                            ?: $order->guest_name ?: 'عميل نقدي',
                        'table' => $order->restaurantTable?->name
                            ?: $order->restaurantTable?->code,
                        'total' => $order->total_amount,
                        'notes' => $order->notes,
                        'items' => $order->items->map(fn ($item) => [
                            'name' => $item->product_name,
                    // TISH-POS-QR-ADDONS-V2
                    'modifiers' => $item->modifiers
                        ->map(fn ($addon) => [
                            'id' => (int) $addon->modifier_id,
                            'name' => $addon->modifier_name_snapshot,
                            'quantity' => (int) $addon->quantity,
                            'price' => (float) $addon->price_delta_snapshot,
                            'total' => (float) $addon->total_delta_snapshot,
                        ])->values(),
        
                            'variant' => $item->variant_name_snapshot,
                            'quantity' => (float) $item->quantity,
                            'price' => $item->line_total,
                            'notes' => $item->kitchen_notes,
                        ])->values(),

                        'service' =>
                            $order->restaurant_service_type?->label()
                            ?? 'طلب QR',
                    ])->values(),
            ])->header('Cache-Control', 'no-store');
        }

        $orders = Order::query()
            ->where('location_id', $location->id)
            ->where('order_source', 'customer_menu')
            ->with(['customer', 'restaurantTable', 'items.modifiers'])
            ->when(trim($data['q'] ?? '') !== '', fn ($query) => $query
                ->where(fn ($search) => $search
                    ->where('order_number', 'like', '%'.trim($data['q']).'%')
                    ->orWhere('guest_name', 'like', '%'.trim($data['q']).'%')
                    ->orWhereHas('customer', fn ($customer) => $customer
                        ->where('name', 'like', '%'.trim($data['q']).'%'))))
            // TISH-POS-ORDER-SORT-BADGE-V2894
            ->orderByDesc('order_number')
            ->orderByDesc('id')
            ->paginate(20, ['*'], 'page', (int) ($data['page'] ?? 1));

        return response()->json([
            'orders' => $orders->getCollection()->map(fn (Order $order) => [
                'id' => $order->id,
                'number' => $order->order_number,
                'status' => $order->status?->label() ?? $order->statusValue(),
                // TISH-QR-PAYMENT-STATUS-V275
                'payment_status' => $order->payment_status?->value,
                'service' => $order->restaurant_service_type?->label() ?? 'طلب QR',
                'customer' => $order->customer?->name ?: $order->guest_name ?: 'عميل نقدي',
                'items' => $order->items->map(fn ($item) => [
                    'name' => $item->product_name,
                    // TISH-POS-QR-ADDONS-V2
                    'modifiers' => $item->modifiers
                        ->map(fn ($addon) => [
                            'id' => (int) $addon->modifier_id,
                            'name' => $addon->modifier_name_snapshot,
                            'quantity' => (int) $addon->quantity,
                            'price' => (float) $addon->price_delta_snapshot,
                            'total' => (float) $addon->total_delta_snapshot,
                        ])->values(),
        
                    'quantity' => (float) $item->quantity,
                ])->values(),
                'url' => $request->user()->can('orders.view')
                    ? route('orders.show', $order)
                    : null,
            ])->values(),
            'has_more' => $orders->hasMorePages(),
        ]);
    }


    // TISH-POS-TRANSFER-V193

    private function posTransferBalance(Order $order): array
    {
        $payments = \App\Models\Payment::query()
            ->where('order_type', 'order')
            ->where('order_id', $order->id)
            ->withSum('refunds as refunded_amount', 'amount')
            ->get();

        $paid = $payments->filter(fn ($p) =>
            in_array($p->statusValue(),
                ['confirmed','corrected','refunded'], true)
        )->sum(fn ($p) =>
            max(0, (float) $p->amount -
                (float) ($p->refunded_amount ?? 0))
        );

        $pending = $payments->filter(fn ($p) =>
            $p->statusValue() === 'pending_verification'
        )->sum('amount');

        $total = round((float) $order->total_amount, 2);

        return [
            'total' => $total,
            'paid' => round($paid, 2),
            'pending' => round($pending, 2),
            'remaining' => round(max(0, $total-$paid-$pending), 2),
        ];
    }


    // TISH-APPEND-V36

    // TISH-HOSPITALITY-RECOVERY-API-V1

    public function recoverHospitality(
        Request $request,
        Order $order
    ) {
        $actor = $request->user();

        abort_unless(
            $actor
            && $actor->can('update', $order)
            && \App\Services\Restaurant\Hospitality\HospitalityPolicy::allowsRecovery($actor)
            && \App\Support\TishPosNegativeStock::order(
                $order, $actor
            ),
            403
        );

        $location = $this->context->resolveLocation(
            $actor,
            (int) $order->location_id
        );

        abort_unless(
            (int) $location->id === (int) $order->location_id,
            403
        );

        $data = $request->validate([
            'operation_token' => ['required', 'uuid'],
            'action' => ['required', 'in:status,cancel'],
        ]);

        $cancel = $data['action'] === 'cancel';

        abort_unless(
            $cancel
                ? $request->isMethod('post')
                : $request->isMethod('get'),
            405
        );

        $result = app(
            \App\Services\Restaurant\Hospitality\HospitalityRecoveryService::class
        )->resolve(
            $order,
            $actor,
            $data['operation_token'],
            $cancel
        );

        return response()->json(array_merge([
            'ok' => true,
            'order_id' => (int) $order->id,
            'operation_token' => strtolower(
                $data['operation_token']
            ),
        ], $result))->header(
            'Cache-Control', 'private, no-store'
        );
    }

    public function applyHospitality(
        Request $request,
        Order $order
    ) {
        $actor = $request->user();

        abort_unless(
            $actor
            && $actor->can('update', $order)
            && \App\Support\TishPosNegativeStock::order(
                $order,
                $actor
            ),
            403
        );

        $location = $this->context->resolveLocation(
            $actor,
            (int) $order->location_id
        );

        abort_unless(
            (int) $location->id === (int) $order->location_id,
            403
        );

        $data = $request->validate([
            'mode' => [
                'required',
                'in:append_item,convert_item,convert_order',
            ],
            'operation_token' => ['required', 'uuid'],
            'reason' => ['required', 'string', 'min:3', 'max:300'],
            'expected_total_cents' => [
                'required', 'integer', 'min:0',
            ],
            'order_item_id' => [
                'required_if:mode,convert_item',
                'prohibited_unless:mode,convert_item',
                'integer', 'min:1',
            ],
            'item' => [
                'required_if:mode,append_item',
                'prohibited_unless:mode,append_item',
                'array:product_id,product_variant_id,quantity,kitchen_notes,modifiers',
            ],
            'item.product_id' => [
                'required_with:item', 'integer', 'min:1',
            ],
            'item.product_variant_id' => [
                'nullable', 'integer', 'min:1',
            ],
            'item.quantity' => [
                'required_with:item', 'numeric',
                'min:0.001', 'max:10000',
            ],
            'item.kitchen_notes' => [
                'nullable', 'string', 'max:500',
            ],
            'item.modifiers' => ['nullable', 'array'],
            'item.modifiers.*' => [
                'integer', 'min:1', 'distinct',
            ],
        ]);

        abort_unless(
            \App\Services\Restaurant\Hospitality\HospitalityPolicy::allows(
                $actor,
                $data['mode']
            ),
            403
        );

        $token = $data['operation_token'];
        $reason = trim($data['reason']);
        $expected = (int) $data['expected_total_cents'];

        $event = match ($data['mode']) {
            'append_item' => app(
                \App\Services\Restaurant\Hospitality\AppendHospitalityService::class
            )->append(
                $order,
                $actor,
                $data['item'],
                $token,
                $reason,
                $expected
            ),

            'convert_item' => app(
                \App\Services\Restaurant\Hospitality\ItemHospitalityService::class
            )->convert(
                $order,
                $actor,
                (int) $data['order_item_id'],
                $token,
                $reason,
                $expected
            ),

            'convert_order' => app(
                \App\Services\Restaurant\Hospitality\FullOrderHospitalityService::class
            )->convert(
                $order,
                $actor,
                $token,
                $reason,
                $expected
            ),
        };

        $updated = $order->fresh(['invoice']);
        $invoice = $updated->invoice;

        return response()->json([
            'ok' => true,
            'message' => 'تم اعتماد الضيافة بنجاح.',
            'event_id' => (int) $event->id,
            'operation_token' => $event->operation_token,
            'mode' => $event->mode,
            'order_id' => (int) $updated->id,
            'order_item_id' => $event->order_item_id,
            'invoice_id' => (int) $invoice->id,
            'order_number' => $updated->order_number,
            'invoice_number' => $invoice->invoice_number,
            'table_id' => (int) $updated->restaurant_table_id,
            'session_id' => (int) $updated->restaurant_table_session_id,
            'gross_cents' => $event->gross_after_cents,
            'hospitality_cents' => $event->hospitality_after_cents,
            'total_cents' => (int) round(
                (float) $invoice->total_amount * 100
            ),
            'paid_cents' => (int) round(
                (float) $invoice->paid_amount * 100
            ),
            'due_cents' => (int) round(
                (float) $invoice->remaining_amount * 100
            ),
        ])->header('Cache-Control', 'private, no-store');
    }

    public function appendPosItem(Request $request, Order $order)
    {
        $user=$request->user();

        abort_unless(
            $user->can('update',$order)
            && \App\Support\TishPosNegativeStock::order($order,$user),
            403
        );

        $location=$this->context->resolveLocation(
            $user,
            (int)$order->location_id
        );

        abort_unless(
            (int)$location->id===(int)$order->location_id,
            403
        );


        // TISH-RECOVERY-ENDPOINT-V94

        if ($request->has('batch_recovery')) {

            $recovery = $request->validate([
                'batch_recovery' => [
                    'required',
                    'in:status,cancel'
                ],
                'batch_token' => [
                    'required',
                    'uuid'
                ],
            ]);

            $cancel =
                $recovery['batch_recovery'] === 'cancel';

            abort_unless(
                $cancel
                    ? $request->isMethod('post')
                    : $request->isMethod('get'),
                405
            );

            $result = app(
                \App\Services\Orders\PosBatchAppendService::class
            )->recovery(
                $order,
                $recovery['batch_token'],
                $user,
                $cancel
            );

            return response()->json($result)
                ->header(
                    'Cache-Control',
                    'private, no-store'
                );
        }

        abort_unless(
            $order->statusValue()==='confirmed',
            422,
            'الطلب غير متاح للإضافة.'
        );

        if ($request->isMethod('get')) {

            $ids=\Illuminate\Support\Facades\DB::table(
                'restaurant_menu_items'
            )
                ->where('location_id',$location->id)
                ->where('is_active',true)
                ->where('show_in_pos',true)
                ->pluck('product_id')
                ->map(fn($id)=>(int)$id)
                ->unique()
                ->values()
                ->all();

            $products=$this->catalog->payload(
                $this->catalog->byIds(
                    $location->id,$ids
                )
            );

            return response()->json([
                'order_number'=>$order->order_number,
                'balance'=>$this->posTransferBalance($order),
                'batch_append_enabled' => (bool) config('restaurant.pos_batch_append_enabled', false),
                'products' =>$products
            ])->header('Cache-Control','private, no-store');
        }


        // TISH-POS-BATCH-APPEND-V61

        if ($request->has('batch_token') || $request->has('items')) {

            $data = $request->validate([
                'batch_token' => ['required', 'uuid'],
                'expected_total' => ['required', 'numeric', 'min:0'],

                'items' => ['required', 'array', 'list', 'min:1', 'max:30'],

                'items.*' => [
                    'required',
                    'array:product_id,product_variant_id,quantity,kitchen_notes,modifiers'
                ],

                'items.*.product_id' => [
                    'required', 'integer', 'min:1'
                ],

                'items.*.product_variant_id' => [
                    'nullable', 'integer', 'min:1'
                ],

                'items.*.quantity' => [
                    'required', 'numeric', 'min:0.001', 'max:10000'
                ],

                'items.*.kitchen_notes' => [
                    'nullable', 'string', 'max:500'
                ],

                'items.*.modifiers' => [
                    'sometimes', 'array', 'list', 'max:50'
                ],

                'items.*.modifiers.*' => [
                    'required', 'array:modifier_id,quantity'
                ],

                'items.*.modifiers.*.modifier_id' => [
                    'required', 'integer', 'min:1'
                ],

                'items.*.modifiers.*.quantity' => [
                    'required', 'integer', 'min:1', 'max:100'
                ],
            ]);

            foreach ($data['items'] as $index => $line) {

                $ids = array_map(
                    'intval',
                    array_column(
                        $line['modifiers'] ?? [],
                        'modifier_id'
                    )
                );

                if (count($ids) !== count(array_unique($ids))) {
                    throw \Illuminate\Validation\ValidationException::withMessages([
                        "items.$index.modifiers" =>
                            'لا يمكن تكرار الإضافة داخل الصنف نفسه.'
                    ]);
                }
            }

            // Keep batch mode disabled until integration tests pass.
            abort_unless(
                config('restaurant.pos_batch_append_enabled', false),
                503,
                'الحفظ الجماعي غير مفعل حالياً.'
            );

            $updated = app(
                \App\Services\Orders\PosBatchAppendService::class
            )->append($order, $data, $user);

            return response()->json([
                'ok' => true,
                'order_id' => $updated->id,
                'order_number' => $updated->order_number,
                'invoice_number' => $updated->invoice?->invoice_number,
                'balance' => $this->posTransferBalance($updated),
                'invoice_print_url' => route(
                    'restaurant.pos.orders.invoice-print',
                    $updated
                ),
                'message' => 'تم حفظ جميع الإضافات في الفاتورة نفسها.'
            ]);
        }

        $data=$request->validate([
            'append_token'=>['required','uuid'],
            'expected_total'=>['required','numeric','min:0'],
            'product_id'=>['required','integer','min:1'],
            'product_variant_id'=>['nullable','integer','min:1'],
            'quantity'=>['required','numeric','min:0.001','max:10000'],
            'kitchen_notes'=>['nullable','string','max:500'],
            'modifiers'=>['sometimes','array','max:50'],
            'modifiers.*.modifier_id'=>['required','integer','distinct','min:1'],
            'modifiers.*.quantity'=>['required','integer','min:1','max:100'],
        ]);

        $updated=app(\App\Services\Orders\OrderService::class)
            ->appendPosLine($order,$data,$user);

        return response()->json([
            'ok'=>true,
            'order_id'=>$updated->id,
            'order_number'=>$updated->order_number,
            'invoice_number'=>$updated->invoice?->invoice_number,
            'balance'=>$this->posTransferBalance($updated),
            'invoice_print_url'=>route(
                'restaurant.pos.orders.invoice-print',
                $updated
            ),
            'message'=>'تمت إضافة الصنف إلى الفاتورة نفسها.'
        ]);
    }

    public function collectTransfer(Request $request, Order $order)
    {
        \App\Support\PosPermissions::require($request->user(), 'transfers.collect');

        $user = $request->user();

        abort_unless($user->can('payments.record'), 403);

        $location = $this->context->resolveLocation(
            $user, $request->integer('location_id') ?: null
        );

        abort_unless((int) $order->location_id === (int) $location->id, 403);

        abort_unless($order->order_source === 'restaurant_pos', 403);

        abort_if($order->statusValue() === 'cancelled', 422);

        if ($request->isMethod('get')) {

            $methods = \App\Models\PaymentMethod::query()
                ->active()
                ->whereIn('type', ['bank_transfer','electronic_wallet'])
                ->where(function ($q) use ($location) {
                    $q->whereDoesntHave('locationPaymentMethods')
                      ->orWhereHas('locationPaymentMethods',
                        fn ($a) => $a->where('location_id',$location->id)
                                     ->where('is_active',true));
                })->orderBy('sort_order')->get();

            $accounts = \App\Models\LocationPaymentAccount::query()
                ->where('location_id', $location->id)
                ->where('is_active', true)
                ->whereIn('payment_method_id', $methods->pluck('id'))
                ->get(['id','payment_method_id','name','provider_name']);

            // TISH-CASH-COLLECTION-V33.1

            $cashMethod = \App\Models\PaymentMethod::query()
                ->active()
                ->where('type','cash')
                ->where(function ($q) use ($location) {
                    $q->whereDoesntHave('locationPaymentMethods')
                      ->orWhereHas('locationPaymentMethods',
                        fn ($a) => $a->where('location_id',$location->id)
                                     ->where('is_active',true));
                })
                ->orderBy('sort_order')
                ->orderBy('id')
                ->first();

            return response()->json([
                'can_split' => \App\Support\PosPermissions::allows($user, 'payments.split')
                    && \App\Support\PosPermissions::allows($user, 'payments.cash')
                    && \App\Support\PosPermissions::allows($user, 'payments.electronic'),
                'cash_method' => $cashMethod ? [
                    'id' => $cashMethod->id,
                    'name' => $cashMethod->name_ar ?: $cashMethod->name,
                    'type' => 'cash',
                ] : null,
                'number' => $order->order_number,
                'balance' => $this->posTransferBalance($order),
                'methods' => $methods->map(fn ($m) => [
                    'id' => $m->id,
                    'name' => $m->name_ar ?: $m->name,
                ]),
                'accounts' => $accounts,
            ])->header('Cache-Control','private, no-store');
        }

        // A mixed request omits the single-payment amount, so even a previous
        // version of this endpoint cannot accidentally collect just one part.
        $mixed = $request->hasAny(['cash_method_id', 'cash_received', 'change_returned', 'transfer_amount']);
        if ($mixed) {
            foreach (['payments.split', 'payments.cash', 'payments.electronic'] as $permission) {
                \App\Support\PosPermissions::require($user, $permission);
            }
        }

        $data = $request->validate([
            'payment_method_id' => ['required','integer'],
            'location_payment_account_id' => ['nullable','integer'],
            'amount' => $mixed ? ['missing'] : ['required','numeric','min:0.01','decimal:0,2'],
            'cash_method_id' => [$mixed ? 'required' : 'sometimes', 'integer'],
            'cash_received' => [$mixed ? 'required' : 'sometimes', 'numeric', 'decimal:0,2', 'min:0.01', 'max:99999999.99'],
            'change_returned' => [$mixed ? 'required' : 'sometimes', 'numeric', 'decimal:0,2', 'min:0', 'lt:cash_received'],
            'transfer_amount' => [$mixed ? 'required' : 'sometimes', 'numeric', 'decimal:0,2', 'min:0.01', 'max:99999999.99'],
            'expected_remaining' => ['required','numeric','min:0'],
            'request_token' => [$mixed ? 'required' : 'nullable','uuid'],
            'reference_number' => ['nullable','string','max:100'],
            'sender_name' => ['nullable','string','max:150'],
            'sender_phone' => ['nullable','string','max:50'],
            'payment_received_confirmed' => ['accepted'],
        ]);

        return \Illuminate\Support\Facades\DB::transaction(
            function () use ($data,$order,$user,$mixed) {

                $locked = Order::query()
                    ->lockForUpdate()->findOrFail($order->id);

                abort_if($locked->statusValue() === 'cancelled',422);

                // TISH-POS-COLLECTION-IDEMPOTENCY-V1

                $token = $data['request_token'] ?? null;

                $cash = [];
                if ($mixed) {
                    $cash = [
                        'method_id' => (int) $data['cash_method_id'],
                        'received' => (int) round((float) $data['cash_received'] * 100),
                        'returned' => (int) round((float) $data['change_returned'] * 100),
                    ];
                    $data['amount'] = $data['transfer_amount'];
                    unset($data['cash_method_id'], $data['cash_received'], $data['change_returned'], $data['transfer_amount']);
                }

                $requestHash = hash('sha256', json_encode([
                    'order_id' => (int) $locked->id,
                    'user_id' => (int) $user->id,
                    'method_id' => (int) $data['payment_method_id'],
                    'account_id' => (int) ($data['location_payment_account_id'] ?? 0),
                    'amount_cents' => (int) round((float) $data['amount'] * 100),
                    'expected_cents' => (int) round((float) $data['expected_remaining'] * 100),
                    'reference' => $data['reference_number'] ?? null,
                    'sender_phone' => $data['sender_phone'] ?? null,
                ] + ($mixed ? ['cash' => $cash] : [])
                    + (isset($data['sender_name']) ? ['sender_name' => $data['sender_name']] : []), JSON_THROW_ON_ERROR));

                if ($token !== null) {
                    $existing = \App\Models\Payment::query()
                        ->where('order_type', 'order')
                        ->where('order_id', $locked->id)
                        ->where('pos_collection_token', $token)
                        ->first();

                    if ($existing) {
                        abort_unless(
                            (int) $existing->received_by === (int) $user->id,
                            403
                        );

                        if (! hash_equals(
                            (string) $existing->pos_collection_hash,
                            $requestHash
                        )) {
                            throw \Illuminate\Validation\ValidationException::withMessages([
                                'request_token' =>
                                    'تم استخدام رمز التحصيل مع بيانات مختلفة.',
                            ]);
                        }

                        return response()->json([
                            'ok' => true,
                            'replayed' => true,
                            'payment_id' => $existing->id,
                            'status' => $existing->statusValue(),
                            'balance' => $this->posTransferBalance($locked->fresh()),
                        ]);
                    }
                }

                $balance = $this->posTransferBalance($locked);

                if (abs($balance['remaining'] -
                    (float) $data['expected_remaining']) > 0.004) {
                    throw \Illuminate\Validation\ValidationException::withMessages([
                        'amount' => 'تغير رصيد الطلب. أغلق النافذة وافتحها مجددًا.',
                    ]);
                }

                $method = \App\Models\PaymentMethod::query()
                    ->active()
                    ->where(function ($q) use ($locked) {
                        $q->whereDoesntHave('locationPaymentMethods')
                          ->orWhereHas('locationPaymentMethods',
                            fn ($a) => $a
                                ->where('location_id',$locked->location_id)
                                ->where('is_active',true));
                    })
                    ->findOrFail($data['payment_method_id']);

                $type = (string)$method->type;

                abort_unless(in_array($type,
                    ['cash','bank_transfer','electronic_wallet'],true),422);

                if (
                    (int)round((float)$data['amount']*100)
                    > (int)round($balance['remaining']*100)
                ) {
                    throw \Illuminate\Validation\ValidationException::withMessages([
                        'amount' => 'المبلغ أكبر من المتبقي على الطلب.',
                    ]);
                }

                if ($mixed) {
                    $netCents = $cash['received'] - $cash['returned'];
                    $bankCents = (int) round((float) $data['amount'] * 100);
                    if ($netCents <= 0 || $netCents + $bankCents !== (int) round($balance['remaining'] * 100)) {
                        throw \Illuminate\Validation\ValidationException::withMessages([
                            'amount' => 'صافي النقد والحوالة يجب أن يساويا المتبقي على الطلب.',
                        ]);
                    }
                    if ($type === 'cash' || !\App\Models\PaymentMethod::query()->active()
                        ->where('type', 'cash')->whereKey($cash['method_id'])->lockForUpdate()->first()) {
                        throw \Illuminate\Validation\ValidationException::withMessages([
                            'payment_method_id' => 'اختر طريقة نقدية وحوالة متاحتين للفرع.',
                        ]);
                    }
                }

                if ($type === 'cash') {

                    // Cash uses the existing cash payment method.
                    // Never route cash to a transfer account.

                    unset(
                        $data['location_payment_account_id'],
                        $data['reference_number'],
                        $data['sender_name'],
                        $data['sender_phone']
                    );

                } else {

                    $accountId = (int)(
                        $data['location_payment_account_id'] ?? 0
                    );

                    $accountValid =
                        \App\Models\LocationPaymentAccount::query()
                            ->whereKey($accountId)
                            ->where('location_id',$locked->location_id)
                            ->where('payment_method_id',$method->id)
                            ->where('is_active',true)
                            ->exists();

                    if (!$accountValid) {
                        throw \Illuminate\Validation\ValidationException::withMessages([
                            'location_payment_account_id' =>
                                'يرجى اختيار حساب حوالة صالح لهذا الفرع.',
                        ]);
                    }
                }

                unset(
                    $data['expected_remaining'],
                    $data['request_token']
                );

                $data['order_type'] = 'order';
                $data['order_id'] = $locked->id;

                $service = app(\App\Services\Payments\PaymentService::class);
                // Both entries share the order lock and transaction. Only the
                // transfer carries the reference, receiving account and retry token.
                if ($mixed) {
                    $cashPayment = $service->recordPayment([
                        'order_type' => 'order',
                        'order_id' => $locked->id,
                        'payment_method_id' => $cash['method_id'],
                        'amount' => $netCents / 100,
                    ], $user, cashierCheckout: true, internalCollection: true);
                    if ($cashPayment->statusValue() !== 'confirmed') {
                        throw \Illuminate\Validation\ValidationException::withMessages([
                            'cash_method_id' => 'تعذر تأكيد الدفعة النقدية.',
                        ]);
                    }
                }

                $payment = $service->recordPayment(
                    $data,
                    $user,
                    cashierCheckout: true,
                    internalCollection: true
                );

                if ($token !== null) {
                    \Illuminate\Support\Facades\DB::table('payments')
                        ->where('id', $payment->id)
                        ->update([
                            'pos_collection_token' => $token,
                            'pos_collection_hash' => $requestHash,
                        ]);
                }

                return response()->json([
                    'ok' => true,
                    'replayed' => false,
                    'payment_id' => $payment->id,
                    'status' => $payment->statusValue(),
                    'balance' => $this->posTransferBalance($locked),
                ]);
            }
        );
    }

    /**
     * Whether a sale whose answer was lost reached the server. The cashier's
     * own request token finds it; nothing is created here.
     */
    public function saleStatus(Request $request, string $token): \Illuminate\Http\JsonResponse
    {
        \App\Support\PosPermissions::require($request->user(), 'orders.create');
        $location = $this->context->resolveLocation(
            $request->user(), $request->integer('location_id') ?: null
        );
        $order = Order::query()
            ->where('public_request_token', $token)
            ->where('order_source', 'restaurant_pos')
            ->where('location_id', $location->id)
            ->where('created_by', $request->user()->id)
            ->first();

        return response()
            ->json($order ? $this->savedSale($order, $request->user()) : ['ok' => true, 'order_id' => null])
            ->header('Cache-Control', 'private, no-store');
    }

    /** Bank of Palestine, Jawwal Pay and Pal Pay first, then what the branch used most in 30 days; three in all. */
    private function quickPaymentMethods(\Illuminate\Support\Collection $methods, int $locationId): \Illuminate\Support\Collection
    {
        $eligible = $methods->filter(fn (PaymentMethod $method): bool => $method->type !== 'cash');
        $used = \Illuminate\Support\Facades\Cache::remember("pos.quick-methods.{$locationId}", now()->addHours(6),
            fn (): array => \App\Models\Payment::query()
                ->where('location_id', $locationId)
                ->where('order_type', 'order')
                ->where('status', 'confirmed')
                ->where('created_at', '>=', now()->subDays(30))
                ->groupBy('payment_method_id')
                ->selectRaw('payment_method_id, count(*) as uses')
                ->pluck('uses', 'payment_method_id')->all());

        $known = array_column(\App\Enums\ElectronicPaymentMethod::cases(), 'value');

        return $eligible->sortByDesc(fn (PaymentMethod $method): array => [
            in_array(strtolower((string) $method->code), $known, true)
                || in_array(trim((string) $method->name_ar), ['بنك فلسطين', 'جوال باي', 'بال باي'], true),
            (int) ($used[$method->id] ?? 0),
        ])
            ->take(3)->values();
    }

    /** What the cashier screen needs after a sale is saved. */
    private function savedSale(Order $order, \App\Models\User $user): array
    {
        $order->loadMissing(['invoice', 'kitchenTickets']);

        $status =
            $order->status instanceof \BackedEnum
                ? $order->status->value
                : (string) $order->status;

        $hasPendingPayment = $order->payments()
            ->where('status', 'pending_verification')->exists();
        $message = $status === 'draft'
            ? 'تم إنشاء طلب المطعم وهو بانتظار تحقق الدفع.'
            : ($hasPendingPayment
                ? 'تم تأكيد الطلب. بعض الدفعات بانتظار التحقق ولا تُحتسب مدفوعة حتى اعتمادها.'
                : 'تم إنشاء طلب المطعم وتأكيده بنجاح.');

        return [
            'ok' => true,

            'message' => $message,

            'order_id' =>
                (int) $order->id,

            'order_number' =>
                (string)
                $order->order_number,

            'status' => $status,

            // TISH-KOT-KEEP-OPEN-V1
            // Offered only to those who may edit; anyone else goes straight
            // to the next order instead of keeping a cart already sold.
            'unified_edit_url' => $status === 'confirmed'
                && $user->can('view', $order)
                && $user->can('update', $order)
                ? route('restaurant.pos.orders.unified-edit.snapshot', ['order' => $order])
                : null,

            'kitchen_dispatched' => $order->kitchenTickets->isNotEmpty(),

            'kitchen_print_url' => $order->kitchenTickets->isNotEmpty()
                ? route('restaurant.pos.orders.kitchen-print', $order)
                : null,

            'redirect_url' =>
                $user->can('orders.view')
                    ? route('orders.show', $order)
                    : route('restaurant.pos.index', ['order_created' => $order->order_number]),

            'combined_print_url' => $order->invoice ? route(
                'restaurant.pos.orders.invoice-print',
                [
                    'order' => $order,
                    'format' => 'thermal',
                    'kitchen' => $order->kitchenTickets->isNotEmpty() ? 1 : 0,
                ]
            ) : null,
            'thermal_kitchen_print_url' => $order->kitchenTickets->isNotEmpty() ? route('restaurant.pos.orders.kitchen-print', ['order'=>$order,'format'=>'thermal']) : null,
            'invoice_print_url' =>
                $order->invoice
                    ? route('restaurant.pos.orders.invoice-print', $order)
                    : null,
        ];
    }

    public function store(
        StoreRestaurantPosOrderRequest $request
    ) {
        $location = $this->context->resolveLocation(
            $request->user(),
            $request->integer('location_id') ?: null
        );

        $data = $request->validated();

        $action = $data['pos_action'] ?? 'bill_payment';
        if ($action === 'kot_print') {
            if (! app(ModuleService::class)->isEnabled('kitchen')) {
                throw ValidationException::withMessages([
                    'kitchen' => 'وحدة المطبخ غير مفعلة. فعّلها قبل إرسال الطلب.',
                ]);
            }
            if (empty($data['collected_by_channel'])) {
                $data['payment_arrangement'] = 'pay_on_pickup';
            }
            unset($data['payment_method_id'], $data['paid_amount'], $data['reference_number'],
                $data['payment_proof'], $data['payment_received_confirmed']);
        }

        // Kitchen-only printing is an internal unpaid hand-off, not a payment selection.
        if ($action !== 'kot_print' && empty($data['collected_by_channel'])
            && ! app(PaymentCheckoutSettings::class)->permitsPos($data['payment_arrangement'])) {
            throw ValidationException::withMessages([
                'payment_arrangement' => 'ترتيب الدفع المحدد معطل من إعدادات الدفع والطلبات.',
            ]);
        }

        $data['location_id'] = $location->id;
        $data['payment_proof'] = $request->file(
            'payment_proof'
        );

        if (! in_array($data['payment_arrangement'], ['pay_on_pickup', 'on_account'], true)
            && ! empty($data['payment_method_id'])) {
            $method = PaymentMethod::query()->active()->find($data['payment_method_id']);
            if (! $method || ($method->locationPaymentMethods()->exists()
                && ! $method->locationPaymentMethods()
                    ->where('location_id', $location->id)
                    ->where('is_active', true)->exists())) {
                throw ValidationException::withMessages([
                    'payment_method_id' => 'طريقة الدفع غير مفعلة في هذا الفرع.',
                ]);
            }
            if (! in_array($method->type, ['bank_transfer', 'electronic_wallet'], true)) {
                unset($data['sender_name']);
            }
        }

        // Split-tender methods must each be enabled for this branch. A method
        // from a different branch must never bypass the standard POS guard.
        foreach (($data['split_payments'] ?? []) as $index => $part) {
            $method = PaymentMethod::query()->active()
                ->find($part['payment_method_id'] ?? null);
            if (! $method
                || ($method->locationPaymentMethods()->exists()
                    && ! $method->locationPaymentMethods()
                        ->where('location_id', $location->id)
                        ->where('is_active', true)->exists())) {
                throw ValidationException::withMessages([
                    "split_payments.$index.payment_method_id" =>
                        'طريقة الدفع غير مفعلة أو غير متاحة لهذا الفرع.',
                ]);
            }
            if (! in_array($method->type, ['bank_transfer', 'electronic_wallet'], true)) {
                unset($data['split_payments'][$index]['sender_name']);
            }
        }

        if (! empty($data['customer_id'])) {
            $customerAllowed = Customer::query()
                ->availableAt($location->id)
                ->whereKey($data['customer_id'])
                ->exists();

            abort_unless(
                $customerAllowed,
                422,
                'العميل غير متاح في هذا الفرع.'
            );
        }

        /*
        |--------------------------------------------------------------------------
        | Server-side POS menu protection
        |--------------------------------------------------------------------------
        */
        $requestedProductIds = collect(
            $data['items'] ?? []
        )
            ->pluck('product_id')
            ->map(
                fn ($id) => (int) $id
            )
            ->filter()
            ->unique()
            ->values();

        $allowedProductIds = Product::query()
            ->active()
            ->whereIn(
                'id',
                $requestedProductIds
            )
            ->whereHas(
                'restaurantMenuItems',
                fn ($menuItem) => $menuItem
                    ->where(
                        'location_id',
                        $location->id
                    )
                    ->where('is_active', true)
                    ->where('show_in_pos', true)
            )
            ->whereHas(
                'locationProducts',
                fn ($locationProducts) =>
                    $locationProducts
                        ->where(
                            'location_id',
                            $location->id
                        )
                        ->where(
                            'is_available',
                            true
                        )
            )
            ->pluck('id')
            ->map(
                fn ($id) => (int) $id
            );

        $invalidProductIds =
            $requestedProductIds
                ->diff($allowedProductIds);

        if ($invalidProductIds->isNotEmpty()) {
            throw ValidationException::withMessages([
                'items' =>
                    'أحد أصناف الطلب غير متاح للبيع في منيو هذا الفرع. حدّث شاشة نقطة البيع وحاول مرة أخرى.',
            ]);
        }

        /*
        |--------------------------------------------------------------------------
        | Create order once
        |--------------------------------------------------------------------------
        |
        | The browser now uses fetch() for POS actions. Do not redirect that AJAX
        | request to orders.show, because fetch would follow the whole HTML redirect
        | before the cashier receives a response.
        |
        */
        $order = $this->restaurantOrders
            ->createPosOrder(
                $data,
                $request->user()
            );

        if ($request->expectsJson()) {
            return response()->json($this->savedSale($order, $request->user()), 201);
        }

        /*
        |--------------------------------------------------------------------------
        | Normal HTML fallback
        |--------------------------------------------------------------------------
        */
        return redirect()
            ->route(
                'orders.show',
                $order
            )
            ->with(
                'success',
                $message
            );
    }
}
