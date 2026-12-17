<?= $this->extend('layouts/main') ?>
<?= $this->section('content') ?>
<?php use App\Libraries\LegalDocuments; ?>
<div class="page-heading">
    <div>
        <a class="back-link mb-3" href="<?= site_url('admin/legal/' . $doc['id']) ?>"><i class="bi bi-arrow-left" aria-hidden="true"></i><span><?= esc(strtoupper($doc['title'])) ?></span></a>
        <div class="page-kicker mt-2">VERSION <?= (int) $version['version_no'] ?> · <?= esc(strtoupper($version['status'])) ?></div>
        <h1><?= esc(strtoupper($doc['title'])) ?>.</h1>
        <p>Effective <?= $version['effective_date'] ? esc(date('d M Y', strtotime($version['effective_date']))) : '—' ?><?= $version['change_summary'] ? ' · ' . esc($version['change_summary']) : '' ?></p>
    </div>
</div>
<div class="app-card legal-page__body"><?= LegalDocuments::render($version['content']) ?></div>
<?= $this->endSection() ?>
