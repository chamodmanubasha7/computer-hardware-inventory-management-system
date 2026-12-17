<?php

namespace App\Controllers;

use App\Libraries\BusinessInfo;
use App\Libraries\LegalDocuments;
use App\Models\SiteSettingModel;
use CodeIgniter\Exceptions\PageNotFoundException;
use DomainException;

/** Compliance & Legal (Admin only): documents and their versions, business information, reference. */
class ComplianceController extends BaseController
{
    private LegalDocuments $legal;

    public function __construct()
    {
        $this->legal = new LegalDocuments();
    }

    public function index()
    {
        $db = db_connect();

        return view('compliance/index', [
            'title' => 'Compliance & Legal',
            'documents' => $this->legal->all(),
            'business' => BusinessInfo::get(),
            'acceptanceCount' => $db->table('legal_acceptances')->countAllResults(),
            'openComplaints' => $db->table('complaints')->whereIn('status', ['Open', 'In Progress', 'Awaiting Customer'])->countAllResults(),
        ]);
    }

    public function edit(int $id)
    {
        $doc = $this->document($id);
        $draft = $this->legal->draft($id);
        $current = $doc['current_version_id'] ? $this->legal->version((int) $doc['current_version_id']) : null;

        return view('compliance/edit', [
            'title' => $doc['title'],
            'doc' => $doc,
            'draft' => $draft,
            'current' => $current,
            // A new draft starts from the current published text.
            'editorContent' => old('content', $draft['content'] ?? ($current['content'] ?? '')),
            'versions' => $this->legal->versions($id),
            'acceptances' => db_connect()->table('legal_acceptances')->select('version_no, COUNT(*) AS total')
                ->where('document_id', $id)->groupBy('version_no')->get()->getResultArray(),
        ]);
    }

    public function viewVersion(int $id, int $no)
    {
        $doc = $this->document($id);
        $version = $this->legal->versionNo($id, $no) ?? throw PageNotFoundException::forPageNotFound();

        return view('compliance/version', ['title' => $doc['title'] . ' v' . $no, 'doc' => $doc, 'version' => $version]);
    }

    public function saveDraft(int $id)
    {
        $doc = $this->document($id);
        $rules = [
            'content' => ['label' => 'Document text', 'rules' => 'required|max_length[100000]'],
            'change_summary' => ['label' => 'Summary of changes', 'rules' => 'permit_empty|max_length[255]'],
            'effective_date' => ['label' => 'Effective date', 'rules' => 'permit_empty|valid_date[Y-m-d]'],
        ];
        if (! $this->validate($rules)) {
            return redirect()->back()->withInput()->with('error', implode(' ', $this->validator->getErrors()));
        }
        $effective = (string) $this->request->getPost('effective_date');
        if ($effective !== '' && $effective < date('Y-m-d')) {
            return redirect()->back()->withInput()->with('error', 'The effective date cannot be in the past. Previously accepted versions are never changed.');
        }
        $content = str_replace("\r\n", "\n", trim((string) $this->request->getPost('content')));
        $versionId = $this->legal->saveDraft($id, $content, trim((string) $this->request->getPost('change_summary')), $effective ?: null, (int) session()->get('user_id'));
        $version = $this->legal->version($versionId);
        write_audit('UPDATE', 'LegalDocument', $id, 'Saved draft version ' . $version['version_no'] . ' of ' . $doc['title'] . '.');

        return redirect()->to('admin/legal/' . $id)->with('success', 'Draft version ' . $version['version_no'] . ' saved. It is not visible to customers until you publish it.');
    }

    public function deleteDraft(int $id)
    {
        $doc = $this->document($id);
        $draft = $this->legal->draft($id);
        if (! $draft || ! $this->legal->deleteDraft($id)) {
            return redirect()->to('admin/legal/' . $id)->with('error', 'There is no draft to discard.');
        }
        write_audit('DELETE', 'LegalDocument', $id, 'Discarded draft version ' . $draft['version_no'] . ' of ' . $doc['title'] . '.');

        return redirect()->to('admin/legal/' . $id)->with('success', 'Draft discarded.');
    }

