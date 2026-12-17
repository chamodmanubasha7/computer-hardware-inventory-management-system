<?php

namespace App\Controllers;

use App\Models\OrderModel;
use App\Models\PaymentModel;
use CodeIgniter\Exceptions\PageNotFoundException;

/**
 * Order management for Admin and Staff. Staff move confirmed orders through fulfilment; confirming,
 * cancelling and every payment change are for Admin only (enforced here and by the routes).
 */
class OrderManagementController extends BaseController
{
    /** The model behind the last filtered query, for its pager. */
    private ?OrderModel $lastModel = null;

    public function index()
    {
        $filters = $this->filters();

        return view('orders/index', [
            'title' => 'Orders',
            'orders' => $this->filteredQuery($filters)->orderBy('orders.id', 'DESC')->paginate(20),
            'pager' => $this->lastModel->pager,
            'filters' => $filters,
            'counts' => array_column(db_connect()->table('orders')->select('order_status, COUNT(*) AS total')->groupBy('order_status')->get()->getResultArray(), 'total', 'order_status'),
        ]);
    }

    public function show(int $id)
    {
        $model = new OrderModel();
        $order = $model->find($id);
        if (! $order) {
            throw PageNotFoundException::forPageNotFound('Order not found.');
        }
        $role = (string) session()->get('role');

        return view('orders/show', [
            'title' => 'Order ' . $order['order_number'],
            'order' => $order,
            'items' => $model->items($id),
            'events' => $model->events($id),
            'nextStatuses' => $this->nextStatuses($order),
            'canManagePayment' => $role === 'admin',
            'bankPayment' => (new PaymentModel())->forOrder($id),
            'invoice' => (new \App\Models\InvoiceModel())->forOrder($id),
            'acceptances' => (new \App\Libraries\LegalDocuments())->acceptancesForOrder((int) $order['id']),
        ]);
    }

    public function updateStatus(int $id)
    {
        $model = new OrderModel();
        $order = $model->find($id);
        if (! $order) {
            throw PageNotFoundException::forPageNotFound('Order not found.');
        }
        $status = (string) $this->request->getPost('order_status');
        $note = trim((string) $this->request->getPost('note'));
        $allowed = $this->nextStatuses($order);
        if ($status === 'Confirmed' && ! in_array('Confirmed', $allowed, true) && in_array('Confirmed', OrderModel::allowedNextStatuses((string) session()->get('role'), $order['order_status']), true)) {
            return redirect()->to('/orders/' . $id)->with('error', 'This bank transfer order can be confirmed only after its payment is verified. It is confirmed automatically when you approve the payment.');
        }
        if (! in_array($status, $allowed, true)) {
            write_audit('ORDER_UPDATE_FAILED', 'Order', $id, 'Rejected status change of ' . $order['order_number'] . ' from ' . $order['order_status'] . ' to ' . $status . '.');
            return redirect()->to('/orders/' . $id)->with('error', 'You cannot change this order from ' . $order['order_status'] . ' to ' . ($status !== '' ? $status : 'that status') . '.');
        }
        if (mb_strlen($note) > 500) {
            return redirect()->to('/orders/' . $id)->with('error', 'The note can be at most 500 characters.');
        }

        $db = db_connect();
        $db->transStart();
        $model->applyStatus($order, $status, $note !== '' ? $note : null);
        $db->transComplete();
        if (! $db->transStatus()) {
            return redirect()->to('/orders/' . $id)->with('error', 'The order could not be updated. Please try again.');
        }
        write_audit('ORDER_STATUS', 'Order', $id, 'Order ' . $order['order_number'] . ' changed from ' . $order['order_status'] . ' to ' . $status . '.');

        return redirect()->to('/orders/' . $id)->with('success', 'Order ' . $order['order_number'] . ' is now ' . $status . '.');
    }

