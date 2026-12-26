<?php

namespace App\Http\Controllers\Reports;

use App\Http\Controllers\Controller;
use App\Notifications\DaySummaryNotification;
use App\Services\Reports\DaySummaryService;
use App\Services\Restaurant\RestaurantContextService;
use App\Support\BusinessTime;
use Carbon\CarbonImmutable;
use Illuminate\Http\Request;
use Illuminate\View\View;

class DaySummaryController extends Controller
{
    public function __invoke(Request $request, DaySummaryService $days, RestaurantContextService $context): View
    {
        $today = BusinessTime::today();
        $data = $request->validate([
            'date' => ['nullable', 'date_format:Y-m-d', 'before_or_equal:'.$today],
            'location_id' => ['nullable', 'integer'],
        ]);
        $user = $request->user();
        $location = $context->resolveLocation($user, isset($data['location_id']) ? (int) $data['location_id'] : null);
        $date = $data['date'] ?? $today;
        // Once a day has been read, neither it nor an older one waits in the notices.
        $user->unreadNotifications()->where('type', DaySummaryNotification::class)->where('data->date', '<=', $date)
            ->update(['read_at' => now()]);

        return view('reports.day', [
            'day' => $days->forDay($location->id, $date),
            // The materials asked for in the daily count change with their use, so an old day has no fair total.
            'recent' => $date >= CarbonImmutable::parse($today)->subDay()->toDateString(),
            'toBuy' => $date === $today ? $days->toBuy($location->id) : null,
            'date' => $date,
            'today' => $today,
            'location' => $location,
            'locations' => $context->selectableLocations($user),
            'previous' => CarbonImmutable::parse($date)->subDay()->toDateString(),
            'next' => $date < $today ? CarbonImmutable::parse($date)->addDay()->toDateString() : null,
        ]);
    }
}
