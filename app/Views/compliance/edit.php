<?= $this->extend('layouts/main') ?>
<?= $this->section('content') ?>
<?php
use App\Libraries\LegalDocuments;

$date = static fn (?string $d, string $f = 'd M Y') => $d ? date($f, strtotime($d)) : '—';
$acceptedBy = array_column($acceptances, 'total', 'version_no');
$live = (int) $doc['is_published'] === 1 && $current;
$markers = $draft ? substr_count($draft['content'], LegalDocuments::MARKER) : 0;
?>
<div class="page-heading">
    <div>
        <a class="back-link mb-3" href="<?= site_url('admin/legal') ?>"><i class="bi bi-arrow-left" aria-hidden="true"></i><span>COMPLIANCE &amp; LEGAL</span></a>
        <div class="page-kicker mt-2">LEGAL DOCUMENT</div>
        <h1><?= esc(strtoupper($doc['title'])) ?>.</h1>
        <p>
            <?php if ($live): ?>Published: version <?= (int) $current['version_no'] ?>, effective <?= esc($date($current['effective_date'])) ?>.
            <?php elseif ($current): ?>Unpublished (hidden from the website). Last published version: <?= (int) $current['version_no'] ?>.
            <?php else: ?>Not published yet.<?php endif; ?>
            <?php if ((int) $doc['requires_acceptance'] === 1): ?> Customers accept this document at checkout.<?php endif; ?>
        </p>
    </div>
    <div class="page-heading__actions">
        <a class="btn btn-light" href="<?= site_url('legal/' . $doc['slug']) ?>" target="_blank" rel="noopener"><i class="bi bi-box-arrow-up-right" aria-hidden="true"></i><span>View on website</span></a>
        <?php if ($current): ?>
            <form method="post" action="<?= site_url('admin/legal/' . $doc['id'] . '/visibility') ?>" data-confirm-message="<?= $live ? 'Hide this document from the website? Customers will see that it is not published.' : 'Show the last published version on the website again?' ?>">
                <?= csrf_field() ?>
                <input type="hidden" name="published" value="<?= $live ? '0' : '1' ?>">
                <button class="btn btn-light" type="submit"><i class="bi <?= $live ? 'bi-eye-slash' : 'bi-eye' ?>" aria-hidden="true"></i><span><?= $live ? 'Unpublish' : 'Republish' ?></span></button>
            </form>
        <?php endif; ?>
    </div>
</div>

