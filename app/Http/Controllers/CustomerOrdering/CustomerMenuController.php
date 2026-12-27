<?php

namespace App\Http\Controllers\CustomerOrdering;

use App\Http\Controllers\Concerns\ResolvesCustomerMenuBranding;
use App\Http\Controllers\Controller;
use App\Http\Requests\CustomerOrdering\StoreCustomerMenuOrderRequest;
use App\Models\Employee;
use App\Models\Location;
use App\Models\Order;
use App\Models\OrderItem;
use App\Models\PaymentMethod;
use App\Models\LocationPaymentAccount;
use App\Models\SystemSetting;
use App\Services\ModuleService;
use App\Support\CustomerMenuLanguage;
use App\Services\Restaurant\CustomerOrderingService;
use App\Services\Restaurant\CustomerOrderStatusService;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Collection;
use Illuminate\Support\Str;
use Illuminate\View\View;

class CustomerMenuController extends Controller
{
    use ResolvesCustomerMenuBranding;

    public function __construct(
        private readonly CustomerOrderingService $ordering,
        private readonly CustomerOrderStatusService $orderStatus,
        private readonly ModuleService $modules
    ) {
    }

    // TISH-DIRECT-BRANCH-V131
    public function index(Request $request): View|RedirectResponse
    {
        $branches = Location::query()->branches()->active()
            ->orderBy('id')->get(['id', 'code', 'name', 'address']);

        // B01 opens directly. The chooser is only for an explicit request, or
        // when there is no active branch to open.
        if (! $request->boolean('choose') && $branches->isNotEmpty()) {
            $branch = $branches->firstWhere('code', 'B01') ?? $branches->first();

            return redirect()->route('customer-menu.show', [
                'location' => $branch->code,
                'branch_selected' => 1,
                ...$request->only(['lang', 'table', 'qr', 'source']),
            ]);
        }

        return view('customer-menu.branches', [
            'branches' => $branches,
            'branding' => $this->branding(),
            'theme' => $this->theme(),
        ]);
    }

    /**
     * Products sold in THIS branch, most sold in the last 30 days first; older
     * sales only decide between the rest, so a quiet month is still ranked.
     * Draft and cancelled orders do not count. Price and availability are
     * decided elsewhere.
     *
     * @return Collection<int,int>
     */
    private function salesRankingFor(Location $location): Collection
    {
        $orders = Order::query()
            ->where('location_id', (int) $location->id)
            ->whereNotIn('status', ['draft', 'cancelled'])
            ->select('id', 'created_at');

        return OrderItem::query()
            ->joinSub($orders, 'sold', 'sold.id', '=', 'order_items.order_id')
            ->whereNotNull('order_items.product_id')
            ->groupBy('order_items.product_id')
            ->orderByRaw('SUM(CASE WHEN sold.created_at >= ? THEN order_items.quantity ELSE 0 END) DESC', [now()->subDays(30)])
            ->orderByRaw('SUM(order_items.quantity) DESC')
            ->orderBy('order_items.product_id')
            ->limit(60)
            ->pluck('order_items.product_id')
            ->map(fn ($id): int => (int) $id)
            ->values();
    }

    /** How many products carry the "popular" badge. */
    private function popularLimit(array $theme): int
    {
        return max(1, min(12, (int) ($theme['featured_limit'] ?? 4)));
    }

