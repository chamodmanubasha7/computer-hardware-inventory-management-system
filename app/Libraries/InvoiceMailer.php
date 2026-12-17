<?php

namespace App\Libraries;

use App\Models\BankAccountModel;
use App\Models\InvoiceEmailModel;
use App\Models\InvoiceModel;
use App\Models\OrderModel;
use App\Models\PaymentModel;
use CodeIgniter\Database\BaseConnection;
use Config\Email as EmailConfig;
use DomainException;

/**
 * Emails invoices (PDF attached) to the customer's registered account email address, and records
 * every attempt in invoice_emails (Pending -> Sent | Failed).
 *
 * - The automatic invoice email and the payment confirmation are sent at most once per invoice
 *   (unique dedupe_key). Manual resends are separate rows and are rate limited.
 * - A retry first "claims" the row in one UPDATE (only a Failed row, or a Pending one stuck for
 *   10 minutes), so double clicks or a retry running alongside the scheduled job send it once.
 * - "Sent" is recorded only when the SMTP server accepted the message. Nothing here can break an
 *   order: every failure is caught and stored as Failed with a cleaned error (no credentials).
 * - The PDF is the existing invoice (Invoices::pdf), written to writable/invoices/ (private).
 */
class InvoiceMailer
{
    public const TYPE_INVOICE = 'invoice';
    public const TYPE_PAYMENT = 'payment_confirmation';

    private BaseConnection $db;
    private InvoiceEmailModel $emails;

    public function __construct(?BaseConnection $db = null)
    {
        helper('store'); // money() in the templates, also when run from the command line
        $this->db = $db ?? db_connect();
        $this->emails = new InvoiceEmailModel();
    }

    /** The automatic email for an invoice (once only). Returns its row. */
    public function sendAutomatic(int $invoiceId, string $type = self::TYPE_INVOICE): ?array
    {
        $key = ($type === self::TYPE_PAYMENT ? 'payment:' : 'invoice:') . $invoiceId;
        $existing = $this->emails->where('dedupe_key', $key)->first();
        if ($existing) {
            return $existing;
        }
        $invoice = (new InvoiceModel())->find($invoiceId);
        if (! $invoice) {
            return null;
        }
        try {
            $id = $this->createRow($invoice, $type, 'automatic', null, $key);
        } catch (\Throwable $e) {
            // Another request created it first (unique key): never send twice.
            return $this->emails->where('dedupe_key', $key)->first();
        }

        return $this->deliver($id);
    }

    /**
     * A manual resend by Admin (admin_resend) or a customer's request (customer_request), always
     * to the registered address. Throws DomainException when it is too soon to send again.
     */
    public function resend(int $invoiceId, string $source, int $requestedBy): array
    {
        $invoice = (new InvoiceModel())->find($invoiceId);
        if (! $invoice) {
            throw new DomainException('Invoice not found.');
        }
        $recent = fn (string $interval, ?string $onlySource = null): int => (int) $this->db->table('invoice_emails')
            ->where('invoice_id', $invoiceId)->where('type', self::TYPE_INVOICE)
            ->where('created_at >=', date('Y-m-d H:i:s', strtotime('-' . $interval)))
            ->where($onlySource !== null ? ['source' => $onlySource] : [])
            ->countAllResults();
        $pending = $this->db->table('invoice_emails')->where('invoice_id', $invoiceId)->where('status', InvoiceEmailModel::PENDING)
            ->where('last_attempt_at >=', date('Y-m-d H:i:s', strtotime('-10 minutes')))->countAllResults();
        if ($pending > 0) {
            throw new DomainException('An email for this invoice is being sent right now. Check its status in a moment.');
        }
        if ($source === 'customer_request') {
            if ($recent('10 minutes', 'customer_request') > 0) {
                throw new DomainException('Your invoice was emailed a few minutes ago. Please check your inbox (and spam folder) before asking again.');
            }
            if ($recent('24 hours', 'customer_request') >= 3) {
                throw new DomainException('You have asked for this invoice three times today. Please download it from your orders, or contact the store.');
            }
        } elseif ($recent('1 minute') > 0) {
            throw new DomainException('This invoice was emailed less than a minute ago; not sent again.');
        }

        return $this->deliver($this->createRow($invoice, self::TYPE_INVOICE, $source, $requestedBy, null));
    }

    /** Admin retry of a failed email (or one stuck in Pending). */
    public function retry(int $emailId): array
    {
        if (! $this->claim($emailId)) {
            $row = $this->emails->find($emailId);
            throw new DomainException($row ? 'Only failed emails can be retried; this one is ' . strtolower($row['status']) . '.' : 'Email not found.');
        }

        return $this->deliver($emailId);
    }

