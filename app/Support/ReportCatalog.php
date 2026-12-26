<?php

namespace App\Support;

use App\Models\Location;
use App\Models\User;
use App\Services\ModuleService;
use Illuminate\Support\Facades\Route;

class ReportCatalog
{
    private const FIRST = 'اليوم والشهر';

    private const BOOKS = 'للمحاسب';

    /**
     * Reports another one already tells. They still open from an old link or a schedule.
     *
     * @return array<int, string>
     */
    private function told(): array
    {
        $channels = $this->native()['channels'];

        return array_merge(
            ['collections'],                                                // the payments report, with the customer in it
            Route::has($channels['route']) && $this->allowed(auth()->user(), $channels) ? ['sales-channel-sales'] : [],
            Location::query()->active()->count() > 1 ? [] : ['branch-sales', 'stock-transfers'],
        );
    }

    public function native(): array
    {
        return [
            'day' => ['title' => 'ملخص اليوم', 'route' => 'reports.day', 'permission' => 'reports.view', 'group' => self::FIRST],
            'month' => ['title' => 'تقرير الشهر', 'route' => 'reports.month', 'permission' => 'reports.view', 'group' => self::FIRST],
            'tomorrow-preparation' => ['title' => 'خطة تجهيز الغد — جميع الفروع', 'route' => 'reports.tomorrow-preparation.index', 'permission' => 'reports.view', 'factory_only' => true, 'group' => 'المبيعات والمعارض'],
            'showroom-sweets' => ['title' => 'طلبات حلويات الفروع', 'route' => 'reports.showroom-sweets-requests.index', 'permission' => 'reports.view', 'group' => 'المبيعات والمعارض'],
            'showroom-cake' => ['title' => 'تقرير قسم الكيك اليومي', 'route' => 'showroom-cake-daily-reports.index', 'permission' => 'showroom_cake_daily_reports.view', 'group' => 'المبيعات والمعارض', 'record' => true],
            'takeaway' => ['title' => 'مبيعات Take Away اليومية', 'route' => 'restaurant.takeaway-report.index', 'permission' => 'restaurant_menu.view', 'group' => 'المبيعات والمعارض', 'module' => 'restaurant', 'extra_permission' => 'restaurant.view'],
            'channels' => ['title' => 'قنوات البيع والخصومات والعمولات', 'route' => 'sales-channels.report', 'permission' => 'sales_channels.reports', 'group' => 'المبيعات والمعارض'],
            'procurement' => ['title' => 'المشتريات والموردون وأعمار الديون', 'route' => 'procurement.reports.index', 'permission' => 'procurement.reports.view', 'group' => 'المشتريات'],
            'payroll' => ['title' => 'الرواتب ومراكز التكلفة', 'route' => 'payroll.reports.index', 'permission' => 'payroll.reports.view', 'group' => 'الموظفون'],
            'attendance' => ['title' => 'تقرير استثناءات الحضور', 'route' => 'hr.dashboard', 'permission' => 'hr.dashboard.view', 'group' => 'الموظفون'],
            'expenses' => ['title' => 'المصروفات وتأسيس المشروع', 'route' => 'costing.expenses.index', 'permission' => 'expenses.view', 'module' => 'costing', 'group' => 'المالية'],
            'ledger' => ['title' => 'سجل الترحيلات المالية', 'route' => 'accounting.ledger.index', 'permission' => 'financial.reports.view', 'group' => self::BOOKS],
            'statements' => ['title' => 'ميزان المراجعة وقائمة الدخل والمركز المالي', 'route' => 'accounting.books.statements', 'permission' => 'accounting.reports.view', 'group' => self::BOOKS],
            'expiry' => ['title' => 'دفعات المخزون وتواريخ الصلاحية', 'route' => 'inventory.expiry.index', 'permission' => 'inventory.view', 'group' => 'المخزون'],
        ];
    }

