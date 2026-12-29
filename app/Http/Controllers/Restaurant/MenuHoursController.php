<?php

namespace App\Http\Controllers\Restaurant;

use App\Http\Controllers\Controller;
use App\Services\Restaurant\RestaurantContextService;
use App\Support\MenuHours;
use Illuminate\Http\Request;

/** The restaurant's own hours; the form is on the meal times page. */
final class MenuHoursController extends Controller
{
    public function __invoke(Request $request, RestaurantContextService $context)
    {
        $location = $context->resolveLocation($request->user(), $request->integer('location_id') ?: null);
        $rules = ['hours_on' => ['nullable', 'boolean'], 'hours' => ['required', 'array']];
        foreach (array_keys(MenuHours::DAYS) as $day) {
            $rules["hours.$day.open"] = ['nullable', 'boolean'];
            $rules["hours.$day.start"] = $rules["hours.$day.end"] = ['required', 'date_format:H:i'];
        }
        $data = $request->validate($rules, ['hours.*.*.required' => 'اكتب وقت الفتح والإغلاق لكل يوم.', 'hours.*.*.date_format' => 'الوقت غير صحيح.']);
        $days = [];
        foreach (array_keys(MenuHours::DAYS) as $day) {
            $days[$day] = ['open' => (bool) ($data['hours'][$day]['open'] ?? false), 'start' => $data['hours'][$day]['start'], 'end' => $data['hours'][$day]['end']];
        }
        $on = (bool) ($data['hours_on'] ?? false);
        if ($on && ! collect($days)->contains('open', true)) {
            return back()->withInput()->withErrors(['hours' => 'اختر يوم دوام واحد على الأقل.']);
        }
        MenuHours::save((int) $location->id, ['on' => $on, 'days' => $days]);

        return redirect()->route('restaurant.menu.meal-schedules.index', ['location_id' => $location->id])
            ->with('success', $on ? 'تم الحفظ. يظهر للزبون الآن: '.(MenuHours::status((int) $location->id)['text'] ?? '') : 'تم الحفظ. ساعات الدوام غير ظاهرة للزبون.');
    }
}
