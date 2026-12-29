<?php

namespace App\Support;

use App\Models\SystemSetting;
use Carbon\CarbonImmutable;
use Illuminate\Http\Request;

/**
 * A holiday look laid over the customer menu between two dates. The menu's own
 * colours, pictures and settings are never touched: outside the dates nothing
 * is printed on the page, so the original look is simply what is left.
 */
final class MenuSeason
{
    public const LOOKS = [
        'christmas' => ['label' => 'الكريسماس', 'about' => 'صورة السنة الجديدة في أول المنيو وقرية ثلجية في آخره على خلفية بيج، مع ثلج وأضواء على بطاقات الأصناف.',
            'ar' => 'ميلاد مجيد من عائلة تش', 'en' => 'Merry Christmas from TISH', 'from' => '12-15', 'to' => '01-07'],
        'new_year' => ['label' => 'رأس السنة', 'about' => 'صورة السنة الجديدة في أول المنيو، أعلام ونجوم ذهبية، قصاصات احتفال، وإطار أسود حول الأصناف، مع عدّ تنازلي للسنة الجديدة.',
            'ar' => 'سنة جديدة سعيدة من عائلة تش', 'en' => 'Happy New Year from TISH', 'from' => '12-27', 'to' => '01-03'],
    ];

    private const KEY = 'customer_menu_seasons';
    private const PREVIEW = 'customer_menu_season_preview';

    public static function now(): CarbonImmutable
    {
        return CarbonImmutable::now((string) SystemSetting::get('timezone', 'Asia/Gaza') ?: 'Asia/Gaza');
    }

    /** @return array<string, array{on: bool, from: string, to: string, falling: bool, lights: bool, ar: string, en: string}> */
    public static function all(): array
    {
        $saved = json_decode((string) SystemSetting::get(self::KEY, ''), true) ?: [];
        // The holidays cross the year: in January the season that is about to end began last year.
        $year = self::now()->month === 1 ? self::now()->year - 1 : self::now()->year;

        return collect(self::LOOKS)->map(fn (array $look, string $key): array => ($saved[$key] ?? []) + [
            'on' => false, 'from' => $year.'-'.$look['from'], 'to' => ($year + 1).'-'.$look['to'],
            // No greeting until the manager writes one; the look's own sentence is only an example in the form.
            'falling' => true, 'lights' => true, 'ar' => '', 'en' => '',
        ])->all();
    }

    public static function save(string $look, array $with): void
    {
        SystemSetting::set(self::KEY, json_encode([$look => $with] + self::all(), JSON_THROW_ON_ERROR | JSON_UNESCAPED_UNICODE));
    }

    /** Back to the menu's own look now. Dates and greetings stay, ready to be switched on again. */
    public static function stopAll(): void
    {
        SystemSetting::set(self::KEY, json_encode(
            array_map(fn (array $season): array => ['on' => false] + $season, self::all()), JSON_THROW_ON_ERROR | JSON_UNESCAPED_UNICODE
        ));
    }

    public static function stopPreview(Request $request): void
    {
        $request->session()->forget(self::PREVIEW);
    }

    /** waiting | live | over | off */
    public static function state(array $season): string
    {
        $today = self::now()->toDateString();

        return match (true) {
            ! $season['on'] => 'off',
            $today < $season['from'] => 'waiting',
            $today > $season['to'] => 'over',
            default => 'live',
        };
    }

    /** The look customers see today. When two overlap, the one that began last. */
    public static function live(): ?string
    {
        return collect(self::all())->filter(fn (array $season): bool => self::state($season) === 'live')
            ->sortBy('from')->keys()->last();
    }

    /** What this page shows: today's look, or the one a manager is trying on their own screen. */
    public static function current(Request $request): ?array
    {
        $trying = null;
        if ($request->hasSession() && $request->user()?->can('restaurant_menu.manage')) {
            if ($request->query->has('season')) {
                $asked = $request->query('season');
                is_string($asked) && isset(self::LOOKS[$asked])
                    ? $request->session()->put(self::PREVIEW, $asked) : $request->session()->forget(self::PREVIEW);
            }
            $trying = $request->session()->get(self::PREVIEW);
            $trying = isset(self::LOOKS[$trying]) ? $trying : null;
        }
        $look = $trying ?? self::live();
        if ($look === null) return null;
        $season = self::all()[$look];
        $ends = CarbonImmutable::parse($season['to'], self::now()->timezone);
        $year = $ends->month === 1 ? $ends->year : $ends->year + 1;

        return [
            'look' => $look, 'falling' => (bool) $season['falling'], 'lights' => (bool) $season['lights'], 'preview' => $trying !== null,
            'message' => CustomerMenuLanguage::isEnglish() ? $season['en'] : $season['ar'],
            // Midnight of the new year this season leads to.
            'year' => $year,
            // A picture drawn for that year. Another year goes back to the look's own scene.
            'art' => is_file(public_path($art = 'assets/tish-paper/season/year-'.$year).'-720.webp') ? $art : null,
            'midnight' => CarbonImmutable::create($year, 1, 1, 0, 0, 0, self::now()->timezone)->getTimestamp(),
        ];
    }
}
