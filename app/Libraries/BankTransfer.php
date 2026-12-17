<?php

namespace App\Libraries;

use App\Models\OrderModel;
use App\Models\PaymentModel;
use App\Models\PaymentReceiptModel;
use CodeIgniter\Database\BaseConnection;
use CodeIgniter\HTTP\Files\UploadedFile;
use DomainException;

/**
 * The bank-transfer payment workflow. Every change locks the payment row inside a transaction and
 * checks the current status first, so a repeated or concurrent request cannot apply twice. Amounts
 * always come from the order in the database. Errors meant for the user are thrown as
 * DomainException with a message that can be shown as is.
 */
class BankTransfer
{
    /** order_events types: customer-visible payment steps, and internal notes (staff only). */
    public const EVENT = 'bank_transfer';
    public const NOTE_EVENT = 'payment_note';

    private BaseConnection $db;
    private PaymentModel $payments;
    private PaymentReceiptModel $receipts;
    private OrderModel $orders;

    public function __construct(?BaseConnection $db = null)
    {
        $this->db = $db ?? db_connect();
        $this->payments = new PaymentModel();
        $this->receipts = new PaymentReceiptModel();
        $this->orders = new OrderModel();
    }

    /** Creates the payment record for a new bank-transfer order. Call inside the checkout transaction. */
    public function create(int $orderId, array $order): void
    {
        $this->payments->insert([
            'order_id' => $orderId,
            'user_id' => (int) $order['user_id'],
            'payment_method' => 'bank_transfer',
            'amount' => $order['total_amount'],
            'currency' => $order['currency'],
            'reference_number' => $order['order_number'],
            'status' => PaymentModel::AWAITING,
        ]);
        $this->orders->addEvent($orderId, self::EVENT, PaymentModel::AWAITING, 'Transfer the order total and upload your receipt.');
    }

    /**
     * Checks an uploaded receipt (type, extension, size, real content) and moves it to private
     * storage. Returns the file details for payment_receipts.
     */
    public function storeFile(UploadedFile $file): array
    {
        if (! $file->isValid() || $file->hasMoved()) {
            throw new DomainException('The receipt could not be uploaded. Please choose the file again.');
        }
        if ($file->getSize() > PaymentReceiptModel::MAX_SIZE_KB * 1024) {
            throw new DomainException('The receipt must be ' . PaymentReceiptModel::MAX_SIZE_KB / 1024 . ' MB or smaller.');
        }
        $mime = (string) $file->getMimeType(); // detected from the content, not the browser
        $ext = strtolower((string) $file->getClientExtension());
        $allowedExt = ['image/jpeg' => ['jpg', 'jpeg'], 'image/png' => ['png'], 'image/webp' => ['webp'], 'application/pdf' => ['pdf']];
        if (! isset(PaymentReceiptModel::TYPES[$mime]) || ! in_array($ext, $allowedExt[$mime], true)) {
            throw new DomainException('Upload a JPG, PNG, WebP or PDF receipt. The file name must end in .jpg, .jpeg, .png, .webp or .pdf and match its real type.');
        }

        $tmp = $file->getTempName();
        $content = (string) file_get_contents($tmp);
        if (stripos($content, '<?php') !== false || stripos($content, '<script') !== false) {
            throw new DomainException('This file contains code and cannot be accepted. Upload a plain image or PDF of your receipt.');
        }
        if ($mime === 'application/pdf') {
            if (! str_starts_with($content, '%PDF-')) {
                throw new DomainException('This PDF is damaged. Please upload the receipt again.');
            }
            if (preg_match('#/(JavaScript|JS|Launch|EmbeddedFile|OpenAction)\b#', $content)) {
                throw new DomainException('This PDF contains scripts or embedded files. Save the receipt as a plain PDF or take a screenshot.');
            }
        } else {
            $info = @getimagesize($tmp);
            $expected = match ($mime) { 'image/png' => IMAGETYPE_PNG, 'image/webp' => IMAGETYPE_WEBP, default => IMAGETYPE_JPEG };
            if ($info === false || $info[2] !== $expected || $info[0] < 50 || $info[1] < 50) {
                throw new DomainException('This image could not be read. Upload a clear photo or screenshot of the receipt.');
            }
        }

        $subdir = PaymentReceiptModel::DIR . '/' . date('Y/m');
        $directory = WRITEPATH . $subdir;
        if (! is_dir($directory) && ! mkdir($directory, 0750, true) && ! is_dir($directory)) {
            throw new DomainException('Receipts cannot be stored right now. Please try again later.');
        }
        $name = bin2hex(random_bytes(16)) . '.' . PaymentReceiptModel::TYPES[$mime];
        $hash = hash_file('sha256', $tmp);
        $original = mb_substr(preg_replace('/[^\w.\- ]+/u', '_', $file->getClientName()) ?: 'receipt', 0, 255);
        $size = (int) $file->getSize();
        $file->move($directory, $name);
        @chmod($directory . '/' . $name, 0640);

        return ['file_path' => $subdir . '/' . $name, 'original_name' => $original, 'mime_type' => $mime, 'file_size' => $size, 'file_hash' => $hash];
    }

