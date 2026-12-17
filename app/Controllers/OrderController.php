<?php

namespace App\Controllers;

use App\Libraries\BankTransfer;
use App\Libraries\InvoiceMailer;
use App\Libraries\Invoices;
use App\Models\BankAccountModel;
use App\Models\InvoiceModel;
use App\Models\OrderModel;
use App\Models\PaymentModel;
use App\Models\PaymentReceiptModel;
use CodeIgniter\Exceptions\PageNotFoundException;
use DomainException;

/**
 * "My orders" for regular Users. Every query is limited to the signed-in customer's own orders,
 * including bank-transfer payments and their receipts.
 */
class OrderController extends BaseController
{
    public function index()
    {
        $orders = (new OrderModel())
            ->where('user_id', (int) session()->get('user_id'))
            ->orderBy('id', 'DESC')
            ->findAll();

        $items = [];
        $payments = [];
        $invoices = [];
        if ($orders !== []) {
            $ids = array_column($orders, 'id');
            $rows = db_connect()->table('order_items')->whereIn('order_id', $ids)->orderBy('id')->get()->getResultArray();
            foreach ($rows as $row) {
                $items[$row['order_id']][] = $row;
            }
            $paymentRows = db_connect()->table('payments p')
                ->select("p.order_id, p.status, p.rejection_reason,
                    (SELECT MAX(r.created_at) FROM payment_receipts r WHERE r.payment_id = p.id) AS last_receipt_at,
                    (SELECT r.id FROM payment_receipts r WHERE r.payment_id = p.id AND r.status IN ('Current', 'Accepted') ORDER BY r.id DESC LIMIT 1) AS receipt_id,
                    (SELECT r.original_name FROM payment_receipts r WHERE r.payment_id = p.id AND r.status IN ('Current', 'Accepted') ORDER BY r.id DESC LIMIT 1) AS receipt_name", false)
                ->whereIn('p.order_id', $ids)->get()->getResultArray();
            $payments = array_column($paymentRows, null, 'order_id');
            $invoices = array_column((new InvoiceModel())->select('id, order_id, invoice_number, payment_status, status')
                ->where('user_id', (int) session()->get('user_id'))->whereIn('order_id', $ids)->findAll(), null, 'order_id');
        }

        $invoiceIds = array_column($invoices, 'id');

        return view('user/orders/index', [
            'title' => 'My orders', 'orders' => $orders, 'items' => $items, 'payments' => $payments, 'invoices' => $invoices,
            'invoiceEmails' => (new InvoiceMailer())->latestFor($invoiceIds),
            'accountEmail' => (string) db_connect()->table('users')->select('email')->where('id', (int) session()->get('user_id'))->get()->getRow('email'),
        ]);
    }

    public function show(string $orderNumber)
    {
        $model = new OrderModel();
        $order = $this->ownOrder($orderNumber);
        $payment = (new PaymentModel())->forOrder((int) $order['id']);

        return view('user/orders/show', [
            'title' => 'Order ' . $order['order_number'],
            'order' => $order,
            'items' => $model->items((int) $order['id']),
            // Internal verification notes are for the store only.
            'events' => array_values(array_filter($model->events((int) $order['id']), static fn ($e) => $e['type'] !== BankTransfer::NOTE_EVENT)),
            'justPlaced' => (bool) session()->getFlashdata('order_placed'),
            'payment' => $payment,
            'receipts' => $payment ? (new PaymentReceiptModel())->forPayment((int) $payment['id']) : [],
            'bankAccounts' => $payment ? (new BankAccountModel())->active() : [],
            'invoice' => $invoice = $this->invoiceFor($order),
            'acceptances' => (new \App\Libraries\LegalDocuments())->acceptancesForOrder((int) $order['id']),
            'invoiceEmail' => $invoice ? ((new InvoiceMailer())->latestFor([(int) $invoice['id']])[(int) $invoice['id']] ?? null) : null,
        ]);
    }

    /** Emails the customer's own invoice again, to their registered address only (rate limited). */
    public function requestInvoiceEmail(string $orderNumber)
    {
        $order = $this->ownOrder($orderNumber);
        $invoice = (new InvoiceModel())->forOrder((int) $order['id']);
        $back = redirect()->to('/user/orders/' . $order['order_number'] . '#invoice');
        if (! $invoice) {
            return $back->with('error', 'This order has no invoice yet.');
        }
        try {
            $email = (new InvoiceMailer())->resend((int) $invoice['id'], 'customer_request', (int) session()->get('user_id'));
        } catch (DomainException $e) {
            return $back->with('error', $e->getMessage());
        }

        return $email['status'] === 'Sent'
            ? $back->with('success', 'Invoice ' . $invoice['invoice_number'] . ' was emailed to ' . $email['recipient_email'] . '.')
            : $back->with('error', 'The invoice email could not be sent just now. Please try again later, or download the invoice from this page.');
    }

    /** The order's invoice; issued now if an order somehow has none yet. */
    private function invoiceFor(array $order): ?array
    {
        $existing = (new InvoiceModel())->forOrder((int) $order['id']);
        if ($existing) {
            return $existing;
        }
        $db = db_connect();
        $db->transBegin();
        try {
            $invoice = (new Invoices($db))->createForOrder((int) $order['id']);
            $db->transCommit();

            return $invoice;
        } catch (\Throwable $e) {
            $db->transRollback();
            log_message('error', 'Invoice for order {order} unavailable: {message}', ['order' => $order['order_number'], 'message' => $e->getMessage()]);

            return (new InvoiceModel())->forOrder((int) $order['id']);
        }
    }

    public function uploadReceipt(string $orderNumber)
    {
        $order = $this->ownOrder($orderNumber);
        $back = redirect()->to('/user/orders/' . $order['order_number'] . '#bank-transfer');

        $file = $this->request->getFile('receipt');
        if ($file === null || $file->getError() === UPLOAD_ERR_NO_FILE) {
            return $back->with('error', 'Choose your bank deposit slip or transfer receipt to upload.');
        }
        if (in_array($file->getError(), [UPLOAD_ERR_INI_SIZE, UPLOAD_ERR_FORM_SIZE], true)) {
            return $back->with('error', 'The receipt must be ' . PaymentReceiptModel::MAX_SIZE_KB / 1024 . ' MB or smaller.');
        }

        $reference = trim((string) $this->request->getPost('transaction_reference'));
        if (mb_strlen($reference) > 120 || ($reference !== '' && ! preg_match('/^[\w\-\/ .#]+$/u', $reference))) {
            return $back->with('error', 'The transaction reference can contain letters, numbers, spaces and - / . # (up to 120 characters).');
        }
        $accountId = null;
        $chosen = (string) $this->request->getPost('bank_account_id');
        $active = array_column((new BankAccountModel())->active(), null, 'id');
        if ($chosen !== '') {
            if (! ctype_digit($chosen) || ! isset($active[(int) $chosen])) {
                return $back->with('error', 'Choose the store bank account you paid into.');
            }
            $accountId = (int) $chosen;
        } elseif (count($active) === 1) {
            $accountId = (int) array_key_first($active);
        } elseif (count($active) > 1) {
            return $back->with('error', 'Choose the store bank account you paid into.');
        }

        try {
            $replaced = (new BankTransfer())->uploadReceipt($order, $file, $accountId, $reference !== '' ? $reference : null);
        } catch (DomainException $e) {
            return $back->with('error', $e->getMessage());
        } catch (\Throwable $e) {
            log_message('error', 'Receipt upload failed for order {order}: {message}', ['order' => $order['order_number'], 'message' => $e->getMessage()]);

            return $back->with('error', 'Your receipt could not be saved. Please try again.');
        }

        return $back->with('success', ($replaced ? 'Replacement receipt uploaded successfully.' : 'Receipt uploaded successfully.') . ' Your payment is now waiting for verification by the store.');
    }

    /** The customer's own receipt file. */
    public function receipt(string $orderNumber, int $receiptId)
    {
        $order = $this->ownOrder($orderNumber);
        $payment = (new PaymentModel())->forOrder((int) $order['id']);
        $receipt = $payment ? (new PaymentReceiptModel())->where('id', $receiptId)->where('payment_id', (int) $payment['id'])->first() : null;
        if (! $receipt) {
            throw PageNotFoundException::forPageNotFound('Receipt not found.');
        }

        return BankTransfer::serve($this->response, $receipt, 'receipt-' . $order['order_number'] . '-' . $receiptId, $this->request->getGet('download') === '1');
    }

    public function cancel(string $orderNumber)
    {
        $model = new OrderModel();
        $order = $this->ownOrder($orderNumber);
        // Customers may cancel only before the store has confirmed the order.
        if ($order['order_status'] !== 'Pending') {
            return redirect()->to('/user/orders/' . $order['order_number'])->with('error', 'This order is already ' . strtolower($order['order_status']) . ' and can no longer be cancelled online. Please contact the store.');
        }
        // Once money may have been sent, a refund has to be arranged with the store.
        $payment = (new PaymentModel())->forOrder((int) $order['id']);
        if ($payment && in_array($payment['status'], [PaymentModel::UPLOADED, PaymentModel::REVIEW, PaymentModel::VERIFIED], true)) {
            return redirect()->to('/user/orders/' . $order['order_number'])->with('error', 'You have already sent a payment receipt for this order, so it cannot be cancelled online. Please contact the store to cancel and arrange a refund.');
        }

        $db = db_connect();
        $db->transStart();
        $model->applyStatus($order, 'Cancelled', 'Cancelled by the customer.');
        $db->transComplete();
        if (! $db->transStatus()) {
            return redirect()->to('/user/orders/' . $order['order_number'])->with('error', 'The order could not be cancelled. Please try again.');
        }
        write_audit('ORDER_CANCELLED', 'Order', (int) $order['id'], 'Customer cancelled order ' . $order['order_number'] . '.');

        return redirect()->to('/user/orders/' . $order['order_number'])->with('success', 'Order ' . $order['order_number'] . ' has been cancelled.');
    }

    private function ownOrder(string $orderNumber): array
    {
        $order = (new OrderModel())
            ->where('order_number', $orderNumber)
            ->where('user_id', (int) session()->get('user_id'))
            ->first();
        if (! $order) {
            // Same answer whether the order does not exist or belongs to someone else.
            throw PageNotFoundException::forPageNotFound('Order not found.');
        }

        return $order;
    }
}
