<?php

namespace App\Http\Controllers\Finance;

use App\Enums\IncomingTransferStatus;
use App\Exports\IncomingBankTransfersExport;
use App\Http\Controllers\Controller;
use App\Http\Requests\Finance\StoreIncomingBankTransferRequest;
use App\Models\IncomingBankTransfer;
use App\Models\Location;
use App\Models\LocationPaymentAccount;
use App\Models\PaymentMethod;
use App\Models\Payment;
use App\Models\User;
use App\Services\PrintThemeService;
use App\Services\ActivityLogger;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Http\Request;
use Illuminate\Http\RedirectResponse;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\File;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Str;
use Illuminate\Validation\ValidationException;
use Maatwebsite\Excel\Facades\Excel;
use Symfony\Component\HttpFoundation\StreamedResponse;

class IncomingBankTransferController extends Controller
{
    private const RELATIONS = [
        'location',
        'paymentMethod',
        'locationPaymentAccount',
        'createdBy.employee',
        'verifiedBy.employee',
    ];

    public function index(Request $request)
    {
        [$canViewAll, $locationIds] =
            $this->resolveScope($request);

        $query = $this->filteredQuery(
            $request,
            $locationIds
        );

        // Customer bank/e-wallet sales are stored in payments, NOT in
        // incoming_bank_transfers. Keep these counts separate from receipts
        // to avoid suggesting the same money was received twice.
        $bankSalesQuery = Payment::query()
            ->whereIn('location_id', $locationIds)
            ->whereHas('paymentMethod', fn ($methods) => $methods
                ->whereIn('type', ['bank_transfer', 'electronic_wallet']));
        if ($request->filled('location_id')) {
            $bankSalesQuery->where('location_id', $request->integer('location_id'));
        }
        if ($request->filled('payment_method_id')) {
            $bankSalesQuery->where('payment_method_id', $request->integer('payment_method_id'));
        }
        if ($request->filled('location_payment_account_id')) {
            $bankSalesQuery->where('location_payment_account_id', $request->integer('location_payment_account_id'));
        }
        if ($request->filled('date_from')) {
            $bankSalesQuery->where('paid_at', '>=', \App\Support\BusinessTime::dayBounds($request->date('date_from')->toDateString())[0]);
        }
        if ($request->filled('date_to')) {
            $bankSalesQuery->where('paid_at', '<', \App\Support\BusinessTime::dayBounds($request->date('date_to')->toDateString())[1]);
        }
        $bankSalesCount = (clone $bankSalesQuery)->count();
        $unassignedBankSalesCount = (clone $bankSalesQuery)
            ->whereNull('location_payment_account_id')->count();
        $bankSalesLink = route('payments.bank-sales', array_filter(
            $request->only(['location_id', 'payment_method_id', 'location_payment_account_id', 'date_from', 'date_to']),
            fn ($value) => filled($value)
        ));

        $summary = $this->summaryFor($query);

        $methodBreakdown = (clone $query)
            ->selectRaw(
                'payment_method_id, COUNT(*) as transfers_count, SUM(amount) as total_amount'
            )
            ->selectRaw(
                "SUM(CASE WHEN status = 'confirmed' THEN 1 ELSE 0 END) as confirmed_count"
            )
            ->selectRaw(
                "SUM(CASE WHEN status = 'confirmed' THEN amount ELSE 0 END) as confirmed_total"
            )
            ->selectRaw(
                "SUM(CASE WHEN status = 'pending_verification' THEN 1 ELSE 0 END) as pending_count"
            )
            ->selectRaw(
                "SUM(CASE WHEN status = 'pending_verification' THEN amount ELSE 0 END) as pending_total"
            )
            ->selectRaw(
                "SUM(CASE WHEN status = 'rejected' THEN 1 ELSE 0 END) as rejected_count"
            )
            ->selectRaw(
                "SUM(CASE WHEN status = 'rejected' THEN amount ELSE 0 END) as rejected_total"
            )
            ->groupBy('payment_method_id')
            ->orderByDesc('total_amount')
            ->get()
            ->keyBy('payment_method_id');

        $branchBreakdown = $canViewAll
            ? (clone $query)
                ->selectRaw(
                    'location_id, COUNT(*) as transfers_count, SUM(amount) as total_amount'
                )
                ->selectRaw(
                    "SUM(CASE WHEN status = 'confirmed' THEN amount ELSE 0 END) as confirmed_total"
                )
                ->selectRaw(
                    "SUM(CASE WHEN status = 'pending_verification' THEN amount ELSE 0 END) as pending_total"
                )
                ->selectRaw(
                    "SUM(CASE WHEN status = 'rejected' THEN amount ELSE 0 END) as rejected_total"
                )
                ->groupBy('location_id')
                ->orderByDesc('total_amount')
                ->get()
                ->keyBy('location_id')
            : collect();

        $transfers = (clone $query)
            ->with(self::RELATIONS)
            ->latest('received_at')
            ->latest('id')
            ->paginate(30)
            ->withQueryString();

        $paymentMethods = $this->paymentMethodsFor(
            $locationIds,
            $canViewAll
        );

        $paymentAccounts = LocationPaymentAccount::query()
            ->with('paymentMethod')
            ->whereIn('location_id', $locationIds)
            ->where('is_active', true)
            ->whereHas(
                'paymentMethod',
                fn ($method) => $method
                    ->active()
                    ->where('type', '!=', 'cash')
            )
            ->orderBy('location_id')
            ->orderBy('sort_order')
            ->orderBy('name')
            ->get();

        $locations = $canViewAll
            ? Location::query()
                ->branches()
                ->active()
                ->orderBy('name')
                ->get()
            : collect();

        $filterLabels = $this->filterLabels(
            $request,
            $locationIds,
            $canViewAll
        );

        return view('finance.incoming-bank-transfers.index', [
            'transfers' => $transfers,
            'summary' => $summary,
            'bankSalesCount' => $bankSalesCount,
            'unassignedBankSalesCount' => $unassignedBankSalesCount,
            'bankSalesLink' => $bankSalesLink,
            'methodBreakdown' => $methodBreakdown,
            'branchBreakdown' => $branchBreakdown,
            'paymentMethods' => $paymentMethods,
            'paymentAccounts' => $paymentAccounts,
            'locations' => $locations,
            'statusOptions' => IncomingTransferStatus::cases(),
            'canViewAll' => $canViewAll,
            'currentLocationId' => $canViewAll
                ? (int) $request->integer('location_id')
                : (int) $locationIds->first(),
            'filterLabels' => $filterLabels,
            'activeFilterCount' => collect([
                'search',
                'status',
                'payment_method_id',
                'location_payment_account_id',
                'date_from',
                'date_to',
                ...($canViewAll ? ['location_id'] : []),
            ])->filter(
                fn (string $key): bool =>
                    $request->filled($key)
            )->count(),
        ]);
    }

