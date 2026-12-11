<?php

namespace App\Http\Controllers\Finance;

use App\Http\Controllers\Controller;
use App\Http\Requests\Finance\CorrectPaymentRequest;
use App\Http\Requests\Finance\RefundPaymentRequest;
use App\Http\Requests\Finance\StorePaymentRequest;
use App\Http\Requests\Finance\VerifyPaymentRequest;
use App\Models\Invoice;
use App\Models\Location;
use App\Models\LocationPaymentAccount;
use App\Models\Order;
use App\Models\Payment;
use App\Models\PaymentCorrection;
use App\Models\PaymentMethod;
use App\Models\Refund;
use App\Models\SpecialCakeOrder;
use App\Services\ActivityLogger;
use App\Services\Invoices\InvoiceService;
use App\Services\Payments\PaymentService;
use App\Services\Finance\FinancialPostingService;
use App\Services\Finance\CashDayGuard;
use Illuminate\Http\Request;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Storage;
use Illuminate\Validation\ValidationException;
use Symfony\Component\HttpFoundation\StreamedResponse;

class PaymentController extends Controller
{
    public function __construct(
        private PaymentService $paymentService,
        private InvoiceService $invoiceService,
        private FinancialPostingService $financialPosting,
    ) {}

    public function index(Request $request)
    {
        $user = Auth::user();

        abort_unless(
            $user->isAdmin()
            || $user->canAny([
                'payments.record',
                'payments.verify',
                'payments.correct',
                'payments.refund',
                'financial.branch.view',
                'financial.global.view',
                'financial.collections.view',
            ]),
            403
        );

        $canViewAll = $user->isAdmin()
            || $user->can('financial.global.view');

        $locationIds = $canViewAll
            ? Location::pluck('id')
            : collect([$user->primaryLocation()?->id])->filter();

        /*
        |--------------------------------------------------------------------------
        | كل Payment هو حركة تحصيل أصلية
        |--------------------------------------------------------------------------
        |
        | Refund لا يستبدل Payment ولا يغير مبلغها الأصلي.
        | يتم تحميل الاستردادات وإظهارها كسطور مالية مستقلة تحت الدفعة.
        |
        */
        $query = Payment::with([
            'paymentMethod',
            'locationPaymentAccount',
            'location',
            'receivedBy',
            'verifiedBy',
            'refunds.paymentMethod',
            'refunds.sourcePaymentAccount',
            'refunds.processedBy',
        ])->whereIn('location_id', $locationIds);

        if ($request->filled('status')) {
            $query->where('status', $request->status);
        }

        if ($request->filled('payment_method_id')) {
            $query->where(
                'payment_method_id',
                $request->payment_method_id
            );
        }

        if ($request->filled('location_id')) {
            $query->where(
                'location_id',
                $request->location_id
            );
        }

        if ($request->filled('order_type')) {
            $query->where(
                'order_type',
                $request->order_type
            );
        }

        // Exact source filter for links from an individual order's financial notice.
        if ($request->filled('order_id')) {
            $request->validate(['order_id' => ['integer', 'min:1']]);
            $query->where('order_id', $request->integer('order_id'));
        }

        if ($request->filled('date_from')) {
            $query->whereDate(
                'paid_at',
                '>=',
                $request->date_from
            );
        }

        if ($request->filled('date_to')) {
            $query->whereDate(
                'paid_at',
                '<=',
                $request->date_to
            );
        }

        $payments = $query
            ->latest('paid_at')
            ->latest('id')
            ->paginate(30)
            ->withQueryString();

        /*
        |--------------------------------------------------------------------------
        | ربط الحركات بالطلب والفاتورة والعميل
        |--------------------------------------------------------------------------
        */
        $this->attachFinancialSources(
            $payments->getCollection()
        );

        $paymentMethods = PaymentMethod::active()
            ->orderBy('sort_order')
            ->get();

        $locations = $canViewAll
            ? Location::active()->get()
            : collect();

        $refundPaymentAccounts = LocationPaymentAccount::query()
            ->whereIn('location_id', $locationIds)
            ->where('is_active', true)->where('can_disburse', true)
            ->orderBy('sort_order')->orderBy('name')->get();

        $statusOptions =
            \App\Enums\PaymentStatus::cases();

        return view(
            'finance.payments.index',
            compact(
                'payments',
                'paymentMethods',
                'locations',
                'statusOptions',
                'refundPaymentAccounts'
            )
        );
    }

