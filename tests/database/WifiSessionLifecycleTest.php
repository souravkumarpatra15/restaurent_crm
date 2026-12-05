<?php

use App\Libraries\Wifi\Dto\GuestAuthRequest;
use App\Services\Wifi\VoucherService;
use App\Services\Wifi\WifiSessionService;
use CodeIgniter\Test\CIUnitTestCase;
use CodeIgniter\Test\DatabaseTestTrait;
use Tests\Support\WifiTestFixtures;

/**
 * Session lifecycle: authorisation, expiry, limits and honest failures.
 *
 * @internal
 */
final class WifiSessionLifecycleTest extends CIUnitTestCase
{
    use DatabaseTestTrait;
    use WifiTestFixtures;

    protected $migrateOnce = true;

    protected function tearDown(): void
    {
        $this->tearDownFixtures();
        parent::tearDown();
    }

    public function testVoucherProviderStartsAnActiveSessionAndConsumesTheVoucher(): void
    {
        $tenant   = $this->createTenant();
        $settings = $this->enableWifi($tenant);

        $voucher = (new VoucherService())->create($tenant['restaurant_id'], $tenant['branch_id'], ['max_uses' => 1]);
        $wifi    = new WifiSessionService();

        $result = $wifi->startSession(
            $tenant['restaurant_id'],
            $tenant['branch_id'],
            $settings,
            new GuestAuthRequest(
                $tenant['restaurant_id'],
                $tenant['branch_id'],
                '',
                'AA:BB:CC:DD:EE:02',
                '10.0.0.5',
                'Test phone',
                'Guest',
                null,
                $voucher['code'],
                60,
                ['table_id' => $tenant['table_id']],
            ),
            $voucher['id'],
        );

        $this->assertTrue($result['ok'], $result['message']);
        $this->assertSame('active', $result['session']['status']);
        $this->assertNotNull($result['session']['expires_at']);
        $this->assertFalse($result['provider']['network_enforced']);

        $stored = $wifi->sessionByRef($tenant['restaurant_id'], $tenant['branch_id'], $result['session']['session_ref']);
        $this->assertNotNull($stored);
        $this->assertSame($tenant['table_id'], (int) $stored['table_id']);

        $voucherRow = $this->db->table('wifi_vouchers')->where('id', $voucher['id'])->get()->getRowArray();
        $this->assertSame(1, (int) $voucherRow['used_count']);
    }

    public function testExpireDueClosesPastSessionsAndRecordsAnEvent(): void
    {
        $tenant = $this->createTenant();
        $this->enableWifi($tenant);

        $ref = $this->insertSession($tenant, [
            'session_ref' => 'wfs_expire_me',
            'expires_at'  => date('Y-m-d H:i:s', time() - 120),
        ]);

        $changed = (new WifiSessionService())->expireDue($tenant['branch_id']);
        $this->assertSame(1, $changed);

        $row = $this->db->table('wifi_access_sessions')->where('session_ref', $ref)->get()->getRowArray();
        $this->assertSame('expired', $row['status']);
        $this->assertNotNull($row['ended_at']);

        $event = $this->db->table('wifi_session_events')
            ->where('event_type', 'session.expired')
            ->where('session_id', $row['id'])
            ->countAllResults();
        $this->assertSame(1, $event);
    }

    public function testExpireDueHonoursAutoExpireOff(): void
    {
        $tenant = $this->createTenant();
        $this->enableWifi($tenant, ['auto_expire' => 0]);

        $ref = $this->insertSession($tenant, [
            'session_ref' => 'wfs_keep_alive',
            'expires_at'  => date('Y-m-d H:i:s', time() - 120),
        ]);

        $changed = (new WifiSessionService())->expireDue($tenant['branch_id']);
        $this->assertSame(0, $changed);

        $row = $this->db->table('wifi_access_sessions')->where('session_ref', $ref)->get()->getRowArray();
        $this->assertSame('active', $row['status']);
    }

    public function testDisabledBranchRejectsEligibility(): void
    {
        $tenant   = $this->createTenant();
        $settings = $this->enableWifi($tenant, ['is_enabled' => 0]);

        $result = (new WifiSessionService())->eligibility(
            $tenant['restaurant_id'],
            $tenant['branch_id'],
            $settings,
        );

        $this->assertFalse($result['allowed']);
        $this->assertSame('disabled', $result['code']);
    }

