<?php

namespace App\Services\Wifi;

use App\Libraries\Wifi\CredentialVault;

/**
 * Voucher issuance and single-use consumption.
 *
 * Only a SHA-256 hash is used for lookup; the plaintext code is stored
 * encrypted so the owner can reprint it, never in plain text.
 */
class VoucherService
{
    private const ALPHABET = 'ABCDEFGHJKLMNPQRSTUVWXYZ23456789';

    private CredentialVault $vault;

    public function __construct(?CredentialVault $vault = null)
    {
        $this->vault = $vault ?? new CredentialVault();
    }

    /**
     * @return array{id:int, code:string}
     */
    public function create(int $restaurantId, int $branchId, array $options = [], ?int $createdBy = null): array
    {
        $code = $this->generateCode();
        $db   = \Config\Database::connect();

        $db->table('wifi_vouchers')->insert([
            'restaurant_id'  => $restaurantId,
            'branch_id'      => $branchId,
            'code_hash'      => $this->hash($code),
            'code_prefix'    => substr($code, 0, 8),
            'code_encrypted' => $this->vault->encrypt(['code' => $code]),
            'max_uses'       => max(1, (int) ($options['max_uses'] ?? 1)),
            'used_count'     => 0,
            'duration_min'   => isset($options['duration_min']) ? max(1, (int) $options['duration_min']) : null,
            'data_limit_mb'  => isset($options['data_limit_mb']) ? max(1, (int) $options['data_limit_mb']) : null,
            'expires_at'     => $options['expires_at'] ?? null,
            'is_active'      => 1,
            'created_by'     => $createdBy,
            'created_at'     => date('Y-m-d H:i:s'),
            'updated_at'     => date('Y-m-d H:i:s'),
        ]);

        return ['id' => (int) $db->insertID(), 'code' => $code];
    }

    /**
     * @return array{ok:bool, voucher:array|null, reason:string}
     */
    public function validate(string $code, int $restaurantId, int $branchId): array
    {
        $code = strtoupper(trim($code));
        if ($code === '') {
            return ['ok' => false, 'voucher' => null, 'reason' => 'Enter a voucher code.'];
        }

        $row = \Config\Database::connect()->table('wifi_vouchers')
            ->where('code_hash', $this->hash($code))
            ->where('restaurant_id', $restaurantId)
            ->where('branch_id', $branchId)
            ->get()->getRowArray();

        if (!$row) {
            return ['ok' => false, 'voucher' => null, 'reason' => 'This voucher code is not valid at this restaurant.'];
        }
        if ((int) $row['is_active'] !== 1) {
            return ['ok' => false, 'voucher' => $row, 'reason' => 'This voucher has been disabled.'];
        }
        if (!empty($row['expires_at']) && $row['expires_at'] < date('Y-m-d H:i:s')) {
            return ['ok' => false, 'voucher' => $row, 'reason' => 'This voucher has expired.'];
        }
        if ((int) $row['used_count'] >= (int) $row['max_uses']) {
            return ['ok' => false, 'voucher' => $row, 'reason' => 'This voucher has already been used.'];
        }

        return ['ok' => true, 'voucher' => $row, 'reason' => ''];
    }

    /**
     * Atomically consume one use. Returns false if another request won the race.
     */
    public function consume(int $voucherId): bool
    {
        $db = \Config\Database::connect();
        $db->query(
            'UPDATE wifi_vouchers SET used_count = used_count + 1, updated_at = ? WHERE id = ? AND used_count < max_uses AND is_active = 1',
            [date('Y-m-d H:i:s'), $voucherId]
        );

        return $db->affectedRows() === 1;
    }

    public function revoke(int $voucherId, int $restaurantId, int $branchId): bool
    {
        $db = \Config\Database::connect();
        $db->table('wifi_vouchers')
            ->where('id', $voucherId)
            ->where('restaurant_id', $restaurantId)
            ->where('branch_id', $branchId)
            ->update(['is_active' => 0, 'updated_at' => date('Y-m-d H:i:s')]);

        return $db->affectedRows() > 0;
    }

    public function listForBranch(int $restaurantId, int $branchId, int $limit = 100): array
    {
        return \Config\Database::connect()->table('wifi_vouchers')
            ->where('restaurant_id', $restaurantId)
            ->where('branch_id', $branchId)
            ->orderBy('id', 'DESC')
            ->limit($limit)
            ->get()->getResultArray();
    }

    public function hash(string $code): string
    {
        return hash('sha256', strtoupper(trim($code)));
    }

    private function generateCode(): string
    {
        $pick = fn (int $n) => implode('', array_map(
            fn () => self::ALPHABET[random_int(0, strlen(self::ALPHABET) - 1)],
            range(1, $n)
        ));

        return 'DNX-' . $pick(4) . '-' . $pick(4);
    }
}
