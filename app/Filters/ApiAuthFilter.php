<?php

namespace App\Filters;

use App\Libraries\ApiContext;
use App\Libraries\Permissions;
use CodeIgniter\Filters\FilterInterface;
use CodeIgniter\HTTP\RequestInterface;
use CodeIgniter\HTTP\ResponseInterface;

/**
 * Stateless bearer authentication for /api/v1.
 *
 * The token identifies a user. Role, permissions, restaurant, branch and
 * subscription state are ALL reloaded from the database on every request —
 * a client cannot supply or escalate any of them.
 *
 * Route arguments are the exact role slugs allowed to use the endpoint, e.g.
 * ['filter' => 'api_v1:cashier']. No arguments = any authenticated user
 * (used by /auth/me and /auth/logout so the app can render Access Denied).
 */
class ApiAuthFilter implements FilterInterface
{
    public function before(RequestInterface $request, $arguments = null)
    {
        ApiContext::reset();

        $header = trim($request->getHeaderLine('Authorization'));
        if ($header === '' || !preg_match('/^Bearer\s+([A-Za-z0-9\-._~+\/=]+)$/i', $header, $matches)) {
            return $this->deny('unauthorized', 'A valid bearer token is required', 401);
        }

        $db   = \Config\Database::connect();
        $now  = date('Y-m-d H:i:s');
        $hash = hash('sha256', $matches[1]);

        $token = $db->table('api_tokens t')
            ->select('t.id as token_id, t.user_id, t.revoked_at, t.expires_at, t.last_used_at,
                      u.name as user_name, u.email as user_email, u.phone as user_phone,
                      u.restaurant_id, u.branch_id, u.is_active,
                      r.id as role_id, r.slug as role_slug, r.name as role_name, r.permissions_json,
                      res.name as restaurant_name, res.theme_color, res.currency_symbol,
                      res.subscription_status, res.trial_ends_at, res.subscription_ends_at,
                      b.name as branch_name')
            ->join('users u', 'u.id = t.user_id')
            ->join('roles r', 'r.id = u.role_id')
            ->join('restaurants res', 'res.id = u.restaurant_id', 'left')
            ->join('branches b', 'b.id = u.branch_id', 'left')
            ->where('t.token_hash', $hash)
            ->get()->getRowArray();

        if (!$token || $token['revoked_at'] !== null || $token['expires_at'] <= $now) {
            return $this->deny('token_invalid', 'Session expired. Please sign in again.', 401);
        }
        if ((int) $token['is_active'] !== 1) {
            return $this->deny('user_inactive', 'This account has been disabled', 403);
        }

        // ── Subscription gate (same rule as the web AuthFilter) ────────
        $state = $token['subscription_status'] ?: 'active';
        if ($state === 'trial' && !empty($token['trial_ends_at']) && $token['trial_ends_at'] < $now) {
            $state = 'expired';
        } elseif ($state === 'active' && !empty($token['subscription_ends_at']) && $token['subscription_ends_at'] < $now) {
            $state = 'expired';
        }
        if ($state !== $token['subscription_status'] && $token['restaurant_id']) {
            $db->table('restaurants')->where('id', $token['restaurant_id'])
                ->update(['subscription_status' => $state, 'updated_at' => $now]);
        }
        if (in_array($state, ['suspended', 'cancelled', 'expired'], true)) {
            return $this->deny('subscription_inactive', 'Your restaurant account is not active', 403);
        }

        $branchId = $token['branch_id'];
        if (empty($branchId) && !empty($token['restaurant_id'])) {
            $first = $db->table('branches')->where('restaurant_id', $token['restaurant_id'])
                ->orderBy('id', 'ASC')->get()->getRowArray();
            $branchId = $first['id'] ?? null;
        }
        if (empty($branchId)) {
            return $this->deny('no_branch', 'No branch is assigned to this account', 403);
        }

        $perms = Permissions::effective($token['role_slug'], $token['permissions_json']);

        // Populate the same session shape the existing web controllers read.
        // This lets the API delegate to the proven POS/Kitchen controllers
        // without duplicating their business logic.
        session()->set([
            'user_id'         => (int) $token['user_id'],
            'user_name'       => $token['user_name'],
            'user_email'      => $token['user_email'],
            'role_id'         => (int) $token['role_id'],
            'role_slug'       => $token['role_slug'],
            'role_name'       => $token['role_name'],
            'restaurant_id'   => $token['restaurant_id'] !== null ? (int) $token['restaurant_id'] : null,
            'restaurant_name' => $token['restaurant_name'],
            'branch_id'       => (int) $branchId,
            'branch_name'     => $token['branch_name'],
            'theme_color'     => $token['theme_color'] ?: '#FD5A01',
            'currency_symbol' => $token['currency_symbol'] ?: '₹',
            'user_perms'      => $perms,
            'subscription_state' => $state,
        ]);

        ApiContext::$tokenId  = (int) $token['token_id'];
        ApiContext::$userId   = (int) $token['user_id'];
        ApiContext::$roleSlug = $token['role_slug'];

        if (empty($token['last_used_at']) || $token['last_used_at'] < date('Y-m-d H:i:s', strtotime('-1 minute'))) {
            $db->table('api_tokens')->where('id', $token['token_id'])
                ->update(['last_used_at' => $now]);
        }

        // Exact-role gate. Unknown roles (owner, waiter, accountant, …) are
        // deliberately excluded: their dashboards remain on the web app.
        if (!empty($arguments)) {
            $allowed = is_array($arguments) ? $arguments : [$arguments];
            if (!in_array($token['role_slug'], $allowed, true)) {
                return $this->deny(
                    'access_denied',
                    'Your role does not have access to this mobile dashboard',
                    403
                );
            }
        }

        return null;
    }

    public function after(RequestInterface $request, ResponseInterface $response, $arguments = null)
    {
        // nothing
    }

    private function deny(string $error, string $message, int $status): ResponseInterface
    {
        return service('response')
            ->setStatusCode($status)
            ->setJSON(['success' => false, 'error' => $error, 'message' => $message]);
    }
}
