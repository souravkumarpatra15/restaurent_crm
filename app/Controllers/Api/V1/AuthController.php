<?php

namespace App\Controllers\API\V1;

use App\Libraries\ApiContext;
use App\Libraries\Permissions;
use App\Models\ApiTokenModel;
use App\Services\ApiRateLimiter;

class AuthController extends ApiBaseController
{
    private const ACCESS_TTL  = 3600;        // 1 hour
    private const REFRESH_TTL = 2592000;     // 30 days

    /**
     * POST /api/v1/auth/login
     * Same credential rules as the web login (email OR mobile + password).
     * The role is resolved here from the database — never from the client.
     */
    public function login()
    {
        $body = $this->payload();
        if (!$this->validate([
            'identity' => 'required|max_length[190]',
            'password' => 'required',
        ])) {
            return $this->fail('validation_failed', 'Identity and password are required', 422, [
                'errors' => $this->validator->getErrors(),
            ]);
        }

        $identity = trim((string) ($body['identity'] ?? ''));
        $password = (string) ($body['password'] ?? '');
        $limiter  = new ApiRateLimiter();
        $limitKey = $this->request->getIPAddress() . '|' . strtolower($identity);

        if (!$limiter->allowed('login:' . $limitKey, 8, 900)) {
            return $this->fail('rate_limited', 'Too many attempts. Please try again in 15 minutes.', 429);
        }

        $isEmail  = (bool) filter_var($identity, FILTER_VALIDATE_EMAIL);
        $isMobile = preg_match('/^[0-9+\-\s.()]{6,20}$/', $identity) && preg_match('/\d{6,}/', $identity);
        if (!$isEmail && !$isMobile) {
            return $this->fail('invalid_identity', 'Enter a valid email or mobile number', 422);
        }

        $mobile = null;
        if ($isMobile) {
            $mobile = preg_replace('/\D/', '', $identity);
            if (strlen($mobile) > 10) {
                $mobile = substr($mobile, -10);
            }
        }

        $db = \Config\Database::connect();
        $builder = $db->table('users u')
            ->select('u.*, r.slug as role_slug, r.name as role_name, r.permissions_json,
                      res.name as restaurant_name, res.theme_color, res.currency_symbol,
                      res.subscription_status, res.trial_ends_at, res.subscription_ends_at,
                      b.name as branch_name')
            ->join('roles r', 'r.id = u.role_id')
            ->join('restaurants res', 'res.id = u.restaurant_id', 'left')
            ->join('branches b', 'b.id = u.branch_id', 'left')
            ->where('u.is_active', 1)
            ->where('u.email !=', '');

        if ($isEmail) {
            $builder->where('u.email', $identity);
        } else {
            $builder->groupStart()
                ->where('u.phone', $identity)
                ->orGroupStart()
                    ->where('RIGHT(REPLACE(REPLACE(u.phone, " ", ""), "-", ""), 10)', $mobile)
                ->groupEnd()
                ->groupEnd();
        }
        $user = $builder->get()->getRowArray();

        if (!$user || !password_verify($password, $user['password'])) {
            return $this->fail('invalid_credentials', 'Invalid email/mobile or password', 401);
        }

        // Subscription gate — identical rule to the web login.
        $state = $user['subscription_status'] ?: 'active';
        $now   = date('Y-m-d H:i:s');
        if ($state === 'trial' && !empty($user['trial_ends_at']) && $user['trial_ends_at'] < $now) {
            $state = 'expired';
        } elseif ($state === 'active' && !empty($user['subscription_ends_at']) && $user['subscription_ends_at'] < $now) {
            $state = 'expired';
        }
        if ($state !== $user['subscription_status'] && $user['restaurant_id']) {
            $db->table('restaurants')->where('id', $user['restaurant_id'])
                ->update(['subscription_status' => $state, 'updated_at' => $now]);
        }
        if (in_array($state, ['expired', 'suspended', 'cancelled'], true)) {
            return $this->fail('subscription_inactive', 'Your restaurant account is not active', 403);
        }

        $branchId = $user['branch_id'];
        if (empty($branchId) && !empty($user['restaurant_id'])) {
            $first = $db->table('branches')->where('restaurant_id', $user['restaurant_id'])
                ->orderBy('id', 'ASC')->get()->getRowArray();
            if ($first) {
                $branchId   = $first['id'];
                $user['branch_name'] = $first['name'];
            }
        }

        $perms     = Permissions::effective($user['role_slug'], $user['permissions_json'] ?? null);
        $userData  = $this->userPayload($user, $perms, $branchId);

        // Roles other than the three mobile staff roles are authenticated but
        // deliberately denied: owners/admins keep using the web application.
        if ($this->appRole($user['role_slug']) === 'unauthorized') {
            $this->audit('api_login_denied_role', 'auth', $user['id'], ['role' => $user['role_slug']]);
            return $this->fail('unauthorized_role', 'This account does not have a mobile staff dashboard', 403, [
                'data' => $userData,
            ]);
        }

        $tokens = $this->issueTokens((int) $user['id'], $user['restaurant_id'], $branchId);
        $limiter->clear('login:' . $limitKey);

        $db->table('users')->where('id', $user['id'])->update([
            'last_login_at' => $now,
            'last_login_ip' => $this->request->getIPAddress(),
        ]);
        $this->audit('api_login', 'auth', $user['id'], ['role' => $user['role_slug']]);

        return $this->ok(array_merge($tokens, [
            'user'     => $userData['user'],
            'app_role' => $userData['app_role'],
        ]));
    }

    /** POST /api/v1/auth/refresh — rotates both tokens. */
    public function refresh()
    {
        $body = $this->payload();
        $raw  = (string) ($body['refresh_token'] ?? '');
        if ($raw === '') {
            return $this->fail('validation_failed', 'refresh_token is required', 422);
        }

        $limiter = new ApiRateLimiter();
        if (!$limiter->allowed('refresh:' . $this->request->getIPAddress(), 20, 900)) {
            return $this->fail('rate_limited', 'Too many refresh attempts', 429);
        }

        $db  = \Config\Database::connect();
        $row = (new ApiTokenModel())->findByRefreshHash($raw);
        $now = date('Y-m-d H:i:s');
        if (!$row || $row['revoked_at'] !== null || $row['refresh_expires_at'] <= $now) {
            return $this->fail('refresh_invalid', 'Refresh token is invalid or expired', 401);
        }

        $user = $db->table('users u')
            ->select('u.id, u.is_active, u.restaurant_id, u.branch_id, u.role_id')
            ->join('roles r', 'r.id = u.role_id')
            ->where('u.id', $row['user_id'])->get()->getRowArray();
        if (!$user || (int) $user['is_active'] !== 1) {
            return $this->fail('user_inactive', 'This account has been disabled', 403);
        }

        $tokens = $this->issueTokens((int) $user['id'], $user['restaurant_id'], $user['branch_id'], (int) $row['id']);
        return $this->ok($tokens);
    }

    /** GET /api/v1/auth/me */
    public function me()
    {
        $db   = \Config\Database::connect();
        $user = $db->table('users u')
            ->select('u.*, r.slug as role_slug, r.name as role_name, r.permissions_json,
                      res.name as restaurant_name, res.theme_color, res.currency_symbol,
                      b.name as branch_name')
            ->join('roles r', 'r.id = u.role_id')
            ->join('restaurants res', 'res.id = u.restaurant_id', 'left')
            ->join('branches b', 'b.id = u.branch_id', 'left')
            ->where('u.id', ApiContext::$userId)->get()->getRowArray();
        if (!$user) {
            return $this->fail('user_inactive', 'Account not found', 403);
        }
        return $this->ok($this->userPayload($user, Permissions::effective($user['role_slug'], $user['permissions_json']), session('branch_id')));
    }

    /** POST /api/v1/auth/logout — revokes token + refresh token. */
    public function logout()
    {
        if (ApiContext::$tokenId !== null) {
            (new ApiTokenModel())->update(ApiContext::$tokenId, ['revoked_at' => date('Y-m-d H:i:s')]);
        }
        $this->audit('api_logout', 'auth', ApiContext::$userId);
        ApiContext::reset();
        session()->destroy();
        return $this->ok(['logged_out' => true]);
    }

    private function issueTokens(int $userId, $restaurantId, $branchId, ?int $existingId = null): array
    {
        $access  = bin2hex(random_bytes(32));
        $refresh = bin2hex(random_bytes(32));
        $now     = date('Y-m-d H:i:s');
        $model   = new ApiTokenModel();

        $data = [
            'user_id'           => $userId,
            'restaurant_id'     => $restaurantId,
            'branch_id'         => $branchId,
            'token_hash'        => hash('sha256', $access),
            'refresh_hash'      => hash('sha256', $refresh),
            'expires_at'        => date('Y-m-d H:i:s', time() + self::ACCESS_TTL),
            'refresh_expires_at' => date('Y-m-d H:i:s', time() + self::REFRESH_TTL),
            'revoked_at'        => null,
            'last_used_at'      => null,
            'ip_address'        => $this->request->getIPAddress(),
            'user_agent'        => substr((string) $this->request->getUserAgent(), 0, 255),
            'updated_at'        => $now,
        ];

        if ($existingId) {
            $model->update($existingId, $data);
        } else {
            $data['created_at'] = $now;
            $model->insert($data);
        }

        return [
            'access_token'  => $access,
            'refresh_token' => $refresh,
            'token_type'    => 'Bearer',
            'expires_in'    => self::ACCESS_TTL,
        ];
    }

    private function userPayload(array $user, array $perms, $branchId): array
    {
        return [
            'app_role' => $this->appRole($user['role_slug']),
            'user' => [
                'id'    => (int) $user['id'],
                'name'  => $user['name'],
                'email' => $user['email'],
                'phone' => $user['phone'],
                'role'  => [
                    'slug'       => $user['role_slug'],
                    'name'       => $user['role_name'],
                    'permissions' => array_values($perms),
                ],
                'restaurant' => [
                    'id'             => $user['restaurant_id'] !== null ? (int) $user['restaurant_id'] : null,
                    'name'           => $user['restaurant_name'],
                    'currency_symbol' => $user['currency_symbol'] ?: '₹',
                    'theme_color'    => $user['theme_color'] ?: '#FD5A01',
                ],
                'branch' => [
                    'id'   => $branchId !== null ? (int) $branchId : null,
                    'name' => $user['branch_name'] ?? null,
                ],
            ],
        ];
    }
}
