<?php

namespace App\Services\Wifi;

/**
 * Append-only Wi-Fi audit trail. Never throws into the request path.
 */
class WifiAudit
{
    public function log(
        ?int $restaurantId,
        ?int $branchId,
        string $action,
        array $details = [],
        ?string $entityType = null,
        ?int $entityId = null,
        ?int $userId = null,
        ?int $connectorId = null,
    ): void {
        try {
            $request = service('request');
            $ip      = $request ? $request->getIPAddress() : null;
        } catch (\Throwable $e) {
            $ip = null;
        }

        try {
            \Config\Database::connect()->table('wifi_audit_logs')->insert([
                'restaurant_id' => $restaurantId,
                'branch_id'     => $branchId,
                'user_id'       => $userId ?? (session('user_id') ?: null),
                'connector_id'  => $connectorId,
                'action'        => mb_substr($action, 0, 100),
                'entity_type'   => $entityType,
                'entity_id'     => $entityId,
                'details_json'  => $details ? json_encode($details, JSON_UNESCAPED_SLASHES) : null,
                'ip_address'    => $ip,
                'created_at'    => date('Y-m-d H:i:s'),
            ]);
        } catch (\Throwable $e) {
            log_message('error', 'Wi-Fi audit write failed: ' . $e->getMessage());
        }
    }
}