    /** Retries failed automatic emails (scheduled job). Returns [tried, sent]. */
    public function retryFailed(int $maxRetries = 3, int $limit = 20): array
    {
        $rows = $this->emails->where('status', InvoiceEmailModel::FAILED)->where('source', 'automatic')
            ->where('retry_count <', $maxRetries)->orderBy('id')->findAll($limit);
        $tried = $sent = 0;
        foreach ($rows as $row) {
            if (! $this->claim((int) $row['id'])) {
                continue;
            }
            $tried++;
            $sent += $this->deliver((int) $row['id'])['status'] === InvoiceEmailModel::SENT ? 1 : 0;
        }

        return [$tried, $sent];
    }

    /** Sends a plain test message, to check the SMTP settings. Returns [ok, error]. */
    public function sendTest(string $to): array
    {
        $config = config(EmailConfig::class);
        if (! $config->isConfigured()) {
            return [false, $this->notConfigured()];
        }
        try {
            $email = $this->mailer($config);
            $email->setTo($to);
            $email->setSubject('Test email from ' . config('Store')->storeName);
            $email->setMessage('<p>This is a test email. Your SMTP settings work: invoice emails can be sent.</p>');
            $email->setAltMessage('This is a test email. Your SMTP settings work: invoice emails can be sent.');
            if ($email->send(false)) {
                return [true, null];
            }

            return [false, $this->cleanError($email->printDebugger([]), $config)];
        } catch (\Throwable $e) {
            return [false, $this->cleanError($e->getMessage(), $config)];
        }
    }

    /** Latest invoice email (any source) per invoice id. */
    public function latestFor(array $invoiceIds): array
    {
        if ($invoiceIds === []) {
            return [];
        }
        $rows = $this->db->table('invoice_emails e')
            ->select('e.*')
            ->join('(SELECT invoice_id, MAX(id) AS id FROM invoice_emails WHERE type = \'invoice\' GROUP BY invoice_id) last', 'last.id = e.id', 'inner', false)
            ->whereIn('e.invoice_id', array_map('intval', $invoiceIds))
            ->get()->getResultArray();

        return array_column($rows, null, 'invoice_id');
    }

    /** The account email the invoice is sent to (never a typed-in address). */
    public function registeredEmail(array $invoice): ?string
    {
        $email = (string) $this->db->table('users')->select('email')->where('id', (int) $invoice['user_id'])->get()->getRow('email');

        return filter_var($email, FILTER_VALIDATE_EMAIL) ? $email : null;
    }

    private function createRow(array $invoice, string $type, string $source, ?int $requestedBy, ?string $key): int
    {
        $subject = $type === self::TYPE_PAYMENT
            ? 'Payment Received – ' . $invoice['order_number']
            : 'Your Order Confirmation & Invoice – ' . $invoice['order_number'];

        return (int) $this->emails->insert([
            'order_id' => (int) $invoice['order_id'],
            'invoice_id' => (int) $invoice['id'],
            'type' => $type,
            'source' => $source,
            'dedupe_key' => $key,
            'recipient_email' => $this->registeredEmail($invoice) ?? '',
            'subject' => $subject,
            'status' => InvoiceEmailModel::PENDING,
            'requested_by' => $requestedBy,
            'last_attempt_at' => date('Y-m-d H:i:s'),
        ], true);
    }

    /** Takes a Failed (or stuck Pending) row for sending; true only for the one caller that wins. */
    private function claim(int $id): bool
    {
        $this->db->query(
            "UPDATE invoice_emails SET status = 'Pending', retry_count = retry_count + 1, last_attempt_at = NOW(), updated_at = NOW()
             WHERE id = ? AND (status = 'Failed' OR (status = 'Pending' AND last_attempt_at < NOW() - INTERVAL 10 MINUTE))",
            [$id]
        );

        return $this->db->affectedRows() === 1;
    }

    /** Sends a Pending row that this request owns and records the outcome. */
    private function deliver(int $id): array
    {
        $row = $this->emails->find($id);
        $config = config(EmailConfig::class);
        try {
            $invoices = new Invoices($this->db);
            $invoices->sync((int) $row['order_id']);
            $invoice = (new InvoiceModel())->find((int) $row['invoice_id']);
            // Always the current registered address.
            $to = $this->registeredEmail($invoice);
            if ($to === null) {
                return $this->finish($id, false, 'The customer account has no valid email address.');
            }
            if ($to !== $row['recipient_email']) {
                $this->emails->update($id, ['recipient_email' => $to]);
            }
            if (! $config->isConfigured()) {
                return $this->finish($id, false, $this->notConfigured());
            }

            $path = $this->writePdf($invoices, $invoice);
            $this->emails->update($id, ['attachment_path' => $path]);

            $data = $this->emailData($invoice, $row['type']);
            $email = $this->mailer($config);
            $email->setTo($to);
            $email->setSubject($row['subject']);
            // debug off: no development-mode view markers inside the email.
            $email->setMessage(view('emails/invoice', $data, ['debug' => false]));
            $email->setAltMessage(view('emails/invoice_text', $data, ['debug' => false]));
            // File from disk (no MIME argument: with one, CodeIgniter treats the first argument as the content itself).
            $email->attach(WRITEPATH . $path, 'attachment', 'Invoice-' . $invoice['invoice_number'] . '.pdf');
            $store = config('Store');
            if (filter_var($store->storeEmail, FILTER_VALIDATE_EMAIL)) {
                $email->setReplyTo($store->storeEmail, $store->storeName);
            }

            if ($email->send(false)) {
                return $this->finish($id, true, null);
            }

            return $this->finish($id, false, $this->cleanError($email->printDebugger([]), $config));
        } catch (\Throwable $e) {
            log_message('error', 'Invoice email {id} failed: {message}', ['id' => $id, 'message' => $this->cleanError($e->getMessage(), $config)]);

            return $this->finish($id, false, $this->cleanError($e->getMessage(), $config));
        }
    }

