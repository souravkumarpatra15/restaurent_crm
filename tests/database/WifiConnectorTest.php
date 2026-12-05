<?php

use App\Services\Wifi\ConnectorService;
use CodeIgniter\Test\CIUnitTestCase;
use CodeIgniter\Test\DatabaseTestTrait;
use Tests\Support\WifiTestFixtures;

/**
 * The edge connector is outbound-only and every command/event is authenticated.
 *
 * @internal
 */
final class WifiConnectorTest extends CIUnitTestCase
{
    use DatabaseTestTrait;
    use WifiTestFixtures;

    protected $migrateOnce = true;

    protected function tearDown(): void
    {
        $this->tearDownFixtures();
        parent::tearDown();
    }

    public function testRegisteredConnectorAuthenticatesWithItsSecret(): void
    {
        $tenant    = $this->createTenant();
        $connectors = new ConnectorService();

        $registered = $connectors->register($tenant['restaurant_id'], $tenant['branch_id'], 'Test connector', '1.0.0');

        $this->assertNotEmpty($registered['secret']);
        $this->assertNotSame($registered['secret'], $registered['connector']['secret_encrypted']);

        $this->assertNotNull($connectors->authenticate(
            $registered['connector']['connector_uid'],
            $registered['secret'],
        ));
        $this->assertNull($connectors->authenticate(
            $registered['connector']['connector_uid'],
            'wrong-secret',
        ));
    }

    public function testRevokedConnectorCannotAuthenticate(): void
    {
        $tenant     = $this->createTenant();
        $connectors = new ConnectorService();
        $registered = $connectors->register($tenant['restaurant_id'], $tenant['branch_id'], 'Revocable');

        $this->assertTrue($connectors->revoke(
            (int) $registered['connector']['id'],
            $tenant['restaurant_id'],
            $tenant['branch_id'],
        ));

        $this->assertNull($connectors->authenticate(
            $registered['connector']['connector_uid'],
            $registered['secret'],
        ));
    }

    public function testCommandIsDeliveredOnceAndCanBeAcknowledged(): void
    {
        $tenant     = $this->createTenant();
        $connectors = new ConnectorService();
        $registered = $connectors->register($tenant['restaurant_id'], $tenant['branch_id'], 'Command test');

        $envelope = $connectors->enqueue($registered['connector'], 'block_device', ['mac' => 'AA:BB:CC:DD:EE:10']);
        $this->assertNotEmpty($envelope['signature']);

        $commands = $connectors->poll($registered['connector']);
        $this->assertCount(1, $commands);
        $this->assertSame($envelope['command_ref'], $commands[0]['command_ref']);
        $this->assertNotEmpty($commands[0]['signature']);

        // A second poll must not redeliver an already delivered command.
        $this->assertCount(0, $connectors->poll($registered['connector']));

        $ack = $connectors->acknowledge($registered['connector'], $envelope['command_ref'], 'acked', ['ok' => true]);
        $this->assertTrue($ack['ok']);

        $row = $this->db->table('wifi_connector_commands')
            ->where('command_ref', $envelope['command_ref'])
            ->get()->getRowArray();
        $this->assertSame('acked', $row['status']);
        $this->assertNotNull($row['acked_at']);
    }

    public function testExpiredCommandIsNotDelivered(): void
    {
        $tenant     = $this->createTenant();
        $connectors = new ConnectorService();
        $registered = $connectors->register($tenant['restaurant_id'], $tenant['branch_id'], 'Expiry test');

        $this->db->table('wifi_connector_commands')->insert([
            'connector_id'  => $registered['connector']['id'],
            'restaurant_id' => $tenant['restaurant_id'],
            'branch_id'     => $tenant['branch_id'],
            'command_ref'   => 'cmd_expired',
            'type'          => 'block_device',
            'payload_json'  => '{}',
            'status'        => 'queued',
            'attempts'      => 0,
            'available_at'  => date('Y-m-d H:i:s', time() - 60),
            'expires_at'    => date('Y-m-d H:i:s', time() - 30),
            'created_at'    => date('Y-m-d H:i:s'),
            'updated_at'    => date('Y-m-d H:i:s'),
        ]);

        $this->assertCount(0, $connectors->poll($registered['connector']));

        $row = $this->db->table('wifi_connector_commands')->where('command_ref', 'cmd_expired')->get()->getRowArray();
        $this->assertSame('expired', $row['status']);
    }

