<?php

namespace Tests\Feature\Inventory;

use Tests\TestCase;
use App\Models\Product;
use App\Models\OrderItem;
use App\Models\Order;
use App\Models\Location;
use App\Models\Inventory;
use App\Models\Employee;
use App\Models\Category;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;
use App\Models\User;
use App\Services\Inventory\ReconciliationApprovalService;
use App\Services\Inventory\ReconciliationPostingService;
use App\Services\Inventory\ReconciliationDeferredService;
use Mockery;
use RuntimeException;

class ReconciliationApprovalIntegrationTest extends TestCase
{
    use RefreshDatabase;

    private int $documentId;
    private int $actorId;
    private array $itemIds = [];

    protected function setUp(): void
    {
        parent::setUp();

        $this->assertTrue(app()->environment('testing'));
        $this->assertSame('sqlite', DB::connection()->getDriverName());
        $this->assertSame(':memory:', DB::connection()->getDatabaseName());

        config([
            'inventory_reconciliation.posting_enabled' => true,
        ]);

        $actor = User::factory()->create();

        $this->actorId = (int)$actor->id;

        // Authorization is isolated from approval orchestration.

    }

    public function test_disabled_approval_leaves_document_unchanged(): void
    {
        config([
            'inventory_reconciliation.posting_enabled' => false,
        ]);

        $this->documentId = DB::table(
            'inventory_reconciliations'
        )->insertGetId([
            'token' => (string)Str::uuid(),
            'location_id' => 1,
            'created_by' => $this->actorId,
            'status' => 'draft',
            'revision' => 1,
            'created_at' => now(),
            'updated_at' => now(),
        ]);

        try {

            app(ReconciliationApprovalService::class)
                ->approve(
                    $this->documentId,
                    $this->actorId,
                    [],
                    true
                );

            $this->fail('Disabled approval was accepted.');

        } catch (RuntimeException $e) {

            $this->assertSame(
                'Inventory reconciliation posting is disabled.',
                $e->getMessage()
            );
        }

        $document = DB::table(
            'inventory_reconciliations'
        )->where('id', $this->documentId)->first();

        $this->assertSame('draft', $document->status);
        $this->assertSame(1, (int)$document->revision);

        $this->assertSame(
            0,
            DB::table('stock_movements')->count()
        );
    }

    private function makeProduct(string $name = 'Test Product'): Product
    {
        $category = Category::firstOrCreate(
            ['name' => 'Test Category'],
            ['name_ar' => 'Test Category', 'is_active' => true]
        );

        return Product::create([
            'category_id'        => $category->id,
            'name'               => $name,
            'name_ar'            => $name,
            'sku'                => 'SKU-' . uniqid(),
            'barcode'            => app(\App\Services\ProductCodeService::class)->generateEan13(),
            'base_selling_price' => '10.00',
            'is_active'          => true,
            'unit'               => 'piece',
        ]);
    }


    private function prepareApprovalFixture(): array
    {
        $actor = User::findOrFail($this->actorId);

        $role = \Spatie\Permission\Models\Role::findOrCreate(
            'Admin', 'web'
        );

        $permission =
            \Spatie\Permission\Models\Permission::findOrCreate(
                'inventory.count', 'web'
            );

        $role->givePermissionTo($permission);
        $actor->assignRole($role);

        app(
            \Spatie\Permission\PermissionRegistrar::class
        )->forgetCachedPermissions();

        $this->assertTrue($actor->fresh()->isAdmin());
        $this->assertTrue(
            $actor->fresh()->can('inventory.count')
        );

        if (!DB::table('locations')->where('id',1)->exists()) {

            DB::table('locations')->insert([
                'id' => 1,
                'name' => 'Reconciliation Test Branch',
                'code' => 'REC-TEST',
                'type' => 'branch',
                'created_at' => now(),
                'updated_at' => now(),
            ]);
        }

        $document = DB::table(
            'inventory_reconciliations'
        )->insertGetId([
            'token' => (string)Str::uuid(),
            'location_id' => 1,
            'created_by' => $this->actorId,
            'status' => 'draft',
            'revision' => 1,
            'created_at' => now(),
            'updated_at' => now(),
        ]);

        $ids = [];

        foreach ([1, 2] as $number) {

            $product = $this->makeProduct(
                'Reconciliation material '.$number
            );

            $product->forceFill([
                'is_raw_material' => true,
                'tracks_batch' => false,
                'tracks_expiry' => false,
            ])->save();

            DB::table('inventories')->insert([
                'location_id' => 1,
                'product_id' => $product->id,
                'quantity' => 5,
                'unit_cost' => 2,
                'created_at' => now(),
                'updated_at' => now(),
            ]);

            $ids[] = DB::table(
                'inventory_reconciliation_items'
            )->insertGetId([
                'reconciliation_id' => $document,
                'product_id' => $product->id,
                'book_quantity' => 5,
                'book_unit_cost' => 2,
                'actual_quantity' => 8,
                'verified_unit_cost' => 2,
                'deferred_quantity' => 0,
                'counted_at' => now(),
                'counted_by' => $this->actorId,
                'movement_watermark' => 0,
                'batch_snapshot' => json_encode([]),
                'deferred_snapshot' => json_encode([]),
                'status' => 'counted',
                'revision' => 1,
                'created_at' => now(),
                'updated_at' => now(),
            ]);
        }

        return [$document, $ids];
    }

