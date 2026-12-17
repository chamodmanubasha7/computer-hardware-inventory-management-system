<?php

namespace App\Controllers;

use App\Libraries\Invoices;
use App\Models\InvoiceModel;
use CodeIgniter\Exceptions\PageNotFoundException;

/**
 * Invoices. Admin and Staff see every invoice (Invoice Management); a User sees only invoices of
 * their own orders. Checked here on the server for every page, PDF and print view: an invoice
 * that is not the user's answers "not found", the same as one that does not exist.
 */
class InvoiceController extends BaseController
{
    /** Invoice Management (route filter: Admin and Staff). */
    public function index()
    {
        $status = (string) $this->request->getGet('payment_status');
        $invoiceStatus = (string) $this->request->getGet('status');
        $date = static fn (string $key): string => preg_match('/^\d{4}-\d{2}-\d{2}$/', (string) service('request')->getGet($key)) ? (string) service('request')->getGet($key) : '';
        $filters = [
            'q' => trim((string) $this->request->getGet('q')),
            'payment_status' => in_array($status, InvoiceModel::PAYMENT_STATUSES, true) || in_array($status, ['unpaid', 'paid'], true) ? $status : '',
            'status' => in_array($invoiceStatus, InvoiceModel::STATUSES, true) || $invoiceStatus === 'closed' ? $invoiceStatus : '',
            'from' => $date('from'),
            'to' => $date('to'),
        ];

        $model = new InvoiceModel();
        if ($filters['q'] !== '') {
            $model->groupStart()
                ->like('invoice_number', $filters['q'])->orLike('order_number', $filters['q'])
                ->orLike('customer_name', $filters['q'])->orLike('customer_email', $filters['q'])
                ->groupEnd();
        }
        if ($filters['payment_status'] === 'unpaid') {
            $model->where('status', InvoiceModel::ISSUED)->whereNotIn('payment_status', [InvoiceModel::PAID, 'Payment Verified']);
        } elseif ($filters['payment_status'] === 'paid') {
            $model->where('status', InvoiceModel::ISSUED)->whereIn('payment_status', [InvoiceModel::PAID, 'Payment Verified']);
        } elseif ($filters['payment_status'] !== '') {
            $model->where('payment_status', $filters['payment_status']);
        }
        if ($filters['status'] === 'closed') {
            $model->where('status !=', InvoiceModel::ISSUED);
        } elseif ($filters['status'] !== '') {
            $model->where('status', $filters['status']);
        }
        if ($filters['from'] !== '') {
            $model->where('invoice_date >=', $filters['from'] . ' 00:00:00');
        }
        if ($filters['to'] !== '') {
            $model->where('invoice_date <=', $filters['to'] . ' 23:59:59');
        }
        $model->orderBy('id', 'DESC');

        $db = db_connect();
        $summary = $db->query("SELECT COUNT(*) AS total,
                SUM(status = 'Issued' AND payment_status NOT IN ('Paid', 'Payment Verified')) AS unpaid,
                SUM(status = 'Issued' AND payment_status IN ('Paid', 'Payment Verified')) AS paid,
                SUM(status <> 'Issued') AS closed
            FROM invoices")->getRowArray();

        return view('invoices/index', [
            'title' => 'Invoices',
            'invoices' => $model->paginate(20),
            'pager' => $model->pager,
            'filters' => $filters,
            'summary' => array_map('intval', $summary),
        ]);
    }

    public function show(string $number)
    {
        $invoice = $this->allowedInvoice($number);
        $data = (new Invoices())->documentData($invoice, 'web');

        return view('invoices/show', $data + [
            'title' => 'Invoice ' . $invoice['invoice_number'],
            'orderUrl' => session()->get('role') === 'user'
                ? site_url('user/orders/' . $invoice['order_number'])
                : site_url('orders/' . $invoice['order_id']),
            'backUrl' => session()->get('role') === 'user' ? site_url('user/orders') : site_url('invoices'),
            'invoiceEmail' => (new \App\Libraries\InvoiceMailer())->latestFor([(int) $invoice['id']])[(int) $invoice['id']] ?? null,
        ]);
    }

    /** A4 PDF: downloaded, or shown in the browser with ?inline=1. */
    public function pdf(string $number)
    {
        $invoice = $this->allowedInvoice($number);
        try {
            $pdf = (new Invoices())->pdf($invoice);
        } catch (\Throwable $e) {
            log_message('error', 'PDF for invoice {invoice} failed: {message}', ['invoice' => $invoice['invoice_number'], 'message' => $e->getMessage()]);

            return redirect()->to('/invoices/' . $invoice['invoice_number'])->with('error', 'The PDF could not be created just now. Please try again, or use Print invoice.');
        }
        $inline = $this->request->getGet('inline') === '1';

        return $this->response
            ->setHeader('Content-Type', 'application/pdf')
            ->setHeader('Content-Disposition', ($inline ? 'inline' : 'attachment') . '; filename="Invoice-' . $invoice['invoice_number'] . '.pdf"')
            ->setHeader('X-Content-Type-Options', 'nosniff')
            ->setHeader('Cache-Control', 'private, no-store, max-age=0')
            ->setBody($pdf);
    }

    /** The invoice alone on the page, ready for the browser's print dialog. */
    public function printView(string $number)
    {
        $invoice = $this->allowedInvoice($number);

        return $this->response
            ->setHeader('Cache-Control', 'private, no-store, max-age=0')
            ->setBody(view('invoices/document', (new Invoices())->documentData($invoice, 'print')));
    }

    /** The invoice if the signed-in person may see it; its statuses refreshed from the order first. */
    private function allowedInvoice(string $number): array
    {
        $model = new InvoiceModel();
        $invoice = $model->where('invoice_number', $number)->first();
        $role = (string) session()->get('role');
        $allowed = $invoice && (in_array($role, ['admin', 'staff'], true)
            || ($role === 'user' && (int) $invoice['user_id'] === (int) session()->get('user_id')));
        if (! $allowed) {
            throw PageNotFoundException::forPageNotFound('Invoice not found.');
        }
        // Never show a payment state the order and payment records do not back up.
        (new Invoices())->sync((int) $invoice['order_id']);

        return $model->find((int) $invoice['id']);
    }
}