    public function bankSales(Request $request)
    {
        $user = Auth::user();

        abort_unless(
            $user->isAdmin()
            || $user->canAny([
                'payments.record',
                'payments.verify',
                'payments.correct',
                'payments.refund',
                'financial.branch.view',
                'financial.global.view',
                'financial.collections.view',
            ]),
            403
        );

        $canViewAll = $user->isAdmin()
            || $user->can('financial.global.view');

        $locationIds = $canViewAll
            ? Location::query()->pluck('id')
            : collect([$user->primaryLocation()?->id])->filter();

        $query = Payment::query()
            ->with([
                'paymentMethod',
                'locationPaymentAccount',
                'location',
                'receivedBy',
                'verifiedBy',
            ])
            ->whereIn('location_id', $locationIds)
            ->where(function ($bankingQuery): void {
                $bankingQuery
                    ->whereNotNull('location_payment_account_id')
                    ->orWhereHas('paymentMethod', function ($methodQuery): void {
                        $methodQuery->whereIn('type', [
                            'bank_transfer',
                            'electronic_wallet',
                        ]);
                    });
            });

        if ($request->filled('status')) {
            $query->where('status', $request->string('status')->toString());
        }

        if ($request->filled('payment_method_id')) {
            $query->where(
                'payment_method_id',
                $request->integer('payment_method_id')
            );
        }

        if ($request->filled('location_payment_account_id')) {
            $query->where(
                'location_payment_account_id',
                $request->integer('location_payment_account_id')
            );
        }

        if ($request->filled('location_id')) {
            $query->where(
                'location_id',
                $request->integer('location_id')
            );
        }

        if ($request->filled('date_from')) {
            $query->whereDate(
                'paid_at',
                '>=',
                $request->date('date_from')
            );
        }

        if ($request->filled('date_to')) {
            $query->whereDate(
                'paid_at',
                '<=',
                $request->date('date_to')
            );
        }

        $search = trim(
            $request->string('search')->toString()
        );

        if ($search !== '') {
            $like = '%' . $search . '%';

            $normalOrderIds = Order::query()
                ->whereIn('location_id', $locationIds)
                ->where(function ($orderQuery) use ($like): void {
                    $orderQuery
                        ->where('order_number', 'like', $like)
                        ->orWhereHas('customer', function ($customerQuery) use ($like): void {
                            $customerQuery
                                ->where('name', 'like', $like)
                                ->orWhere('phone', 'like', $like);
                        });
                })
                ->pluck('id');

            $cakeOrderIds = SpecialCakeOrder::query()
                ->whereIn('origin_branch_id', $locationIds)
                ->where(function ($orderQuery) use ($like): void {
                    $orderQuery
                        ->where('order_number', 'like', $like)
                        ->orWhereHas('customer', function ($customerQuery) use ($like): void {
                            $customerQuery
                                ->where('name', 'like', $like)
                                ->orWhere('phone', 'like', $like);
                        });
                })
                ->pluck('id');

            $query->where(function ($searchQuery) use (
                $like,
                $normalOrderIds,
                $cakeOrderIds
            ): void {
                $searchQuery
                    ->where('reference_number', 'like', $like)
                    ->orWhere('sender_name', 'like', $like)
                    ->orWhere('sender_phone', 'like', $like)
                    ->orWhere('sender_account_number', 'like', $like)
                    ->orWhereHas('locationPaymentAccount', function ($accountQuery) use ($like): void {
                        $accountQuery
                            ->where('name', 'like', $like)
                            ->orWhere('provider_name', 'like', $like)
                            ->orWhere('account_holder_name', 'like', $like)
                            ->orWhere('account_number', 'like', $like)
                            ->orWhere('iban', 'like', $like)
                            ->orWhere('phone_number', 'like', $like);
                    })
                    ->orWhere(function ($orderPaymentQuery) use ($normalOrderIds): void {
                        $orderPaymentQuery
                            ->where('order_type', 'order')
                            ->whereIn('order_id', $normalOrderIds);
                    })
                    ->orWhere(function ($cakePaymentQuery) use ($cakeOrderIds): void {
                        $cakePaymentQuery
                            ->where('order_type', 'special_cake_order')
                            ->whereIn('order_id', $cakeOrderIds);
                    });
            });
        }

        $summary = (clone $query)
            ->selectRaw('COUNT(*) as transfers_count')
            ->selectRaw("SUM(CASE WHEN status IN ('confirmed', 'corrected', 'refunded') THEN amount ELSE 0 END) as confirmed_total")
            ->selectRaw("SUM(CASE WHEN status = 'pending_verification' THEN amount ELSE 0 END) as pending_total")
            ->selectRaw("SUM(CASE WHEN status = 'rejected' THEN amount ELSE 0 END) as rejected_total")
            ->selectRaw("SUM(CASE WHEN payment_proof IS NULL OR payment_proof = '' THEN 1 ELSE 0 END) as missing_proof_count")
            ->first();

        $payments = $query
            ->latest('paid_at')
            ->latest('id')
            ->paginate(30)
            ->withQueryString();

        $this->attachFinancialSources(
            $payments->getCollection()
        );

        $paymentMethods = PaymentMethod::query()
            ->active()
            ->whereIn('type', [
                'bank_transfer',
                'electronic_wallet',
            ])
            ->orderBy('sort_order')
            ->get();

        $paymentAccounts = LocationPaymentAccount::query()
            ->with('paymentMethod')
            ->whereIn('location_id', $locationIds)
            ->where('is_active', true)
            ->where('is_customer_visible', true)
            ->whereHas('paymentMethod', function ($query): void {
                $query
                    ->active()
                    ->whereIn('type', [
                        'bank_transfer',
                        'electronic_wallet',
                    ]);
            })
            ->orderBy('sort_order')
            ->orderBy('name')
            ->get();

        $locations = $canViewAll
            ? Location::query()->active()->orderBy('name')->get()
            : collect();

        $statusOptions = \App\Enums\PaymentStatus::cases();

        return view(
            'finance.payments.bank-sales',
            compact(
                'payments',
                'paymentMethods',
                'paymentAccounts',
                'locations',
                'statusOptions',
                'summary'
            )
        );
    }

