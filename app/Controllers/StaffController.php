<?php

namespace App\Controllers;

use App\Models\AssetModel;
use App\Models\UserModel;
use CodeIgniter\Exceptions\PageNotFoundException;

class StaffController extends BaseController
{
    public function dashboard()
    {
        $assets = new AssetModel();

        return view('staff/dashboard', [
            'title' => 'Staff dashboard',
            'total' => $assets->countAllResults(),
            'available' => (new AssetModel())->where('status', 'Available')->countAllResults(),
            'assigned' => (new AssetModel())->where('status', 'Assigned')->countAllResults(),
            'maintenance' => (new AssetModel())
                ->whereIn('status', ['Under Repair', 'Under Maintenance'])
                ->countAllResults(),
            'recent' => db_connect()->table('audit_logs al')
                ->select('al.*, u.name AS user_name')
                ->join('users u', 'u.id = al.user_id', 'left')
                ->whereIn('al.entity_type', ['Asset', 'Category', 'Assignment'])
                ->orderBy('al.created_at', 'DESC')
                ->limit(8)
                ->get()->getResultArray(),
            'recentAssets' => (new AssetModel())
                ->select('assets.*, categories.name AS category_name')
                ->join('categories', 'categories.id = assets.category_id', 'left')
                ->orderBy('assets.created_at', 'DESC')
                ->findAll(5),
            'activeAssignments' => db_connect()->table('asset_assignments')
                ->where('assignment_status', 'Assigned')->countAllResults(),
            'overdueAssignments' => db_connect()->table('asset_assignments')
                ->where('assignment_status', 'Assigned')
                ->where('expected_return_date <', date('Y-m-d H:i:s'))
                ->countAllResults(),
            'assignedThisMonth' => db_connect()->table('asset_assignments')
                ->where('assigned_date >=', date('Y-m-d H:i:s', strtotime('-30 days')))
                ->countAllResults(),
            'returnedThisMonth' => db_connect()->table('asset_assignments')
                ->where('assignment_status', 'Returned')
                ->where('actual_return_date >=', date('Y-m-d H:i:s', strtotime('-30 days')))
                ->countAllResults(),
            'categoryRows' => db_connect()->table('categories c')
                ->select('c.name, COUNT(a.id) AS total')
                ->join('assets a', 'a.category_id = c.id', 'left')
                ->groupBy('c.id')->orderBy('c.name')
                ->get()->getResultArray(),
        ]);
    }

    public function index()
    {
        $search = trim((string) $this->request->getGet('q'));
        $department = trim((string) $this->request->getGet('department'));
        $status = (string) $this->request->getGet('status');
        $from = (string) $this->request->getGet('from');
        $to = (string) $this->request->getGet('to');
        $sort = (string) $this->request->getGet('sort');
        $direction = strtolower((string) $this->request->getGet('direction'));

        $sortFields = [
            'name' => 'name',
            'employee_id' => 'employee_id',
            'department' => 'department',
            'created_at' => 'created_at',
            'status' => 'status',
        ];
        $sortField = $sortFields[$sort] ?? 'created_at';
        $sortDirection = $direction === 'asc' ? 'ASC' : 'DESC';

        $model = (new UserModel())->where('role', 'staff');

        if ($search !== '') {
            $model->groupStart()
                ->like('name', $search)
                ->orLike('email', $search)
                ->orLike('phone', $search)
                ->orLike('employee_id', $search)
                ->orLike('department', $search)
                ->orLike('job_position', $search)
                ->groupEnd();
        }
        if ($department !== '') {
            $model->where('department', $department);
        }
        if (in_array($status, ['active', 'inactive'], true)) {
            $model->where('status', $status);
        }
        if (preg_match('/^\d{4}-\d{2}-\d{2}$/', $from)) {
            $model->where('created_at >=', $from . ' 00:00:00');
        }
        if (preg_match('/^\d{4}-\d{2}-\d{2}$/', $to)) {
            $model->where('created_at <=', $to . ' 23:59:59');
        }

        $staff = $model->orderBy($sortField, $sortDirection)->paginate(10);

        $departments = db_connect()->table('users')
            ->select('department')
            ->where('role', 'staff')
            ->where('deleted_at', null)
            ->where('department IS NOT NULL', null, false)
            ->distinct()
            ->orderBy('department')
            ->get()->getResultArray();

        return view('admin/staff/index', [
            'title' => 'Staff management',
            'staff' => $staff,
            'pager' => $model->pager,
            'departments' => array_column($departments, 'department'),
            'q' => $search,
            'selectedDepartment' => $department,
            'selectedStatus' => $status,
            'from' => $from,
            'to' => $to,
            'sort' => $sortField,
            'direction' => $sortDirection,
        ]);
    }

