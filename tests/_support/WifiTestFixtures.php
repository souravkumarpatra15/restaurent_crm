<?php

namespace Tests\Support;

use App\Services\Wifi\WifiSettingsService;

/**
 * Shared fixtures for Wi-Fi database tests.
 *
 * Every test gets its own restaurant/branch so a failure in one test cannot
 * leak rows into another, and tenant-isolation assertions are meaningful.
 */
trait WifiTestFixtures
{
    /** @var list<int> */
    private array $fixtureRestaurantIds = [];

    /** @var list<int> */
    private array $fixturePlanIds = [];

    protected function createPlan(bool $allowWifi = true): int
    {
        $suffix = bin2hex(random_bytes(5));

        $this->db->table('saas_plans')->insert([
            'name'             => 'Wi-Fi Test Plan ' . $suffix,
            'slug'             => 'wifi-test-' . $suffix,
            'price_monthly'    => 0,
            'price_yearly'     => 0,
            'allow_guest_wifi' => $allowWifi ? 1 : 0,
            'is_active'        => 1,
            'created_at'       => date('Y-m-d H:i:s'),
            'updated_at'       => date('Y-m-d H:i:s'),
        ]);

        $id = (int) $this->db->insertID();
        $this->fixturePlanIds[] = $id;

        return $id;
    }

    /**
     * @return array{restaurant_id:int, branch_id:int, table_id:int, qr_token:string, plan_id:int}
     */
    protected function createTenant(bool $allowWifi = true): array
    {
        $suffix = bin2hex(random_bytes(5));
        $planId = $this->createPlan($allowWifi);

        $this->db->table('restaurants')->insert([
            'plan_id'    => $planId,
            'name'       => 'Wi-Fi Test Restaurant ' . $suffix,
            'slug'       => 'wifi-test-' . $suffix,
            'email'      => 'wifi-' . $suffix . '@example.test',
            'theme_color'=> '#FF6B35',
            'created_at' => date('Y-m-d H:i:s'),
            'updated_at' => date('Y-m-d H:i:s'),
        ]);
        $restaurantId = (int) $this->db->insertID();
        $this->fixtureRestaurantIds[] = $restaurantId;

        $branch = $this->createBranch($restaurantId);

        return [
            'restaurant_id' => $restaurantId,
            'branch_id'     => $branch['branch_id'],
            'table_id'      => $branch['table_id'],
            'qr_token'      => $branch['qr_token'],
            'plan_id'       => $planId,
        ];
    }

    /**
     * @return array{branch_id:int, table_id:int, qr_token:string}
     */
    protected function createBranch(int $restaurantId, string $tableNumber = 'T1'): array
    {
        $suffix = bin2hex(random_bytes(4));

        $this->db->table('branches')->insert([
            'restaurant_id' => $restaurantId,
            'name'          => 'Wi-Fi Test Branch ' . $suffix,
            'created_at'    => date('Y-m-d H:i:s'),
            'updated_at'    => date('Y-m-d H:i:s'),
        ]);
        $branchId = (int) $this->db->insertID();

        $token = 'wifiq_' . $suffix;

        $this->db->table('tables')->insert([
            'branch_id'    => $branchId,
            'table_number' => $tableNumber,
            'qr_token'     => $token,
            'status'       => 'available',
            'is_active'    => 1,
        ]);

        return [
            'branch_id' => $branchId,
            'table_id'  => (int) $this->db->insertID(),
            'qr_token'  => $token,
        ];
    }

    /**
     * @return array<string, mixed>
     */
    protected function enableWifi(array $tenant, array $overrides = []): array
    {
        $input = array_merge([
            'is_enabled'                 => 1,
            'ssid'                       => 'Test_Guest',
            'provider_code'              => 'voucher',
            'auth_type'                  => 'voucher',
            'session_duration_min'       => 60,
            'max_concurrent_connections' => 50,
            'per_device_limit'           => 1,
            'reconnection_policy'        => 'limited',
            'auto_expire'                => 1,
            'terms_text'                 => 'Test terms.',
            'privacy_text'               => 'Test privacy.',
        ], $overrides);

        return (new WifiSettingsService())->save(
            (int) $tenant['restaurant_id'],
            (int) $tenant['branch_id'],
            $input,
        );
    }

    /**
     * Insert a session row directly so lifecycle tests can control timing.
     *
     * @param array<string, mixed> $overrides
     */
    protected function insertSession(array $tenant, array $overrides = []): string
    {
        $ref = $overrides['session_ref'] ?? ('wfs_' . bin2hex(random_bytes(8)));
        $now = date('Y-m-d H:i:s');

        $this->db->table('wifi_access_sessions')->insert(array_merge([
            'restaurant_id' => (int) $tenant['restaurant_id'],
            'branch_id'     => (int) $tenant['branch_id'],
            'table_id'      => $tenant['table_id'] ?? null,
            'provider_code' => 'voucher',
            'session_ref'   => $ref,
            'device_mac'    => null,
            'device_ip'     => null,
            'auth_method'   => 'voucher',
            'status'        => 'active',
            'started_at'    => $now,
            'expires_at'    => date('Y-m-d H:i:s', time() + 3600),
            'last_seen_at'  => $now,
            'created_at'    => $now,
            'updated_at'    => $now,
        ], $overrides));

        return $ref;
    }

    protected function tearDownFixtures(): void
    {
        foreach ($this->fixtureRestaurantIds as $id) {
            $this->db->table('restaurants')->where('id', $id)->delete();
        }
        foreach ($this->fixturePlanIds as $id) {
            $this->db->table('saas_plans')->where('id', $id)->delete();
        }

        $this->fixtureRestaurantIds = [];
        $this->fixturePlanIds       = [];
    }
}
