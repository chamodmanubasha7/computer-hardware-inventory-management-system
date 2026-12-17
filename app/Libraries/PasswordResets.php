<?php

namespace App\Libraries;

use CodeIgniter\Database\BaseConnection;
use Config\Email as EmailConfig;

/**
 * Forgot / reset password by email.
 *
 * - A reset link carries a 256-bit random token. Only its SHA-256 hash is stored
 *   (password_resets.token_hash); the token itself exists only in the email and the
 *   customer's session while they choose a new password. It is never logged.
 * - A link expires after PASSWORD_RESET_EXPIRY_MINUTES (.env, default 30, 5..120) and works
 *   once. Asking for a new link deletes the account's earlier unused links.
 * - The web request never looks the email address up itself: it hands the address to a
 *   background process (spark auth:send-reset) and answers at once with the same generic
 *   message, so the response and its timing are the same whether or not an account exists.
 * - A successful reset stores the new bcrypt hash, sets users.password_changed_at (the auth
 *   filter then ends sessions that signed in before it) and writes an audit entry.
 *   The new password is never emailed.
 */
class PasswordResets
{
    public const MIN_LENGTH = 8;
    /** bcrypt uses the first 72 bytes only. */
    public const MAX_LENGTH = 72;

    public const VALID = 'valid';
    public const INVALID = 'invalid';
    public const EXPIRED = 'expired';
    public const USED = 'used';

    private BaseConnection $db;

    public function __construct(?BaseConnection $db = null)
    {
        $this->db = $db ?? db_connect();
    }

    public static function expiryMinutes(): int
    {
        $minutes = (int) (env('PASSWORD_RESET_EXPIRY_MINUTES') ?: 30);

        return max(5, min(120, $minutes));
    }

    /**
     * Starts the "send a reset link" work for an address without waiting for it. Runs it in a
     * background process where the server allows that (Linux / Docker), otherwise inline.
     */
    public function dispatch(string $email, string $ip, string $userAgent): void
    {
        $payload = bin2hex((string) json_encode([
            'e' => $email,
            'i' => mb_substr($ip, 0, 45),
            'u' => mb_substr($userAgent, 0, 500),
        ]));

        if (DIRECTORY_SEPARATOR === '/' && $this->canExec()) {
            $php = PHP_BINDIR . '/php';
            exec(escapeshellarg($php) . ' ' . escapeshellarg(ROOTPATH . 'spark') . ' auth:send-reset '
                . escapeshellarg($payload) . ' > /dev/null 2>&1 &');

            return;
        }

        $this->issueAndSend($email, $ip, $userAgent);
    }

    /** Decodes the background command's argument. Returns [email, ip, userAgent] or null. */
    public static function decodePayload(string $payload): ?array
    {
        if (! ctype_xdigit($payload) || strlen($payload) % 2 !== 0) {
            return null;
        }
        $data = json_decode((string) hex2bin($payload), true);
        if (! is_array($data) || ! is_string($data['e'] ?? null)) {
            return null;
        }

        return [(string) $data['e'], (string) ($data['i'] ?? ''), (string) ($data['u'] ?? '')];
    }

    /**
     * Creates a reset link for an active account with this address and emails it.
     * Returns 'sent', 'no-account' or 'failed' (for the command line only; never shown to visitors).
     */
    public function issueAndSend(string $email, string $ip = '', string $userAgent = ''): string
    {
        $this->purge();

        $user = $this->db->table('users')
            ->where('email', strtolower(trim($email)))
            ->where('status', 'active')
            ->where('is_active', 1)
            ->where('deleted_at', null)
            ->get()->getRowArray();
        if (! $user) {
            return 'no-account';
        }

        $token = bin2hex(random_bytes(32));
        $now = date('Y-m-d H:i:s');

        $this->db->transStart();
        // Only one active link per account: earlier unused links stop working.
        $this->db->table('password_resets')->where('user_id', (int) $user['id'])->where('used_at', null)->delete();
        $this->db->table('password_resets')->insert([
            'user_id' => (int) $user['id'],
            'token_hash' => hash('sha256', $token),
            'expires_at' => date('Y-m-d H:i:s', time() + self::expiryMinutes() * 60),
            'used_at' => null,
            'created_at' => $now,
        ]);
        $resetId = (int) $this->db->insertID();
        $this->db->transComplete();
        if (! $this->db->transStatus()) {
            log_message('error', 'Password reset link could not be created for user {id}.', ['id' => $user['id']]);

            return 'failed';
        }

        $this->audit('PASSWORD_RESET_REQUESTED', (int) $user['id'], 'Password reset link requested by email.', $ip, $userAgent);

        if ($this->send($user, $token)) {
            return 'sent';
        }
        // Nobody can use a link that was never delivered.
        $this->db->table('password_resets')->where('reset_id', $resetId)->delete();
        $this->audit('PASSWORD_RESET_EMAIL_FAILED', (int) $user['id'], 'Password reset email could not be sent.', $ip, $userAgent);

        return 'failed';
    }

    /** What a reset link's token is worth: [status, row with user fields | null]. */
    public function check(string $token): array
    {
        if (! preg_match('/^[a-f0-9]{64}$/', $token)) {
            return [self::INVALID, null];
        }
        $row = $this->db->table('password_resets r')
            ->select('r.reset_id, r.user_id, r.expires_at, r.used_at, u.name, u.email, u.password_hash, u.status, u.is_active, u.deleted_at')
            ->join('users u', 'u.id = r.user_id')
            ->where('r.token_hash', hash('sha256', $token))
            ->get()->getRowArray();

        if (! $row || $row['status'] !== 'active' || (int) $row['is_active'] !== 1 || $row['deleted_at'] !== null) {
            return [self::INVALID, null];
        }
        if ($row['used_at'] !== null) {
            return [self::USED, null];
        }
        if (strtotime($row['expires_at']) <= time()) {
            return [self::EXPIRED, null];
        }

        return [self::VALID, $row];
    }