    public function exportXlsx(Request $request)
    {
        [$canViewAll, $locationIds] =
            $this->resolveScope($request);

        $query = $this->filteredQuery(
            $request,
            $locationIds
        );

        $summary = $this->summaryFor($query);

        $transfers = (clone $query)
            ->with(self::RELATIONS)
            ->oldest('received_at')
            ->oldest('id')
            ->get();

        $filters = $this->filterLabels(
            $request,
            $locationIds,
            $canViewAll
        );

        $filename =
            'incoming_bank_transfers_'
            . now()->format('Y-m-d_H-i')
            . '.xlsx';

        return Excel::download(
            new IncomingBankTransfersExport(
                $transfers,
                $summary,
                $filters
            ),
            $filename
        );
    }

    public function exportPdf(Request $request)
    {
        [$canViewAll, $locationIds] =
            $this->resolveScope($request);

        $query = $this->filteredQuery(
            $request,
            $locationIds
        );

        $summary = $this->summaryFor($query);

        $transfers = (clone $query)
            ->with(self::RELATIONS)
            ->oldest('received_at')
            ->oldest('id')
            ->get();

        $filters = $this->filterLabels(
            $request,
            $locationIds,
            $canViewAll
        );

        $columns = [
            'التاريخ',
            'الفرع',
            'طريقة الدفع',
            'حساب الاستلام',
            'المحوّل',
            'رقم الحوالة',
            'المبلغ',
            'الحالة',
            'التحقق',
        ];

        $printService = app(PrintThemeService::class);
        $printTheme = $printService->settings();
        $baseCode = $printTheme['currency_code'];
        $baseSymbol = $printTheme['currency_symbol'];

        $formattedRows = $transfers->map(
            function (IncomingBankTransfer $transfer) use ($baseCode, $baseSymbol): array {
                $account = $transfer->locationPaymentAccount;

                $accountLabel = $account
                    ? collect([
                        $account->provider_name,
                        $account->account_holder_name ?: $account->name,
                        $account->iban
                            ?: (
                                $account->account_number
                                ?: $account->phone_number
                            ),
                    ])->filter()->implode(' — ')
                    : '—';

                $verifiedLabel = $transfer->verifiedBy
                    ? collect([
                        $transfer->verifiedBy->display_name,
                        $transfer->verified_at?->format('Y-m-d H:i'),
                    ])->filter()->implode(' — ')
                    : '—';

                return [
                    $transfer->received_at?->copy()?->timezone(\App\Support\BusinessTime::timezone())?->format('Y-m-d H:i') ?? '—',
                    $transfer->location?->name ?? '—',
                    $transfer->paymentMethod?->name_ar
                        ?: ($transfer->paymentMethod?->name ?? '—'),
                    $accountLabel,
                    $transfer->sender_name ?: '—',
                    $transfer->reference_number ?: '—',
                    (
                        ($transfer->currency_code ?: $baseCode) === $baseCode
                            ? $baseSymbol
                            : $transfer->currency_code
                    )
                    . number_format((float) $transfer->amount, 2),
                    $transfer->status?->label()
                        ?? $transfer->statusValue(),
                    $verifiedLabel,
                ];
            }
        );

        $reportSummary = [
            'عدد الحوالات' =>
                number_format((int) ($summary->transfers_count ?? 0)),
        ];

        // Amounts from different currencies must never be presented as one sum.
        foreach ($transfers->groupBy(fn ($transfer) => $transfer->currency_code ?: $baseCode) as $code => $group) {
            $unit = $code === $baseCode ? $baseSymbol : $code;
            $reportSummary["الإجمالي ({$code})"] = number_format((float) $group->sum('amount'), 2) . ' ' . $unit;
            foreach ([
                'confirmed' => 'المعتمد',
                'pending_verification' => 'بانتظار التحقق',
                'rejected' => 'المرفوض',
            ] as $status => $label) {
                $amount = $group->filter(fn ($transfer) => $transfer->statusValue() === $status)->sum('amount');
                $reportSummary["{$label} ({$code})"] = number_format((float) $amount, 2) . ' ' . $unit;
            }
        }

        foreach ($filters as $label => $value) {
            if (
                filled($value)
                && ! in_array(
                    $value,
                    ['كل الفروع', 'كل طرق الدفع', 'كل الحالات'],
                    true
                )
            ) {
                $reportSummary[$label] = $value;
            }
        }

        $dateFrom = $request->input('date_from');
        $dateTo = $request->input('date_to');
        $title = 'تقرير الحوالات البنكية الواردة';
        $total = $transfers->count();
        $truncated = false;
        $cap = $total;

        /*
         * Use the dedicated mPDF-safe report template. The browser print
         * layout contains CSS rules that mPDF can split into many blank pages.
         */
        $html = view(
            'reports.pdf',
            [
                'type' => 'incoming-bank-transfers',
                'title' => $title,
                'formattedRows' => $formattedRows,
                'columns' => $columns,
                'summary' => $reportSummary,
                'dateFrom' => $dateFrom,
                'dateTo' => $dateTo,
                'truncated' => $truncated,
                'cap' => $cap,
                'total' => $total,
                'pdfMode' => true,
            ]
        )->render();

        $tempDir = storage_path(
            'app/mpdf/incoming-bank-transfers'
        );

        File::ensureDirectoryExists($tempDir);

        $mpdf = app(\App\Services\PdfFactory::class)->make([
            'mode' => 'utf-8',
            'format' => $printService->pdfFormat($printTheme, 'landscape'),
            'margin_top' => 0,
            'margin_bottom' => 0,
            'margin_left' => 0,
            'margin_right' => 0,
            'directionality' => 'rtl',
            'autoScriptToLang' => true,
            'autoLangToFont' => true,
            'tempDir' => $tempDir,
        ]);

        $mpdf->SetTitle('تقرير الحوالات البنكية');
        $mpdf->SetDisplayMode('fullpage');
        $mpdf->WriteHTML($html);

        $pdf = $mpdf->Output(
            '',
            \Mpdf\Output\Destination::STRING_RETURN
        );

        if (
            ! str_starts_with($pdf, '%PDF')
            || strlen($pdf) < 1000
            || ! preg_match('/\/Type\s*\/Page\b/', $pdf)
        ) {
            throw new \RuntimeException(
                'تعذر إنشاء ملف PDF صالح للحوالات.'
            );
        }

        $filename =
            'incoming_bank_transfers_'
            . now()->format('Y-m-d_H-i')
            . '.pdf';

        return response()->streamDownload(
            static function () use ($pdf): void {
                echo $pdf;
            },
            $filename,
            [
                'Content-Type' => 'application/pdf',
                'Content-Length' =>
                    (string) strlen($pdf),
                'Cache-Control' =>
                    'private, no-store, max-age=0',
                'Pragma' => 'no-cache',
                'X-Content-Type-Options' => 'nosniff',
            ]
        );
    }

