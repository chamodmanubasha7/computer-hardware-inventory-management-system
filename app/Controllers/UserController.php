<?php

namespace App\Controllers;

use App\Models\UserModel;

class UserController extends BaseController
{

    public function adminIndex()
    {
        $q = trim((string) $this->request->getGet('q'));
        $status = (string) $this->request->getGet('status');
        $role = (string) $this->request->getGet('role');
        $from = (string) $this->request->getGet('from');
        $to = (string) $this->request->getGet('to');
        $sort = (string) $this->request->getGet('sort');
        $direction = strtolower((string) $this->request->getGet('direction'));

        $sortFields = [
            'name' => 'name',
            'email' => 'email',
            'role' => 'role',
            'status' => 'status',
            'created_at' => 'created_at',
        ];
        $sortField = $sortFields[$sort] ?? 'created_at';
        $sortDirection = $direction === 'asc' ? 'ASC' : 'DESC';

        // Every role is listed here so roles can be changed in one place; staff details stay on Staff Management.
        $model = (new UserModel())->whereIn('role', in_array($role, array_keys(UserModel::ROLES), true) ? [$role] : array_keys(UserModel::ROLES));
        if ($status === 'deleted') {
            $model->withDeleted()->where('status', 'deleted');
        } elseif (in_array($status, ['active', 'inactive'], true)) {
            $model->where('status', $status);
        }
        if ($q !== '') {
            $model->groupStart()
                ->like('name', $q)
                ->orLike('email', $q)
                ->orLike('id', $q)
                ->groupEnd();
        }
        if (preg_match('/^\d{4}-\d{2}-\d{2}$/', $from)) {
            $model->where('created_at >=', $from . ' 00:00:00');
        }
        if (preg_match('/^\d{4}-\d{2}-\d{2}$/', $to)) {
            $model->where('created_at <=', $to . ' 23:59:59');
        }

        $users = $model->orderBy($sortField, $sortDirection)->paginate(10);

        return view('admin/users/index', [
            'title' => 'User management',
            'users' => $users,
            'pager' => $model->pager,
            'q' => $q,
            'selectedStatus' => $status,
            'selectedRole' => in_array($role, array_keys(UserModel::ROLES), true) ? $role : '',
            'roles' => UserModel::ROLES,
            'currentUserId' => (int) session()->get('user_id'),
            'from' => $from,
            'to' => $to,
            'sort' => $sortField,
            'direction' => $sortDirection,
        ]);
    }

    public function show(int $id)
    {
        $user = $this->findManagedAccount($id);

        write_audit('ACCOUNT_PROFILE_VIEW', ucfirst($user['role']), $id, 'Administrator viewed an account profile.', null, [
            'name' => $user['name'],
            'role' => $user['role'],
        ]);

        $assignments = db_connect()->table('asset_assignments aa')
            ->select('aa.*, a.asset_tag, a.name AS asset_name')
            ->join('assets a', 'a.id = aa.asset_id')
            ->where('aa.user_id', $id)
            ->orderBy('aa.assigned_date', 'DESC')
            ->get()->getResultArray();

        $activity = db_connect()->table('audit_logs')
            ->where('user_id', $id)
            ->orderBy('created_at', 'DESC')
            ->limit(20)
            ->get()->getResultArray();

        return view('admin/users/show', [
            'title' => 'Account profile',
            'user' => $user,
            'currentUserId' => (int) session()->get('user_id'),
            'assignments' => $assignments,
            'activity' => $activity,
        ]);
    }

    public function adminEdit(int $id)
    {
        $user = $this->findRegularUser($id);
        if ($user['status'] === 'deleted') {
            return redirect()->to('/admin/users')->with('error', 'Deleted accounts cannot be edited.');
        }

        return view('admin/users/edit', [
            'title' => 'Edit account',
            'user' => $user,
        ]);
    }

