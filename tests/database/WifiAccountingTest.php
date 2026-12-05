<?php

use App\Services\Wifi\WifiSessionService;
use CodeIgniter\Test\CIUnitTestCase;
use CodeIgniter\Test\DatabaseTestTrait;
use Tests\Support\WifiTestFixtures;

/**
 * Accounting events may be retried by a connector; they must be idempotent.
 *
 * @internal
 */
final class WifiAccountingTest extends CIUnitTestCase
{
    use DatabaseTestTrait;
    use WifiTestFixtures;

    protected $migrateOnce = true;

    protected function tearDown(): void
    {
        $this->tearDownFixtures();
        parent::tearDown();
    }

    public function testDuplicateEventIsNotAppliedTwice(): void
    {
        $tenant = $this->createTenant();
        $ref    = $this->insertSession($tenant, ['session_ref' => 'wfs_accounting_dup']);

        $wifi  = new WifiSessionService();
        $event = [
            'event_key'        => 'evt_dup_1',
            'event_type'       => 'accounting',
            'session_ref'      => $ref,
            'bytes_in'         => 1000,
            'bytes_out'        => 200,
            'duration_seconds' => 30,
            'recorded_at'      => date('Y-m-d H:i:s'),
        ];

        $first  = $wifi->handleAccountingEvent($tenant['restaurant_id'], $tenant['branch_id'], $event);
        $second = $wifi->handleAccountingEvent($tenant['restaurant_id'], $tenant['branch_id'], array_merge($event, [
            'bytes_in'  => 999999,
            'bytes_out' => 999999,
        ]));

        $this->assertTrue($first['ok']);
        $this->assertFalse($first['duplicate']);
        $this->assertTrue($second['ok']);
        $this->assertTrue($second['duplicate']);

        $session = $this->db->table('wifi_access_sessions')->where('session_ref', $ref)->get()->getRowArray();
        $this->assertSame(1000, (int) $session['bytes_in']);
        $this->assertSame(200, (int) $session['bytes_out']);

        $logs = $this->db->table('wifi_usage_logs')->where('session_id', $session['id'])->countAllResults();
        $this->assertSame(1, $logs);
    }

    public function testStopEventClosesTheSession(): void
    {
        $tenant = $this->createTenant();
        $ref    = $this->insertSession($tenant, ['session_ref' => 'wfs_accounting_stop']);

        $result = (new WifiSessionService())->handleAccountingEvent(
            $tenant['restaurant_id'],
            $tenant['branch_id'],
            [
                'event_key'   => 'evt_stop_1',
                'event_type'  => 'stop',
                'session_ref' => $ref,
                'bytes_in'    => 10,
                'bytes_out'   => 20,
            ],
        );

        $this->assertTrue($result['ok']);

        $session = $this->db->table('wifi_access_sessions')->where('session_ref', $ref)->get()->getRowArray();
        $this->assertSame('disconnected', $session['status']);
        $this->assertSame('Accounting stop received', $session['disconnect_reason']);
        $this->assertNotNull($session['ended_at']);
    }

    public function testEventForAnotherBranchIsRejected(): void
    {
        $a  = $this->createTenant();
        $a2 = $this->createBranch($a['restaurant_id'], 'T2');
        $ref = $this->insertSession($a, ['session_ref' => 'wfs_accounting_branch']);

        $result = (new WifiSessionService())->handleAccountingEvent(
            $a['restaurant_id'],
            $a2['branch_id'],
            [
                'event_key'   => 'evt_cross_branch',
                'event_type'  => 'accounting',
                'session_ref' => $ref,
                'bytes_in'    => 5,
            ],
        );

        $this->assertFalse($result['ok']);
        $this->assertStringContainsString('Unknown session_ref', $result['message']);
    }

    public function testEventRequiresKeyAndSessionReference(): void
    {
        $tenant = $this->createTenant();

        $result = (new WifiSessionService())->handleAccountingEvent(
            $tenant['restaurant_id'],
            $tenant['branch_id'],
            ['event_type' => 'accounting'],
        );

        $this->assertFalse($result['ok']);
        $this->assertFalse($result['duplicate']);
    }
}