    public function testConcurrentConnectionCapIsEnforced(): void
    {
        $tenant   = $this->createTenant();
        $settings = $this->enableWifi($tenant, ['max_concurrent_connections' => 1]);
        $this->insertSession($tenant);

        $result = (new WifiSessionService())->eligibility(
            $tenant['restaurant_id'],
            $tenant['branch_id'],
            $settings,
            'AA:BB:CC:DD:EE:03',
        );

        $this->assertFalse($result['allowed']);
        $this->assertSame('capacity', $result['code']);
    }

    public function testPerDeviceLimitIsEnforced(): void
    {
        $tenant   = $this->createTenant();
        $settings = $this->enableWifi($tenant, ['per_device_limit' => 1]);
        $this->insertSession($tenant, ['device_mac' => 'aa:bb:cc:dd:ee:04']);

        $result = (new WifiSessionService())->eligibility(
            $tenant['restaurant_id'],
            $tenant['branch_id'],
            $settings,
            'AA-BB-CC-DD-EE-04',
        );

        $this->assertFalse($result['allowed']);
        $this->assertSame('device_limit', $result['code']);
    }

    public function testDailyTimeLimitIsEnforced(): void
    {
        $tenant   = $this->createTenant();
        $settings = $this->enableWifi($tenant, ['daily_time_limit_min' => 1]);

        $this->insertSession($tenant, [
            'device_mac' => 'aa:bb:cc:dd:ee:05',
            'status'     => 'disconnected',
            'started_at' => date('Y-m-d H:i:s', time() - 600),
            'ended_at'   => date('Y-m-d H:i:s'),
        ]);

        $result = (new WifiSessionService())->eligibility(
            $tenant['restaurant_id'],
            $tenant['branch_id'],
            $settings,
            'AA:BB:CC:DD:EE:05',
        );

        $this->assertFalse($result['allowed']);
        $this->assertSame('daily_limit', $result['code']);
    }

    public function testUnreachableControllerDoesNotCreateAnActiveSession(): void
    {
        $tenant = $this->createTenant();
        $settings = $this->enableWifi($tenant, [
            'provider_code' => 'mikrotik',
            'auth_type'     => 'provider_managed',
        ]);

        $result = (new WifiSessionService())->startSession(
            $tenant['restaurant_id'],
            $tenant['branch_id'],
            $settings,
            new GuestAuthRequest(
                $tenant['restaurant_id'],
                $tenant['branch_id'],
                '',
                'AA:BB:CC:DD:EE:06',
            ),
        );

        $this->assertFalse($result['ok']);
        $this->assertNull($result['session']);
        $this->assertContains($result['code'], ['auth_failed', 'provider_error']);

        $active = $this->db->table('wifi_access_sessions')
            ->where('branch_id', $tenant['branch_id'])
            ->where('status', 'active')
            ->countAllResults();
        $this->assertSame(0, $active);

        $failed = $this->db->table('wifi_access_sessions')
            ->where('branch_id', $tenant['branch_id'])
            ->where('status', 'failed')
            ->countAllResults();
        $this->assertSame(1, $failed);
    }

    public function testDisconnectClosesTheSession(): void
    {
        $tenant = $this->createTenant();
        $this->enableWifi($tenant);
        $ref = $this->insertSession($tenant, ['session_ref' => 'wfs_disconnect_me']);

        $wifi    = new WifiSessionService();
        $session = $wifi->sessionByRef($tenant['restaurant_id'], $tenant['branch_id'], $ref);

        $result = $wifi->disconnect($tenant['restaurant_id'], $tenant['branch_id'], $session);
        $this->assertTrue($result['ok'], $result['message']);

        $row = $this->db->table('wifi_access_sessions')->where('session_ref', $ref)->get()->getRowArray();
        $this->assertSame('disconnected', $row['status']);
        $this->assertNotNull($row['ended_at']);
    }

    public function testReconcileReportsControllerUnavailableInsteadOfClosingSessions(): void
    {
        $tenant = $this->createTenant();
        $this->enableWifi($tenant, [
            'provider_code' => 'mikrotik',
            'auth_type'     => 'provider_managed',
        ]);
        $ref = $this->insertSession($tenant, ['session_ref' => 'wfs_reconcile_me']);

        $result = (new WifiSessionService())->reconcile($tenant['restaurant_id'], $tenant['branch_id']);

        $this->assertFalse($result['ok']);
        $this->assertSame('controller_unavailable', $result['code']);

        $row = $this->db->table('wifi_access_sessions')->where('session_ref', $ref)->get()->getRowArray();
        $this->assertSame('active', $row['status'], 'An unreachable controller must not be treated as a disconnect.');
    }
}
