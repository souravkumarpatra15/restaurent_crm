<?php

namespace App\Database\Migrations;

use CodeIgniter\Database\Migration;

/**
 * Universal Open Orders support.
 *
 * Additive, idempotent enum extensions so every order type (dine-in,
 * takeaway, delivery, counter/walk-in) can be created, saved unpaid
 * (Pay Later) and settled later with full or partial payments.
 *
 *  - order_type: add 'counter' (walk-in / takeaway-counter sales).
 *  - status:     add 'draft' (saved, not yet sent) and 'dispatched'
 *                (delivery left the kitchen, payment may still be pending).
 *
 * payment_status already models unpaid/partial/paid/refunded and the
 * payments table already stores multiple rows per order (incl. 'failed'),
 * so no new payment tables are introduced.
 */
class AddUniversalOrderTypes extends Migration
{
    public function up(): void
    {
        if (!$this->db->tableExists('orders')) {
            return;
        }

        // order_type — full superset (existing values preserved)
        $this->db->query(
            "ALTER TABLE orders MODIFY COLUMN order_type
             ENUM('dine_in','takeaway','delivery','online','drive_through','counter')
             NOT NULL DEFAULT 'dine_in'"
        );

        // status — full superset (existing values preserved)
        $this->db->query(
            "ALTER TABLE orders MODIFY COLUMN status
             ENUM('pending','confirmed','preparing','ready','served','completed','cancelled','refunded','draft','dispatched')
             NOT NULL DEFAULT 'pending'"
        );
    }

    public function down(): void
    {
        // Additive only — reverting would risk dropping in-use values.
    }
}