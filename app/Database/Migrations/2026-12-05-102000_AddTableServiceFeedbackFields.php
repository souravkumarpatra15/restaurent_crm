<?php

namespace App\Database\Migrations;

use CodeIgniter\Database\Migration;

/**
 * Table service requests also carry lightweight feedback (rating + comment).
 * Idempotent so it is safe on both fresh installs and already-migrated hosts.
 */
class AddTableServiceFeedbackFields extends Migration
{
    public function up(): void
    {
        if (!$this->db->fieldExists('rating', 'table_service_requests')) {
            $this->forge->addColumn('table_service_requests', [
                'rating' => ['type' => 'TINYINT', 'constraint' => 1, 'null' => true, 'after' => 'note'],
            ]);
        }
        if (!$this->db->fieldExists('comment', 'table_service_requests')) {
            $this->forge->addColumn('table_service_requests', [
                'comment' => ['type' => 'TEXT', 'null' => true, 'after' => 'rating'],
            ]);
        }
    }

    public function down(): void
    {
        $existing = [];
        foreach (['rating', 'comment'] as $column) {
            if ($this->db->fieldExists($column, 'table_service_requests')) {
                $existing[] = $column;
            }
        }
        if ($existing) {
            $this->forge->dropColumn('table_service_requests', $existing);
        }
    }
}
