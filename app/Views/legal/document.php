<?= $this->extend('layouts/public') ?>
<?= $this->section('content') ?>
<?php
use App\Libraries\BusinessInfo;
use App\Libraries\LegalDocuments;

$business = BusinessInfo::get();
$date = static fn (?string $d) => $d ? date('j F Y', strtotime($d)) : '—';
?>
<section class="section">
    <div class="section-inner legal-page">
        <div class="page-kicker">LEGAL</div>
        <h1 class="section-title"><?= esc(strtoupper($doc['title'])) ?>.</h1>

        <?php if (! $version): ?>
            <div class="legal-page__notice">
                <p>This policy has not been published yet.</p>
                <?php if ($business['business_email'] !== '' || $business['business_phone'] !== ''): ?>
                    <p class="mb-0">For questions, contact us<?= $business['business_email'] !== '' ? ' at <a href="mailto:' . esc($business['business_email'], 'attr') . '">' . esc($business['business_email']) . '</a>' : '' ?><?= $business['business_phone'] !== '' ? ($business['business_email'] !== '' ? ' or ' : ' on ') . esc($business['business_phone']) : '' ?>.</p>
                <?php endif; ?>
            </div>
        <?php else: ?>
            <p class="legal-page__meta">
                Version <?= (int) $version['version_no'] ?> · Effective <?= esc($date($version['effective_date'])) ?>
                <?php if ($version['published_at']): ?> · Last updated <?= esc($date($version['published_at'])) ?><?php endif; ?>
            </p>
            <?php if ($isOld): ?>
                <div class="alert alert-warning small">This is an earlier version, kept as a record. <a href="<?= site_url('legal/' . $doc['slug']) ?>">See the current version</a>.</div>
            <?php endif; ?>
            <div class="legal-page__body">
                <?= LegalDocuments::render($version['content']) ?>
            </div>
            <?php if (count($history) > 1): ?>
                <details class="legal-page__history">
                    <summary>Earlier versions</summary>
                    <ul>
                        <?php foreach ($history as $v): ?>
                            <li><a href="<?= site_url('legal/' . $doc['slug'] . '/version/' . $v['version_no']) ?>">Version <?= (int) $v['version_no'] ?></a> — effective <?= esc($date($v['effective_date'])) ?><?= $v['status'] === LegalDocuments::PUBLISHED ? ' (current)' : '' ?></li>
                        <?php endforeach; ?>
                    </ul>
                </details>
            <?php endif; ?>
        <?php endif; ?>

        <p class="legal-page__more"><a href="<?= site_url('contact') ?>">Contact &amp; Business Information</a> · <a href="<?= site_url('cookie-policy') ?>">Cookie Policy</a> · <button type="button" class="legal-page__link-btn" data-cookie-settings>Cookie Settings</button></p>
    </div>
</section>
<?= $this->endSection() ?>
