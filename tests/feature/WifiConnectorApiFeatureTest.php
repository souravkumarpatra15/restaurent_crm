<?php

use App\Services\Wifi\ConnectorService;
use CodeIgniter\Test\CIUnitTestCase;
use CodeIgniter\Test\DatabaseTestTrait;
use CodeIgniter\Test\FeatureTestTrait;
use Tests\Support\WifiTestFixtures;

/**
 * The connector API must reject anonymous callers and accept only its own
 * revocable credentials.
 *
 * @internal
 */
final class WifiConnectorApiFeatureTest extends CIUnitTestCase
{
    use DatabaseTestTrait;
    use FeatureTestTrait;
    use WifiTestFixtures;

    protected $migrateOnce = true;

    protected function tearDown(): void
    {
        $this->tearDownFixtures();
        parent::tearDown();
    }

    public function testHeartbeatWithoutCredentialsIsRejected(): void
    {
        $result = $this->withBodyFormat('json')->post('api/v1/wifi/connector/heartbeat', [
            'version' => '1.0.0',
        ]);

        $result->assertStatus(401);
        $result->assertJSONFragment(['success' => false, 'error' => 'connector_unauthorized']);
    }

    public function testHeartbeatWithValidCredentialsSucceeds(): void
    {
        $tenant     = $this->createTenant();
        $registered = (new ConnectorService())->register(
            $tenant['restaurant_id'],
            $tenant['branch_id'],
            'API test connector',
        );

        $result = $this->withHeaders([
            'X-Connector-Uid'    => $registered['connector']['connector_uid'],
            'X-Connector-Secret' => $registered['secret'],
        ])->withBodyFormat('json')->post('api/v1/wifi/connector/heartbeat', [
            'version'      => '1.2.3',
            'capabilities' => ['block' => true],
        ]);

        $result->assertStatus(200);
        $result->assertJSONFragment(['success' => true]);

        $row = $this->db->table('wifi_connector_devices')
            ->where('id', $registered['connector']['id'])
            ->get()->getRowArray();

        $this->assertSame('1.2.3', $row['version']);
        $this->assertNotNull($row['last_heartbeat_at']);
    }

    public function testCommandsRequireConnectorAuthentication(): void
    {
        $result = $this->get('api/v1/wifi/connector/commands');

        $result->assertStatus(401);
    }
}
