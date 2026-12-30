<?php

namespace App\Support;

class PermissionUi
{
    public static function roleLabels(): array
    {
        return [
            'Admin' => 'مدير النظام',
            'super-admin' => 'مدير النظام الأعلى',
            'General Manager' => 'المدير العام',
            'Branch Manager' => 'مدير الفرع',
            'Branch Employee' => 'موظف فرع',
            'Cashier' => 'كاشير',
            'Factory Manager' => 'مدير المصنع',
            'Cake Department Manager' => 'مدير قسم الكيك',
            'Production Employee caek' => 'موظف إنتاج الكيك',
            'Production Employee' => 'موظف إنتاج',
            'Cake Designer' => 'مصمم كيك',
            'Quality Control' => 'مراقب جودة',
            'Dispatcher' => 'موظف توصيل',
            'Delivery Driver' => 'سائق توصيل',
            'Inventory Manager' => 'مدير المخزون',
            'Accountant' => 'محاسب',
            'Waiter' => 'نادل / مقدم خدمة',
            'Kitchen Staff' => 'موظف مطبخ',
        ];
    }

    public static function groupLabels(): array
    {
        return [
            'attendance' => 'الحضور والانصراف والبصمة',
            'payroll' => 'الرواتب والأجور',
            'employee_ledger' => 'كشف حساب الموظف',
            'expenses' => 'المصروفات',
            'expense_categories' => 'تصنيفات المصروفات',
            'showroom_daily_reports' => 'تقرير المعرض اليومي',
            'showroom_cake_daily_reports' => 'تقرير كيك المعرض اليومي',
            'restaurant_menu' => 'قائمة المطعم',
            'stock_receiving_invoices' => 'فواتير استلام المخزون',
            'categories' => 'تصنيفات المنتجات',
            'supplier_returns' => 'مرتجعات الموردين',
            'dashboard' => 'لوحة التحكم',
            'orders' => 'طلبات البيع',
            'cake_orders' => 'طلبات الكيك الخاصة',
            'showroom_cake_requests' => 'طلبات كيك الفروع',
            'showroom_sweets_requests' => 'طلبات حلويات الفروع',
            'customer_display' => 'شاشة طلبات العملاء',
            'customers' => 'العملاء',

            // Sprint 08
            'crm' => 'إدارة علاقات العملاء CRM',
            'loyalty' => 'برنامج الولاء',
            'delivery' => 'التوصيل',

            'employees' => 'الموظفون',
            'hr' => 'الموارد البشرية',
            'users' => 'المستخدمون',
            'roles' => 'الأدوار والصلاحيات',
            'products' => 'المنتجات',
            'inventory' => 'المخزون',
            'stock_requests' => 'طلبات المخزون',
            'stock_transfers' => 'تحويلات المخزون',
            'branch_shipments' => 'توزيع ونقلات طلبات الفروع',
            'invoices' => 'الفواتير',
            'payments' => 'المدفوعات',
            'cash_sessions' => 'جلسات الكاش',
            'financial' => 'الإدارة المالية',
            'accounting' => 'المحاسبة وحسابات الموظفين',
            'payment_methods' => 'طرق الدفع',
            'reports' => 'التقارير',
            'locations' => 'الفروع والمصنع',
            'notifications' => 'الإشعارات',
            'settings' => 'إعدادات النظام',
            'system_currencies' => 'عملات النظام',
            'costing' => 'الربحية والتكلفة',
            'receiving_invoices' => 'فواتير الاستلام',
            'suppliers' => 'الموردون',
            'purchase_orders' => 'أوامر الشراء',
            'goods_receipts' => 'استلام المشتريات',
            'supplier_invoices' => 'فواتير الموردين',
            'supplier_payments' => 'دفعات الموردين',
            'purchase_returns' => 'مرتجعات المشتريات',
            'procurement' => 'المشتريات',
            'sales_channels' => 'قنوات البيع',
            'chat' => 'المحادثات الداخلية',
            'restaurant' => 'تشغيل الطلبات',
            'restaurant_pos' => 'نقطة البيع',
            'restaurant_tables' => 'الصالة والطاولات',
            'kitchen' => 'المطبخ',
            'kds' => 'شاشة المطبخ KDS',
            'recipes' => 'الوصفات وبنية المنتج',
            'production' => 'الإنتاج',
            'quality_control' => 'مراقبة جودة الإنتاج',
        ];
    }

