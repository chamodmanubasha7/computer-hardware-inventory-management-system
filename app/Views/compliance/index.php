<?= $this->extend('layouts/main') ?>
<?= $this->section('content') ?>
<?php
use App\Libraries\LegalDocuments;

$date = static fn (?string $d) => $d ? date('d M Y', strtotime($d)) : '—';
$missingBusiness = array_filter(['Legal business name' => $business['business_legal_name'], 'Business address' => $business['business_address'], 'Contact email' => $business['business_email'], 'Telephone' => $business['business_phone']], static fn ($v) => $v === '');
?>
<div class="page-heading">
    <div>
        <div class="page-kicker">SETTINGS</div>
        <h1>COMPLIANCE &amp; LEGAL.</h1>
        <p>Your store's policies with version history, business information, cookie settings and customer acceptance records.</p>
    </div>
    <div class="page-heading__actions">
        <a class="btn btn-light" href="<?= site_url('admin/legal/reference') ?>"><i class="bi bi-journal-bookmark" aria-hidden="true"></i><span>Legal reference</span></a>
    </div>
</div>

<div class="alert alert-warning small">
    <strong>Review before publishing.</strong> The starting drafts describe how this website works, but business decisions (delivery areas and times, return periods, warranty terms, refund timing, liability) are marked <mark class="legal-marker">[STORE TO CONFIRM …]</mark> and must be completed by you. A draft cannot be published while a marker remains. Have the final texts reviewed by a qualified legal professional; this system does not certify legal compliance.
</div>

<div class="stat-grid mb-4">
    <a class="stat-card" href="<?= site_url('admin/legal/business') ?>">
        <div class="stat-card-label">BUSINESS INFORMATION</div>
        <div class="stat-card-value <?= $missingBusiness ? 'text-danger' : 'text-success' ?>"><?= $missingBusiness ? count($missingBusiness) . ' missing' : 'Complete' ?></div>
        <div class="stat-card-meta"><?= $missingBusiness ? esc(strtoupper(implode(', ', array_keys($missingBusiness)))) : 'SHOWN ON CONTACT PAGE AND INVOICES' ?></div>
    </a>
    <a class="stat-card" href="<?= site_url('admin/cookie-settings') ?>">
        <div class="stat-card-label">COOKIE SETTINGS</div>
        <div class="stat-card-value">Manage</div>
        <div class="stat-card-meta">POPUP, LINKS AND CONSENT RECORDS</div>
    </a>
    <a class="stat-card" href="<?= site_url('admin/legal/acceptances') ?>">
        <div class="stat-card-label">ACCEPTANCE RECORDS</div>
        <div class="stat-card-value"><?= (int) $acceptanceCount ?></div>
        <div class="stat-card-meta">TERMS ACCEPTED AT CHECKOUT</div>
    </a>
    <a class="stat-card" href="<?= site_url('complaints') ?>">
        <div class="stat-card-label">OPEN COMPLAINTS</div>
        <div class="stat-card-value"><?= (int) $openComplaints ?></div>
        <div class="stat-card-meta">AWAITING A RESOLUTION</div>
    </a>
</div>

<div class="app-card">
    <h2 class="h6 text-uppercase mb-3">Legal documents</h2>
    <div class="table-responsive">
        <table class="table align-middle mb-0">
            <thead><tr><th scope="col">Document</th><th scope="col">Status</th><th scope="col">Current version</th><th scope="col">Effective</th><th scope="col">Last updated</th><th scope="col">Draft</th><th scope="col"></th></tr></thead>
            <tbody>
                <?php foreach ($documents as $doc): ?>
                    <?php $live = (int) $doc['is_published'] === 1 && $doc['current']; ?>
                    <tr>
                        <td>
                            <strong><?= esc($doc['title']) ?></strong>
                            <?php if ((int) $doc['requires_acceptance'] === 1): ?><div class="small text-muted">Accepted at checkout</div><?php endif; ?>
                        </td>
                        <td><span class="order-badge <?= $live ? 'order-badge--success' : 'order-badge--pending' ?>"><?= $live ? 'Published' : ($doc['current'] ? 'Unpublished' : 'Not published') ?></span></td>
                        <td><?= $doc['current'] ? 'v' . (int) $doc['current']['version_no'] : '—' ?></td>
                        <td class="text-nowrap"><?= esc($date($doc['current']['effective_date'] ?? null)) ?></td>
                        <td class="text-nowrap"><?= esc($date($doc['current']['published_at'] ?? null)) ?></td>
                        <td>
                            <?php if ($doc['draft']): ?>
                                v<?= (int) $doc['draft']['version_no'] ?>
                                <?php if (str_contains($doc['draft']['content'], LegalDocuments::MARKER)): ?><div class="small text-danger">Needs completing</div><?php endif; ?>
                            <?php else: ?>—<?php endif; ?>
                        </td>
                        <td class="text-end"><a class="btn btn-light btn-sm" href="<?= site_url('admin/legal/' . $doc['id']) ?>">Manage</a></td>
                    </tr>
                <?php endforeach; ?>
                <tr>
                    <td><strong>Cookie Policy</strong><div class="small text-muted">Generated from the cookies the site sets</div></td>
                    <td><span class="order-badge order-badge--success">Published</span></td>
                    <td colspan="4" class="small text-muted">Updated automatically; change the popup and analytics in Cookie Settings.</td>
                    <td class="text-end"><a class="btn btn-light btn-sm" href="<?= site_url('admin/cookie-settings') ?>">Manage</a></td>
                </tr>
                <tr>
                    <td><strong>Contact &amp; Business Information</strong><div class="small text-muted">Generated from Business Information</div></td>
                    <td><span class="order-badge order-badge--success">Published</span></td>
                    <td colspan="4" class="small text-muted">Shows the business details you enter.</td>
                    <td class="text-end"><a class="btn btn-light btn-sm" href="<?= site_url('admin/legal/business') ?>">Manage</a></td>
                </tr>
            </tbody>
        </table>
    </div>
</div>
<?= $this->endSection() ?>
