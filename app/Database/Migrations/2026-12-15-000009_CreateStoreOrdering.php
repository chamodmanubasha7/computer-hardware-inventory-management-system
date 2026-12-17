<?php

namespace App\Database\Migrations;

use CodeIgniter\Database\Migration;

/**
 * Online ordering. Hardware is tracked as individual assets (one row per physical unit), so a cart
 * line and an order line each refer to one asset; buying it reserves that asset.
 */
class CreateStoreOrdering extends Migration
{
    public function up()
    {
        // Customer-facing selling price; purchase_cost stays internal.
        $this->forge->addColumn('assets', [
            'sale_price' => ['type' => 'DECIMAL', 'constraint' => '12,2', 'null' => true, 'after' => 'purchase_cost'],
        ]);

        $this->forge->addField([
            'id'         => ['type' => 'INT', 'constraint' => 11, 'unsigned' => true, 'auto_increment' => true],
            'user_id'    => ['type' => 'INT', 'constraint' => 11, 'unsigned' => true],
            'created_at' => ['type' => 'DATETIME', 'null' => true],
            'updated_at' => ['type' => 'DATETIME', 'null' => true],
        ]);
        $this->forge->addKey('id', true);
        $this->forge->addUniqueKey('user_id');
        $this->forge->addForeignKey('user_id', 'users', 'id', 'CASCADE', 'CASCADE');
        $this->forge->createTable('carts', true);

        $this->forge->addField([
            'id'         => ['type' => 'INT', 'constraint' => 11, 'unsigned' => true, 'auto_increment' => true],
            'cart_id'    => ['type' => 'INT', 'constraint' => 11, 'unsigned' => true],
            'asset_id'   => ['type' => 'INT', 'constraint' => 11, 'unsigned' => true],
            'quantity'   => ['type' => 'INT', 'constraint' => 11, 'unsigned' => true, 'default' => 1],
            'created_at' => ['type' => 'DATETIME', 'null' => true],
            'updated_at' => ['type' => 'DATETIME', 'null' => true],
        ]);
        $this->forge->addKey('id', true);
        $this->forge->addUniqueKey(['cart_id', 'asset_id']);
        $this->forge->addForeignKey('cart_id', 'carts', 'id', 'CASCADE', 'CASCADE');
        $this->forge->addForeignKey('asset_id', 'assets', 'id', 'CASCADE', 'CASCADE');
        $this->forge->createTable('cart_items', true);

        $this->forge->addField([
            'id'             => ['type' => 'INT', 'constraint' => 11, 'unsigned' => true, 'auto_increment' => true],
            'order_number'   => ['type' => 'VARCHAR', 'constraint' => 30],
            'user_id'        => ['type' => 'INT', 'constraint' => 11, 'unsigned' => true],
            'customer_name'  => ['type' => 'VARCHAR', 'constraint' => 120],
            'customer_email' => ['type' => 'VARCHAR', 'constraint' => 190],
            'customer_phone' => ['type' => 'VARCHAR', 'constraint' => 30],
            'delivery_address' => ['type' => 'VARCHAR', 'constraint' => 255],
            'delivery_city'  => ['type' => 'VARCHAR', 'constraint' => 100],
            'delivery_postal_code' => ['type' => 'VARCHAR', 'constraint' => 20],
            'delivery_notes' => ['type' => 'VARCHAR', 'constraint' => 500, 'null' => true],
            'subtotal'       => ['type' => 'DECIMAL', 'constraint' => '12,2'],
            'delivery_fee'   => ['type' => 'DECIMAL', 'constraint' => '12,2', 'default' => 0],
            'total_amount'   => ['type' => 'DECIMAL', 'constraint' => '12,2'],
            'currency'       => ['type' => 'VARCHAR', 'constraint' => 3],
            'payment_method' => ['type' => 'VARCHAR', 'constraint' => 30],
            'payment_status' => ['type' => 'VARCHAR', 'constraint' => 20, 'default' => 'Pending'],
            'payment_reference' => ['type' => 'VARCHAR', 'constraint' => 120, 'null' => true],
            'order_status'   => ['type' => 'VARCHAR', 'constraint' => 20, 'default' => 'Pending'],
            'checkout_token' => ['type' => 'VARCHAR', 'constraint' => 64],
            'created_at'     => ['type' => 'DATETIME', 'null' => true],
            'updated_at'     => ['type' => 'DATETIME', 'null' => true],
        ]);
        $this->forge->addKey('id', true);
        $this->forge->addUniqueKey('order_number');
        // One order per checkout page load: a double-click or resubmit cannot create a second order.
        $this->forge->addUniqueKey('checkout_token');
        $this->forge->addKey(['user_id', 'created_at']);
        $this->forge->addKey('order_status');
        $this->forge->addKey('payment_status');
        $this->forge->addForeignKey('user_id', 'users', 'id', 'RESTRICT', 'CASCADE');
        $this->forge->createTable('orders', true);

        $this->forge->addField([
            'id'          => ['type' => 'INT', 'constraint' => 11, 'unsigned' => true, 'auto_increment' => true],
            'order_id'    => ['type' => 'INT', 'constraint' => 11, 'unsigned' => true],
            'asset_id'    => ['type' => 'INT', 'constraint' => 11, 'unsigned' => true],
            // Snapshots keep past orders accurate if the hardware record changes later.
            'name_snapshot'      => ['type' => 'VARCHAR', 'constraint' => 150],
            'asset_tag_snapshot' => ['type' => 'VARCHAR', 'constraint' => 50],
            'brand_model_snapshot' => ['type' => 'VARCHAR', 'constraint' => 210, 'null' => true],
            'category_snapshot'  => ['type' => 'VARCHAR', 'constraint' => 100, 'null' => true],
            'image_snapshot'     => ['type' => 'VARCHAR', 'constraint' => 255, 'null' => true],
            'unit_price'  => ['type' => 'DECIMAL', 'constraint' => '12,2'],
            'quantity'    => ['type' => 'INT', 'constraint' => 11, 'unsigned' => true, 'default' => 1],
            'subtotal'    => ['type' => 'DECIMAL', 'constraint' => '12,2'],
            'created_at'  => ['type' => 'DATETIME', 'null' => true],
        ]);
        $this->forge->addKey('id', true);
        $this->forge->addKey('asset_id');
        $this->forge->addForeignKey('order_id', 'orders', 'id', 'CASCADE', 'CASCADE');
        // Ordered hardware keeps its record: it cannot be deleted while an order refers to it.
        $this->forge->addForeignKey('asset_id', 'assets', 'id', 'RESTRICT', 'CASCADE');
        $this->forge->createTable('order_items', true);

        // Timeline of status and payment changes, shown to the customer as tracking.
        $this->forge->addField([
            'id'         => ['type' => 'INT', 'constraint' => 11, 'unsigned' => true, 'auto_increment' => true],
            'order_id'   => ['type' => 'INT', 'constraint' => 11, 'unsigned' => true],
            'user_id'    => ['type' => 'INT', 'constraint' => 11, 'unsigned' => true, 'null' => true],
            'type'       => ['type' => 'VARCHAR', 'constraint' => 20],
            'value'      => ['type' => 'VARCHAR', 'constraint' => 30],
            'note'       => ['type' => 'VARCHAR', 'constraint' => 500, 'null' => true],
            'created_at' => ['type' => 'DATETIME', 'null' => true],
        ]);
        $this->forge->addKey('id', true);
        $this->forge->addKey('order_id');
        $this->forge->addForeignKey('order_id', 'orders', 'id', 'CASCADE', 'CASCADE');
        $this->forge->createTable('order_events', true);
    }

    public function down()
    {
        $this->forge->dropTable('order_events', true);
        $this->forge->dropTable('order_items', true);
        $this->forge->dropTable('orders', true);
        $this->forge->dropTable('cart_items', true);
        $this->forge->dropTable('carts', true);
        $this->forge->dropColumn('assets', 'sale_price');
    }
}
