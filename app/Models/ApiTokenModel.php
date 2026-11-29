<?php

namespace App\Models;

use CodeIgniter\Model;

/**
 * api_tokens rows. Raw tokens are never stored — only their SHA-256 hashes.
 * Scoping (restaurant/branch) is reloaded from the users table on every
 * request by ApiAuthFilter, so a stale token cannot cross tenants or branches.
 */
class ApiTokenModel extends Model
{
    protected $table         = 'api_tokens';
    protected $primaryKey    = 'id';
    protected $returnType    = 'array';
    protected $useTimestamps = true;
    protected $allowedFields = [
        'user_id', 'restaurant_id', 'branch_id', 'token_hash', 'refresh_hash',
        'expires_at', 'refresh_expires_at', 'revoked_at', 'last_used_at',
        'ip_address', 'user_agent',
    ];

    public function findByTokenHash(string $token): ?array
    {
        $row = $this->where('token_hash', hash('sha256', $token))->first();
        return $row ?: null;
    }

    public function findByRefreshHash(string $token): ?array
    {
        $row = $this->where('refresh_hash', hash('sha256', $token))->first();
        return $row ?: null;
    }
}
