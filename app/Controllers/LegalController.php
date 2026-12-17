<?php

namespace App\Controllers;

use App\Libraries\BusinessInfo;
use App\Libraries\LegalDocuments;
use CodeIgniter\Exceptions\PageNotFoundException;

/** Public legal pages: the published version of each document, earlier versions, and contact. */
class LegalController extends BaseController
{
    public function show(string $slug)
    {
        $legal = new LegalDocuments();
        $doc = $legal->bySlug($slug);
        if (! $doc) {
            throw PageNotFoundException::forPageNotFound();
        }

        return view('legal/document', [
            'title' => $doc['title'],
            'doc' => $doc,
            'version' => $legal->live($doc),
            'history' => array_values(array_filter($legal->versions((int) $doc['id']), static fn ($v) => $v['status'] !== LegalDocuments::DRAFT)),
            'isOld' => false,
        ]);
    }

    /** A specific earlier (or current) published version, e.g. the one a customer accepted. */
    public function version(string $slug, int $no)
    {
        $legal = new LegalDocuments();
        $doc = $legal->bySlug($slug);
        $version = $doc ? $legal->versionNo((int) $doc['id'], $no) : null;
        if (! $version || $version['status'] === LegalDocuments::DRAFT) {
            throw PageNotFoundException::forPageNotFound();
        }

        return view('legal/document', [
            'title' => $doc['title'] . ' (version ' . $no . ')',
            'doc' => $doc,
            'version' => $version,
            'history' => [],
            'isOld' => (int) $doc['current_version_id'] !== (int) $version['id'] || (int) $doc['is_published'] !== 1,
        ]);
    }

    public function privacy()
    {
        return $this->show('privacy-policy');
    }

    public function terms()
    {
        return $this->show('terms');
    }

    public function contact()
    {
        return view('legal/contact', [
            'title' => 'Contact & Business Information',
            'business' => BusinessInfo::get(),
            'documents' => array_filter((new LegalDocuments())->all(), static fn ($d) => (int) $d['is_published'] === 1),
        ]);
    }
}