<div class="row g-4">
    <div class="col-xl-8">
        <form method="post" action="<?= site_url('admin/legal/' . $doc['id'] . '/draft') ?>" class="app-card">
            <?= csrf_field() ?>
            <h2 class="h6 text-uppercase mb-1"><?= $draft ? 'Draft version ' . (int) $draft['version_no'] : 'New version' ?></h2>
            <p class="small text-muted mb-3">
                <?= $draft ? 'Last saved ' . esc($date($draft['updated_at'], 'd M Y H:i')) . '. ' : 'Starts from the current published text. ' ?>
                Publishing creates a new numbered version; earlier versions — including any a customer accepted — are never changed.
            </p>
            <?php if ($markers > 0): ?>
                <div class="alert alert-warning small"><strong><?= $markers ?> item<?= $markers === 1 ? '' : 's' ?> to confirm.</strong> Replace every <code>[STORE TO CONFIRM …]</code> with your actual policy, or remove it, before publishing.</div>
            <?php endif; ?>
            <label class="form-label" for="content">Text *</label>
            <textarea class="form-control font-monospace legal-editor" id="content" name="content" rows="24" maxlength="100000" required><?= esc($editorContent) ?></textarea>
            <div class="form-text">Start a line with <code>## </code> for a heading and <code>- </code> for a list item; leave a blank line between paragraphs. <code>{{store_name}}</code>, <code>{{legal_name}}</code>, <code>{{store_email}}</code>, <code>{{store_phone}}</code> and <code>{{store_address}}</code> are filled from Business Information.</div>
            <div class="row g-3 mt-1">
                <div class="col-md-8">
                    <label class="form-label" for="change_summary">Summary of changes</label>
                    <input class="form-control" id="change_summary" name="change_summary" maxlength="255" value="<?= esc(old('change_summary', $draft['change_summary'] ?? '')) ?>">
                </div>
                <div class="col-md-4">
                    <label class="form-label" for="effective_date">Effective date</label>
                    <input class="form-control" id="effective_date" name="effective_date" type="date" min="<?= date('Y-m-d') ?>" value="<?= esc(old('effective_date', $draft['effective_date'] ?? '')) ?>">
                    <div class="form-text">Empty = the day it is published.</div>
                </div>
            </div>
            <div class="d-flex flex-wrap gap-2 mt-4">
                <button class="btn btn-light" type="submit"><i class="bi bi-save" aria-hidden="true"></i><span>Save draft</span></button>
            </div>
        </form>
        <?php if ($draft): ?>
            <form method="post" action="<?= site_url('admin/legal/' . $doc['id'] . '/publish') ?>" class="app-card mt-3 d-flex flex-wrap align-items-center justify-content-between gap-3" data-confirm-message="Publish draft version <?= (int) $draft['version_no'] ?>? It replaces the current version on the website<?= (int) $doc['requires_acceptance'] === 1 ? ' and is what customers accept at checkout from now on' : '' ?>. Earlier versions are kept unchanged." data-confirm-button="Publish">
                <?= csrf_field() ?>
                <div class="small">Save your changes first, then publish the saved draft<?= $draft['effective_date'] ? ' (effective ' . esc(date('d M Y', strtotime($draft['effective_date']))) . ')' : '' ?>.</div>
                <button class="btn btn-primary" type="submit" <?= $markers > 0 ? 'disabled title="Complete the items to confirm first"' : '' ?>><i class="bi bi-send-check" aria-hidden="true"></i><span>Publish version <?= (int) $draft['version_no'] ?></span></button>
            </form>
        <?php endif; ?>
        <?php if ($draft): ?>
            <form method="post" action="<?= site_url('admin/legal/' . $doc['id'] . '/draft/delete') ?>" class="mt-2" data-confirm-message="Discard this draft? The published version is not affected.">
                <?= csrf_field() ?>
                <button class="btn btn-link btn-sm text-danger p-0" type="submit">Discard draft</button>
            </form>
        <?php endif; ?>
    </div>

    <div class="col-xl-4">
        <div class="app-card">
            <h2 class="h6 text-uppercase mb-3">Version history</h2>
            <ol class="legal-versions">
                <?php foreach ($versions as $v): ?>
                    <li>
                        <div class="d-flex justify-content-between gap-2">
                            <a href="<?= site_url('admin/legal/' . $doc['id'] . '/version/' . $v['version_no']) ?>"><strong>Version <?= (int) $v['version_no'] ?></strong></a>
                            <span class="order-badge <?= match ($v['status']) { 'Published' => 'order-badge--success', 'Draft' => 'order-badge--pending', default => 'order-badge--muted' } ?>"><?= esc($v['status'] === 'Published' && ! $live ? 'Published (hidden)' : $v['status']) ?></span>
                        </div>
                        <div class="small text-muted">
                            <?php if ($v['published_at']): ?>Published <?= esc($date($v['published_at'], 'd M Y H:i')) ?><?= $v['published_by_name'] ? ' by ' . esc($v['published_by_name']) : '' ?> · effective <?= esc($date($v['effective_date'])) ?>
                            <?php else: ?>Created <?= esc($date($v['created_at'], 'd M Y H:i')) ?><?= $v['created_by_name'] ? ' by ' . esc($v['created_by_name']) : '' ?><?php endif; ?>
                        </div>
                        <?php if ($v['change_summary']): ?><div class="small"><?= esc($v['change_summary']) ?></div><?php endif; ?>
                        <?php if (! empty($acceptedBy[$v['version_no']])): ?><div class="small">Accepted in <?= (int) $acceptedBy[$v['version_no']] ?> order<?= (int) $acceptedBy[$v['version_no']] === 1 ? '' : 's' ?></div><?php endif; ?>
                    </li>
                <?php endforeach; ?>
            </ol>
        </div>
    </div>
</div>
<?= $this->endSection() ?>
