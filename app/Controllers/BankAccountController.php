<?php

namespace App\Controllers;

use App\Models\BankAccountModel;
use CodeIgniter\Exceptions\PageNotFoundException;

/**
 * Bank Account Management (Admin only, enforced by the route filter). Only active accounts are
 * offered at checkout. Accounts that customers have paid into are kept for the payment history:
 * they can be deactivated but not deleted.
 */
class BankAccountController extends BaseController
{
    private const LOGO_RULES = 'max_size[logo,1024]|is_image[logo]|mime_in[logo,image/jpeg,image/png,image/webp]|ext_in[logo,jpg,jpeg,png,webp]';

    public function index()
    {
        $accounts = db_connect()->query('SELECT b.*, (SELECT COUNT(*) FROM payments p WHERE p.bank_account_id = b.id) AS payment_count
            FROM bank_accounts b ORDER BY b.is_active DESC, b.id')->getResultArray();

        return view('bank-accounts/index', ['title' => 'Bank accounts', 'accounts' => $accounts]);
    }

    public function create()
    {
        return view('bank-accounts/form', ['title' => 'Add bank account', 'account' => null]);
    }

    public function store()
    {
        return $this->save(null);
    }

    public function edit(int $id)
    {
        return view('bank-accounts/form', ['title' => 'Edit bank account', 'account' => $this->find($id)]);
    }

    public function update(int $id)
    {
        return $this->save($this->find($id));
    }

    public function toggle(int $id)
    {
        $account = $this->find($id);
        $active = (int) $account['is_active'] === 1 ? 0 : 1;
        (new BankAccountModel())->update($id, ['is_active' => $active, 'updated_by' => (int) session()->get('user_id')]);
        write_audit('UPDATE', 'BankAccount', $id, ($active ? 'Activated' : 'Deactivated') . ' bank account ' . $account['bank_name'] . ' ' . $this->masked($account['account_number']) . '.');

        return redirect()->to('/admin/bank-accounts')->with('success', $account['bank_name'] . ' account ' . ($active ? 'activated: customers can now pay into it.' : 'deactivated: it is no longer shown at checkout.'));
    }

    public function delete(int $id)
    {
        $account = $this->find($id);
        if (db_connect()->table('payments')->where('bank_account_id', $id)->countAllResults() > 0) {
            return redirect()->to('/admin/bank-accounts')->with('error', 'This account has payments recorded against it, so it is kept for the payment history. Deactivate it instead.');
        }
        (new BankAccountModel())->delete($id);
        $this->deleteLogo($account['logo']);
        write_audit('DELETE', 'BankAccount', $id, 'Deleted bank account ' . $account['bank_name'] . ' ' . $this->masked($account['account_number']) . '.');

        return redirect()->to('/admin/bank-accounts')->with('success', 'Bank account deleted.');
    }

    private function save(?array $account)
    {
        $rules = [
            'bank_name' => ['label' => 'Bank name', 'rules' => 'required|max_length[120]'],
            'account_holder' => ['label' => 'Account holder name', 'rules' => 'required|max_length[150]'],
            'account_number' => ['label' => 'Account number', 'rules' => 'required|max_length[40]|regex_match[/^[0-9A-Za-z][0-9A-Za-z \-]{3,39}$/]'],
            'branch_name' => ['label' => 'Branch name', 'rules' => 'required|max_length[120]'],
            'branch_code' => ['label' => 'Branch code', 'rules' => 'permit_empty|max_length[20]|alpha_numeric_punct'],
        ];
        $logo = $this->request->getFile('logo');
        if ($logo !== null && $logo->getError() !== UPLOAD_ERR_NO_FILE) {
            $rules['logo'] = ['label' => 'Bank logo', 'rules' => 'uploaded[logo]|' . self::LOGO_RULES];
        }
        $messages = ['account_number' => ['regex_match' => 'The account number can contain only letters, digits, spaces and hyphens (4 to 40 characters).']];
        if (! $this->validate($rules, $messages)) {
            return redirect()->back()->withInput()->with('error', implode(' ', $this->validator->getErrors()));
        }

        $data = $this->validator->getValidated();
        $row = [
            'bank_name' => trim($data['bank_name']),
            'account_holder' => trim($data['account_holder']),
            'account_number' => preg_replace('/\s+/', ' ', trim($data['account_number'])),
            'branch_name' => trim($data['branch_name']),
            'branch_code' => trim((string) ($data['branch_code'] ?? '')) ?: null,
            'is_active' => $this->request->getPost('is_active') === '1' ? 1 : 0,
            'updated_by' => (int) session()->get('user_id'),
        ];

        $model = new BankAccountModel();
        $duplicate = $model->where('bank_name', $row['bank_name'])->where('account_number', $row['account_number']);
        if ($account) {
            $duplicate->where('id !=', (int) $account['id']);
        }
        if ($duplicate->countAllResults() > 0) {
            return redirect()->back()->withInput()->with('error', 'This account number is already saved for ' . $row['bank_name'] . '.');
        }

        $oldLogo = $account['logo'] ?? null;
        if (isset($rules['logo'])) {
            $directory = FCPATH . BankAccountModel::LOGO_DIR;
            if (! is_dir($directory)) {
                mkdir($directory, 0755, true);
            }
            $name = $logo->getRandomName();
            $logo->move($directory, $name);
            $row['logo'] = BankAccountModel::LOGO_DIR . '/' . $name;
        } elseif ($account && $this->request->getPost('remove_logo') === '1') {
            $row['logo'] = null;
        }

        if ($account) {
            $model->update((int) $account['id'], $row);
            $id = (int) $account['id'];
        } else {
            $id = (int) $model->insert($row + ['created_by' => (int) session()->get('user_id')], true);
        }
        if (array_key_exists('logo', $row) && $oldLogo && $oldLogo !== $row['logo']) {
            $this->deleteLogo($oldLogo);
        }
        write_audit($account ? 'UPDATE' : 'CREATE', 'BankAccount', $id, ($account ? 'Updated' : 'Added') . ' bank account ' . $row['bank_name'] . ' ' . $this->masked($row['account_number']) . '.');

        return redirect()->to('/admin/bank-accounts')->with('success', 'Bank account ' . ($account ? 'updated' : 'added') . ': ' . $row['bank_name'] . ' ' . $this->masked($row['account_number']) . ($row['is_active'] ? '.' : ' (inactive, not shown at checkout).'));
    }

    private function find(int $id): array
    {
        $account = (new BankAccountModel())->find($id);
        if (! $account) {
            throw PageNotFoundException::forPageNotFound('Bank account not found.');
        }

        return $account;
    }

    private function deleteLogo(?string $path): void
    {
        if ($path && str_starts_with($path, BankAccountModel::LOGO_DIR . '/') && is_file(FCPATH . $path)) {
            @unlink(FCPATH . $path);
        }
    }

    /** Last four characters only, for messages and the audit log. */
    private function masked(string $number): string
    {
        return '••••' . substr(preg_replace('/\W/', '', $number), -4);
    }
}
