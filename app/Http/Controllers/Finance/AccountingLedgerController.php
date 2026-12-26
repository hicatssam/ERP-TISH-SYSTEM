<?php

namespace App\Http\Controllers\Finance;

use App\Enums\LedgerEntryType;
use App\Http\Controllers\Controller;
use App\Models\Location;
use App\Models\SalesLedgerEntry;
use App\Services\Finance\AccountingPdfService;
use Carbon\CarbonImmutable;
use App\Services\Inventory\BranchRawMaterialReportService;
use App\Support\BusinessTime;
use Illuminate\Http\Request;
use Illuminate\Validation\Rule;
use Illuminate\View\View;
use Symfony\Component\HttpFoundation\StreamedResponse;

class AccountingLedgerController extends Controller
{
    public function index(Request $request): View
    {
        return view('finance.accounting.ledger', $this->reportData($request, true));
    }

    public function pdf(
        Request $request,
        AccountingPdfService $pdf
    ): StreamedResponse {
        $payload = $this->reportData($request, false);

        return $pdf->download(
            'finance.accounting.ledger-pdf',
            $payload,
            'accounting-ledger-' . $payload['from'] . '-' . $payload['to'] . '.pdf',
            'سجل الترحيلات المالية',
            'portrait'
        );
    }

    public function reportData(Request $request, bool $paginate = true, ?int $cap = 5000): array
    {
        $filters = $request->validate([
            'date_from' => ['nullable', 'date_format:Y-m-d'],
            'date_to' => ['nullable', 'date_format:Y-m-d', 'after_or_equal:date_from'],
            'location_id' => ['nullable', 'integer', 'exists:locations,id'],
            'entry_type' => ['nullable', Rule::in(array_map(
                fn (LedgerEntryType $type) => $type->value,
                LedgerEntryType::cases()
            ))],
        ]);

        $user = $request->user();
        $canViewAll = $user->isAdmin() || $user->can('financial.global.view');
        $locationId = isset($filters['location_id']) ? (int) $filters['location_id'] : null;

        if (! $canViewAll) {
            $primaryId = $user->primaryLocation()?->id;
            abort_unless($primaryId && (! $locationId || $locationId === $primaryId), 403);
            $locationId = $primaryId;
        }

        $from = $filters['date_from'] ?? BusinessTime::now()->startOfMonth()->toDateString();
        $to = $filters['date_to'] ?? BusinessTime::today();
        $endExclusive = CarbonImmutable::parse($to)->addDay()->toDateString();
        $locationIds = $locationId ? collect([$locationId]) : Location::query()->pluck('id');

        $query = SalesLedgerEntry::query()
            ->whereIn('location_id', $locationIds)
            ->where('entry_date', '>=', $from)
            ->where('entry_date', '<', $endExclusive)
            ->when($filters['entry_type'] ?? null, fn ($q, $type) => $q->where('entry_type', $type));

        $employeeTypes = [
            LedgerEntryType::EmployeePurchase->value,
            LedgerEntryType::EmployeeCollection->value,
        ];

        if (! $user->can('accounting.employee_accounts.view')) {
            $query->whereNotIn('entry_type', $employeeTypes);
        }

        $summary = (clone $query)
            ->select('entry_type', 'currency_code')
            ->selectRaw('COUNT(*) AS entries_count, SUM(amount) AS amount_total')
            ->groupBy('entry_type', 'currency_code')
            ->orderBy('entry_type')
            ->get();

        $types = $user->can('accounting.employee_accounts.view')
            ? LedgerEntryType::cases()
            : array_values(array_filter(
                LedgerEntryType::cases(),
                fn (LedgerEntryType $type) => ! in_array($type->value, $employeeTypes, true)
            ));

        $baseEntries = $query
            ->with(['location', 'period', 'createdBy'])
            ->orderByDesc('entry_date')
            ->orderByDesc('id');

        $total = (clone $query)->count();
        $truncated = ! $paginate && $cap !== null && $total > $cap;

        $entries = $paginate
            ? $baseEntries->paginate(30)->withQueryString()
            : ($cap === null ? $baseEntries->get() : $baseEntries->limit($cap)->get());

        return [
            'rawStockSummary' => app(BranchRawMaterialReportService::class)->forPeriod($locationIds->all(), $from, $to),
            'entries' => $entries,
            'summary' => $summary,
            'types' => $types,
            'locations' => $canViewAll ? Location::query()->orderBy('name')->get() : collect(),
            'locationId' => $locationId,
            'entryType' => $filters['entry_type'] ?? null,
            'from' => $from,
            'to' => $to,
            'total' => $total,
            'cap' => $cap,
            'truncated' => $truncated,
        ];
    }
}
