<?php

namespace App\Http\Controllers\Restaurant;

use App\Http\Controllers\Controller;
use App\Services\Restaurant\RestaurantContextService;
use App\Support\MenuSeason;
use Illuminate\Http\Request;
use Illuminate\Validation\Rule;

/** When the customer menu wears a holiday look. */
final class MenuSeasonController extends Controller
{
    public function __construct(private readonly RestaurantContextService $context)
    {
    }

    public function index(Request $request)
    {
        $location = $this->context->resolveLocation($request->user(), $request->integer('location_id') ?: null);

        return view('restaurant.menu.season', [
            'looks' => MenuSeason::LOOKS, 'seasons' => MenuSeason::all(), 'live' => MenuSeason::live(),
            'state' => MenuSeason::state(...), 'menu' => route('customer-menu.show', $location->code),
            'previewing' => (bool) (MenuSeason::current($request)['preview'] ?? false),
        ]);
    }

    public function update(Request $request)
    {
        $data = $request->validate([
            'look' => ['required', Rule::in(array_keys(MenuSeason::LOOKS))], 'on' => ['required', 'boolean'],
            'from' => ['required', 'date_format:Y-m-d'], 'to' => ['required', 'date_format:Y-m-d', 'after_or_equal:from'],
            'ar' => ['nullable', 'string', 'max:50'], 'en' => ['nullable', 'string', 'max:50'], 'falling' => ['nullable', 'boolean'], 'lights' => ['nullable', 'boolean'],
        ], ['to.after_or_equal' => 'يجب أن يكون آخر يوم بعد أول يوم.'], ['ar' => 'جملة الترحيب', 'en' => 'جملة الترحيب بالإنجليزي']);
        // A look left on by mistake would never bring the menu back.
        if (strtotime($data['to']) - strtotime($data['from']) > 60 * 86400) {
            return back()->withInput()->withErrors(['to' => 'المدة أطول من 60 يومًا. اختر آخر يوم أقرب.']);
        }
        $season = ['on' => (bool) $data['on'], 'falling' => (bool) ($data['falling'] ?? false), 'lights' => (bool) ($data['lights'] ?? false),
            // Left empty on purpose: the menu says nothing.
            'ar' => (string) ($data['ar'] ?? ''), 'en' => (string) ($data['en'] ?? '')] + $data;
        unset($season['look']);
        MenuSeason::save($data['look'], $season);
        $label = MenuSeason::LOOKS[$data['look']]['label'];

        return redirect()->route('restaurant.menu.season.index')->with('success', match (MenuSeason::state($season)) {
            'live' => 'تصميم '.$label.' ظاهر للزبائن الآن، ويعود التصميم الأصلي تلقائيًا بعد '.$data['to'].'.',
            'waiting' => 'تم الحفظ. تصميم '.$label.' يبدأ تلقائيًا يوم '.$data['from'].' وينتهي بعد '.$data['to'].'.',
            'over' => 'تم الحفظ، لكن التاريخ انتهى فلن يظهر التصميم. غيّر آخر يوم.',
            default => 'توقف تصميم '.$label.'، وعاد المنيو الأصلي.',
        });
    }

    public function original(Request $request)
    {
        MenuSeason::stopAll();
        MenuSeason::stopPreview($request);

        return redirect()->route('restaurant.menu.season.index')->with('success', 'عاد المنيو إلى التصميم الأصلي. التواريخ والجمل محفوظة إذا أردت تشغيل تصميم موسمي مرة أخرى.');
    }
}