    private function mockPosting(
        ?int $failItem = null
    ): ReconciliationApprovalService {

        $posting = Mockery::mock(
            ReconciliationPostingService::class
        );

        $posting->shouldReceive('executeUntracked')
            ->andReturnUsing(function (
                $documentId,
                $itemId,
                $userId
            ) use ($failItem) {

                if ($failItem === $itemId) {
                    throw new RuntimeException(
                        'Simulated posting failure'
                    );
                }

                $item = DB::table(
                    'inventory_reconciliation_items'
                )->where('id',$itemId)->first();

                DB::table('inventories')
                    ->where('location_id',1)
                    ->where('product_id',$item->product_id)
                    ->update([
                        'quantity' => $item->actual_quantity,
                    ]);

                DB::table(
                    'inventory_reconciliation_items'
                )->where('id',$itemId)->update([
                    'status' => 'posted',
                    'revision' => DB::raw('revision + 1'),
                ]);

                return [
                    'item_id' => $itemId,
                    'posted' => true,
                ];
            });

        return new ReconciliationApprovalService($posting);
    }

    private function itemStatus(int $id): string
    {
        return DB::table('inventory_reconciliation_items')
            ->where('id',$id)->value('status');
    }

    private function itemStock(int $id): float
    {
        $product = DB::table(
            'inventory_reconciliation_items'
        )->where('id',$id)->value('product_id');

        return (float)DB::table('inventories')
            ->where('location_id',1)
            ->where('product_id',$product)
            ->value('quantity');
    }

    public function test_partial_then_full_approval(): void
    {
        [$document,$ids] = $this->prepareApprovalFixture();

        $service = $this->mockPosting();

        $partial = $service->approve(
            $document,$this->actorId,[$ids[0]],false
        );

        $this->assertSame(1,$partial['posted_now']);
        $this->assertSame(1,$partial['remaining']);
        $this->assertSame('draft',$partial['status']);

        $this->assertSame('posted',$this->itemStatus($ids[0]));
        $this->assertSame('counted',$this->itemStatus($ids[1]));

        $this->assertEquals(8,$this->itemStock($ids[0]));
        $this->assertEquals(5,$this->itemStock($ids[1]));

        $full = $service->approve(
            $document,$this->actorId,[],true
        );

        $this->assertSame(1,$full['posted_now']);
        $this->assertSame(0,$full['remaining']);
        $this->assertSame('approved',$full['status']);

        $this->assertSame('posted',$this->itemStatus($ids[1]));
        $this->assertEquals(8,$this->itemStock($ids[1]));

        $this->assertSame(
            'approved',
            DB::table('inventory_reconciliations')
                ->where('id',$document)->value('status')
        );
    }

    public function test_duplicate_approval_is_rejected(): void
    {
        [$document,$ids] = $this->prepareApprovalFixture();

        $service = $this->mockPosting();

        $service->approve(
            $document,$this->actorId,[$ids[0]],false
        );

        $this->expectException(RuntimeException::class);

        $service->approve(
            $document,$this->actorId,[$ids[0]],false
        );
    }

    public function test_failed_second_item_rolls_back_first(): void
    {
        [$document,$ids] = $this->prepareApprovalFixture();

        $service = $this->mockPosting($ids[1]);

        try {

            $service->approve(
                $document,$this->actorId,[],true
            );

            $this->fail('Expected posting failure.');

        } catch (RuntimeException $e) {

            $this->assertSame(
                'Simulated posting failure',
                $e->getMessage()
            );
        }

        foreach ($ids as $id) {
            $this->assertSame('counted',$this->itemStatus($id));
            $this->assertEquals(5,$this->itemStock($id));
        }

        $this->assertSame(
            'draft',
            DB::table('inventory_reconciliations')
                ->where('id',$document)->value('status')
        );

        $this->assertSame(
            1,
            (int)DB::table('inventory_reconciliations')
                ->where('id',$document)->value('revision')
        );
    }