    public function printReport(Request $request)
    {
        [$canViewAll, $locationIds] =
            $this->resolveScope($request);

        $query = $this->filteredQuery(
            $request,
            $locationIds
        );

        $summary = $this->summaryFor($query);

        $transfers = (clone $query)
            ->with(self::RELATIONS)
            ->oldest('received_at')
            ->oldest('id')
            ->get();

        $filters = $this->filterLabels(
            $request,
            $locationIds,
            $canViewAll
        );

        $columns = [
            'التاريخ',
            'الفرع',
            'طريقة الدفع',
            'حساب الاستلام',
            'المحوّل',
            'رقم الحوالة',
            'المبلغ',
            'الحالة',
            'التحقق',
        ];

        $printTheme = app(PrintThemeService::class)->settings();
        $baseCode = $printTheme['currency_code'];
        $baseSymbol = $printTheme['currency_symbol'];

        $formattedRows = $transfers->map(
            function (IncomingBankTransfer $transfer) use ($baseCode, $baseSymbol): array {
                $account = $transfer->locationPaymentAccount;

                $accountLabel = $account
                    ? collect([
                        $account->provider_name,
                        $account->account_holder_name ?: $account->name,
                        $account->iban
                            ?: (
                                $account->account_number
                                ?: $account->phone_number
                            ),
                    ])->filter()->implode(' — ')
                    : '—';

                $verifiedLabel = $transfer->verifiedBy
                    ? collect([
                        $transfer->verifiedBy->display_name,
                        $transfer->verified_at?->format('Y-m-d H:i'),
                    ])->filter()->implode(' — ')
                    : '—';

                return [
                    $transfer->received_at?->copy()?->timezone(\App\Support\BusinessTime::timezone())?->format('Y-m-d H:i') ?? '—',
                    $transfer->location?->name ?? '—',
                    $transfer->paymentMethod?->name_ar
                        ?: ($transfer->paymentMethod?->name ?? '—'),
                    $accountLabel,
                    $transfer->sender_name ?: '—',
                    $transfer->reference_number ?: '—',
                    (
                        ($transfer->currency_code ?: $baseCode) === $baseCode
                            ? $baseSymbol
                            : $transfer->currency_code
                    ) . number_format((float) $transfer->amount, 2),
                    $transfer->status?->label()
                        ?? $transfer->statusValue(),
                    $verifiedLabel,
                ];
            }
        );

        $reportSummary = [
            'عدد الحوالات' =>
                number_format((int) ($summary->transfers_count ?? 0)),
        ];

        foreach (
            $transfers->groupBy(
                fn ($transfer) =>
                    $transfer->currency_code ?: $baseCode
            ) as $code => $group
        ) {
            $unit = $code === $baseCode ? $baseSymbol : $code;

            $reportSummary["الإجمالي ({$code})"] =
                number_format((float) $group->sum('amount'), 2)
                . ' '
                . $unit;

            foreach ([
                'confirmed' => 'المعتمد',
                'pending_verification' => 'بانتظار التحقق',
                'rejected' => 'المرفوض',
            ] as $status => $label) {
                $amount = $group
                    ->filter(
                        fn ($transfer) =>
                            $transfer->statusValue() === $status
                    )
                    ->sum('amount');

                $reportSummary["{$label} ({$code})"] =
                    number_format((float) $amount, 2)
                    . ' '
                    . $unit;
            }
        }

        foreach ($filters as $label => $value) {
            if (
                filled($value)
                && ! in_array(
                    $value,
                    ['كل الفروع', 'كل طرق الدفع', 'كل الحالات'],
                    true
                )
            ) {
                $reportSummary[$label] = $value;
            }
        }

        $dateFrom = $request->input('date_from');
        $dateTo = $request->input('date_to');
        $title = 'تقرير الحوالات البنكية الواردة';
        $total = $transfers->count();
        $truncated = false;
        $cap = $total;
        $pdfMode = false;
        $rows = collect();

        return view('reports.print', [
            'type' => 'incoming-bank-transfers',
            'title' => $title,
            'rows' => $rows,
            'formattedRows' => $formattedRows,
            'columns' => $columns,
            'summary' => $reportSummary,
            'dateFrom' => $dateFrom,
            'dateTo' => $dateTo,
            'truncated' => $truncated,
            'cap' => $cap,
            'total' => $total,
            'pdfMode' => $pdfMode,
        ]);
    }

