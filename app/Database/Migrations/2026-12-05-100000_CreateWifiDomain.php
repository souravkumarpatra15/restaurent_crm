<?php

namespace App\Database\Migrations;

use CodeIgniter\Database\Migration;

/**
 * Guest Wi-Fi domain schema.
 *
 * Every tenant-owned row is scoped by restaurant_id and (where relevant)
 * branch_id. Credentials are stored encrypted (see App\Libraries\Wifi\
 * CredentialVault); the schema never stores plaintext secrets.
 *
 * Rollback drops tables in reverse dependency order.
 */
class CreateWifiDomain extends Migration
{
    public function up(): void
    {
        // ── Global provider catalogue ───────────────────────────────
        $this->forge->addField([
            'id'              => ['type' => 'INT', 'constraint' => 10, 'unsigned' => true, 'auto_increment' => true],
            'code'            => ['type' => 'VARCHAR', 'constraint' => 50],
            'name'            => ['type' => 'VARCHAR', 'constraint' => 100],
            'driver'          => ['type' => 'VARCHAR', 'constraint' => 150],
            'is_enabled'      => ['type' => 'TINYINT', 'constraint' => 1, 'default' => 1],
            'capabilities_json' => ['type' => 'JSON', 'null' => true],
            'created_at'      => ['type' => 'DATETIME', 'null' => true],
            'updated_at'      => ['type' => 'DATETIME', 'null' => true],
        ]);
        $this->forge->addKey('id', true);
        $this->forge->addUniqueKey('code');
        $this->forge->createTable('wifi_providers', true);

        // ── Per-branch settings ─────────────────────────────────────
        $this->forge->addField([
            'id'                        => ['type' => 'INT', 'constraint' => 10, 'unsigned' => true, 'auto_increment' => true],
            'restaurant_id'             => ['type' => 'INT', 'constraint' => 10, 'unsigned' => true],
            'branch_id'                 => ['type' => 'INT', 'constraint' => 10, 'unsigned' => true],
            'is_enabled'                => ['type' => 'TINYINT', 'constraint' => 1, 'default' => 0],
            'ssid'                      => ['type' => 'VARCHAR', 'constraint' => 100, 'null' => true],
            'provider_code'             => ['type' => 'VARCHAR', 'constraint' => 50, 'null' => true],
            'session_duration_min'      => ['type' => 'INT', 'constraint' => 11, 'default' => 60],
            'max_concurrent_connections'=> ['type' => 'INT', 'constraint' => 11, 'default' => 50],
            'per_device_limit'          => ['type' => 'INT', 'constraint' => 11, 'default' => 1],
            'reconnection_policy'       => ['type' => 'ENUM', 'constraint' => ['allow', 'deny', 'limited'], 'default' => 'limited'],
            'speed_limit_down_kbps'     => ['type' => 'INT', 'constraint' => 11, 'null' => true],
            'speed_limit_up_kbps'       => ['type' => 'INT', 'constraint' => 11, 'null' => true],
            'daily_time_limit_min'      => ['type' => 'INT', 'constraint' => 11, 'null' => true],
            'auth_type'                 => ['type' => 'ENUM', 'constraint' => ['voucher', 'radius', 'click_through', 'provider_managed'], 'default' => 'voucher'],
            'voucher_policy'            => ['type' => 'ENUM', 'constraint' => ['one_time', 'multi_use', 'time_limited'], 'default' => 'one_time'],
            'terms_text'                => ['type' => 'TEXT', 'null' => true],
            'privacy_text'              => ['type' => 'TEXT', 'null' => true],
            'auto_expire'               => ['type' => 'TINYINT', 'constraint' => 1, 'default' => 1],
            'created_at'                => ['type' => 'DATETIME', 'null' => true],
            'updated_at'                => ['type' => 'DATETIME', 'null' => true],
        ]);
        $this->forge->addKey('id', true);
        $this->forge->addUniqueKey(['restaurant_id', 'branch_id']);
        $this->forge->addForeignKey('restaurant_id', 'restaurants', 'id', 'CASCADE', 'CASCADE');
        $this->forge->addForeignKey('branch_id', 'branches', 'id', 'CASCADE', 'CASCADE');
        $this->forge->createTable('wifi_settings', true);

        // ── Encrypted provider credentials ─────────────────────────
        $this->forge->addField([
            'id'                   => ['type' => 'INT', 'constraint' => 10, 'unsigned' => true, 'auto_increment' => true],
            'restaurant_id'        => ['type' => 'INT', 'constraint' => 10, 'unsigned' => true],
            'branch_id'            => ['type' => 'INT', 'constraint' => 10, 'unsigned' => true],
            'provider_code'        => ['type' => 'VARCHAR', 'constraint' => 50],
            'label'                => ['type' => 'VARCHAR', 'constraint' => 100, 'default' => 'default'],
            'credentials_encrypted'=> ['type' => 'TEXT'],
            'is_active'            => ['type' => 'TINYINT', 'constraint' => 1, 'default' => 1],
            'last_tested_at'       => ['type' => 'DATETIME', 'null' => true],
            'last_test_status'     => ['type' => 'ENUM', 'constraint' => ['unknown', 'ok', 'failed'], 'default' => 'unknown'],
            'last_test_message'    => ['type' => 'VARCHAR', 'constraint' => 255, 'null' => true],
            'created_at'           => ['type' => 'DATETIME', 'null' => true],
            'updated_at'           => ['type' => 'DATETIME', 'null' => true],
        ]);
        $this->forge->addKey('id', true);
        $this->forge->addUniqueKey(['branch_id', 'provider_code', 'label']);
        $this->forge->addKey('restaurant_id');
        $this->forge->addForeignKey('restaurant_id', 'restaurants', 'id', 'CASCADE', 'CASCADE');
        $this->forge->addForeignKey('branch_id', 'branches', 'id', 'CASCADE', 'CASCADE');
        $this->forge->createTable('wifi_credentials', true);

        // ── Access policies ─────────────────────────────────────────
        $this->forge->addField([
            'id'            => ['type' => 'INT', 'constraint' => 10, 'unsigned' => true, 'auto_increment' => true],
            'restaurant_id' => ['type' => 'INT', 'constraint' => 10, 'unsigned' => true],
            'branch_id'     => ['type' => 'INT', 'constraint' => 10, 'unsigned' => true],
            'name'          => ['type' => 'VARCHAR', 'constraint' => 100],
            'policy_type'   => ['type' => 'ENUM', 'constraint' => ['speed', 'time', 'device', 'access'], 'default' => 'access'],
            'rules_json'    => ['type' => 'JSON', 'null' => true],
            'is_active'     => ['type' => 'TINYINT', 'constraint' => 1, 'default' => 1],
            'priority'      => ['type' => 'INT', 'constraint' => 11, 'default' => 0],
            'created_at'    => ['type' => 'DATETIME', 'null' => true],
            'updated_at'    => ['type' => 'DATETIME', 'null' => true],
        ]);
        $this->forge->addKey('id', true);
        $this->forge->addKey(['branch_id', 'is_active']);
        $this->forge->addForeignKey('restaurant_id', 'restaurants', 'id', 'CASCADE', 'CASCADE');
        $this->forge->addForeignKey('branch_id', 'branches', 'id', 'CASCADE', 'CASCADE');
        $this->forge->createTable('wifi_access_policies', true);

        // ── Vouchers ────────────────────────────────────────────────
        $this->forge->addField([
            'id'             => ['type' => 'INT', 'constraint' => 10, 'unsigned' => true, 'auto_increment' => true],
            'restaurant_id'  => ['type' => 'INT', 'constraint' => 10, 'unsigned' => true],
            'branch_id'      => ['type' => 'INT', 'constraint' => 10, 'unsigned' => true],
            'code_hash'      => ['type' => 'CHAR', 'constraint' => 64],
            'code_prefix'    => ['type' => 'VARCHAR', 'constraint' => 12, 'null' => true],
            'code_encrypted' => ['type' => 'TEXT', 'null' => true],
            'max_uses'       => ['type' => 'INT', 'constraint' => 11, 'default' => 1],
            'used_count'     => ['type' => 'INT', 'constraint' => 11, 'default' => 0],
            'duration_min'   => ['type' => 'INT', 'constraint' => 11, 'null' => true],
            'data_limit_mb'  => ['type' => 'INT', 'constraint' => 11, 'null' => true],
            'expires_at'     => ['type' => 'DATETIME', 'null' => true],
            'is_active'      => ['type' => 'TINYINT', 'constraint' => 1, 'default' => 1],
            'created_by'     => ['type' => 'INT', 'constraint' => 10, 'unsigned' => true, 'null' => true],
            'created_at'     => ['type' => 'DATETIME', 'null' => true],
            'updated_at'     => ['type' => 'DATETIME', 'null' => true],
        ]);
        $this->forge->addKey('id', true);
        $this->forge->addUniqueKey('code_hash');
        $this->forge->addKey(['branch_id', 'is_active']);
        $this->forge->addForeignKey('restaurant_id', 'restaurants', 'id', 'CASCADE', 'CASCADE');
        $this->forge->addForeignKey('branch_id', 'branches', 'id', 'CASCADE', 'CASCADE');
        $this->forge->addForeignKey('created_by', 'users', 'id', 'SET NULL', 'SET NULL');
        $this->forge->createTable('wifi_vouchers', true);

        // ── Guest access sessions ───────────────────────────────────
        $this->forge->addField([
            'id'                 => ['type' => 'INT', 'constraint' => 10, 'unsigned' => true, 'auto_increment' => true],
            'restaurant_id'      => ['type' => 'INT', 'constraint' => 10, 'unsigned' => true],
            'branch_id'          => ['type' => 'INT', 'constraint' => 10, 'unsigned' => true],
            'table_id'           => ['type' => 'INT', 'constraint' => 10, 'unsigned' => true, 'null' => true],
            'provider_code'      => ['type' => 'VARCHAR', 'constraint' => 50],
            'credential_id'      => ['type' => 'INT', 'constraint' => 10, 'unsigned' => true, 'null' => true],
            'session_ref'        => ['type' => 'VARCHAR', 'constraint' => 64],
            'provider_session_id'=> ['type' => 'VARCHAR', 'constraint' => 191, 'null' => true],
            'device_mac'         => ['type' => 'VARCHAR', 'constraint' => 32, 'null' => true],
            'device_ip'          => ['type' => 'VARCHAR', 'constraint' => 45, 'null' => true],
            'device_name'        => ['type' => 'VARCHAR', 'constraint' => 150, 'null' => true],
            'guest_name'         => ['type' => 'VARCHAR', 'constraint' => 150, 'null' => true],
            'guest_phone'        => ['type' => 'VARCHAR', 'constraint' => 30, 'null' => true],
            'auth_method'        => ['type' => 'VARCHAR', 'constraint' => 30, 'default' => 'voucher'],
            'status'             => ['type' => 'ENUM', 'constraint' => ['pending', 'active', 'expired', 'disconnected', 'blocked', 'failed', 'unavailable'], 'default' => 'pending'],
            'started_at'         => ['type' => 'DATETIME', 'null' => true],
            'expires_at'         => ['type' => 'DATETIME', 'null' => true],
            'ended_at'           => ['type' => 'DATETIME', 'null' => true],
            'last_seen_at'       => ['type' => 'DATETIME', 'null' => true],
            'bytes_in'           => ['type' => 'BIGINT', 'constraint' => 20, 'unsigned' => true, 'default' => 0],
            'bytes_out'          => ['type' => 'BIGINT', 'constraint' => 20, 'unsigned' => true, 'default' => 0],
            'disconnect_reason'  => ['type' => 'VARCHAR', 'constraint' => 255, 'null' => true],
            'created_at'         => ['type' => 'DATETIME', 'null' => true],
            'updated_at'         => ['type' => 'DATETIME', 'null' => true],
        ]);
        $this->forge->addKey('id', true);
        $this->forge->addUniqueKey('session_ref');
        $this->forge->addKey(['branch_id', 'status']);
        $this->forge->addKey(['restaurant_id', 'created_at']);
        $this->forge->addKey('device_mac');
        $this->forge->addKey('expires_at');
        $this->forge->addForeignKey('restaurant_id', 'restaurants', 'id', 'CASCADE', 'CASCADE');
        $this->forge->addForeignKey('branch_id', 'branches', 'id', 'CASCADE', 'CASCADE');
        $this->forge->addForeignKey('table_id', 'tables', 'id', 'SET NULL', 'SET NULL');
        $this->forge->createTable('wifi_access_sessions', true);

        // ── Session events (idempotent accounting / audit trail) ────
        $this->forge->addField([
            'id'            => ['type' => 'INT', 'constraint' => 10, 'unsigned' => true, 'auto_increment' => true],
            'restaurant_id' => ['type' => 'INT', 'constraint' => 10, 'unsigned' => true],
            'branch_id'     => ['type' => 'INT', 'constraint' => 10, 'unsigned' => true],
            'session_id'    => ['type' => 'INT', 'constraint' => 10, 'unsigned' => true, 'null' => true],
            'event_key'     => ['type' => 'VARCHAR', 'constraint' => 191],
            'event_type'    => ['type' => 'VARCHAR', 'constraint' => 50],
            'source'        => ['type' => 'VARCHAR', 'constraint' => 30, 'default' => 'provider'],
            'payload_json'  => ['type' => 'JSON', 'null' => true],
            'processed_at'  => ['type' => 'DATETIME', 'null' => true],
            'created_at'    => ['type' => 'DATETIME', 'null' => true],
        ]);
        $this->forge->addKey('id', true);
        $this->forge->addUniqueKey('event_key');
        $this->forge->addKey(['branch_id', 'event_type']);
        $this->forge->addForeignKey('restaurant_id', 'restaurants', 'id', 'CASCADE', 'CASCADE');
        $this->forge->addForeignKey('branch_id', 'branches', 'id', 'CASCADE', 'CASCADE');
        $this->forge->addForeignKey('session_id', 'wifi_access_sessions', 'id', 'SET NULL', 'SET NULL');
        $this->forge->createTable('wifi_session_events', true);

        // ── Blocked devices ─────────────────────────────────────────
        $this->forge->addField([
            'id'            => ['type' => 'INT', 'constraint' => 10, 'unsigned' => true, 'auto_increment' => true],
            'restaurant_id' => ['type' => 'INT', 'constraint' => 10, 'unsigned' => true],
            'branch_id'     => ['type' => 'INT', 'constraint' => 10, 'unsigned' => true],
            'device_mac'    => ['type' => 'VARCHAR', 'constraint' => 32],
            'device_name'   => ['type' => 'VARCHAR', 'constraint' => 150, 'null' => true],
            'reason'        => ['type' => 'VARCHAR', 'constraint' => 255, 'null' => true],
            'blocked_by'    => ['type' => 'INT', 'constraint' => 10, 'unsigned' => true, 'null' => true],
            'blocked_at'    => ['type' => 'DATETIME', 'null' => true],
            'unblocked_at'  => ['type' => 'DATETIME', 'null' => true],
            'is_active'     => ['type' => 'TINYINT', 'constraint' => 1, 'default' => 1],
            'created_at'    => ['type' => 'DATETIME', 'null' => true],
            'updated_at'    => ['type' => 'DATETIME', 'null' => true],
        ]);
        $this->forge->addKey('id', true);
        $this->forge->addUniqueKey(['branch_id', 'device_mac']);
        $this->forge->addKey(['branch_id', 'is_active']);
        $this->forge->addForeignKey('restaurant_id', 'restaurants', 'id', 'CASCADE', 'CASCADE');
        $this->forge->addForeignKey('branch_id', 'branches', 'id', 'CASCADE', 'CASCADE');
        $this->forge->addForeignKey('blocked_by', 'users', 'id', 'SET NULL', 'SET NULL');
        $this->forge->createTable('wifi_blocked_devices', true);

        // ── Usage logs (accounting snapshots / reconciliation) ──────
        $this->forge->addField([
            'id'               => ['type' => 'INT', 'constraint' => 10, 'unsigned' => true, 'auto_increment' => true],
            'restaurant_id'    => ['type' => 'INT', 'constraint' => 10, 'unsigned' => true],
            'branch_id'        => ['type' => 'INT', 'constraint' => 10, 'unsigned' => true],
            'session_id'       => ['type' => 'INT', 'constraint' => 10, 'unsigned' => true],
            'recorded_at'      => ['type' => 'DATETIME'],
            'bytes_in'         => ['type' => 'BIGINT', 'constraint' => 20, 'unsigned' => true, 'default' => 0],
            'bytes_out'        => ['type' => 'BIGINT', 'constraint' => 20, 'unsigned' => true, 'default' => 0],
            'duration_seconds' => ['type' => 'INT', 'constraint' => 11, 'unsigned' => true, 'default' => 0],
            'source'           => ['type' => 'ENUM', 'constraint' => ['accounting', 'poll', 'manual'], 'default' => 'accounting'],
            'created_at'       => ['type' => 'DATETIME', 'null' => true],
        ]);
        $this->forge->addKey('id', true);
        $this->forge->addUniqueKey(['session_id', 'recorded_at']);
        $this->forge->addKey(['branch_id', 'recorded_at']);
        $this->forge->addForeignKey('restaurant_id', 'restaurants', 'id', 'CASCADE', 'CASCADE');
        $this->forge->addForeignKey('branch_id', 'branches', 'id', 'CASCADE', 'CASCADE');
        $this->forge->addForeignKey('session_id', 'wifi_access_sessions', 'id', 'CASCADE', 'CASCADE');
        $this->forge->createTable('wifi_usage_logs', true);

        // ── Edge connector registration ─────────────────────────────
        $this->forge->addField([
            'id'                => ['type' => 'INT', 'constraint' => 10, 'unsigned' => true, 'auto_increment' => true],
            'restaurant_id'     => ['type' => 'INT', 'constraint' => 10, 'unsigned' => true],
            'branch_id'         => ['type' => 'INT', 'constraint' => 10, 'unsigned' => true],
            'name'              => ['type' => 'VARCHAR', 'constraint' => 150],
            'connector_uid'     => ['type' => 'VARCHAR', 'constraint' => 64],
            'secret_hash'       => ['type' => 'VARCHAR', 'constraint' => 255],
            'secret_encrypted'  => ['type' => 'TEXT', 'null' => true],
            'version'           => ['type' => 'VARCHAR', 'constraint' => 30, 'null' => true],
            'status'            => ['type' => 'ENUM', 'constraint' => ['pending', 'active', 'revoked'], 'default' => 'pending'],
            'capabilities_json' => ['type' => 'JSON', 'null' => true],
            'last_heartbeat_at' => ['type' => 'DATETIME', 'null' => true],
            'last_ip'           => ['type' => 'VARCHAR', 'constraint' => 45, 'null' => true],
            'created_at'        => ['type' => 'DATETIME', 'null' => true],
            'updated_at'        => ['type' => 'DATETIME', 'null' => true],
            'revoked_at'        => ['type' => 'DATETIME', 'null' => true],
        ]);
        $this->forge->addKey('id', true);
        $this->forge->addUniqueKey('connector_uid');
        $this->forge->addKey(['branch_id', 'status']);
        $this->forge->addForeignKey('restaurant_id', 'restaurants', 'id', 'CASCADE', 'CASCADE');
        $this->forge->addForeignKey('branch_id', 'branches', 'id', 'CASCADE', 'CASCADE');
        $this->forge->createTable('wifi_connector_devices', true);

        // ── Outbound command queue ──────────────────────────────────
        $this->forge->addField([
            'id'            => ['type' => 'INT', 'constraint' => 10, 'unsigned' => true, 'auto_increment' => true],
            'connector_id'  => ['type' => 'INT', 'constraint' => 10, 'unsigned' => true],
            'restaurant_id' => ['type' => 'INT', 'constraint' => 10, 'unsigned' => true],
            'branch_id'     => ['type' => 'INT', 'constraint' => 10, 'unsigned' => true],
            'command_ref'   => ['type' => 'VARCHAR', 'constraint' => 64],
            'type'          => ['type' => 'VARCHAR', 'constraint' => 50],
            'payload_json'  => ['type' => 'JSON', 'null' => true],
            'status'        => ['type' => 'ENUM', 'constraint' => ['queued', 'delivered', 'acked', 'failed', 'expired'], 'default' => 'queued'],
            'attempts'      => ['type' => 'INT', 'constraint' => 11, 'default' => 0],
            'available_at'  => ['type' => 'DATETIME'],
            'expires_at'    => ['type' => 'DATETIME'],
            'delivered_at'  => ['type' => 'DATETIME', 'null' => true],
            'acked_at'      => ['type' => 'DATETIME', 'null' => true],
            'result_json'   => ['type' => 'JSON', 'null' => true],
            'created_at'    => ['type' => 'DATETIME', 'null' => true],
            'updated_at'    => ['type' => 'DATETIME', 'null' => true],
        ]);
        $this->forge->addKey('id', true);
        $this->forge->addUniqueKey('command_ref');
        $this->forge->addKey(['connector_id', 'status', 'available_at']);
        $this->forge->addForeignKey('connector_id', 'wifi_connector_devices', 'id', 'CASCADE', 'CASCADE');
        $this->forge->addForeignKey('restaurant_id', 'restaurants', 'id', 'CASCADE', 'CASCADE');
        $this->forge->addForeignKey('branch_id', 'branches', 'id', 'CASCADE', 'CASCADE');
        $this->forge->createTable('wifi_connector_commands', true);

        // ── Inbound signed events from connectors ───────────────────
        $this->forge->addField([
            'id'            => ['type' => 'INT', 'constraint' => 10, 'unsigned' => true, 'auto_increment' => true],
            'connector_id'  => ['type' => 'INT', 'constraint' => 10, 'unsigned' => true],
            'event_key'     => ['type' => 'VARCHAR', 'constraint' => 191],
            'event_type'    => ['type' => 'VARCHAR', 'constraint' => 50],
            'payload_json'  => ['type' => 'JSON', 'null' => true],
            'signature'     => ['type' => 'VARCHAR', 'constraint' => 255, 'null' => true],
            'received_at'   => ['type' => 'DATETIME'],
            'processed_at'  => ['type' => 'DATETIME', 'null' => true],
        ]);
        $this->forge->addKey('id', true);
        $this->forge->addUniqueKey('event_key');
        $this->forge->addKey(['connector_id', 'event_type']);
        $this->forge->addForeignKey('connector_id', 'wifi_connector_devices', 'id', 'CASCADE', 'CASCADE');
        $this->forge->createTable('wifi_connector_events', true);

        // ── Wi-Fi audit log ─────────────────────────────────────────
        $this->forge->addField([
            'id'            => ['type' => 'INT', 'constraint' => 10, 'unsigned' => true, 'auto_increment' => true],
            'restaurant_id' => ['type' => 'INT', 'constraint' => 10, 'unsigned' => true],
            'branch_id'     => ['type' => 'INT', 'constraint' => 10, 'unsigned' => true],
            'user_id'       => ['type' => 'INT', 'constraint' => 10, 'unsigned' => true, 'null' => true],
            'connector_id'  => ['type' => 'INT', 'constraint' => 10, 'unsigned' => true, 'null' => true],
            'action'        => ['type' => 'VARCHAR', 'constraint' => 100],
            'entity_type'   => ['type' => 'VARCHAR', 'constraint' => 50, 'null' => true],
            'entity_id'     => ['type' => 'INT', 'constraint' => 10, 'unsigned' => true, 'null' => true],
            'details_json'  => ['type' => 'JSON', 'null' => true],
            'ip_address'    => ['type' => 'VARCHAR', 'constraint' => 45, 'null' => true],
            'created_at'    => ['type' => 'DATETIME', 'null' => true],
        ]);
        $this->forge->addKey('id', true);
        $this->forge->addKey(['branch_id', 'created_at']);
        $this->forge->addKey(['restaurant_id', 'action']);
        $this->forge->addForeignKey('restaurant_id', 'restaurants', 'id', 'CASCADE', 'CASCADE');
        $this->forge->addForeignKey('branch_id', 'branches', 'id', 'CASCADE', 'CASCADE');
        $this->forge->addForeignKey('user_id', 'users', 'id', 'SET NULL', 'SET NULL');
        $this->forge->createTable('wifi_audit_logs', true);

        // ── QR service requests (waiter / water / bill / feedback) ──
        $this->forge->addField([
            'id'            => ['type' => 'INT', 'constraint' => 10, 'unsigned' => true, 'auto_increment' => true],
            'restaurant_id' => ['type' => 'INT', 'constraint' => 10, 'unsigned' => true],
            'branch_id'     => ['type' => 'INT', 'constraint' => 10, 'unsigned' => true],
            'table_id'      => ['type' => 'INT', 'constraint' => 10, 'unsigned' => true],
            'type'          => ['type' => 'ENUM', 'constraint' => ['waiter', 'water', 'bill', 'feedback'], 'default' => 'waiter'],
            'status'        => ['type' => 'ENUM', 'constraint' => ['pending', 'acknowledged', 'completed', 'cancelled'], 'default' => 'pending'],
            'note'          => ['type' => 'VARCHAR', 'constraint' => 255, 'null' => true],
            'rating'        => ['type' => 'TINYINT', 'constraint' => 1, 'null' => true],
            'comment'       => ['type' => 'TEXT', 'null' => true],
            'requested_at'  => ['type' => 'DATETIME'],
            'handled_by'    => ['type' => 'INT', 'constraint' => 10, 'unsigned' => true, 'null' => true],
            'handled_at'    => ['type' => 'DATETIME', 'null' => true],
            'created_at'    => ['type' => 'DATETIME', 'null' => true],
            'updated_at'    => ['type' => 'DATETIME', 'null' => true],
        ]);
        $this->forge->addKey('id', true);
        $this->forge->addKey(['branch_id', 'status', 'type']);
        $this->forge->addKey(['table_id', 'created_at']);
        $this->forge->addForeignKey('restaurant_id', 'restaurants', 'id', 'CASCADE', 'CASCADE');
        $this->forge->addForeignKey('branch_id', 'branches', 'id', 'CASCADE', 'CASCADE');
        $this->forge->addForeignKey('table_id', 'tables', 'id', 'CASCADE', 'CASCADE');
        $this->forge->addForeignKey('handled_by', 'users', 'id', 'SET NULL', 'SET NULL');
        $this->forge->createTable('table_service_requests', true);

        // Seed the provider catalogue. Capabilities are computed by each driver
        // at runtime; this table only records availability/visibility.
        $now = date('Y-m-d H:i:s');
        $this->db->table('wifi_providers')->insertBatch([
            ['code' => 'voucher',  'name' => 'DinoviX Voucher (local reference)', 'driver' => 'App\\Libraries\\Wifi\\Providers\\VoucherProvider',  'is_enabled' => 1, 'created_at' => $now, 'updated_at' => $now],
            ['code' => 'radius',   'name' => 'FreeRADIUS / RADIUS (SQL)',          'driver' => 'App\\Libraries\\Wifi\\Providers\\RadiusSqlProvider', 'is_enabled' => 1, 'created_at' => $now, 'updated_at' => $now],
            ['code' => 'mikrotik', 'name' => 'MikroTik RouterOS',                   'driver' => 'App\\Libraries\\Wifi\\Providers\\MikroTikProvider',  'is_enabled' => 1, 'created_at' => $now, 'updated_at' => $now],
            ['code' => 'unifi',    'name' => 'Ubiquiti UniFi',                      'driver' => 'App\\Libraries\\Wifi\\Providers\\UniFiProvider',     'is_enabled' => 1, 'created_at' => $now, 'updated_at' => $now],
            ['code' => 'omada',    'name' => 'TP-Link Omada',                       'driver' => 'App\\Libraries\\Wifi\\Providers\\OmadaProvider',     'is_enabled' => 1, 'created_at' => $now, 'updated_at' => $now],
        ]);
    }

    public function down(): void
    {
        foreach ([
            'table_service_requests',
            'wifi_audit_logs',
            'wifi_connector_events',
            'wifi_connector_commands',
            'wifi_connector_devices',
            'wifi_usage_logs',
            'wifi_blocked_devices',
            'wifi_session_events',
            'wifi_access_sessions',
            'wifi_vouchers',
            'wifi_access_policies',
            'wifi_credentials',
            'wifi_settings',
            'wifi_providers',
        ] as $table) {
            $this->forge->dropTable($table, true);
        }
    }
}
