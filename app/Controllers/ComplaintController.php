<?php

namespace App\Controllers;

use App\Libraries\Complaints;
use CodeIgniter\Exceptions\PageNotFoundException;
use DomainException;

/**
 * Complaints. Users submit and follow their own (only their own: anything else is 404).
 * Admin and Staff (customer service) view, respond, change status and record resolutions.
 */
class ComplaintController extends BaseController
{
    private Complaints $complaints;

    public function __construct()
    {
        $this->complaints = new Complaints();
    }

    // ----- Customers -----

    public function mine()
    {
        $userId = (int) session()->get('user_id');

        return view('complaints/mine', [
            'title' => 'My complaints',
            'complaints' => db_connect()->table('complaints c')->select('c.*, o.order_number')
                ->join('orders o', 'o.id = c.order_id', 'left')
                ->where('c.user_id', $userId)->orderBy('c.id', 'DESC')->get()->getResultArray(),
        ]);
    }

    public function create()
    {
        return view('complaints/create', [
            'title' => 'Submit a complaint',
            'orders' => $this->ownOrders(),
            'selectedOrder' => (string) ($this->request->getGet('order') ?? ''),
        ]);
    }

    public function store()
    {
        $userId = (int) session()->get('user_id');
        $rules = [
            'category' => ['label' => 'Category', 'rules' => 'required|in_list[' . implode(',', Complaints::CATEGORIES) . ']'],
            'subject' => ['label' => 'Subject', 'rules' => 'required|min_length[3]|max_length[150]'],
            'message' => ['label' => 'Details', 'rules' => 'required|min_length[10]|max_length[5000]'],
            'order_number' => ['label' => 'Order', 'rules' => 'permit_empty|max_length[40]'],
        ];
        if (! $this->validate($rules)) {
            return redirect()->back()->withInput()->with('error', implode(' ', $this->validator->getErrors()));
        }

        // Limits abuse without blocking genuine customers.
        $today = db_connect()->table('complaints')->where('user_id', $userId)->where('created_at >=', date('Y-m-d 00:00:00'))->countAllResults();
        if ($today >= 5) {
            return redirect()->back()->withInput()->with('error', 'You have submitted 5 complaints today. Please add details to an existing complaint, or contact the store directly.');
        }

        // The order must be the customer's own.
        $orderId = null;
        $orderNumber = trim((string) $this->request->getPost('order_number'));
        if ($orderNumber !== '') {
            $order = db_connect()->table('orders')->where('order_number', $orderNumber)->where('user_id', $userId)->get()->getRowArray();
            if (! $order) {
                return redirect()->back()->withInput()->with('error', 'Choose one of your own orders, or leave the order empty.');
            }
            $orderId = (int) $order['id'];
        }

        try {
            $complaint = $this->complaints->create(
                $userId, $orderId, (string) $this->request->getPost('category'),
                trim((string) $this->request->getPost('subject')), trim((string) $this->request->getPost('message')),
                $this->uploaded()
            );
        } catch (DomainException $e) {
            return redirect()->back()->withInput()->with('error', $e->getMessage());
        }
        write_audit('COMPLAINT_SUBMITTED', 'Complaint', (int) $complaint['id'], 'Complaint ' . $complaint['reference'] . ' submitted (' . $complaint['category'] . ').');

        return redirect()->to('user/complaints/' . $complaint['reference'])->with('success', 'Your complaint has been submitted. Reference: ' . $complaint['reference'] . '. You can follow it here.');
    }

    public function showMine(string $reference)
    {
        $complaint = $this->own($reference);

        return view('complaints/show', [
            'title' => 'Complaint ' . $complaint['reference'],
            'complaint' => $complaint,
            'messages' => $this->complaints->messages((int) $complaint['id']),
            'isStore' => false,
        ]);
    }

    public function reply(string $reference)
    {
        $complaint = $this->own($reference);
        if (! $this->validate(['message' => ['label' => 'Message', 'rules' => 'required|min_length[2]|max_length[5000]']])) {
            return redirect()->back()->withInput()->with('error', implode(' ', $this->validator->getErrors()));
        }
        try {
            $this->complaints->customerReply($complaint, (int) session()->get('user_id'), trim((string) $this->request->getPost('message')), $this->uploaded());
        } catch (DomainException $e) {
            return redirect()->back()->withInput()->with('error', $e->getMessage());
        }
        write_audit('COMPLAINT_REPLY', 'Complaint', (int) $complaint['id'], 'Customer replied to complaint ' . $complaint['reference'] . '.');

        return redirect()->to('user/complaints/' . $complaint['reference'])->with('success', 'Your message has been added.');
    }

    // ----- Admin and Staff -----