    public function adminUpdate(int $id)
    {
        $old = $this->findRegularUser($id);
        if ($old['status'] === 'deleted') {
            return redirect()->to('/admin/users')->with('error', 'Deleted accounts cannot be edited.');
        }

        $rules = [
            'name' => 'required|max_length[120]',
            'email' => "required|valid_email|max_length[190]|is_unique[users.email,id,{$id}]",
            'phone' => 'permit_empty|max_length[30]',
            'status' => 'required|in_list[active,inactive]',
        ];

        if (! $this->validate($rules)) {
            return view('admin/users/edit', [
                'title' => 'Edit account',
                'user' => $old,
                'validation' => $this->validator,
            ]);
        }

        $data = [
            'name' => trim((string) $this->request->getPost('name')),
            'email' => strtolower(trim((string) $this->request->getPost('email'))),
            'phone' => trim((string) $this->request->getPost('phone')) ?: null,
            'status' => (string) $this->request->getPost('status'),
            'is_active' => $this->request->getPost('status') === 'active' ? 1 : 0,
        ];

        (new UserModel())->update($id, $data);
        write_audit(
            'ACCOUNT_UPDATED',
            ucfirst($old['role']),
            $id,
            'Administrator updated an account.',
            $this->safeAccountData($old),
            $this->safeAccountData($data)
        );

        return redirect()->to('/admin/users/' . $id)->with('success', 'Account updated.');
    }

    public function toggleStatus(int $id)
    {
        $user = $this->findRegularUser($id);
        if ($user['status'] === 'deleted') {
            return redirect()->back()->with('error', 'Deleted accounts cannot be reactivated.');
        }

        $status = $user['status'] === 'active' ? 'inactive' : 'active';
        $data = [
            'status' => $status,
            'is_active' => $status === 'active' ? 1 : 0,
        ];

        (new UserModel())->update($id, $data);
        write_audit(
            $status === 'active' ? 'ACCOUNT_ACTIVATED' : 'ACCOUNT_DEACTIVATED',
            ucfirst($user['role']),
            $id,
            'Administrator ' . ($status === 'active' ? 'activated' : 'deactivated') . ' an account.',
            ['status' => $user['status'], 'is_active' => $user['is_active']],
            $data
        );

        return redirect()->back()->with('success', 'Account status updated.');
    }

    public function changeRole(int $id)
    {
        $newRole = (string) $this->request->getPost('role');
        if (! in_array($newRole, array_keys(UserModel::ROLES), true)) {
            return $this->backToUserList()->with('error', 'Choose a valid role: ' . implode(', ', UserModel::ROLES) . '.');
        }

        // The route filter already limits this to admins; re-check against the database
        // so a stale session can never grant the permission.
        $actor = (new UserModel())->find((int) session()->get('user_id'));
        if (! $actor || $actor['role'] !== 'admin') {
            return redirect()->to('/access-denied')->with('error', 'Only administrators can change roles.');
        }

        $target = $this->findManagedAccount($id);
        if ((int) $target['id'] === (int) $actor['id']) {
            write_audit('ROLE_CHANGE_FAILED', 'User', $id, 'Role change rejected: administrators cannot change their own role.');
            return $this->backToUserList()->with('error', 'You cannot change your own role. Ask another administrator.');
        }
        if ($target['status'] === 'deleted') {
            return $this->backToUserList()->with('error', 'Deleted accounts cannot change role.');
        }
        if ($target['role'] === $newRole) {
            return $this->backToUserList()->with('error', $target['name'] . ' already has the ' . ucfirst($newRole) . ' role.');
        }

        $db = db_connect();

        // Never leave the system without an active administrator.
        if ($target['role'] === 'admin') {
            $otherAdmins = $db->table('users')
                ->where('role', 'admin')
                ->where('status', 'active')
                ->where('deleted_at', null)
                ->where('id !=', $id)
                ->countAllResults();
            if ($otherAdmins === 0) {
                write_audit('ROLE_CHANGE_FAILED', 'Admin', $id, 'Role change rejected: last active administrator.');
                return $this->backToUserList()->with('error', 'At least one active administrator is required. Promote another account first.');
            }
        }

        $data = ['role' => $newRole];

        // Staff Management identifies staff by employee ID. Keep one from an earlier stint
        // as staff; otherwise issue the next free ID. Department and job position are
        // completed afterwards from the staff profile.
        if ($newRole === 'staff' && empty($target['employee_id'])) {
            $data['employee_id'] = $this->nextEmployeeId($id);
        }

        $db->transStart();
        (new UserModel())->update($id, $data);
        write_audit(
            'ROLE_CHANGED',
            ucfirst($newRole),
            $id,
            'Administrator changed ' . $target['name'] . ' from ' . UserModel::ROLES[$target['role']] . ' to ' . UserModel::ROLES[$newRole] . '.',
            array_intersect_key($target, $data),
            $data
        );
        $db->transComplete();

        if (! $db->transStatus()) {
            return $this->backToUserList()->with('error', 'The role could not be updated. Please try again.');
        }

        $roleNames = ['user' => 'a User', 'staff' => 'Staff', 'admin' => 'an Admin'];

        $message = $target['name'] . ' is now ' . $roleNames[$newRole] . '.';
        if ($newRole === 'staff' && (empty($target['department']) || empty($target['job_position']))) {
            $message .= ' Add their department and job position from their staff profile.';
        }

        return $this->backToUserList()->with('success', $message);
    }