    public function test_uncounted_item_blocks_full_approval(): void
    {
        [$document,$ids] = $this->prepareApprovalFixture();

        DB::table('inventory_reconciliation_items')
            ->where('id',$ids[1])->update([
                'status' => 'not_counted',
                'actual_quantity' => null,
                'counted_at' => null,
            ]);

        $service = $this->mockPosting();

        $blocked = false;

        try {

            $service->approve(
                $document,$this->actorId,[],true
            );

        } catch (RuntimeException $e) {

            $blocked = true;
        }

        $this->assertTrue($blocked);

        $this->assertSame('counted',$this->itemStatus($ids[0]));
        $this->assertSame('not_counted',$this->itemStatus($ids[1]));

        foreach ($ids as $id) {
            $this->assertEquals(5,$this->itemStock($id));
        }
    }



    private function prepareRealPostingFixture(): array
    {
        [$document, $ids] = $this->prepareApprovalFixture();

        $unitId = DB::table('units')
            ->where('code','piece')->value('id');

        if (!$unitId) {

            $unitId = DB::table('units')->insertGetId([
                'code' => 'piece',
                'name' => 'Piece',
                'name_ar' => 'قطعة',
                'allow_decimal' => false,
                'precision' => 0,
                'created_at' => now(),
                'updated_at' => now(),
            ]);
        }

        foreach ($ids as $id) {

            $item = DB::table(
                'inventory_reconciliation_items'
            )->where('id',$id)->first();

            DB::table('products')
                ->where('id',$item->product_id)
                ->update([
                    'unit_id' => $unitId,
                    'is_raw_material' => true,
                    'tracks_batch' => false,
                    'tracks_expiry' => false,
                ]);

            $inventory = DB::table('inventories')
                ->where('location_id',1)
                ->where('product_id',$item->product_id)
                ->first();

            DB::table('inventory_reconciliation_items')
                ->where('id',$id)->update([
                    'batch_snapshot' => json_encode([
                        'inventory' => $inventory,
                    ]),
                    'deferred_snapshot' => json_encode([]),
                ]);
        }

        return [$document,$ids];
    }

    public function test_real_posting_updates_stock_and_cost(): void
    {
        [$document,$ids] = $this->prepareRealPostingFixture();

        $itemId = $ids[0];

        DB::table('inventory_reconciliation_items')
            ->where('id',$itemId)->update([
                'actual_quantity' => 8,
                'verified_unit_cost' => 3,
            ]);

        $before = DB::table('stock_movements')->count();

        $result = app(ReconciliationApprovalService::class)
            ->approve(
                $document,$this->actorId,[$itemId],false
            );

        $this->assertSame(1,$result['posted_now']);
        $this->assertSame('posted',$this->itemStatus($itemId));
        $this->assertEquals(8,$this->itemStock($itemId));

        $product = DB::table(
            'inventory_reconciliation_items'
        )->where('id',$itemId)->value('product_id');

        $this->assertEquals(
            3,
            (float)DB::table('inventories')
                ->where('location_id',1)
                ->where('product_id',$product)
                ->value('unit_cost')
        );

        $this->assertSame(
            $before + 1,
            DB::table('stock_movements')->count()
        );

        $this->assertSame(
            1,
            DB::table('inventory_reconciliation_valuations')
                ->where('reconciliation_item_id',$itemId)
                ->count()
        );
    }

    public function test_real_posting_reduces_fake_stock(): void
    {
        [$document,$ids] = $this->prepareRealPostingFixture();

        DB::table('inventory_reconciliation_items')
            ->where('id',$ids[0])->update([
                'actual_quantity' => 2,
                'verified_unit_cost' => 2,
            ]);

        app(ReconciliationApprovalService::class)
            ->approve(
                $document,$this->actorId,[$ids[0]],false
            );

        $this->assertEquals(2,$this->itemStock($ids[0]));
        $this->assertSame('posted',$this->itemStatus($ids[0]));
    }

    public function test_real_cost_only_revaluation(): void
    {
        [$document,$ids] = $this->prepareRealPostingFixture();

        DB::table('inventory_reconciliation_items')
            ->where('id',$ids[0])->update([
                'actual_quantity' => 5,
                'verified_unit_cost' => 4,
            ]);

        $before = DB::table('stock_movements')->count();

        app(ReconciliationApprovalService::class)
            ->approve(
                $document,$this->actorId,[$ids[0]],false
            );

        $this->assertEquals(5,$this->itemStock($ids[0]));

        $this->assertSame(
            $before,
            DB::table('stock_movements')->count()
        );

        $product = DB::table(
            'inventory_reconciliation_items'
        )->where('id',$ids[0])->value('product_id');

        $this->assertEquals(
            4,
            (float)DB::table('inventories')
                ->where('location_id',1)
                ->where('product_id',$product)
                ->value('unit_cost')
        );
    }

