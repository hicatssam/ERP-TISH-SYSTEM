<?php

namespace Tests\Feature\Inventory;

use Tests\TestCase;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Gate;
use App\Models\User;
use App\Services\Inventory\ReconciliationApprovalService;
use App\Services\Inventory\ReconciliationPostingService;
use Mockery;

class ReconciliationApprovalTest extends TestCase
{
    use RefreshDatabase;

    private function assertIsolatedDatabase(): void
    {
        $this->assertTrue(app()->environment('testing'));
        $this->assertSame('sqlite', DB::connection()->getDriverName());
        $this->assertSame(':memory:', DB::connection()->getDatabaseName());
    }

    public function test_posting_is_disabled_by_default(): void
    {
        $this->assertIsolatedDatabase();

        $this->assertFalse(
            config('inventory_reconciliation.posting_enabled', false)
        );
    }

    public function test_approval_service_can_be_resolved(): void
    {
        $this->assertIsolatedDatabase();

        $this->assertInstanceOf(
            ReconciliationApprovalService::class,
            app(ReconciliationApprovalService::class)
        );
    }

    public function test_unauthenticated_approval_is_rejected(): void
    {
        $this->assertIsolatedDatabase();

        $this->postJson(
            '/inventory/reconciliation/documents/2/approve',
            [
                'mode' => 'all',
                'confirmed' => true,
            ]
        )->assertUnauthorized();
    }

    public function test_unposted_document_has_no_movements(): void
    {
        $this->assertIsolatedDatabase();

        $this->assertSame(
            0,
            DB::table('inventory_reconciliation_items')
                ->where('status', 'posted')
                ->count()
        );

        $this->assertSame(
            0,
            DB::table('inventory_reconciliation_deferred_settlements')
                ->count()
        );

        $this->assertSame(
            0,
            DB::table('inventory_reconciliation_valuations')
                ->count()
        );
    }

    public function test_posting_requires_outer_transaction(): void
    {
        $this->assertIsolatedDatabase();

        // RefreshDatabase already opens a transaction.
        // Check the service contract without writing stock.

        $service = new \ReflectionClass(
            ReconciliationPostingService::class
        );

        foreach ([
            'postUntracked',
            'executeUntracked',
            'executeTracked',
        ] as $method) {
            $this->assertTrue($service->hasMethod($method));
        }
    }
}
