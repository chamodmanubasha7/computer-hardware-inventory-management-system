<?php

namespace App\Database\Migrations;

use CodeIgniter\Database\Migration;

class CreateAssets extends Migration
{
    public function up()
    {
        $this->forge->addField([
            'id'            => ['type' => 'INT', 'constraint' => 11, 'unsigned' => true, 'auto_increment' => true],
            'asset_tag'     => ['type' => 'VARCHAR', 'constraint' => 50],
            'name'          => ['type' => 'VARCHAR', 'constraint' => 150],
            'category_id'   => ['type' => 'INT', 'constraint' => 11, 'unsigned' => true],
            'brand'         => ['type' => 'VARCHAR', 'constraint' => 100, 'null' => true],
            'model'         => ['type' => 'VARCHAR', 'constraint' => 100, 'null' => true],
            'serial_number' => ['type' => 'VARCHAR', 'constraint' => 120, 'null' => true],
            'purchase_date' => ['type' => 'DATE', 'null' => true],
            'purchase_cost' => ['type' => 'DECIMAL', 'constraint' => '12,2', 'null' => true],
            'status'        => ['type' => 'VARCHAR', 'constraint' => 30, 'default' => 'Available'],
            'assigned_to'   => ['type' => 'VARCHAR', 'constraint' => 150, 'null' => true],
            'location'      => ['type' => 'VARCHAR', 'constraint' => 150, 'null' => true],
            'notes'         => ['type' => 'TEXT', 'null' => true],
            'created_by'    => ['type' => 'INT', 'constraint' => 11, 'unsigned' => true, 'null' => true],
            'updated_by'    => ['type' => 'INT', 'constraint' => 11, 'unsigned' => true, 'null' => true],
            'created_at'    => ['type' => 'DATETIME', 'null' => true],
            'updated_at'    => ['type' => 'DATETIME', 'null' => true],
        ]);
        $this->forge->addKey('id', true);
        $this->forge->addUniqueKey('asset_tag');
        $this->forge->addKey('category_id');
        $this->forge->addKey('status');
        $this->forge->addForeignKey('category_id', 'categories', 'id', 'CASCADE', 'RESTRICT');
        $this->forge->createTable('assets', true);
    }

    public function down()
    {
        $this->forge->dropTable('assets', true);
    }
}