    /** Problems with a proposed new password (empty when it is acceptable). */
    public static function passwordErrors(string $password, string $confirm, array $user): array
    {
        $errors = [];
        if ($password === '') {
            return ['Enter a new password.'];
        }
        if (mb_strlen($password) < self::MIN_LENGTH) {
            $errors[] = 'Your new password must be at least ' . self::MIN_LENGTH . ' characters long.';
        }
        if (strlen($password) > self::MAX_LENGTH) {
            $errors[] = 'Your new password must be at most ' . self::MAX_LENGTH . ' characters long.';
        }
        if (! preg_match('/\pL/u', $password) || ! preg_match('/\d/', $password)) {
            $errors[] = 'Your new password must contain at least one letter and one number.';
        }
        if (strcasecmp($password, (string) $user['email']) === 0) {
            $errors[] = 'Your new password must not be your email address.';
        }
        if ($errors === [] && password_verify($password, (string) $user['password_hash'])) {
            $errors[] = 'Choose a password that is different from your current password.';
        }
        if (! hash_equals($password, $confirm)) {
            $errors[] = 'The two passwords do not match.';
        }

        return $errors;
    }

    /**
     * Sets the new password and uses up the link, atomically: of two simultaneous submissions
     * only one succeeds. Returns the user id, or null when the link is no longer usable.
     */
    public function reset(string $token, string $password, string $ip = '', string $userAgent = ''): ?int
    {
        [$status, $row] = $this->check($token);
        if ($status !== self::VALID) {
            return null;
        }
        $now = date('Y-m-d H:i:s');
        $userId = (int) $row['user_id'];

        $this->db->transStart();
        $this->db->table('password_resets')
            ->where('reset_id', (int) $row['reset_id'])
            ->where('used_at', null)
            ->where('expires_at >', $now)
            ->update(['used_at' => $now]);
        $claimed = $this->db->affectedRows() === 1;
        if ($claimed) {
            $this->db->table('users')->where('id', $userId)->update([
                'password_hash' => password_hash($password, PASSWORD_DEFAULT),
                'password_changed_at' => $now,
                'updated_at' => $now,
            ]);
            // Any other unused link for this account stops working too.
            $this->db->table('password_resets')->where('user_id', $userId)->where('used_at', null)->delete();
        }
        $this->db->transComplete();

        if (! $claimed || ! $this->db->transStatus()) {
            return null;
        }
        $this->audit('PASSWORD_RESET', $userId, 'Password reset with an emailed link. Existing sessions were signed out.', $ip, $userAgent);

        return $userId;
    }

    /** Deletes links that expired more than a day ago (used ones included). */
    public function purge(): void
    {
        $this->db->table('password_resets')->where('expires_at <', date('Y-m-d H:i:s', strtotime('-1 day')))->delete();
    }

    private function send(array $user, string $token): bool
    {
        helper('url');
        $config = config(EmailConfig::class);
        if (! $config->isConfigured()) {
            log_message('error', 'Password reset email for user {id} not sent: email is not configured (MAIL_HOST / MAIL_FROM_ADDRESS).', ['id' => $user['id']]);

            return false;
        }
        $store = config('Store');
        $data = [
            'name' => $user['name'],
            'resetUrl' => site_url('reset-password/' . $token),
            'minutes' => self::expiryMinutes(),
            'store' => $store,
        ];

        try {
            $email = new \CodeIgniter\Email\Email($config);
            $email->setFrom($config->fromEmail, $config->fromName);
            $email->setTo($user['email']);
            $email->setSubject('Password Reset Request – ' . $store->storeName);
            $email->setMessage(view('emails/password_reset', $data, ['saveData' => false, 'debug' => false]));
            $email->setAltMessage(view('emails/password_reset_text', $data, ['saveData' => false, 'debug' => false]));
            if ($email->send(false)) {
                return true;
            }
            $error = InvoiceMailer::cleanError($email->printDebugger([]), $config, [$token]);
        } catch (\Throwable $e) {
            $error = InvoiceMailer::cleanError($e->getMessage(), $config, [$token]);
        }
        log_message('error', 'Password reset email for user {id} failed: {message}', ['id' => $user['id'], 'message' => $error]);

        return false;
    }

    /** Audit entry written directly: the background process has no web request to read. */
    private function audit(string $action, int $userId, string $description, string $ip, string $userAgent): void
    {
        $this->db->table('audit_logs')->insert([
            'user_id' => null,
            'action' => $action,
            'entity_type' => 'User',
            'entity_id' => $userId,
            'description' => $description,
            'ip_address' => $ip !== '' ? mb_substr($ip, 0, 45) : null,
            'user_agent' => $userAgent !== '' ? mb_substr($userAgent, 0, 500) : null,
            'created_at' => date('Y-m-d H:i:s'),
        ]);
    }

    private function canExec(): bool
    {
        if (! function_exists('exec')) {
            return false;
        }
        $disabled = array_map('trim', explode(',', (string) ini_get('disable_functions')));

        return ! in_array('exec', $disabled, true) && is_file(PHP_BINDIR . '/php');
    }
}
