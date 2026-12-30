<?php

namespace Tests\Feature;

use App\Models\Category;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Storage;
use PHPUnit\Framework\Attributes\Test;
use Spatie\Permission\Models\Role;
use Tests\TestCase;

/** Addresses that answered with an error page until 30 December 2026. */
class PagesThatUsedToFailTest extends TestCase
{
    use RefreshDatabase;

    #[Test]
    public function left_over_addresses_lead_somewhere_real(): void
    {
        foreach (['/about', '/services', '/details', '/contact'] as $old) {
            $this->get($old)->assertRedirect('/menu');
        }
        $admin = User::factory()->create(['must_change_password' => false]);
        $admin->assignRole(Role::findOrCreate('Admin', 'web'));
        $category = Category::query()->create(['name' => 'سندويشات', 'name_ar' => 'سندويشات', 'slug' => 'sandwiches', 'type' => 'product', 'is_active' => true]);
        $this->actingAs($admin)->get(route('categories.show', $category))->assertRedirect(route('products.index', ['category_id' => $category->id]));
        $this->actingAs($admin)->get('/orders/live/list')->assertNotFound();
    }

    #[Test]
    public function transfer_slips_are_not_kept_in_the_public_folder(): void
    {
        foreach (['Http/Controllers/Finance/CustomerAccountController', 'Services/PayrollSettlementService', 'Services/EmployeeAdvanceRepaymentService'] as $file) {
            $this->assertDoesNotMatchRegularExpression("/proof'?\)?->store\([^)]*'public'\)/", file_get_contents(app_path($file.'.php')), $file);
        }
        $this->assertStringNotContainsString(public_path(), Storage::disk('local')->path('payroll'));
    }
}
