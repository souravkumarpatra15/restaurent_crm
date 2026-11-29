<?php

namespace App\Database\Migrations;

use CodeIgniter\Database\Migration;

/**
 * Widen restaurants.billing_cycle to include 'quarterly' and add 'pending'
 * to subscription_status so signup can create a restaurant in a pending
 * (unpaid) state that activates only after verified payment.
 */
class AddPendingAndQuarterlyToRestaurants extends Migration
{
    public function up()
    {
        $this->forge->modifyColumn('restaurants', [
            'billing_cycle' => [
                'type'       => 'ENUM',
                'constraint' => ['monthly', 'quarterly', 'yearly'],
                'default'    => 'monthly',
            ],
            'subscription_status' => [
                'type'       => 'ENUM',
                'constraint' => ['pending', 'trial', 'active', 'suspended', 'cancelled', 'expired'],
                'default'    => 'trial',
            ],
        ]);
    }

    public function down()
    {
        $this->forge->modifyColumn('restaurants', [
            'billing_cycle' => [
                'type'       => 'ENUM',
                'constraint' => ['monthly', 'yearly'],
                'default'    => 'monthly',
            ],
            'subscription_status' => [
                'type'       => 'ENUM',
                'constraint' => ['trial', 'active', 'suspended', 'cancelled', 'expired'],
                'default'    => 'trial',
            ],
        ]);
    }
}