    public function create()
    {
        return view('admin/staff/create', ['title' => 'Add staff']);
    }

    public function store()
    {
        $rules = [
            'name' => 'required|max_length[120]',
            'email' => 'required|valid_email|max_length[190]|is_unique[users.email]',
            'phone' => 'permit_empty|max_length[30]',
            'employee_id' => 'required|max_length[30]|regex_match[/^EMP-[A-Z0-9-]+$/]|is_unique[users.employee_id]',
            'department' => 'required|max_length[120]',
            'job_position' => 'required|max_length[120]',
            'password' => 'required|min_length[8]|max_length[72]',
            'password_confirm' => 'required|matches[password]',
            'status' => 'required|in_list[active,inactive]',
        ];

        if (! $this->validate($rules)) {
            return view('admin/staff/create', [
                'title' => 'Add staff',
                'validation' => $this->validator,
            ]);
        }

        $data = [
            'name' => trim((string) $this->request->getPost('name')),
            'email' => strtolower(trim((string) $this->request->getPost('email'))),
            'phone' => trim((string) $this->request->getPost('phone')) ?: null,
            'employee_id' => strtoupper(trim((string) $this->request->getPost('employee_id'))),
            'department' => trim((string) $this->request->getPost('department')),
            'job_position' => trim((string) $this->request->getPost('job_position')),
            'password_hash' => password_hash((string) $this->request->getPost('password'), PASSWORD_DEFAULT),
            'role' => 'staff',
            'status' => (string) $this->request->getPost('status'),
            'is_active' => $this->request->getPost('status') === 'active' ? 1 : 0,
        ];

        $id = (new UserModel())->insert($data, true);
        write_audit('STAFF_CREATED', 'Staff', (int) $id, 'Administrator created a staff account.', null, [
            'name' => $data['name'],
            'email' => $data['email'],
            'employee_id' => $data['employee_id'],
            'department' => $data['department'],
            'job_position' => $data['job_position'],
            'role' => 'staff',
            'status' => $data['status'],
        ]);

        return redirect()->to('/admin/staff')->with('success', 'Staff account created.');
    }

    public function show(int $id)
    {
        $staff = $this->findStaff($id);
        write_audit('STAFF_PROFILE_VIEW', 'Staff', $id, 'Administrator viewed a staff profile.');

        $assignments = db_connect()->table('asset_assignments aa')
            ->select('aa.*, a.asset_tag, a.name AS asset_name, ab.name AS assigned_by_name')
            ->join('assets a', 'a.id = aa.asset_id')
            ->join('users ab', 'ab.id = aa.assigned_by', 'left')
            ->where('aa.user_id', $id)
            ->orderBy('aa.assigned_date', 'DESC')
            ->get()->getResultArray();

        $activity = db_connect()->table('audit_logs')
            ->where('user_id', $id)
            ->orderBy('created_at', 'DESC')
            ->limit(20)
            ->get()->getResultArray();

        return view('admin/staff/show', [
            'title' => 'Staff profile',
            'staff' => $staff,
            'assignments' => $assignments,
            'activity' => $activity,
        ]);
    }

    public function edit(int $id)
    {
        return view('admin/staff/edit', [
            'title' => 'Edit staff',
            'staff' => $this->findStaff($id),
        ]);
    }

    public function update(int $id)
    {
        $staff = $this->findStaff($id);
        $rules = [
            'name' => 'required|max_length[120]',
            'email' => "required|valid_email|max_length[190]|is_unique[users.email,id,{$id}]",
            'phone' => 'permit_empty|max_length[30]',
            'employee_id' => "required|max_length[30]|regex_match[/^EMP-[A-Z0-9-]+$/]|is_unique[users.employee_id,id,{$id}]",
            'department' => 'required|max_length[120]',
            'job_position' => 'required|max_length[120]',
            'status' => 'required|in_list[active,inactive]',
        ];

        if (! $this->validate($rules)) {
            return view('admin/staff/edit', [
                'title' => 'Edit staff',
                'staff' => $staff,
                'validation' => $this->validator,
            ]);
        }

        $data = [
            'name' => trim((string) $this->request->getPost('name')),
            'email' => strtolower(trim((string) $this->request->getPost('email'))),
            'phone' => trim((string) $this->request->getPost('phone')) ?: null,
            'employee_id' => strtoupper(trim((string) $this->request->getPost('employee_id'))),
            'department' => trim((string) $this->request->getPost('department')),
            'job_position' => trim((string) $this->request->getPost('job_position')),
            'role' => 'staff',
            'status' => (string) $this->request->getPost('status'),
            'is_active' => $this->request->getPost('status') === 'active' ? 1 : 0,
        ];

        (new UserModel())->update($id, $data);
        write_audit('STAFF_UPDATED', 'Staff', $id, 'Administrator updated a staff profile.', $this->safeStaffData($staff), $this->safeStaffData($data));

        return redirect()->to('/admin/staff/' . $id)->with('success', 'Staff profile updated.');
    }

