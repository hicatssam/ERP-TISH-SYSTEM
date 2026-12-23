<?php

namespace Tests\Unit;

use App\Support\ActivityModules;
use PHPUnit\Framework\TestCase;

final class TishRetiredCakeModulesTest extends TestCase
{
    public function test_cake_and_bakery_are_retired(): void
    {
        $this->assertContains(
            'cake_orders',
            ActivityModules::retiredCodes()
        );

        $this->assertContains(
            'bakery',
            ActivityModules::retiredCodes()
        );
    }

    public function test_retired_permissions_are_denied(): void
    {
        foreach ([
            'cake_orders.view',
            'cake_orders.create',
            'cake_orders.manage',
            'showroom_cake_requests.view',
            'showroom_cake_requests.create',
            'showroom_cake_daily_reports.view',
            'showroom_sweets_requests.view',
            'showroom_daily_reports.view',
            'dashboard.cake_orders',
            'dashboard.cake_pipeline',
        ] as $permission) {
            $this->assertTrue(
                ActivityModules::retiredPermission($permission),
                $permission
            );

            $this->assertFalse(
                ActivityModules::permissionEnabled($permission),
                $permission
            );
        }
    }

    public function test_restaurant_permissions_are_not_retired(): void
    {
        foreach ([
            'restaurant_pos.use',
            'restaurant_pos.payments.cash',
            'restaurant_pos.payments.electronic',
            'restaurant_pos.kitchen.print',
            'restaurant_pos.drafts.update',
            'restaurant_tables.close_session',
            'recipes.view',
            'production.view',
            'inventory.view',
            'quality_control.view',
        ] as $permission) {
            $this->assertFalse(
                ActivityModules::retiredPermission($permission),
                $permission
            );
        }
    }

    public function test_retired_reports_are_denied(): void
    {
        foreach ([
            'cake-orders',
            'cake-production',
            'showroom-cake',
            'showroom-sweets',
            'tomorrow-preparation',
            'showroom-daily',
        ] as $report) {
            $this->assertFalse(
                ActivityModules::reportAllowed($report),
                $report
            );
        }
    }
}
