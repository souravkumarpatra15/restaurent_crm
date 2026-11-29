<?php

namespace Tests\Unit;

use App\Models\PaymentRequestModel;
use App\Services\EmailService;
use CodeIgniter\Test\CIUnitTestCase;

/** Regressions for the production subscription-payment errors of 2026-11-29. */
class SubscriptionPaymentFixesTest extends CIUnitTestCase
{
    public function testPaymentRequestModelHasNoInvalidUpdateCallback(): void
    {
        $model = new PaymentRequestModel();
        $property = new \ReflectionProperty($model, 'beforeUpdate');
        $property->setAccessible(true);
        $this->assertSame([], $property->getValue($model));
    }

    public function testEmailServiceDoesNotCallRemovedHeadingHelper(): void
    {
        $source = file_get_contents(APPPATH . 'Services/EmailService.php');
        $this->assertStringNotContainsString('heading(', $source);
    }

    public function testCurlRequestServiceAcceptsTimeoutOptions(): void
    {
        $client = \Config\Services::curlrequest(['timeout' => 30], null, null, false);
        $this->assertInstanceOf(\CodeIgniter\HTTP\CURLRequest::class, $client);
    }

    public function testBillingViewsLoadRazorpayCheckoutScript(): void
    {
        foreach (['index.php', 'history.php'] as $file) {
            $view = file_get_contents(APPPATH . 'Views/admin/billing/' . $file);
            $this->assertStringContainsString('checkout.razorpay.com/v1/checkout.js', $view);
            $this->assertStringContainsString("typeof Razorpay === 'undefined'", $view);
            $this->assertStringContainsString("'X-CSRF-TOKEN'", $view);
        }
    }
}
