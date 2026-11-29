<?php

namespace App\Models;

use CodeIgniter\Model;

class PaymentRequestModel extends Model
{
    protected $table      = 'payment_requests';
    protected $primaryKey = 'id';
    protected $returnType = 'array';
    protected $useSoftDeletes = false;
    protected $useTimestamps = true;
    protected $createdField  = 'created_at';
    protected $updatedField  = 'updated_at';

    protected $allowedFields = [
        'restaurant_id',
        'subscription_id',
        'plan_id',
        'secure_token_hash',
        'amount',
        'currency',
        'billing_cycle',
        'due_date',
        'status',
        'razorpay_order_id',
        'razorpay_payment_id',
        'razorpay_signature',
        'payment_method',
        'paid_at',
        'description',
        'customer_name',
        'customer_email',
        'customer_whatsapp',
        'internal_note',
        'created_by',
        'expires_at',
    ];

    protected $validationRules = [
        'restaurant_id' => 'required|integer',
        'plan_id'       => 'required|integer',
        'amount'        => 'required|decimal',
        'due_date'      => 'required|valid_date',
        'billing_cycle' => 'required|in_list[monthly,quarterly,yearly]',
    ];

    protected $beforeInsert = ['setDefaults'];
    // Timestamps are handled by $useTimestamps; a custom callback named
    // updateTimestamps does not exist and made every update() throw.

    protected function setDefaults(array $data): array
    {
        if (!isset($data['data']['currency']) || empty($data['data']['currency'])) {
            $data['data']['currency'] = 'INR';
        }
        if (!isset($data['data']['status']) || empty($data['data']['status'])) {
            $data['data']['status'] = 'draft';
        }
        if (!isset($data['data']['billing_cycle']) || empty($data['data']['billing_cycle'])) {
            $data['data']['billing_cycle'] = 'monthly';
        }
        return $data;
    }

    /**
     * Generate a cryptographically secure token and return [token, hash].
     * The raw token is shown once (link); only the hash is persisted.
     */
    public static function generateToken(): array
    {
        $token = bin2hex(random_bytes(24));
        return [$token, hash('sha256', $token)];
    }

