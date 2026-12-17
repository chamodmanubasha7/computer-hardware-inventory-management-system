<?php

namespace App\Database\Migrations;

use App\Libraries\Invoices;
use CodeIgniter\Database\Migration;

/**
 * Invoices: one per order (unique order_id), issued when the order is placed. Customer details,
 * lines and totals are copied from the order at that moment, so later price or product edits never
 * change an issued invoice. Only the payment status and invoice status follow the order afterwards.
 * Invoices are never deleted: the foreign keys refuse to delete an order or user that has one.
 *
 * Orders placed before this migration get their invoice here, from their own saved order data.
 */
class CreateInvoices extends Migration
{
    public function up()
    {
        $this->forge->addField([
            'id'               => ['type' => 'INT', 'constraint' => 11, 'unsigned' => true, 'auto_increment' => true],
            // INV-<year>-<id, 6 digits>; set right after the row is inserted, in the same transaction.
            'invoice_number'   => ['type' => 'VARCHAR', 'constraint' => 30, 'null' => true],
            'order_id'         => ['type' => 'INT', 'constraint' => 11, 'unsigned' => true],
            'user_id'          => ['type' => 'INT', 'constraint' => 11, 'unsigned' => true],
            'order_number'     => ['type' => 'VARCHAR', 'constraint' => 30],
            'invoice_date'     => ['type' => 'DATETIME'],
            'order_date'       => ['type' => 'DATETIME'],
            'customer_name'    => ['type' => 'VARCHAR', 'constraint' => 120],
            'customer_email'   => ['type' => 'VARCHAR', 'constraint' => 190],
            'customer_phone'   => ['type' => 'VARCHAR', 'constraint' => 30],
            'billing_address'  => ['type' => 'VARCHAR', 'constraint' => 500],
            'delivery_address' => ['type' => 'VARCHAR', 'constraint' => 500],
            'currency'         => ['type' => 'VARCHAR', 'constraint' => 3],
            'subtotal'         => ['type' => 'DECIMAL', 'constraint' => '12,2'],
            'delivery_fee'     => ['type' => 'DECIMAL', 'constraint' => '12,2', 'default' => '0.00'],
            'discount'         => ['type' => 'DECIMAL', 'constraint' => '12,2', 'default' => '0.00'],
            'tax_amount'       => ['type' => 'DECIMAL', 'constraint' => '12,2', 'default' => '0.00'],
            'total_amount'     => ['type' => 'DECIMAL', 'constraint' => '12,2'],
            'payment_method'   => ['type' => 'VARCHAR', 'constraint' => 30],
            'payment_status'   => ['type' => 'VARCHAR', 'constraint' => 30],
            // Issued, Cancelled (order cancelled) or Refunded (payment refunded).
            'status'           => ['type' => 'VARCHAR', 'constraint' => 20, 'default' => 'Issued'],
            'created_at'       => ['type' => 'DATETIME', 'null' => true],
            'updated_at'       => ['type' => 'DATETIME', 'null' => true],
        ]);
        $this->forge->addKey('id', true);
        $this->forge->addUniqueKey('invoice_number');
        $this->forge->addUniqueKey('order_id');
        $this->forge->addKey('invoice_date');
        $this->forge->addKey('payment_status');
        $this->forge->addForeignKey('order_id', 'orders', 'id', 'CASCADE', 'RESTRICT');
        $this->forge->addForeignKey('user_id', 'users', 'id', 'CASCADE', 'RESTRICT');
        $this->forge->createTable('invoices', true);

        $this->forge->addField([
            'id'          => ['type' => 'INT', 'constraint' => 11, 'unsigned' => true, 'auto_increment' => true],
            'invoice_id'  => ['type' => 'INT', 'constraint' => 11, 'unsigned' => true],
            'line_no'     => ['type' => 'SMALLINT', 'constraint' => 5, 'unsigned' => true],
            'description' => ['type' => 'VARCHAR', 'constraint' => 150],
            'brand_model' => ['type' => 'VARCHAR', 'constraint' => 210, 'null' => true],
            'category'    => ['type' => 'VARCHAR', 'constraint' => 100, 'null' => true],
            // Asset tags of the units on this line, comma separated.
            'unit_refs'   => ['type' => 'TEXT', 'null' => true],
            'image'       => ['type' => 'VARCHAR', 'constraint' => 255, 'null' => true],
            'quantity'    => ['type' => 'INT', 'constraint' => 11, 'unsigned' => true],
            'unit_price'  => ['type' => 'DECIMAL', 'constraint' => '12,2'],
            'line_total'  => ['type' => 'DECIMAL', 'constraint' => '12,2'],
        ]);
        $this->forge->addKey('id', true);
        $this->forge->addKey(['invoice_id', 'line_no']);
        $this->forge->addForeignKey('invoice_id', 'invoices', 'id', 'CASCADE', 'RESTRICT');
        $this->forge->createTable('invoice_items', true);

        // Existing orders, oldest first, dated when they were placed.
        $invoices = new Invoices($this->db);
        foreach ($this->db->table('orders')->select('id, created_at')->orderBy('id')->get()->getResultArray() as $order) {
            $this->db->transStart();
            $invoices->createForOrder((int) $order['id'], $order['created_at']);
            $this->db->transComplete();
        }
    }

    public function down()
    {
        $this->forge->dropTable('invoice_items', true);
        $this->forge->dropTable('invoices', true);
    }
}
