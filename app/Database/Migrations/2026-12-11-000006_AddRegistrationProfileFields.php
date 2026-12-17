<?php

namespace App\Database\Migrations;

use CodeIgniter\Database\Migration;

class AddRegistrationProfileFields extends Migration
{
    public function up()
    {
        $this->forge->addColumn('users', [
            'phone' => [
                'type' => 'VARCHAR',
                'constraint' => 30,
                'null' => true,
                'after' => 'email',
            ],
            'status' => [
                'type' => 'VARCHAR',
                'constraint' => 20,
                'default' => 'active',
                'after' => 'role',
            ],
            'deleted_at' => [
                'type' => 'DATETIME',
                'null' => true,
                'after' => 'updated_at',
            ],
        ]);

        $this->db->table('users')->where('is_active', 0)->update(['status' => 'inactive']);
    }

    public function down()
    {
        $this->forge->dropColumn('users', ['phone', 'status', 'deleted_at']);
    }
}