    public function testCommandAtAttemptCeilingIsFailed(): void
    {
        $tenant     = $this->createTenant();
        $connectors = new ConnectorService();
        $registered = $connectors->register($tenant['restaurant_id'], $tenant['branch_id'], 'Attempts test');
        $max        = (int) config('Wifi')->connectorCommandMaxAttempts;

        $this->db->table('wifi_connector_commands')->insert([
            'connector_id'  => $registered['connector']['id'],
            'restaurant_id' => $tenant['restaurant_id'],
            'branch_id'     => $tenant['branch_id'],
            'command_ref'   => 'cmd_too_many_attempts',
            'type'          => 'block_device',
            'payload_json'  => '{}',
            'status'        => 'queued',
            'attempts'      => $max,
            'available_at'  => date('Y-m-d H:i:s', time() - 60),
            'expires_at'    => date('Y-m-d H:i:s', time() + 60),
            'created_at'    => date('Y-m-d H:i:s'),
            'updated_at'    => date('Y-m-d H:i:s'),
        ]);

        $this->assertCount(0, $connectors->poll($registered['connector']));

        $row = $this->db->table('wifi_connector_commands')->where('command_ref', 'cmd_too_many_attempts')->get()->getRowArray();
        $this->assertSame('failed', $row['status']);
    }

    public function testOneConnectorCannotAcknowledgeAnotherConnectorsCommand(): void
    {
        $tenant     = $this->createTenant();
        $connectors = new ConnectorService();
        $a          = $connectors->register($tenant['restaurant_id'], $tenant['branch_id'], 'Connector A');
        $b          = $connectors->register($tenant['restaurant_id'], $tenant['branch_id'], 'Connector B');

        $envelope = $connectors->enqueue($a['connector'], 'block_device', ['mac' => 'AA:BB:CC:DD:EE:11']);

        $result = $connectors->acknowledge($b['connector'], $envelope['command_ref'], 'acked');

        $this->assertFalse($result['ok']);
        $row = $this->db->table('wifi_connector_commands')
            ->where('command_ref', $envelope['command_ref'])
            ->get()->getRowArray();
        $this->assertSame('queued', $row['status']);
    }

    public function testSignedEventIsAcceptedOnceAndReplayIsRejected(): void
    {
        $tenant     = $this->createTenant();
        $connectors = new ConnectorService();
        $registered = $connectors->register($tenant['restaurant_id'], $tenant['branch_id'], 'Event test');

        $timestamp = time();
        $payload   = '{"session_ref":"wfs_event","bytes_in":42}';
        $signature = hash_hmac('sha256', $timestamp . '.' . $payload, $registered['secret']);

        $first = $connectors->ingestEvent(
            $registered['connector'],
            'evt_connector_1',
            'accounting',
            $payload,
            $signature,
            $timestamp,
        );
        $replay = $connectors->ingestEvent(
            $registered['connector'],
            'evt_connector_1',
            'accounting',
            $payload,
            $signature,
            $timestamp,
        );

        $this->assertTrue($first['ok']);
        $this->assertFalse($first['duplicate']);
        $this->assertTrue($replay['ok']);
        $this->assertTrue($replay['duplicate']);
    }

    public function testInvalidSignatureAndStaleTimestampAreRejected(): void
    {
        $tenant     = $this->createTenant();
        $connectors = new ConnectorService();
        $registered = $connectors->register($tenant['restaurant_id'], $tenant['branch_id'], 'Signature test');

        $payload = '{"session_ref":"wfs_event"}';

        $bad = $connectors->ingestEvent(
            $registered['connector'],
            'evt_bad_sig',
            'accounting',
            $payload,
            'not-a-signature',
            time(),
        );
        $this->assertFalse($bad['ok']);

        $timestamp = time();
        $signature = hash_hmac('sha256', $timestamp . '.' . $payload, $registered['secret']);
        $stale = $connectors->ingestEvent(
            $registered['connector'],
            'evt_stale',
            'accounting',
            $payload,
            $signature,
            $timestamp - 1000,
        );
        $this->assertFalse($stale['ok']);
        $this->assertStringContainsString('clock skew', $stale['message']);
    }
}