    public function store(StorePaymentRequest $request)
    {
        $this->authorize(
            'record',
            Payment::class
        );

        $validated = $request->validated();

        $payment = $this->paymentService->recordPayment(
            $validated,
            Auth::user(),
            internalCollection: true
        );

        $isOrderBankTransfer =
            ($validated['entry_context'] ?? null) === 'order_bank_transfer';

        return back()->with(
            'success',
            $isOrderBankTransfer
                ? (
                    $payment->statusValue() === 'pending_verification'
                        ? 'تم تسجيل الحوالة وهي الآن بانتظار التحقق.'
                        : 'تم تسجيل الحوالة وتأكيدها.'
                )
                : 'تم تسجيل الدفعة بنجاح.'
        );
    }

    public function verify(
        VerifyPaymentRequest $request,
        Payment $payment
    ) {
        $this->authorize('verify', $payment);
        $validated = $request->validated();
        $approved = $validated['action'] === 'verify';
        $this->paymentService->verify(
            $payment,
            $approved,
            $validated['rejection_reason'] ?? null,
            $request->user()
        );

        return back()->with('success', $approved ? 'تم التحقق من الدفعة وتأكيدها.' : 'تم رفض الدفعة.');
    }

    public function proof(
        Payment $payment
    ): StreamedResponse {
        $this->authorize('view', $payment);

        // TISH-POS-SECURITY-V29127293
        if (\App\Support\PosPermissions::granular(request()->user())) {
            \App\Support\PosPermissions::require(
                request()->user(), 'payments.proofs.view'
            );
        }


        // TISH-PAYMENT-PROOF-GALLERY-V29127271

        if (request()->boolean('gallery')) {
            $links = [];

            if (filled($payment->payment_proof)) {
                $links[] = [
                    'url' => route('payments.proof', $payment),
                    'extension' => strtolower(pathinfo(
                        $payment->payment_proof,
                        PATHINFO_EXTENSION
                    )),
                ];
            }

            foreach ($payment->proofs()->get() as $attachment) {
                if ($attachment->path === $payment->payment_proof) {
                    continue;
                }

                $links[] = [
                    'url' => route('payments.proof', [
                        'payment' => $payment->id,
                        'attachment' => $attachment->id,
                    ]),
                    'extension' => strtolower(pathinfo(
                        $attachment->path,
                        PATHINFO_EXTENSION
                    )),
                ];
            }

            return response()->stream(function () use ($links) {
                echo '<!doctype html><html lang="ar" dir="rtl">';
                echo '<head><meta charset="utf-8">';
                echo '<meta name="viewport" content="width=device-width,initial-scale=1">';
                echo '<title>إشعارات التحويل - TISH</title>';
                echo '<style>
                    *{box-sizing:border-box}
                    body{margin:0;background:#f8f4ed;color:#352421;font-family:Arial,sans-serif}
                    main{max-width:1050px;margin:auto;padding:20px}
                    header{background:#a52620;color:white;padding:22px;border-radius:16px;margin-bottom:20px}
                    h1{font-size:22px;margin:0 0 10px}
                    .grid{display:grid;grid-template-columns:repeat(auto-fit,minmax(240px,1fr));gap:16px}
                    article{background:white;border:1px solid #e8ddd3;border-radius:14px;padding:14px}
                    img{width:100%;height:240px;object-fit:contain;background:#f7f5f2;border-radius:8px}
                    a{display:block;background:#a52620;color:#fff;text-align:center;padding:12px;border-radius:8px;text-decoration:none;margin-top:12px}
                    .file{padding:60px 12px;background:#f7f5f2;text-align:center;border-radius:8px}
                </style></head><body><main>';

                echo '<header><h1>إشعارات التحويل</h1>';
                echo '<div>عدد الإشعارات: '.count($links).'</div></header>';
                echo '<div class="grid">';

                foreach ($links as $index => $link) {
                    $url = e($link['url']);

                    echo '<article><h3>إشعار '.($index + 1).'</h3>';

                    if (in_array($link['extension'], [
                        'jpg', 'jpeg', 'png', 'webp'
                    ], true)) {
                        echo '<img loading="lazy" src="'.$url.'" alt="إشعار التحويل">';
                    } else {
                        echo '<div class="file">ملف إثبات الدفع</div>';
                    }

                    echo '<a href="'.$url.'" target="_blank" rel="noopener">فتح الإشعار بالحجم الكامل</a>';
                    echo '</article>';
                }

                if (!$links) {
                    echo '<p>لا توجد إشعارات مرفقة بهذه الدفعة.</p>';
                }

                echo '</div></main></body></html>';

            }, 200, [
                'Content-Type' => 'text/html; charset=UTF-8',
                'Cache-Control' => 'private, no-store',
                'X-Content-Type-Options' => 'nosniff',
                'Referrer-Policy' => 'no-referrer',
                'Content-Security-Policy' => "default-src 'none'; img-src 'self'; style-src 'unsafe-inline'; frame-ancestors 'self'",
            ]);
        }



        $attachmentId = request()->query('attachment');
        $proofPath = $payment->payment_proof;
        $isAttachment = $attachmentId !== null;

        if ($isAttachment) {
            abort_unless(
                is_string($attachmentId) || is_int($attachmentId),
                404
            );

            abort_unless(
                ctype_digit((string) $attachmentId),
                404
            );

            $attachment = $payment->proofs()
                ->whereKey((int) $attachmentId)
                ->firstOrFail();

            $proofPath = $attachment->path;
        }


        $path = ltrim(
            str_replace('\\', '/', (string) $proofPath),
            '/'
        );

        abort_if(
            $path === ''
            || str_contains($path, '..'),
            404,
            'إثبات الدفع غير موجود.'
        );

        $disk = Storage::disk('local');

        if ($isAttachment) {
            abort_unless($disk->exists($path), 404);
        }

        if (! $disk->exists($path)) {
            $legacyDisk =
                Storage::disk('public');

            abort_unless(
                $legacyDisk->exists($path),
                404,
                'ملف إثبات الدفع غير موجود.'
            );

            $disk = $legacyDisk;
        }

        $extension = pathinfo($path, PATHINFO_EXTENSION);
        $downloadName = 'payment-proof-' . $payment->id
            . ($extension !== '' ? '.' . $extension : '');

        return $disk->response(
            $path,
            $downloadName,
            [
                'Cache-Control' => 'private, no-store, no-cache, must-revalidate',
                'X-Content-Type-Options' => 'nosniff',
            ]
        );
    }

    public function correct(
        CorrectPaymentRequest $request,
        Payment $payment
    ) {
        $this->authorize(
            'correct',
            $payment
        );

        $validated = $request->validated();
        $this->paymentService->correct(
            $payment,
            (float) $validated['corrected_amount'],
            $validated['reason'],
            $request->user()
        );

        return back()->with(
            'success',
            'تم تصحيح الدفعة.'
        );
    }

    public function refund(
        RefundPaymentRequest $request,
        Payment $payment
    ) {
        $this->authorize(
            'refund',
            $payment
        );

        $validated =
            $request->validated();

        DB::transaction(function () use (
            $validated,
            $payment
        ): void {
            /*
            |--------------------------------------------------------------------------
            | قفل الدفعة
            |--------------------------------------------------------------------------
            |
            | يمنع تنفيذ استردادين متزامنين يتجاوزان مبلغ الدفعة.
            |
            */
            $payment = Payment::query()
                ->with('refunds')
                ->lockForUpdate()
                ->findOrFail($payment->id);

            // A retry of the same submitted form must not create another outflow.
            $token = $validated['request_token'] ?? null;
            if ($token) {
                $existing = $payment->refunds()->where('request_token', $token)->first();
                if ($existing) {
                    if ((int) round((float) $existing->amount * 100) !== (int) round((float) $validated['amount'] * 100)
                        || (int) $existing->payment_method_id !== (int) $validated['payment_method_id']
                        || (int) $existing->source_payment_account_id !== (int) ($validated['source_payment_account_id'] ?? 0)
                        || $existing->reason !== $validated['reason']) {
                        throw ValidationException::withMessages([
                            'amount' => 'هذا الطلب سبق تسجيله ببيانات مختلفة. راجع سجل الاستردادات قبل المحاولة.',
                        ]);
                    }
                    return;
                }
            }

            $paymentStatus =
                $payment->status?->value
                ?? (string) $payment->status;

            if (
                ! in_array(
                    $paymentStatus,
                    ['confirmed', 'corrected', 'refunded'],
                    true
                )
            ) {
                throw ValidationException::withMessages([
                    'amount' =>
                        'لا يمكن استرداد دفعة غير مؤكدة.',
                ]);
            }

            $paymentAmount =
                round(
                    (float) $payment->amount,
                    2
                );

            $alreadyRefunded =
                round(
                    (float) $payment
                        ->refunds()
                        ->sum('amount'),
                    2
                );

            $refundableAmount =
                round(
                    max(
                        0,
                        $paymentAmount
                        - $alreadyRefunded
                    ),
                    2
                );

            $requestedRefund =
                round(
                    (float) $validated['amount'],
                    2
                );

            if ($refundableAmount <= 0) {
                throw ValidationException::withMessages([
                    'amount' =>
                        'تم استرداد كامل مبلغ هذه الدفعة مسبقًا.',
                ]);
            }

            if (
                $requestedRefund
                >
                $refundableAmount
            ) {
                throw ValidationException::withMessages([
                    'amount' =>
                        sprintf(
                            'المبلغ المطلوب استرداده أكبر من المبلغ المتاح. المتاح للاسترداد: ₪%.2f.',
                            $refundableAmount
                        ),
                ]);
            }

            /*
            |--------------------------------------------------------------------------
            | إنشاء حركة الاسترداد
            |--------------------------------------------------------------------------
            |
            | الدفعة الأصلية تبقى بمبلغها الأصلي.
            | الاسترداد يسجل كسجل مستقل في refunds.
            |
            */
            $refundMethod = PaymentMethod::query()->active()
                ->where(function ($query) use ($payment): void {
                    $query->whereDoesntHave('locationPaymentMethods')
                        ->orWhereHas('locationPaymentMethods', fn ($assignment) =>
                            $assignment->where('location_id', $payment->location_id)
                                ->where('is_active', true));
                })
                ->find($validated['payment_method_id']);

            if (! $refundMethod) {
                throw ValidationException::withMessages([
                    'payment_method_id' => 'طريقة الاسترداد غير مفعلة لهذا الفرع.',
                ]);
            }
            $sourceAccount = null;
            if (in_array($refundMethod->type, ['bank_transfer', 'electronic_wallet'], true)) {
                $sourceAccount = LocationPaymentAccount::query()
                    ->where('location_id', $payment->location_id)
                    ->where('payment_method_id', $refundMethod->id)
                    ->where('is_active', true)->where('can_disburse', true)
                    ->whereKey($validated['source_payment_account_id'] ?? 0)
                    ->lockForUpdate()->first();
                if (! $sourceAccount) {
                    throw ValidationException::withMessages([
                        'source_payment_account_id' => 'اختر حساب صرف نشطًا ومسموحًا له بالصرف من نفس الفرع وطريقة الدفع.',
                    ]);
                }
            } elseif (! empty($validated['source_payment_account_id'])) {
                throw ValidationException::withMessages([
                    'source_payment_account_id' => 'حساب الصرف البنكي متاح فقط للاسترداد البنكي أو الإلكتروني.',
                ]);
            }

            app(CashDayGuard::class)->forMethod((int) $payment->location_id, $refundMethod);

            $refund = Refund::create([
                'payment_id' => $payment->id,
                'order_type' => $payment->order_type,
                'order_id' => $payment->order_id,
                'payment_method_id' => $validated['payment_method_id'],
                'source_payment_account_id' => $sourceAccount?->id,
                'request_token' => $token,
                'amount' => $requestedRefund,
                'reason' => $validated['reason'],
                'processed_by' => Auth::id(),
                'processed_at' => now(),
            ]);

            $this->financialPosting->refund($refund, $payment, Auth::user());

            $totalRefunded =
                round(
                    $alreadyRefunded
                    + $requestedRefund,
                    2
                );

            /*
            |--------------------------------------------------------------------------
            | حالة الدفعة الأصلية
            |--------------------------------------------------------------------------
            |
            | استرداد جزئي:
            | - المبلغ الأصلي لا يتغير.
            | - الحالة تبقى confirmed / corrected.
            |
            | استرداد كامل:
            | - فقط عندها تتحول إلى refunded.
            |
            */
            if (
                $totalRefunded
                >=
                $paymentAmount
            ) {
                $newPaymentStatus =
                    'refunded';
            } else {
                $newPaymentStatus =
                    $paymentStatus === 'corrected'
                        ? 'corrected'
                        : 'confirmed';
            }

            if (
                $paymentStatus
                !==
                $newPaymentStatus
            ) {
                $payment->update([
                    'status' =>
                        $newPaymentStatus,
                ]);
            }

            /*
            |--------------------------------------------------------------------------
            | مزامنة الفاتورة
            |--------------------------------------------------------------------------
            |
            | InvoiceService يحسب:
            | صافي المدفوع = الدفعات - الاستردادات.
            |
            */
            $invoice =
                $this->invoiceService
                    ->syncFromPayment(
                        $payment->fresh()
                    );

            /*
            |--------------------------------------------------------------------------
            | مزامنة الحالة المالية للطلب العادي
            |--------------------------------------------------------------------------
            */
            $this->syncSourcePaymentStatus(
                $payment,
                $invoice
            );

            ActivityLogger::log(
                userId: Auth::id(),
                action: 'payment.refunded',
                module: 'payments',
                recordType: 'refunds',
                recordId: $refund->id,
                oldValues: [
                    'payment_amount' =>
                        $paymentAmount,

                    'already_refunded' =>
                        $alreadyRefunded,
                ],
                newValues: [
                    'refund_amount' =>
                        $requestedRefund,
                    'source_payment_account_id' => $sourceAccount?->id,

                    'total_refunded' =>
                        $totalRefunded,

                    'net_collected' =>
                        max(
                            0,
                            $paymentAmount
                            - $totalRefunded
                        ),

                    'payment_status' =>
                        $newPaymentStatus,
                ],
                metadata: [
                    'payment_id' =>
                        $payment->id,

                    'location_id' =>
                        $payment->location_id,

                    'order_type' =>
                        $payment->order_type?->value
                        ?? $payment->order_type,

                    'order_id' =>
                        $payment->order_id,

                    'reason' =>
                        $validated['reason'],
                ],
            );
        
            // TISH-REFUND-SYNC-V1

            if ($this->orderTypeValue($payment) === 'order') {

                app(
                    \App\Services\Payments\UninvoicedOrderPaymentSync::class
                )->sync((int) $payment->order_id);
            }

        });

        return back()->with(
            'success',
            'تم تسجيل الاسترداد وتحديث صافي المدفوع بنجاح.'
        );
    }

    /**
     * تحديث payment_status للمستند الأصلي حسب صافي المدفوع في الفاتورة.
     */
    private function syncSourcePaymentStatus(
        Payment $payment,
        ?Invoice $invoice
    ): void {
        $orderType =
            $payment->order_type?->value
            ?? (string) $payment->order_type;

        
        // TISH-REFUND-SYNC-V1

        if (! $invoice && $orderType === 'order') {

            app(
                \App\Services\Payments\UninvoicedOrderPaymentSync::class
            )->sync((int) $payment->order_id);

            return;
        }

        if (! $invoice || ! in_array($orderType, ['order', 'special_cake_order'], true)) {
            return;
        }

        $order = $orderType === 'order'
            ? Order::query()->find($payment->order_id)
            : SpecialCakeOrder::query()->find($payment->order_id);

        if (! $order) {
            return;
        }

        $paid =
            round(
                (float) $invoice->paid_amount,
                2
            );

        $total =
            round(
                (float) $invoice->total_amount,
                2
            );

        $paymentStatus =
            $paid <= 0
                ? 'payment_pending'
                : (
                    $paid >= $total
                        ? 'paid'
                        : 'partially_paid'
                );

        if (
            ($order->payment_status?->value
                ?? $order->payment_status)
            !==
            $paymentStatus
        ) {
            $order->update([
                'payment_status' =>
                    $paymentStatus,
            ]);
        }
    }

    /**
     * ربط كل Payment في الصفحة بالطلب والفاتورة الحقيقيين.
     *
     * العلاقات runtime:
     * - linkedOrder
     * - linkedInvoice
     */
    private function attachFinancialSources(
        Collection $payments
    ): void {
        if ($payments->isEmpty()) {
            return;
        }

        $normalOrderIds = $payments
            ->filter(
                fn (Payment $payment): bool =>
                    $this->orderTypeValue($payment)
                    === 'order'
            )
            ->pluck('order_id')
            ->filter()
            ->map(
                fn ($id) => (int) $id
            )
            ->unique()
            ->values();

        $cakeOrderIds = $payments
            ->filter(
                fn (Payment $payment): bool =>
                    $this->orderTypeValue($payment)
                    === 'special_cake_order'
            )
            ->pluck('order_id')
            ->filter()
            ->map(
                fn ($id) => (int) $id
            )
            ->unique()
            ->values();

        $orders = $normalOrderIds->isEmpty()
            ? collect()
            : Order::query()
                ->with('customer')
                ->whereIn(
                    'id',
                    $normalOrderIds
                )
                ->get()
                ->keyBy('id');

        $cakeOrders = $cakeOrderIds->isEmpty()
            ? collect()
            : SpecialCakeOrder::query()
                ->with([
                    'customer',
                    'originBranch',
                ])
                ->whereIn(
                    'id',
                    $cakeOrderIds
                )
                ->get()
                ->keyBy('id');

        $invoices =
            collect();

        if (
            $normalOrderIds->isNotEmpty()
            ||
            $cakeOrderIds->isNotEmpty()
        ) {
            $invoiceQuery =
                Invoice::query()
                    ->where(function ($query) use (
                        $normalOrderIds,
                        $cakeOrderIds
                    ): void {
                        if (
                            $normalOrderIds->isNotEmpty()
                        ) {
                            $query->where(
                                function ($normalQuery) use (
                                    $normalOrderIds
                                ): void {
                                    $normalQuery
                                        ->where(
                                            'order_type',
                                            'order'
                                        )
                                        ->whereIn(
                                            'order_id',
                                            $normalOrderIds
                                        );
                                }
                            );
                        }

                        if (
                            $cakeOrderIds->isNotEmpty()
                        ) {
                            if (
                                $normalOrderIds->isNotEmpty()
                            ) {
                                $query->orWhere(
                                    function ($cakeQuery) use (
                                        $cakeOrderIds
                                    ): void {
                                        $cakeQuery
                                            ->where(
                                                'order_type',
                                                'special_cake_order'
                                            )
                                            ->whereIn(
                                                'order_id',
                                                $cakeOrderIds
                                            );
                                    }
                                );
                            } else {
                                $query->where(
                                    function ($cakeQuery) use (
                                        $cakeOrderIds
                                    ): void {
                                        $cakeQuery
                                            ->where(
                                                'order_type',
                                                'special_cake_order'
                                            )
                                            ->whereIn(
                                                'order_id',
                                                $cakeOrderIds
                                            );
                                    }
                                );
                            }
                        }
                    });

            $invoices =
                $invoiceQuery
                    ->get()
                    ->keyBy(
                        function (
                            Invoice $invoice
                        ): string {
                            $type =
                                $invoice
                                    ->order_type
                                    ?->value
                                ??
                                $invoice
                                    ->order_type;

                            return
                                (string) $type
                                . ':'
                                . (int)
                                    $invoice
                                        ->order_id;
                        }
                    );
        }

        foreach (
            $payments
            as $payment
        ) {
            $orderType =
                $this->orderTypeValue(
                    $payment
                );

            $linkedOrder =
                match ($orderType) {
                    'order' =>
                        $orders->get(
                            (int)
                                $payment
                                    ->order_id
                        ),

                    'special_cake_order' =>
                        $cakeOrders->get(
                            (int)
                                $payment
                                    ->order_id
                        ),

                    default =>
                        null,
                };

            $linkedInvoice =
                $invoices->get(
                    $orderType
                    . ':'
                    . (int)
                        $payment
                            ->order_id
                );

            $payment->setRelation(
                'linkedOrder',
                $linkedOrder
            );

            $payment->setRelation(
                'linkedInvoice',
                $linkedInvoice
            );
        }
    }

    private function orderTypeValue(
        Payment $payment
    ): string {
        return (string) (
            $payment->order_type?->value
            ?? $payment->order_type
            ?? ''
        );
    }
}