    public static function permissionLabels(): array
    {
        return [
        // TISH-POS-PERMISSION-REGISTRY-V29127291
            'restaurant_pos.orders.recent' => 'عرض آخر طلبات الكاشير',
            'restaurant_pos.orders.details' => 'عرض تفاصيل طلب الكاشير',
            'restaurant_pos.orders.notes.create' => 'إضافة وعرض ملاحظات الطلبات المكتملة',
            'restaurant_pos.drafts.save_local' => 'حفظ مسودة محلية',
            'restaurant_pos.drafts.restore_local' => 'استرجاع مسودة محلية',
            'restaurant_pos.drafts.delete_local' => 'حذف مسودة محلية',
            'restaurant_pos.cart.remove_items' => 'حذف أصناف من السلة',
            'restaurant_pos.cart.clear' => 'تفريغ سلة الطلب',
            'restaurant_pos.discount.approve' => 'اعتماد الخصم (بدون حد)',
            'restaurant_pos.payments.proofs.view' => 'عرض إشعارات التحويل',
            'restaurant_pos.customer_screen.view' => 'تشغيل شاشة الزبون',
            'restaurant_pos.customer_screen.settings' => 'إعدادات شاشة الزبون',
            'restaurant_pos.customer_screen.media' => 'إدارة محتوى شاشة الزبون',

            'attendance.approve' => 'اعتماد أو رفض تصحيح الحضور والانصراف',
            'attendance.devices.manage' => 'إدارة أجهزة البصمة وربطها بالموظفين',
            'attendance.devices.view' => 'عرض أجهزة البصمة وسجلاتها',
            'attendance.leaves.approve' => 'اعتماد أو رفض الإجازات',
            'attendance.leaves.manage' => 'إدارة طلبات الإجازة والأرصدة',
            'attendance.leaves.view' => 'عرض الإجازات',
            'attendance.manage' => 'إدارة سجلات الحضور والانصراف',
            'attendance.shifts.manage' => 'إدارة الورديات وجداول الدوام',
            'attendance.view' => 'عرض سجلات الحضور والانصراف',
            'cake_orders.cancel' => 'إلغاء طلب كيك خاص',
            'cake_orders.complete' => 'إكمال طلب كيك خاص',
            'cake_orders.view_all' => 'عرض طلبات الكيك الخاص لجميع الفروع',
            'customer_display.view' => 'عرض شاشة طلبات العملاء',
            'employee_ledger.view' => 'عرض كشف الحساب المالي للموظف',
            'expense_categories.manage' => 'إدارة تصنيفات المصروفات',
            'expenses.approve' => 'اعتماد أو رفض المصروفات',
            'expenses.approve_own' => 'اعتماد المصروفات الخاصة بصاحب الصلاحية',
            'expenses.create' => 'إنشاء مصروف',
            'expenses.post' => 'ترحيل المصروفات للحسابات',
            'expenses.submit' => 'إرسال المصروف للاعتماد',
            'expenses.update' => 'تعديل بيانات المصروف',
            'expenses.view' => 'عرض المصروفات',
            'expenses.view_all_locations' => 'عرض مصروفات جميع الفروع',
            'expenses.void' => 'إلغاء قيد مصروف معتمد',
            'financial.cash.close' => 'إقفال الصندوق المالي',
            'financial.cash.movements.manage' => 'إدارة حركات الصندوق المالية',
            'financial.cash.view' => 'عرض لوحة الصندوق المالي',
            'inventory.expiry-alerts.receive' => 'استلام أصناف منتهية أو قريبة الانتهاء',
            'inventory.expiry-alerts.receive_all' => 'استلام أصناف الانتهاء لجميع الفروع',
            'inventory.expiry-alerts.run' => 'تشغيل تحديث تنبيهات انتهاء الصلاحية',
            'inventory.expiry-alerts.settings' => 'تعديل إعدادات تنبيهات انتهاء الصلاحية',
            'inventory.expiry-alerts.view' => 'عرض تنبيهات انتهاء صلاحية المخزون',
            'kitchen.manage' => 'إدارة إعدادات تشغيل المطبخ',
            'kitchen.tickets.update' => 'تحديث تذاكر المطبخ',
            'orders.complete' => 'إكمال طلب بيع',
            'orders.delete' => 'حذف طلب بيع',
            'orders.update' => 'تعديل طلب بيع',
            'payroll.adjustments.manage' => 'إدارة خصومات وإضافات الرواتب',
            'payroll.advances.manage' => 'إدارة السلف المالية للموظفين',
            'payroll.approve' => 'اعتماد كشوف الرواتب',
            'payroll.attendance.sync' => 'مزامنة سجلات الحضور مع الرواتب',
            'payroll.documents.print' => 'طباعة مستندات وكشوف الرواتب',
            'payroll.manage' => 'إدارة بيانات الرواتب',
            'payroll.pay' => 'صرف الرواتب',
            'payroll.payments.verify' => 'التحقق من دفعات الرواتب',
            'payroll.payments.void' => 'إلغاء دفعة راتب موثقة',
            'payroll.reports.view' => 'عرض تقارير الرواتب',
            'payroll.view' => 'عرض كشوف الرواتب',
            'quality_control.inspect' => 'فحص جودة دفعات الإنتاج',
            'restaurant.pos.create_order' => 'إنشاء طلب من نقطة البيع',
            'restaurant.pos.view' => 'عرض صفحة نقطة البيع',
            'restaurant.tables.manage' => 'إدارة طاولات المطعم',
            'restaurant.tables.view' => 'عرض طاولات المطعم',
            'restaurant_menu.manage' => 'إدارة قائمة المطعم',
            'restaurant_menu.view' => 'عرض قائمة المطعم',
            'showroom_cake_daily_reports.export' => 'تصدير التقرير اليومي لكيك المعرض',
            'showroom_cake_daily_reports.manage_branch' => 'إنشاء وإدارة تقرير كيك المعرض للفرع',
            'showroom_cake_daily_reports.review' => 'مراجعة تقرير كيك المعرض اليومي',
            'showroom_cake_daily_reports.view' => 'عرض تقرير كيك المعرض اليومي',
            'showroom_daily_reports.export' => 'تصدير التقرير اليومي للمعرض',
            'showroom_daily_reports.manage_branch' => 'إنشاء وإدارة التقرير اليومي للمعرض للفرع',
            'showroom_daily_reports.review' => 'مراجعة التقرير اليومي للمعرض',
            'showroom_daily_reports.view' => 'عرض التقرير اليومي للمعرض',
            'production.complete' => 'إنهاء دفعة الإنتاج',
            'accounting.employee_accounts.view' => 'عرض مشتريات الموظفين وأقساطهم',
            'accounting.employee_accounts.create' => 'صرف منتجات على حساب الموظف',
            'accounting.employee_accounts.receive' => 'تسجيل سداد مشتريات الموظف',
            'accounting.employee_accounts.verify' => 'اعتماد أو رفض دفعات الموظفين المعلقة',
            'accounting.books.view' => 'عرض سندات المحاسبة والقيود ودليل الحسابات',
            'accounting.accounts.manage' => 'إضافة حسابات إلى دليل الحسابات',
            'accounting.vouchers.create' => 'إنشاء سند قبض أو صرف مسودة',
            'accounting.vouchers.post' => 'اعتماد وترحيل سندات القبض والصرف',
            'accounting.vouchers.reverse' => 'عكس السندات المرحّلة بقيد مقابل',
            'accounting.journals.post' => 'ترحيل وعكس قيود اليومية اليدوية',
            'accounting.reports.view' => 'عرض ميزان المراجعة والقوائم من الدفتر المحاسبي',
            // لوحة التحكم
            'dashboard.view' => 'الدخول إلى لوحة التحكم',
            'dashboard.orders' => 'إظهار بطاقة طلبات اليوم',
            'dashboard.sales' => 'إظهار المبيعات',
            'dashboard.collections' => 'إظهار التحصيلات',
            'dashboard.cash' => 'إظهار الرصيد النقدي',
            'dashboard.profit' => 'إظهار صافي الربح',
            'dashboard.inventory' => 'إظهار تنبيهات نقص المخزون',
            'dashboard.stock_requests' => 'إظهار طلبات المخزون المعلقة',
            'dashboard.cake_orders' => 'إظهار الكيك قيد الإنتاج',
            'dashboard.cake_pipeline' => 'إظهار خط إنتاج الكيك',
            'dashboard.products_chart' => 'إظهار رسم المنتجات الأكثر مبيعًا',
            'dashboard.revenue_chart' => 'إظهار رسم الإيرادات',
            'dashboard.branch_comparison' => 'إظهار مقارنة مبيعات الفروع',
            'dashboard.procurement' => 'الدخول إلى لوحة المشتريات',

            // الطلبات
            'orders.view' => 'عرض الطلبات',
            'orders.create' => 'إنشاء طلب',
            'orders.edit' => 'تعديل طلب',
            'orders.confirm' => 'تأكيد طلب',
            'orders.cancel' => 'إلغاء طلب',

            // طلبات الكيك
            'cake_orders.view' => 'عرض طلبات الكيك الخاصة',
            'cake_orders.create' => 'إنشاء طلب كيك خاص',
            'cake_orders.edit' => 'تعديل طلب كيك خاص',
            'cake_orders.delete' => 'حذف طلب كيك خاص',
            'cake_orders.review' => 'مراجعة طلب كيك في المصنع',
            'cake_orders.accept' => 'قبول طلب كيك',
            'cake_orders.reject' => 'رفض طلب كيك',
            'cake_orders.request_modification' => 'طلب تعديل على طلب الكيك',
            'cake_orders.schedule' => 'جدولة طلب الكيك للإنتاج',
            'cake_orders.prepare' => 'تحضير وتجهيز الكيك',
            'cake_orders.decorate' => 'تزيين الكيك',
            'cake_orders.quality_check' => 'فحص جودة الكيك',
            'cake_orders.dispatch' => 'إرسال الكيك إلى الفرع',
            'cake_orders.receive' => 'تأكيد استلام الكيك في الفرع',
            'cake_orders.manage' => 'إدارة شاملة للكيك الخاص — صلاحية قديمة',
            'cake_orders.archive' => 'أرشفة طلب كيك خاص',
            'cake_orders.restore' => 'استعادة طلب كيك خاص من الأرشيف',
            'cake_orders.comment' => 'إضافة ملاحظة على طلب كيك خاص',
            'cake_orders.attachment' => 'رفع مرفق لطلب كيك خاص',

            // طلبات كيك المعرض — مستقلة عن طلبات الكيك الخاصة
            'showroom_cake_requests.view' => 'عرض طلبات كيك المعرض',
            'showroom_cake_requests.view_all' => 'عرض طلبات كيك جميع الفروع',
            'showroom_cake_requests.create' => 'إنشاء طلب كيك للفرع',
            'showroom_cake_requests.edit' => 'تعديل طلب كيك الفرع',
            'showroom_cake_requests.reservations' => 'تعديل الكميات المحجوزة للعملاء في طلب كيك الفرع',
            'showroom_cake_requests.accept' => 'بدء تنفيذ طلب كيك الفرع بالمصنع',
            'showroom_cake_requests.ready' => 'تجهيز طلب كيك الفرع وجعله جاهزًا للاستلام',
            'showroom_cake_requests.cancel_factory' => 'إلغاء طلب كيك فرع من المصنع مع توضيح السبب',
            'showroom_cake_requests.update_status' => 'تحديث حالة كيك الفروع — صلاحية قديمة (استبدلت بخطوات مستقلة)',
            'showroom_cake_requests.cancel' => 'إلغاء طلب كيك المعرض للفرع مع توضيح السبب',
            'showroom_cake_requests.delete' => 'حذف طلب كيك المعرض الملغي',

            // طلبات حلويات الفروع
            'showroom_sweets_requests.view' => 'عرض طلبات حلويات الفروع',
            'showroom_sweets_requests.view_all' => 'عرض طلبات حلويات جميع الفروع',
            'showroom_sweets_requests.create' => 'إنشاء طلب حلويات للمصنع',
            'showroom_sweets_requests.start' => 'اعتماد طلب الحلويات وبدء التجهيز',
            'showroom_sweets_requests.ready' => 'اعتماد جاهزية طلب الحلويات',
            'showroom_sweets_requests.dispatch' => 'إرسال طلب الحلويات إلى الفرع',
            'showroom_sweets_requests.receive' => 'تأكيد استلام الحلويات في الفرع',
            'showroom_sweets_requests.reject' => 'رفض طلب حلويات الفرع',
            'showroom_sweets_requests.cancel' => 'إلغاء طلب حلويات الفرع',
            'showroom_sweets_requests.delete' => 'حذف طلب حلويات ملغى',
            'showroom_sweets_requests.update_status' => 'تحديث حالة طلب الحلويات — صلاحية قديمة',

            // العملاء
            'customers.view' => 'عرض عملاء الفرع',
            'customers.view_all' => 'عرض عملاء جميع الفروع',
            'customers.create' => 'إضافة عميل',
            'customers.update' => 'تعديل بيانات عميل',
            'customers.delete' => 'حذف عميل',

            // Sprint 08 — CRM
            'crm.view' => 'عرض ملف العميل CRM ضمن نطاق الفرع',
            'crm.view_all' => 'عرض CRM لجميع الفروع',
            'crm.manage' => 'إدارة بيانات CRM والعناوين والوسوم والمتابعات',
            'crm.interactions.manage' => 'إضافة وإدارة تفاعلات ومتابعات العملاء',

            // Sprint 08 — Loyalty
            'loyalty.view' => 'عرض حسابات ونقاط الولاء',
            'loyalty.manage' => 'إدارة برنامج الولاء وإعداداته',
            'loyalty.adjust' => 'إجراء تعديل يدوي على نقاط الولاء',
            'loyalty.redeem' => 'استبدال نقاط الولاء للعميل',

            // Sprint 08 — Delivery
            'delivery.view' => 'عرض مهام التوصيل ضمن نطاق الفرع',
            'delivery.view_all_locations' => 'عرض مهام التوصيل لجميع الفروع',
            'delivery.zones.manage' => 'إدارة مناطق ورسوم التوصيل',
            'delivery.create' => 'إنشاء مهمة توصيل',
            'delivery.assign' => 'تعيين أو إعادة تعيين سائق التوصيل',
            'delivery.update_status' => 'تحديث حالة مهمة التوصيل',

            // الموظفون
            'employees.view' => 'عرض الموظفين',
            'employees.view_all' => 'عرض موظفي جميع الفروع',
            'employees.create' => 'إضافة موظف',
            'employees.update' => 'تعديل بيانات موظف',
            'employees.delete' => 'حذف موظف',
            'employees.manage' => 'إدارة الموظفين — صلاحية قديمة',
            'hr.dashboard.view' => 'لوحة متابعة الموارد البشرية ضمن الفرع',
            'hr.documents.view' => 'عرض الملف الوظيفي والمستندات الخاصة ضمن الفرع',
            'hr.documents.manage' => 'تعديل الملف الوظيفي ورفع المستندات الخاصة ضمن الفرع',
            'hr.organization.view' => 'عرض الهيكل الوظيفي وتقرير توزيع الموظفين ضمن الفرع',
            'hr.organization.manage' => 'إنشاء الأقسام والوظائف ومراكز التكلفة وتكليف الموظفين',

            // المستخدمون
            'users.view' => 'عرض حسابات المستخدمين',
            'users.create' => 'إنشاء مستخدم (من ملف الموظف)',
            'users.update' => 'تعديل بيانات وإعدادات مستخدم',
            'users.toggle' => 'تفعيل وتعطيل حساب مستخدم',
            'users.reset_password' => 'إعادة ضبط كلمة مرور مستخدم',
            'users.assign_role' => 'إسناد وتغيير دور مستخدم',
            'users.delete' => 'حذف حساب مستخدم — إجراء معطّل لأمان السجلات',
            'users.manage' => 'الإدارة الشاملة للمستخدمين — صلاحية قديمة',
            'roles.view' => 'عرض الأدوار وصلاحياتها',
            'roles.audit' => 'تدقيق الأدوار والصلاحيات',
            'roles.create' => 'إنشاء دور جديد',
            'roles.update' => 'تعديل اسم وصلاحيات دور',
            'roles.delete' => 'حذف دور غير مستخدم وغير محمي',
            'roles.manage' => 'الإدارة الشاملة للأدوار — صلاحية قديمة',

            // المخزون
            'inventory.view' => 'عرض المخزون',
            'inventory.count' => 'إجراء جرد للمخزون',
            'inventory.adjust' => 'تسوية المخزون',

            'stock_requests.view' => 'عرض طلبات المخزون',
            'stock_requests.create' => 'إنشاء طلب مخزون',
            'stock_requests.review' => 'مراجعة طلبات المخزون',

            'stock_transfers.view' => 'عرض تحويلات المخزون',
            'stock_transfers.dispatch' => 'إرسال تحويل مخزون',
            'stock_transfers.receive' => 'استلام تحويل مخزون',
            'branch_shipments.view' => 'عرض نقلات Dispatcher الخاصة بالفرع',
            'branch_shipments.manage' => 'إدارة وتوزيع نقلات طلبات الفروع',
            'branch_shipments.close_short' => 'إغلاق طلبية ناقصة مع تسجيل سبب إلزامي',

            // المنتجات
            'products.view' => 'عرض المنتجات',
            'products.create' => 'إضافة منتج',
            'products.update' => 'تعديل منتج',

            // الفواتير
            'invoices.view' => 'عرض الفواتير',
            'invoices.create' => 'إنشاء فاتورة',
            'invoices.print' => 'طباعة فاتورة',
            'invoices.cancel' => 'إلغاء فاتورة',

            // المدفوعات
            'payments.record' => 'تسجيل دفعة',
            'payments.verify' => 'التحقق من دفعة',
            'payments.correct' => 'تصحيح دفعة',
            'payments.refund' => 'استرجاع دفعة',

            // جلسات الكاش
            'cash_sessions.manage' => 'إدارة جلسة الكاش',
            // TISH-CASH-PERMISSIONS-V2912719
            'cash_sessions.view_own' => 'عرض جلسات الكاش الشخصية',
            'cash_sessions.open_own' => 'فتح جلسة الكاش الشخصية',
            'cash_sessions.close_own' => 'إغلاق جلسة الكاش الشخصية',
            'cash_sessions.report_own' => 'عرض تقرير الجلسة الشخصية',
            'cash_sessions.view_others' => 'عرض جلسات موظفي الفرع الآخرين',
            'cash_sessions.close_others' => 'إغلاق جلسة موظف آخر في الفرع',
            'cash_sessions.report_others' => 'عرض تقارير جلسات موظفي الفرع الآخرين',

            // المالية
            'financial.dashboard.view' => 'عرض لوحة المعلومات المالية',
            'financial.branch.view' => 'عرض مالية الفرع',
            'financial.global.view' => 'عرض مالية جميع الفروع',
            'financial.sales.view' => 'عرض المبيعات المالية',
            'financial.collections.view' => 'عرض التحصيلات المالية',
            'financial.outstanding.view' => 'عرض المبالغ المستحقة',
            'financial.refunds.view' => 'عرض المرتجعات المالية',
            'financial.adjustments.create' => 'إنشاء تسوية مالية',
            'financial.adjustments.approve' => 'اعتماد التسويات المالية',
            'financial.periods.view' => 'عرض الفترات المالية',
            'financial.periods.open' => 'فتح فترة مالية',
            'financial.periods.close' => 'إغلاق فترة مالية',
            'financial.periods.override_close' => 'تجاوز إغلاق الفترة المالية',
            'financial.reports.view' => 'عرض التقارير المالية',
            'financial.reports.export' => 'تصدير التقارير المالية',

            // طرق الدفع
            'payment_methods.view' => 'عرض طرق الدفع',
            'payment_methods.manage' => 'إدارة طرق الدفع',

            // التقارير
            'reports.view' => 'عرض التقارير',
            'reports.export' => 'تصدير التقارير',
            'reports.branch_sales' => 'تقرير مبيعات الفروع',
            'reports.payment_methods' => 'تقرير طرق الدفع',

            // النظام
            'locations.manage' => 'إدارة الفروع والمصنع',
            'notifications.manage' => 'إدارة إعدادات الإشعارات',
            'settings.manage' => 'إدارة إعدادات النظام',
            'system_currencies.view' => 'عرض عملات النظام',
            'system_currencies.manage' => 'إدارة عملات النظام',

            // الربحية والتكلفة
            'costing.view' => 'عرض تقارير الربحية والتكلفة',
            'costing.view_all_locations' => 'عرض الربحية والتكلفة لجميع الفروع',
            'costing.manage' => 'إدارة إعدادات الربحية والتكلفة',
            'costing.backfill' => 'إعادة بناء بيانات التكلفة التاريخية',

            // الاستلام
            'receiving_invoices.view' => 'عرض فواتير الاستلام',
            'stock_receiving_invoices.view' => 'عرض فواتير استلام المخزون',

            // الموردون
            'suppliers.view' => 'عرض الموردين',
            'suppliers.create' => 'إضافة مورد',
            'suppliers.update' => 'تعديل مورد',
            'suppliers.delete' => 'حذف مورد',

            // أوامر الشراء
            'purchase_orders.view' => 'عرض أوامر الشراء',
            'purchase_orders.create' => 'إنشاء أمر شراء',
            'purchase_orders.update' => 'تعديل أمر شراء',
            'purchase_orders.approve' => 'اعتماد أمر شراء',
            'purchase_orders.cancel' => 'إلغاء أمر شراء',

            // استلام المشتريات
            'goods_receipts.view' => 'عرض سندات استلام المشتريات',
            'goods_receipts.create' => 'إنشاء استلام مشتريات',
            'goods_receipts.approve' => 'اعتماد استلام مشتريات',

            // فواتير الموردين
            'supplier_invoices.view' => 'عرض فواتير الموردين',
            'supplier_invoices.create' => 'إنشاء فاتورة مورد',
            'supplier_invoices.cancel' => 'إلغاء فاتورة مورد',

            // دفعات الموردين
            'supplier_payments.view' => 'عرض دفعات الموردين',
            'supplier_payments.create' => 'تسجيل دفعة مورد',

            // مرتجعات المشتريات
            'purchase_returns.view' => 'عرض مرتجعات المشتريات',
            'purchase_returns.create' => 'إنشاء مرتجع مشتريات',
            'purchase_returns.approve' => 'اعتماد مرتجع مشتريات',
            'purchase_returns.cancel' => 'إلغاء مرتجع مشتريات',

            // المشتريات
            'procurement.exchange_rates.view' => 'عرض أسعار الصرف',
            'procurement.exchange_rates.manage' => 'إدارة أسعار الصرف',
            'procurement.reports.view' => 'عرض تقارير المشتريات',

            // قنوات البيع
            'sales_channels.view' => 'عرض قنوات البيع',
            'sales_channels.create' => 'إضافة قناة بيع',
            'sales_channels.update' => 'تعديل قناة بيع',
            'sales_channels.delete' => 'حذف قناة بيع',
            'sales_channels.activate' => 'تفعيل أو إيقاف قناة بيع',
            'sales_channels.reports' => 'عرض تقارير قنوات البيع',

            // المحادثات الداخلية
            'chat.view' => 'عرض محادثة الفرع',
            'chat.send' => 'إرسال رسائل في المحادثات',
            'chat.attachments' => 'إرسال صور وملفات في المحادثات',
            'chat.view_all_branches' => 'عرض محادثات جميع الفروع',
            'chat.manage' => 'إدارة نظام المحادثات بالكامل',
            'chat.direct.start_all' => 'بدء محادثة مباشرة مع أي مستخدم',
            'chat.direct.start_location' => 'بدء محادثة مباشرة مع مستخدمي الموقع نفسه',

            // المطعم
            'restaurant.view' => 'عرض لوحة تشغيل الطلبات',
            'restaurant.view_all_locations' => 'عرض تشغيل الطلبات لجميع الفروع',
            'restaurant_pos.use' => 'استخدام نقطة البيع',
            // TISH-POS-PERMISSIONS-V2912717
            'restaurant_pos.granular' => 'تفعيل التحكم التفصيلي بصلاحيات الكاشير',
            'restaurant_pos.orders.create' => 'إنشاء طلب جديد من الكاشير',
            'restaurant_pos.orders.confirm' => 'تأكيد الطلب',
            'restaurant_pos.orders.complete' => 'إكمال الطلب',
            'restaurant_pos.drafts.view' => 'عرض الطلبات المعلقة',
            'restaurant_pos.drafts.update' => 'تعديل الطلب المعلق',
            'restaurant_pos.drafts.remove_items' => 'حذف أصناف من الطلب المعلق',
            'restaurant_pos.drafts.cancel' => 'إلغاء الطلب المعلق',
            'restaurant_pos.drafts.update_others' => 'تعديل مسودة موظف آخر',
            'restaurant_pos.followup.view' => 'عرض الطلبات التي تحتاج متابعة',
            'restaurant_pos.qr.view' => 'عرض طلبات المنيو الإلكتروني',
            'restaurant_pos.qr.export_pdf' => 'تحميل تقارير طلبات QR بصيغة PDF',
            'restaurant_pos.cancellation.confirmed' => 'إلغاء طلب مطعم مؤكد',
            'restaurant_pos.cancellation.restore' => 'إرجاع المواد للمخزون عند الإلغاء',
            'restaurant_pos.cancellation.retain' => 'إلغاء دون إرجاع المواد المستهلكة',
            'restaurant_pos.cancellation.waste' => 'تسجيل الهدر عند الإلغاء',
            'restaurant_pos.cancellation.split' => 'معالجة الأصناف منفردة عند الإلغاء',
            'restaurant_pos.complimentary.create' => 'إنشاء طلب ضيافة جديد',
            'restaurant_pos.hospitality.append_item' => 'إضافة صنف ضيافة إلى حساب قائم',
            'restaurant_pos.hospitality.convert_item' => 'تحويل صنف موجود إلى ضيافة',
            'restaurant_pos.hospitality.convert_order' => 'تحويل كامل الحساب إلى ضيافة',
            'restaurant_pos.kitchen.dispatch' => 'إنشاء طلب وإرساله للمطبخ KOT',
            'restaurant_pos.kitchen.view_queued' => 'عرض الأصناف المنتظرة بالمطبخ',
            'restaurant_pos.kitchen.cancel_line' => 'إلغاء صنف منتظر بالمطبخ',
            'restaurant_pos.kitchen.serve' => 'تسليم تذكرة المطبخ',
            'restaurant_pos.kitchen.print' => 'طباعة تذكرة المطبخ',
            'restaurant_pos.invoice.print' => 'طباعة فاتورة العميل',
            'restaurant_pos.invoice.correct' => 'زر تصحيح الفاتورة المدفوعة',
            'restaurant_pos.invoice.combined_print' => 'طباعة الفاتورة والمطبخ معاً',
            'restaurant_pos.drawer_expense' => 'تسجيل مصروف من الدرج (ينتظر موافقة المدير)',
            'restaurant_pos.receipts.search' => 'البحث عن الفواتير السابقة',
            'restaurant_pos.discount.percentage' => 'إضافة خصم بنسبة مئوية',
            'restaurant_pos.discount.fixed' => 'إضافة خصم بقيمة ثابتة',
            'restaurant_pos.payments.cash' => 'الدفع النقدي',
            'restaurant_pos.payments.electronic' => 'الدفع الإلكتروني المباشر',
            'restaurant_pos.payments.split' => 'الدفع المجزأ',
            'restaurant_pos.payments.partial' => 'الدفع الجزئي أو العربون',
            'restaurant_pos.payments.pickup' => 'الدفع عند الاستلام',
            'restaurant_pos.payments.credit' => 'البيع على الحساب',
            'restaurant_pos.transfers.collect' => 'تحصيل حوالة سابقة',
            'restaurant_pos.payments.approve' => 'اعتماد حوالة معلقة',
            'restaurant_pos.payments.reject' => 'رفض حوالة معلقة',
            'restaurant_pos.tables.account' => 'عرض حساب الطاولة أو مجموعة الطاولات',
            'restaurant_pos.tables.transfer' => 'نقل الطلب إلى طاولة أخرى',
            'restaurant_pos.tables.transfer_occupied' => 'السماح بالنقل إلى طاولة مشغولة',
            'restaurant_pos.customers.create' => 'إضافة عميل سريع',
            'restaurant_pos.availability.manage' => 'إدارة توفر الأصناف',
            'restaurant_tables.view' => 'عرض الصالة والطاولات',
            'restaurant_tables.manage' => 'إدارة مناطق الصالة والطاولات',
            'restaurant_tables.open_session' => 'فتح جلسة طاولة',
            'restaurant_tables.close_session' => 'إغلاق جلسة طاولة',

            // المطبخ وKDS
            'kitchen.view' => 'عرض تذاكر المطبخ',
            'kitchen.view_all_locations' => 'عرض مطابخ جميع الفروع',
            'kitchen.stations.manage' => 'إدارة محطات المطبخ وتوجيه المنتجات',
            'kitchen.ticket.start' => 'بدء تحضير تذكرة مطبخ',
            'kitchen.ticket.ready' => 'اعتماد تذكرة مطبخ كجاهزة',
            'kitchen.ticket.serve' => 'تسجيل تسليم تذكرة مطبخ',
            'kitchen.ticket.priority' => 'تغيير أولوية تذكرة المطبخ',
            'kds.view' => 'عرض شاشة المطبخ KDS',

            // الوصفات والإنتاج والجودة
            'recipes.view' => 'عرض الوصفات',
            'recipes.create' => 'إنشاء وصفة جديدة',
            'recipes.update' => 'تعديل وصفة موجودة',
            'recipes.manage' => 'إنشاء وتعديل مسودات الوصفات وإصداراتها',
            'recipes.approve' => 'اعتماد وأرشفة الوصفات',
            'recipes.cost.view' => 'عرض تكلفة مواد الوصفات',

            'production.view' => 'عرض دفعات الإنتاج',
            'production.view_all_locations' => 'عرض إنتاج جميع المواقع',
            'production.create' => 'إنشاء دفعة إنتاج',
            'production.release' => 'حجز المواد والإفراج عن دفعة الإنتاج',
            'production.start' => 'صرف المواد وبدء الإنتاج',
            'production.finish' => 'تسجيل الاستهلاك والناتج وإنهاء التشغيل',
            'production.cancel' => 'إلغاء دفعة قبل صرف المواد',
            'production.cost.view' => 'عرض تكلفة دفعات الإنتاج',

            'quality_control.view' => 'عرض دفعات الإنتاج بانتظار الجودة',
            'quality_control.decide' => 'اعتماد أو رفض ناتج دفعة الإنتاج',
        ];
    }