    /**
     * Saves a customer's receipt for their own order, replacing an unverified one.
     *
     * @return bool true when it replaced an earlier receipt
     */
    public function uploadReceipt(array $order, UploadedFile $file, ?int $bankAccountId, ?string $transactionReference): bool
    {
        $userId = (int) session()->get('user_id');
        $payment = $this->payments->forOrder((int) $order['id']);
        if (! $payment || (int) $payment['user_id'] !== $userId || (int) $order['user_id'] !== $userId) {
            throw new DomainException('This order does not take bank transfer receipts.');
        }
        $stored = $this->storeFile($file);

        $this->db->transBegin();
        try {
            $locked = $this->payments->lockRow((int) $payment['id']);
            $orderNow = $this->orders->find((int) $order['id']);
            if ($orderNow['order_status'] === 'Cancelled') {
                throw new DomainException('This order was cancelled, so no payment is needed.');
            }
            if (! in_array($locked['status'], PaymentModel::UPLOADABLE, true)) {
                throw new DomainException('Your payment is already "' . $locked['status'] . '", so the receipt can no longer be changed.');
            }
            $current = $this->receipts->current((int) $locked['id']);
            if ($current && hash_equals($current['file_hash'], $stored['file_hash'])) {
                throw new DomainException('This receipt has already been uploaded for this order.');
            }
            if ($current) {
                $this->receipts->update((int) $current['id'], ['status' => PaymentReceiptModel::REPLACED]);
            }
            $this->receipts->insert($stored + [
                'payment_id' => (int) $locked['id'],
                'user_id' => $userId,
                'status' => PaymentReceiptModel::CURRENT,
                'created_at' => date('Y-m-d H:i:s'),
            ]);
            $this->payments->update((int) $locked['id'], [
                'status' => PaymentModel::UPLOADED,
                // A replacement without these keeps what the customer gave before.
                'bank_account_id' => $bankAccountId ?? $locked['bank_account_id'],
                'transaction_reference' => $transactionReference ?? $locked['transaction_reference'],
                'rejection_reason' => null,
            ]);
            $replaced = $current !== null || $locked['status'] === PaymentModel::REJECTED;
            $this->orders->addEvent((int) $order['id'], self::EVENT, PaymentModel::UPLOADED, $replaced ? 'Replacement receipt uploaded.' : 'Receipt uploaded.');
            $this->commit();
        } catch (\Throwable $e) {
            $this->db->transRollback();
            @unlink(WRITEPATH . $stored['file_path']);
            throw $e;
        }

        write_audit('PAYMENT_RECEIPT', 'Payment', (int) $locked['id'], ($replaced ? 'Replacement receipt' : 'Receipt') . ' uploaded for ' . $order['order_number'] . '.');

        return $replaced;
    }

    /** Admin or Staff starts checking the bank account for this payment. */
    public function startReview(int $paymentId): array
    {
        return $this->change($paymentId, [PaymentModel::UPLOADED], function (array $p) {
            $this->payments->update((int) $p['id'], ['status' => PaymentModel::REVIEW]);
            $this->orders->addEvent((int) $p['order_id'], self::EVENT, PaymentModel::REVIEW, 'The store is checking your bank transfer.');

            return 'Payment for ' . $p['reference_number'] . ' is now under verification.';
        });
    }

    /** Approves a payment after the money was confirmed in the bank account. */
    public function approve(int $paymentId, string $verificationReference, ?string $note): array
    {
        return $this->change($paymentId, PaymentModel::NEEDS_REVIEW, function (array $p, array $order) use ($verificationReference, $note) {
            if ($order['order_status'] === 'Cancelled') {
                throw new DomainException('This order is cancelled. Reject the receipt or refund the customer instead.');
            }
            if (round((float) $p['amount'], 2) !== round((float) $order['total_amount'], 2)) {
                throw new DomainException('The payment amount no longer matches the order total. Check the order before approving.');
            }
            $receipt = $this->receipts->current((int) $p['id']);
            if (! $receipt) {
                throw new DomainException('There is no receipt to verify for this payment.');
            }
            $now = date('Y-m-d H:i:s');
            $this->receipts->update((int) $receipt['id'], ['status' => PaymentReceiptModel::ACCEPTED]);
            $this->payments->update((int) $p['id'], [
                'status' => PaymentModel::VERIFIED,
                'verification_reference' => $verificationReference,
                'verified_by' => (int) session()->get('user_id'),
                'verified_at' => $now,
                'rejection_reason' => null,
            ]);
            $this->orders->update((int) $order['id'], ['payment_status' => 'Paid', 'payment_reference' => $verificationReference]);
            $this->orders->addEvent((int) $order['id'], self::EVENT, PaymentModel::VERIFIED, 'Your bank transfer has been verified.');
            if ($note) {
                $this->orders->addEvent((int) $order['id'], self::NOTE_EVENT, 'Note', $note);
            }
            if ($order['order_status'] === 'Pending') {
                $this->orders->applyStatus($order, 'Confirmed', 'Confirmed after the bank transfer was verified.');
            }

            return 'Payment for ' . $p['reference_number'] . ' verified.';
        });
    }

