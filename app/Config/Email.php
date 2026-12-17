<?php

namespace Config;

use CodeIgniter\Config\BaseConfig;

/**
 * Outgoing email (SMTP). Every value comes from the environment (.env), never from this file:
 *
 *   MAIL_HOST=smtp.gmail.com        MAIL_PORT=587          MAIL_ENCRYPTION=tls (tls | ssl | none)
 *   MAIL_USERNAME=...               MAIL_PASSWORD=...      (Gmail: an App Password, not the account password)
 *   MAIL_FROM_ADDRESS=...           MAIL_FROM_NAME=...     (defaults to the store name)
 *
 * With MAIL_HOST or MAIL_FROM_ADDRESS empty, email is "not configured": nothing is sent and each
 * invoice email is recorded as Failed with that reason, so Admin can retry once it is set up.
 */
class Email extends BaseConfig
{
    public string $fromEmail  = '';
    public string $fromName   = '';
    public string $recipients = '';
    public string $userAgent = 'CodeIgniter';
    public string $protocol = 'smtp';
    public string $mailPath = '/usr/sbin/sendmail';
    public string $SMTPHost = '';
    public string $SMTPAuthMethod = 'login';
    public string $SMTPUser = '';
    public string $SMTPPass = '';
    public int $SMTPPort = 587;
    /** Seconds; kept short so a slow mail server never holds up checkout for long. */
    public int $SMTPTimeout = 10;
    public bool $SMTPKeepAlive = false;
    public string $SMTPCrypto = 'tls';
    public bool $wordWrap = true;
    public int $wrapChars = 76;
    public string $mailType = 'html';
    public string $charset = 'UTF-8';
    public bool $validate = true;
    public int $priority = 3;
    public string $CRLF = "\r\n";
    public string $newline = "\r\n";
    public bool $BCCBatchMode = false;
    public int $BCCBatchSize = 200;
    public bool $DSN = false;

    public function __construct()
    {
        parent::__construct();

        $this->SMTPHost = trim((string) env('MAIL_HOST', ''));
        $this->SMTPPort = (int) (env('MAIL_PORT', '') ?: 587);
        $this->SMTPUser = (string) env('MAIL_USERNAME', '');
        $this->SMTPPass = (string) env('MAIL_PASSWORD', '');
        $crypto = strtolower(trim((string) env('MAIL_ENCRYPTION', 'tls')));
        $this->SMTPCrypto = in_array($crypto, ['tls', 'ssl'], true) ? $crypto : '';
        $this->fromEmail = trim((string) env('MAIL_FROM_ADDRESS', ''));
        $this->fromName = trim((string) env('MAIL_FROM_NAME', '')) ?: config('Store')->storeName;
    }

    /** Whether enough is set to try sending. */
    public function isConfigured(): bool
    {
        return $this->SMTPHost !== '' && filter_var($this->fromEmail, FILTER_VALIDATE_EMAIL) !== false;
    }
}
