<?php

use CodeIgniter\Test\CIUnitTestCase;
use App\Services\SubscriptionService;

/**
 * @internal
 *
 * Integration coverage for the "verified payment → subscription" step.
 * Runs against the isolated `tests` connection (restoCRM_test) so it can
 * never mutate production data. Skips cleanly when that DB has no seed rows.
 *
 * The two guarantees under test:
 *  - the same Razorpay payment id can never extend a subscription twice
 *  - the subscription end date moves forward by exactly one cycle
 */
final class PaymentLifecycleTest extends CIUnitTestCase
{
    private int $restaurantId = 0;
    private array $originalRestaurant = [];
    private array $createdPayments = [];

    protected function setUp(): void
    {
        parent::setUp();
        $db = \Config\Database::connect('tests');

        // Pick an existing active restaurant (seed data guarantees one)
        $row = $db->table('restaurants')->where('is_active', 1)->orderBy('id', 'ASC')->get()->getRowArray();
        if (!$row) {
            $this->markTestSkipped('No restaurant rows in the tests database');
        }

        $this->restaurantId       = (int) $row['id'];
        $this->originalRestaurant = $row;
    }

    protected function tearDown(): void
    {
        $db = \Config\Database::connect('tests');
        foreach ($this->createdPayments as $ref) {
            $db->table('subscription_payments')->where('payment_reference', $ref)->delete();
        }
        if ($this->restaurantId) {
            $db->table('restaurants')->where('id', $this->restaurantId)->update([
                'plan_id'                => $this->originalRestaurant['plan_id'],
                'subscription_status'    => $this->originalRestaurant['subscription_status'],
                'billing_cycle'          => $this->originalRestaurant['billing_cycle'],
                'subscription_starts_at' => $this->originalRestaurant['subscription_starts_at'],
                'subscription_ends_at'   => $this->originalRestaurant['subscription_ends_at'],
                'next_billing_date'      => $this->originalRestaurant['next_billing_date'],
            ]);
        }
        parent::tearDown();
    }

    public function testVerifiedPaymentActivatesAndExtendsOnce(): void
    {
        $db = \Config\Database::connect('tests');

        // Force a known, still-active end date so the renewal extends from it
        $base = date('Y-m-d', strtotime('+10 days'));
        $db->table('restaurants')->where('id', $this->restaurantId)->update([
            'subscription_status'  => 'active',
            'billing_cycle'        => 'monthly',
            'subscription_ends_at' => $base . ' 00:00:00',
        ]);

        $ref = 'TEST-' . strtoupper(bin2hex(random_bytes(4)));
        $this->createdPayments[] = $ref;

        $service = new SubscriptionService();
        $request = [
            'id'            => 999999,
            'restaurant_id' => $this->restaurantId,
            'plan_id'       => (int) $this->originalRestaurant['plan_id'],
            'billing_cycle' => 'monthly',
            'amount'        => 2499.00,
            'currency'      => 'INR',
        ];
        $payment = ['id' => $ref, 'amount' => 2499.00, 'currency' => 'INR', 'method' => 'razorpay'];

        $first = $service->recordVerifiedPayment($request, $payment, 'tests');

        $this->assertSame('recorded', $first['status']);
        $this->assertTrue($first['extended']);
        $expected = \App\Services\SubscriptionService::addCycle($base, 'monthly');
        $this->assertSame($expected, $first['ends_at']);

        $after = $db->table('restaurants')->where('id', $this->restaurantId)->get()->getRowArray();
        $this->assertSame('active', $after['subscription_status']);
        $this->assertSame($expected, substr($after['subscription_ends_at'], 0, 10));

        // Replaying the SAME transaction must be a no-op
        $second = $service->recordVerifiedPayment($request, $payment, 'tests');
        $this->assertSame('exists', $second['status']);
        $this->assertFalse($second['extended']);

        $count = $db->table('subscription_payments')
            ->where('restaurant_id', $this->restaurantId)
            ->where('payment_reference', $ref)->countAllResults();
        $this->assertSame(1, $count, 'Duplicate transaction must not create a second subscription_payments row');

        $after2 = $db->table('restaurants')->where('id', $this->restaurantId)->get()->getRowArray();
        $this->assertSame($after['subscription_ends_at'], $after2['subscription_ends_at'], 'Subscription must not extend twice');
    }
}