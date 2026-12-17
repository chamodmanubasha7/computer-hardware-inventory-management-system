<?php

namespace App\Controllers;

use App\Libraries\InvoiceMailer;
use App\Models\InvoiceEmailModel;
use App\Models\InvoiceModel;
use CodeIgniter\Exceptions\PageNotFoundException;
use DomainException;

/**
 * Invoice Email History (Admin only, by route filter): see every invoice email and its delivery
 * status, retry failed ones, resend an invoice to the customer's registered address, and send a
 * test email to check the SMTP settings.
 */
class InvoiceEmailController extends BaseController
{
    public function index()
    {
        $status = (string) $this->request->getGet('status');
        $filters = [
            'q' => trim((string) $this->request->getGet('q')),
            'status' => in_array($status, InvoiceEmailModel::STATUSES, true) ? $status : '',
        ];
        $model = new InvoiceEmailModel();
        $model->select('invoice_emails.*, i.invoice_number, i.order_number, i.customer_name')
            ->join('invoices i', 'i.id = invoice_emails.invoice_id');
        if ($filters['q'] !== '') {
            $model->groupStart()->like('i.invoice_number', $filters['q'])->orLike('i.order_number', $filters['q'])
                ->orLike('i.customer_name', $filters['q'])->orLike('invoice_emails.recipient_email', $filters['q'])->groupEnd();
        }
        if ($filters['status'] !== '') {
            $model->where('invoice_emails.status', $filters['status']);
        }
        $counts = array_column(db_connect()->table('invoice_emails')->select('status, COUNT(*) AS total')->groupBy('status')->get()->getResultArray(), 'total', 'status');

        return view('invoice-emails/index', [
            'title' => 'Invoice emails',
            'emails' => $model->orderBy('invoice_emails.id', 'DESC')->paginate(25),
            'pager' => $model->pager,
            'filters' => $filters,
            'counts' => array_map('intval', $counts),
            'configured' => config('Email')->isConfigured(),
        ]);
    }

    public function show(int $id)
    {
        $email = (new InvoiceEmailModel())
            ->select('invoice_emails.*, i.invoice_number, i.order_number, i.customer_name, i.order_id, u.name AS requested_by_name')
            ->join('invoices i', 'i.id = invoice_emails.invoice_id')
            ->join('users u', 'u.id = invoice_emails.requested_by', 'left')
            ->where('invoice_emails.id', $id)->first();
        if (! $email) {
            throw PageNotFoundException::forPageNotFound('Email not found.');
        }

        return view('invoice-emails/show', ['title' => 'Invoice email', 'email' => $email]);
    }

    public function retry(int $id)
    {
        try {
            $email = (new InvoiceMailer())->retry($id);
        } catch (DomainException $e) {
            return redirect()->back()->with('error', $e->getMessage());
        }
        write_audit('INVOICE_EMAIL_RETRY', 'InvoiceEmail', $id, 'Retried invoice email to ' . $email['recipient_email'] . ': ' . $email['status'] . '.');

        return redirect()->to('/invoice-emails/' . $id)->with(...$this->outcome($email));
    }

    /** Sends the invoice again to the customer's registered email address. */
    public function resend(string $number)
    {
        $invoice = (new InvoiceModel())->where('invoice_number', $number)->first();
        if (! $invoice) {
            throw PageNotFoundException::forPageNotFound('Invoice not found.');
        }
        try {
            $email = (new InvoiceMailer())->resend((int) $invoice['id'], 'admin_resend', (int) session()->get('user_id'));
        } catch (DomainException $e) {
            return redirect()->back()->with('error', $e->getMessage());
        }
        write_audit('INVOICE_EMAIL_RESEND', 'Invoice', (int) $invoice['id'], 'Invoice ' . $number . ' resent to ' . $email['recipient_email'] . ': ' . $email['status'] . '.');

        return redirect()->to('/invoice-emails/' . $email['id'])->with(...$this->outcome($email));
    }

    /** Sends a test message to the signed-in Admin's own address. */
    public function test()
    {
        $to = (string) db_connect()->table('users')->select('email')->where('id', (int) session()->get('user_id'))->get()->getRow('email');
        [$ok, $error] = (new InvoiceMailer())->sendTest($to);

        return redirect()->to('/invoice-emails')->with($ok ? 'success' : 'error', $ok
            ? 'Test email sent to ' . $to . '. The SMTP settings work.'
            : 'The test email could not be sent: ' . $error);
    }

    private function outcome(array $email): array
    {
        return $email['status'] === InvoiceEmailModel::SENT
            ? ['success', 'Invoice email sent to ' . $email['recipient_email'] . '.']
            : ['error', 'The email could not be sent: ' . $email['error_message']];
    }
}
