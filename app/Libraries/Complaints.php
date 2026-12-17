<?php

namespace App\Libraries;

use CodeIgniter\Database\BaseConnection;
use CodeIgniter\HTTP\Files\UploadedFile;
use DomainException;

/**
 * Customer complaints. Every message, status change and resolution is a row in
 * complaint_messages, so the full history is kept. Attachments are stored privately in
 * writable/complaints and served only to the complaint's customer and to Admin/Staff.
 */
class Complaints
{
    public const CATEGORIES = ['Product Defect', 'Delivery Problem', 'Payment Problem', 'Refund Request', 'Warranty Issue', 'Product Safety', 'Other'];

    public const OPEN = 'Open';
    public const IN_PROGRESS = 'In Progress';
    public const AWAITING_CUSTOMER = 'Awaiting Customer';
    public const RESOLVED = 'Resolved';
    public const CLOSED = 'Closed';
    public const STATUSES = [self::OPEN, self::IN_PROGRESS, self::AWAITING_CUSTOMER, self::RESOLVED, self::CLOSED];
    public const ACTIVE = [self::OPEN, self::IN_PROGRESS, self::AWAITING_CUSTOMER];

    public const DIR = 'complaints';
    public const MAX_SIZE_KB = 5120;
    public const TYPES = ['image/jpeg' => 'jpg', 'image/png' => 'png', 'image/webp' => 'webp', 'application/pdf' => 'pdf'];

    private BaseConnection $db;

    public function __construct(?BaseConnection $db = null)
    {
        $this->db = $db ?? db_connect();
    }

    public static function badgeClass(string $status): string
    {
        return match ($status) {
            self::RESOLVED => 'order-badge--success',
            self::CLOSED => 'order-badge--muted',
            self::IN_PROGRESS => 'order-badge--info',
            self::AWAITING_CUSTOMER => 'order-badge--danger',
            default => 'order-badge--pending',
        };
    }

    public function byReference(string $reference): ?array
    {
        return $this->db->table('complaints c')
            ->select('c.*, u.name AS user_name, u.email AS user_email, o.order_number')
            ->join('users u', 'u.id = c.user_id')
            ->join('orders o', 'o.id = c.order_id', 'left')
            ->where('c.reference', $reference)
            ->get()->getRowArray();
    }

    /** @return list<array> the complaint's history, oldest first */
    public function messages(int $complaintId): array
    {
        return $this->db->table('complaint_messages m')
            ->select('m.*, u.name AS author_name, u.role AS author_role')
            ->join('users u', 'u.id = m.user_id', 'left')
            ->where('m.complaint_id', $complaintId)
            ->orderBy('m.id')
            ->get()->getResultArray();
    }

    public function create(int $userId, ?int $orderId, string $category, string $subject, string $message, ?UploadedFile $file): array
    {
        $stored = $file ? $this->storeFile($file) : null;
        $now = date('Y-m-d H:i:s');
        try {
            $this->db->transStart();
            $this->db->table('complaints')->insert([
                'user_id' => $userId, 'order_id' => $orderId, 'category' => $category, 'subject' => $subject,
                'status' => self::OPEN, 'created_at' => $now, 'updated_at' => $now,
            ]);
            $id = (int) $this->db->insertID();
            $reference = 'CMP-' . date('Y') . '-' . str_pad((string) $id, 6, '0', STR_PAD_LEFT);
            $this->db->table('complaints')->where('id', $id)->update(['reference' => $reference]);
            $this->addMessage($id, $userId, 'customer', $message, $stored, null, self::OPEN);
            $this->db->transComplete();
            if (! $this->db->transStatus()) {
                throw new DomainException('Your complaint could not be saved. Please try again.');
            }
        } catch (\Throwable $e) {
            $this->discard($stored);
            throw $e;
        }

        return $this->byReference($reference);
    }

    /** A customer's reply. A reply to a resolved complaint reopens it. */
    public function customerReply(array $complaint, int $userId, string $message, ?UploadedFile $file): void
    {
        if ($complaint['status'] === self::CLOSED) {
            throw new DomainException('This complaint is closed. Please submit a new complaint if you need further help.');
        }
        $stored = $file ? $this->storeFile($file) : null;
        $to = $complaint['status'] === self::OPEN ? null : self::OPEN;
        try {
            $this->db->transStart();
            $this->addMessage((int) $complaint['id'], $userId, 'customer', $message, $stored, $to ? $complaint['status'] : null, $to);
            $this->touch((int) $complaint['id'], $to ? ['status' => $to, 'resolved_at' => null] : []);
            $this->db->transComplete();
            if (! $this->db->transStatus()) {
                throw new DomainException('Your message could not be saved. Please try again.');
            }
        } catch (\Throwable $e) {
            $this->discard($stored);
            throw $e;
        }
    }

