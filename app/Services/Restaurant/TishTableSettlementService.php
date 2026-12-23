<?php

namespace App\Services\Restaurant;

use App\Models\Customer;
use App\Models\Invoice;
use App\Models\Order;
use App\Models\RestaurantTableSession;
use Illuminate\Support\Facades\DB;

final class TishTableSettlementService
{
    // TISH-TABLE-SETTLEMENT-V510568R2

    public function enabled(): bool
    {
        return (bool) config(
            'tish_table_settlement.enabled',
            false
        );
    }

    private function cents($value): int
    {
        return (int) round((float)$value * 100);
    }

    public function approvedCreditCents(
        Order $order,
        ?Invoice $invoice,
        int $outstanding
    ): int {

        if (!$this->enabled()
            || $outstanding <= 0
            || !$invoice
            || !$invoice->isActive()
            || $invoice->trashed()
            || $order->statusValue() !== 'completed'
            || $order->getRawOriginal('payment_arrangement') !== 'on_account'
            || !$order->customer_id
            || (int)$invoice->customer_id !== (int)$order->customer_id
            || (int)$invoice->location_id !== (int)$order->location_id
            || (int)$invoice->order_id !== (int)$order->id
            || $invoice->getRawOriginal('order_type') !== 'order'
            || !$invoice->due_at
        ) {
            return 0;
        }

        $customer = Customer::query()
            ->availableAt((int)$order->location_id)
            ->find($order->customer_id);

        if (!$customer || !$customer->allow_credit) {
            return 0;
        }

        $total = $this->cents($invoice->total_amount);
        $paid = $this->cents($invoice->paid_amount);
        $remaining = $this->cents($invoice->remaining_amount);

        if (
            $total <= 0
            || $paid < 0
            || $remaining <= 0
            || $paid + $remaining !== $total
            || $this->cents($order->total_amount) !== $total
            || $remaining !== $outstanding
        ) {
            return 0;
        }

        if (
            $order->activeKitchenTickets()->exists()
            || $order->payments()
                ->where('status','pending_verification')
                ->exists()
        ) {
            return 0;
        }

        return $remaining;
    }

    public function canReleaseWithCredit(
        RestaurantTableSession $session
    ): bool {

        if (
            !$this->enabled()
            || $session->restaurant_dining_group_id !== null
            || DB::transactionLevel() < 1
        ) {
            return false;
        }

        $orders = $session->orders()
            ->orderBy('id')
            ->lockForUpdate()
            ->get();

        if ($orders->isEmpty()) {
            return false;
        }

        $approved = 0;

        foreach ($orders as $order) {

            if (
                (int)$order->location_id !== (int)$session->location_id
                || (int)$order->restaurant_table_id !== (int)$session->restaurant_table_id
            ) {
                return false;
            }

            $invoices = Invoice::withTrashed()
                ->where('order_type','order')
                ->where('order_id',$order->id)
                ->lockForUpdate()
                ->get();

            if ($invoices->count() > 1) {
                return false;
            }

            $payments = $order->payments()
                ->lockForUpdate()
                ->get();

            if (
                $payments->contains(
                    fn($p)=>$p->statusValue()==='pending_verification'
                )
                || $order->activeKitchenTickets()->exists()
            ) {
                return false;
            }

            $invoice = $invoices->first();

            if ($order->statusValue() === 'cancelled') {

                if ($invoice && $invoice->isActive()) {
                    return false;
                }

                continue;
            }

            if (
                $order->statusValue() !== 'completed'
                || !$invoice
                || $invoice->trashed()
                || !$invoice->isActive()
                || (int)$invoice->location_id !== (int)$order->location_id
            ) {
                return false;
            }

            $total = $this->cents($invoice->total_amount);
            $paid = $this->cents($invoice->paid_amount);
            $due = $this->cents($invoice->remaining_amount);

            if (
                $total < 0
                || $paid < 0
                || $due < 0
                || $paid + $due !== $total
                || $this->cents($order->total_amount) !== $total
            ) {
                return false;
            }

            if ($due === 0) {
                continue;
            }

            if (
                $this->approvedCreditCents(
                    $order,
                    $invoice,
                    $due
                ) !== $due
            ) {
                return false;
            }

            $approved += $due;
        }

        return $approved > 0;
    }
}
