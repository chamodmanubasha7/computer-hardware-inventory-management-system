<?php

namespace App\Libraries;

use CodeIgniter\Database\BaseConnection;
use DomainException;

/**
 * Versioned legal documents.
 *
 * A document has numbered versions: Draft -> Published -> Superseded. A published version is
 * never edited; a change is a new draft that is published as the next version, so the exact text
 * a customer accepted always stays available. Unpublishing hides a document from the website
 * without touching its versions.
 */
class LegalDocuments
{
    public const DRAFT = 'Draft';
    public const PUBLISHED = 'Published';
    public const SUPERSEDED = 'Superseded';

    /** Text that marks a business decision still to be made; blocks publishing. */
    public const MARKER = '[STORE TO CONFIRM';

    private BaseConnection $db;

    public function __construct(?BaseConnection $db = null)
    {
        $this->db = $db ?? db_connect();
    }

    /** @return list<array> every document with its current version and draft, in footer order */
    public function all(): array
    {
        $docs = $this->db->table('legal_documents')->orderBy('sort_order')->get()->getResultArray();
        foreach ($docs as &$doc) {
            $doc['current'] = $doc['current_version_id'] ? $this->version((int) $doc['current_version_id']) : null;
            $doc['draft'] = $this->draft((int) $doc['id']);
        }

        return $docs;
    }

    public function find(int $id): ?array
    {
        return $this->db->table('legal_documents')->where('id', $id)->get()->getRowArray();
    }

    public function bySlug(string $slug): ?array
    {
        return $this->db->table('legal_documents')->where('slug', $slug)->get()->getRowArray();
    }

    public function version(int $id): ?array
    {
        return $this->db->table('legal_document_versions')->where('id', $id)->get()->getRowArray();
    }

    public function versionNo(int $documentId, int $no): ?array
    {
        return $this->db->table('legal_document_versions')->where('document_id', $documentId)->where('version_no', $no)->get()->getRowArray();
    }

    public function draft(int $documentId): ?array
    {
        return $this->db->table('legal_document_versions')->where('document_id', $documentId)->where('status', self::DRAFT)->get()->getRowArray();
    }

    /** @return list<array> newest first, with the names of who created and published them */
    public function versions(int $documentId): array
    {
        return $this->db->table('legal_document_versions v')
            ->select('v.*, c.name AS created_by_name, p.name AS published_by_name')
            ->join('users c', 'c.id = v.created_by', 'left')
            ->join('users p', 'p.id = v.published_by', 'left')
            ->where('v.document_id', $documentId)
            ->orderBy('v.version_no', 'DESC')
            ->get()->getResultArray();
    }

    /** The version shown on the website, or null when the document is unpublished. */
    public function live(array $doc): ?array
    {
        return (int) $doc['is_published'] === 1 && $doc['current_version_id'] ? $this->version((int) $doc['current_version_id']) : null;
    }

    /** @return list<array> published documents customers accept at checkout, each with 'version' */
    public function checkoutDocuments(): array
    {
        $docs = $this->db->table('legal_documents')->where('requires_acceptance', 1)->where('is_published', 1)
            ->where('current_version_id IS NOT NULL')->orderBy('sort_order')->get()->getResultArray();
        foreach ($docs as &$doc) {
            $doc['version'] = $this->version((int) $doc['current_version_id']);
        }

        return $docs;
    }

    /** "docId:versionId,..." identifying exactly what was shown, to detect changes before placing. */
    public static function fingerprint(array $docs): string
    {
        return implode(',', array_map(static fn ($d) => $d['id'] . ':' . $d['current_version_id'], $docs));
    }

    public function recordAcceptances(int $userId, ?int $orderId, array $docs, string $context): void
    {
        $now = date('Y-m-d H:i:s');
        foreach ($docs as $doc) {
            $this->db->table('legal_acceptances')->insert([
                'user_id' => $userId,
                'order_id' => $orderId,
                'document_id' => (int) $doc['id'],
                'version_id' => (int) $doc['version']['id'],
                'version_no' => (int) $doc['version']['version_no'],
                'context' => $context,
                'accepted_at' => $now,
            ]);
        }
    }

    /** @return list<array> acceptances for an order, with the document title and slug */
    public function acceptancesForOrder(int $orderId): array
    {
        return $this->db->table('legal_acceptances a')
            ->select('a.*, d.title, d.slug')
            ->join('legal_documents d', 'd.id = a.document_id')
            ->where('a.order_id', $orderId)
            ->orderBy('d.sort_order')
            ->get()->getResultArray();
    }

