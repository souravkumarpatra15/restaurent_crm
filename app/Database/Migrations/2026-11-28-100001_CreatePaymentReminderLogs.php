<?php

namespace App\Database\Migrations;

use CodeIgniter\Database\Migration;

class CreatePaymentReminderLogs extends Migration
{
    public function up(): void
    {
        $this->forge->addField([
            'id' => [
                'type' => 'INT',
                'constraint' => 10,
                'unsigned' => true,
                'auto_increment' => true,
            ],
            'payment_request_id' => [
                'type' => 'INT',
                'constraint' => 10,
                'unsigned' => true,
            ],
            'restaurant_id' => [
                'type' => 'INT',
                'constraint' => 10,
                'unsigned' => true,
            ],
            'channel' => [
                'type' => 'ENUM',
                'constraint' => ['whatsapp', 'email', 'sms'],
                'default' => 'whatsapp',
            ],
            'template_name' => [
                'type' => 'VARCHAR',
                'constraint' => 100,
            ],
            'recipient' => [
                'type' => 'VARCHAR',
                'constraint' => 200,
            ],
            'scheduled_at' => [
                'type' => 'DATETIME',
            ],
            'sent_at' => [
                'type' => 'DATETIME',
                'null' => true,
            ],
            'provider_message_id' => [
                'type' => 'VARCHAR',
                'constraint' => 100,
                'null' => true,
            ],
            'delivery_status' => [
                'type' => 'ENUM',
                'constraint' => ['pending', 'sent', 'delivered', 'read', 'failed', 'bounced'],
                'default' => 'pending',
            ],
            'failure_reason' => [
                'type' => 'TEXT',
                'null' => true,
            ],
            'attempt_number' => [
                'type' => 'TINYINT',
                'constraint' => 3,
                'unsigned' => true,
                'default' => 1,
            ],
            'metadata' => [
                'type' => 'JSON',
                'null' => true,
            ],
            'created_at' => [
                'type' => 'DATETIME',
                'null' => true,
            ],
            'updated_at' => [
                'type' => 'DATETIME',
                'null' => true,
            ],
        ]);

        $this->forge->addKey('id', true);
        $this->forge->addKey('payment_request_id');
        $this->forge->addKey('restaurant_id');
        $this->forge->addKey('channel');
        $this->forge->addKey('template_name');
        $this->forge->addKey('delivery_status');
        $this->forge->addKey('scheduled_at');
        $this->forge->addKey('sent_at');
        $this->forge->addForeignKey('payment_request_id', 'payment_requests', 'id', 'CASCADE', 'CASCADE');
        $this->forge->addForeignKey('restaurant_id', 'restaurants', 'id', 'CASCADE', 'CASCADE');
        $this->forge->createTable('payment_reminder_logs', true);
    }

    public function down(): void
    {
        $this->forge->dropTable('payment_reminder_logs');
    }
}