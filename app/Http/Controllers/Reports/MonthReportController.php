<?php

namespace App\Http\Controllers\Reports;

use App\Http\Controllers\Controller;
use App\Services\Finance\ProfitabilityService;
use App\Services\Reports\MonthReportService;
use App\Services\Restaurant\RestaurantContextService;
use App\Support\BusinessTime;
use Carbon\CarbonImmutable;
use Illuminate\Http\Request;
use Illuminate\View\View;

class MonthReportController extends Controller
{
    public function __construct(
        private readonly MonthReportService $months,
        private readonly RestaurantContextService $context,
        private readonly ProfitabilityService $profit,
    ) {
    }

    public function __invoke(Request $request): View
    {
        return view('reports.month', $this->data($request));
    }

    /** @return array<string, mixed> the same for the page and for its Excel, PDF and print */
    public function data(Request $request): array
    {
        $now = BusinessTime::now()->format('Y-m');
        $data = $request->validate([
            'month' => ['nullable', 'date_format:Y-m', 'before_or_equal:'.$now],
            'location_id' => ['nullable', 'integer'],
        ]);
        $user = $request->user();
        $location = $this->context->resolveLocation($user, isset($data['location_id']) ? (int) $data['location_id'] : null);
        $month = $data['month'] ?? $now;
        $withProfit = $user->isAdmin() || $user->canAny(['costing.view', 'accounting.reports.view', 'financial.reports.view']);
        $report = $this->months->forMonth($location->id, $month, $withProfit);
        if ($withProfit) {
            $report += ['missing' => MonthReportService::missing($report), 'estimate' => MonthReportService::estimate($report)];
            $report['profit']['books'] = $this->profit->booksFor($user, $report['profit']['books']);
        }
        $first = CarbonImmutable::parse("{$month}-01");

        return [
            'report' => $report, 'withProfit' => $withProfit, 'month' => $month, 'location' => $location,
            'title' => $first->locale('ar')->monthName.' '.$first->year,
            'locations' => $this->context->selectableLocations($user),
            'previous' => $first->subMonth()->format('Y-m'),
            'next' => $month < $now ? $first->addMonth()->format('Y-m') : null,
            'now' => $now,
        ];
    }
}
