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
        'billing_cycle' => 'required|in_list[monthly,yearly]',
    ];

    protected $beforeInsert = ['setDefaults'];
    protected $beforeUpdate = ['updateTimestamps'];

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
     * Get payment request with related data
     */
    public function getWithDetails(int $id): ?array
    {
        return $this->db->table('payment_requests pr')
            ->select('pr.*, r.name as restaurant_name, r.email as restaurant_email, r.whatsapp as restaurant_whatsapp,
                      p.name as plan_name, p.slug as plan_slug,
                      u.name as created_by_name')
            ->join('restaurants r', 'r.id = pr.restaurant_id')
            ->join('saas_plans p', 'p.id = pr.plan_id')
            ->join('users u', 'u.id = pr.created_by', 'left')
            ->where('pr.id', $id)
            ->get()->getRowArray();
    }

    /**
     * Get payment request by token hash
     */
    public function getByTokenHash(string $tokenHash): ?array
    {
        return $this->where('secure_token_hash', $tokenHash)->first();
    }

    /**
     * Get pending payment requests for a restaurant
     */
    public function getPendingForRestaurant(int $restaurantId): array
    {
        return $this->where('restaurant_id', $restaurantId)
            ->whereIn('status', ['draft', 'pending', 'partially_paid'])
            ->orderBy('due_date', 'ASC')
            ->findAll();
    }

    /**
     * Get payment requests with filters for admin
     */
    public function getFiltered(array $filters = []): array
    {
        $builder = $this->db->table('payment_requests pr')
            ->select('pr.*, r.name as restaurant_name, r.email as restaurant_email, r.whatsapp as restaurant_whatsapp,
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
            $builder->where('pr.created_at <=', $filters['date_to']);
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
                ->groupEnd();
        }

        $builder->orderBy('pr.created_at', 'DESC');

        if (!empty($filters['limit'])) {
            $builder->limit($filters['limit'], $filters['offset'] ?? 0);
        }

        return $builder->get()->getResultArray();
    }

    /**
     * Count filtered payment requests
     */
    public function countFiltered(array $filters = []): int
    {
        $builder = $this->db->table('payment_requests pr')
            ->join('restaurants r', 'r.id = pr.restaurant_id');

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
            $builder->where('pr.created_at <=', $filters['date_to']);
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
                ->groupEnd();
        }

        return $builder->countAllResults();
    }

    /**
     * Mark payment request as paid
     */
    public function markAsPaid(int $id, string $razorpayPaymentId, string $razorpaySignature, string $method = 'razorpay'): bool
    {
        return $this->update($id, [
            'status'            => 'paid',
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
            return ['valid' => false, 'error' => 'This payment has already been completed'];
        }

        if ($request['status'] === 'cancelled') {
            return ['valid' => false, 'error' => 'This payment request has been cancelled'];
        }

        if ($request['status'] === 'expired' || ($request['expires_at'] && strtotime($request['expires_at']) < time())) {
            return ['valid' => false, 'error' => 'This payment link has expired'];
        }

        return ['valid' => true, 'request' => $request];
    }
}