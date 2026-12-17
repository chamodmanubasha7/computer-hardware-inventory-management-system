<?= $this->extend('layouts/main') ?>
<?= $this->section('content') ?>
<?php
$value = static fn (string $key) => old($key, $settings[$key] ?? '');
$actionLabels = ['accept_all' => 'Accepted all', 'reject_optional' => 'Rejected optional', 'custom' => 'Custom choice'];
?>
<div class="page-heading">
    <div>
        <div class="page-kicker">SETTINGS</div>
        <h1>COOKIE SETTINGS.</h1>
        <p>The cookie popup shown to every visitor, its policy links, and how long a visitor's choice is remembered.</p>
    </div>
    <div class="page-heading__actions">
        <a class="btn btn-light" href="<?= site_url('cookie-policy') ?>" target="_blank" rel="noopener"><i class="bi bi-box-arrow-up-right" aria-hidden="true"></i><span>View Cookie Policy</span></a>
    </div>
</div>

<form method="post" action="<?= site_url('admin/cookie-settings') ?>" class="app-card mb-4" data-submit-once>
    <?= csrf_field() ?>
    <h2 class="h6 text-uppercase mb-3">Popup</h2>
    <div class="row g-3">
        <div class="col-md-6">
            <label class="form-label" for="cookie_title">Popup title *</label>
            <input class="form-control" id="cookie_title" name="cookie_title" value="<?= esc($value('cookie_title')) ?>" maxlength="120" required>
        </div>
        <div class="col-md-6">
            <label class="form-label" for="cookie_expiry_days">Remember a visitor's choice for (days) *</label>
            <input class="form-control" id="cookie_expiry_days" name="cookie_expiry_days" type="number" min="1" max="<?= $maxDays ?>" value="<?= esc($value('cookie_expiry_days')) ?>" required>
            <div class="form-text">After this, the visitor is asked again. Shortening it also applies to choices already made. Maximum <?= $maxDays ?>.</div>
        </div>
        <div class="col-12">
            <label class="form-label" for="cookie_description">Popup description *</label>
            <textarea class="form-control" id="cookie_description" name="cookie_description" rows="3" maxlength="1000" required><?= esc($value('cookie_description')) ?></textarea>
        </div>
    </div>

    <h2 class="h6 text-uppercase mt-4 mb-3">Links</h2>
    <p class="small text-muted">Use a page on this site such as <code>/privacy-policy</code>, or a full address starting with https://.</p>
    <div class="row g-3">
        <?php foreach (['cookie_privacy_url' => 'Privacy Policy link', 'cookie_policy_url' => 'Cookie Policy link', 'cookie_terms_url' => 'Terms & Conditions link', 'cookie_read_more_url' => 'Read More link'] as $key => $label): ?>
            <div class="col-md-6">
                <label class="form-label" for="<?= $key ?>"><?= esc($label) ?> *</label>
                <input class="form-control" id="<?= $key ?>" name="<?= $key ?>" value="<?= esc($value($key)) ?>" maxlength="255" required>
            </div>
        <?php endforeach; ?>
    </div>

    <h2 class="h6 text-uppercase mt-4 mb-3">Optional analytics</h2>
    <div class="row g-3">
        <div class="col-md-6">
            <label class="form-label" for="analytics_ga_id">Google Analytics 4 measurement ID</label>
            <input class="form-control font-monospace" id="analytics_ga_id" name="analytics_ga_id" value="<?= esc($value('analytics_ga_id')) ?>" maxlength="24" placeholder="G-XXXXXXXXXX" autocomplete="off">
            <div class="form-text">Leave empty to use no analytics. When set, Google Analytics loads only for visitors who allow Analytics cookies.</div>
        </div>
    </div>

    <p class="small text-muted mt-4 mb-0">The Privacy Policy, Terms &amp; Conditions and other policies are managed in <a href="<?= site_url('admin/legal') ?>">Compliance &amp; Legal</a>.</p>

    <div class="form-check mt-4">
        <input class="form-check-input" type="checkbox" id="renew_consent" name="renew_consent" value="1">
        <label class="form-check-label" for="renew_consent">Ask every visitor to choose again (use after changing which cookies the site uses). Current consent version: <?= (int) $settings['cookie_version'] ?>.</label>
    </div>

    <div class="d-flex gap-2 mt-4">
        <button class="btn btn-primary" type="submit"><i class="bi bi-check2" aria-hidden="true"></i><span>Save settings</span></button>
    </div>
</form>

<div class="app-card">
    <h2 class="h6 text-uppercase mb-3">Consent records</h2>
    <p class="small text-muted mb-3">Last 30 days:
        <?php foreach ($actionLabels as $key => $label): ?>
            <span class="me-3"><?= esc($label) ?>: <strong><?= (int) ($summary[$key] ?? 0) ?></strong></span>
        <?php endforeach; ?>
    </p>
    <?php if ($recent === []): ?>
        <p class="text-muted mb-0">No consent choices recorded yet.</p>
    <?php else: ?>
        <div class="table-responsive">
            <table class="table table-sm align-middle mb-0">
                <thead><tr><th scope="col">Date</th><th scope="col">Consent ID</th><th scope="col">Account</th><th scope="col">Choice</th><th scope="col">Functional</th><th scope="col">Analytics</th><th scope="col">Marketing</th><th scope="col">Version</th><th scope="col">Expires</th></tr></thead>
                <tbody>
                    <?php foreach ($recent as $row): ?>
                        <tr>
                            <td class="text-nowrap"><?= esc(date('d M Y H:i', strtotime($row['created_at']))) ?></td>
                            <td><code><?= esc(substr($row['consent_id'], 0, 8)) ?>…</code></td>
                            <td><?= $row['user_name'] ? esc($row['user_name']) : '<span class="text-muted">Guest</span>' ?></td>
                            <td><?= esc($actionLabels[$row['action']] ?? $row['action']) ?></td>
                            <?php foreach (['functional', 'analytics', 'marketing'] as $cat): ?>
                                <td><?= $row[$cat] ? 'Yes' : 'No' ?></td>
                            <?php endforeach; ?>
                            <td><?= (int) $row['policy_version'] ?></td>
                            <td class="text-nowrap"><?= esc(date('d M Y', strtotime($row['expires_at']))) ?></td>
                        </tr>
                    <?php endforeach; ?>
                </tbody>
            </table>
        </div>
    <?php endif; ?>
</div>
<?= $this->endSection() ?>