    public function store(
        StoreIncomingBankTransferRequest $request
    ) {
        $validated = $request->validated();

        $proof = $request->file('payment_proof');

        $approvalStatus =
            IncomingTransferStatus::from(
                $validated['approval_status']
            );

        $isConfirmed =
            $approvalStatus ===
            IncomingTransferStatus::Confirmed;

        $transfer = IncomingBankTransfer::query()->create([
            'location_id' => $validated['location_id'],
            'payment_method_id' =>
                $validated['payment_method_id'],
            'location_payment_account_id' =>
                $validated['location_payment_account_id']
                    ?? null,
            'sender_name' =>
                trim($validated['sender_name']),
            'sender_phone' =>
                filled($validated['sender_phone'] ?? null)
                    ? trim(
                        (string) $validated['sender_phone']
                    )
                    : null,
            'sender_account_number' => null,

            // TISH-INCOMING-MATCHING-V2791

            'bank_reference' =>
                filled($validated['bank_reference'] ?? null)
                    ? trim((string) $validated['bank_reference'])
                    : null,

            'sender_account_last4' =>
                filled($validated['sender_account_last4'] ?? null)
                    ? (string) $validated['sender_account_last4']
                    : null,
            'reference_number' =>
                'IBT-' . Str::upper(
                    Str::random(12)
                ),
            'amount' =>
                round((float) $validated['amount'], 2),
            'currency_code' =>
                strtoupper(
                    (string) (
                        $validated['currency_code']
                        ?? 'ILS'
                    )
                ),
            'status' => $approvalStatus,
            'payment_proof' => $proof
                ? $proof->store(
                    'incoming-transfer-proofs',
                    'local'
                )
                : null,
            'notes' =>
                filled($validated['notes'] ?? null)
                    ? trim(
                        (string) $validated['notes']
                    )
                    : null,
            'received_at' =>
                filled($validated['received_at'] ?? null)
                    ? \App\Support\BusinessTime::fromLocal((string) $validated['received_at'])
                    : now(),
            'created_by' => $request->user()->id,
            'verified_by' => $isConfirmed
                ? $request->user()->id
                : null,
            'verified_at' => $isConfirmed
                ? now()
                : null,
        ]);

        ActivityLogger::log(
            userId: $request->user()->id,
            action: $isConfirmed
                ? 'incoming_bank_transfer.recorded_and_verified'
                : 'incoming_bank_transfer.recorded',
            module: 'payments',
            recordType: 'incoming_bank_transfers',
            recordId: $transfer->id,
            newValues: $transfer->only([
                'location_id',
                'payment_method_id',
                'location_payment_account_id',
                'sender_name',
                'reference_number',
                'amount',
                'status',
            ]),
            metadata: [
                'source' =>
                    'finance_incoming_transfer_panel',
            ],
        );

        return back()->with(
            'success',
            $isConfirmed
                ? 'تم تسجيل الحوالة واعتمادها مباشرة.'
                : 'تم تسجيل الحوالة وهي بانتظار التحقق.'
        );
    }

