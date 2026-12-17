<?php

namespace App\Controllers;

use App\Models\UserModel;

class ProfileController extends BaseController
{
    public function index()
    {
        $user = $this->currentUser();

        write_audit('PROFILE_VIEW', 'User', (int) $user['id'], 'Viewed own profile.');

        return view('profile/index', [
            'title' => 'My profile',
            'user' => $user,
        ]);
    }

    public function deleteConfirm()
    {
        return view('profile/delete', [
            'title' => 'Delete my account',
            'user' => $this->currentUser(),
        ]);
    }

    public function edit()
    {
        return view('profile/edit', [
            'title' => 'Edit profile',
            'user' => $this->currentUser(),
        ]);
    }

    public function update()
    {
        $user = $this->currentUser();
        $rules = [
            'name' => 'required|max_length[120]',
            'email' => "required|valid_email|max_length[190]|is_unique[users.email,id,{$user['id']}]",
            'phone' => 'permit_empty|max_length[30]',
            'password' => 'permit_empty|min_length[8]|max_length[72]',
            'current_password' => 'permit_empty',
        ];

        if (! $this->validate($rules)) {
            return view('profile/edit', [
                'title' => 'Edit profile',
                'user' => $user,
                'validation' => $this->validator,
            ]);
        }

        $newPassword = (string) $this->request->getPost('password');
        if ($newPassword !== '' && ! password_verify(
            (string) $this->request->getPost('current_password'),
            $user['password_hash']
        )) {
            write_audit('PROFILE_UPDATE_FAILED', 'User', (int) $user['id'], 'Profile password change rejected.');
            return redirect()->back()->withInput()->with('error', 'Your current password is incorrect.');
        }

        $data = [
            'name' => trim((string) $this->request->getPost('name')),
            'email' => strtolower(trim((string) $this->request->getPost('email'))),
            'phone' => trim((string) $this->request->getPost('phone')) ?: null,
        ];
        if ($newPassword !== '') {
            $data['password_hash'] = password_hash($newPassword, PASSWORD_DEFAULT);
            // Signs out the account's other sessions (AuthFilter); this one stays signed in below.
            $data['password_changed_at'] = date('Y-m-d H:i:s');
        }

        (new UserModel())->update((int) $user['id'], $data);
        session()->set([
            'name' => $data['name'],
            'email' => $data['email'],
        ]);
        if ($newPassword !== '') {
            session()->regenerate(true);
            session()->set('auth_at', time());
            // Emailed reset links issued before the change stop working.
            db_connect()->table('password_resets')->where('user_id', (int) $user['id'])->where('used_at', null)->delete();
        }
        write_audit('PROFILE_UPDATE', 'User', (int) $user['id'], 'Updated own profile.', $user, $data);

        return redirect()->to('/profile')->with('success', 'Profile updated.');
    }

    public function delete()
    {
        $user = $this->currentUser();
        $password = (string) $this->request->getPost('password');

        if (! password_verify($password, $user['password_hash'])) {
            write_audit('DELETE_FAILED', 'User', (int) $user['id'], 'Account deletion rejected: incorrect password.');
            return redirect()->back()->with('error', 'The current password is incorrect.');
        }

        if ($user['role'] === 'admin') {
            $activeAdmins = (new UserModel())
                ->where('role', 'admin')
                ->where('status', 'active')
                ->where('is_active', 1)
                ->countAllResults();

            if ($activeAdmins <= 1) {
                write_audit('DELETE_FAILED', 'User', (int) $user['id'], 'Account deletion rejected: last active administrator.');
                return redirect()->back()->with(
                    'error',
                    'The last active administrator account cannot be deleted.'
                );
            }
        }

        $activeAssignments = db_connect()->table('asset_assignments')
            ->where('user_id', (int) $user['id'])
            ->where('assignment_status', 'Assigned')
            ->countAllResults();

        if ($activeAssignments > 0) {
            write_audit('DELETE_FAILED', 'User', (int) $user['id'], 'Account deletion rejected: assigned hardware remains.');
            return redirect()->back()->with(
                'error',
                'Return or transfer your assigned hardware before deleting your account.'
            );
        }

        write_audit('DELETE_REQUEST', 'User', (int) $user['id'], 'Confirmed account deletion request.');

        (new UserModel())->update((int) $user['id'], [
            'status' => 'deleted',
            'is_active' => 0,
            'deleted_at' => date('Y-m-d H:i:s'),
        ]);

        write_audit('DELETE_ACCOUNT', 'User', (int) $user['id'], 'Account deleted through self-service.');
        session()->destroy();

        return redirect()->to('/login')->with(
            'success',
            'Your account has been deleted and you have been signed out.'
        );
    }

    private function currentUser(): array
    {
        $user = (new UserModel())->find((int) session()->get('user_id'));
        if (! $user || $user['status'] !== 'active' || (int) $user['is_active'] !== 1) {
            session()->destroy();
            throw \CodeIgniter\Exceptions\PageNotFoundException::forPageNotFound();
        }

        return $user;
    }
}
