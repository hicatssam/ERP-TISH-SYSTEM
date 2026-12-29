<?php

namespace App\Support;

/** What the activity log says in Arabic. An action without a name here is shown as it was recorded, never hidden. */
final class ActivityLabels
{
    private const ACTIONS = [
        'login' => 'تسجيل دخول', 'logout' => 'تسجيل خروج', 'password.changed' => 'تغيير كلمة المرور',
        'order.created' => 'طلب جديد', 'order.confirmed' => 'تأكيد طلب', 'order.updated' => 'تعديل طلب', 'order.completed' => 'إكمال طلب', 'order.cancelled' => 'إلغاء طلب',
        'restaurant.order.created' => 'طلب جديد من الكاشير', 'restaurant.order.amended' => 'تعديل أصناف طلب', 'restaurant.pos.item_appended' => 'إضافة صنف لطلب مفتوح',
        'restaurant.pos.order_details_updated' => 'تعديل بيانات طلب', 'restaurant.pos.kitchen_line_cancelled' => 'إلغاء صنف من المطبخ',
        'restaurant.pos.kitchen_line_reduced' => 'تقليل صنف في المطبخ', 'restaurant.pos.order.table_transferred' => 'نقل طلب إلى طاولة أخرى',
        'restaurant.table_session.opened' => 'فتح طاولة', 'restaurant.table_session.closed' => 'إغلاق طاولة',
        'kitchen.order_dispatched' => 'إرسال طلب للمطبخ', 'kitchen.ticket_started' => 'بدء تحضير طلب', 'kitchen.ticket_ready' => 'طلب جاهز في المطبخ',
        'kitchen.ticket_served' => 'تسليم طلب من المطبخ', 'kitchen.ticket_cancelled' => 'إلغاء ورقة مطبخ',
        'payment.recorded' => 'تسجيل دفعة', 'payment.verified' => 'اعتماد دفعة', 'payment.rejected' => 'رفض دفعة', 'payment.refunded' => 'إرجاع مبلغ لزبون', 'payment.corrected' => 'تصحيح دفعة',
        'expense.created' => 'إضافة مصروف', 'expense.submitted' => 'إرسال مصروف للاعتماد', 'expense.approved' => 'اعتماد مصروف', 'expense.posted' => 'تسجيل مصروف في الدفاتر', 'expense.voided' => 'إلغاء مصروف',
        'accounting.journal_posted' => 'قيد في الدفاتر', 'costing.order_snapshot' => 'حساب تكلفة طلب',
        'inventory.increased' => 'زيادة مخزون', 'inventory.decreased' => 'خصم مخزون', 'inventory.reserved' => 'حجز مواد', 'inventory.production_consumed' => 'خصم مواد للتحضير',
        'inventory.pack_changed' => 'تغيير عبوة مادة', 'inventory.dates_on' => 'تحديد تاريخ انتهاء لمادة', 'inventory.dates_off' => 'مادة بلا تاريخ انتهاء',
        'stock_entry.recorded' => 'تسجيل جرد', 'quick_receipt.saved' => 'استلام بضاعة',
        'goods_receipt.created' => 'سند استلام جديد', 'goods_receipt.posted' => 'ترحيل سند استلام', 'purchase_order.created' => 'أمر شراء جديد', 'purchase_order.submitted' => 'إرسال أمر شراء',
        'purchase_order.approved' => 'اعتماد أمر شراء', 'supplier.created' => 'مورد جديد', 'supplier_invoice.created' => 'فاتورة مورد جديدة',
        'production.created' => 'تحضير جديد', 'production.released' => 'اعتماد تحضير', 'production.started' => 'بدء تحضير', 'production.submitted_quality' => 'إرسال تحضير للفحص',
        'production.quality_approved' => 'اعتماد فحص تحضير', 'production.completed' => 'إكمال تحضير', 'recipe.created' => 'وصفة جديدة', 'recipe.approved' => 'اعتماد وصفة',
        'menu_item.stock_source_changed' => 'تغيير طريقة خصم صنف', 'module.enabled' => 'تشغيل قسم', 'module.disabled' => 'إيقاف قسم', 'business_profile.changed' => 'تغيير نوع النشاط',
    ];

    private const MODULES = ['auth' => 'الدخول', 'costing' => 'المالية', 'accounting' => 'المحاسبة', 'payments' => 'الدفعات', 'restaurant' => 'المطعم', 'kitchen' => 'المطبخ', 'orders' => 'الطلبات',
        'inventory' => 'المخزون', 'procurement' => 'المشتريات', 'production' => 'التحضير', 'quality_control' => 'فحص الجودة', 'recipes' => 'الوصفات', 'modules' => 'الأقسام'];

    public static function action(?string $action): string
    {
        return self::ACTIONS[$action] ?? (string) $action;
    }

    /** Where it happened, and the number of what was touched. */
    public static function record(?string $module, ?string $type, int|string|null $id): string
    {
        $name = self::MODULES[$module] ?? ArabicUi::module($module);
        $name = $name === 'غير محدد' ? trim("{$module} / {$type}", ' /') : $name;

        return $id ? "{$name} #{$id}" : $name;
    }
}