    /**
     * The main scroll-story menu page: hero, categories, popular combos,
     * promo strip. Cart / checkout / product details / favorites now link
     * out to their own dedicated pages below instead of living only inside
     * on-page overlays.
     */
    public function show(Request $request, Location $location): View
    {
        $this->assertMenuAvailable($location);


        // TISH-QR-CONTEXT-V1
        // TISH-QR-CONTEXT-V5072
        $qrContextKey = 'tish_table_qr_' . $location->id;
        if ($request->boolean('leave_table') && ! $request->query->has('qr')) {
            $request->session()->forget($qrContextKey);
        }
        $qrToken = (string) $request->query(
            'qr', $request->session()->get($qrContextKey, '')
        );
        $qrTable = null;

        if (preg_match('/^[A-Za-z0-9]{48}$/D', $qrToken)) {
            $qrTable = \App\Models\RestaurantTable::query()
                ->forLocation((int) $location->id)
                ->active()
                ->where('qr_token', $qrToken)
                ->first();
        }

        // An explicit invalid QR must not silently switch to takeaway.
        abort_if($qrToken !== '' && ! $qrTable, 422, 'رمز الطاولة غير صالح؛ يرجى مسح رمز الطاولة مجدداً.');
        $sessionKey = 'tish_table_qr_' . $location->id;
        if ($qrTable) {
            $request->session()->put($sessionKey, $qrToken);
        } else {
            $request->session()->forget($sessionKey);
        }

        $selectedQrTable = $qrTable ? [
            'id' => (int) $qrTable->id,
            'code' => $qrTable->code,
            'name' => $qrTable->displayName(),
            'available' => true,
            'status_label' => 'QR',
        ] : null;

        $tables = collect($selectedQrTable ? [$selectedQrTable] : []);
        $qrServiceOptions = collect($this->serviceOptions())
            ->filter(fn ($option) => $qrTable
                || ($option['value'] ?? null) !== 'dine_in')
            ->values()->all();

        $menuItems = $this->menuItemsFor($location);
        $theme = $this->theme();

        $salesRanking = $this->salesRankingFor($location);

        return view('customer-menu.show', [
            'location' => $location,
            'menuItems' => $menuItems,
            'salesRanking' => $salesRanking,
            'popularProductIds' => $salesRanking->take($this->popularLimit($theme)),
            'categories' => $this->categoriesFor($location),
            'banners' => $this->bannersFor($location),
            'tables' => $tables,
            'selectedTable' => $selectedQrTable,
            'branding' => $this->branding($location),
            'theme' => $theme,
            'requestToken' => (string) Str::uuid(),
            'serviceOptions' => $qrServiceOptions,
            'team' => $this->teamMembers($location),
        ]);
    }

    /**
     * Full, searchable/filterable product catalog for this branch.
     */
    public function products(Request $request, Location $location): View
    {
        $this->assertMenuAvailable($location);

        $theme = $this->theme();

        return view('customer-menu.products', [
            'location' => $location,
            'menuItems' => $this->menuItemsFor($location),
            'popularProductIds' => $this->salesRankingFor($location)->take($this->popularLimit($theme)),
            'categories' => $this->categoriesFor($location),
            'branding' => $this->branding($location),
            'theme' => $theme,
            'initialCategory' => (string) $request->query('category', 'all'),
            'initialSearch' => (string) $request->query('q', ''),
        ]);
    }

    /**
     * A single product's own shareable page (used by "product details"
     * links and anything shared outside the app).
     */
    public function productShow(Location $location, int $product): View
    {
        $this->assertMenuAvailable($location);

        $menuItems = $this->menuItemsFor($location);
        $item = $menuItems->firstWhere('product_id', $product);

        abort_unless($item !== null, 404);

        // Curated by type from this branch's published, available products only.
        // Keep all matching entries for the inline "discover more" action.
        $addOnPatterns = [
            'fries' => '/(?:بطاط|فرايز|شيبس|fries|chips|wedges)/iu',
            'drinks' => '/(?:مشروب|مشروبات|كولا|عصير|مياه|ماء|موهيتو|ميلك.?شيك|drink|beverage|cola|soda|water|juice|shake|mojito)/iu',
            'sauces' => '/(?:صوص|صلص|تغميس|sauce|dip|dressing)/iu',
        ];
        $addOnGroups = collect($addOnPatterns)->map(function (string $pattern, string $type) use ($menuItems, $item): array {
            $items = $menuItems
                ->filter(fn (array $row): bool => (int) $row['product_id'] !== (int) $item['product_id']
                    && ($row['available'] ?? false) && !($row['meal_closed'] ?? false)
                    && preg_match($pattern, (string) ($row['category'] ?? '').' '.(string) ($row['name'] ?? '')) === 1)
                ->values();

            return ['type' => $type, 'items' => $items];
        })->filter(fn (array $group): bool => $group['items']->isNotEmpty())->values();


        
        // TISH-EXACT-EXTRAS-V5035

        $tishExtraCategories = [
            'fries' => [5],
            'drinks' => [7],
        ];

        $addOnGroups = collect($tishExtraCategories)
            ->map(function ($categoryIds, $type)
                use ($menuItems, $item): array {

                $items = $menuItems
                    ->filter(function ($row)
                        use ($categoryIds, $item, $type) {

                        $id = (int) $row['product_id'];

                        if (
                            $id === (int) $item['product_id']
                            || !($row['available'] ?? false)
                            || ($row['meal_closed'] ?? false)
                        ) {
                            return false;
                        }

                        // Hide the duplicate standalone fries
                        // card from the meal builder only.

                        if ($type === 'fries' && $id === 200) {
                            return false;
                        }

                        return in_array(
                            (int) ($row['category_id'] ?? 0),
                            $categoryIds,
                            true
                        );
                    })
                    ->unique('product_id')
                    ->values();

                return [
                    'type' => $type,
                    'items' => $items,
                ];
            })
            ->filter(fn ($group) =>
                $group['items']->isNotEmpty()
            )
            ->values();

        return view('customer-menu.product', [
            'location' => $location,
            'product' => $item,
            'menuItems' => $menuItems,
            'addOnGroups' => $addOnGroups,
            'relatedItems' => $menuItems
                ->where('category_id', $item['category_id'])
                ->reject(fn (array $row) => $row['product_id'] === $item['product_id'])
                ->take(6)
                ->values(),
            'branding' => $this->branding($location),
            'theme' => $this->theme(),
        ]);
    }

