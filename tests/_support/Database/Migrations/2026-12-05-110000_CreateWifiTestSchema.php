<?php

namespace Tests\Support\Database\Migrations;

use CodeIgniter\Database\Migration;

/**
 * Builds the guest Wi-Fi schema in the isolated test database by delegating to
 * the real application migration. Keeping a single source of truth means the
 * tests exercise the same DDL that production runs.
 *
 * The SaaS plan feature column is added here too because the test database
 * contains the core schema created outside the migration history.
 */
class CreateWifiTestSchema extends Migration
{
    public function up(): void
    {
        $wifi = $this->wifiMigration();

        // Make the run deterministic even if a previous run was interrupted.
        $wifi->down();
        $wifi->up();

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
        $this->wifiMigration()->down();

        // The plan column is additive and defaulted; leaving it in place keeps
        // unrelated tests working across regressions.
    }

    /**
     * CI4 loads app migrations by file path, not PSR-4, so the versioned file
     * has to be required explicitly before the class can be instantiated.
     */
    private function wifiMigration(): \App\Database\Migrations\CreateWifiDomain
    {
        if (!class_exists(\App\Database\Migrations\CreateWifiDomain::class, false)) {
            require_once APPPATH . 'Database/Migrations/2026-12-05-100000_CreateWifiDomain.php';
        }

        return new \App\Database\Migrations\CreateWifiDomain($this->forge);
    }
}
