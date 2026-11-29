<?php

namespace App\Services;

/**
 * Single source of truth for turning a verified payment into subscription
 * state. Both the public webhook and any manual admin flow call this, so a
 * transaction can never extend a subscription twice and a failed payment can
 * never activate one.
 */
class SubscriptionService
{
    /**
     * Months added per billing cycle.
     */
    private const CYCLE_MONTHS = [
        'monthly'   => 1,
        'quarterly' => 3,
        'yearly'    => 12,
    ];

    /**
     * Human label for a cycle.
     */
    public static function cycleLabel(string $cycle): string
    {
        return ucfirst($cycle ?: 'monthly');
    }

    /**
     * End date N months after $from (clamped to a valid day).
     * Pure string maths — no wall-clock dependency, so callers stay testable.
     */
    public static function addCycle(string $from, string $cycle): string
    {
        $months = self::CYCLE_MONTHS[$cycle] ?? 1;
        $base   = strtotime($from ?: date('Y-m-d'));

        // strtotime normalises overflow (31 Jan + 1 month → 3 Mar), so clamp
        // the day to the last valid day of the target month instead.
        $targetMonth = (int) date('n', $base) + $months;
        $targetYear  = (int) date('Y', $base) + intdiv($targetMonth - 1, 12);
        $targetMonth = (($targetMonth - 1) % 12) + 1;
        $day         = (int) date('j', $base);
        $lastDay     = (int) date('t', strtotime(sprintf('%04d-%02d-01', $targetYear, $targetMonth)));

        return sprintf('%04d-%02d-%02d', $targetYear, $targetMonth, min($day, $lastDay));
    }

    /**
     * Record a verified subscription payment and activate/extend the plan.
     *
     * Idempotent per payment reference: if a subscription_payments row with
     * the same reference already exists, nothing is inserted and the existing
     * subscription end date is returned unchanged.
     *
     * @return array{status:string,subscription_payments_id:int|null,ends_at:string,extended:bool}
     */
    public function recordVerifiedPayment(array $request, array $payment, ?string $dbGroup = null): array
    {
        $db = \Config\Database::connect($dbGroup);

        $restaurantId = (int) $request['restaurant_id'];
        $planId       = (int) $request['plan_id'];
        $cycle        = $request['billing_cycle'] ?: 'monthly';
        $paymentId    = (string) ($payment['id'] ?? '');
        $amount       = (float) ($payment['amount'] ?? $request['amount']);
        $currency     = $payment['currency'] ?? ($request['currency'] ?: 'INR');
        $method       = $payment['method'] ?? 'razorpay';

        $restaurant = $db->table('restaurants')->where('id', $restaurantId)->get()->getRowArray();
        if (!$restaurant) {
            throw new \RuntimeException('Restaurant not found for payment request ' . $request['id']);
        }

        $db->transStart();

        // Idempotency: one subscription_payments row per verified transaction
        $existing = $db->table('subscription_payments')
            ->where('restaurant_id', $restaurantId)
            ->where('payment_reference', $paymentId)
            ->get()->getRowArray();

        if ($existing) {
            $db->transComplete();
            return [
                'status'                => 'exists',
                'subscription_payments_id' => (int) $existing['id'],
                'ends_at'               => $restaurant['subscription_ends_at'] ?? date('Y-m-d'),
                'extended'              => false,
            ];
        }

        $periodStart = date('Y-m-d');
        $currentEnd  = $restaurant['subscription_ends_at'] ?? null;

        // Renewal extends from the current end date when still in the future;
        // otherwise the new period starts today.
        if ($currentEnd && strtotime($currentEnd) > time()) {
            $newEnd = self::addCycle($currentEnd, $cycle);
        } else {
            $newEnd = self::addCycle($periodStart, $cycle);
        }

        $insertId = $db->table('subscription_payments')->insert([
            'restaurant_id'     => $restaurantId,
            'plan_id'           => $planId,
            'amount'            => $amount,
            'payment_method'    => $method,
            'payment_reference' => $paymentId,
            'billing_cycle'     => $cycle,
            'period_start'      => $periodStart,
            'period_end'        => $newEnd,
            'status'            => 'paid',
            'paid_at'           => date('Y-m-d H:i:s'),
            'notes'             => 'Payment via public link #' . $request['id']
                . ($currency !== 'INR' ? " ({$currency})" : ''),
            'created_at'        => date('Y-m-d H:i:s'),
        ], true);

        $db->table('restaurants')->where('id', $restaurantId)->update([
            'plan_id'                => $planId,
            'subscription_status'    => 'active',
            'billing_cycle'          => $cycle,
            'subscription_starts_at' => $periodStart,
            'subscription_ends_at'   => $newEnd,
            'next_billing_date'      => $newEnd,
            'payment_link_token'     => null,
            'payment_link_expires_at'=> null,
            'updated_at'             => date('Y-m-d H:i:s'),
        ]);

        $db->transComplete();

        if ($db->transStatus() === false) {
            throw new \RuntimeException('Failed to activate subscription for restaurant ' . $restaurantId);
        }

        log_message('info', "Subscription activated for restaurant {$restaurantId} until {$newEnd} (ref {$paymentId})");

        return [
            'status'                => 'recorded',
            'subscription_payments_id' => (int) $insertId,
            'ends_at'               => $newEnd,
            'extended'              => true,
        ];
    }
}