    /**
     * Favorites live in the browser's storage (no login on the public
     * menu), so this page just needs the branded shell plus the full
     * product catalog to resolve favorited IDs against.
     */
    public function favorites(Location $location): View
    {
        $this->assertMenuAvailable($location);

        return view('customer-menu.favorites', [
            'location' => $location,
            'menuItems' => $this->menuItemsFor($location),
            'branding' => $this->branding($location),
            'theme' => $this->theme(),
        ]);
    }

    public function paymentOptions(Location $location): JsonResponse
    {
        $this->assertMenuAvailable($location);

        $checkout = app(\App\Services\Payments\PaymentCheckoutSettings::class);

        $methods = PaymentMethod::query()
            ->where('is_active', true)
            ->when(! $checkout->customerCashEnabled(), fn ($query) => $query->where('type', '!=', 'cash'))
            ->when(! $checkout->customerNonCashEnabled(), fn ($query) => $query->where('type', 'cash'))
            ->whereHas('locationPaymentMethods', function ($query) use ($location): void {
                $query
                    ->where('location_id', $location->id)
                    ->where('is_active', true);
            })
            ->orderBy('sort_order')
            ->orderBy('id')
            ->get()
            ->map(function (PaymentMethod $method) use ($location): array {
                $accounts = LocationPaymentAccount::query()
                    ->where('location_id', $location->id)
                    ->where('payment_method_id', $method->id)
                    ->where('is_active', true)
                    ->where('is_customer_visible', true)
                    ->orderBy('sort_order')
                    ->orderBy('id')
                    ->get()
                    ->map(fn (LocationPaymentAccount $account): array => [
                        'id' => (int) $account->id,
                        'name' => (string) $account->name,
                        'provider_name' => $account->provider_name,
                        'account_holder_name' => $account->account_holder_name,
                        'account_number' => $account->account_number,
                        'iban' => $account->iban,
                        'phone_number' => $account->phone_number,
                        'instructions' => $account->instructions,
                    ])
                    ->values();

                return [
                    'id' => (int) $method->id,
                    'name' => CustomerMenuLanguage::name($method->name, $method->name_ar),
                    'code' => (string) $method->code,
                    'type' => (string) $method->type,
                    'logo' => $this->assetFromPath($method->logo_path) ?? $this->assetFromPath($method->logo),
                    'requires_verification' =>
                        $method->requiresCustomerVerification(),

                    // TISH-PAYMENT-POLICY-V277
                    'customer_evidence_modes' =>
                        $method->requiresCustomerVerification()
                            ? $method->customerEvidenceModes()
                            : [],
                    'requires_reference' => (bool) $method->requires_reference,
                    'accounts' => $accounts->all(),
                ];
            })
            ->values();

        return response()
            ->json(['payment_methods' => $methods->all()])
            ->header('Cache-Control', 'no-store, no-cache, must-revalidate, max-age=0');
    }

    public function tables(Location $location): JsonResponse
    {
        $this->assertMenuAvailable($location);

        return response()
            ->json([
                'tables' => $this->tableOptions($location)->values()->all(),
                'updated_at' => now()->toIso8601String(),
            ])
            ->header('Cache-Control', 'no-store, no-cache, must-revalidate, max-age=0')
            ->header('Pragma', 'no-cache');
    }

