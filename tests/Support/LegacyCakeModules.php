<?php

namespace Tests\Support;

use App\Http\Middleware\BlockLegacyBakeryRoutes;

/**
 * The cake and bakery pages are retired in Tish and answer 404 in the running
 * application (see TishRetiredCakeRoutesTest). Their code is still shared with
 * the sister project, so these suites switch that one middleware off, for the
 * test only, to keep covering it.
 */
trait LegacyCakeModules
{
    protected function setUpLegacyCakeModules(): void
    {
        $this->withoutMiddleware(BlockLegacyBakeryRoutes::class);
    }

    /** A retired report must be closed on every entry point, for everyone. */
    protected function assertReportRetired(\App\Models\User $user, array $params): void
    {
        $this->assertFalse(\App\Support\ActivityModules::reportAllowed($params['type']));
        $this->actingAs($user);

        foreach (['reports.show', 'reports.count', 'reports.print', 'reports.export.pdf', 'reports.export.xlsx'] as $name) {
            $this->get(route($name, $params))->assertNotFound();
        }
    }
}
