<?php

namespace App\Database\Migrations;

use CodeIgniter\Database\Migration;

/**
 * Stock management over individually tracked hardware. A product groups identical units (same
 * name, brand, model and category); its stock is the number of its units in each status. Every
 * change to a product's available stock is recorded in stock_movements.
 */
class CreateStockManagement extends Migration
{
    public function up()
    {
        $this->forge->addField([
            'id'           => ['type' => 'INT', 'constraint' => 11, 'unsigned' => true, 'auto_increment' => true],
            'product_key'  => ['type' => 'VARCHAR', 'constraint' => 255],
            'name'         => ['type' => 'VARCHAR', 'constraint' => 150],
            'brand'        => ['type' => 'VARCHAR', 'constraint' => 100, 'null' => true],
            'model'        => ['type' => 'VARCHAR', 'constraint' => 100, 'null' => true],
            'category_id'  => ['type' => 'INT', 'constraint' => 11, 'unsigned' => true, 'null' => true],
            // NULL uses the default from Config\Inventory.
            'low_stock_threshold' => ['type' => 'INT', 'constraint' => 11, 'unsigned' => true, 'null' => true],
            'created_at'   => ['type' => 'DATETIME', 'null' => true],
            'updated_at'   => ['type' => 'DATETIME', 'null' => true],
        ]);
        $this->forge->addKey('id', true);
        $this->forge->addUniqueKey('product_key');
        $this->forge->addForeignKey('category_id', 'categories', 'id', 'CASCADE', 'SET NULL');
        $this->forge->createTable('products', true);

        $this->forge->addColumn('assets', [
            'product_id' => ['type' => 'INT', 'constraint' => 11, 'unsigned' => true, 'null' => true, 'after' => 'category_id'],
        ]);
        $this->db->query('ALTER TABLE assets ADD INDEX assets_product_status (product_id, status)');
        $this->db->query('ALTER TABLE assets ADD CONSTRAINT assets_product_id_foreign FOREIGN KEY (product_id) REFERENCES products (id) ON UPDATE CASCADE ON DELETE SET NULL');

        $this->forge->addField([
            'id'               => ['type' => 'INT', 'constraint' => 11, 'unsigned' => true, 'auto_increment' => true],
            'product_id'       => ['type' => 'INT', 'constraint' => 11, 'unsigned' => true],
            'asset_id'         => ['type' => 'INT', 'constraint' => 11, 'unsigned' => true, 'null' => true],
            'movement_type'    => ['type' => 'VARCHAR', 'constraint' => 30],
            'previous_quantity' => ['type' => 'INT', 'constraint' => 11],
            'quantity_changed' => ['type' => 'INT', 'constraint' => 11],
            'new_quantity'     => ['type' => 'INT', 'constraint' => 11],
            'reason'           => ['type' => 'VARCHAR', 'constraint' => 255],
            'reference'        => ['type' => 'VARCHAR', 'constraint' => 120, 'null' => true],
            // One token per stock form: a resubmitted form cannot apply the same change twice.
            'request_token'    => ['type' => 'VARCHAR', 'constraint' => 64, 'null' => true],
            'user_id'          => ['type' => 'INT', 'constraint' => 11, 'unsigned' => true, 'null' => true],
            'created_at'       => ['type' => 'DATETIME', 'null' => true],
        ]);
        $this->forge->addKey('id', true);
        $this->forge->addKey(['product_id', 'created_at']);
        $this->forge->addKey('movement_type');
        $this->forge->addUniqueKey('request_token');
        $this->forge->addForeignKey('product_id', 'products', 'id', 'CASCADE', 'RESTRICT');
        $this->forge->addForeignKey('asset_id', 'assets', 'id', 'CASCADE', 'SET NULL');
        $this->forge->addForeignKey('user_id', 'users', 'id', 'CASCADE', 'SET NULL');
        $this->forge->createTable('stock_movements', true);

        // Group the existing units into products and record their opening stock.
        $now = date('Y-m-d H:i:s');
        $assets = $this->db->table('assets')->orderBy('id')->get()->getResultArray();
        $productIds = [];
        foreach ($assets as $asset) {
            $key = \App\Models\ProductModel::keyFor($asset['name'], $asset['brand'], $asset['model'], $asset['category_id']);
            if (! isset($productIds[$key])) {
                $this->db->table('products')->insert([
                    'product_key' => $key,
                    'name' => trim($asset['name']),
                    'brand' => $asset['brand'] !== null ? trim($asset['brand']) : null,
                    'model' => $asset['model'] !== null ? trim($asset['model']) : null,
                    'category_id' => $asset['category_id'],
                    'created_at' => $now,
                    'updated_at' => $now,
                ]);
                $productIds[$key] = (int) $this->db->insertID();
            }
            $this->db->table('assets')->where('id', $asset['id'])->update(['product_id' => $productIds[$key]]);
        }
        foreach ($productIds as $productId) {
            $available = $this->db->table('assets')->where('product_id', $productId)->where('status', 'Available')->countAllResults();
            $this->db->table('stock_movements')->insert([
                'product_id' => $productId,
                'movement_type' => 'opening',
                'previous_quantity' => 0,
                'quantity_changed' => $available,
                'new_quantity' => $available,
                'reason' => 'Opening stock when stock management was enabled.',
                'created_at' => $now,
            ]);
        }

        // Cart lines now hold a product and a quantity instead of one specific unit.
        $this->forge->addColumn('cart_items', [
            'product_id' => ['type' => 'INT', 'constraint' => 11, 'unsigned' => true, 'null' => true, 'after' => 'cart_id'],
        ]);
        $this->db->query('UPDATE cart_items ci JOIN assets a ON a.id = ci.asset_id SET ci.product_id = a.product_id');
        $this->db->query('DELETE FROM cart_items WHERE product_id IS NULL');
        // Merge lines that now point at the same product before the new unique key.
        $this->db->query('UPDATE cart_items ci JOIN (SELECT cart_id, product_id, MIN(id) AS keep_id, COUNT(*) AS n FROM cart_items GROUP BY cart_id, product_id) g ON g.keep_id = ci.id SET ci.quantity = g.n');
        $this->db->query('DELETE ci FROM cart_items ci JOIN (SELECT cart_id, product_id, MIN(id) AS keep_id FROM cart_items GROUP BY cart_id, product_id) g ON g.cart_id = ci.cart_id AND g.product_id = ci.product_id AND ci.id <> g.keep_id');
        $this->db->query('ALTER TABLE cart_items MODIFY product_id INT(11) UNSIGNED NOT NULL');
        // The new unique key (cart_id first) must exist before the old one goes: the cart foreign key needs an index on cart_id.
        $this->db->query('ALTER TABLE cart_items ADD UNIQUE KEY cart_id_product_id (cart_id, product_id)');
        $this->db->query('ALTER TABLE cart_items ADD CONSTRAINT cart_items_product_id_foreign FOREIGN KEY (product_id) REFERENCES products (id) ON UPDATE CASCADE ON DELETE CASCADE');
        $this->db->query('ALTER TABLE cart_items DROP FOREIGN KEY cart_items_asset_id_foreign');
        $this->db->query('ALTER TABLE cart_items DROP INDEX cart_id_asset_id');
        $this->db->query('ALTER TABLE cart_items DROP INDEX cart_items_asset_id_foreign');
        $this->db->query('ALTER TABLE cart_items DROP COLUMN asset_id');
    }

    public function down()
    {
        $this->db->query('DELETE FROM cart_items');
        $this->forge->addColumn('cart_items', ['asset_id' => ['type' => 'INT', 'constraint' => 11, 'unsigned' => true, 'after' => 'cart_id']]);
        $this->db->query('ALTER TABLE cart_items ADD UNIQUE KEY cart_id_asset_id (cart_id, asset_id)');
        $this->db->query('ALTER TABLE cart_items ADD CONSTRAINT cart_items_asset_id_foreign FOREIGN KEY (asset_id) REFERENCES assets (id) ON UPDATE CASCADE ON DELETE CASCADE');
        $this->db->query('ALTER TABLE cart_items DROP FOREIGN KEY cart_items_product_id_foreign');
        $this->db->query('ALTER TABLE cart_items DROP INDEX cart_id_product_id');
        $this->forge->dropColumn('cart_items', 'product_id');

        $this->forge->dropTable('stock_movements', true);
        $this->db->query('ALTER TABLE assets DROP FOREIGN KEY assets_product_id_foreign');
        $this->db->query('ALTER TABLE assets DROP INDEX assets_product_status');
        $this->forge->dropColumn('assets', 'product_id');
        $this->forge->dropTable('products', true);
    }
}