    /**
     * How busy the kitchen is right now, so the checkout page can show a
     * realistic "estimated prep time" before the order is even placed.
     */
    public function queueStatus(Location $location): JsonResponse
    {
        $this->assertMenuAvailable($location);

        return response()
            ->json(array_merge(
                $this->etaSettings(),
                ['queue_count' => $this->activeQueueCount($location)]
            ))
            ->header('Cache-Control', 'no-store, no-cache, must-revalidate, max-age=0');
    }

    public function myOrders(Location $location): View
    {
        $this->assertMenuAvailable($location);

        return view('customer-menu.my-orders', [
            'location' => $location,
            'branding' => $this->branding($location),
            'theme' => $this->theme(),
        ]);
    }

    public function store(
        StoreCustomerMenuOrderRequest $request,
        Location $location
    ): JsonResponse {
        $this->assertMenuAvailable($location);


        try {

            $order = $this->ordering->create(
                $location,
                $request->validated()
            );

        } catch (\Illuminate\Validation\ValidationException $e) {

            // Preserve internal diagnostics in the server log.
            \Illuminate\Support\Facades\Log::warning(
                'TISH_PUBLIC_ORDER_VALIDATION',
                [
                    'location_id' => (int)$location->id,
                    'error_fields' => array_keys($e->errors()),
                    'stock_errors' => array_intersect_key(
                        $e->errors(),
                        array_flip(['stock','items','inventory_batch_id'])
                    ),
                ]
            );

            throw $e;
        }


        $status = $this->orderStatus->payload($order);

        return response()->json([
            'ok' => true,
            'message' => 'تم استلام طلبك بنجاح.',
            'order_number' => $order->order_number,
            'order_id' => (int) $order->id,
            'public_token' => (string) $order->public_token,
            'created_at' => $order->created_at?->toIso8601String(),
            'status' => $status['status'],
            'state' => $status['state'],
            'status_label' => $status['label'],
            'location' => [
                'id' => (int) $location->id,
                'name' => (string) $location->name,
                'code' => (string) $location->code,
            ],
            'track_url' => route(
                'customer-menu.track',
                ['token' => $order->public_token]
            ),
            'status_url' => route(
                'customer-menu.status',
                ['token' => $order->public_token]
            ),
        ], 201);
    }

    // TISH-LATE-PROOF-V276
    public function uploadPaymentProof(
        \Illuminate\Http\Request $request,
        string $token
    ): JsonResponse {
        $order = $this->publicOrder($token);

        abort_unless(
            $order->order_source === 'customer_menu'
            && hash_equals(
                (string) $order->public_token,
                $token
            ),
            404
        );

        $request->validate([
            'payment_proof' => [
                'required',
                'file',
                'mimes:jpg,jpeg,png,webp,pdf',
                'max:5120',
            ],
        ]);

        if (! $this->orderStatus->proofUploadCandidate($order)) {
            throw \Illuminate\Validation\ValidationException::withMessages([
                'payment_proof' =>
                    'إرفاق إثبات جديد غير متاح لهذه الدفعة.',
            ]);
        }

        $file = $request->file('payment_proof');

        $path = $file->store(
            'payment-proofs/customer-menu/' . $order->id,
            'local'
        );

        if (! $path) {
            throw \Illuminate\Validation\ValidationException::withMessages([
                'payment_proof' => 'تعذر حفظ الملف. حاول مجددًا.',
            ]);
        }

        try {
            \Illuminate\Support\Facades\DB::transaction(
                function () use ($order, $token, $path): void {

                    $locked = \App\Models\Order::query()
                        ->whereKey($order->id)
                        ->where('order_source', 'customer_menu')
                        ->where('public_token', $token)
                        ->lockForUpdate()
                        ->firstOrFail();

                    $payment = $this->orderStatus
                        ->proofUploadCandidate($locked, true);

                    if (! $payment) {
                        throw \Illuminate\Validation\ValidationException::withMessages([
                            'payment_proof' =>
                                'تمت معالجة الدفعة أو إرفاق إثبات لها مسبقًا.',
                        ]);
                    }

                    // Update proof only. Never change money or status.

                    $payment->forceFill([
                        'payment_proof' => $path,
                    ])->save();
                }
            );

        } catch (
            \Illuminate\Validation\ValidationException |
            \Illuminate\Database\Eloquent\ModelNotFoundException $e
        ) {
            \Illuminate\Support\Facades\Storage::disk('local')
                ->delete($path);

            throw $e;
        }

        return response()->json([
            'ok' => true,
            'message' => 'تم إرفاق إثبات الدفع بنجاح.',
            'can_upload_payment_proof' => false,
        ])->header('Cache-Control', 'no-store');
    }

