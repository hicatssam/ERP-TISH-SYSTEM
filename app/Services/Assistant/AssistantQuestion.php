<?php

namespace App\Services\Assistant;

/**
 * Understands the everyday questions of the restaurant by their words, here on the server.
 * It needs no key and no outside service, so the assistant also works without one.
 */
class AssistantQuestion
{
    /** Topics this class reads better than the model, which never sees the names of dishes and materials. */
    private const OWN = ['summary', 'profit', 'top_items', 'expenses', 'given', 'shopping', 'stock_item', 'dish_cost', 'feedback'];

    /** In order: the first that fits is the answer. The words are written as normalize() leaves them. */
    private const TOPICS = [
        'feedback' => '/راي الزباين|راي الزبائن|راي العملاء|اراء|تقييم|شكاو|شكوي/u',
        'dish_cost' => '/تكلف|(?:^| )(?:ب)?كلف|بلا وصف|بدون وصف|ناقص\S* وصف|وصفات ناقص/u',
        'transfers' => '/حوال/u',
        'invoices' => '/فاتور|فواتير/u',
        'attendance' => '/حضور|(?:^| )(?:ال)?دوام|تاخرو|متاخرين|غياب|غايب/u',
        'given' => '/خصم|خصوم|ضياف|هدر|تالف|تلف|ملغ|الغاء/u',
        'expenses' => '/مصروف|مصاريف|محروقات/u',
        'profit' => '/ربح|ارباح|خسار|خسران|كسبنا/u',
        'low_stock' => '/نواقص|(?:قرب|قارب|اوشك|علي وشك)\S* .*(?:تخلص|ينفد|تنفد|نفاد|انتهاء)|نفاد|الحد الادني/u',
        'shopping' => '/اشتري|نشتري|شراء|شراو|لازمنا/u',
        'summary' => '/(?:اكثر|اقوي|افضل|احسن|اضعف) (?:يوم|ساع)|ساع\S* الذرو|ملخص|خلاص|كيف كان|كيف الشغل|كيف العمل|كيف وضع/u',
        'top_items' => '/(?:اكثر|اقل|افضل|احسن|اعلي|اضعف) .*(?:صنف|اصناف|منتج|وجب|مبيع|مبيعا|طلبا|بنبيع|ينباع)|(?:الاصناف|الوجبات) (?:ال)?(?:اكثر|اقل)/u',
        'sales_compare' => '/مبيع|بعنا|(?:^| )(?:ال)?دخل(?: |$)|ايراد/u',
        'orders' => '/طلبات|طلبيات|طلبيه|كم طلب|عدد الطلب/u',
        'payments' => '/دفعات|تحصيل|مقبوض|قبضنا|المدفوعات/u',
        'priorities' => '/مشاكل|مشكل|تدخل|اولوي|تنبيهات/u',
        'reports' => '/تقرير|تقارير/u',
    ];

    /** Said around the name of a material or a dish, and never part of it. */
    private const AROUND = ['كم', 'قديش', 'ما', 'شو', 'هل', 'في', 'من', 'عن', 'علي', 'الي', 'لي', 'باقي', 'بقي', 'متبقي', 'المتبقي', 'ضايل', 'عندي', 'عنا', 'عندنا',
        'لدينا', 'لدي', 'موجود', 'الموجود', 'متوفر', 'المتوفر', 'يوجد', 'المخزون', 'مخزون', 'رصيد', 'كميه', 'الكميه', 'الان', 'هلا', 'هلق', 'اليوم', 'تكلفه', 'التكلفه',
        'تكلف', 'يكلف', 'بيكلف', 'بتكلف', 'بكلف', 'كلفه', 'سعر', 'ربح', 'وصفه', 'الوصفه', 'صنف', 'الصنف', 'ماده', 'وجبه', 'واحد', 'واحده', 'حساب', 'احسب', 'اعرض', 'كيلو', 'حبه', 'علينا', 'و', 'هو', 'هي', 'لو', 'سمحت', 'طيب', 'يا'];

