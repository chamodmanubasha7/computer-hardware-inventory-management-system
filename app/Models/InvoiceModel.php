<?php

namespace App\Models;

use CodeIgniter\Model;

/**
 * Issued invoices, one per order. Rows are created by App\Libraries\Invoices only and are never
 * deleted; after issue only payment_status and status change (kept in step with the order).
 */
class InvoiceModel extends Model
{
    public const ISSUED = 'Issued';
    public const CANCELLED = 'Cancelled';
    public const REFUNDED = 'Refunded';
    public const STATUSES = [self::ISSUED, self::CANCELLED, self::REFUNDED];

    /** Payment statuses an invoice can show. */
    public const PAID = 'Paid';
    public const NO_PAYMENT_DUE = 'No Payment Due';
    public const PAYMENT_FAILED = 'Payment Failed';
    public const PAYMENT_STATUSES = [
        PaymentModel::AWAITING, PaymentModel::UPLOADED, PaymentModel::REVIEW, PaymentModel::VERIFIED,
        PaymentModel::REJECTED, self::PAID, PaymentModel::REFUNDED, self::PAYMENT_FAILED, self::NO_PAYMENT_DUE,
    ];

    protected $table         = 'invoices';
    protected $primaryKey    = 'id';
    protected $returnType    = 'array';
    protected $allowedFields = [
        'invoice_number', 'order_id', 'user_id', 'order_number', 'invoice_date', 'order_date',
        'customer_name', 'customer_email', 'customer_phone', 'billing_address', 'delivery_address',
        'currency', 'subtotal', 'delivery_fee', 'discount', 'tax_amount', 'total_amount',
        'payment_method', 'payment_status', 'status',
    ];
    protected $useTimestamps = true;

    /** Money for this invoice has been received (and not refunded). */
    public static function isPaid(string $paymentStatus): bool
    {
        return in_array($paymentStatus, [self::PAID, PaymentModel::VERIFIED], true);
    }

    public static function paymentBadgeClass(string $paymentStatus): string
    {
        return match ($paymentStatus) {
            self::PAID => 'order-badge--success',
            self::PAYMENT_FAILED => 'order-badge--danger',
            self::NO_PAYMENT_DUE => 'order-badge--muted',
            default => PaymentModel::badgeClass($paymentStatus),
        };
    }

    public static function statusBadgeClass(string $status): string
    {
        return match ($status) {
            self::CANCELLED => 'order-badge--danger',
            self::REFUNDED => 'order-badge--purple',
            default => 'order-badge--muted',
        };
    }

    public function forOrder(int $orderId): ?array
    {
        return $this->where('order_id', $orderId)->first();
    }

    public function items(int $invoiceId): array
    {
        return $this->db->table('invoice_items')->where('invoice_id', $invoiceId)->orderBy('line_no')->get()->getResultArray();
    }
}
