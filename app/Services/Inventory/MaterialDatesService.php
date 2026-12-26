<?php

namespace App\Services\Inventory;

use App\Models\ActivityLog;
use App\Models\InventoryBatch;
use App\Models\Product;
use App\Models\StockMovement;
use App\Models\User;
use App\Services\ActivityLogger;
use Illuminate\Support\Facades\DB;

/**
 * Which materials carry an expiry date. Cups, bags and gloves have none, so nobody is
 * asked for one. The quantity on the shelf and its value never change here.
 */
class MaterialDatesService
{
    private const OFF = 'inventory.dates_off';

    /** The same permission the product page asks for. */
    public static function allows(?User $user): bool
    {
        return $user !== null && ($user->isAdmin() || $user->can('products.update'));
    }

    /**
     * @param array<int> $follow materials whose dates are written down
     * @param array<int> $ignore materials that have no date
     * @return array{changed:int, waiting:list<int>} waiting: followed now, but the date of what is on the shelf is not known yet
     */
    public function set(array $follow, array $ignore, User $actor): array
    {
        return DB::transaction(function () use ($follow, $ignore, $actor): array {
            $changed = 0;
            $waiting = [];
            $products = Product::query()->whereIn('id', [...$follow, ...$ignore])->orderBy('id')->lockForUpdate()->get();

            foreach ($products as $product) {
                $on = in_array($product->id, $follow);
                $was = $on ? $product->tracks_expiry : $product->tracks_expiry || $product->tracks_batch;

                if ($on === (bool) $was) {
                    continue;
                }

                $on ? $this->turnOn($product, $actor) : $this->turnOff($product, $actor);
                $changed++;

                if ($on && ! $this->datesMatch($product->id)) {
                    $waiting[] = $product->id;
                }
            }

            return ['changed' => $changed, 'waiting' => $waiting];
        });
    }

    /** The dated quantities are closed, so no report shows them as expired. They are kept in the log. */
    private function turnOff(Product $product, User $actor): void
    {
        $batches = InventoryBatch::query()->where('product_id', $product->id)->where('available_quantity', '!=', 0)
            ->lockForUpdate()->get();

        ActivityLogger::log($actor->id, self::OFF, 'inventory', 'products', $product->id,
            ['tracks_batch' => (bool) $product->tracks_batch, 'tracks_expiry' => (bool) $product->tracks_expiry,
                'batches' => $batches->mapWithKeys(fn (InventoryBatch $batch): array => [$batch->id => (string) $batch->available_quantity])->all()],
            ['tracks_batch' => false, 'tracks_expiry' => false],
            ['last_movement_id' => $this->lastMovement($product->id)]);

        InventoryBatch::query()->whereKey($batches->modelKeys())->update(['available_quantity' => 0]);
        $product->update(['tracks_batch' => false, 'tracks_expiry' => false]);
    }

    /** Switched off by mistake: if nothing moved since, the dates come back as they were. */
    private function turnOn(Product $product, User $actor): void
    {
        $off = ActivityLog::query()->where('action', self::OFF)->where('record_type', 'products')
            ->where('record_id', $product->id)->latest('id')->first();
        $untouched = $off && ! $product->tracks_batch
            && (int) ($off->metadata['last_movement_id'] ?? 0) === $this->lastMovement($product->id);

        foreach ($untouched ? ($off->old_values['batches'] ?? []) : [] as $batchId => $quantity) {
            InventoryBatch::query()->whereKey($batchId)->where('product_id', $product->id)
                ->update(['available_quantity' => $quantity]);
        }

        $product->update(['tracks_batch' => true, 'tracks_expiry' => true]);
        ActivityLogger::log($actor->id, 'inventory.dates_on', 'inventory', 'products', $product->id,
            ['tracks_expiry' => false], ['tracks_batch' => true, 'tracks_expiry' => true], ['dates_restored' => $untouched]);
    }

    private function lastMovement(int $productId): int
    {
        return (int) StockMovement::query()->where('product_id', $productId)->max('id');
    }

    /** Every branch's balance is covered by dated quantities. */
    private function datesMatch(int $productId): bool
    {
        $dated = InventoryBatch::query()->where('product_id', $productId)->whereNotNull('expiry_date')
            ->groupBy('location_id')->selectRaw('location_id, SUM(available_quantity) as total')->pluck('total', 'location_id');

        return DB::table('inventories')->where('product_id', $productId)->pluck('quantity', 'location_id')
            ->every(fn ($quantity, $location): bool => (float) $quantity <= 0
                || abs((float) $quantity - (float) ($dated[$location] ?? 0)) <= 0.0005);
    }
}