    public function test_real_posting_rolls_back_on_stale_second_item(): void
    {
        [$document,$ids] = $this->prepareRealPostingFixture();

        DB::table('inventory_reconciliation_items')
            ->where('id',$ids[1])->update([
                'book_quantity' => 99,
            ]);

        $beforeMovements = DB::table('stock_movements')->count();

        $beforeValuations = DB::table(
            'inventory_reconciliation_valuations'
        )->count();

        $blocked = false;

        try {

            app(ReconciliationApprovalService::class)
                ->approve(
                    $document,$this->actorId,[],true
                );

        } catch (RuntimeException $e) {

            $blocked = true;
        }

        $this->assertTrue($blocked);

        foreach ($ids as $id) {
            $this->assertEquals(5,$this->itemStock($id));
            $this->assertSame('counted',$this->itemStatus($id));
        }

        $this->assertSame(
            $beforeMovements,
            DB::table('stock_movements')->count()
        );

        $this->assertSame(
            $beforeValuations,
            DB::table('inventory_reconciliation_valuations')->count()
        );
    }



    public function test_negative_stock_reconciliation(): void
    {
        [$document,$ids] = $this->prepareRealPostingFixture();

        $itemId = $ids[0];

        $product = DB::table(
            'inventory_reconciliation_items'
        )->where('id',$itemId)->value('product_id');

        DB::table('inventories')
            ->where('location_id',1)
            ->where('product_id',$product)
            ->update(['quantity' => -55]);

        $inventory = DB::table('inventories')
            ->where('location_id',1)
            ->where('product_id',$product)
            ->first();

        DB::table('inventory_reconciliation_items')
            ->where('id',$itemId)->update([
                'book_quantity' => -55,
                'actual_quantity' => 20,
                'verified_unit_cost' => 3,
                'batch_snapshot' => json_encode([
                    'inventory' => $inventory,
                ]),
            ]);

        app(ReconciliationApprovalService::class)
            ->approve(
                $document,$this->actorId,[$itemId],false
            );

        $this->assertEquals(20,$this->itemStock($itemId));
        $this->assertSame('posted',$this->itemStatus($itemId));

        $movement = DB::table('stock_movements')
            ->where('product_id',$product)
            ->orderByDesc('id')->first();

        $this->assertNotNull($movement);
        $this->assertEquals(75,abs((float)$movement->quantity));

        $this->assertEquals(
            3,
            (float)DB::table('inventories')
                ->where('location_id',1)
                ->where('product_id',$product)
                ->value('unit_cost')
        );
    }

    public function test_zero_physical_count_removes_book_stock(): void
    {
        [$document,$ids] = $this->prepareRealPostingFixture();

        DB::table('inventory_reconciliation_items')
            ->where('id',$ids[0])->update([
                'actual_quantity' => 0,
                'verified_unit_cost' => 2,
            ]);

        app(ReconciliationApprovalService::class)
            ->approve(
                $document,$this->actorId,[$ids[0]],false
            );

        $this->assertEquals(0,$this->itemStock($ids[0]));
        $this->assertSame('posted',$this->itemStatus($ids[0]));
    }

    public function test_fractional_piece_count_is_rejected(): void
    {
        [$document,$ids] = $this->prepareRealPostingFixture();

        DB::table('inventory_reconciliation_items')
            ->where('id',$ids[0])->update([
                'actual_quantity' => 2.5,
            ]);

        $before = DB::table('stock_movements')->count();

        try {

            app(ReconciliationApprovalService::class)
                ->approve(
                    $document,$this->actorId,[$ids[0]],false
                );

            $this->fail('Fractional piece count was accepted.');

        } catch (RuntimeException $e) {

            $this->assertSame(
                'Invalid inventory unit precision.',
                $e->getMessage()
            );
        }

        $this->assertEquals(5,$this->itemStock($ids[0]));
        $this->assertSame('counted',$this->itemStatus($ids[0]));

        $this->assertSame(
            $before,
            DB::table('stock_movements')->count()
        );
    }

    public function test_zero_cost_positive_stock_is_rejected(): void
    {
        [$document,$ids] = $this->prepareRealPostingFixture();

        DB::table('inventory_reconciliation_items')
            ->where('id',$ids[0])->update([
                'actual_quantity' => 8,
                'verified_unit_cost' => 0,
            ]);

        $blocked = false;

        try {

            app(ReconciliationApprovalService::class)
                ->approve(
                    $document,$this->actorId,[$ids[0]],false
                );

        } catch (RuntimeException $e) {

            $blocked = true;
        }

        $this->assertTrue($blocked);
        $this->assertEquals(5,$this->itemStock($ids[0]));
        $this->assertSame('counted',$this->itemStatus($ids[0]));
    }



