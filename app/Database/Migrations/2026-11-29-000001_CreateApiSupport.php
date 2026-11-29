<?php

namespace App\Database\Migrations;

use CodeIgniter\Database\Migration;

/**
 * Support tables for the authenticated /api/v1 staff API consumed by the
 * native DinoviX Android app. Additive only — no existing table is altered.
 *
 * Tokens are stored as SHA-256 hashes; the raw bearer value is shown to the
 * client exactly once. Idempotency keys make order/payment retries safe.
 */
class CreateApiSupport extends Migration
{
    public function up(): void
    {
        if (!$this->db->tableExists('api_tokens')) {
            $this->forge->addField([
                'id' => [
                    'type' => 'INT', 'constraint' => 11, 'unsigned' => true,
                    'auto_increment' => true,
                ],
                'user_id' => ['type' => 'INT', 'constraint' => 11, 'unsigned' => true],
                'restaurant_id' => [
                    'type' => 'INT', 'constraint' => 11, 'unsigned' => true, 'null' => true,
                ],
                'branch_id' => [
                    'type' => 'INT', 'constraint' => 11, 'unsigned' => true, 'null' => true,
                ],
                'token_hash' => ['type' => 'CHAR', 'constraint' => 64],
                'refresh_hash' => ['type' => 'CHAR', 'constraint' => 64],
                'expires_at' => ['type' => 'DATETIME'],
                'refresh_expires_at' => ['type' => 'DATETIME'],
                'revoked_at' => ['type' => 'DATETIME', 'null' => true],
                'last_used_at' => ['type' => 'DATETIME', 'null' => true],
                'ip_address' => ['type' => 'VARCHAR', 'constraint' => 45, 'null' => true],
                'user_agent' => ['type' => 'VARCHAR', 'constraint' => 255, 'null' => true],
                'created_at' => ['type' => 'DATETIME', 'null' => true],
                'updated_at' => ['type' => 'DATETIME', 'null' => true],
            ]);
            $this->forge->addKey('id', true);
            $this->forge->addUniqueKey('token_hash');
            $this->forge->addUniqueKey('refresh_hash');
            $this->forge->addKey('user_id');
            $this->forge->addForeignKey('user_id', 'users', 'id', 'CASCADE', 'CASCADE');
            $this->forge->createTable('api_tokens', true);
        }

        if (!$this->db->tableExists('api_idempotency')) {
            $this->forge->addField([
                'id' => [
                    'type' => 'INT', 'constraint' => 11, 'unsigned' => true,
                    'auto_increment' => true,
                ],
                'key_hash' => ['type' => 'CHAR', 'constraint' => 64],
                'user_id' => ['type' => 'INT', 'constraint' => 11, 'unsigned' => true],
                'endpoint' => ['type' => 'VARCHAR', 'constraint' => 120],
                'status' => [
                    'type' => 'ENUM', 'constraint' => ['processing', 'done', 'failed'],
                    'default' => 'processing',
                ],
                'status_code' => ['type' => 'SMALLINT', 'constraint' => 3, 'null' => true],
                'resource_id' => ['type' => 'INT', 'constraint' => 11, 'unsigned' => true, 'null' => true],
                'response_json' => ['type' => 'TEXT', 'null' => true],
                'created_at' => ['type' => 'DATETIME', 'null' => true],
                'updated_at' => ['type' => 'DATETIME', 'null' => true],
            ]);
            $this->forge->addKey('id', true);
            $this->forge->addUniqueKey('key_hash');
            $this->forge->addKey('user_id');
            $this->forge->addForeignKey('user_id', 'users', 'id', 'CASCADE', 'CASCADE');
            $this->forge->createTable('api_idempotency', true);
        }
    }

    public function down(): void
    {
        $this->forge->dropTable('api_idempotency', true);
        $this->forge->dropTable('api_tokens', true);
    }
}
