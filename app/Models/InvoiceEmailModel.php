<?php

namespace App\Models;

use CodeIgniter\Model;

/** Invoice email history (written by App\Libraries\InvoiceMailer). */
class InvoiceEmailModel extends Model
{
    public const PENDING = 'Pending';
    public const SENT = 'Sent';
    public const FAILED = 'Failed';
    public const STATUSES = [self::PENDING, self::SENT, self::FAILED];

    public const SOURCES = [
        'automatic' => 'Automatic',
        'admin_resend' => 'Resent by Admin',
        'customer_request' => 'Customer request',
    ];

    protected $table         = 'invoice_emails';
    protected $primaryKey    = 'id';
    protected $returnType    = 'array';
    protected $allowedFields = [
        'order_id', 'invoice_id', 'type', 'source', 'dedupe_key', 'recipient_email', 'subject',
        'attachment_path', 'status', 'retry_count', 'error_message', 'requested_by', 'last_attempt_at', 'sent_at',
    ];
    protected $useTimestamps = true;

    public static function badgeClass(string $status): string
    {
        return match ($status) {
            self::SENT => 'order-badge--success',
            self::FAILED => 'order-badge--danger',
            default => 'order-badge--pending',
        };
    }
}