    private function removeInventoryForTest(int $itemId): int
    {
        $productId = (int)DB::table(
            'inventory_reconciliation_items'
        )->where('id',$itemId)->value('product_id');

        DB::table('inventories')
            ->where('location_id',1)
            ->where('product_id',$productId)
            ->delete();

        DB::table('inventory_reconciliation_items')
            ->where('id',$itemId)->update([
                'book_quantity' => 0,
                'book_unit_cost' => 0,
                'actual_quantity' => 12,
                'verified_unit_cost' => 3,
                'movement_watermark' => 0,
                'batch_snapshot' => json_encode([
                    'inventory' => null,
                ]),
            ]);

        return $productId;
    }

    public function test_missing_inventory_is_initialized(): void
    {
        [$document,$ids] = $this->prepareRealPostingFixture();

        $productId = $this->removeInventoryForTest($ids[0]);

        $this->assertFalse(
            DB::table('inventories')
                ->where('location_id',1)
                ->where('product_id',$productId)
                ->exists()
        );

        app(ReconciliationApprovalService::class)
            ->approve(
                $document,$this->actorId,[$ids[0]],false
            );

        $this->assertEquals(12,$this->itemStock($ids[0]));
        $this->assertSame('posted',$this->itemStatus($ids[0]));

        $this->assertEquals(
            3,
            (float)DB::table('inventories')
                ->where('location_id',1)
                ->where('product_id',$productId)
                ->value('unit_cost')
        );

        $this->assertSame(
            1,
            DB::table('stock_movements')
                ->where('product_id',$productId)
                ->count()
        );
    }

    public function test_missing_inventory_initialization_rolls_back(): void
    {
        [$document,$ids] = $this->prepareRealPostingFixture();

        $productId = $this->removeInventoryForTest($ids[0]);

        DB::table('inventory_reconciliation_items')
            ->where('id',$ids[0])
            ->update(['verified_unit_cost' => 0]);

        $blocked = false;

        try {

            app(ReconciliationApprovalService::class)
                ->approve(
                    $document,$this->actorId,[$ids[0]],false
                );

        } catch (RuntimeException $e) {

            $blocked = true;
        }

        $this->assertTrue($blocked);

        $this->assertFalse(
            DB::table('inventories')
                ->where('location_id',1)
                ->where('product_id',$productId)
                ->exists()
        );

        $this->assertSame('counted',$this->itemStatus($ids[0]));

        $this->assertSame(
            0,
            DB::table('stock_movements')
                ->where('product_id',$productId)
                ->count()
        );
    }

    public function test_missing_inventory_with_nonzero_book_is_rejected(): void
    {
        [$document,$ids] = $this->prepareRealPostingFixture();

        $productId = $this->removeInventoryForTest($ids[0]);

        DB::table('inventory_reconciliation_items')
            ->where('id',$ids[0])
            ->update(['book_quantity' => 5]);

        try {

            app(ReconciliationApprovalService::class)
                ->approve(
                    $document,$this->actorId,[$ids[0]],false
                );

            $this->fail('Unsafe baseline accepted.');

        } catch (RuntimeException $e) {

            $this->assertSame(
                'Unsafe missing inventory baseline.',
                $e->getMessage()
            );
        }

        $this->assertFalse(
            DB::table('inventories')
                ->where('location_id',1)
                ->where('product_id',$productId)
                ->exists()
        );
    }