    public function reject(int $paymentId, string $reason, ?string $note): array
    {
        return $this->change($paymentId, PaymentModel::NEEDS_REVIEW, function (array $p, array $order) use ($reason, $note) {
            $receipt = $this->receipts->current((int) $p['id']);
            if ($receipt) {
                $this->receipts->update((int) $receipt['id'], ['status' => PaymentReceiptModel::REJECTED]);
            }
            $this->payments->update((int) $p['id'], ['status' => PaymentModel::REJECTED, 'rejection_reason' => $reason]);
            $this->orders->addEvent((int) $order['id'], self::EVENT, PaymentModel::REJECTED, 'Reason: ' . $reason);
            if ($note) {
                $this->orders->addEvent((int) $order['id'], self::NOTE_EVENT, 'Note', $note);
            }
            return 'Payment for ' . $p['reference_number'] . ' rejected.';
        });
    }

    /** Admin records that a verified payment was refunded to the customer. */
    public function refund(int $paymentId, string $reference, ?string $note): array
    {
        return $this->change($paymentId, [PaymentModel::VERIFIED], function (array $p, array $order) use ($reference, $note) {
            $this->payments->update((int) $p['id'], ['status' => PaymentModel::REFUNDED]);
            $this->orders->update((int) $order['id'], ['payment_status' => 'Refunded', 'payment_reference' => $reference]);
            $this->orders->addEvent((int) $order['id'], self::EVENT, PaymentModel::REFUNDED, 'Refund reference: ' . $reference . '.');
            if ($note) {
                $this->orders->addEvent((int) $order['id'], self::NOTE_EVENT, 'Note', $note);
            }

            return 'Payment for ' . $p['reference_number'] . ' marked refunded.';
        });
    }

    /** Internal verification note: shown to Admin and Staff only. */
    public function addNote(int $paymentId, string $note): void
    {
        $payment = $this->payments->find($paymentId);
        if (! $payment) {
            throw new DomainException('Payment not found.');
        }
        $this->orders->addEvent((int) $payment['order_id'], self::NOTE_EVENT, 'Note', $note);
    }

    /**
     * Sends a receipt file to an already authorised viewer: never cached, never sniffed as another
     * type, and images are sandboxed so nothing in them can run.
     */
    public static function serve(\CodeIgniter\HTTP\ResponseInterface $response, array $receipt, string $downloadName, bool $download = false)
    {
        $path = PaymentReceiptModel::absolutePath($receipt);
        if (! is_file($path)) {
            throw \CodeIgniter\Exceptions\PageNotFoundException::forPageNotFound('Receipt file not found.');
        }
        $ext = PaymentReceiptModel::TYPES[$receipt['mime_type']] ?? 'bin';
        $response->setHeader('Content-Type', $receipt['mime_type'])
            ->setHeader('Content-Disposition', ($download ? 'attachment' : 'inline') . '; filename="' . preg_replace('/[^\w\-]/', '', $downloadName) . '.' . $ext . '"')
            ->setHeader('X-Content-Type-Options', 'nosniff')
            ->setHeader('Cache-Control', 'private, no-store, max-age=0')
            ->setHeader('X-Frame-Options', 'SAMEORIGIN');
        if ($receipt['mime_type'] !== 'application/pdf') {
            $response->setHeader('Content-Security-Policy', "default-src 'none'; img-src 'self'; style-src 'unsafe-inline'; sandbox");
        }

        return $response->setBody((string) file_get_contents($path));
    }

    /**
     * Runs a status change with the payment locked. $apply returns the staff message and may
     * throw DomainException to cancel everything.
     */
    private function change(int $paymentId, array $fromStatuses, callable $apply): array
    {
        $this->db->transBegin();
        try {
            $payment = $this->payments->lockRow($paymentId);
            if (! $payment) {
                throw new DomainException('Payment not found.');
            }
            if (! in_array($payment['status'], $fromStatuses, true)) {
                throw new DomainException('Nothing was changed: this payment is already "' . $payment['status'] . '". It may have just been updated by someone else; the page now shows its current state.');
            }
            $order = $this->db->query('SELECT * FROM orders WHERE id = ? FOR UPDATE', [$payment['order_id']])->getRowArray();
            $staffMessage = $apply($payment, $order);
            $this->commit();
        } catch (\Throwable $e) {
            $this->db->transRollback();
            throw $e;
        }
        return [$payment, $staffMessage];
    }

    private function commit(): void
    {
        if ($this->db->transStatus() === false) {
            throw new \RuntimeException('Database error while saving the payment.');
        }
        $this->db->transCommit();
    }
}
