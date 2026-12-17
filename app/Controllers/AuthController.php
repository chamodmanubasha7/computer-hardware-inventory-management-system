<?php

namespace App\Controllers;

use App\Libraries\PasswordResets;
use App\Models\AssetModel;
use App\Models\UserModel;

class AuthController extends BaseController
{
    private const MAX_FAILS_PER_ACCOUNT = 5;
    private const MAX_FAILS_PER_IP = 20;
    /** Seconds a failed-attempt count is kept. */
    private const FAIL_WINDOW = 900;
    /** bcrypt hash of a random throwaway string: checked when no account matches the email. */
    private const DUMMY_HASH = '$2y$10$3DWUY0KCiiF3A/hSvYd2XOaFXFsQLS/AVPFYwqJSde6bm5sR/.g.W';

    /**
     * Store landing page for visitors and regular users. It lists categories, never individual
     * hardware; products are shown only in the Shop. Admin and Staff go to their dashboards.
     */
    public function index()
    {
        if (session()->get('logged_in') && session()->get('role') !== 'user') {
            return redirect()->to($this->roleHome());
        }

        // Categories with how many Available items each holds, busiest first.
        $categories = db_connect()->table('categories c')
            ->select("c.id, c.name, c.description, SUM(a.status = 'Available') AS available_count", false)
            ->join('assets a', 'a.category_id = c.id', 'left')
            ->groupBy('c.id')
            ->orderBy('available_count', 'DESC')
            ->orderBy('c.name', 'ASC')
            ->get()->getResultArray();
        $categoryLinks = [];
        foreach ($categories as $category) {
            $categoryLinks[$category['name']] = site_url('user/shop') . '?category=' . (int) $category['id'];
        }

        return view('public/landing', [
            'title' => 'Hardware store',
            'categories' => $categories,
            'categoryLinks' => $categoryLinks,
            'availableCount' => (new AssetModel())->where('status', 'Available')->countAllResults(),
        ]);
    }

    public function login()
    {
        if (session()->get('logged_in')) {
            return redirect()->to($this->roleHome());
        }

        return view('auth/login', [
            'title' => 'Sign in',
            'authPage' => true,
            'authMode' => 'login',
        ]);
    }

    public function register()
    {
        if (session()->get('logged_in')) {
            return redirect()->to($this->roleHome());
        }

        return view('auth/register', [
            'title' => 'Create account',
            'authPage' => true,
            'authMode' => 'register',
        ]);
    }

    public function storeRegistration()
    {
        $rules = [
            'name' => 'required|max_length[120]',
            'email' => 'required|valid_email|max_length[190]|is_unique[users.email]',
            'phone' => 'permit_empty|max_length[30]',
            'password' => 'required|min_length[8]|max_length[72]',
            'password_confirm' => 'required|matches[password]',
        ];

        if (! $this->validate($rules)) {
            return view('auth/register', [
                'title' => 'Create account',
                'authPage' => true,
                'authMode' => 'register',
                'validation' => $this->validator,
            ]);
        }

        $data = [
            'name' => trim((string) $this->request->getPost('name')),
            'email' => strtolower(trim((string) $this->request->getPost('email'))),
            'phone' => trim((string) $this->request->getPost('phone')) ?: null,
            'password_hash' => password_hash((string) $this->request->getPost('password'), PASSWORD_DEFAULT),
            'role' => 'user',
            'status' => 'active',
            'is_active' => 1,
        ];

        $id = (new UserModel())->insert($data, true);
        write_audit('REGISTER', 'User', (int) $id, 'New user registered.', null, [
            'name' => $data['name'],
            'email' => $data['email'],
            'role' => 'user',
            'status' => 'active',
        ]);

        return redirect()->to('/login')->with(
            'success',
            'Registration successful. You can now sign in.'
        );
    }