    public function test_tracked_batch_weighted_revaluation(): void
    {
        [$document,$ids] = $this->prepareRealPostingFixture();

        $itemId = $ids[0];

        $productId = DB::table(
            'inventory_reconciliation_items'
        )->where('id',$itemId)->value('product_id');

        DB::table('products')
            ->where('id',$productId)
            ->update([
                'tracks_batch' => true,
                'tracks_expiry' => true,
            ]);

        DB::table('inventories')
            ->where('location_id',1)
            ->where('product_id',$productId)
            ->update([
                'quantity' => 20,
                'unit_cost' => 3,
            ]);

        foreach ([
            ['A',2,5],
            ['B',4,10],
        ] as [$number,$cost,$actual]) {

            $batchId = DB::table(
                'inventory_batches'
            )->insertGetId([
                'product_id' => $productId,
                'location_id' => 1,
                'batch_number' => $number,
                'received_quantity' => 10,
                'available_quantity' => 10,
                'unit_cost' => $cost,
                'base_unit_cost' => $cost,
                'manufacturing_date' => now()
                    ->subDays(5)->toDateString(),
                'expiry_date' => now()
                    ->addMonths(3)->toDateString(),
                'created_at' => now(),
                'updated_at' => now(),
            ]);

            $batch = DB::table('inventory_batches')
                ->where('id',$batchId)->first();

            DB::table(
                'inventory_reconciliation_batches'
            )->insert([
                'reconciliation_item_id' => $itemId,
                'existing_batch_id' => $batchId,
                'batch_number' => $number,
                'actual_quantity' => $actual,
                'verified_unit_cost' => $cost,
                'manufacturing_date' =>
                    $batch->manufacturing_date,
                'expiry_date' => $batch->expiry_date,
                'condition' => 'verified',
                'created_at' => now(),
                'updated_at' => now(),
            ]);
        }

        $snapshot = DB::table('inventory_batches')
            ->where('location_id',1)
            ->where('product_id',$productId)
            ->orderBy('id')->get();

        DB::table('inventory_reconciliation_items')
            ->where('id',$itemId)
            ->update([
                'book_quantity' => 20,
                'book_unit_cost' => 3,
                'actual_quantity' => 15,
                'verified_unit_cost' => '3.3333',
                'batch_snapshot' => json_encode($snapshot),
                'deferred_snapshot' => json_encode([]),
                'movement_watermark' => 0,
            ]);

        app(ReconciliationApprovalService::class)
            ->approve(
                $document,$this->actorId,[$itemId],false
            );

        $stock = DB::table('inventories')
            ->where('location_id',1)
            ->where('product_id',$productId)
            ->first();

        $this->assertEquals(15,(float)$stock->quantity);

        $this->assertEqualsWithDelta(
            3.3333,(float)$stock->unit_cost,0.00001
        );

        $this->assertEquals(
            5,
            (float)DB::table('inventory_batches')
                ->where('product_id',$productId)
                ->where('batch_number','A')
                ->value('available_quantity')
        );

        $this->assertEquals(
            10,
            (float)DB::table('inventory_batches')
                ->where('product_id',$productId)
                ->where('batch_number','B')
                ->value('available_quantity')
        );

        $this->assertSame(
            'posted',$this->itemStatus($itemId)
        );

        $this->assertSame(
            1,
            DB::table('stock_movements')
                ->where('product_id',$productId)
                ->count()
        );

        $valuation = DB::table(
            'inventory_reconciliation_valuations'
        )->where('reconciliation_item_id',$itemId)
         ->first();

        $this->assertNotNull($valuation);

        $this->assertEqualsWithDelta(
            4.9995,
            (float)$valuation->value_difference,
            0.00001
        );
    }



    public function test_stale_approval_revision_is_rejected(): void
    {
        [$document,$ids] = $this->prepareRealPostingFixture();

        $itemId = $ids[0];

        $revision = (int)DB::table(
            'inventory_reconciliation_items'
        )->where('id',$itemId)->value('revision');

        DB::table('inventory_reconciliation_items')
            ->where('id',$itemId)
            ->update([
                'revision' => $revision + 1,
            ]);

        try {
            app(ReconciliationApprovalService::class)
                ->approve(
                    $document,
                    $this->actorId,
                    [$itemId],
                    false,
                    [],
                    [$itemId => $revision]
                );

            $this->fail('Stale approval accepted.');

        } catch (RuntimeException $e) {

            $this->assertStringContainsString(
                'changed. Reload and review.',
                $e->getMessage()
            );
        }

        $this->assertEquals(5,$this->itemStock($itemId));
        $this->assertSame('counted',$this->itemStatus($itemId));

        $this->assertSame(
            0,
            DB::table('stock_movements')->count()
        );

        $this->assertSame(
            0,
            DB::table(
                'inventory_reconciliation_valuations'
            )->count()
        );
    }

    public function test_current_approval_revision_is_accepted(): void
    {
        [$document,$ids] = $this->prepareRealPostingFixture();

        $itemId = $ids[0];

        $revision = (int)DB::table(
            'inventory_reconciliation_items'
        )->where('id',$itemId)->value('revision');

        app(ReconciliationApprovalService::class)
            ->approve(
                $document,
                $this->actorId,
                [$itemId],
                false,
                [],
                [$itemId => $revision]
            );

        $this->assertEquals(8,$this->itemStock($itemId));

        $this->assertSame(
            'posted',$this->itemStatus($itemId)
        );

        $this->assertSame(
            $revision + 1,
            (int)DB::table(
                'inventory_reconciliation_items'
            )->where('id',$itemId)->value('revision')
        );
    }



    public function test_removed_deferred_snapshot_blocks_approval(): void
    {
        [$document,$ids] = $this->prepareRealPostingFixture();

        $itemId = $ids[0];

        DB::table('inventory_reconciliation_items')
            ->where('id',$itemId)
            ->update([
                'deferred_snapshot' => json_encode([
                    [
                        'id' => 999999,
                        'revision' => 1,
                        'consumed_quantity' => '2.000',
                    ],
                ]),
            ]);

        $before = DB::table('stock_movements')->count();

        try {

            app(ReconciliationApprovalService::class)
                ->approve(
                    $document,
                    $this->actorId,
                    [$itemId],
                    false
                );

            $this->fail(
                'Removed deferred snapshot was accepted.'
            );

        } catch (RuntimeException $e) {

            $this->assertStringContainsString(
                'Deferred consumption changed',
                $e->getMessage()
            );
        }

        $this->assertEquals(
            5,$this->itemStock($itemId)
        );

        $this->assertSame(
            'counted',$this->itemStatus($itemId)
        );

        $this->assertSame(
            $before,
            DB::table('stock_movements')->count()
        );

        $this->assertSame(
            0,
            DB::table(
                'inventory_reconciliation_deferred_settlements'
            )->count()
        );

        $this->assertSame(
            0,
            DB::table(
                'inventory_reconciliation_valuations'
            )->count()
        );
    }

