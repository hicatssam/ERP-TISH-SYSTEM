<?php

namespace App\Services\Restaurant;

use App\Models\Invoice;
use App\Models\Location;
use App\Models\Order;
use App\Models\Refund;
use App\Models\SalesLedgerEntry;
use App\Models\User;
use App\Support\PosInvoiceAccess;
use App\Support\PosPermissions;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Support\Collection;

/** The cashier's previous invoices: read only, one branch, limited by PosInvoiceAccess. */
final class PosReceiptHistory
{
    private const PAGE = 20;

    /**
     * @param array{q?: ?string, period?: ?string, state?: ?string, before?: ?int} $filters
     * @return array{orders: array<int, array<string, mixed>>, next: ?int, summary: ?array<string, mixed>}
     */
    public function search(Location $location, User $actor, array $filters): array
    {
        $query = $this->query($location, $actor, $filters);

        // Branch totals are for those who may see every invoice of the branch.
        $summary = null;
        if ($actor->can('invoices.view') && empty($filters['before'])) {
            $sums = Invoice::query()->where('order_type', 'order')
                ->whereIn('order_id', (clone $query)->select('orders.id'))
                ->selectRaw('count(*) as invoices, sum(total_amount) as total, sum(paid_amount) as paid, sum(remaining_amount) as remaining')
                ->toBase()->first();
            $summary = [
                'count' => (int) $sums->invoices,
                'total' => round((float) $sums->total, 2),
                'paid' => round((float) $sums->paid, 2),
                // Nothing is owed on a cancelled invoice.
                'remaining' => ($filters['state'] ?? null) === 'cancelled' ? 0.0 : round((float) $sums->remaining, 2),
            ];
        }

        $orders = $query
            ->when(! empty($filters['before']), fn (Builder $query) => $query->where('orders.id', '<', (int) $filters['before']))
            ->with(['invoice.items.product', 'items', 'payments.paymentMethod', 'payments.refunds', 'customer', 'creator.employee', 'restaurantTable'])
            ->withExists('kitchenTickets')
            ->latest('id')->limit(self::PAGE + 1)->get();
        $more = $orders->count() > self::PAGE;
        $orders = $orders->take(self::PAGE);

        $refunded = Refund::query()->returnedToCustomer()->where('order_type', 'order')->whereIn('order_id', $orders->pluck('id'))
            ->selectRaw('order_id, sum(amount) as amount')->groupBy('order_id')->toBase()->pluck('amount', 'order_id');
        $posted = SalesLedgerEntry::query()->where('entry_type', 'sale')
            ->whereIn('invoice_id', $orders->pluck('invoice.id')->filter())->pluck('invoice_id')->flip();

        return [
            'orders' => $orders->map(fn (Order $order): array => $this->row(
                $order, $actor, round((float) ($refunded[$order->id] ?? 0), 2), $posted
            ))->values()->all(),
            'next' => $more ? (int) $orders->last()->id : null,
            'summary' => $summary,
        ];
    }

    private function query(Location $location, User $actor, array $filters): Builder
    {
        $state = $filters['state'] ?? null;
        $term = trim((string) ($filters['q'] ?? ''));
        $query = Order::query()
            ->where('location_id', $location->id)
            ->whereNotNull('restaurant_service_type')
            // Cancelled sales appear only when they are asked for.
            ->where('status', $state === 'cancelled' ? '=' : '!=', 'cancelled')
            ->whereHas('invoice');
        PosInvoiceAccess::limit($query, $actor);

        match ($state) {
            'paid' => $query->whereHas('invoice', fn ($invoice) => $invoice
                ->where('remaining_amount', '<=', 0.004)->where('paid_amount', '>', 0.004)),
            'open' => $query->whereHas('invoice', fn ($invoice) => $invoice->where('remaining_amount', '>', 0.004)),
            'refunded' => $query->whereIn('id', Refund::query()->returnedToCustomer()->where('order_type', 'order')->select('order_id')),
            default => null,
        };

        if ($term !== '') {
            // A search looks through every day.
            $like = '%'.addcslashes($term, '%_\\').'%';
            return $query->where(fn (Builder $query) => $query
                ->where('order_number', 'like', $like)
                ->orWhere('guest_name', 'like', $like)
                ->orWhere('guest_phone', 'like', $like)
                ->orWhereHas('invoice', fn ($invoice) => $invoice->where('invoice_number', 'like', $like))
                ->orWhereHas('customer', fn ($customer) => $customer
                    ->where('name', 'like', $like)->orWhere('phone', 'like', $like)));
        }

        $today = now('Asia/Gaza')->startOfDay();
        [$from, $until] = match ($filters['period'] ?? null) {
            'today' => [$today, null],
            'yesterday' => [$today->copy()->subDay(), $today],
            'week' => [$today->copy()->subDays(6), null],
            default => [null, null],
        };
        if ($from) {
            $zone = config('app.timezone');
            $query->whereHas('invoice', fn ($invoice) => $invoice
                ->where('issued_at', '>=', $from->copy()->timezone($zone))
                ->when($until, fn ($invoice) => $invoice->where('issued_at', '<', $until->copy()->timezone($zone))));
        }

        return $query;
    }

