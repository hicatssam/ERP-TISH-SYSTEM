<?php

namespace Tests\Feature;

use App\Models\Module;
use App\Models\User;
use App\Services\ModuleService;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Spatie\Permission\Models\Role;
use Tests\TestCase;

class BackgroundChecksKeepMessagesTest extends TestCase
{
    use RefreshDatabase;

    public function test_the_message_of_a_save_waits_for_its_page(): void
    {
        $user = User::factory()->create();
        $user->assignRole(Role::findOrCreate('Admin', 'web'));
        Module::query()->create(['code' => 'chat', 'name' => 'Chat', 'type' => 'core', 'is_active' => true]);
        app(ModuleService::class)->invalidate();
        $checks = [route('chat.unread-count'), route('notifications.count'), route('notifications.check-new')];
        $this->actingAs($user);

        // As a save leaves it: written for the next request, with what was typed.
        $this->withSession(['success' => 'تم الحفظ', '_old_input' => ['name' => 'typed'], '_flash' => ['old' => ['success', '_old_input'], 'new' => []]]);
        foreach ($checks as $check) {
            $this->getJson($check)->assertOk();
        }
        $this->get(route('notifications.index'))->assertOk()->assertSee('تم الحفظ')->assertSessionMissing(['success', '_old_input']);

        // And it is shown once.
        $this->getJson($checks[0])->assertOk();
        $this->get(route('notifications.index'))->assertOk()->assertDontSee('تم الحفظ');
    }
}
