<?= $this->extend('layouts/main') ?>
<?= $this->section('content') ?>
<?php
use App\Models\PaymentModel;

$query = http_build_query(array_filter($filters, static fn ($v) => $v !== ''));
$count = static fn (string $status): int => $counts[$status] ?? 0;
$link = static fn (string $status): string => site_url('payments') . '?status=' . urlencode($status);
?>
<div class="page-heading">
    <div>
        <div class="page-kicker">PAYMENTS</div>
        <h1>BANK TRANSFER VERIFICATION.</h1>
        <p>Check each receipt against the bank account before approving. A receipt is evidence, not proof that the money arrived.</p>
    </div>
    <?php if (session()->get('role') === 'admin'): ?>
        <div class="page-heading__actions">
            <a class="btn btn-light" href="<?= site_url('admin/bank-accounts') ?>"><i class="bi bi-bank" aria-hidden="true"></i><span>Bank accounts</span></a>
        </div>
    <?php endif; ?>
</div>

<div class="stat-grid mb-4">
    <a class="stat-card" href="<?= site_url('payments') ?>?status=review">
        <div class="stat-card-label">TO VERIFY</div>
        <div class="stat-card-value text-primary"><?= $count(PaymentModel::UPLOADED) + $count(PaymentModel::REVIEW) ?></div>
        <div class="stat-card-meta"><?= $count(PaymentModel::UPLOADED) ?> NEW · <?= $count(PaymentModel::REVIEW) ?> UNDER VERIFICATION</div>
    </a>
    <a class="stat-card" href="<?= $link(PaymentModel::AWAITING) ?>">
        <div class="stat-card-label">AWAITING PAYMENT</div>
        <div class="stat-card-value"><?= $count(PaymentModel::AWAITING) ?></div>
        <div class="stat-card-meta">NO RECEIPT YET</div>
    </a>
    <a class="stat-card" href="<?= $link(PaymentModel::VERIFIED) ?>">
        <div class="stat-card-label">VERIFIED</div>
        <div class="stat-card-value text-success"><?= $count(PaymentModel::VERIFIED) ?></div>
        <div class="stat-card-meta">PAYMENTS CONFIRMED</div>
    </a>
    <a class="stat-card" href="<?= $link(PaymentModel::REJECTED) ?>">
        <div class="stat-card-label">REJECTED</div>
        <div class="stat-card-value text-danger"><?= $count(PaymentModel::REJECTED) ?></div>
        <div class="stat-card-meta">WAITING FOR A NEW RECEIPT</div>
    </a>
</div>

<div class="filter-panel">
    <form method="get" action="<?= site_url('payments') ?>" class="row g-3 align-items-end">
        <div class="col-lg-4">
            <label class="form-label" for="pay_q">Search</label>
            <div class="input-group">
                <span class="input-group-text"><i class="bi bi-search" aria-hidden="true"></i></span>
                <input class="form-control" id="pay_q" type="search" name="q" value="<?= esc($filters['q']) ?>" placeholder="Order number, customer, email or reference">
            </div>
        </div>
        <div class="col-sm-6 col-lg-3">
            <label class="form-label" for="pay_status">Payment status</label>
            <select class="form-select" id="pay_status" name="status">
                <option value="">All statuses</option>
                <option value="review" <?= $filters['status'] === 'review' ? 'selected' : '' ?>>To verify (uploaded or under verification)</option>
                <?php foreach (PaymentModel::STATUSES as $status): ?>
                    <option value="<?= esc($status) ?>" <?= $filters['status'] === $status ? 'selected' : '' ?>><?= esc($status) ?></option>
                <?php endforeach; ?>
            </select>
        </div>
        <div class="col-6 col-sm-3 col-lg-2">
            <label class="form-label" for="pay_from">Uploaded from</label>
            <input class="form-control" id="pay_from" type="date" name="from" value="<?= esc($filters['from']) ?>">
        </div>
        <div class="col-6 col-sm-3 col-lg-2">
            <label class="form-label" for="pay_to">Uploaded to</label>
            <input class="form-control" id="pay_to" type="date" name="to" value="<?= esc($filters['to']) ?>">
        </div>
        <div class="col-sm-12 col-lg-1">
            <button class="btn btn-primary w-100" type="submit">Filter</button>
        </div>
    </form>
    <?php if ($query !== ''): ?><a class="small d-inline-block mt-3" href="<?= site_url('payments') ?>">Clear filters</a><?php endif; ?>