    // TISH-PAYMENT-RETRY-V282

    public function retryPayment(
        \Illuminate\Http\Request $request,
        string $token
    ): JsonResponse {

        $order = $this->publicOrder($token);

        abort_unless(
            $order->order_source === 'customer_menu'
            && hash_equals((string) $order->public_token, $token),
            404
        );

        $data = $request->validate([
            'payment_evidence_mode' => [
                'required',
                'in:upload,reference,manual',
            ],
            'sender_name' => [
                'nullable',
                'string',
                'max:150',
            ],
            'sender_account_last4' => [
                'nullable',
                'string',
                'regex:/\A[0-9]{4}\z/',
            ],
            'payment_proof' => [
                'nullable',
                'file',
                'mimes:jpg,jpeg,png,webp,pdf',
                'max:5120',
            ],
        ]);

        app(
            \App\Services\Payments\CustomerPaymentRetryService::class
        )->submit($order, $token, $data);

        return response()->json([
            'ok' => true,
            'message' => 'تمت إعادة تقديم الحوالة للتحقق.',
            'remaining' => 0,
        ])->header('Cache-Control', 'no-store');
    }

    public function track(string $token): View
    {
        $order = $this->publicOrder($token);
        $order->loadMissing([
            'invoice.items',
            'items.modifiers',
        ]);

        return view('customer-menu.track', [
            'order' => $order,
            'branding' => $this->branding($order->location),
            'theme' => $this->theme(),
            'statusPayload' => $this->orderStatus->payload($order)
                + ['feedback' => app(\App\Services\Restaurant\OrderFeedback::class)->for($order)],
        ]);
    }

    public function invoice(string $token): View|JsonResponse
    {
        $order = $this->publicOrder($token);

        $invoice = $order->invoice()
            ->with([
                'location',
                'customer',
                'items.product',
            ])
            ->firstOrFail();

        /*
         * The public token must never be usable to cross from its order into
         * an invoice belonging to another branch or source record.
         */
        abort_unless(
            (int) $invoice->order_id === (int) $order->id
            && (int) $invoice->location_id === (int) $order->location_id
            && $invoice->orderTypeValue() === 'order',
            404
        );

        // TISH-LIVE-INVOICE-V5
        if (request()->boolean('json')) {
            $english = \App\Support\CustomerMenuLanguage::isEnglish();

            $lines = \App\Support\CustomerReceiptOrder::sort($invoice->items)->map(fn ($item) => [
                'name' => $english
                    ? \App\Support\CustomerMenuLanguage::englishName(
                        $item->product?->name,
                        $item->description,
                        $item->product?->name_ar
                    )
                    : ($item->description ?: ($item->product?->name_ar ?: $item->product?->name ?: 'صنف')),
                'quantity' => (string) $item->quantity,
                'unit_price' => number_format((float) $item->unit_price, 2),
                'total' => number_format((float) $item->line_total, 2),
            ])->values();

            if ($lines->isEmpty()) {
                $lines = \App\Support\CustomerReceiptOrder::sort($order->items)->map(fn ($item) => [
                    'name' => $item->product_name,
                    'quantity' => (string) $item->quantity,
                    'unit_price' => number_format((float) $item->unit_price, 2),
                    'total' => number_format((float) $item->line_total, 2),
                ])->values();
            }

            $branding = $this->branding($order->location);
            $printSettings = app(\App\Services\PrintThemeService::class)->settings();

            $paymentStatus = $order->payment_status instanceof \BackedEnum
                ? $order->payment_status->value
                : (string) $order->payment_status;

            $refund = $invoice->refundSummary();

            $methods = $order->payments()
                ->with('paymentMethod')
                ->get()
                ->reject(fn ($payment) =>
                    $payment->statusValue() === 'rejected')
                ->map(fn ($payment) => $payment->paymentMethod?->name)
                ->filter()->unique()->values();

            return response()->json([
                'brand' => $branding['name'] ?? 'TISH',
                'branch' => $order->location->name,
                'number' => (string) ($invoice->invoice_number ?? $order->order_number),
                'order_number' => (string) $order->order_number,
                'customer_name' => (string) ($order->guest_name ?: ($order->customer?->name ?: '—')),
                'customer_phone' => (string) ($order->guest_phone ?: ($order->customer?->phone ?: '—')),
                'date' => ($invoice->issued_at ?? $order->created_at)?->copy()->timezone('Asia/Gaza')->format('Y-m-d H:i'),
                'items' => $lines,
                'subtotal' => number_format((float) $invoice->subtotal, 2),
                'discount' => number_format((float) $invoice->discount_amount, 2),
                'tax' => number_format((float) $invoice->tax_amount, 2),
                'total' => number_format((float) $invoice->total_amount, 2),
                'currency' => $invoice->currency?->symbol ?? $printSettings['currency_symbol'] ?? '₪',
                'refund_collected' => number_format((float) ($refund['collected'] ?? 0), 2),
                'refund_amount' => number_format((float) ($refund['refunded'] ?? 0), 2),
                'refund_net' => number_format((float) ($refund['net'] ?? 0), 2),
                'payment_status' => $refund['state'] ?: $paymentStatus,
                'payment_method' => $methods->implode(' / '),
                'active' => $invoice->isActive(),
                'english' => $english,
            ])->header('Cache-Control', 'private, no-store');
        }

        $branding = $this->branding($order->location);
        $logoCandidates = [
            $branding['logo'] ?? null,
            data_get($branding, 'assets.logo.url'),
            data_get($branding, 'assets.logo.public_url'),
            data_get($branding, 'logos.primary.url'),
            data_get($branding, 'logos.primary'),
        ];
        $brandLogo = collect($logoCandidates)
            ->map(fn ($candidate) => is_array($candidate)
                ? ($candidate['url'] ?? $candidate['src'] ?? $candidate['path'] ?? $candidate['public_url'] ?? null)
                : $candidate)
            ->first(fn ($candidate) => filled($candidate));

        if (is_string($brandLogo) && $brandLogo !== ''
            && ! preg_match('/^(https?:|data:|blob:|\/\/|\/)/i', $brandLogo)) {
            $brandLogo = '/' . ltrim($brandLogo, '/');
        }

        $printThemeOverrides = array_filter([
            'business_name' => $branding['name'] ?? $branding['brand_name'] ?? null,
            'logo_src' => $brandLogo,
        ], fn ($value) => filled($value));

        // The public QR-menu invoice has its own TISH paper-collage view.
        // Finance/admin invoices continue using finance.invoices.print.
        return view('customer-menu.invoice', [
            'order' => $order,
            'invoice' => $invoice,
            'branding' => $branding,
            'printThemeOverrides' => $printThemeOverrides,
        ]);
    }