    public function attempt()
    {
        // The email is trimmed before it is checked (autofill and mobile keyboards add spaces);
        // the password is used exactly as typed, as it was when it was saved.
        $input = [
            'email' => trim((string) $this->request->getPost('email')),
            'password' => (string) $this->request->getPost('password'),
        ];
        $rules = [
            'email'    => 'required|valid_email|max_length[190]',
            'password' => 'required|max_length[255]',
        ];
        $messages = [
            'email' => ['required' => 'Enter your email address.', 'valid_email' => 'Enter a valid email address.', 'max_length' => 'Enter a valid email address.'],
            'password' => ['required' => 'Enter your password.', 'max_length' => 'The email or password is incorrect.'],
        ];

        if (! $this->validateData($input, $rules, $messages)) {
            return view('auth/login', [
                'title' => 'Sign in',
                'authPage' => true,
                'authMode' => 'login',
                'validation' => $this->validator,
            ]);
        }

        $email = strtolower(trim((string) $this->request->getPost('email')));
        $password = (string) $this->request->getPost('password');
        $ip = (string) $this->request->getIPAddress();
        $ipKey = 'login-fail-ip-' . md5($ip);
        $accountKey = 'login-fail-acct-' . hash('sha256', $email . '|' . $ip);

        // Brute-force guard: 5 failed attempts per email from one address, 20 per address, per 15 minutes.
        if ((int) cache($accountKey) >= self::MAX_FAILS_PER_ACCOUNT || (int) cache($ipKey) >= self::MAX_FAILS_PER_IP) {
            return $this->loginFailed($email, 'Too many failed sign-in attempts. Please wait 15 minutes and try again, or reset your password.');
        }

        // Soft-deleted accounts are excluded by UserModel. Inactive ones are found, so that a
        // correct password can be told the account is inactive instead of "incorrect".
        $user = (new UserModel())->where('email', $email)->first();

        // Always run one bcrypt check, so an unknown email takes as long as a wrong password.
        $valid = password_verify($password, $user['password_hash'] ?? self::DUMMY_HASH) && $user !== null;
        if (! $valid) {
            foreach ([$accountKey, $ipKey] as $key) {
                cache()->save($key, (int) cache($key) + 1, self::FAIL_WINDOW);
            }

            return $this->loginFailed($email, 'The email or password is incorrect.');
        }

        if ($user['status'] !== 'active' || (int) $user['is_active'] !== 1) {
            write_audit('LOGIN_DENIED', 'User', (int) $user['id'], 'Sign-in refused: account is inactive.');

            return $this->loginFailed($email, 'This account is inactive. Please contact the store for help.');
        }
        // The role comes from the database only; an unknown role never reaches a dashboard.
        if (! array_key_exists((string) $user['role'], UserModel::ROLES)) {
            write_audit('LOGIN_DENIED', 'User', (int) $user['id'], 'Sign-in refused: account has no valid role.');

            return $this->loginFailed($email, 'This account cannot sign in because it has no valid role. Please contact the store.');
        }

        cache()->delete($accountKey);
        // Keep stored hashes on the current algorithm/cost (safe upgrade of older bcrypt hashes).
        if (password_needs_rehash($user['password_hash'], PASSWORD_DEFAULT)) {
            (new UserModel())->update((int) $user['id'], ['password_hash' => password_hash($password, PASSWORD_DEFAULT)]);
        }

        // New session id at sign-in (prevents session fixation).
        session()->regenerate(true);
        session()->set([
            'user_id'   => (int) $user['id'],
            'name'      => $user['name'],
            'email'     => $user['email'],
            'role'      => $user['role'],
            'logged_in' => true,
            // When this session signed in: a later password reset ends it (AuthFilter).
            'auth_at'   => time(),
        ]);
        (new UserModel())->update((int) $user['id'], [
            'last_login_at' => date('Y-m-d H:i:s'),
        ]);

        write_audit('LOGIN', 'User', (int) $user['id'], 'User signed in.');

        return redirect()->to($this->roleHome())->with('success', 'Welcome, ' . $user['name'] . '.');
    }

    public function logout()
    {
        $userId = session()->get('user_id');
        write_audit('LOGOUT', 'User', $userId ? (int) $userId : null, 'User signed out.');
        // Empty the session and replace its id (the old session file is deleted), so the old
        // cookie is worthless; the fresh session only carries the "signed out" message.
        session()->remove(array_keys(session()->get() ?? []));
        session()->regenerate(true);

        return redirect()->to('/login')->with('success', 'You have signed out.');
    }

    public function forgotPassword()
    {
        return $this->noStore(view('auth/forgot_password', [
            'title' => 'Forgot password',
            'authPage' => true,
            'authMode' => 'login',
        ]));
    }

    /**
     * Always answers with the same message (and at the same speed): whether the address has an
     * account is never revealed. The lookup and email happen in a background process.
     */
    public function sendResetLink()
    {
        $ip = (string) $this->request->getIPAddress();
        if (! service('throttler')->check('pwreset-req-ip-' . md5($ip), 10, 900)) {
            return redirect()->to('/forgot-password')->withInput()
                ->with('error', 'Too many reset requests from your network. Please wait a few minutes and try again.');
        }

        if (! $this->validate(['email' => 'required|valid_email|max_length[190]'], [
            'email' => [
                'required' => 'Enter your email address.',
                'valid_email' => 'Enter a valid email address, for example name@example.com.',
                'max_length' => 'That email address is too long.',
            ],
        ])) {
            return $this->noStore(view('auth/forgot_password', [
                'title' => 'Forgot password',
                'authPage' => true,
                'authMode' => 'login',
                'validation' => $this->validator,
            ]));
        }

        $email = strtolower(trim((string) $this->request->getPost('email')));
        // At most 3 links per address per hour; further requests get the same answer but send nothing.
        if (service('throttler')->check('pwreset-req-em-' . hash('sha256', $email), 3, 3600)) {
            (new PasswordResets())->dispatch($email, $ip, (string) $this->request->getUserAgent());
        }

        return redirect()->to('/forgot-password')->with(
            'success',
            'If an account exists with this email address, you will receive a password reset link shortly. The link is valid for '
            . PasswordResets::expiryMinutes() . ' minutes. Please check your spam folder too.'
        );
    }