    public function verify(
        Request $request,
        IncomingBankTransfer $incomingBankTransfer
    ) {
        $user = $request->user();

        abort_unless(
            $user->isAdmin()
            || $user->can('payments.verify'),
            403
        );

        $this->assertLocationAccess(
            $incomingBankTransfer,
            $user
        );

        $validated = $request->validate([
            'action' => [
                'required',
                'in:verify,reject',
            ],
            'rejection_reason' => [
                'required_if:action,reject',
                'nullable',
                'string',
                'max:500',
            ],
        ]);

        $approved = $validated['action'] === 'verify';

        DB::transaction(function () use ($incomingBankTransfer, $validated, $user, $approved): void {
            $lockedTransfer = IncomingBankTransfer::query()
                ->lockForUpdate()
                ->findOrFail($incomingBankTransfer->id);

            if (
            $lockedTransfer->statusValue()
            !== IncomingTransferStatus::
                PendingVerification->value
        ) {
            throw ValidationException::withMessages([
                'transfer' =>
                    'تمت معالجة هذه الحوالة مسبقًا.',
            ]);
        }

        $lockedTransfer->update([
            'status' => $approved
                ? IncomingTransferStatus::Confirmed
                : IncomingTransferStatus::Rejected,
            'verified_by' => $user->id,
            'verified_at' => now(),
            'rejection_reason' => $approved
                ? null
                : trim(
                    (string) $validated[
                        'rejection_reason'
                    ]
                ),
        ]);

            ActivityLogger::log(
            userId: $user->id,
            action: $approved
                ? 'incoming_bank_transfer.verified'
                : 'incoming_bank_transfer.rejected',
            module: 'payments',
            recordType: 'incoming_bank_transfers',
            recordId: $lockedTransfer->id,
            oldValues: [
                'status' => 'pending_verification',
            ],
            newValues: [
                'status' =>
                    $lockedTransfer
                        ->fresh()
                        ->statusValue(),
            ],
            metadata: [
                'location_id' =>
                    $lockedTransfer->location_id,
                'reason' =>
                    $validated['rejection_reason']
                    ?? null,
            ],
        );

        });

        return back()->with(
            'success',
            $approved
                ? 'تم اعتماد الحوالة الواردة.'
                : 'تم رفض الحوالة الواردة.'
        );
    }

