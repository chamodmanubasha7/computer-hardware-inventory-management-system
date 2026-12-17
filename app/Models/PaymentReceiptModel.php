<?php

namespace App\Models;

use CodeIgniter\Model;

/**
 * Receipts uploaded for a payment. Files live under WRITEPATH (outside the web root) and are only
 * served through routes that check who is asking. Older receipts are kept as history.
 */
class PaymentReceiptModel extends Model
{
    public const DIR = 'uploads/receipts';
    public const MAX_SIZE_KB = 5120;
    /** Detected MIME type => stored extension. */
    public const TYPES = ['image/jpeg' => 'jpg', 'image/png' => 'png', 'image/webp' => 'webp', 'application/pdf' => 'pdf'];

    public const CURRENT = 'Current';
    public const REPLACED = 'Replaced';
    public const REJECTED = 'Rejected';
    public const ACCEPTED = 'Accepted';

    protected $table         = 'payment_receipts';
    protected $primaryKey    = 'id';
    protected $returnType    = 'array';
    protected $allowedFields = ['payment_id', 'user_id', 'file_path', 'original_name', 'mime_type', 'file_size', 'file_hash', 'status', 'created_at'];
    protected $useTimestamps = false;

    /** @return list<array> newest first */
    public function forPayment(int $paymentId): array
    {
        return $this->where('payment_id', $paymentId)->orderBy('id', 'DESC')->findAll();
    }

    public function current(int $paymentId): ?array
    {
        return $this->where('payment_id', $paymentId)->where('status', self::CURRENT)->orderBy('id', 'DESC')->first();
    }

    public static function absolutePath(array $receipt): string
    {
        return WRITEPATH . $receipt['file_path'];
    }
}