    public function allowed(User $user, array $meta): bool
    {
        if (ActivityModules::scoped()) {
            $code = $meta['module'] ?? ActivityModules::moduleFor($meta['route'] ?? '');
            if ($code && ! app(ModuleService::class)->isEnabled($code)) {
                return false;
            }
        }
        return ($user->isAdmin() || $user->canAny((array) $meta['permission']))
            && (! isset($meta['extra_permission']) || $user->isAdmin() || $user->can($meta['extra_permission']))
            && (! isset($meta['module']) || app(ModuleService::class)->isEnabled($meta['module']))
            && (! ($meta['factory_only'] ?? false) || $user->isAdmin() || $user->primaryLocation()?->isFactory());
    }

    public function groups(): array
    {
        $core = [
            'المبيعات والمعارض' => ['daily-sales' => 'المبيعات اليومية', 'monthly-sales' => 'المبيعات الشهرية', 'branch-sales' => 'أداء الفروع', 'product-sales' => 'مبيعات المنتجات', 'orders' => 'الطلبات', 'cake-orders' => 'طلبات الكيك الخاصة', 'cake-production' => 'إنتاج الكيك الموحد', 'payment-method-sales' => 'التحصيلات حسب طريقة الدفع', 'sales-channel-sales' => 'المبيعات حسب قناة البيع'],
            'المالية' => ['invoices' => 'الفواتير', 'payments' => 'الدفعات والتحصيلات', 'collections' => 'التحصيلات', 'outstanding' => 'الأرصدة المعلقة', 'cash-sessions' => 'جلسات الكاشير'],
            'المخزون' => ['inventory' => 'المخزون الحالي', 'stock-movements' => 'حركات المخزون', 'low-stock' => 'المخزون المنخفض', 'stock-transfers' => 'تحويلات المخزون'],
            'النظام' => ['activity-logs' => 'سجل النشاطات'],
        ];
        $groups = [self::FIRST => []];
        $told = $this->told();
        foreach ($core as $group => $reports) {
            foreach ($reports as $type => $title) {
                if (in_array($type, $told, true) || ! ActivityModules::reportAllowed($type)) continue;
                if (ActivityModules::scoped() && ($code = ActivityModules::reportModule($type))
                    && ! app(ModuleService::class)->isEnabled($code)) {
                    continue;
                }
                $groups[$group][] = ['type' => $type, 'title' => $title, 'url' => route('reports.show', $type), 'description' => 'عرض · Excel · PDF · طباعة'];
            }
        }
        foreach ($this->native() as $reportType => $meta) {
            if (! ActivityModules::reportAllowed($reportType)) continue;
            if (Route::has($meta['route']) && $this->allowed(auth()->user(), $meta)) {
                $groups[$meta['group']][] = ['title' => $meta['title'], 'url' => route($meta['route']), 'description' => 'تقرير تفصيلي'];
            }
        }
        foreach ([
            ['title' => 'تقرير المعرض اليومي والجرد', 'route' => 'showroom-daily-reports.index', 'permission' => 'showroom_daily_reports.view', 'group' => 'المبيعات والمعارض'],
            ['title' => 'الحوالات البنكية وحالات اعتمادها', 'route' => 'incoming-bank-transfers.index', 'permission' => ['payments.record', 'payments.verify', 'financial.branch.view', 'financial.global.view', 'financial.collections.view'], 'group' => 'المالية'],
        ] as $meta) {
            if (ActivityModules::reportAllowed($meta['route'] === 'showroom-daily-reports.index' ? 'showroom-daily' : 'payments')
                && Route::has($meta['route']) && $this->allowed(auth()->user(), $meta)) {
                $groups[$meta['group']][] = ['title' => $meta['title'], 'url' => route($meta['route']), 'description' => 'عرض · تصدير · طباعة'];
            }
        }
        $books = $groups[self::BOOKS] ?? [];
        unset($groups[self::BOOKS]);

        return array_filter($groups + [self::BOOKS => $books]);
    }
}
