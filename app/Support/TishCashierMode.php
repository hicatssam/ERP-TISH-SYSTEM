<?php
namespace App\Support;

final class TishCashierMode
{
    public static function applies($user): bool
    {
        if (!$user || $user->isAdmin()) return false;
        // Explicit cashier roles only; never infer role from username or POS permission.
        foreach ($user->getRoleNames() as $role) {
            $name=mb_strtolower(trim(preg_replace('/[\s_-]+/u',' ',(string)$role)));
            if (in_array($name, ['cashier','restaurant cashier','pos cashier','كاشير','الكاشير','كاشير مطعم','كاشير المطعم','أمين صندوق','امين صندوق'],true)) return true;
        }
        return false;
    }
    public static function allows(string $name): bool
    {
        if (str_starts_with($name,'restaurant.pos.')) return true;
        return in_array($name,[
            'logout','auth.change-password','auth.change-password.post',
            'pwa.cashier-manifest','pwa.cashier-icon','pwa.icon','pwa.manifest',
            'profile.image','health.up',
            'notifications.count','notifications.recent','notifications.check-new',
            'notifications.pending-order-alerts','notifications.read','notifications.read-all',
            'restaurant.tables.status-feed','restaurant.tables.account',
            'restaurant.tables.open','restaurant.tables.close',
            'restaurant.tables.groups.store','restaurant.tables.groups.show',

            // TISH-CASHIER-ORDER-MANAGEMENT-V50912
            'orders.delivery-correction',
            'orders.guest-details.update',
            // TISH-POS-CANCEL-V50950
            'orders.cancel',


            // TISH-POS-PARITY-V50921
            'orders.show',
            'orders.edit',
            'orders.update',
        ],true);
    }
}