    public function toggleStatus(int $id)
    {
        $staff = $this->findStaff($id);
        $newStatus = $staff['status'] === 'active' ? 'inactive' : 'active';
        $data = [
            'status' => $newStatus,
            'is_active' => $newStatus === 'active' ? 1 : 0,
        ];

        (new UserModel())->update($id, $data);
        write_audit(
            $newStatus === 'active' ? 'STAFF_ACTIVATED' : 'STAFF_DEACTIVATED',
            'Staff',
            $id,
            'Administrator ' . ($newStatus === 'active' ? 'activated' : 'deactivated') . ' a staff account.',
            ['status' => $staff['status'], 'is_active' => $staff['is_active']],
            $data
        );

        return redirect()->back()->with('success', 'Staff account status updated.');
    }

    public function resetPasswordForm(int $id)
    {
        return view('admin/staff/reset_password', [
            'title' => 'Reset staff password',
            'staff' => $this->findStaff($id),
        ]);
    }

    public function resetPassword(int $id)
    {
        $staff = $this->findStaff($id);
        $rules = [
            'password' => 'required|min_length[8]|max_length[72]',
            'password_confirm' => 'required|matches[password]',
        ];

        if (! $this->validate($rules)) {
            return view('admin/staff/reset_password', [
                'title' => 'Reset staff password',
                'staff' => $staff,
                'validation' => $this->validator,
            ]);
        }

        (new UserModel())->update($id, [
            'password_hash' => password_hash((string) $this->request->getPost('password'), PASSWORD_DEFAULT),
            // The staff member's existing sessions end; they sign in with the new password.
            'password_changed_at' => date('Y-m-d H:i:s'),
        ]);
        write_audit('STAFF_PASSWORD_RESET', 'Staff', $id, 'Administrator reset a staff password.');

        return redirect()->to('/admin/staff/' . $id)->with(
            'success',
            'Password reset successfully. Communicate the new temporary password securely.'
        );
    }

    public function deleteAccount(int $id)
    {
        $staff = $this->findStaff($id);
        $password = (string) $this->request->getPost('password');
        $admin = (new UserModel())->find((int) session()->get('user_id'));

        if (! $admin || $admin['role'] !== 'admin' || ! password_verify($password, $admin['password_hash'])) {
            write_audit('STAFF_DELETE_FAILED', 'Staff', $id, 'Staff deletion rejected: administrator password was incorrect.');
            return redirect()->back()->with('error', 'The administrator password is incorrect.');
        }
        if ($staff['status'] === 'deleted') {
            return redirect()->back()->with('error', 'This staff account has already been deleted.');
        }

        $activeAssignments = db_connect()->table('asset_assignments')
            ->where('user_id', $id)
            ->where('assignment_status', 'Assigned')
            ->countAllResults();
        if ($activeAssignments > 0) {
            write_audit('STAFF_DELETE_FAILED', 'Staff', $id, 'Staff deletion rejected: active hardware assignments remain.');
            return redirect()->back()->with(
                'error',
                'Return or transfer assigned hardware before deleting this staff account.'
            );
        }

        $data = [
            'status' => 'deleted',
            'is_active' => 0,
            'deleted_at' => date('Y-m-d H:i:s'),
        ];
        $db = db_connect();
        $db->transStart();
        (new UserModel())->update($id, $data);
        write_audit(
            'STAFF_DELETED',
            'Staff',
            $id,
            'Administrator soft-deleted a staff account.',
            $this->safeStaffData($staff),
            $data
        );
        $db->transComplete();
        if (! $db->transStatus()) {
            return redirect()->back()->with('error', 'The staff account could not be deleted. Please try again.');
        }

        return redirect()->to('/admin/staff')->with('success', 'Staff account deleted successfully.');
    }

    private function findStaff(int $id): array
    {
        $staff = (new UserModel())->where('role', 'staff')->find($id);
        if (! $staff) {
            throw PageNotFoundException::forPageNotFound('Staff account not found.');
        }

        return $staff;
    }

    private function safeStaffData(array $data): array
    {
        unset($data['password_hash'], $data['deleted_at']);

        return $data;
    }
}
