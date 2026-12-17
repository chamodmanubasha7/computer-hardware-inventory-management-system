<?php

namespace App\Database\Migrations;

use CodeIgniter\Database\Migration;

class AddStaffManagementFields extends Migration
{
    public function up()
    {
        $this->forge->addColumn('users', [
            'employee_id' => [
                'type' => 'VARCHAR',
                'constraint' => 30,
                'null' => true,
                'after' => 'phone',
            ],
            'department' => [
                'type' => 'VARCHAR',
                'constraint' => 120,
                'null' => true,
                'after' => 'employee_id',
            ],
            'job_position' => [
                'type' => 'VARCHAR',
                'constraint' => 120,
                'null' => true,
                'after' => 'department',
            ],
            'last_login_at' => [
                'type' => 'DATETIME',
                'null' => true,
                'after' => 'updated_at',
            ],
        ]);

        $this->forge->addUniqueKey('employee_id');
        $this->forge->addKey(['role', 'status']);
        $this->forge->addKey('department');
        $this->forge->processIndexes('users');

        $staff = $this->db->table('users')
            ->select('id')
            ->where('role', 'staff')
            ->where('employee_id', null)
            ->get()->getResultArray();

        foreach ($staff as $row) {
            $this->db->table('users')
                ->where('id', (int) $row['id'])
                ->update([
                    'employee_id' => 'EMP-' . str_pad((string) $row['id'], 6, '0', STR_PAD_LEFT),
                ]);
        }
    }

    public function down()
    {
        $this->forge->dropKey('users', 'employee_id');
        $this->forge->dropKey('users', 'role_status');
        $this->forge->dropKey('users', 'department');
        $this->forge->dropColumn('users', [
            'employee_id',
            'department',
            'job_position',
            'last_login_at',
        ]);
    }
}