    /** The store's response: an optional message, status change and resolution. */
    public function respond(array $complaint, int $userId, string $message, string $status, string $resolution): void
    {
        if (! in_array($status, self::STATUSES, true)) {
            throw new DomainException('Choose a valid status.');
        }
        if (in_array($status, [self::RESOLVED, self::CLOSED], true) && $resolution === '' && trim((string) $complaint['resolution']) === '') {
            throw new DomainException('Record the resolution before marking the complaint ' . strtolower($status) . '.');
        }
        $changed = $status !== $complaint['status'];
        $resolutionChanged = $resolution !== '' && $resolution !== (string) $complaint['resolution'];
        if ($message === '' && ! $changed && ! $resolutionChanged) {
            throw new DomainException('Nothing to save: write a response, change the status or record the resolution.');
        }

        $this->db->transStart();
        $note = $message;
        if ($resolutionChanged) {
            $note = trim($note . ($note !== '' ? "\n\n" : '') . 'Resolution: ' . $resolution);
        }
        $this->addMessage((int) $complaint['id'], $userId, 'store', $note, null, $changed ? $complaint['status'] : null, $changed ? $status : null);
        $fields = ['status' => $status];
        if ($resolutionChanged) {
            $fields['resolution'] = $resolution;
        }
        if ($status === self::RESOLVED && $changed) {
            $fields['resolved_at'] = date('Y-m-d H:i:s');
        }
        $this->touch((int) $complaint['id'], $fields);
        $this->db->transComplete();
        if (! $this->db->transStatus()) {
            throw new DomainException('The response could not be saved. Please try again.');
        }
    }

    public function attachment(int $messageId): ?array
    {
        return $this->db->table('complaint_messages m')
            ->select('m.*, c.user_id AS owner_id, c.reference')
            ->join('complaints c', 'c.id = m.complaint_id')
            ->where('m.id', $messageId)
            ->where('m.attachment_path IS NOT NULL')
            ->get()->getRowArray();
    }

    private function addMessage(int $complaintId, ?int $userId, string $author, string $message, ?array $file, ?string $from, ?string $to): void
    {
        $this->db->table('complaint_messages')->insert([
            'complaint_id' => $complaintId, 'user_id' => $userId, 'author_type' => $author,
            'message' => $message !== '' ? $message : null,
            'status_from' => $from, 'status_to' => $to,
            'attachment_path' => $file['path'] ?? null, 'attachment_name' => $file['name'] ?? null,
            'attachment_mime' => $file['mime'] ?? null, 'attachment_size' => $file['size'] ?? null,
            'created_at' => date('Y-m-d H:i:s'),
        ]);
    }

    private function touch(int $id, array $fields): void
    {
        $this->db->table('complaints')->where('id', $id)->update($fields + ['updated_at' => date('Y-m-d H:i:s')]);
    }

    /** Checks the file (real type, extension, size, no code) and moves it to private storage. */
    public function storeFile(UploadedFile $file): array
    {
        if (! $file->isValid() || $file->hasMoved()) {
            throw new DomainException('The file could not be uploaded. Please choose it again.');
        }
        if ($file->getSize() > self::MAX_SIZE_KB * 1024) {
            throw new DomainException('Attachments must be 5 MB or smaller.');
        }
        $mime = (string) $file->getMimeType();
        $ext = strtolower((string) $file->getClientExtension());
        $allowedExt = ['image/jpeg' => ['jpg', 'jpeg'], 'image/png' => ['png'], 'image/webp' => ['webp'], 'application/pdf' => ['pdf']];
        if (! isset(self::TYPES[$mime]) || ! in_array($ext, $allowedExt[$mime], true)) {
            throw new DomainException('Attach a JPG, PNG, WebP or PDF file whose name matches its real type.');
        }
        $tmp = $file->getTempName();
        $content = (string) file_get_contents($tmp);
        if (stripos($content, '<?php') !== false || stripos($content, '<script') !== false) {
            throw new DomainException('This file contains code and cannot be accepted.');
        }
        if ($mime === 'application/pdf') {
            if (! str_starts_with($content, '%PDF-') || preg_match('#/(JavaScript|JS|Launch|EmbeddedFile|OpenAction)\b#', $content)) {
                throw new DomainException('This PDF is damaged or contains scripts. Save it as a plain PDF or attach a screenshot.');
            }
        } elseif (@getimagesize($tmp) === false) {
            throw new DomainException('This image could not be read. Attach a clear photo or screenshot.');
        }

        $subdir = self::DIR . '/' . date('Y/m');
        if (! is_dir(WRITEPATH . $subdir) && ! mkdir(WRITEPATH . $subdir, 0750, true) && ! is_dir(WRITEPATH . $subdir)) {
            throw new DomainException('Attachments cannot be stored right now. Please try again later.');
        }
        $name = bin2hex(random_bytes(16)) . '.' . self::TYPES[$mime];
        $original = mb_substr(preg_replace('/[^\w.\- ]+/u', '_', $file->getClientName()) ?: 'attachment', 0, 255);
        $size = (int) $file->getSize();
        $file->move(WRITEPATH . $subdir, $name);
        @chmod(WRITEPATH . $subdir . '/' . $name, 0640);

        return ['path' => $subdir . '/' . $name, 'name' => $original, 'mime' => $mime, 'size' => $size];
    }

    private function discard(?array $stored): void
    {
        if ($stored && is_file(WRITEPATH . $stored['path'])) {
            @unlink(WRITEPATH . $stored['path']);
        }
    }
}
