<?php

namespace App\Http\Controllers\Restaurant;

use App\Http\Controllers\Controller;
use App\Models\RestaurantMenuItem;
use App\Models\SystemSetting;
use App\Services\Restaurant\RestaurantContextService;
use Illuminate\Http\Request;
use Illuminate\Validation\Rule;

/** The «جديد المنيو» row of the customer menu: hide it, or end it for one item or for all. */
final class MenuNewItemsController extends Controller
{
    private const SHOWN = 'customer_menu_show_new';

    public static function shown(): bool
    {
        return (bool) SystemSetting::get(self::SHOWN, '1');
    }

    public function __invoke(Request $request, RestaurantContextService $context)
    {
        $location = $context->resolveLocation($request->user(), $request->integer('location_id') ?: null);
        $data = $request->validate([
            'do' => ['required', Rule::in(['show', 'hide', 'end', 'end_all'])],
            'item' => ['required_if:do,end', 'integer'],
        ]);

        if (in_array($data['do'], ['show', 'hide'], true)) {
            SystemSetting::set(self::SHOWN, $data['do'] === 'show' ? '1' : '0');
        } else {
            $items = RestaurantMenuItem::query()->where('location_id', $location->id)->where('new_until', '>', now());
            if ($data['do'] === 'end') {
                abort_unless((clone $items)->whereKey($data['item'])->exists(), 404);
                $items->whereKey($data['item']);
            }
            $items->update(['new_until' => null]);
        }

        return redirect()->to(route('restaurant.menu.index', ['location_id' => $location->id]).'#rmNew')->with('success', match ($data['do']) {
            'show' => 'عاد قسم «جديد المنيو» للظهور للزبائن.',
            'hide' => 'توقف عرض قسم «جديد المنيو» للزبائن. الأصناف نفسها باقية في المنيو.',
            'end' => 'لم يعد الصنف مميزًا بعلامة «جديد»، وهو باقٍ في المنيو.',
            'end_all' => 'لا توجد الآن أصناف بعلامة «جديد». الأصناف باقية في المنيو.',
        });
    }
}
