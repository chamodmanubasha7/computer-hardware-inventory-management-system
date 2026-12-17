<?php

namespace App\Models;

use CodeIgniter\Model;

class UserModel extends Model
{
    /** Every account role, as stored in users.role, with its display label. */
    public const ROLES = [
        'user'  => 'User',
        'staff' => 'Staff',
        'admin' => 'Admin',
    ];

    protected $table         = 'users';
    protected $primaryKey    = 'id';
    protected $returnType    = 'array';
    protected $allowedFields = [
        'name', 'email', 'phone', 'employee_id', 'department', 'job_position',
        'password_hash', 'role', 'status', 'is_active', 'deleted_at',
        'last_login_at', 'password_changed_at',
    ];
    protected $useTimestamps = true;
    protected $beforeFind = ['excludeDeleted'];
    protected bool $includeDeleted = false;

    public function withDeleted(bool $val = true)
    {
        $this->includeDeleted = $val;

        return $this;
    }

    protected function excludeDeleted(array $data): array
    {
        if (! $this->includeDeleted) {
            $this->where('deleted_at', null);
        }

        return $data;
    }
}