    /** Creates or updates the document's single draft. */
    public function saveDraft(int $documentId, string $content, string $summary, ?string $effectiveDate, int $userId): int
    {
        $now = date('Y-m-d H:i:s');
        $row = ['content' => $content, 'change_summary' => $summary ?: null, 'effective_date' => $effectiveDate ?: null, 'updated_at' => $now];
        if ($draft = $this->draft($documentId)) {
            $this->db->table('legal_document_versions')->where('id', $draft['id'])->update($row);

            return (int) $draft['id'];
        }
        $next = (int) $this->db->table('legal_document_versions')->selectMax('version_no')->where('document_id', $documentId)->get()->getRow()->version_no + 1;
        $this->db->table('legal_document_versions')->insert($row + [
            'document_id' => $documentId, 'version_no' => $next, 'status' => self::DRAFT,
            'created_by' => $userId, 'created_at' => $now,
        ]);

        return (int) $this->db->insertID();
    }

    public function deleteDraft(int $documentId): bool
    {
        $draft = $this->draft($documentId);
        if (! $draft) {
            return false;
        }
        $this->db->table('legal_document_versions')->where('id', $draft['id'])->where('status', self::DRAFT)->delete();

        return true;
    }

    /** Publishes the draft as the current version; the previous version becomes Superseded. */
    public function publish(int $documentId, int $userId): array
    {
        $draft = $this->draft($documentId);
        if (! $draft) {
            throw new DomainException('There is no draft to publish.');
        }
        if (str_contains($draft['content'], self::MARKER)) {
            throw new DomainException('The draft still contains "[STORE TO CONFIRM ...]" items. Replace each one with your actual business policy (or remove it) before publishing.');
        }
        if (trim($draft['content']) === '') {
            throw new DomainException('The draft is empty.');
        }
        $doc = $this->find($documentId);
        $now = date('Y-m-d H:i:s');
        $effective = $draft['effective_date'] ?: date('Y-m-d');

        $this->db->transStart();
        if ($doc['current_version_id']) {
            $this->db->table('legal_document_versions')->where('id', $doc['current_version_id'])->update(['status' => self::SUPERSEDED, 'updated_at' => $now]);
        }
        $this->db->table('legal_document_versions')->where('id', $draft['id'])->update([
            'status' => self::PUBLISHED, 'effective_date' => $effective,
            'published_by' => $userId, 'published_at' => $now, 'updated_at' => $now,
        ]);
        $this->db->table('legal_documents')->where('id', $documentId)->update([
            'current_version_id' => $draft['id'], 'is_published' => 1, 'updated_at' => $now,
        ]);
        $this->db->transComplete();
        if (! $this->db->transStatus()) {
            throw new DomainException('The document could not be published. Please try again.');
        }

        return $this->version((int) $draft['id']);
    }

    public function setPublished(int $documentId, bool $published): void
    {
        $doc = $this->find($documentId);
        if ($published && ! $doc['current_version_id']) {
            throw new DomainException('This document has no published version yet. Publish a draft first.');
        }
        $this->db->table('legal_documents')->where('id', $documentId)->update(['is_published' => $published ? 1 : 0, 'updated_at' => date('Y-m-d H:i:s')]);
    }

    /** Safe HTML for a document's text: headings, lists, paragraphs, business details filled in. */
    public static function render(string $content): string
    {
        $business = BusinessInfo::get();
        $missing = 'Not provided';
        $tokens = [
            '{{store_name}}' => $business['business_trading_name'] ?: ($business['business_legal_name'] ?: $missing),
            '{{legal_name}}' => $business['business_legal_name'] ?: $business['business_trading_name'],
            '{{store_email}}' => $business['business_email'] ?: $missing,
            '{{store_phone}}' => $business['business_phone'] ?: $missing,
            '{{store_address}}' => $business['business_address'] ?: $missing,
        ];

        $html = '';
        foreach (preg_split('/\R{2,}/', trim($content)) as $block) {
            $lines = preg_split('/\R/', trim($block));
            $buffer = [];
            $list = [];
            $flush = static function () use (&$buffer, &$list, &$html) {
                if ($buffer !== []) {
                    $html .= '<p>' . implode('<br>', $buffer) . '</p>';
                    $buffer = [];
                }
                if ($list !== []) {
                    $html .= '<ul>' . implode('', array_map(static fn ($i) => '<li>' . $i . '</li>', $list)) . '</ul>';
                    $list = [];
                }
            };
            foreach ($lines as $line) {
                $line = trim($line);
                $text = esc(strtr($line, $tokens));
                $text = preg_replace('/\[STORE TO CONFIRM[^\]]*\]/', '<mark class="legal-marker">$0</mark>', $text);
                if (str_starts_with($line, '## ')) {
                    $flush();
                    $html .= '<h2 class="legal-page__heading">' . substr($text, 3) . '</h2>';
                } elseif (str_starts_with($line, '- ')) {
                    if ($buffer !== []) {
                        $html .= '<p>' . implode('<br>', $buffer) . '</p>';
                        $buffer = [];
                    }
                    $list[] = substr($text, 2);
                } elseif ($line !== '') {
                    if ($list !== []) {
                        $flush();
                    }
                    $buffer[] = $text;
                }
            }
            $flush();
        }

        return $html;
    }
}