    /**
     * Subsections are presentation only. They never rename permission codes,
     * change the Spatie permission IDs, or combine grants across modules.
     */
    public static function permissionSection(string $permission): string
    {
        if (self::isLegacyPermission($permission)) {
            return 'صلاحيات قديمة — للمراجعة';
        }

        [$group, $action] = array_pad(explode('.', $permission, 2), 2, '');

        $sections = [
            'cash_sessions' => [
                'الوصول الأساسي' => ['manage'],
                'الجلسات الشخصية' => ['view_own', 'open_own', 'close_own', 'report_own'],
                'الإشراف على جلسات الفرع' => ['view_others', 'close_others', 'report_others'],
            ],
            'restaurant_pos' => [
                'التحكم التفصيلي' => ['granular'],
                'الإلغاء ومعالجة المخزون' => ['cancellation'],
                'الضيافة' => ['complimentary.create', 'hospitality'],
                'إدارة السلة' => ['cart.remove_items', 'cart.clear'],
                'شاشة الزبون' => ['customer_screen.view', 'customer_screen.settings', 'customer_screen.media'],
                'الطلبات والمسودات' => ['orders.create', 'orders.confirm', 'orders.complete', 'orders.recent', 'orders.details', 'drafts.view', 'drafts.update', 'drafts.remove_items', 'drafts.cancel', 'drafts.update_others', 'drafts.save_local', 'drafts.restore_local', 'drafts.delete_local', 'followup.view', 'qr.view'],
                'المطبخ والطباعة' => ['kitchen.dispatch', 'kitchen.view_queued', 'kitchen.cancel_line', 'kitchen.serve', 'kitchen.print', 'invoice.print', 'invoice.combined_print', 'receipts.search'],
                'تصحيح الفواتير' => ['invoice.correct'],
                'الخصومات' => ['discount.percentage', 'discount.fixed', 'discount.approve'],
                'الدفع والتحصيل' => ['payments.cash', 'payments.electronic', 'payments.split', 'payments.partial', 'payments.pickup', 'payments.credit', 'transfers.collect', 'payments.approve', 'payments.reject', 'payments.proofs.view', 'drawer_expense'],
                'الطاولات والعملاء والأصناف' => ['tables.account', 'tables.transfer', 'tables.transfer_occupied', 'customers.create', 'availability.manage'],
            ],
            'cake_orders' => [
                'عرض وإدارة الطلب الخاص' => ['view', 'view_all', 'create', 'edit', 'delete'],
                'أرشفة الطلب الخاص ومرفقاته' => ['archive', 'restore', 'comment', 'attachment'],
                'المراجعة والتصنيع' => ['review', 'accept', 'reject', 'request_modification', 'schedule', 'prepare', 'decorate', 'quality_check'],
                'الإلغاء والتسليم' => ['cancel', 'complete', 'dispatch', 'receive'],
            ],
            'showroom_cake_requests' => [
                'طلبات كيك الفروع والكمية المحجوزة' => ['view', 'view_all', 'create', 'edit', 'reservations'],
                'تصنيع كيك الفروع' => ['accept', 'ready'],
                'الإلغاء والحذف' => ['cancel', 'cancel_factory', 'delete'],
            ],
            'showroom_sweets_requests' => [
                'عرض وإنشاء طلبات حلويات الفروع' => ['view', 'view_all', 'create'],
                'مراحل تصنيع وتوصيل الحلويات' => ['start', 'ready', 'dispatch', 'receive'],
                'الرفض والإلغاء والحذف' => ['reject', 'cancel', 'delete'],
            ],
            'attendance' => [
                'سجلات الحضور' => ['view', 'manage', 'approve'],
                'الورديات' => ['shifts'],
                'الإجازات' => ['leaves'],
                'أجهزة البصمة' => ['devices'],
            ],
            'payroll' => [
                'الكشوف والصرف' => ['view', 'manage', 'approve', 'pay'],
                'السلف والتسويات' => ['advances', 'adjustments'],
                'دفعات الرواتب والتحقق' => ['payments'],
                'التقارير والمستندات' => ['reports', 'documents'],
                'مزامنة الحضور' => ['attendance'],
            ],
            'hr' => [
                'ملفات ووثائق الموظفين' => ['documents'],
                'الهيكل التنظيمي' => ['organization'],
                'لوحة الموارد البشرية' => ['dashboard'],
            ],
            'expenses' => [
                'المصروفات — العرض والإنشاء' => ['view', 'view_all_locations', 'create', 'update'],
                'اعتماد وترحيل المصروفات' => ['submit', 'approve', 'approve_own', 'post'],
                'إلغاء القيد' => ['void'],
            ],
            'financial' => [
                'الصندوق المالي' => ['cash'],
                'الفترات المالية' => ['periods'],
                'التسويات' => ['adjustments'],
                'التقارير المالية' => ['reports'],
                'الوصول والمبيعات والتحصيلات' => ['dashboard', 'branch', 'global', 'sales', 'collections', 'outstanding', 'refunds'],
            ],
            'accounting' => [
                'حسابات الموظفين' => ['employee_accounts'],
                'شجرة الحسابات والدفاتر' => ['accounts', 'books'],
                'القيود والسندات' => ['vouchers', 'journals'],
                'التقارير المحاسبية' => ['reports'],
            ],
            'inventory' => [
                'الجرد والتسويات' => ['view', 'count', 'adjust'],
                'تنبيهات الصلاحية والاستلام' => ['expiry-alerts'],
            ],
            'kitchen' => [
                'عرض وإدارة المطبخ' => ['view', 'view_all_locations', 'manage', 'stations', 'tickets'],
                'مراحل تذاكر المطبخ' => ['ticket'],
            ],
            'restaurant_tables' => [
                'الطاولات ومناطق الجلوس' => ['view', 'manage'],
                'جلسات الطاولات' => ['open_session', 'close_session'],
            ],
            'recipes' => [
                'عرض وتحرير الوصفات' => ['view', 'create', 'update', 'manage'],
                'اعتماد الوصفات' => ['approve'],
                'تكلفة الوصفات' => ['cost'],
            ],
            'production' => [
                'عرض دفعات الإنتاج' => ['view', 'view_all_locations'],
                'مراحل تشغيل الإنتاج' => ['create', 'release', 'start', 'finish', 'complete', 'cancel'],
                'تكاليف الإنتاج' => ['cost'],
            ],
            'chat' => [
                'محادثات الفروع' => ['view', 'send', 'attachments', 'view_all_branches', 'manage'],
                'المحادثات المباشرة' => ['direct'],
            ],
            'delivery' => [
                'مهام التوصيل' => ['view', 'view_all_locations', 'create', 'assign', 'update_status'],
                'مناطق ورسوم التوصيل' => ['zones'],
            ],
            'crm' => [
                'ملف العميل' => ['view', 'view_all', 'manage'],
                'التفاعلات والمتابعات' => ['interactions'],
            ],
            'dashboard' => [
                'الوصول للوحة التحكم' => ['view'],
                'مؤشرات المبيعات والكيك' => ['orders', 'sales', 'revenue_chart', 'cake_orders', 'cake_pipeline', 'branch_comparison'],
                'مؤشرات المخزون والمشتريات' => ['inventory', 'procurement', 'products_chart', 'stock_requests'],
                'مؤشرات المالية' => ['cash', 'collections', 'profit'],
            ],
            'stock_requests' => [
                'عرض وإنشاء طلبات المخزون' => ['view', 'create'],
                'مراجعة طلبات المخزون' => ['review'],
            ],
            'stock_transfers' => [
                'عرض التحويلات' => ['view'],
                'إرسال واستلام التحويلات' => ['dispatch', 'receive'],
            ],
            'quality_control' => [
                'متابعة وفحص الجودة' => ['view', 'inspect'],
                'قرارات الجودة' => ['decide'],
            ],
        ];

        foreach ($sections[$group] ?? [] as $section => $actions) {
            foreach ($actions as $prefix) {
                if ($action === $prefix || str_starts_with($action, $prefix . '.')) {
                    return $section;
                }
            }
        }

        // Applies to every remaining section without losing any permission.
        $first = explode('.', $action)[0];
        return match (true) {
            in_array($first, ['view', 'view_all', 'list', 'read'], true) => 'العرض والاطلاع',
            in_array($first, ['create', 'store', 'add', 'record'], true) => 'الإنشاء والإضافة',
            in_array($first, ['update', 'edit', 'manage', 'settings', 'activate'], true) => 'التعديل والإدارة',
            in_array($first, ['approve', 'review', 'verify', 'submit', 'post', 'start', 'ready', 'release', 'finish', 'pay', 'receive', 'dispatch', 'assign'], true) => 'الاعتماد ومراحل العمل',
            in_array($first, ['delete', 'cancel', 'refund', 'void', 'reverse'], true) => 'الحذف والإلغاء والتراجع',
            in_array($first, ['export', 'reports', 'print'], true) => 'التقارير والطباعة والتصدير',
            default => 'صلاحيات وإجراءات إضافية',
        };
    }

    public static function isBroadPermission(string $permission): bool
    {
        return str_contains($permission, '.view_all')
            || str_contains($permission, '.receive_all')
            || in_array($permission, [
                'roles.manage', 'users.manage', 'settings.manage',
                'financial.global.view', 'financial.periods.override_close',
                'payroll.pay', 'payments.refund', 'chat.manage',
                'chat.direct.start_all', 'cake_orders.manage',
            ], true);
    }

    public static function roleLabel(string $role): string
    {
        return self::roleLabels()[$role] ?? $role;
    }

    public static function groupLabel(string $group): string
    {
        return self::groupLabels()[$group] ?? 'مجموعة غير موثقة: ' . $group;
    }

    public static function permissionLabel(string $permission): string
    {
        return self::permissionLabels()[$permission] ?? 'صلاحية غير موثقة: ' . $permission;
    }

    public static function isLegacyPermission(string $permission): bool
    {
        return in_array($permission, [
            'cake_orders.manage',
            'employees.manage',
            'showroom_sweets_requests.update_status',
            'showroom_cake_requests.update_status',
        ], true);
    }
}