    public function index()
    {
        $status = (string) $this->request->getGet('status');
        $category = (string) $this->request->getGet('category');
        $q = trim((string) $this->request->getGet('q'));
        $builder = db_connect()->table('complaints c')
            ->select('c.*, u.name AS user_name, o.order_number')
            ->join('users u', 'u.id = c.user_id')
            ->join('orders o', 'o.id = c.order_id', 'left');
        if ($status === 'active') {
            $builder->whereIn('c.status', Complaints::ACTIVE);
        } elseif (in_array($status, Complaints::STATUSES, true)) {
            $builder->where('c.status', $status);
        }
        if (in_array($category, Complaints::CATEGORIES, true)) {
            $builder->where('c.category', $category);
        }
        if ($q !== '') {
            $builder->groupStart()->like('c.reference', $q)->orLike('c.subject', $q)->orLike('u.name', $q)->orLike('o.order_number', $q)->groupEnd();
        }
        $counts = array_column(db_connect()->table('complaints')->select('status, COUNT(*) AS total')->groupBy('status')->get()->getResultArray(), 'total', 'status');

        return view('complaints/index', [
            'title' => 'Complaints',
            'complaints' => $builder->orderBy('c.updated_at', 'DESC')->limit(200)->get()->getResultArray(),
            'counts' => $counts,
            'filters' => ['status' => $status, 'category' => $category, 'q' => $q],
        ]);
    }

    public function manage(string $reference)
    {
        $complaint = $this->complaints->byReference($reference) ?? throw PageNotFoundException::forPageNotFound();

        return view('complaints/show', [
            'title' => 'Complaint ' . $complaint['reference'],
            'complaint' => $complaint,
            'messages' => $this->complaints->messages((int) $complaint['id']),
            'isStore' => true,
        ]);
    }

    public function respond(string $reference)
    {
        $complaint = $this->complaints->byReference($reference) ?? throw PageNotFoundException::forPageNotFound();
        if (! $this->validate([
            'message' => ['label' => 'Response', 'rules' => 'permit_empty|max_length[5000]'],
            'resolution' => ['label' => 'Resolution', 'rules' => 'permit_empty|max_length[2000]'],
            'status' => ['label' => 'Status', 'rules' => 'required|in_list[' . implode(',', Complaints::STATUSES) . ']'],
        ])) {
            return redirect()->back()->withInput()->with('error', implode(' ', $this->validator->getErrors()));
        }
        $status = (string) $this->request->getPost('status');
        try {
            $this->complaints->respond($complaint, (int) session()->get('user_id'), trim((string) $this->request->getPost('message')), $status, trim((string) $this->request->getPost('resolution')));
        } catch (DomainException $e) {
            return redirect()->back()->withInput()->with('error', $e->getMessage());
        }
        write_audit('COMPLAINT_RESPONSE', 'Complaint', (int) $complaint['id'], 'Responded to complaint ' . $complaint['reference'] . ($status !== $complaint['status'] ? ' (status ' . $complaint['status'] . ' → ' . $status . ')' : '') . '.');

        return redirect()->to('complaints/' . $complaint['reference'])->with('success', 'Response saved. The customer sees it on their complaint page.');
    }

    /** An attachment, for the complaint's customer or for Admin/Staff only. */
    public function attachment(int $messageId)
    {
        $file = $this->complaints->attachment($messageId);
        $role = (string) session()->get('role');
        $allowed = $file && (in_array($role, ['admin', 'staff'], true) || ($role === 'user' && (int) $file['owner_id'] === (int) session()->get('user_id')));
        $path = $file ? realpath(WRITEPATH . $file['attachment_path']) : false;
        if (! $allowed || ! $path || ! str_starts_with($path, realpath(WRITEPATH . Complaints::DIR))) {
            throw PageNotFoundException::forPageNotFound();
        }
        $inline = $this->request->getGet('inline') === '1';

        return $this->response
            ->setHeader('Content-Type', $file['attachment_mime'])
            ->setHeader('Content-Disposition', ($inline ? 'inline' : 'attachment') . '; filename="' . str_replace('"', '', $file['attachment_name']) . '"')
            ->setHeader('X-Content-Type-Options', 'nosniff')
            ->setHeader('Cache-Control', 'private, no-store')
            ->setHeader('Content-Security-Policy', "default-src 'none'; img-src 'self'; style-src 'unsafe-inline'")
            ->setBody((string) file_get_contents($path));
    }

    private function own(string $reference): array
    {
        $complaint = $this->complaints->byReference($reference);
        if (! $complaint || (int) $complaint['user_id'] !== (int) session()->get('user_id')) {
            throw PageNotFoundException::forPageNotFound();
        }

        return $complaint;
    }

    private function ownOrders(): array
    {
        return db_connect()->table('orders')->select('order_number, created_at, total_amount, order_status')
            ->where('user_id', (int) session()->get('user_id'))->orderBy('id', 'DESC')->get()->getResultArray();
    }

    private function uploaded(): ?\CodeIgniter\HTTP\Files\UploadedFile
    {
        $file = $this->request->getFile('attachment');

        return $file && $file->getError() !== UPLOAD_ERR_NO_FILE ? $file : null;
    }
}