    public function test_null_deferred_snapshot_blocks_approval(): void
    {
        [$document,$ids] = $this->prepareRealPostingFixture();

        $itemId = $ids[0];

        DB::table('inventory_reconciliation_items')
            ->where('id',$itemId)
            ->update([
                'deferred_snapshot' => null,
            ]);

        try {

            app(ReconciliationApprovalService::class)
                ->approve(
                    $document,
                    $this->actorId,
                    [$itemId],
                    false
                );

            $this->fail(
                'Null deferred snapshot was accepted.'
            );

        } catch (RuntimeException $e) {

            $this->assertStringContainsString(
                'valid deferred count snapshot',
                $e->getMessage()
            );
        }

        $this->assertEquals(
            5,$this->itemStock($itemId)
        );

        $this->assertSame(
            'counted',$this->itemStatus($itemId)
        );

        $this->assertSame(
            0,
            DB::table('stock_movements')->count()
        );

        $this->assertSame(
            0,
            DB::table(
                'inventory_reconciliation_deferred_settlements'
            )->count()
        );
    }




    // TISH V483: Real deferred settlement integration.

    private function prepareDeferredPostingFixture(
        string $status = 'completed'
    ): array {

        [$document,$ids] = $this->prepareRealPostingFixture();

        $itemId = $ids[0];

        $productId = (int)DB::table(
            'inventory_reconciliation_items'
        )->where('id',$itemId)->value('product_id');

        $orderId = DB::table('orders')->insertGetId([
            'order_number' => 'REC-'.Str::uuid(),
            'location_id' => 1,
            'created_by' => $this->actorId,
            'status' => $status,
            'created_at' => now(),
            'updated_at' => now(),
        ]);

        $orderItemId = DB::table('order_items')
            ->insertGetId([
                'order_id' => $orderId,
                'product_id' => $productId,
                'product_name' => 'Deferred Test Product',
                'unit_price' => 10,
                'quantity' => 2,
                'line_total' => 20,
                'created_at' => now(),
                'updated_at' => now(),
            ]);

        $consumptionId = DB::table(
            'order_inventory_consumptions'
        )->insertGetId([
            'order_id' => $orderId,
            'order_item_id' => $orderItemId,
            'location_id' => 1,
            'sold_product_id' => $productId,
            'stock_product_id' => $productId,
            'source' => 'product',
            'inventory_mode' => 'pos_deferred',
            'order_quantity' => 2,
            'consumed_quantity' => 2,
            'unit_cost_snapshot' => 0,
            'total_cost_snapshot' => 0,
            'revision' => 0,
            'created_at' => now(),
            'updated_at' => now(),
        ]);

        $snapshot = DB::table(
            'order_inventory_consumptions'
        )->where('id',$consumptionId)->get();

        DB::table('inventory_reconciliation_items')
            ->where('id',$itemId)
            ->update([
                'actual_quantity' => 3,
                'verified_unit_cost' => 2,
                'deferred_quantity' => 2,
                'deferred_snapshot' => json_encode($snapshot),
            ]);

        $confirmed = [
            $itemId => [
                [
                    'consumption_id' => $consumptionId,
                    'pending_quantity' => '2.000',
                ],
            ],
        ];

        return [
            $document,
            $itemId,
            $productId,
            $consumptionId,
            $confirmed,
        ];
    }

    public function test_real_deferred_settlement_no_double_deduction(): void
    {
        [
            $document,
            $itemId,
            $productId,
            $consumptionId,
            $confirmed
        ] = $this->prepareDeferredPostingFixture();

        $deferred = app(
            ReconciliationDeferredService::class
        );

        $this->assertEquals(
            2,
            (float)$deferred->pendingQuantity(1,$productId)
        );

        app(ReconciliationApprovalService::class)
            ->approve(
                $document,
                $this->actorId,
                [$itemId],
                false,
                $confirmed
            );

        $this->assertEquals(
            3,$this->itemStock($itemId)
        );

        $this->assertSame(
            'posted',$this->itemStatus($itemId)
        );

        $this->assertEquals(
            0,
            (float)$deferred->pendingQuantity(1,$productId)
        );

        $settlement = DB::table(
            'inventory_reconciliation_deferred_settlements'
        )->where('consumption_id',$consumptionId)
         ->first();

        $this->assertNotNull($settlement);

        $this->assertEquals(
            2,(float)$settlement->settled_quantity
        );

        $this->assertSame(
            1,
            DB::table('stock_movements')
                ->where('product_id',$productId)
                ->count()
        );

        $this->assertNull(
            DB::table('order_inventory_consumptions')
                ->where('id',$consumptionId)
                ->value('restored_at')
        );
    }

