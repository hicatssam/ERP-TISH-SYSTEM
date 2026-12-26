<?php

namespace App\Services\Finance;

use App\Enums\FinancialPeriodStatus;
use App\Models\FinancialPeriod;
use App\Support\BusinessTime;
use Carbon\CarbonInterface;
use Illuminate\Database\UniqueConstraintViolationException;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;

class FinancialPeriodResolver
{
    /** A moment belongs to its day at the restaurant; a day is given as Y-m-d. */
    public function openForDate(CarbonInterface|string $date, bool $lock = false): FinancialPeriod
    {
        $dateValue = $date instanceof CarbonInterface
            ? BusinessTime::localDate($date)
            : substr($date, 0, 10);

        $query = FinancialPeriod::query()
            ->whereDate('start_date', '<=', $dateValue)
            ->whereDate('end_date', '>=', $dateValue)
            ->where('status', FinancialPeriodStatus::Open->value);

        if ($lock) {
            $query->lockForUpdate();
        }

        $period = $query->first() ?? $this->openCurrentMonth($dateValue);

        if (! $period) {
            throw ValidationException::withMessages([
                'financial_period' => 'لا توجد فترة مالية مفتوحة تغطي تاريخ العملية. افتح الفترة المالية المناسبة أولًا.',
            ]);
        }

        return $period;
    }

    /** Whether something of that day can still be booked. */
    public function isOpen(string $date): bool
    {
        try {
            return (bool) $this->openForDate($date);
        } catch (ValidationException) {
            return false;
        }
    }

    /**
     * The month we are in opens with its first movement, so that selling never waits for it.
     * Past and coming months are opened by hand, and a month that was closed stays closed.
     */
    public function openCurrentMonth(string $date): ?FinancialPeriod
    {
        $today = BusinessTime::now();
        if (substr($date, 0, 7) !== $today->format('Y-m')) {
            return null;
        }

        $start = $today->startOfMonth()->toDateString();
        $end = $today->endOfMonth()->toDateString();
        $month = ['year' => $today->year, 'month' => $today->month];
        if (FinancialPeriod::query()->where($month)->exists()
            || FinancialPeriod::query()->whereDate('start_date', '<=', $end)->whereDate('end_date', '>=', $start)->exists()) {
            return null;
        }

        try {
            return DB::transaction(fn (): FinancialPeriod => FinancialPeriod::query()->create($month + [
                'name' => $today->locale('ar')->translatedFormat('F Y'),
                'start_date' => $start,
                'end_date' => $end,
                'status' => FinancialPeriodStatus::Open->value,
                'opened_at' => now(),
                'opening_balance' => 0,
                'notes' => 'فُتحت تلقائيًا مع أول حركة مالية في الشهر.',
            ]));
        } catch (UniqueConstraintViolationException) {
            // Another sale opened it at the same moment. A locking read also sees what was saved after this one began.
            return FinancialPeriod::query()->where($month)
                ->where('status', FinancialPeriodStatus::Open->value)->sharedLock()->first();
        }
    }
}
