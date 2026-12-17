<?php

namespace App\Commands;

use App\Libraries\InvoiceMailer;
use CodeIgniter\CLI\BaseCommand;
use CodeIgniter\CLI\CLI;

/**
 * Retries failed automatic invoice emails (each at most --max times). Safe to run from cron while
 * people use the site: each email is claimed before it is sent, so it is never sent twice.
 *
 *   docker compose exec web php spark invoices:retry-emails
 */
class RetryInvoiceEmails extends BaseCommand
{
    protected $group       = 'Store';
    protected $name        = 'invoices:retry-emails';
    protected $description = 'Retries failed automatic invoice emails.';
    protected $usage       = 'invoices:retry-emails [--max 3]';
    protected $options     = ['--max' => 'Maximum retries per email (default 3).'];

    public function run(array $params)
    {
        $max = max(1, (int) (CLI::getOption('max') ?? 3));
        if (! config('Email')->isConfigured()) {
            CLI::write('Email is not configured (MAIL_HOST / MAIL_FROM_ADDRESS in .env); nothing retried.', 'yellow');

            return EXIT_ERROR;
        }
        [$tried, $sent] = (new InvoiceMailer())->retryFailed($max);
        CLI::write("Retried {$tried} email(s); {$sent} sent.", $tried === $sent ? 'green' : 'yellow');

        return EXIT_SUCCESS;
    }
}