    public function test_deferred_settlement_cannot_be_repeated(): void
    {
        [
            $document,
            $itemId,
            $productId,
            $consumptionId,
            $confirmed
        ] = $this->prepareDeferredPostingFixture();

        $service = app(
            ReconciliationApprovalService::class
        );

        $service->approve(
            $document,
            $this->actorId,
            [$itemId],
            false,
            $confirmed
        );

        $blocked = false;

        try {

            $service->approve(
                $document,
                $this->actorId,
                [$itemId],
                false,
                $confirmed
            );

        } catch (RuntimeException $e) {

            $blocked = true;
        }

        $this->assertTrue($blocked);

        $this->assertEquals(
            3,$this->itemStock($itemId)
        );

        $this->assertSame(
            1,
            DB::table(
                'inventory_reconciliation_deferred_settlements'
            )->count()
        );

        $this->assertSame(
            1,
            DB::table('stock_movements')
                ->where('product_id',$productId)
                ->count()
        );
    }

    public function test_active_order_deferred_settlement_is_blocked(): void
    {
        [
            $document,
            $itemId,
            $productId,
            $consumptionId,
            $confirmed
        ] = $this->prepareDeferredPostingFixture(
            'confirmed'
        );

        try {

            app(ReconciliationApprovalService::class)
                ->approve(
                    $document,
                    $this->actorId,
                    [$itemId],
                    false,
                    $confirmed
                );

            $this->fail(
                'Active order settlement accepted.'
            );

        } catch (RuntimeException $e) {

            $this->assertStringContainsString(
                'Only completed orders',
                $e->getMessage()
            );
        }

        $this->assertEquals(
            5,$this->itemStock($itemId)
        );

        $this->assertSame(
            'counted',$this->itemStatus($itemId)
        );

        $this->assertSame(
            0,
            DB::table(
                'inventory_reconciliation_deferred_settlements'
            )->count()
        );
    }

    public function test_deferred_confirmation_is_required(): void
    {
        [
            $document,
            $itemId,
            $productId,
            $consumptionId,
            $confirmed
        ] = $this->prepareDeferredPostingFixture();

        try {

            app(ReconciliationApprovalService::class)
                ->approve(
                    $document,
                    $this->actorId,
                    [$itemId],
                    false,
                    []
                );

            $this->fail(
                'Unconfirmed settlement accepted.'
            );

        } catch (RuntimeException $e) {

            $this->assertStringContainsString(
                'deferred confirmation required',
                $e->getMessage()
            );
        }

        $this->assertEquals(
            5,$this->itemStock($itemId)
        );

        $this->assertSame(
            0,
            DB::table(
                'inventory_reconciliation_deferred_settlements'
            )->count()
        );
    }

    public function test_deferred_settlement_rolls_back_on_posting_failure(): void
    {
        [
            $document,
            $itemId,
            $productId,
            $consumptionId,
            $confirmed
        ] = $this->prepareDeferredPostingFixture();

        $posting = Mockery::mock(
            ReconciliationPostingService::class
        );

        $posting->shouldReceive('executeUntracked')
            ->once()
            ->andReturnUsing(function () use ($consumptionId) {

                $this->assertTrue(
                    DB::table(
                        'inventory_reconciliation_deferred_settlements'
                    )->where(
                        'consumption_id',$consumptionId
                    )->exists()
                );

                throw new RuntimeException(
                    'Forced failure after deferred settlement.'
                );
            });

        $service = new ReconciliationApprovalService(
            $posting
        );

        try {

            $service->approve(
                $document,
                $this->actorId,
                [$itemId],
                false,
                $confirmed
            );

            $this->fail(
                'Posting failure was ignored.'
            );

        } catch (RuntimeException $e) {

            $this->assertSame(
                'Forced failure after deferred settlement.',
                $e->getMessage()
            );
        }

        $this->assertEquals(
            5,$this->itemStock($itemId)
        );

        $this->assertSame(
            'counted',$this->itemStatus($itemId)
        );

        $this->assertSame(
            0,
            DB::table(
                'inventory_reconciliation_deferred_settlements'
            )->count()
        );

        $this->assertEquals(
            2,
            (float)app(
                ReconciliationDeferredService::class
            )->pendingQuantity(1,$productId)
        );

        $this->assertSame(
            0,
            DB::table('stock_movements')->count()
        );
    }


}