    public function deleteAccount(int $id)
    {
        $target = $this->findRegularUser($id);
        $password = (string) $this->request->getPost('password');
        $admin = (new UserModel())->find((int) session()->get('user_id'));

        if (! $admin || $admin['role'] !== 'admin' || ! password_verify($password, $admin['password_hash'])) {
            write_audit('ACCOUNT_DELETE_FAILED', ucfirst($target['role']), $id, 'Account deletion rejected: administrator password was incorrect.');
            return redirect()->back()->with('error', 'The administrator password is incorrect.');
        }
        if ((int) $target['id'] === (int) session()->get('user_id')) {
            write_audit('ACCOUNT_DELETE_FAILED', 'User', $id, 'Account deletion rejected: current administrator account cannot be deleted.');
            return redirect()->back()->with('error', 'Your administrator account cannot be deleted through this feature.');
        }
        if ($target['status'] === 'deleted') {
            return redirect()->back()->with('error', 'This account has already been deleted.');
        }

        $activeAssignments = db_connect()->table('asset_assignments')
            ->where('user_id', $id)
            ->where('assignment_status', 'Assigned')
            ->countAllResults();
        if ($activeAssignments > 0) {
            write_audit('ACCOUNT_DELETE_FAILED', ucfirst($target['role']), $id, 'Account deletion rejected: active hardware assignments remain.');
            return redirect()->back()->with(
                'error',
                'Return or transfer assigned hardware before deleting this account.'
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
            'ACCOUNT_DELETED',
            ucfirst($target['role']),
            $id,
            'Administrator soft-deleted an account.',
            $this->safeAccountData($target),
            $data
        );
        $db->transComplete();
        if (! $db->transStatus()) {
            return redirect()->back()->with('error', 'The account could not be deleted. Please try again.');
        }

        return redirect()->to('/admin/users')->with('success', 'Account deleted successfully.');
    }

    public function index()
    {
        return redirect()->to('/admin/users');
    }

    public function create()
    {
        return view('users/form', ['title' => 'Create user', 'isEdit' => false, 'user' => []]);
    }

    public function store()
    {
        $rules = [
            'name'     => 'required|max_length[120]',
            'email'    => 'required|valid_email|max_length[190]|is_unique[users.email]',
            'password' => 'required|min_length[8]|max_length[72]',
            'phone'    => 'permit_empty|max_length[30]',
        ];

        if (! $this->validate($rules)) {
            return view('users/form', ['title' => 'Create user', 'isEdit' => false, 'user' => [], 'validation' => $this->validator]);
        }

        $data = [
            'name'          => trim((string) $this->request->getPost('name')),
            'email'         => strtolower(trim((string) $this->request->getPost('email'))),
            'phone'         => trim((string) $this->request->getPost('phone')) ?: null,
            'password_hash' => password_hash((string) $this->request->getPost('password'), PASSWORD_DEFAULT),
            'role'          => 'user',
            'status'        => 'active',
            'is_active'     => 1,
        ];
        $id = (new UserModel())->insert($data, true);
        write_audit('CREATE', 'User', (int) $id, 'Created user account for ' . $data['email'] . '.', null, [
            'name' => $data['name'], 'email' => $data['email'], 'role' => $data['role'],
        ]);

        return redirect()->to('/users')->with('success', 'User account created.');
    }

    public function edit(int $id)
    {
        $user = $this->findRegularUser($id);
        if (! $user) {
            throw \CodeIgniter\Exceptions\PageNotFoundException::forPageNotFound();
        }

        return view('users/form', ['title' => 'Edit user', 'isEdit' => true, 'user' => $user]);
    }

    public function update(int $id)
    {
        $model = new UserModel();
        $old = $this->findRegularUser($id);
        if (! $old) {
            throw \CodeIgniter\Exceptions\PageNotFoundException::forPageNotFound();
        }

        $rules = [
            'name' => 'required|max_length[120]',
            'email' => "required|valid_email|max_length[190]|is_unique[users.email,id,{$id}]",
            'password' => 'permit_empty|min_length[8]|max_length[72]',
            'phone' => 'permit_empty|max_length[30]',
            'status' => 'required|in_list[active,inactive]',
        ];
        if (! $this->validate($rules)) {
            return view('users/form', [
                'title' => 'Edit user', 'isEdit' => true, 'user' => $old,
                'validation' => $this->validator,
            ]);
        }

        $data = [
            'name' => trim((string) $this->request->getPost('name')),
            'email' => strtolower(trim((string) $this->request->getPost('email'))),
            'phone' => trim((string) $this->request->getPost('phone')) ?: null,
            'role' => 'user',
            'status' => (string) $this->request->getPost('status'),
            'is_active' => $this->request->getPost('status') === 'active' ? 1 : 0,
        ];
        $password = (string) $this->request->getPost('password');
        if ($password !== '') {
            $data['password_hash'] = password_hash($password, PASSWORD_DEFAULT);
            // The user's existing sessions end; they sign in with the new password.
            $data['password_changed_at'] = date('Y-m-d H:i:s');
        }
        $model->update($id, $data);
        write_audit('UPDATE', 'User', $id, 'Updated user account ' . $data['email'] . '.', $old, $data);

        return redirect()->to('/users')->with('success', 'User account updated.');
    }

    private function findRegularUser(int $id): array
    {
        $user = (new UserModel())
            ->withDeleted()
            ->where('role', 'user')
            ->find($id);

        if (! $user) {
            throw \CodeIgniter\Exceptions\PageNotFoundException::forPageNotFound('Regular user account not found.');
        }

        return $user;
    }

    /**
     * Accounts shown on User Management: users, staff and administrators.
     * Editing, status changes and deletion still use findRegularUser().
     */
    private function findManagedAccount(int $id): array
    {
        $user = (new UserModel())
            ->withDeleted()
            ->whereIn('role', array_keys(UserModel::ROLES))
            ->find($id);

        if (! $user) {
            throw \CodeIgniter\Exceptions\PageNotFoundException::forPageNotFound('Account not found.');
        }

        return $user;
    }

    /**
     * Returns to the User Management list (keeping its filters) or the profile the
     * request came from; anything else falls back to the list.
     */
    private function nextEmployeeId(int $id): string
    {
        $model = new UserModel();
        $candidate = sprintf('EMP-%06d', $id);
        for ($n = 2; $model->where('employee_id', $candidate)->countAllResults() > 0; $n++) {
            $candidate = sprintf('EMP-%06d-%d', $id, $n);
        }

        return $candidate;
    }

    private function backToUserList()
    {
        $referer = (string) $this->request->getServer('HTTP_REFERER');

        return str_starts_with($referer, site_url('admin/users'))
            ? redirect()->to($referer)
            : redirect()->to('/admin/users');
    }

    private function safeAccountData(array $data): array
    {
        unset($data['password_hash'], $data['deleted_at']);

        return $data;
    }
}
