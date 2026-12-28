<?php

namespace App\Support;

use App\Models\Order;
use App\Models\User;

/**
 * What the cashier screen prints by itself once a QR order is accepted: two
 * copies of the invoice and one kitchen ticket, together when the cashier may
 * print them together, otherwise each paper they are allowed to print.
 */
final class PosAcceptedOrderPrints
{
    /** @return list<string> */
    public static function urls(Order $order, User $user): array
    {
        if ($order->order_source !== 'customer_menu' || $order->statusValue() !== 'confirmed' || ! $order->isRestaurantOrder()) {
            return [];
        }

        $order->loadMissing('invoice');
        $invoice = $order->invoice && PosPermissions::allows($user, 'invoice.print');
        $kitchen = $order->kitchenTickets()->where('status', '!=', 'cancelled')->exists()
            && PosPermissions::allows($user, 'kitchen.print');
        $url = fn (string $paper, array $query = []): string => route(
            "restaurant.pos.orders.{$paper}-print", ['order' => $order, 'format' => 'thermal'] + $query
        );

        if ($invoice && $kitchen && PosPermissions::allows($user, 'invoice.combined_print')) {
            return [$url('invoice', ['kitchen' => 1])];
        }

        return array_values(array_filter([
            $kitchen ? $url('kitchen') : null,
            $invoice ? $url('invoice') : null,
        ]));
    }
}
