<?php

namespace App\Support;

use App\Models\ActivityLog;
use App\Models\Order;
use App\Models\Payment;
use App\Models\User;
use Illuminate\Database\Eloquent\Builder;

/**
 * Whose invoices a cashier sees and prints, inside one branch: their own, those
 * they collected, and every unpaid one, because the next shift takes them over.
 * A QR order belongs to the menu, so whoever accepted it may print it too.
 * The branch itself is checked by the caller.
 */
final class PosInvoiceAccess
{
    public static function limit(Builder $orders, User $user): Builder
    {
        return $user->can('invoices.view') ? $orders : $orders->where(fn (Builder $query) => $query
            ->where('orders.created_by', $user->id)
            ->orWhere(fn (Builder $query) => self::unpaid($query))
            ->orWhereIn('orders.id', Payment::query()->where('order_type', 'order')
                ->where('received_by', $user->id)->select('order_id')));
    }

    public static function allows(User $user, Order $order): bool
    {
        return (int) $order->created_by === (int) $user->id
            || $user->can('invoices.view')
            || ($order->statusValue() !== 'cancelled' && $order->invoice?->isActive()
                && (float) $order->invoice->remaining_amount > 0.004)
            || self::limit(Order::query()->whereKey($order->id), $user)->exists()
            || self::accepted($user, $order);
    }

    private static function accepted(User $user, Order $order): bool
    {
        return $order->order_source === 'customer_menu'
            && ActivityLog::query()->where('record_type', 'orders')->where('record_id', $order->id)
                ->where('action', 'order.confirmed')->where('user_id', $user->id)->exists();
    }

    public static function unpaid(Builder $orders): Builder
    {
        return $orders->where('orders.status', '!=', 'cancelled')
            ->whereHas('invoice', fn ($invoice) => $invoice
                ->where('status', '!=', 'cancelled')->where('remaining_amount', '>', 0.004));
    }
}
