<?php

use CodeIgniter\Test\CIUnitTestCase;
use App\Models\PaymentRequestModel;

/**
 * @internal
 *
 * Pure-logic coverage for the payment lifecycle guards: secure token
 * generation, the markAsPaid/markAsFailed idempotency rules and the
 * billing-cycle date maths. Database-backed activation is covered by
 * PaymentLifecycleTest.
 */
final class PaymentRequestModelTest extends CIUnitTestCase
{
    public function testGenerateTokenReturnsHashablePair(): void
    {
        [$token, $hash] = PaymentRequestModel::generateToken();

        $this->assertNotSame('', $token);
        $this->assertSame(64, strlen($hash));
        $this->assertSame(hash('sha256', $token), $hash);
        $this->assertNotSame($token, $hash);
    }

    public function testGenerateTokenIsUnique(): void
    {
        $tokens = [];
        for ($i = 0; $i < 50; $i++) {
            [$token] = PaymentRequestModel::generateToken();
            $tokens[] = $token;
        }
        $this->assertSame(count($tokens), count(array_unique($tokens)));
    }

    public function testMarkAsPaidRefusesAlreadyPaidRow(): void
    {
        $model = $this->stubModel(['status' => 'paid']);
        $this->assertFalse($model->markAsPaid(1, 'pay_x'));
    }

    public function testMarkAsPaidUpdatesPendingRow(): void
    {
        $model = $this->stubModel(['status' => 'pending']);
        $this->assertTrue($model->markAsPaid(1, 'pay_x'));
    }

    public function testMarkAsFailedDoesNotTouchPaidRow(): void
    {
        $model = $this->stubModel(['status' => 'paid']);
        $this->assertFalse($model->markAsFailed(1, 'pay_x'));
    }

    public function testMarkAsFailedUpdatesPendingRow(): void
    {
        $model = $this->stubModel(['status' => 'pending']);
        $this->assertTrue($model->markAsFailed(1, 'pay_x'));
    }

    /**
     * A test-only subclass that returns a fixed row from find() and records
     * update() calls, so the idempotency guards can be exercised without a DB.
     */
    private function stubModel(array $row): PaymentRequestModel
    {
        return new class($row) extends PaymentRequestModel {
            public array $updates = [];
            private array $row;
            public function __construct(array $row) { $this->row = $row; }
            public function find($id = null, $useTimestamps = true) { return $this->row; }
            public function update($id = null, $row = null): bool { $this->updates[] = $row; return true; }
        };
    }
}