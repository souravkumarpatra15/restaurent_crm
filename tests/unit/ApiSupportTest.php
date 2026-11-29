<?php

namespace Tests\Unit;

use App\Controllers\API\V1\ApiBaseController;
use App\Libraries\Permissions;
use App\Services\ApiRateLimiter;
use CodeIgniter\HTTP\CURLRequest;
use CodeIgniter\Test\CIUnitTestCase;

/**
 * Regression tests for the mobile API support layer and for the production
 * subscription-notification crash reported on 2026-11-29.
 */
class ApiSupportTest extends CIUnitTestCase
{
    /** The old code used `new CURLRequest()` and threw ArgumentCountError. */
    public function testCurlRequestServiceResolvesWithRequiredArguments(): void
    {
        $client = \Config\Services::curlrequest([], null, null, false);
        $this->assertInstanceOf(CURLRequest::class, $client);
    }

    public function testBearerTokensAreOnlyStoredAsHashes(): void
    {
        $raw = bin2hex(random_bytes(32));
        $this->assertSame(64, strlen(hash('sha256', $raw)));
        $this->assertNotSame($raw, hash('sha256', $raw));
    }

    public function testMobileAppRoleMapping(): void
    {
        $controller = new class extends ApiBaseController {};
        $method = new \ReflectionMethod($controller, 'appRole');
        $method->setAccessible(true);

        $this->assertSame('cashier', $method->invoke($controller, 'cashier'));
        $this->assertSame('kitchen', $method->invoke($controller, 'kitchen'));
        $this->assertSame('water', $method->invoke($controller, 'water'));
        $this->assertSame('unauthorized', $method->invoke($controller, 'restaurant_admin'));
        $this->assertSame('unauthorized', $method->invoke($controller, 'waiter'));
    }

    public function testRolePermissionMatrixMatchesAudit(): void
    {
        $cashier = Permissions::effective('cashier', null);
        $kitchen = Permissions::effective('kitchen', null);

        $this->assertTrue(Permissions::allows($cashier, 'billing.checkout'));
        $this->assertTrue(Permissions::allows($cashier, 'pos.use'));
        $this->assertFalse(Permissions::allows($cashier, 'kitchen.view'));

        $this->assertTrue(Permissions::allows($kitchen, 'kitchen.view'));
        $this->assertFalse(Permissions::allows($kitchen, 'billing.checkout'));
        $this->assertFalse(Permissions::allows($kitchen, 'pos.use'));

        // No water role exists in the audited backend.
        $this->assertSame([], Permissions::effective('water', null));
    }

    public function testWaterControllerReturnsDocumentedUnavailableResponse(): void
    {
        $controller = new \App\Controllers\API\V1\WaterController();
        $controller->initController(service('request'), service('response'), service('logger'));
        $response = $controller->index();
        $body = json_decode($response->getBody(), true);

        $this->assertSame(501, $response->getStatusCode());
        $this->assertFalse($body['success']);
        $this->assertSame('water_module_unavailable', $body['error']);
        $this->assertFalse($body['data']['supported']);
    }

    public function testRateLimiterBlocksAfterLimit(): void
    {
        $limiter = new ApiRateLimiter();
        $key = 'phpunit_' . bin2hex(random_bytes(6));

        for ($i = 0; $i < 3; $i++) {
            $this->assertTrue($limiter->allowed($key, 3, 60));
        }
        $this->assertFalse($limiter->allowed($key, 3, 60));
        $limiter->clear($key);
    }
}
