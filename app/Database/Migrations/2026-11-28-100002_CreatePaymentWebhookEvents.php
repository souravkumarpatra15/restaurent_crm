<?php

namespace App\Database\Migrations;

use CodeIgniter\Database\Migration;

class CreatePaymentWebhookEvents extends Migration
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
            'provider' => [
                'type' => 'VARCHAR',
                'constraint' => 50,
                'default' => 'razorpay',
            ],
            'event_id' => [
                'type' => 'VARCHAR',
                'constraint' => 100,
            ],
            'event_type' => [
                'type' => 'VARCHAR',
                'constraint' => 100,
            ],
            'payload_hash' => [
                'type' => 'VARCHAR',
                'constraint' => 64,
            ],
            'payment_request_id' => [
                'type' => 'INT',
                'constraint' => 10,
                'unsigned' => true,
                'null' => true,
            ],
            'restaurant_id' => [
                'type' => 'INT',
                'constraint' => 10,
                'unsigned' => true,
                'null' => true,
            ],
            'processing_status' => [
                'type' => 'ENUM',
                'constraint' => ['pending', 'processing', 'completed', 'failed', 'ignored'],
                'default' => 'pending',
            ],
            'error_message' => [
                'type' => 'TEXT',
                'null' => true,
            ],
            'processed_at' => [
                'type' => 'DATETIME',
                'null' => true,
            ],
            'created_at' => [
                'type' => 'DATETIME',
                'null' => true,
            ],
        ]);

        $this->forge->addKey('id', true);
        $this->forge->addKey('provider');
        $this->forge->addUniqueKey('event_id');
        $this->forge->addKey('event_type');
        $this->forge->addKey('payload_hash');
        $this->forge->addKey('payment_request_id');
        $this->forge->addKey('restaurant_id');
        $this->forge->addKey('processing_status');
        $this->forge->addKey('created_at');
        $this->forge->addForeignKey('payment_request_id', 'payment_requests', 'id', 'SET NULL', 'SET NULL');
        $this->forge->addForeignKey('restaurant_id', 'restaurants', 'id', 'SET NULL', 'SET NULL');
        $this->forge->createTable('payment_webhook_events', true);
    }

    public function down(): void
    {
        $this->forge->dropTable('payment_webhook_events');
    }
}