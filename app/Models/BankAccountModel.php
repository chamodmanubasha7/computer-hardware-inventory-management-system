<?php

namespace App\Models;

use CodeIgniter\Model;

/** The store's bank accounts for bank-transfer payments. Only active accounts are shown to customers. */
class BankAccountModel extends Model
{
    public const LOGO_DIR = 'uploads/banks';

    protected $table         = 'bank_accounts';
    protected $primaryKey    = 'id';
    protected $returnType    = 'array';
    protected $allowedFields = [
        'bank_name', 'account_holder', 'account_number', 'branch_name', 'branch_code',
        'logo', 'is_active', 'created_by', 'updated_by',
    ];
    protected $useTimestamps = true;

    /** @return list<array> */
    public function active(): array
    {
        return $this->where('is_active', 1)->orderBy('id')->findAll();
    }
}
