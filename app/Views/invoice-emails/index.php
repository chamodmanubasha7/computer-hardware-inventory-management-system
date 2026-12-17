<?= $this->extend('layouts/main') ?>
<?= $this->section('content') ?>
<?php
use App\Models\InvoiceEmailModel;

$query = http_build_query(array_filter($filters, static fn ($v) => $v !== ''));
$count = static fn (string $s): int => $counts[$s] ?? 0;
?>
<div class="page-heading">
    <div>
        <div class="page-kicker">SALES</div>
        <h1>INVOICE EMAILS.</h1>
        <p>Every invoice and payment confirmation emailed to customers, with its delivery status. Emails go only to the customer's registered address.</p>
    </div>
    <div class="page-heading__actions">
        <form method="post" action="<?= site_url('invoice-emails/test') ?>">
            <?= csrf_field() ?>
            <button class="btn btn-light" type="submit"><i class="bi bi-send" aria-hidden="true"></i><span>Send test email to me</span></button>
        </form>
    </div>
</div>

<?php if (! $configured): ?>
    <div class="alert alert-warning small">
        <strong>Email is not configured.</strong> Set <code>MAIL_HOST</code>, <code>MAIL_PORT</code>, <code>MAIL_USERNAME</code>, <code>MAIL_PASSWORD</code>, <code>MAIL_ENCRYPTION</code> and <code>MAIL_FROM_ADDRESS</code> in the project's <code>.env</code> file (for Gmail use an App Password). Until then invoice emails are recorded as Failed; retry them once email works.
    </div>
<?php endif; ?>

<div class="stat-grid mb-4">
    <a class="stat-card" href="<?= site_url('invoice-emails') ?>?status=Sent">
        <div class="stat-card-label">SENT</div>
        <div class="stat-card-value text-success"><?= $count('Sent') ?></div>
        <div class="stat-card-meta">ACCEPTED BY THE MAIL SERVER</div>
    </a>
    <a class="stat-card" href="<?= site_url('invoice-emails') ?>?status=Failed">
        <div class="stat-card-label">FAILED</div>
        <div class="stat-card-value text-danger"><?= $count('Failed') ?></div>
        <div class="stat-card-meta">CAN BE RETRIED</div>
    </a>
    <a class="stat-card" href="<?= site_url('invoice-emails') ?>?status=Pending">
        <div class="stat-card-label">PENDING</div>
        <div class="stat-card-value"><?= $count('Pending') ?></div>
        <div class="stat-card-meta">BEING SENT</div>
    </a>
</div>

<div class="filter-panel">
    <form method="get" action="<?= site_url('invoice-emails') ?>" class="row g-3 align-items-end">
        <div class="col-lg-6">
            <label class="form-label" for="em_q">Search</label>
            <div class="input-group">
                <span class="input-group-text"><i class="bi bi-search" aria-hidden="true"></i></span>
                <input class="form-control" id="em_q" type="search" name="q" value="<?= esc($filters['q']) ?>" placeholder="Order no., invoice no., customer or email">
            </div>
        </div>
        <div class="col-sm-8 col-lg-4">
            <label class="form-label" for="em_status">Email status</label>
            <select class="form-select" id="em_status" name="status">
                <option value="">All</option>
                <?php foreach (InvoiceEmailModel::STATUSES as $s): ?>
                    <option value="<?= $s ?>" <?= $filters['status'] === $s ? 'selected' : '' ?>><?= $s ?></option>
                <?php endforeach; ?>
            </select>
        </div>
        <div class="col-sm-4 col-lg-2"><button class="btn btn-primary w-100" type="submit">Filter</button></div>
    </form>
    <?php if ($query !== ''): ?><a class="small d-inline-block mt-3" href="<?= site_url('invoice-emails') ?>">Clear filters</a><?php endif; ?>
</div>

<?php if ($emails === []): ?>
    <div class="empty-state">
        <i class="bi bi-envelope" aria-hidden="true"></i>
        <h2 class="h5 fw-bold text-uppercase mb-2">No invoice emails</h2>
        <p class="text-muted mb-0"><?= $query !== '' ? 'Nothing matches these filters.' : 'Emails appear here when customers place orders.' ?></p>
    </div>
<?php else: ?>
    <div class="table-shell">
        <table class="table align-middle">
            <thead>
                <tr>
                    <th>Order</th>
                    <th>Invoice</th>
                    <th>Customer</th>
                    <th>Email</th>
                    <th>Sent</th>
                    <th>Status</th>
                    <th class="text-center">Retries</th>
                    <th class="text-end">Actions</th>
                </tr>
            </thead>
            <tbody>
            <?php foreach ($emails as $e): ?>
                <tr>
                    <td class="small text-nowrap fw-semibold"><?= esc($e['order_number']) ?></td>
                    <td class="small text-nowrap">
                        <a class="text-reset" href="<?= site_url('invoices/' . $e['invoice_number']) ?>"><?= esc($e['invoice_number']) ?></a>
                        <div class="text-muted"><?= $e['type'] === 'payment_confirmation' ? 'Payment confirmation' : esc(InvoiceEmailModel::SOURCES[$e['source']] ?? $e['source']) ?></div>
                    </td>
                    <td class="small"><?= esc($e['customer_name']) ?></td>
                    <td class="small"><?= esc($e['recipient_email']) ?></td>
                    <td class="small text-nowrap"><?= $e['sent_at'] ? esc(date('j M Y, g:i A', strtotime($e['sent_at']))) : '<span class="text-muted">—</span>' ?></td>
                    <td><span class="order-badge <?= esc(InvoiceEmailModel::badgeClass($e['status'])) ?>"><?= esc($e['status']) ?></span></td>
                    <td class="text-center tabular"><?= (int) $e['retry_count'] ?></td>
                    <td class="text-end text-nowrap">
                        <a class="btn btn-sm btn-light" href="<?= site_url('invoice-emails/' . $e['id']) ?>">Details</a>
                        <?php if ($e['status'] === 'Failed'): ?>
                            <form method="post" action="<?= site_url('invoice-emails/' . $e['id'] . '/retry') ?>" class="d-inline">
                                <?= csrf_field() ?>
                                <button class="btn btn-sm btn-primary" type="submit">Retry</button>
                            </form>
                        <?php endif; ?>
                        <form method="post" action="<?= site_url('invoices/' . $e['invoice_number'] . '/email') ?>" class="d-inline" data-confirm-title="Resend invoice?" data-confirm-message="Invoice <?= esc($e['invoice_number'], 'attr') ?> will be emailed again to the customer's registered address." data-confirm-button="Resend">
                            <?= csrf_field() ?>
                            <button class="btn btn-sm btn-light" type="submit">Resend</button>
                        </form>
                    </td>
                </tr>
            <?php endforeach; ?>
            </tbody>
        </table>
    </div>
    <?php if ($pager->getPageCount() > 1): ?>
        <div class="pager-wrap"><?= $pager->links() ?></div>
    <?php endif; ?>
<?php endif; ?>
<?= $this->endSection() ?>
