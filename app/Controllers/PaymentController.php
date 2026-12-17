<?php

namespace App\Controllers;

use App\Libraries\BankTransfer;
use App\Models\OrderModel;
use App\Models\PaymentModel;
use App\Models\PaymentReceiptModel;
use CodeIgniter\Exceptions\PageNotFoundException;
use DomainException;

/**
 * Bank Transfer Verification for Admin and Staff (route filter). Both can view payments and
 * receipts, add internal notes and mark a payment under verification. Approving and rejecting are
 * Admin decisions unless Config\Store::$staffCanVerifyPayments allows Staff; refunds are Admin only.
 * Every check is made here on the server, whatever the page shows.
 */
class PaymentController extends BaseController
{
    public function index()
    {
        $status = (string) $this->request->getGet('status');
        $filters = [
            'q' => trim((string) $this->request->getGet('q')),
            'status' => in_array($status, PaymentModel::STATUSES, true) || $status === 'review' ? $status : '',
            'from' => preg_match('/^\d{4}-\d{2}-\d{2}$/', (string) $this->request->getGet('from')) ? (string) $this->request->getGet('from') : '',
            'to' => preg_match('/^\d{4}-\d{2}-\d{2}$/', (string) $this->request->getGet('to')) ? (string) $this->request->getGet('to') : '',
        ];

        $model = new PaymentModel();
        $model->select("payments.*, o.order_number, o.order_status, o.customer_name, o.customer_email,
                (SELECT COUNT(*) FROM payment_receipts r WHERE r.payment_id = payments.id) AS receipt_count,
                (SELECT MAX(r.created_at) FROM payment_receipts r WHERE r.payment_id = payments.id) AS last_receipt_at,
                (SELECT r.id FROM payment_receipts r WHERE r.payment_id = payments.id ORDER BY r.id DESC LIMIT 1) AS receipt_id,
                (SELECT r.original_name FROM payment_receipts r WHERE r.payment_id = payments.id ORDER BY r.id DESC LIMIT 1) AS receipt_name,
                (SELECT r.mime_type FROM payment_receipts r WHERE r.payment_id = payments.id ORDER BY r.id DESC LIMIT 1) AS receipt_mime", false)
            ->join('orders o', 'o.id = payments.order_id');
        if ($filters['q'] !== '') {
            $model->groupStart()
                ->like('o.order_number', $filters['q'])->orLike('o.customer_name', $filters['q'])
                ->orLike('o.customer_email', $filters['q'])->orLike('payments.transaction_reference', $filters['q'])
                ->orLike('payments.verification_reference', $filters['q'])
                ->groupEnd();
        }
        // Upload date: payments with a receipt uploaded within the range.
        if ($filters['from'] !== '' || $filters['to'] !== '') {
            $sql = 'EXISTS (SELECT 1 FROM payment_receipts r WHERE r.payment_id = payments.id';
            if ($filters['from'] !== '') {
                $sql .= ' AND r.created_at >= ' . db_connect()->escape($filters['from'] . ' 00:00:00');
            }
            if ($filters['to'] !== '') {
                $sql .= ' AND r.created_at <= ' . db_connect()->escape($filters['to'] . ' 23:59:59');
            }
            $model->where($sql . ')', null, false);
        }
        if ($filters['status'] === 'review') {
            $model->whereIn('payments.status', PaymentModel::NEEDS_REVIEW);
        } elseif ($filters['status'] !== '') {
            $model->where('payments.status', $filters['status']);
        }
        // Payments waiting for the store first, oldest upload first; then the rest, newest first.
        $model->orderBy("FIELD(payments.status, 'Under Verification', 'Receipt Uploaded') DESC", '', false)
            ->orderBy('payments.updated_at', 'DESC');

        $counts = array_column(db_connect()->table('payments')->select('status, COUNT(*) AS total')->groupBy('status')->get()->getResultArray(), 'total', 'status');

        return view('payments/index', [
            'title' => 'Bank transfer verification',
            'payments' => $model->paginate(20),
            'pager' => $model->pager,
            'filters' => $filters,
            'counts' => array_map('intval', $counts),
        ]);
    }

    public function show(int $id)
    {
        $payment = (new PaymentModel())->detail($id);
        if (! $payment) {
            throw PageNotFoundException::forPageNotFound('Payment not found.');
        }
        $events = array_values(array_filter(
            (new OrderModel())->events((int) $payment['order_id']),
            static fn ($e) => in_array($e['type'], [BankTransfer::EVENT, BankTransfer::NOTE_EVENT, 'payment'], true)
        ));

        return view('payments/show', [
            'title' => 'Payment ' . $payment['reference_number'],
            'payment' => $payment,
            'receipts' => (new PaymentReceiptModel())->forPayment($id),
            'events' => $events,
            'items' => (new OrderModel())->items((int) $payment['order_id']),
            'canVerify' => $this->canVerify(),
            'isAdmin' => session()->get('role') === 'admin',
        ]);
    }

    public function receipt(int $id, int $receiptId)
    {
        $receipt = (new PaymentReceiptModel())->where('id', $receiptId)->where('payment_id', $id)->first();
        $payment = $receipt ? (new PaymentModel())->find($id) : null;
        if (! $receipt || ! $payment) {
            throw PageNotFoundException::forPageNotFound('Receipt not found.');
        }

        return BankTransfer::serve($this->response, $receipt, 'receipt-' . $payment['reference_number'] . '-' . $receiptId, $this->request->getGet('download') === '1');
    }

    public function review(int $id)
    {
        return $this->run($id, 'PAYMENT_REVIEW', fn (BankTransfer $bt) => $bt->startReview($id));
    }

    public function approve(int $id)
    {
        if (! $this->canVerify()) {
            return $this->denied($id, 'approve');
        }
        $reference = trim((string) $this->request->getPost('verification_reference'));
        $note = trim((string) $this->request->getPost('note'));
        if ($this->request->getPost('confirm_received') !== '1') {
            return $this->back($id, 'Confirm that you found the full amount in the bank account before approving.');
        }
        if ($reference === '' || mb_strlen($reference) > 120) {
            return $this->back($id, 'Enter the bank statement or transaction reference you checked (up to 120 characters).');
        }
        if (mb_strlen($note) > 500) {
            return $this->back($id, 'The note can be at most 500 characters.');
        }

        return $this->run($id, 'PAYMENT_VERIFIED', function (BankTransfer $bt) use ($id, $reference, $note) {
            [$payment, $message] = $bt->approve($id, $reference, $note !== '' ? $note : null);

            return [$payment, $message . ' ' . $this->sendPaymentConfirmation((int) $payment['order_id'])];
        }, 'ref ' . $reference);
    }

    public function reject(int $id)
    {
        if (! $this->canVerify()) {
            return $this->denied($id, 'reject');
        }
        $reason = (string) $this->request->getPost('reason');
        $detail = trim((string) $this->request->getPost('reason_detail'));
        $note = trim((string) $this->request->getPost('note'));
        if (! in_array($reason, PaymentModel::REJECTION_REASONS, true)) {
            return $this->back($id, 'Choose a reason for rejecting the payment.');
        }
        if (($reason === 'Other' && $detail === '') || mb_strlen($detail) > 300 || mb_strlen($note) > 500) {
            return $this->back($id, 'Describe the reason for the customer (up to 300 characters).');
        }
        $text = $reason === 'Other' ? $detail : $reason . ($detail !== '' ? ' (' . $detail . ')' : '');

        return $this->run($id, 'PAYMENT_REJECTED', fn (BankTransfer $bt) => $bt->reject($id, $text, $note !== '' ? $note : null), $text);
    }

    /** Admin only (route filter). */
    public function refund(int $id)
    {
        $reference = trim((string) $this->request->getPost('refund_reference'));
        $note = trim((string) $this->request->getPost('note'));
        if ($reference === '' || mb_strlen($reference) > 120 || mb_strlen($note) > 500) {
            return $this->back($id, 'Enter the refund transfer reference (up to 120 characters).');
        }

        return $this->run($id, 'PAYMENT_REFUNDED', fn (BankTransfer $bt) => $bt->refund($id, $reference, $note !== '' ? $note : null), 'ref ' . $reference);
    }

    public function note(int $id)
    {
        $note = trim((string) $this->request->getPost('note'));
        if ($note === '' || mb_strlen($note) > 500) {
            return $this->back($id, 'Write a note of up to 500 characters.');
        }
        try {
            (new BankTransfer())->addNote($id, $note);
        } catch (DomainException $e) {
            return $this->back($id, $e->getMessage());
        }

        return redirect()->to('/payments/' . $id)->with('success', 'Verification note added.');
    }

    private function canVerify(): bool
    {
        $role = (string) session()->get('role');

        return $role === 'admin' || ($role === 'staff' && config('Store')->staffCanVerifyPayments);
    }

    private function run(int $id, string $auditAction, callable $action, string $detail = '')
    {
        try {
            [$payment, $message] = $action(new BankTransfer());
        } catch (DomainException $e) {
            return $this->back($id, $e->getMessage());
        } catch (\Throwable $e) {
            log_message('error', 'Payment {id} update failed: {message}', ['id' => $id, 'message' => $e->getMessage()]);

            return $this->back($id, 'The payment could not be updated. Nothing was changed; please try again.');
        }
        write_audit($auditAction, 'Payment', $id, $message . ($detail !== '' ? ' (' . $detail . ')' : ''));

        return redirect()->to('/payments/' . $id)->with('success', $message);
    }

    /** Emails the customer that the payment was verified (once per invoice); never fails the approval. */
    private function sendPaymentConfirmation(int $orderId): string
    {
        try {
            $invoice = (new \App\Models\InvoiceModel())->forOrder($orderId);
            $email = $invoice ? (new \App\Libraries\InvoiceMailer())->sendAutomatic((int) $invoice['id'], \App\Libraries\InvoiceMailer::TYPE_PAYMENT) : null;
        } catch (\Throwable $e) {
            log_message('error', 'Payment confirmation email for order {order} not sent: {message}', ['order' => $orderId, 'message' => $e->getMessage()]);
            $email = null;
        }

        return match ($email['status'] ?? null) {
            'Sent' => 'Payment confirmation emailed to ' . $email['recipient_email'] . '.',
            'Failed' => 'The payment confirmation email could not be sent (see Invoice Emails to retry).',
            default => 'No payment confirmation email was sent.',
        };
    }

    private function denied(int $id, string $what)
    {
        write_audit('PAYMENT_DENIED', 'Payment', $id, 'Blocked attempt to ' . $what . ' a payment without permission.');

        return service('response')->setStatusCode(403)->setBody(view('auth/access_denied', ['title' => 'Access denied']));
    }

    private function back(int $id, string $error)
    {
        return redirect()->to('/payments/' . $id)->with('error', $error);
    }
}
