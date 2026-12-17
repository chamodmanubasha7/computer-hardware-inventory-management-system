<?php

namespace App\Commands;

use App\Libraries\PasswordResets;
use CodeIgniter\CLI\BaseCommand;

/**
 * Background worker for "Forgot password": started by the web request (PasswordResets::dispatch)
 * so the visitor's response never depends on whether the address has an account or how long the
 * mail server takes. Not meant to be run by hand; prints nothing about the account.
 */
class SendPasswordReset extends BaseCommand
{
    protected $group       = 'Auth';
    protected $name        = 'auth:send-reset';
    protected $description = 'Internal: emails a password reset link (started by the Forgot password page).';
    protected $usage       = 'auth:send-reset <payload>';

    public function run(array $params)
    {
        $decoded = PasswordResets::decodePayload((string) ($params[0] ?? ''));
        if ($decoded === null) {
            return EXIT_ERROR;
        }
        [$email, $ip, $userAgent] = $decoded;
        if (! filter_var($email, FILTER_VALIDATE_EMAIL)) {
            return EXIT_ERROR;
        }

        return (new PasswordResets())->issueAndSend($email, $ip, $userAgent) === 'failed' ? EXIT_ERROR : EXIT_SUCCESS;
    }
}