    /** Admin only (route filter): record a verified payment outcome. */
    public function updatePayment(int $id)
    {
        $model = new OrderModel();
        $order = $model->find($id);
        if (! $order) {
            throw PageNotFoundException::forPageNotFound('Order not found.');
        }
        // Bank transfers go through receipt verification, which records who verified them.
        if ($order['payment_method'] === 'bank_transfer' && ($payment = (new PaymentModel())->forOrder($id))) {
            return redirect()->to('/payments/' . $payment['id'])->with('error', 'Bank transfer payments are approved, rejected and refunded here, in Bank Transfer Verification.');
        }
        $status = (string) $this->request->getPost('payment_status');
        $reference = trim((string) $this->request->getPost('payment_reference'));
        $note = trim((string) $this->request->getPost('note'));

        if (! in_array($status, OrderModel::PAYMENT_STATUSES, true) || $status === $order['payment_status']) {
            return redirect()->to('/orders/' . $id)->with('error', 'Choose a different, valid payment status.');
        }
        // Paid and Refunded must be backed by evidence: a receipt, bank or transaction reference.
        if (in_array($status, ['Paid', 'Refunded'], true) && $reference === '') {
            return redirect()->to('/orders/' . $id)->with('error', 'Enter the receipt, bank or transaction reference that verifies this payment.');
        }
        if (mb_strlen($reference) > 120 || mb_strlen($note) > 500) {
            return redirect()->to('/orders/' . $id)->with('error', 'The reference or note is too long.');
        }

        $db = db_connect();
        $db->transStart();
        $model->update($id, ['payment_status' => $status, 'payment_reference' => $reference !== '' ? $reference : $order['payment_reference']]);
        $model->addEvent($id, 'payment', $status, trim(($reference !== '' ? 'Reference: ' . $reference . '. ' : '') . $note) ?: null);
        $db->transComplete();
        write_audit('ORDER_PAYMENT', 'Order', $id, 'Payment for ' . $order['order_number'] . ' changed from ' . $order['payment_status'] . ' to ' . $status . ($reference !== '' ? ' (ref ' . $reference . ')' : '') . '.');

        return redirect()->to('/orders/' . $id)->with('success', 'Payment for ' . $order['order_number'] . ' is now ' . $status . '.');
    }

    /** Admin only (route filter): the filtered order list as CSV. */
    public function export()
    {
        $orders = $this->filteredQuery($this->filters())->orderBy('orders.id', 'DESC')->findAll();
        $csv = fopen('php://temp', 'r+');
        fputcsv($csv, ['Order number', 'Date', 'Customer', 'Email', 'Phone', 'City', 'Items', 'Subtotal', 'Delivery fee', 'Total', 'Currency', 'Payment method', 'Payment status', 'Order status']);
        foreach ($orders as $order) {
            fputcsv($csv, [
                $order['order_number'], $order['created_at'], $order['customer_name'], $order['customer_email'],
                $order['customer_phone'], $order['delivery_city'], $order['item_count'], $order['subtotal'],
                $order['delivery_fee'], $order['total_amount'], $order['currency'],
                OrderModel::PAYMENT_METHODS[$order['payment_method']] ?? $order['payment_method'],
                $order['payment_status'], $order['order_status'],
            ]);
        }
        rewind($csv);
        $content = stream_get_contents($csv);
        fclose($csv);
        write_audit('EXPORT', 'Order', null, 'Exported ' . count($orders) . ' orders to CSV.');

        return $this->response->setHeader('Content-Type', 'text/csv')
            ->setHeader('Content-Disposition', 'attachment; filename="orders-' . date('Y-m-d') . '.csv"')
            ->setBody($content);
    }

    /**
     * Statuses the current user may move this order to. A bank transfer order stays Pending until its
     * payment is verified (approving the payment confirms it).
     */
    private function nextStatuses(array $order): array
    {
        $next = OrderModel::allowedNextStatuses((string) session()->get('role'), $order['order_status']);
        if ($order['payment_method'] === 'bank_transfer' && in_array('Confirmed', $next, true)) {
            $payment = (new PaymentModel())->forOrder((int) $order['id']);
            if ($payment && $payment['status'] !== PaymentModel::VERIFIED) {
                $next = array_values(array_diff($next, ['Confirmed']));
            }
        }

        return $next;
    }

    private function filters(): array
    {
        $get = fn (string $key) => trim((string) $this->request->getGet($key));
        $date = static fn (string $value) => preg_match('/^\d{4}-\d{2}-\d{2}$/', $value) ? $value : '';

        return [
            'q' => $get('q'),
            'status' => in_array($get('status'), OrderModel::ORDER_STATUSES, true) ? $get('status') : '',
            'payment' => in_array($get('payment'), OrderModel::PAYMENT_STATUSES, true) ? $get('payment') : '',
            'from' => $date($get('from')),
            'to' => $date($get('to')),
        ];
    }

    private function filteredQuery(array $filters): OrderModel
    {
        $model = $this->lastModel = new OrderModel();
        $model->select('orders.*, (SELECT COUNT(*) FROM order_items oi WHERE oi.order_id = orders.id) AS item_count', false);
        if ($filters['q'] !== '') {
            $model->groupStart()
                ->like('orders.order_number', $filters['q'])
                ->orLike('orders.customer_name', $filters['q'])
                ->orLike('orders.customer_email', $filters['q'])
                ->orLike('orders.customer_phone', $filters['q'])
                ->groupEnd();
        }
        if ($filters['status'] !== '') {
            $model->where('orders.order_status', $filters['status']);
        }
        if ($filters['payment'] !== '') {
            $model->where('orders.payment_status', $filters['payment']);
        }
        if ($filters['from'] !== '') {
            $model->where('orders.created_at >=', $filters['from'] . ' 00:00:00');
        }
        if ($filters['to'] !== '') {
            $model->where('orders.created_at <=', $filters['to'] . ' 23:59:59');
        }

        return $model;
    }
}
