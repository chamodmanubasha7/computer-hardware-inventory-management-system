<?php

namespace App\Database\Migrations;

use CodeIgniter\Database\Migration;

class EnhanceInventory extends Migration
{
    public function up()
    {
        $this->forge->addColumn('assets', [
            'processor' => ['type' => 'VARCHAR', 'constraint' => 120, 'null' => true, 'after' => 'serial_number'],
            'ram' => ['type' => 'VARCHAR', 'constraint' => 60, 'null' => true, 'after' => 'processor'],
            'storage' => ['type' => 'VARCHAR', 'constraint' => 60, 'null' => true, 'after' => 'ram'],
            'operating_system' => ['type' => 'VARCHAR', 'constraint' => 120, 'null' => true, 'after' => 'storage'],
            'supplier' => ['type' => 'VARCHAR', 'constraint' => 150, 'null' => true, 'after' => 'purchase_cost'],
            'warranty_expiry' => ['type' => 'DATE', 'null' => true, 'after' => 'supplier'],
            'condition' => ['type' => 'VARCHAR', 'constraint' => 30, 'default' => 'Good', 'after' => 'location'],
            'description' => ['type' => 'TEXT', 'null' => true, 'after' => 'condition'],
            'image' => ['type' => 'VARCHAR', 'constraint' => 255, 'null' => true, 'after' => 'description'],
        ]);

        $this->forge->addField([
            'id' => ['type' => 'INT', 'constraint' => 11, 'unsigned' => true, 'auto_increment' => true],
            'asset_id' => ['type' => 'INT', 'constraint' => 11, 'unsigned' => true],
            'user_id' => ['type' => 'INT', 'constraint' => 11, 'unsigned' => true],
            'assigned_by' => ['type' => 'INT', 'constraint' => 11, 'unsigned' => true],
            'assigned_date' => ['type' => 'DATETIME'],
            'expected_return_date' => ['type' => 'DATETIME', 'null' => true],
            'actual_return_date' => ['type' => 'DATETIME', 'null' => true],
            'assignment_status' => ['type' => 'VARCHAR', 'constraint' => 20, 'default' => 'Assigned'],
            'notes' => ['type' => 'TEXT', 'null' => true],
            'created_at' => ['type' => 'DATETIME', 'null' => true],
            'updated_at' => ['type' => 'DATETIME', 'null' => true],
        ]);
        $this->forge->addKey('id', true);
        $this->forge->addKey(['asset_id', 'assignment_status']);
        $this->forge->addForeignKey('asset_id', 'assets', 'id', 'CASCADE', 'RESTRICT');
        $this->forge->addForeignKey('user_id', 'users', 'id', 'CASCADE', 'RESTRICT');
        $this->forge->addForeignKey('assigned_by', 'users', 'id', 'CASCADE', 'RESTRICT');
        $this->forge->createTable('asset_assignments', true);
    }

    public function down()
    {
        $this->forge->dropTable('asset_assignments', true);
        $this->forge->dropColumn('assets', [
            'processor', 'ram', 'storage', 'operating_system', 'supplier',
            'warranty_expiry', 'condition', 'description', 'image',
        ]);
    }
}
