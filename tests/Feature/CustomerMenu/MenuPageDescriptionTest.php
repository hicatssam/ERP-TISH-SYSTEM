<?php

namespace Tests\Feature\CustomerMenu;

use App\Models\Location;
use App\Models\SystemSetting;
use Illuminate\Foundation\Testing\RefreshDatabase;
use PHPUnit\Framework\Attributes\Test;
use Tests\TestCase;

class MenuPageDescriptionTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();
        Location::query()->create(['name' => 'فرع', 'code' => 'B01', 'type' => 'branch', 'is_active' => true]);
    }

    #[Test]
    public function every_language_has_its_own_description(): void
    {
        foreach (['customer-menu.show', 'customer-menu.products'] as $page) {
            $this->get(route($page, ['B01', 'lang' => 'ar']))->assertOk()
                ->assertSee('<meta name="description" content="تصفّح منيو', false);
            $this->get(route($page, ['B01', 'lang' => 'en']))->assertOk()
                ->assertSee('<meta name="description" content="Browse the', false);
        }
    }

    #[Test]
    public function the_home_heading_is_never_empty(): void
    {
        SystemSetting::set('customer_menu_title', '');

        $html = $this->get(route('customer-menu.show', 'B01'))->assertOk()->getContent();
        preg_match('/reference-home-copy[^>]*>\s*<h1([^>]*)>(.*?)<\/h1>/u', $html, $heading);
        $this->assertNotSame('', trim($heading[2] ?? ''));
        // For screen readers and search engines only: the customer sees no text the manager did not write.
        $this->assertStringContainsString('tish-drive-hero-sr', $heading[1]);
    }
}
