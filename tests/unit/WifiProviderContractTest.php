<?php

namespace Tests\Unit;

use App\Libraries\Wifi\Dto\GuestAuthRequest;
use App\Libraries\Wifi\ProviderContext;
use App\Libraries\Wifi\Providers\MikroTikProvider;
use App\Libraries\Wifi\Providers\OmadaProvider;
use App\Libraries\Wifi\Providers\UniFiProvider;
use App\Libraries\Wifi\Providers\VoucherProvider;
use App\Libraries\Wifi\WifiCapability;
use App\Libraries\Permissions;
use CodeIgniter\Test\CIUnitTestCase;

/**
 * Honesty and permission guarantees that need no database.
 *
 * The product rule is simple: a provider may only advertise a capability it
 * can actually perform, and Wi-Fi access must be a first-class permission.
 */
final class WifiProviderContractTest extends CIUnitTestCase
{
    private function context(string $code): ProviderContext
    {
        return new ProviderContext(1, 1, ['provider_code' => $code], []);
    }

    public function testVoucherProviderIsHonestAboutLocalOnlyAuthorisation(): void
    {
        $caps = (new VoucherProvider($this->context('voucher')))->getProviderCapabilities();

        $this->assertTrue($caps->supports(WifiCapability::AUTHENTICATE));
        $this->assertTrue($caps->supports(WifiCapability::DISCONNECT));
        $this->assertTrue($caps->supports(WifiCapability::BLOCK));
        $this->assertFalse($caps->controllerIntegration);
        $this->assertContains('voucher', $caps->authMethods);
    }

    public function testUniFiDoesNotPretendToAuthenticateGuests(): void
    {
        $provider = new UniFiProvider($this->context('unifi'));
        $caps     = $provider->getProviderCapabilities();

        $this->assertFalse($caps->supports(WifiCapability::AUTHENTICATE));
        $this->assertTrue($caps->supports(WifiCapability::ACTIVE_SESSIONS));
        $this->assertTrue($caps->controllerIntegration);

        $result = $provider->authenticateGuest(new GuestAuthRequest(1, 1, 'wfs_test'));
        $this->assertFalse($result->ok);
    }

    public function testOmadaDoesNotPretendToAuthenticateGuests(): void
    {
        $provider = new OmadaProvider($this->context('omada'));
        $caps     = $provider->getProviderCapabilities();

        $this->assertFalse($caps->supports(WifiCapability::AUTHENTICATE));
        $this->assertTrue($caps->supports(WifiCapability::DISCONNECT));

        $result = $provider->authenticateGuest(new GuestAuthRequest(1, 1, 'wfs_test'));
        $this->assertFalse($result->ok);
    }

    public function testMikroTikAdvertisesControllerIntegrationButNoUsageHistory(): void
    {
        $caps = (new MikroTikProvider($this->context('mikrotik')))->getProviderCapabilities();

        $this->assertTrue($caps->supports(WifiCapability::AUTHENTICATE));
        $this->assertTrue($caps->controllerIntegration);
        $this->assertFalse($caps->supports(WifiCapability::USAGE_STATISTICS));
    }

    public function testCapabilityPayloadListsEveryCapabilityExplicitly(): void
    {
        $payload = (new VoucherProvider($this->context('voucher')))->getProviderCapabilities()->toArray();

        $this->assertArrayHasKey('capabilities', $payload);
        foreach (WifiCapability::cases() as $case) {
            $this->assertArrayHasKey($case->value, $payload['capabilities']);
        }
        $this->assertIsBool($payload['capabilities'][WifiCapability::AUTHENTICATE->value]);
    }

    public function testWifiManageIsInThePermissionCatalogue(): void
    {
        $this->assertArrayHasKey('wifi.manage', Permissions::all());

        $manager = Permissions::effective('branch_manager', null);
        $this->assertTrue(Permissions::allows($manager, 'wifi.manage'));

        $cashier = Permissions::effective('cashier', null);
        $this->assertFalse(Permissions::allows($cashier, 'wifi.manage'));

        $owner = Permissions::effective('restaurant_admin', null);
        $this->assertTrue(Permissions::allows($owner, 'wifi.manage'));
    }
}
