<?php

namespace Tests\Feature\Inventory;

use Tests\TestCase;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\DB;
use App\Services\Inventory\ReconciliationApprovalService;
use App\Services\Inventory\ReconciliationPostingService;
use RuntimeException;

class ReconciliationApprovalFlowTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();

        $this->assertTrue(app()->environment('testing'));
        $this->assertSame('sqlite', DB::connection()->getDriverName());
        $this->assertSame(':memory:', DB::connection()->getDatabaseName());
    }

    public function test_approval_service_cannot_bypass_disabled_switch(): void
    {
        config(['inventory_reconciliation.posting_enabled' => false]);

        $this->expectException(RuntimeException::class);

        $this->expectExceptionMessage(
            'Inventory reconciliation posting is disabled.'
        );

        app(ReconciliationApprovalService::class)
            ->approve(1, 1, [], true);
    }

    public function test_untracked_executor_cannot_bypass_disabled_switch(): void
    {
        config(['inventory_reconciliation.posting_enabled' => false]);

        $this->expectException(RuntimeException::class);

        $this->expectExceptionMessage(
            'Inventory reconciliation posting is disabled.'
        );

        app(ReconciliationPostingService::class)
            ->executeUntracked(1, 1, 1);
    }

    public function test_tracked_executor_cannot_bypass_disabled_switch(): void
    {
        config(['inventory_reconciliation.posting_enabled' => false]);

        $this->expectException(RuntimeException::class);

        $this->expectExceptionMessage(
            'Inventory reconciliation posting is disabled.'
        );

        app(ReconciliationPostingService::class)
            ->executeTracked(1, 1, 1);
    }

    public function test_reconciliation_ledger_transaction_rolls_back(): void
    {
        $before = DB::table('inventory_reconciliations')->count();

        try {

            DB::transaction(function () {

                DB::table('inventory_reconciliations')->insert([
                    'token' => (string)\Illuminate\Support\Str::uuid(),
                    'location_id' => 1,
                    'created_by' => 1,
                    'status' => 'draft',
                    'revision' => 1,
                    'created_at' => now(),
                    'updated_at' => now(),
                ]);

                throw new RuntimeException('Forced rollback');

            });

            $this->fail('Expected rollback exception.');

        } catch (RuntimeException $e) {

            $this->assertSame(
                'Forced rollback',
                $e->getMessage()
            );
        }

        $this->assertSame(
            $before,
            DB::table('inventory_reconciliations')->count()
        );
    }
}
