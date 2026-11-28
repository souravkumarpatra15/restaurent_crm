<?php

namespace App\Models;

use CodeIgniter\Model;

class SubscriptionPaymentModel extends Model
{
    protected $table      = 'subscription_payments';
    protected $primaryKey = 'id';
    protected $returnType = 'array';
    protected $useSoftDeletes = false;
    protected $useTimestamps = true;
    protected $createdField  = 'created_at';
    protected $updatedField  = 'updated_at';

    protected $allowedFields = [
        'restaurant_id',
        'plan_id',
        'amount',
        'payment_method',
        'payment_reference',
        'billing_cycle',
        'period_start',
        'period_end',
        'status',
        'paid_at',
        'notes',
    ];

    public function getForRestaurant(int $restaurantId): array
    {
        return $this->where('restaurant_id', $restaurantId)
            ->orderBy('created_at', 'DESC')
            ->findAll();
    }
}