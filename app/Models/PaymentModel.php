<?php

namespace App\Models;

use CodeIgniter\Model;

/**
 * Bank-transfer payment records, one per order (unique order_id). The status follows the
 * verification workflow; a receipt is only evidence, so nothing here marks a payment verified
 * without an authorised person approving it.
 */
class PaymentModel extends Model
{
    public const AWAITING = 'Awaiting Payment';
    public const UPLOADED = 'Receipt Uploaded';
    public const REVIEW = 'Under Verification';
    public const VERIFIED = 'Payment Verified';
    public const REJECTED = 'Payment Rejected';
    public const REFUNDED = 'Refunded';

    public const STATUSES = [self::AWAITING, self::UPLOADED, self::REVIEW, self::VERIFIED, self::REJECTED, self::REFUNDED];

    /** Statuses in which the customer may upload (or replace) a receipt. */
    public const UPLOADABLE = [self::AWAITING, self::UPLOADED, self::REVIEW, self::REJECTED];

    /** Statuses waiting for the store to act. */
    public const NEEDS_REVIEW = [self::UPLOADED, self::REVIEW];

    /** The customer-facing progress steps. */
    public const STEPS = ['Order Placed', self::AWAITING, self::UPLOADED, self::REVIEW, self::VERIFIED];

    public const REJECTION_REASONS = [
        'Amount does not match the order total',
        'Payment not found in the bank account',
        'Receipt is unreadable or incomplete',
        'Reference does not match the order number',
        'Receipt appears to be for another payment',
        'Other',
    ];

    protected $table         = 'payments';
    protected $primaryKey    = 'id';
    protected $returnType    = 'array';
    protected $allowedFields = [
        'order_id', 'user_id', 'payment_method', 'amount', 'currency', 'reference_number', 'status',
        'bank_account_id', 'transaction_reference', 'rejection_reason', 'verification_reference',
        'verified_by', 'verified_at',
    ];
    protected $useTimestamps = true;
    protected $afterUpdate   = ['syncInvoices'];

    /** Keeps the order's invoice payment status in step with the payment. */
    protected function syncInvoices(array $data): array
    {
        $ids = array_map('intval', (array) ($data['id'] ?? []));
        if ($ids !== []) {
            $invoices = new \App\Libraries\Invoices($this->db);
            foreach ($this->db->table('payments')->select('order_id')->whereIn('id', $ids)->get()->getResultArray() as $row) {
                $invoices->sync((int) $row['order_id']);
            }
        }

        return $data;
    }

    public static function badgeClass(?string $status): string
    {
        return match ($status) {
            self::UPLOADED => 'order-badge--info',
            self::REVIEW => 'order-badge--pending',
            self::VERIFIED => 'order-badge--success',
            self::REJECTED => 'order-badge--danger',
            self::REFUNDED => 'order-badge--purple',
            default => 'order-badge--muted',
        };
    }

    /** Index into STEPS reached by a status (Rejected sits at the verification step). */
    public static function stepIndex(string $status): int
    {
        return match ($status) {
            self::UPLOADED => 2,
            self::REVIEW, self::REJECTED => 3,
            self::VERIFIED, self::REFUNDED => 4,
            default => 1,
        };
    }

    public function forOrder(int $orderId): ?array
    {
        return $this->where('order_id', $orderId)->first();
    }

    /** Locks the payment row for the rest of the transaction. */
    public function lockRow(int $id): ?array
    {
        return $this->db->query('SELECT * FROM payments WHERE id = ? FOR UPDATE', [$id])->getRowArray();
    }

    /**
     * Payment with its order and customer, for the verification pages.
     */
    public function detail(int $id): ?array
    {
        return $this->select('payments.*, o.order_number, o.order_status, o.payment_status AS order_payment_status, o.total_amount,
                o.customer_name, o.customer_email, o.customer_phone, o.created_at AS order_created_at,
                v.name AS verified_by_name, b.bank_name, b.account_number, b.account_holder')
            ->join('orders o', 'o.id = payments.order_id')
            ->join('users v', 'v.id = payments.verified_by', 'left')
            ->join('bank_accounts b', 'b.id = payments.bank_account_id', 'left')
            ->where('payments.id', $id)
            ->first();
    }
}