    public function destroy(
        Request $request,
        IncomingBankTransfer $incomingBankTransfer
    ): RedirectResponse {
        $user = $request->user();

        abort_unless(
            $user->isAdmin()
            || $user->hasRole('Accountant'),
            403,
            'حذف الحوالات متاح فقط للإدارة والمحاسبين.'
        );

        $this->assertLocationAccess(
            $incomingBankTransfer,
            $user
        );

        // Preserve approved bank transfer records and their payment evidence
        // for audits. Only unapproved/rejected records can be removed here.
        if ($incomingBankTransfer->statusValue() === IncomingTransferStatus::Confirmed->value) {
            throw ValidationException::withMessages([
                'transfer' => 'لا يمكن حذف حوالة بنكية معتمدة. استخدم إجراء تسوية محاسبية موثق.',
            ]);
        }

        $snapshot = [
            'location_id' =>
                $incomingBankTransfer->location_id,
            'payment_method_id' =>
                $incomingBankTransfer->payment_method_id,
            'location_payment_account_id' =>
                $incomingBankTransfer->location_payment_account_id,
            'sender_name' =>
                $incomingBankTransfer->sender_name,
            'sender_phone' =>
                $incomingBankTransfer->sender_phone,
            'reference_number' =>
                $incomingBankTransfer->reference_number,
            'amount' =>
                $incomingBankTransfer->amount,
            'currency_code' =>
                $incomingBankTransfer->currency_code,
            'status' =>
                $incomingBankTransfer->statusValue(),
            'received_at' =>
                $incomingBankTransfer->received_at?->toDateTimeString(),
        ];

        $proofPath = ltrim(
            str_replace(
                '\\',
                '/',
                (string) $incomingBankTransfer->payment_proof
            ),
            '/'
        );

        $transferId = $incomingBankTransfer->id;

        $incomingBankTransfer->delete();

        if (
            $proofPath !== ''
            && ! str_contains($proofPath, '..')
        ) {
            if (Storage::disk('local')->exists($proofPath)) {
                Storage::disk('local')->delete($proofPath);
            } elseif (Storage::disk('public')->exists($proofPath)) {
                Storage::disk('public')->delete($proofPath);
            }
        }

        ActivityLogger::log(
            userId: $user->id,
            action: 'incoming_bank_transfer.deleted',
            module: 'payments',
            recordType: 'incoming_bank_transfers',
            recordId: $transferId,
            oldValues: $snapshot,
            newValues: null,
            metadata: [
                'source' => 'finance_incoming_transfer_panel',
                'deleted_by_role' =>
                    $user->isAdmin()
                        ? 'admin'
                        : 'accountant',
            ],
        );

        return back()->with(
            'success',
            'تم حذف الحوالة الواردة بنجاح.'
        );
    }

    public function proof(
        Request $request,
        IncomingBankTransfer $incomingBankTransfer
    ): StreamedResponse {
        $this->assertLocationAccess(
            $incomingBankTransfer,
            $request->user()
        );

        $path = ltrim(
            str_replace(
                '\\',
                '/',
                (string) $incomingBankTransfer
                    ->payment_proof
            ),
            '/'
        );

        abort_if(
            $path === ''
            || str_contains($path, '..'),
            404,
            'إثبات الحوالة غير موجود.'
        );

        /*
         * New financial proofs live on the private local disk. Keep a
         * read-only fallback for legacy files that were historically stored
         * under public/storage so existing records remain accessible.
         */
        $disk = Storage::disk('local');

        if (! $disk->exists($path)) {
            $legacyDisk =
                Storage::disk('public');

            abort_unless(
                $legacyDisk->exists($path),
                404,
                'ملف إثبات الحوالة غير موجود.'
            );

            $disk = $legacyDisk;
        }

        return $disk->response(
            $path,
            'incoming-transfer-proof-'
                . $incomingBankTransfer->id
                . '.'
                . pathinfo(
                    $path,
                    PATHINFO_EXTENSION
                ),
            [
                'Cache-Control' =>
                    'private, no-store, no-cache, must-revalidate',
                'X-Content-Type-Options' =>
                    'nosniff',
            ]
        );
    }