    public function status(string $token): JsonResponse
    {
        $order = $this->publicOrder($token);

        return response()
            ->json(array_merge(
                $this->orderStatus->payload($order),
                ['invoice_available' => $order->invoice()
                    ->where('location_id', $order->location_id)
                    ->exists(),
                    'feedback' => app(\App\Services\Restaurant\OrderFeedback::class)->for($order)]
            ))
            ->header('Cache-Control', 'no-store, no-cache, must-revalidate, max-age=0')
            ->header('Pragma', 'no-cache')
            ->header('Expires', '0');
    }

    private function assertMenuAvailable(Location $location): void
    {
        /*
         * Keep the public menu reachable for every active branch.
         *
         * CustomerOrderingService still validates customer_menu_enabled and
         * the enabled service type before an order is actually created, so
         * removing the module/settings 404 here does not bypass order rules.
         */
        abort_unless(
            (bool) $location->is_active && $location->isBranch(),
            404
        );
    }

    private function publicOrder(string $token): Order
    {
        return Order::query()
            ->where('order_source', 'customer_menu')
            ->where('public_token', $token)
            ->with([
                'location',
                'customer',
                'items',
                'restaurantTable.area',
            ])
            ->firstOrFail();
    }

    private function teamMembers(Location $location): Collection
    {
        if (! (bool) SystemSetting::get('customer_menu_show_team', false)) {
            return collect();
        }

        $limit = max(1, min(12, (int) SystemSetting::get('customer_menu_team_limit', 6)));

        return Employee::query()
            ->where('employment_status', 'active')
            ->whereHas('locations', fn ($query) => $query->where('locations.id', (int) $location->id))
            ->orderBy('full_name')
            ->limit($limit)
            ->get(['id', 'full_name', 'profile_image', 'job_title'])
            ->map(fn (Employee $employee): array => [
                'id' => (int) $employee->id,
                'name' => (string) $employee->full_name,
                'job_title' => trim((string) ($employee->job_title ?? '')),
                'image' => $this->assetFromPath((string) ($employee->profile_image ?? '')),
            ])
            ->values();
    }
}
