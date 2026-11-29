<?php

use CodeIgniter\Test\CIUnitTestCase;
use App\Services\SubscriptionService;

/**
 * @internal
 *
 * Billing-cycle date maths must be deterministic and must never produce an
 * invalid date when clamping month ends.
 */
final class SubscriptionServiceTest extends CIUnitTestCase
{
    public function testMonthlyAddsOneMonth(): void
    {
        $this->assertSame('2026-02-28', SubscriptionService::addCycle('2026-01-28', 'monthly'));
    }

    public function testQuarterlyAddsThreeMonths(): void
    {
        $this->assertSame('2026-04-28', SubscriptionService::addCycle('2026-01-28', 'quarterly'));
    }

    public function testYearlyAddsTwelveMonths(): void
    {
        $this->assertSame('2027-01-28', SubscriptionService::addCycle('2026-01-28', 'yearly'));
    }

    public function testUnknownCycleFallsBackToOneMonth(): void
    {
        $this->assertSame('2026-02-28', SubscriptionService::addCycle('2026-01-28', 'weekly'));
    }

    public function testCycleLabelIsCapitalised(): void
    {
        $this->assertSame('Quarterly', SubscriptionService::cycleLabel('quarterly'));
        $this->assertSame('Monthly', SubscriptionService::cycleLabel(''));
    }
}