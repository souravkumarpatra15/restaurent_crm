<?php

namespace App\Services\Wifi;

/**
 * Subscription feature gate for guest Wi-Fi.
 *
 * Mirrors BaseController::getPlanFeature() but is callable from services and
 * the public portal (where there is no staff session).
 */
class WifiPlanGate
{
    public function enabled(int $restaurantId): bool
    {
        $row = \Config\Database::connect()->table('restaurants r')
            ->select('p.allow_guest_wifi')
            ->join('saas_plans p', 'p.id = r.plan_id', 'left')
            ->where('r.id', $restaurantId)
            ->get()->getRowArray();

        // Fail closed: no plan row means the feature is not sold.
        return $row ? (bool) ($row['allow_guest_wifi'] ?? false) : false;
    }
}