    /** @return array{intent:string, period:string, focus:string, hour:null, subject:?string, own:bool}|null */
    public function plan(string $question, ?array $previous = null): ?array
    {
        $text = self::normalize($question);
        // It reads only. An order to do something is told so, and never taken for a question.
        if (preg_match('/^(?:لو سمحت )?(?:اضف|ضيف|احذف|شيل|الغي|الغ|عدل|غير|ادفع|اكد|اعتمد|اطبع|ارسل|ابعت|سجل (?:لي )?(?:مصروف|طلب|دفع|بيع|خصم))(?: |$)/u', $text)) {
            return $this->made('unknown', 'none', null, true);
        }

        $period = self::period($text);
        foreach (self::TOPICS as $intent => $words) {
            if (preg_match($words, $text)) {
                if ($intent === 'reports' && in_array($period, ['yesterday', 'month', 'last_month'], true)) {
                    $intent = 'summary';
                }
                // Of the older topics, the model may still read a finer meaning.
                $own = in_array($intent, self::OWN, true)
                    || ($intent === 'sales_compare' && in_array($period, ['yesterday', 'week', 'month', 'last_month'], true) && ! preg_match('/(?:^| )اليوم(?: |$)/u', $text));

                return $this->made($intent, $period, $intent === 'dish_cost' ? implode(' ', self::names($text)) : null, $own);
            }
        }
        // «وأمس؟» after a question about sales asks for the sales of yesterday.
        if ($period !== 'none' && self::names($text) === [] && in_array($previous['intent'] ?? null, AssistantPlanner::INTENTS, true)) {
            return $this->made($previous['intent'], $period, $previous['subject'] ?? null, true);
        }
        if (preg_match('/باقي|بقي|متبقي|ضايل|عندي|عنا |عندنا|لدينا|موجود|متوفر|مخزون|رصيد/u', $text)
            && ! preg_match('/طلب|موظف|زبون|زباين|زبائن|عميل|عملاء|دين|ديون|دفع/u', $text) && ($names = self::names($text)) !== []) {
            return $this->made('stock_item', 'none', implode(' ', $names), true);
        }

        return null;
    }

    /** One spelling for each word: no marks, one alef, and the letters people swap. */
    public static function normalize(string $text): string
    {
        $text = preg_replace('/[\x{0640}\x{064B}-\x{065F}\x{0670}]/u', '', mb_strtolower($text, 'UTF-8')) ?? $text;
        $text = strtr($text, ['أ' => 'ا', 'إ' => 'ا', 'آ' => 'ا', 'ى' => 'ي', 'ة' => 'ه', 'ؤ' => 'و']);

        return trim(preg_replace('/[^\p{L}\p{N}]+/u', ' ', $text) ?? $text);
    }

    /**
     * The rows whose name holds every word asked for or, when none does, the most of them.
     *
     * @param iterable<int|string, string> $names @return list<int|string> their keys
     */
    public static function matching(string $subject, iterable $names): array
    {
        $asked = self::words($subject);
        $scores = [];
        foreach ($names as $key => $name) {
            $has = self::words($name);
            $scores[$key] = count(array_filter($asked, fn (string $word): bool => (bool) array_filter($has, fn (string $part): bool => self::same($word, $part))));
        }
        $best = $scores === [] ? 0 : max($scores);

        // Half the words at least, so «صوص الثوم» never answers for every sauce there is.
        return $best === 0 || $best * 2 < count($asked) ? [] : array_keys($scores, $best, true);
    }

    private static function same(string $asked, string $name): bool
    {
        return $asked === $name || (mb_strlen($asked) >= 4 && mb_strlen($name) >= 4 && (str_starts_with($name, $asked) || str_starts_with($asked, $name)));
    }

    /** @return list<string> */
    private static function words(string $text): array
    {
        return array_values(array_filter(array_map(fn (string $word): string => mb_strlen($word) > 4 ? (preg_replace('/^(?:وال|بال|ال|لل)/u', '', $word) ?? $word) : $word,
            explode(' ', self::normalize($text)))));
    }

    /** @return list<string> what is left of the question once its common words and its time are taken off */
    private static function names(string $text): array
    {
        $text = preg_replace('/(?:^| )و?(?:ال)?(?:هذا |هاد |هدا )?(?:امس|امبارح|مبارح|اسبوع|شهر|يوم)(?: (?:هذا|هاد|هدا|الماضي|السابق|الفايت|الفائت|اللي فات))?(?= |$)/u', ' ', $text) ?? $text;

        return array_values(array_diff(array_filter(explode(' ', $text)), self::AROUND, ['ماذا', 'وماذا', 'والشهر', 'والاسبوع', 'بالنسبه', 'هذا', 'هدا', 'هاد']));
    }

    private static function period(string $text): string
    {
        return match (true) {
            (bool) preg_match('/شهر\S* (?:الماضي|السابق|الفايت|الفائت|اللي فات)/u', $text) => 'last_month',
            (bool) preg_match('/(?:^| )(?:و|ب|لل|ل)?(?:ال)?شهر(?: |$)|شهري/u', $text) => 'month',
            (bool) preg_match('/(?:^| )و?(?:ل|ب)?(?:امس|امبارح|مبارح)(?: |$)|الامس/u', $text) => 'yesterday',
            (bool) preg_match('/(?:^| )(?:و|ب|لل|ل)?(?:ال)?اسبوع(?: |$)/u', $text) => 'week',
            (bool) preg_match('/(?:^| )و?(?:اليوم|النهارده)(?: |$)/u', $text) => 'today',
            default => 'none',
        };
    }

    private function made(string $intent, string $period, ?string $subject, bool $own): array
    {
        return ['intent' => $intent, 'period' => $period, 'focus' => 'summary', 'hour' => null, 'subject' => $subject ?: null, 'own' => $own];
    }
}
