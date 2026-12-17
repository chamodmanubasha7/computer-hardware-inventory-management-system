<?php

namespace App\Database\Migrations;

use CodeIgniter\Database\Migration;

/**
 * Bank transfer payments: the store's bank accounts (managed by Admin), one payment record per
 * bank-transfer order with its verification status, every receipt the customer uploads (kept as
 * history), and in-app notifications. orders.payment_status stays the overall "is it paid" field:
 * it becomes Paid only when a payment is verified.
 */
class CreateBankTransferPayments extends Migration
{
    public function up()
    {
        $this->forge->addField([
            'id'             => ['type' => 'INT', 'constraint' => 11, 'unsigned' => true, 'auto_increment' => true],
            'bank_name'      => ['type' => 'VARCHAR', 'constraint' => 120],
            'account_holder' => ['type' => 'VARCHAR', 'constraint' => 150],
            'account_number' => ['type' => 'VARCHAR', 'constraint' => 40],
            'branch_name'    => ['type' => 'VARCHAR', 'constraint' => 120],
            'branch_code'    => ['type' => 'VARCHAR', 'constraint' => 20, 'null' => true],
            'logo'           => ['type' => 'VARCHAR', 'constraint' => 255, 'null' => true],
            'is_active'      => ['type' => 'TINYINT', 'constraint' => 1, 'default' => 1],
            'created_by'     => ['type' => 'INT', 'constraint' => 11, 'unsigned' => true, 'null' => true],
            'updated_by'     => ['type' => 'INT', 'constraint' => 11, 'unsigned' => true, 'null' => true],
            'created_at'     => ['type' => 'DATETIME', 'null' => true],
            'updated_at'     => ['type' => 'DATETIME', 'null' => true],
        ]);
        $this->forge->addKey('id', true);
        $this->forge->addUniqueKey(['bank_name', 'account_number']);
        $this->forge->addKey('is_active');
        $this->forge->addForeignKey('created_by', 'users', 'id', 'CASCADE', 'SET NULL');
        $this->forge->addForeignKey('updated_by', 'users', 'id', 'CASCADE', 'SET NULL');
        $this->forge->createTable('bank_accounts', true);

        $this->forge->addField([
            'id'                     => ['type' => 'INT', 'constraint' => 11, 'unsigned' => true, 'auto_increment' => true],
            'order_id'               => ['type' => 'INT', 'constraint' => 11, 'unsigned' => true],
            'user_id'                => ['type' => 'INT', 'constraint' => 11, 'unsigned' => true],
            'payment_method'         => ['type' => 'VARCHAR', 'constraint' => 30],
            // Copied from the order total on the server; never taken from a form.
            'amount'                 => ['type' => 'DECIMAL', 'constraint' => '12,2'],
            'currency'               => ['type' => 'VARCHAR', 'constraint' => 3],
            'reference_number'       => ['type' => 'VARCHAR', 'constraint' => 30],
            'status'                 => ['type' => 'VARCHAR', 'constraint' => 30, 'default' => 'Awaiting Payment'],
            // The store account the customer says they paid into, and their bank's transaction reference.
            'bank_account_id'        => ['type' => 'INT', 'constraint' => 11, 'unsigned' => true, 'null' => true],
            'transaction_reference'  => ['type' => 'VARCHAR', 'constraint' => 120, 'null' => true],
            'rejection_reason'       => ['type' => 'VARCHAR', 'constraint' => 500, 'null' => true],
            // The bank statement reference the verifier checked, who verified it and when.
            'verification_reference' => ['type' => 'VARCHAR', 'constraint' => 120, 'null' => true],
            'verified_by'            => ['type' => 'INT', 'constraint' => 11, 'unsigned' => true, 'null' => true],
            'verified_at'            => ['type' => 'DATETIME', 'null' => true],
            'created_at'             => ['type' => 'DATETIME', 'null' => true],
            'updated_at'             => ['type' => 'DATETIME', 'null' => true],
        ]);
        $this->forge->addKey('id', true);
        $this->forge->addUniqueKey('order_id');
        $this->forge->addKey('status');
        $this->forge->addForeignKey('order_id', 'orders', 'id', 'CASCADE', 'RESTRICT');
        $this->forge->addForeignKey('user_id', 'users', 'id', 'CASCADE', 'RESTRICT');
        $this->forge->addForeignKey('bank_account_id', 'bank_accounts', 'id', 'CASCADE', 'SET NULL');
        $this->forge->addForeignKey('verified_by', 'users', 'id', 'CASCADE', 'SET NULL');
        $this->forge->createTable('payments', true);

        $this->forge->addField([
            'id'            => ['type' => 'INT', 'constraint' => 11, 'unsigned' => true, 'auto_increment' => true],
            'payment_id'    => ['type' => 'INT', 'constraint' => 11, 'unsigned' => true],
            'user_id'       => ['type' => 'INT', 'constraint' => 11, 'unsigned' => true],
            // Relative to WRITEPATH, outside the web root: only served through access-checked routes.
            'file_path'     => ['type' => 'VARCHAR', 'constraint' => 255],
            'original_name' => ['type' => 'VARCHAR', 'constraint' => 255],
            'mime_type'     => ['type' => 'VARCHAR', 'constraint' => 60],
            'file_size'     => ['type' => 'INT', 'constraint' => 11, 'unsigned' => true],
            'file_hash'     => ['type' => 'CHAR', 'constraint' => 64],
            // Current, Replaced, Rejected or Accepted.
            'status'        => ['type' => 'VARCHAR', 'constraint' => 20, 'default' => 'Current'],
            'created_at'    => ['type' => 'DATETIME', 'null' => true],
        ]);
        $this->forge->addKey('id', true);
        $this->forge->addKey(['payment_id', 'status']);
        $this->forge->addForeignKey('payment_id', 'payments', 'id', 'CASCADE', 'CASCADE');
        $this->forge->addForeignKey('user_id', 'users', 'id', 'CASCADE', 'RESTRICT');
        $this->forge->createTable('payment_receipts', true);

        $this->forge->addField([
            'id'         => ['type' => 'INT', 'constraint' => 11, 'unsigned' => true, 'auto_increment' => true],
            'user_id'    => ['type' => 'INT', 'constraint' => 11, 'unsigned' => true],
            'title'      => ['type' => 'VARCHAR', 'constraint' => 150],
            'message'    => ['type' => 'VARCHAR', 'constraint' => 500],
            'url'        => ['type' => 'VARCHAR', 'constraint' => 255, 'null' => true],
            'read_at'    => ['type' => 'DATETIME', 'null' => true],
            'created_at' => ['type' => 'DATETIME', 'null' => true],
        ]);
        $this->forge->addKey('id', true);
        $this->forge->addKey(['user_id', 'read_at']);
        $this->forge->addForeignKey('user_id', 'users', 'id', 'CASCADE', 'CASCADE');
        $this->forge->createTable('notifications', true);

        // A payment record for each existing bank-transfer order, matching its recorded payment status.
        $now = date('Y-m-d H:i:s');
        $orders = $this->db->table('orders')->where('payment_method', 'bank_transfer')->get()->getResultArray();
        foreach ($orders as $order) {
            $status = match ($order['payment_status']) {
                'Paid' => 'Payment Verified',
                'Refunded' => 'Refunded',
                default => 'Awaiting Payment',
            };
            $this->db->table('payments')->insert([
                'order_id' => $order['id'],
                'user_id' => $order['user_id'],
                'payment_method' => 'bank_transfer',
                'amount' => $order['total_amount'],
                'currency' => $order['currency'],
                'reference_number' => $order['order_number'],
                'status' => $status,
                'verification_reference' => $status === 'Awaiting Payment' ? null : $order['payment_reference'],
                'created_at' => $order['created_at'],
                'updated_at' => $now,
            ]);
        }
    }

    public function down()
    {
        $this->forge->dropTable('notifications', true);
        $this->forge->dropTable('payment_receipts', true);
        $this->forge->dropTable('payments', true);
        $this->forge->dropTable('bank_accounts', true);
    }
}
