<?php

namespace App\Models;

use CodeIgniter\Model;

class AssignmentModel extends Model
{
    protected $table = 'asset_assignments';
    protected $primaryKey = 'id';
    protected $returnType = 'array';
    protected $allowedFields = [
        'asset_id', 'user_id', 'assigned_by', 'assigned_date',
        'expected_return_date', 'actual_return_date', 'assignment_status', 'notes',
    ];
    protected $useTimestamps = true;
}