    public function publish(int $id)
    {
        $doc = $this->document($id);
        try {
            $version = $this->legal->publish($id, (int) session()->get('user_id'));
        } catch (DomainException $e) {
            return redirect()->to('admin/legal/' . $id)->with('error', $e->getMessage());
        }
        write_audit('PUBLISH', 'LegalDocument', $id, 'Published ' . $doc['title'] . ' version ' . $version['version_no'] . ' (effective ' . $version['effective_date'] . ').');

        return redirect()->to('admin/legal/' . $id)->with('success', $doc['title'] . ' version ' . $version['version_no'] . ' is now published. Earlier versions remain available as records.');
    }

    public function visibility(int $id)
    {
        $doc = $this->document($id);
        $publish = $this->request->getPost('published') === '1';
        try {
            $this->legal->setPublished($id, $publish);
        } catch (DomainException $e) {
            return redirect()->to('admin/legal/' . $id)->with('error', $e->getMessage());
        }
        write_audit('UPDATE', 'LegalDocument', $id, ($publish ? 'Republished ' : 'Unpublished ') . $doc['title'] . '.');

        return redirect()->to('admin/legal/' . $id)->with('success', $publish
            ? $doc['title'] . ' is visible on the website again.'
            : $doc['title'] . ' is hidden from the website. Its versions are kept.');
    }

    public function business()
    {
        return view('compliance/business', ['title' => 'Business Information', 'business' => BusinessInfo::get()]);
    }

    public function saveBusiness()
    {
        $rules = [
            'business_legal_name' => ['label' => 'Legal business name', 'rules' => 'permit_empty|max_length[150]'],
            'business_trading_name' => ['label' => 'Trading name', 'rules' => 'required|max_length[150]'],
            'business_registration_no' => ['label' => 'Business registration number', 'rules' => 'permit_empty|max_length[60]'],
            'business_address' => ['label' => 'Business address', 'rules' => 'required|max_length[300]'],
            'business_email' => ['label' => 'Contact email', 'rules' => 'required|valid_email|max_length[190]'],
            'business_phone' => ['label' => 'Telephone number', 'rules' => 'required|max_length[40]|regex_match[/^[0-9+()\-\s]{7,40}$/]'],
            'business_support_hours' => ['label' => 'Customer support hours', 'rules' => 'permit_empty|max_length[200]'],
            'business_tax_registration' => ['label' => 'Tax registration details', 'rules' => 'permit_empty|max_length[200]'],
            'complaint_contact_info' => ['label' => 'Complaint contact details', 'rules' => 'permit_empty|max_length[1000]'],
        ];
        $post = [];
        foreach (array_keys($rules) as $key) {
            $post[$key] = trim((string) $this->request->getPost($key));
        }
        if (! $this->validateData($post, $rules)) {
            return redirect()->back()->withInput()->with('error', implode(' ', $this->validator->getErrors()));
        }

        $before = BusinessInfo::get();
        (new SiteSettingModel())->saveSettings($post, (int) session()->get('user_id'));
        BusinessInfo::forget();
        $changed = array_keys(array_diff_assoc($post, array_intersect_key($before, $post)));
        write_audit('UPDATE', 'BusinessInformation', null, 'Updated business information' . ($changed ? ' (' . implode(', ', array_map(static fn ($k) => BusinessInfo::FIELDS[$k], $changed)) . ')' : '') . '.');

        return redirect()->to('admin/legal/business')->with('success', 'Business information saved. It appears on the Contact page, legal documents and new invoice views.');
    }

    public function acceptances()
    {
        $rows = db_connect()->table('legal_acceptances a')
            ->select('a.*, d.title, d.slug, u.name AS user_name, o.order_number')
            ->join('legal_documents d', 'd.id = a.document_id')
            ->join('users u', 'u.id = a.user_id')
            ->join('orders o', 'o.id = a.order_id', 'left')
            ->orderBy('a.id', 'DESC')
            ->limit(200)
            ->get()->getResultArray();

        return view('compliance/acceptances', ['title' => 'Acceptance Records', 'rows' => $rows]);
    }

    public function reference()
    {
        return view('compliance/reference', ['title' => 'Legal Reference']);
    }

    private function document(int $id): array
    {
        return $this->legal->find($id) ?? throw PageNotFoundException::forPageNotFound();
    }
}
