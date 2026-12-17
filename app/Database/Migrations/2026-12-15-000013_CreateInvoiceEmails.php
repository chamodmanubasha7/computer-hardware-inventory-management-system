<?php

namespace App\Database\Migrations;

use CodeIgniter\Database\Migration;

/**
 * Invoice email history: one row per email (invoice email or payment confirmation) with its
 * delivery status. Automatic emails carry a unique dedupe_key, so an order's automatic invoice
 * email and its payment confirmation can each exist only once; manual resends add new rows.
 * A retry re-sends the same row (retry_count goes up). Rows are kept as history.
 */
class CreateInvoiceEmails extends Migration
{
    public function up()
    {
        $this->forge->addField([
            'id'              => ['type' => 'INT', 'constraint' => 11, 'unsigned' => true, 'auto_increment' => true],
            'order_id'        => ['type' => 'INT', 'constraint' => 11, 'unsigned' => true],
            'invoice_id'      => ['type' => 'INT', 'constraint' => 11, 'unsigned' => true],
            // invoice | payment_confirmation
            'type'            => ['type' => 'VARCHAR', 'constraint' => 30, 'default' => 'invoice'],
            // automatic | admin_resend | customer_request
            'source'          => ['type' => 'VARCHAR', 'constraint' => 20, 'default' => 'automatic'],
            'dedupe_key'      => ['type' => 'VARCHAR', 'constraint' => 60, 'null' => true],
            'recipient_email' => ['type' => 'VARCHAR', 'constraint' => 190],
            'subject'         => ['type' => 'VARCHAR', 'constraint' => 200],
            // Private file under writable/ (never a public URL).
            'attachment_path' => ['type' => 'VARCHAR', 'constraint' => 255, 'null' => true],
            // Pending | Sent | Failed
            'status'          => ['type' => 'VARCHAR', 'constraint' => 10, 'default' => 'Pending'],
            'retry_count'     => ['type' => 'INT', 'constraint' => 11, 'unsigned' => true, 'default' => 0],
            'error_message'   => ['type' => 'VARCHAR', 'constraint' => 500, 'null' => true],
            'requested_by'    => ['type' => 'INT', 'constraint' => 11, 'unsigned' => true, 'null' => true],
            'last_attempt_at' => ['type' => 'DATETIME', 'null' => true],
            'sent_at'         => ['type' => 'DATETIME', 'null' => true],
            'created_at'      => ['type' => 'DATETIME', 'null' => true],
            'updated_at'      => ['type' => 'DATETIME', 'null' => true],
        ]);
        $this->forge->addKey('id', true);
        $this->forge->addUniqueKey('dedupe_key');
        $this->forge->addKey(['invoice_id', 'type']);
        $this->forge->addKey('status');
        $this->forge->addForeignKey('order_id', 'orders', 'id', 'CASCADE', 'RESTRICT');
        $this->forge->addForeignKey('invoice_id', 'invoices', 'id', 'CASCADE', 'RESTRICT');
        $this->forge->addForeignKey('requested_by', 'users', 'id', 'CASCADE', 'SET NULL');
        $this->forge->createTable('invoice_emails', true);
    }

    public function down()
    {
        $this->forge->dropTable('invoice_emails', true);
    }
}
