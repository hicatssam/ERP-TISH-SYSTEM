<?php

namespace App\Services\Finance;

use App\Models\DailyCashReconciliation;
use App\Models\Location;
use App\Models\PaymentMethod;
use Carbon\CarbonInterface;
use Illuminate\Validation\ValidationException;

/**
 * Serialize cash mutations with branch daily close.
 *
 * Call inside the same DB transaction that writes the payment or refund.
 */
class CashDayGuard
{
    public function forMethod(int $locationId, PaymentMethod $method, CarbonInterface|string|null $at = null): void
    {
        if ($method->type === 'cash') {
            $this->assertOpen($locationId, $at);
        }
    }

    public function assertOpen(int $locationId, CarbonInterface|string|null $at = null): void
    {
        // TISH-CASH-DAY-TIME-V2491
        $date = match (true) {
            $at instanceof CarbonInterface =>
                \App\Support\BusinessTime::localDate($at),

            $at === null || $at === '' =>
                \App\Support\BusinessTime::today(),

            is_string($at) && preg_match('/^\d{4}-\d{2}-\d{2}$/', $at) =>
                $at,

            default => \App\Support\BusinessTime::localDate(
                \Carbon\CarbonImmutable::parse($at, 'UTC')
            ),
        };

        // DailyCashReconciliationController::close locks this same row before
        // computing and saving the day's snapshot.
        Location::query()->whereKey($locationId)->lockForUpdate()->firstOrFail();

        $closed = DailyCashReconciliation::query()
            ->where('location_id', $locationId)
            ->whereDate('business_date', '>=', $date)
            ->latest('business_date')->first();
        if ($closed) {
            $today = \App\Support\BusinessTime::today();
            throw ValidationException::withMessages([
                'cash' => $date === $today && $closed->business_date->toDateString() === $today
                    ? 'صندوق اليوم مقفل، فالدفع النقدي متوقف حتى منتصف الليل. المدير يعيد فتحه من صفحة «مطابقة خزينة الفرع».'
                    : 'الصندوق لهذا اليوم أو يوم لاحق مقفل؛ لا يمكن ترحيل حركة نقدية تغيّر رصيدًا مقفلًا.',
            ]);
        }
    }
}
