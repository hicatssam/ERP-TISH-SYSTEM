<?php

namespace Tests\Feature\CustomerMenu;

use PHPUnit\Framework\Attributes\Test;
use Tests\TestCase;

class BrandWatermarkIntegrationTest extends TestCase
{
    use \Tests\Concerns\ReadsCustomerMenuStylesheets;

    #[Test]
    public function watermark_uses_configured_logo_and_does_not_intercept_interactions(): void
    {
        $watermark = $this->menuPage('partials/brand-watermark');
        $css = $this->menuPage('partials/styles');
        $home = $this->menuPage('show');
        $menu = $this->menuPage('products');

        $this->assertStringContainsString("\$branding['logo']", $watermark);
        $this->assertStringContainsString("customer-menu.partials.brand-watermark", $home);
        $this->assertStringContainsString("customer-menu.partials.brand-watermark", $menu);
        $this->assertStringContainsString('pointer-events:none', $css);
        $this->assertStringContainsString('cmWatermarkDrift', $css);
        $this->assertStringContainsString('prefers-reduced-motion:reduce', $css);
    }
}
