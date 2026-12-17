<?php

namespace App\Filters;

use App\Models\UserModel;
use CodeIgniter\Filters\FilterInterface;
use CodeIgniter\HTTP\RequestInterface;
use CodeIgniter\HTTP\ResponseInterface;

class AuthFilter implements FilterInterface
{
    public function before(RequestInterface $request, $arguments = null)
    {
        if (! session()->get('logged_in') || ! session()->get('user_id')) {
            return redirect()->to('/login')->with('error', 'Please sign in to continue. If you were signed in, your session may have expired.');
        }

        $user = (new UserModel())->find((int) session()->get('user_id'));
        if (! $user || $user['status'] !== 'active' || (int) $user['is_active'] !== 1) {
            session()->remove(['user_id', 'name', 'email', 'role', 'logged_in', 'auth_at']);
            session()->regenerate(true);
            return redirect()->to('/login')->with('error', 'This account is no longer active. Please contact the store for help.');
        }

        // A password reset ends every session that signed in before it (sessions from before this
        // check existed have no auth_at and are ended too, but only once a reset has happened).
        if (! empty($user['password_changed_at'])
            && (int) session()->get('auth_at') < strtotime($user['password_changed_at'])) {
            session()->remove(['user_id', 'name', 'email', 'role', 'logged_in', 'auth_at']);
            session()->regenerate(true);
            return redirect()->to('/login')->with('error', 'Your password was changed. Please sign in again with your new password.');
        }

        // The role always comes from the database. An account without a known role is signed out
        // rather than sent to any dashboard.
        if (! array_key_exists((string) $user['role'], UserModel::ROLES)) {
            session()->remove(['user_id', 'name', 'email', 'role', 'logged_in', 'auth_at']);
            session()->regenerate(true);
            return redirect()->to('/login')->with('error', 'This account cannot sign in because it has no valid role. Please contact the store.');
        }

        // Keep the session role in step with the database so a role change made by an
        // administrator takes effect on the account's next request, without a new login.
        if (session()->get('role') !== $user['role']) {
            session()->set('role', $user['role']);
        }

        return null;
    }

    public function after(RequestInterface $request, ResponseInterface $response, $arguments = null)
    {
        // No post-processing required.
    }
}