    /**
     * Get payment request with related data
     */
    public function getWithDetails(int $id): ?array
    {
        return $this->db->table('payment_requests pr')
            ->select('pr.*, r.name as restaurant_name, r.email as restaurant_email, r.whatsapp as restaurant_whatsapp,
                      r.phone as restaurant_phone, r.currency_symbol, p.name as plan_name, p.slug as plan_slug,
                      u.name as created_by_name')
            ->join('restaurants r', 'r.id = pr.restaurant_id')
            ->join('saas_plans p', 'p.id = pr.plan_id')
            ->join('users u', 'u.id = pr.created_by', 'left')
            ->where('pr.id', $id)
            ->get()->getRowArray();
    }

    /**
     * Get payment request by token hash, joined with restaurant + plan.
     */
    public function getByTokenHash(string $tokenHash): ?array
    {
        return $this->db->table('payment_requests pr')
            ->select('pr.*, r.name as restaurant_name, r.email as restaurant_email,
                      r.whatsapp as restaurant_whatsapp, r.phone as restaurant_phone,
                      r.currency_symbol, p.name as plan_name, p.slug as plan_slug')
            ->join('restaurants r', 'r.id = pr.restaurant_id')
            ->join('saas_plans p', 'p.id = pr.plan_id')
            ->where('pr.secure_token_hash', $tokenHash)
            ->get()->getRowArray();
    }

    /**
     * Find an existing active (unpaid, unexpired) request for the same
     * restaurant + plan + cycle so we never create accidental duplicates.
     */
    public function findActiveDuplicate(int $restaurantId, int $planId, string $billingCycle): ?array
    {
        return $this->where('restaurant_id', $restaurantId)
            ->where('plan_id', $planId)
            ->where('billing_cycle', $billingCycle)
            ->whereIn('status', ['draft', 'pending'])
            ->orderBy('id', 'DESC')
            ->first();
    }

    /**
     * Get pending payment requests for a restaurant
     */
    public function getPendingForRestaurant(int $restaurantId): array
    {
        return $this->db->table('payment_requests pr')
            ->select('pr.*, p.name as plan_name, r.currency_symbol')
            ->join('saas_plans p', 'p.id = pr.plan_id', 'left')
            ->join('restaurants r', 'r.id = pr.restaurant_id', 'left')
            ->where('pr.restaurant_id', $restaurantId)
            ->whereIn('pr.status', ['draft', 'pending'])
            ->orderBy('pr.due_date', 'ASC')
            ->get()->getResultArray();
    }

    /**
     * Get payment requests with filters for admin
     */
    public function getFiltered(array $filters = []): array
    {
        $builder = $this->filterBuilder($filters);

        $builder->orderBy('pr.created_at', 'DESC');

        if (!empty($filters['limit'])) {
            $builder->limit((int) $filters['limit'], (int) ($filters['offset'] ?? 0));
        }

        return $builder->get()->getResultArray();
    }

    /**
     * Count filtered payment requests
     */
    public function countFiltered(array $filters = []): int
    {
        return $this->filterBuilder($filters)->countAllResults();
    }

    /**
     * Shared filter builder so list + count never drift apart.
     */
    private function filterBuilder(array $filters = [])
    {
        $builder = $this->db->table('payment_requests pr')
            ->select('pr.*, r.name as restaurant_name, r.email as restaurant_email,
                      r.whatsapp as restaurant_whatsapp, r.currency_symbol,
                      p.name as plan_name, u.name as created_by_name')
            ->join('restaurants r', 'r.id = pr.restaurant_id')
            ->join('saas_plans p', 'p.id = pr.plan_id')
            ->join('users u', 'u.id = pr.created_by', 'left');

        if (!empty($filters['status'])) {
            $builder->where('pr.status', $filters['status']);
        }
        if (!empty($filters['restaurant_id'])) {
            $builder->where('pr.restaurant_id', $filters['restaurant_id']);
        }
        if (!empty($filters['plan_id'])) {
            $builder->where('pr.plan_id', $filters['plan_id']);
        }
        if (!empty($filters['date_from'])) {
            $builder->where('pr.created_at >=', $filters['date_from']);
        }
        if (!empty($filters['date_to'])) {
            $builder->where('pr.created_at <=', $filters['date_to'] . ' 23:59:59');
        }
        if (!empty($filters['due_from'])) {
            $builder->where('pr.due_date >=', $filters['due_from']);
        }
        if (!empty($filters['due_to'])) {
            $builder->where('pr.due_date <=', $filters['due_to']);
        }
        if (!empty($filters['search'])) {
            $search = $filters['search'];
            $builder->groupStart()
                ->like('r.name', $search)
                ->orLike('r.email', $search)
                ->orLike('pr.customer_name', $search)
                ->orLike('pr.customer_email', $search)
                ->orLike('pr.razorpay_payment_id', $search)
                ->orLike('pr.razorpay_order_id', $search)
                ->groupEnd();
        }

        return $builder;
    }

    /**
     * Mark payment request as paid. Returns false when the row was already
     * paid so callers can treat repeated notifications idempotently.
     */
    public function markAsPaid(int $id, string $razorpayPaymentId, string $razorpaySignature = '', string $method = 'razorpay'): bool
    {
        $existing = $this->find($id);
        if (!$existing || $existing['status'] === 'paid') {
            return false;
        }

        return $this->update($id, [
            'status'              => 'paid',
            'razorpay_payment_id' => $razorpayPaymentId,
            'razorpay_signature'  => $razorpaySignature,
            'payment_method'      => $method,
            'paid_at'             => date('Y-m-d H:i:s'),
        ]);
    }

    /**
     * Mark payment request as failed
     */
    public function markAsFailed(int $id, string $razorpayPaymentId = null): bool
    {
        $existing = $this->find($id);
        if (!$existing || $existing['status'] === 'paid') {
            return false;
        }

        $data = ['status' => 'failed'];
        if ($razorpayPaymentId) {
            $data['razorpay_payment_id'] = $razorpayPaymentId;
        }
        return $this->update($id, $data);
    }

    /**
     * Check if token is valid and not expired
     */
    public function validateToken(string $tokenHash): array
    {
        $request = $this->getByTokenHash($tokenHash);

        if (!$request) {
            return ['valid' => false, 'error' => 'Invalid payment link'];
        }

        if ($request['status'] === 'paid') {
            return ['valid' => false, 'error' => 'This payment has already been completed', 'request' => $request];
        }

        if ($request['status'] === 'cancelled') {
            return ['valid' => false, 'error' => 'This payment request has been cancelled', 'request' => $request];
        }

        if ($request['status'] === 'refunded') {
            return ['valid' => false, 'error' => 'This payment has been refunded', 'request' => $request];
        }

        if (in_array($request['status'], ['expired', 'failed'])) {
            return ['valid' => false, 'error' => 'This payment link is no longer payable', 'request' => $request];
        }

        if ($request['expires_at'] && strtotime($request['expires_at']) < time()) {
            return ['valid' => false, 'error' => 'This payment link has expired', 'request' => $request];
        }

        if ($request['due_date'] && strtotime($request['due_date'] . ' 23:59:59') < time()
            && $request['status'] !== 'paid') {
            // Past due is still payable, but flagged by the view.
        }

        return ['valid' => true, 'request' => $request];
    }
}