    /**
     * Opening the emailed link: the token moves into the session and the browser is sent on to
     * /reset-password, so the token does not stay in the address bar, history or Referer.
     */
    public function openResetLink(string $token)
    {
        if ($blocked = $this->resetThrottle()) {
            return $blocked;
        }
        [$status] = (new PasswordResets())->check($token);
        if ($status !== PasswordResets::VALID) {
            session()->remove('pw_reset_token');

            return $this->resetProblem($status);
        }
        session()->set('pw_reset_token', $token);

        return redirect()->to('/reset-password');
    }

    public function resetPassword()
    {
        if ($blocked = $this->resetThrottle()) {
            return $blocked;
        }
        [$status] = (new PasswordResets())->check((string) session()->get('pw_reset_token'));
        if ($status !== PasswordResets::VALID) {
            return $this->resetProblem(session()->get('pw_reset_token') ? $status : PasswordResets::INVALID);
        }

        return $this->noStore(view('auth/reset_password', [
            'title' => 'Reset password',
            'authPage' => true,
            'authMode' => 'login',
        ]));
    }

    public function updatePassword()
    {
        if ($blocked = $this->resetThrottle()) {
            return $blocked;
        }
        $token = (string) session()->get('pw_reset_token');
        $resets = new PasswordResets();
        [$status, $row] = $resets->check($token);
        if ($status !== PasswordResets::VALID) {
            session()->remove('pw_reset_token');

            return $this->resetProblem($token !== '' ? $status : PasswordResets::INVALID);
        }

        $password = (string) $this->request->getPost('password');
        $errors = PasswordResets::passwordErrors($password, (string) $this->request->getPost('password_confirm'), $row);
        if ($errors !== []) {
            return $this->noStore(view('auth/reset_password', [
                'title' => 'Reset password',
                'authPage' => true,
                'authMode' => 'login',
                'errors' => $errors,
            ]));
        }

        $userId = $resets->reset($token, $password, (string) $this->request->getIPAddress(), (string) $this->request->getUserAgent());
        session()->remove('pw_reset_token');
        if ($userId === null) {
            return $this->resetProblem(PasswordResets::USED);
        }
        // Someone signed in on this browser is signed out too: they must use the new password.
        if (session()->get('logged_in')) {
            session()->remove(['user_id', 'name', 'email', 'role', 'logged_in', 'auth_at']);
            session()->regenerate(true);
        }

        return redirect()->to('/login')->with('success', 'Your password has been reset. Please sign in with your new password.');
    }

    public function accessDenied()
    {
        return view('auth/access_denied', ['title' => 'Access denied']);
    }

    /** Brute-force guard for the reset pages: 20 attempts per 10 minutes per IP address. */
    private function resetThrottle()
    {
        if (service('throttler')->check('pwreset-try-' . md5((string) $this->request->getIPAddress()), 20, 600)) {
            return null;
        }

        return $this->noStore(view('auth/reset_problem', [
            'title' => 'Too many attempts',
            'authPage' => true,
            'authMode' => 'login',
            'heading' => 'Too many attempts.',
            'message' => 'Too many password reset attempts from your network. Please wait a few minutes and try again.',
        ]))->setStatusCode(429);
    }

    private function resetProblem(string $status)
    {
        [$heading, $message] = match ($status) {
            PasswordResets::EXPIRED => ['This link has expired.', 'Password reset links are valid for ' . PasswordResets::expiryMinutes() . ' minutes. Please request a new link.'],
            PasswordResets::USED => ['This link has already been used.', 'Each password reset link works only once. If you still need to change your password, please request a new link.'],
            default => ['This link is not valid.', 'The password reset link is invalid or has been replaced by a newer one. Please use the latest link we emailed you, or request a new link.'],
        };

        return $this->noStore(view('auth/reset_problem', [
            'title' => 'Reset link problem',
            'authPage' => true,
            'authMode' => 'login',
            'heading' => $heading,
            'message' => $message,
        ]));
    }

    /** Reset pages are never cached and never send the page address on to other sites. */
    private function noStore(string $html)
    {
        return $this->response->setBody($html)
            ->setHeader('Cache-Control', 'no-store, private')
            ->setHeader('Referrer-Policy', 'no-referrer');
    }

    /**
     * A failed sign-in always returns to the login page (never redirect()->back(), which follows
     * whatever page the session saw last). Only the email is kept for the form, never the password.
     */
    private function loginFailed(string $email, string $message)
    {
        session()->setFlashdata('_ci_old_input', ['get' => [], 'post' => ['email' => $email]]);

        return redirect()->to('/login')->with('error', $message);
    }

    /** Home page for the signed-in role. Only known roles have one. */
    private function roleHome(): string
    {
        return match (session()->get('role')) {
            'admin' => '/dashboard',
            'staff' => '/staff/dashboard',
            'user' => '/user/shop',
            // Unknown role: the auth filter on this page ends the session and asks to sign in.
            default => '/access-denied',
        };
    }
}
