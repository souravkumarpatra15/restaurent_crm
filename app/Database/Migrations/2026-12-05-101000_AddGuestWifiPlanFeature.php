<?php

namespace App\Database\Migrations;

use CodeIgniter\Database\Migration;

/**
 * Adds the guest Wi-Fi feature gate to SaaS plans.
 *
 * Default 1 so existing tenants keep working after migrate; the super admin
 * can then disable it per plan (e.g. a Wi-Fi-less Starter tier).
 */
class AddGuestWifiPlanFeature extends Migration
{
    public function up(): void
    {
        if (!$this->db->fieldExists('allow_guest_wifi', 'saas_plans')) {
            $this->forge->addColumn('saas_plans', [
                'allow_guest_wifi' => [
                    'type'       => 'TINYINT',
                    'constraint' => 1,
                    'default'    => 1,
                    'after'      => 'allow_upi_qr',
                ],
            ]);
        }
    }

    public function down(): void
    {
        if ($this->db->fieldExists('allow_guest_wifi', 'saas_plans')) {
            $this->forge->dropColumn('saas_plans', 'allow_guest_wifi');
        }
    }
}
