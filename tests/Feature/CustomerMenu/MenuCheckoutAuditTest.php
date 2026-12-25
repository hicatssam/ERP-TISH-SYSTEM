<?php

namespace Tests\Feature\CustomerMenu;

use PHPUnit\Framework\Attributes\Test;
use Tests\TestCase;

class MenuCheckoutAuditTest extends TestCase
{
    use \Tests\Concerns\ReadsCustomerMenuStylesheets;

    #[Test]
    public function checkout_requires_a_configured_payment_account_before_submission(): void
    {
        $view = $this->menuPage('checkout/checkout');

        $this->assertStringContainsString('id="paymentAccountSelect" aria-required="true"', $view);
        $this->assertStringContainsString('configuredAccounts.length > 0', $view);
        $this->assertStringContainsString('اختر حساب الدفع أو التحويل قبل تأكيد الطلب.', $view);
        // Several proofs can be attached; every preview is released.
        $this->assertStringContainsString('tishProofUrls.push(url)', $view);
        $this->assertStringContainsString('tishProofUrls.forEach(url => URL.revokeObjectURL(url))', $view);
    }

    #[Test]
    public function product_variant_photos_reset_and_complete_the_image_skeleton(): void
    {
        $detail = $this->menuPage('product');
        $loader = file_get_contents(public_path('assets/js/customer-menu/tish-visuals.js'));

        $this->assertStringContainsString('tish:product-image-changed', $detail);
        $this->assertStringContainsString("document.addEventListener('tish:product-image-changed'", $loader);
        $this->assertStringContainsString('refreshImage(img, frame)', $loader);
        $this->assertStringContainsString("img.addEventListener('load'", $loader);
        $this->assertStringContainsString("img.addEventListener('error'", $loader);
        $this->assertStringContainsString("frame.classList.remove('tish-image-loading')", $loader);
    }
    #[Test]
    public function my_orders_uses_bounded_status_refresh_without_overlapping_batches(): void
    {
        $view = $this->menuPage('my-orders');
        $this->assertStringContainsString('refreshingStatuses', $view);
        $this->assertStringContainsString('Math.min(4,rows.length)', $view);
        $this->assertStringContainsString('setInterval(refreshStatuses,20000)', $view);
        $this->assertStringContainsString("document.addEventListener('visibilitychange'", $view);
    }

}
