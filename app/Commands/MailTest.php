<?php

namespace App\Commands;

use App\Libraries\InvoiceMailer;
use CodeIgniter\CLI\BaseCommand;
use CodeIgniter\CLI\CLI;

/**
 * Sends a test email with the SMTP settings from .env, to check that email works.
 *
 *   docker compose exec web php spark mail:test you@example.com
 */
class MailTest extends BaseCommand
{
    protected $group       = 'Store';
    protected $name        = 'mail:test';
    protected $description = 'Sends a test email using the SMTP settings in .env.';
    protected $usage       = 'mail:test <email address>';

    public function run(array $params)
    {
        $to = (string) ($params[0] ?? '');
        if (! filter_var($to, FILTER_VALIDATE_EMAIL)) {
            CLI::error('Give the address to send to, e.g. php spark mail:test you@example.com');

            return EXIT_ERROR;
        }
        [$ok, $error] = (new InvoiceMailer())->sendTest($to);
        if ($ok) {
            CLI::write('Test email sent to ' . $to . '. Check the inbox (and spam folder).', 'green');

            return EXIT_SUCCESS;
        }
        CLI::error('Not sent: ' . $error);

        return EXIT_ERROR;
    }
}
