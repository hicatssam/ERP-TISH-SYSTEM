<?php

namespace App\Services\Finance;

use App\Models\Refund;
use Carbon\CarbonInterface;
use Illuminate\Database\Query\Builder;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\DB;

/**
 * What customers paid and what went back to them. Every page and report that shows money
 * received reads it here, so they all agree.
 */
class MoneyReceivedService
{
    /** All of these brought money in; a refund is a movement of its own. */
    public const RECEIVED = ['confirmed', 'corrected', 'refunded'];

    /**
     * One row for each movement from one moment up to another, on the day the money moved: a refund on
     * its own day, and a corrected amount as the first amount, then its difference when it was corrected.
     * With $received off, payments that wait or were rejected are listed too.
     */
    public function movements(Collection|array $locationIds, CarbonInterface|string $from, CarbonInterface|string $to, bool $received = true): Builder
    {
        $row = fn (string $kind, string $id, string $payment, string $source, string $method, string $amount, string $status, string $time): string => "'{$kind}' as kind, {$id} as row_id, {$payment} as payment_id, {$source}, {$method} as payment_method_id, {$amount} as amount, {$status} as status, {$time} as moved_at";
        $order = 'p.location_id as location_id, p.order_type as order_type, p.order_id as order_id, NULL as customer_id';
        $difference = 'c.corrected_amount - c.original_amount';
        $between = fn (Builder $query, string $place, string $time): Builder => $query->whereIn($place, collect($locationIds)->all())
            ->where($time, '>=', $from)->where($time, '<', $to);

        $payments = $between(DB::table('payments as p'), 'p.location_id', 'p.paid_at')
            ->when($received, fn (Builder $query) => $query->whereIn('p.status', self::RECEIVED))
            ->selectRaw($row('payment', 'p.id', 'p.id', $order, 'p.payment_method_id',
                "p.amount - COALESCE((SELECT SUM({$difference}) FROM payment_corrections as c WHERE c.original_payment_id = p.id), 0)", 'p.status', 'p.paid_at'));
        $corrections = $between(DB::table('payment_corrections as c')->join('payments as p', 'p.id', '=', 'c.original_payment_id'), 'p.location_id', 'c.created_at')
            ->whereIn('p.status', self::RECEIVED)
            ->selectRaw($row('correction', 'c.id', 'p.id', $order, 'p.payment_method_id', $difference, 'p.status', 'c.created_at'));
        // Paying off an account is not tied to one order.
        $accounts = $between(DB::table('customer_payments as a'), 'a.location_id', 'a.paid_at')
            ->when($received, fn (Builder $query) => $query->where('a.status', 'confirmed'))
            ->selectRaw($row('account', 'a.id', 'NULL', 'a.location_id as location_id, NULL as order_type, NULL as order_id, a.customer_id as customer_id',
                'a.payment_method_id', 'a.amount', 'a.status', 'a.paid_at'));
        $refunds = $between(DB::table('refunds as r')->join('payments as p', 'p.id', '=', 'r.payment_id'), 'p.location_id', 'r.processed_at');
        $moved = fn (Builder $query, string $is): Builder => $query->where('r.reason', $is, Refund::METHOD_CORRECTION.'%');
        $refund = fn (string $kind): string => $row($kind, 'r.id', 'p.id', $order, 'r.payment_method_id', '-r.amount', 'p.status', 'r.processed_at');

        return DB::query()->fromSub(
            $payments->unionAll($corrections)->unionAll($accounts)
                ->unionAll($moved(clone $refunds, 'not like')->selectRaw($refund('refund')))
                // The payment was put under its right method: nothing went back to the customer.
                ->unionAll($moved(clone $refunds, 'like')->selectRaw($refund('moved'))),
            'money'
        );
    }

    /** @return array{received:float, returned:float, net:float} */
    public function totals(Collection|array $locationIds, CarbonInterface|string $from, CarbonInterface|string $to): array
    {
        $row = $this->movements($locationIds, $from, $to)->selectRaw(self::sums())->first();

        return ['received' => round((float) $row->received, 2), 'returned' => round((float) $row->returned, 2),
            'net' => round((float) $row->received - (float) $row->returned, 2)];
    }

    /** One row for each way of paying, also one that is no longer offered. */
    public function byMethod(Collection|array $locationIds, CarbonInterface|string $from, CarbonInterface|string $to): Builder
    {
        return $this->movements($locationIds, $from, $to)->leftJoin('payment_methods as method', 'method.id', '=', 'money.payment_method_id')
            ->groupBy('money.payment_method_id', 'method.name_ar', 'method.name')
            ->selectRaw("COALESCE(NULLIF(method.name_ar, ''), method.name, 'غير محدد') as payment_method_name, "
                ."SUM(CASE WHEN money.kind IN ('payment', 'account') THEN 1 WHEN money.kind = 'moved' THEN -1 ELSE 0 END) as payment_count, "
                .self::sums().', SUM(money.amount) as total_collected')
            ->orderByDesc('total_collected')->orderBy('money.payment_method_id');
    }

    private static function sums(): string
    {
        return "COALESCE(SUM(CASE WHEN money.kind = 'refund' THEN 0 ELSE money.amount END), 0) as received, "
            ."COALESCE(SUM(CASE WHEN money.kind = 'refund' THEN -money.amount ELSE 0 END), 0) as returned";
    }
}
