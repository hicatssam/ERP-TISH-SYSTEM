<?php

namespace Tests\Feature\Restaurant;

use App\Models\User;
use App\Services\Restaurant\Hospitality\HospitalityPolicy;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Spatie\Permission\Models\Permission;
use Spatie\Permission\PermissionRegistrar;
use Symfony\Component\HttpKernel\Exception\HttpExceptionInterface;
use Tests\TestCase;

class PosHospitalityAuthorizationTest extends TestCase
{
    use RefreshDatabase;

    private const MODES = [
        'append_item',
        'convert_item',
        'convert_order',
    ];

    private function actor(): User
    {
        $user = User::factory()->create();

        foreach ([
            'restaurant_pos.use',
            'orders.create',
            'restaurant_pos.complimentary.create',
        ] as $code) {
            $user->givePermissionTo(
                Permission::findOrCreate($code, 'web')
            );
        }

        return $user->fresh();
    }

    private function assertDenied(
        User $actor,
        string $mode
    ): void {
        try {
            app(HospitalityPolicy::class)->authorize(
                $actor->fresh(),
                'QA security verification',
                $mode
            );

            $this->fail(
                'Unauthorized operation accepted: '.$mode
            );
        } catch (HttpExceptionInterface $exception) {
            $this->assertSame(
                403,
                $exception->getStatusCode()
            );
        }
    }

    public function test_legacy_permission_does_not_bypass_new_permissions(): void
    {
        $actor = $this->actor();

        $this->assertFalse($actor->isAdmin());

        foreach (self::MODES as $mode) {
            $this->assertDenied($actor, $mode);
        }
    }

    public function test_each_operation_requires_its_own_permission(): void
    {
        $actor = $this->actor();

        foreach (self::MODES as $selected) {
            $code = 'restaurant_pos.hospitality.'.$selected;

            $actor->givePermissionTo($code);

            app(PermissionRegistrar::class)
                ->forgetCachedPermissions();

            foreach (self::MODES as $mode) {
                if ($mode === $selected) {
                    $this->assertSame(
                        'QA security verification',
                        app(HospitalityPolicy::class)->authorize(
                            $actor->fresh(),
                            'QA security verification',
                            $mode
                        )
                    );
                } else {
                    $this->assertDenied($actor, $mode);
                }
            }

            $actor->revokePermissionTo($code);

            app(PermissionRegistrar::class)
                ->forgetCachedPermissions();

            $this->assertDenied($actor, $selected);
        }
    }

    public function test_pos_access_remains_mandatory(): void
    {
        $actor = $this->actor();

        $actor->givePermissionTo(
            'restaurant_pos.hospitality.append_item'
        );

        $actor->revokePermissionTo(
            'restaurant_pos.use'
        );

        $this->assertDenied($actor, 'append_item');
    }

    public function test_order_creation_access_remains_mandatory(): void
    {
        $actor = $this->actor();

        $actor->givePermissionTo(
            'restaurant_pos.hospitality.convert_order'
        );

        $actor->revokePermissionTo('orders.create');

        $this->assertDenied($actor, 'convert_order');
    }
}
