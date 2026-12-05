<?php

use App\Services\Wifi\VoucherService;
use App\Services\Wifi\WifiSessionService;
use App\Services\Wifi\WifiTableResolver;
use CodeIgniter\Test\CIUnitTestCase;
use CodeIgniter\Test\DatabaseTestTrait;
use Tests\Support\WifiTestFixtures;

/**
 * A restaurant must never see, count, block or validate another tenant's data.
 *
 * @internal
 */
final class WifiTenantIsolationTest extends CIUnitTestCase
{
    use DatabaseTestTrait;
    use WifiTestFixtures;

    protected $migrateOnce = true;

    protected function tearDown(): void
    {
        $this->tearDownFixtures();
        parent::tearDown();
    }

    public function testSessionLookupIsScopedToRestaurantAndBranch(): void
    {
        $a  = $this->createTenant();
        $b  = $this->createTenant();
        $a2 = $this->createBranch($a['restaurant_id'], 'T2');

        $ref  = $this->insertSession($a, ['session_ref' => 'wfs_isolation_a']);
        $wifi = new WifiSessionService();

        $this->assertNotNull($wifi->sessionByRef($a['restaurant_id'], $a['branch_id'], $ref));
        $this->assertNull($wifi->sessionByRef($b['restaurant_id'], $b['branch_id'], $ref));
        $this->assertNull($wifi->sessionByRef($a['restaurant_id'], $a2['branch_id'], $ref));
    }

    public function testStatsOnlyCountTheSelectedBranch(): void
    {
        $a  = $this->createTenant();
        $a2 = $this->createBranch($a['restaurant_id'], 'T2');
        $b  = $this->createTenant();

        $this->insertSession($a, ['session_ref' => 'wfs_stats_a1']);
        $this->insertSession($a, ['session_ref' => 'wfs_stats_a2']);
        $this->insertSession([
            'restaurant_id' => $a['restaurant_id'],
            'branch_id'     => $a2['branch_id'],
            'table_id'      => $a2['table_id'],
        ], ['session_ref' => 'wfs_stats_a_branch2']);
        $this->insertSession($b, ['session_ref' => 'wfs_stats_b']);

        $wifi  = new WifiSessionService();
        $today = date('Y-m-d');

        $branchOne = $wifi->stats($a['restaurant_id'], $a['branch_id'], $today, $today);
        $branchTwo = $wifi->stats($a['restaurant_id'], $a2['branch_id'], $today, $today);
        $tenantB   = $wifi->stats($b['restaurant_id'], $b['branch_id'], $today, $today);

        $this->assertSame(2, $branchOne['total_connections']);
        $this->assertSame(1, $branchTwo['total_connections']);
        $this->assertSame(1, $tenantB['total_connections']);
    }

    public function testVoucherValidationIsBranchScoped(): void
    {
        $a  = $this->createTenant();
        $a2 = $this->createBranch($a['restaurant_id'], 'T2');

        $vouchers = new VoucherService();
        $voucher  = $vouchers->create($a['restaurant_id'], $a['branch_id'], ['max_uses' => 1]);

        $this->assertTrue($vouchers->validate($voucher['code'], $a['restaurant_id'], $a['branch_id'])['ok']);
        $this->assertFalse($vouchers->validate($voucher['code'], $a['restaurant_id'], $a2['branch_id'])['ok']);
    }

    public function testBlockedDeviceDoesNotAffectAnotherBranch(): void
    {
        $a  = $this->createTenant();
        $a2 = $this->createBranch($a['restaurant_id'], 'T2');
        $settingsA  = $this->enableWifi($a);
        $settingsA2 = $this->enableWifi([
            'restaurant_id' => $a['restaurant_id'],
            'branch_id'     => $a2['branch_id'],
        ]);

        $mac  = 'AA:BB:CC:DD:EE:01';
        $wifi = new WifiSessionService();

        $blocked = $wifi->block($a['restaurant_id'], $a['branch_id'], $mac, 'Testing isolation');
        $this->assertTrue($blocked['ok'], $blocked['message']);

        $atBlockedBranch = $wifi->eligibility($a['restaurant_id'], $a['branch_id'], $settingsA, $mac);
        $atOtherBranch   = $wifi->eligibility($a['restaurant_id'], $a2['branch_id'], $settingsA2, $mac);

        $this->assertSame('blocked', $atBlockedBranch['code']);
        $this->assertTrue($atOtherBranch['allowed']);
    }

    public function testTableResolverUsesTheExistingOrderingQrToken(): void
    {
        $tenant = $this->createTenant();

        $resolved = (new WifiTableResolver())->resolve($tenant['qr_token']);

        $this->assertNotNull($resolved);
        $this->assertSame($tenant['restaurant_id'], (int) $resolved['restaurant_id']);
        $this->assertSame($tenant['branch_id'], (int) $resolved['branch_id']);
        $this->assertSame($tenant['table_id'], (int) $resolved['id']);
        $this->assertSame(1, (int) $resolved['allow_guest_wifi']);
    }

    public function testUnknownQrTokenDoesNotResolve(): void
    {
        $this->assertNull((new WifiTableResolver())->resolve('does-not-exist'));
        $this->assertNull((new WifiTableResolver())->resolve(''));
    }
}
