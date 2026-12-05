<?php

use App\Services\Wifi\WifiPlanGate;
use CodeIgniter\Test\CIUnitTestCase;
use CodeIgniter\Test\DatabaseTestTrait;
use Tests\Support\WifiTestFixtures;

/**
 * Guest Wi-Fi is a SaaS feature and must fail closed.
 *
 * @internal
 */
final class WifiPlanGateTest extends CIUnitTestCase
{
    use DatabaseTestTrait;
    use WifiTestFixtures;

    protected $migrateOnce = true;

    protected function tearDown(): void
    {
        $this->tearDownFixtures();
        parent::tearDown();
    }

    public function testPlanWithFeatureDisabledIsBlocked(): void
    {
        $tenant = $this->createTenant(false);

        $this->assertFalse((new WifiPlanGate())->enabled($tenant['restaurant_id']));
    }

    public function testPlanWithFeatureEnabledIsAllowed(): void
    {
        $tenant = $this->createTenant(true);

        $this->assertTrue((new WifiPlanGate())->enabled($tenant['restaurant_id']));
    }

    public function testUnknownRestaurantFailsClosed(): void
    {
        $this->assertFalse((new WifiPlanGate())->enabled(999999999));
    }
}
