<?php

namespace App\Services\Procurement;

use App\Enums\GoodsReceiptStatus;
use App\Models\GoodsReceipt;
use App\Services\Inventory\StockUsageService;
use App\Support\BusinessTime;
use App\Support\StockUnit;
use Carbon\CarbonInterface;
use Illuminate\Support\Carbon;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\DB;

/**
 * What was really paid for each material, whoever the supplier was, compared in the
 * stock unit: a carton of 500 at 100 and loose pieces at 0.25 are 25% apart.
 */
class PurchasePriceService
{
    /** A smaller difference is ordinary movement. */
    public const RISE_PERCENT = 5;

    /** A price is called risen while it is dearer than this many days ago. */
    public const RECENT_DAYS = 30;

    private const MEMORY_DAYS = 365;

    public function __construct(
        private readonly StockUsageService $usage,
        private readonly ProcurementNotifier $notifier,
    ) {
    }

    /**
     * Posted purchases of the last year, the newest first.
     *
     * @param list<int>|null $productIds
     * @return Collection<int, Collection<int, array{receipt_id:int, location_id:int, supplier:string, at:Carbon, day:string, price:float, paid:float, package:?string}>>
     */
    public function purchases(?array $productIds = null): Collection
    {
        return DB::table('goods_receipt_items as item')
            ->join('goods_receipts as receipt', 'receipt.id', '=', 'item.goods_receipt_id')
            ->join('suppliers as supplier', 'supplier.id', '=', 'receipt.supplier_id')
            ->where('receipt.status', GoodsReceiptStatus::Posted->value)
            ->where('receipt.received_at', '>=', now()->subDays(self::MEMORY_DAYS))
            ->where('item.accepted_quantity', '>', 0)->where('item.unit_cost', '>', 0)
            ->when($productIds !== null, fn ($query) => $query->whereIn('item.product_id', $productIds))
            ->orderByDesc('receipt.received_at')->orderByDesc('item.id')
            ->get(['item.product_id', 'item.goods_receipt_id', 'receipt.location_id', 'supplier.name', 'receipt.received_at',
                'item.unit_cost', 'item.conversion_factor', 'item.purchase_unit_snapshot', 'receipt.exchange_rate'])
            ->map(function (object $row): array {
                $factor = (float) $row->conversion_factor ?: 1.0;
                $paid = (float) $row->unit_cost * ((float) $row->exchange_rate ?: 1.0);
                $at = Carbon::parse($row->received_at);

                return [
                    'product_id' => (int) $row->product_id, 'receipt_id' => (int) $row->goods_receipt_id,
                    'location_id' => (int) $row->location_id, 'supplier' => $row->name,
                    'at' => $at, 'day' => $at->copy()->setTimezone(BusinessTime::timezone())->format('d/m/Y'),
                    'price' => $paid / $factor, 'paid' => round($paid, 4),
                    'package' => $factor !== 1.0 ? $row->purchase_unit_snapshot : null,
                ];
            })->groupBy('product_id');
    }

    /** By how many percent the second price is above the first. */
    public static function percent(float $before, float $after): float
    {
        return $before > 0 ? round(($after - $before) / $before * 100, 1) : 0.0;
    }

    /**
     * Materials that cost clearly more than they did.
     *
     * @return Collection<int, array{product_id:int, before:float, price:float, percent:float, supplier:string, at:Carbon}>
     */
    public function risen(?array $productIds = null): Collection
    {
        $since = now()->subDays(self::RECENT_DAYS);

        return $this->purchases($productIds)->map(function (Collection $purchases) use ($since): ?array {
            $last = $purchases->first();
            // The price in force when the month began, or the first one since.
            $before = $purchases->first(fn (array $purchase): bool => $purchase['at']->lt($since)) ?? $purchases->last();

            return $last['at']->gte($since) ? $this->rise($before, $last) : null;
        })->filter();
    }

    /**
     * What was received here in this time, against the last purchase before it.
     *
     * @return Collection<int, array{product_id:int, before:float, price:float, percent:float, supplier:string, at:Carbon}>
     */
    public function risenBetween(int $locationId, CarbonInterface $from, CarbonInterface $to): Collection
    {
        return $this->purchases()->map(function (Collection $purchases) use ($locationId, $from, $to): ?array {
            $last = $purchases->first(fn (array $purchase): bool => $purchase['location_id'] === $locationId
                && $purchase['at']->gte($from) && $purchase['at']->lt($to));
            $before = $purchases->first(fn (array $purchase): bool => $purchase['at']->lt($from));

            return $last && $before ? $this->rise($before, $last) : null;
        })->filter();
    }

    /**
     * What this delivery made dearer, and what that costs in a month, a sentence for each.
     *
     * @return Collection<int, string>
     */
    public function sentences(GoodsReceipt $receipt): Collection
    {
        $items = $receipt->items()->with('product')->get()->keyBy('product_id');
        $daily = $this->usage->daily($receipt->location_id);

        return $this->purchases($items->keys()->all())->map(function (Collection $purchases) use ($receipt): ?array {
            $here = fn (array $purchase): bool => $purchase['receipt_id'] === $receipt->id;
            $last = $purchases->first($here);
            $before = $purchases->skipUntil($here)->first(fn (array $purchase): bool => ! $here($purchase));

            return $last && $before ? $this->rise($before, $last) : null;
        })->filter()->map(function (array $rise) use ($items, $daily, $receipt): string {
            $product = $items[$rise['product_id']]->product;
            $month = round(($daily["{$receipt->location_id}:{$product->id}"] ?? 0.0) * 30 * ($rise['price'] - $rise['before']));

            return ($product->name_ar ?: $product->name).' '.self::describe($rise, StockUnit::label($product->unit))
                .($month >= 1 ? "، بزيادة نحو ₪{$month} شهريًا." : '.');
        })->values();
    }

    public function announce(GoodsReceipt $receipt): void
    {
        $rises = $this->sentences($receipt);
        if ($rises->isEmpty()) {
            return;
        }

        $this->notifier->send(
            type: 'purchase_price_rise',
            title: $rises->count() === 1 ? 'مادة ارتفع سعرها' : "{$rises->count()} مواد ارتفع سعرها",
            message: $rises->implode(' ')." المورد: {$receipt->supplier->name}.",
            url: route('goods-receipts.show', $receipt),
            priority: 'high',
            locationId: $receipt->location_id,
            permissions: ['purchase_orders.approve'],
            extra: ['reference_type' => 'goods_receipts', 'reference_id' => $receipt->id],
        );
    }

    /** «صار ₪45 للكغ بدل ₪40، أغلى 12.5%» */
    public static function describe(array $rise, string $unit): string
    {
        return 'أصبح ₪'.self::money($rise['price'])." لل{$unit} بدل ₪".self::money($rise['before'])."، أغلى {$rise['percent']}%";
    }

    /** Cheap pieces need their agorot: 0.1429, but 45 and 12.5. */
    public static function money(float $price): string
    {
        return rtrim(rtrim(number_format($price, $price < 1 ? 4 : 2, '.', ''), '0'), '.');
    }

    private function rise(array $before, array $last): ?array
    {
        $percent = self::percent($before['price'], $last['price']);

        return $percent < self::RISE_PERCENT ? null
            : ['before' => $before['price'], 'percent' => $percent] + $last;
    }
}