</div>

<?php if ($payments === []): ?>
    <div class="empty-state">
        <i class="bi bi-bank" aria-hidden="true"></i>
        <h2 class="h5 fw-bold text-uppercase mb-2">No bank transfer payments found</h2>
        <p class="text-muted mb-0"><?= $query !== '' ? 'Nothing matches these filters.' : 'Payments appear here when customers order with bank transfer.' ?></p>
    </div>
<?php else: ?>
    <div class="table-shell">
        <table class="table align-middle">
            <thead>
                <tr>
                    <th>Order</th>
                    <th>Customer</th>
                    <th class="text-end">Amount</th>
                    <th>Receipt file</th>
                    <th>Uploaded</th>
                    <th>Payment status</th>
                    <th>Order status</th>
                    <th class="text-end">Action</th>
                </tr>
            </thead>
            <tbody>
            <?php foreach ($payments as $p): ?>
                <tr>
                    <td>
                        <a class="fw-semibold text-reset" href="<?= site_url('payments/' . $p['id']) ?>"><?= esc($p['order_number']) ?></a>
                        <div class="small text-muted"><?= esc(date('j M Y', strtotime($p['created_at']))) ?></div>
                    </td>
                    <td class="small">
                        <?= esc($p['customer_name']) ?>
                        <div class="text-muted"><?= esc($p['customer_email']) ?></div>
                    </td>
                    <td class="text-end tabular fw-semibold text-nowrap"><?= esc(money($p['amount'], $p['currency'])) ?></td>
                    <td class="small">
                        <?php if ($p['receipt_id']): ?>
                            <?php $rurl = site_url('payments/' . $p['id'] . '/receipts/' . $p['receipt_id']); ?>
                            <span class="receipt-file">
                                <i class="bi <?= $p['receipt_mime'] === 'application/pdf' ? 'bi-file-earmark-pdf' : 'bi-file-earmark-image' ?>" aria-hidden="true"></i>
                                <a href="<?= $rurl ?>" target="_blank" rel="noopener" class="text-reset"><?= esc(mb_strimwidth($p['receipt_name'], 0, 28, '…')) ?></a>
                                <a href="<?= $rurl ?>?download=1" class="receipt-file__dl" aria-label="Download <?= esc($p['receipt_name'], 'attr') ?>"><i class="bi bi-download" aria-hidden="true"></i></a>
                            </span>
                        <?php else: ?>
                            <span class="text-muted">—</span>
                        <?php endif; ?>
                    </td>
                    <td class="small text-nowrap">
                        <?php if ($p['last_receipt_at']): ?>
                            <?= esc(date('j M Y, g:i A', strtotime($p['last_receipt_at']))) ?>
                            <?php if ((int) $p['receipt_count'] > 1): ?><div class="text-muted"><?= (int) $p['receipt_count'] ?> uploads</div><?php endif; ?>
                        <?php else: ?>
                            <span class="text-muted">None yet</span>
                        <?php endif; ?>
                    </td>
                    <td><span class="order-badge <?= esc(PaymentModel::badgeClass($p['status'])) ?>"><?= esc($p['status']) ?></span></td>
                    <td><span class="order-badge <?= esc(order_badge_class($p['order_status'])) ?>"><?= esc($p['order_status']) ?></span></td>
                    <td class="text-end">
                        <a class="btn btn-sm <?= in_array($p['status'], PaymentModel::NEEDS_REVIEW, true) ? 'btn-primary' : 'btn-light' ?>" href="<?= site_url('payments/' . $p['id']) ?>">
                            <?= in_array($p['status'], PaymentModel::NEEDS_REVIEW, true) ? 'Verify' : 'View' ?>
                        </a>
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
