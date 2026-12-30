<?php
namespace App\Support;

final class TishCashierMode
{
    public static function applies($user): bool
    {
        if (!$user || $user->isAdmin()) return false;
        // Explicit cashier roles only; never infer role from username or POS permission.
        foreach ($user->getRoleNames() as $role) {
            if (self::isCashierRole((string)$role)) return true;
        }
        return false;
    }
    public static function isCashierRole(string $role): bool
    {
        $name=mb_strtolower(trim(preg_replace('/[\s_-]+/u',' ',$role)));
        return in_array($name, ['cashier','restaurant cashier','pos cashier','كاشير','الكاشير','كاشير مطعم','كاشير المطعم','أمين صندوق','امين صندوق'],true);
    }
    /** Whether a link to this page leads anywhere for this user. Permissions are the page's own business. */
    public static function opens($user, string $route): bool
    {
        return !self::applies($user) || self::allows($route);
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
            // Windows of the cashier screen. Each route checks its own permission and branch.
            'kitchen.pos-feed','kitchen.tickets.start','kitchen.tickets.ready',
            'kitchen.tickets.serve','kitchen.tickets.priority',
            'payments.proof',

            'orders.show',
            'orders.edit',
            'orders.update',
            // Accepting and closing an order from its own page, as the cashier screen does.
            'orders.confirm',
            'orders.complete',
        ],true);
    }
}
