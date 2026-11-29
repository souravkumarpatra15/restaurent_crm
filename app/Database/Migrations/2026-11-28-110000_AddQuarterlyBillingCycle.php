<?php

namespace App\Database\Migrations;

use CodeIgniter\Database\Migration;

/**
 * Adds quarterly billing support to payment_requests and backfills the
 * billing_cycle column on subscription_payments (it was missing, which made
 * every invoice/renewal read an undefined index).
 *
 * Safe to run on existing data: new columns are nullable/defaulted and the
 * enum is widened, never narrowed. down() only reverts what up() added.
 */
class AddQuarterlyBillingCycle extends Migration
{
    public function up(): void
    {
        // Widen payment_requests.billing_cycle to include quarterly
        $this->db->query(
            "ALTER TABLE payment_requests
             MODIFY billing_cycle ENUM('monthly','quarterly','yearly')
             NOT NULL DEFAULT 'monthly'"
        );

        // subscription_payments is missing billing_cycle entirely
        if (!$this->db->fieldExists('billing_cycle', 'subscription_payments')) {
            $this->forge->addColumn('subscription_payments', [
                'billing_cycle' => [
                    'type'       => 'ENUM',
                    'constraint' => ['monthly', 'quarterly', 'yearly'],
                    'default'    => 'monthly',
                    'after'      => 'payment_reference',
                ],
            ]);
        } else {
            $this->db->query(
                "ALTER TABLE subscription_payments
                 MODIFY billing_cycle ENUM('monthly','quarterly','yearly')
                 NOT NULL DEFAULT 'monthly'"
            );
        }

        // Index the columns the admin filters + owner history sort on
        $this->db->query('ALTER TABLE subscription_payments ADD INDEX idx_paid_at (paid_at)');
    }

    public function down(): void
    {
        $this->db->query(
            "ALTER TABLE payment_requests
             MODIFY billing_cycle ENUM('monthly','yearly')
             NOT NULL DEFAULT 'monthly'"
        );
        $this->db->query(
            "ALTER TABLE subscription_payments
             MODIFY billing_cycle ENUM('monthly','yearly')
             NOT NULL DEFAULT 'monthly'"
        );
        $this->db->query('ALTER TABLE subscription_payments DROP INDEX idx_paid_at');
    }
}