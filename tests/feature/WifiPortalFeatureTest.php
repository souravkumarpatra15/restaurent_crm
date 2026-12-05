<?php

use CodeIgniter\Test\CIUnitTestCase;
use CodeIgniter\Test\DatabaseTestTrait;
use CodeIgniter\Test\FeatureTestTrait;
use Tests\Support\WifiTestFixtures;

/**
 * Public entry points reached from the existing table QR code.
 *
 * @internal
 */
final class WifiPortalFeatureTest extends CIUnitTestCase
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

    public function testPortalRendersForAnEnabledBranch(): void
    {
        $tenant = $this->createTenant();
        $this->enableWifi($tenant);

        $result = $this->get('wifi/table/' . $tenant['qr_token']);

        $result->assertStatus(200);
        $result->assertSee('Free guest Wi-Fi');
        $result->assertSee('This page authorises your visit');
        $result->assertSee('Test_Guest');
    }

    public function testPortalIsHiddenWhenThePlanDoesNotIncludeWifi(): void
    {
        $tenant = $this->createTenant(false);
        $this->enableWifi($tenant);

        $result = $this->get('wifi/table/' . $tenant['qr_token']);

        $result->assertStatus(200);
        $result->assertSee('not included in this restaurant');
    }

    public function testPortalIsHonestWhenTheProviderHandlesSignInItself(): void
    {
        $tenant = $this->createTenant();
        $this->enableWifi($tenant, [
            'provider_code' => 'unifi',
            'auth_type'     => 'provider_managed',
        ]);

        $result = $this->get('wifi/table/' . $tenant['qr_token']);

        $result->assertStatus(200);
        $result->assertSee('handles guest sign-in in its own portal');
    }

    public function testInvalidQrTokenShowsAnErrorPage(): void
    {
        $result = $this->get('wifi/table/not-a-real-token');

        $result->assertStatus(200);
        $result->assertSee('QR code is not valid');
    }

    public function testGuestAuthenticateCreatesAnActiveSessionFromTheTableQr(): void
    {
        $tenant   = $this->createTenant();
        $settings = $this->enableWifi($tenant);
        $voucher  = (new \App\Services\Wifi\VoucherService())->create(
            $tenant['restaurant_id'],
            $tenant['branch_id'],
            ['max_uses' => 1],
        );

        $security = service('security');
        $hash     = $security->generateHash();

        $result = $this->post('wifi/table/' . $tenant['qr_token'] . '/authenticate', [
            $security->getTokenName() => $hash,
            'consent'      => '1',
            'voucher_code' => $voucher['code'],
            'guest_name'   => 'Feature Guest',
        ]);

        $result->assertStatus(302);
        $this->assertStringContainsString('/wifi/table/' . $tenant['qr_token'] . '/session/', $result->getRedirectUrl());

        $session = $this->db->table('wifi_access_sessions')
            ->where('branch_id', $tenant['branch_id'])
            ->get()->getRowArray();

        $this->assertNotNull($session);
        $this->assertSame('active', $session['status']);
        $this->assertSame('Feature Guest', $session['guest_name']);
        $this->assertSame($settings['provider_code'], $session['provider_code']);
    }

    public function testWaiterRequestIsRecordedAndDoubleTapIsDeduplicated(): void
    {
        $tenant = $this->createTenant();

        $first = $this->post('menu/table/' . $tenant['qr_token'] . '/service', [
            'type' => 'waiter',
            'note' => 'Near the window',
        ]);
        $first->assertStatus(200);
        $first->assertSee('Staff have been notified');

        $second = $this->post('menu/table/' . $tenant['qr_token'] . '/service', [
            'type' => 'waiter',
        ]);
        $second->assertStatus(200);
        $second->assertSee('already with the staff');

        $rows = $this->db->table('table_service_requests')
            ->where('branch_id', $tenant['branch_id'])
            ->where('type', 'waiter')
            ->get()->getResultArray();

        $this->assertCount(1, $rows);
        $this->assertSame('pending', $rows[0]['status']);
        $this->assertSame('Near the window', $rows[0]['note']);
    }

    public function testFeedbackIsStoredWithRatingAndCompletedImmediately(): void
    {
        $tenant = $this->createTenant();

        $result = $this->post('menu/table/' . $tenant['qr_token'] . '/service', [
            'type'    => 'feedback',
            'rating'  => 5,
            'comment' => 'Lovely service',
        ]);

        $result->assertStatus(200);
        $result->assertSee('Thank you for your feedback');

        $row = $this->db->table('table_service_requests')
            ->where('branch_id', $tenant['branch_id'])
            ->where('type', 'feedback')
            ->get()->getRowArray();

        $this->assertNotNull($row);
        $this->assertSame(5, (int) $row['rating']);
        $this->assertSame('Lovely service', $row['comment']);
        $this->assertSame('completed', $row['status']);
    }

    public function testUnknownServiceTypeIsRejected(): void
    {
        $tenant = $this->createTenant();

        $result = $this->post('menu/table/' . $tenant['qr_token'] . '/service', [
            'type' => 'free-food',
        ]);

        $result->assertStatus(422);
        $result->assertSee('Unknown request type');
    }
}