    /** @return array<string, mixed> */
    private function row(Order $order, User $actor, float $refunded, Collection $posted): array
    {
        $invoice = $order->invoice;
        $status = $order->statusValue();
        [$state, $label] = match (true) {
            $status === 'cancelled' || ! $invoice->isActive() => ['cancelled', 'ملغاة'],
            $order->getRawOriginal('payment_arrangement') === 'complimentary' => ['paid', 'ضيافة'],
            $refunded > 0.004 => ['refunded', (float) $invoice->paid_amount > 0.004 ? 'مستردة جزئيًا' : 'مستردة'],
            default => [
                match ($invoice->paymentStatusValue()) { 'paid' => 'paid', 'partially_paid' => 'partial', default => 'open' },
                $invoice->paymentStatusLabel(),
            ],
        };
        $opensInCart = PosUnifiedEditService::opensInCart($order, $actor);
        $print = fn (array $query = [], string $route = 'invoice') => route(
            "restaurant.pos.orders.{$route}-print", ['order' => $order, 'format' => 'thermal'] + $query
        );

        return [
            'id' => (int) $order->id,
            'number' => $order->order_number,
            'invoice_number' => $invoice->invoice_number,
            'print_url' => $print(),
            'combined_print_url' => $order->kitchen_tickets_exists ? $print(['kitchen' => 1]) : null,
            'kitchen_print_url' => $order->kitchen_tickets_exists ? $print([], 'kitchen') : null,
            'state' => $state,
            'state_label' => $label,
            'issued_at' => $invoice->issued_at?->copy()->timezone('Asia/Gaza')->toIso8601String(),
            'customer' => $order->guest_name ?: ($order->customer?->name ?: 'عميل نقدي'),
            'phone' => $order->guest_phone ?: $order->customer?->phone,
            'service' => $order->restaurant_service_type?->label(),
            'table' => $order->restaurantTable?->displayName(),
            'cashier' => trim((string) $order->creator?->employee?->full_name) ?: ($order->creator?->username ?: null),
            'subtotal' => round((float) $invoice->subtotal, 2),
            'discount' => round((float) $invoice->discount_amount + (float) $order->channel_discount_amount, 2),
            'total' => round((float) $invoice->total_amount, 2),
            'paid' => round((float) $invoice->paid_amount, 2),
            'remaining' => $state === 'cancelled' ? 0.0 : round((float) $invoice->remaining_amount, 2),
            'refunded' => $refunded,
            'posted' => $posted->has($invoice->id),
            'notes' => $order->notes,
            'items' => $invoice->items->filter(fn ($item): bool => (float) $item->quantity > 0)
                ->map(fn ($item): array => [
                    'name' => $item->description ?: ($item->product?->name_ar ?: ($item->product?->name ?: 'صنف')),
                    'quantity' => (float) $item->quantity,
                    'total' => round((float) $item->line_total, 2),
                ])->values()->all(),
            'payments' => $order->payments
                ->filter(fn ($payment): bool => in_array($payment->statusValue(), ['confirmed', 'corrected', 'refunded', 'pending_verification'], true)
                    // Recorded under the wrong method, then moved to the right one.
                    && ! $payment->refunds->contains(fn (Refund $refund): bool => $refund->movedMethod()))
                ->map(fn ($payment): array => [
                    'name' => $payment->paymentMethod?->name_ar ?: ($payment->paymentMethod?->name ?: 'دفعة'),
                    'amount' => round((float) $payment->amount, 2),
                    'pending' => $payment->statusValue() === 'pending_verification',
                ])->values()->all(),
            'other_cashier' => (int) $order->created_by !== (int) $actor->id,
            'open_url' => $opensInCart ? route('restaurant.pos.orders.unified-edit.snapshot', $order) : null,
            // Part of it was paid already: the rest is collected in the payment window.
            'collect_url' => ! $opensInCart && $state !== 'cancelled'
                && (float) $invoice->remaining_amount > 0.004
                && $order->order_source === 'restaurant_pos'
                && $actor->can('payments.record')
                && PosPermissions::allows($actor, 'transfers.collect')
                ? route('restaurant.pos.orders.collect-transfer', $order) : null,
            'correct_url' => PaidInvoiceCorrectionService::offers($order, $actor)
                ? route('restaurant.pos.orders.correction', $order) : null,
            'cancel_url' => $status === 'confirmed' && $actor->can('view', $order) && $actor->can('cancel', $order)
                ? route('orders.show', ['order' => $order, 'pos_cancel' => 1]) : null,
        ];
    }
}