    private function resolveScope(
        Request $request
    ): array {
        $user = $request->user();

        $this->assertDashboardAccess($user);

        $canViewAll =
            $user->isAdmin()
            || $user->can('financial.global.view');

        $locationIds = $canViewAll
            ? Location::query()
                ->branches()
                ->active()
                ->pluck('id')
                ->map(fn ($id) => (int) $id)
            : collect([
                $user->primaryLocation()?->id,
            ])->filter()
                ->map(fn ($id) => (int) $id);

        abort_if(
            $locationIds->isEmpty(),
            403,
            'لا يوجد فرع متاح لهذا المستخدم.'
        );

        return [
            $canViewAll,
            $locationIds,
        ];
    }

    private function filteredQuery(
        Request $request,
        Collection $locationIds
    ): Builder {
        $query = IncomingBankTransfer::query()
            ->whereIn('location_id', $locationIds);

        if ($request->filled('location_id')) {
            $requestedLocationId =
                $request->integer('location_id');

            abort_unless(
                $locationIds->contains(
                    $requestedLocationId
                ),
                403,
                'لا يمكنك عرض حوالات فرع آخر.'
            );

            $query->where(
                'location_id',
                $requestedLocationId
            );
        }

        if ($request->filled('payment_method_id')) {
            $query->where(
                'payment_method_id',
                $request->integer(
                    'payment_method_id'
                )
            );
        }

        if (
            $request->filled(
                'location_payment_account_id'
            )
        ) {
            $query->where(
                'location_payment_account_id',
                $request->integer(
                    'location_payment_account_id'
                )
            );
        }

        if ($request->filled('status')) {
            $status =
                $request
                    ->string('status')
                    ->toString();

            if (
                IncomingTransferStatus::tryFrom(
                    $status
                )
            ) {
                $query->where(
                    'status',
                    $status
                );
            }
        }

        if ($request->filled('date_from')) {
            $query->where(
                'received_at',
                '>=',
                \App\Support\BusinessTime::dayBounds($request->date('date_from')->toDateString())[0]
            );
        }

        if ($request->filled('date_to')) {
            $query->where(
                'received_at',
                '<',
                \App\Support\BusinessTime::dayBounds($request->date('date_to')->toDateString())[1]
            );
        }

        $search = trim(
            $request->string('search')->toString()
        );

        if ($search !== '') {
            $like = '%' . $search . '%';

            $query->where(
                function ($searchQuery) use ($like): void {
                    $searchQuery
                        ->where(
                            'sender_name',
                            'like',
                            $like
                        )
                        ->orWhere(
                            'sender_phone',
                            'like',
                            $like
                        )
                        ->orWhere(
                            'sender_account_number',
                            'like',
                            $like
                        )
                        ->orWhere(
                            'reference_number',
                            'like',
                            $like
                        )
                        ->orWhereHas(
                            'locationPaymentAccount',
                            function ($accountQuery) use ($like): void {
                                $accountQuery
                                    ->where(
                                        'name',
                                        'like',
                                        $like
                                    )
                                    ->orWhere(
                                        'provider_name',
                                        'like',
                                        $like
                                    )
                                    ->orWhere(
                                        'account_holder_name',
                                        'like',
                                        $like
                                    )
                                    ->orWhere(
                                        'account_number',
                                        'like',
                                        $like
                                    )
                                    ->orWhere(
                                        'iban',
                                        'like',
                                        $like
                                    )
                                    ->orWhere(
                                        'phone_number',
                                        'like',
                                        $like
                                    );
                            }
                        );
                }
            );
        }

        return $query;
    }