    private function finish(int $id, bool $sent, ?string $error): array
    {
        $this->emails->update($id, [
            'status' => $sent ? InvoiceEmailModel::SENT : InvoiceEmailModel::FAILED,
            'sent_at' => $sent ? date('Y-m-d H:i:s') : null,
            'error_message' => $sent ? null : mb_substr((string) $error, 0, 500),
        ]);

        return $this->emails->find($id);
    }

    private function mailer(EmailConfig $config): \CodeIgniter\Email\Email
    {
        $email = new \CodeIgniter\Email\Email($config);
        $email->setFrom($config->fromEmail, $config->fromName);

        return $email;
    }

    /** The invoice PDF in private storage: writable/invoices/<year>/<invoice number>.pdf. */
    private function writePdf(Invoices $invoices, array $invoice): string
    {
        $dir = 'invoices/' . date('Y', strtotime($invoice['invoice_date']));
        if (! is_dir(WRITEPATH . $dir)) {
            mkdir(WRITEPATH . $dir, 0750, true);
        }
        $path = $dir . '/' . preg_replace('/[^A-Z0-9-]/', '', $invoice['invoice_number']) . '.pdf';
        $tmp = WRITEPATH . $path . '.' . bin2hex(random_bytes(4)) . '.tmp';
        file_put_contents($tmp, $invoices->pdf($invoice));
        chmod($tmp, 0640);
        rename($tmp, WRITEPATH . $path);

        return $path;
    }

    private function emailData(array $invoice, string $type): array
    {
        $payment = $invoice['payment_method'] === 'bank_transfer' ? (new PaymentModel())->forOrder((int) $invoice['order_id']) : null;
        $owing = $invoice['status'] === InvoiceModel::ISSUED && ! InvoiceModel::isPaid($invoice['payment_status']);

        return [
            'type' => $type,
            'invoice' => $invoice,
            'store' => config('Store'),
            'methodLabel' => OrderModel::PAYMENT_METHODS[$invoice['payment_method']] ?? $invoice['payment_method'],
            'paid' => InvoiceModel::isPaid($invoice['payment_status']),
            'bankAccounts' => $owing && $payment && in_array($payment['status'], [PaymentModel::AWAITING, PaymentModel::REJECTED], true)
                ? (new BankAccountModel())->active() : [],
            'orderUrl' => site_url('user/orders/' . $invoice['order_number']),
            'invoiceUrl' => site_url('invoices/' . $invoice['invoice_number']),
        ];
    }

    private function notConfigured(): string
    {
        return 'Email is not configured: set MAIL_HOST and MAIL_FROM_ADDRESS (and MAIL_USERNAME / MAIL_PASSWORD) in .env.';
    }

    /** SMTP transcript reduced to the failing replies, with any credential (and any extra secret) removed. */
    public static function cleanError(string $raw, EmailConfig $config, array $secrets = []): string
    {
        $text = html_entity_decode(strip_tags(str_replace(['<br>', '<br />', '</pre>'], "\n", $raw)), ENT_QUOTES);
        // Drop the successful steps (2xx/3xx replies); keep the failing replies and messages.
        $lines = array_filter(array_map('trim', explode("\n", $text)), static fn ($l) => $l !== ''
            && ! preg_match('/^((hello|starttls|from|to|data|quit|reset): )?[23]\d\d[ -]/i', $l));
        $text = implode(' | ', $lines);
        foreach (array_filter([$config->SMTPPass, $config->SMTPUser, ...$secrets]) as $secret) {
            $text = str_replace([$secret, base64_encode($secret)], '[hidden]', $text);
        }
        $text = preg_replace('/\s+/', ' ', $text);

        return mb_substr(trim($text) ?: 'The email could not be sent.', 0, 500);
    }
}
