<?php

namespace App\Services\Wifi;

/**
 * Resolves the existing table QR token into tenant/branch/plan context.
 * This is the same token used for ordering — no second QR code exists.
 */
class WifiTableResolver
{
    public function resolve(string $token): ?array
    {
        if ($token === '') {
            return null;
        }

        return \Config\Database::connect()->table('tables t')
            ->select('t.id, t.table_number, t.branch_id, t.qr_token, t.is_active,
                      b.name AS branch_name, b.restaurant_id,
                      r.name AS restaurant_name, r.logo, r.currency_symbol, r.theme_color,
                      p.name AS plan_name, p.allow_guest_wifi, p.allow_online_ordering')
            ->join('branches b', 'b.id = t.branch_id', 'left')
            ->join('restaurants r', 'r.id = b.restaurant_id', 'left')
            ->join('saas_plans p', 'p.id = r.plan_id', 'left')
            ->where('t.qr_token', $token)
            ->where('t.is_active', 1)
            ->get()->getRowArray();
    }
}