    private function summaryFor(
        Builder $query
    ): object {
        return (clone $query)
            ->selectRaw(
                'COUNT(*) as transfers_count'
            )
            ->selectRaw(
                'COALESCE(SUM(amount), 0) as total_amount'
            )
            ->selectRaw(
                "SUM(CASE WHEN status = 'confirmed' THEN 1 ELSE 0 END) as confirmed_count"
            )
            ->selectRaw(
                "COALESCE(SUM(CASE WHEN status = 'confirmed' THEN amount ELSE 0 END), 0) as confirmed_total"
            )
            ->selectRaw(
                "SUM(CASE WHEN status = 'pending_verification' THEN 1 ELSE 0 END) as pending_count"
            )
            ->selectRaw(
                "COALESCE(SUM(CASE WHEN status = 'pending_verification' THEN amount ELSE 0 END), 0) as pending_total"
            )
            ->selectRaw(
                "SUM(CASE WHEN status = 'rejected' THEN 1 ELSE 0 END) as rejected_count"
            )
            ->selectRaw(
                "COALESCE(SUM(CASE WHEN status = 'rejected' THEN amount ELSE 0 END), 0) as rejected_total"
            )
            ->first();
    }

    private function paymentMethodsFor(
        Collection $locationIds,
        bool $canViewAll
    ): Collection {
        $methods = PaymentMethod::query()
            ->active()
            ->where('type', '!=', 'cash')
            ->with([
                'locationPaymentMethods' =>
                    fn ($assignment) =>
                        $assignment->where(
                            'is_active',
                            true
                        ),
            ])
            ->orderBy('sort_order')
            ->orderBy('name')
            ->get();

        if ($canViewAll) {
            return $methods;
        }

        $locationId =
            (int) $locationIds->first();

        return $methods
            ->filter(
                function (
                    PaymentMethod $method
                ) use ($locationId): bool {
                    $assignments =
                        $method
                            ->locationPaymentMethods;

                    return $assignments->isEmpty()
                        || $assignments->contains(
                            fn ($assignment): bool =>
                                (int) $assignment
                                    ->location_id
                                    === $locationId
                                && (bool) $assignment
                                    ->is_active
                        );
                }
            )
            ->values();
    }

    private function filterLabels(
        Request $request,
        Collection $locationIds,
        bool $canViewAll
    ): array {
        $branchLabel = 'كل الفروع';

        if (! $canViewAll) {
            $branchLabel =
                Location::query()
                    ->whereKey(
                        $locationIds->first()
                    )
                    ->value('name')
                ?? 'الفرع الحالي';
        } elseif (
            $request->filled('location_id')
        ) {
            $branchLabel =
                Location::query()
                    ->whereKey(
                        $request->integer(
                            'location_id'
                        )
                    )
                    ->value('name')
                ?? 'الفرع المحدد';
        }

        $methodLabel = 'كل طرق الدفع';

        if (
            $request->filled(
                'payment_method_id'
            )
        ) {
            $method = PaymentMethod::query()
                ->find(
                    $request->integer(
                        'payment_method_id'
                    )
                );

            $methodLabel =
                $method?->name_ar
                ?: ($method?->name
                    ?? 'طريقة الدفع المحددة');
        }

        $statusLabel = 'كل الحالات';

        if ($request->filled('status')) {
            $status =
                IncomingTransferStatus::tryFrom(
                    $request
                        ->string('status')
                        ->toString()
                );

            $statusLabel =
                $status?->label()
                ?? 'الحالة المحددة';
        }

        $accountLabel = null;

        if (
            $request->filled(
                'location_payment_account_id'
            )
        ) {
            $account = LocationPaymentAccount::query()
                ->whereIn('location_id', $locationIds)
                ->find(
                    $request->integer(
                        'location_payment_account_id'
                    )
                );

            $accountLabel = $account
                ? collect([
                    $account->name,
                    $account->provider_name,
                ])->filter()->implode(' — ')
                : 'حساب الاستلام المحدد';
        }

        return [
            'الفرع' => $branchLabel,
            'طريقة الدفع' => $methodLabel,
            'حساب الاستلام' => $accountLabel,
            'الحالة' => $statusLabel,
            'من تاريخ' =>
                $request->input('date_from'),
            'إلى تاريخ' =>
                $request->input('date_to'),
            'بحث' =>
                $request->input('search'),
        ];
    }

    private function assertDashboardAccess(
        User $user
    ): void {
        abort_unless(
            $user->isAdmin()
            || $user->canAny([
                'payments.record',
                'payments.verify',
                'financial.branch.view',
                'financial.global.view',
                'financial.collections.view',
            ]),
            403
        );
    }

    private function assertLocationAccess(
        IncomingBankTransfer $transfer,
        User $user
    ): void {
        abort_unless(
            $user->isAdmin()
            || $user->can(
                'financial.global.view'
            )
            || (
                (int) (
                    $user->primaryLocation()?->id
                    ?? 0
                )
                === (int) $transfer->location_id
            ),
            403,
            'لا يمكنك الوصول إلى حوالة تابعة لفرع آخر.'
        );
    }
}
