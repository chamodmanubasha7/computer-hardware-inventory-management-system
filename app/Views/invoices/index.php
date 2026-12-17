<?= $this->extend('layouts/main') ?>
<?= $this->section('content') ?>
<?php
use App\Models\InvoiceModel;
use App\Models\OrderModel;

$query = http_build_query(array_filter($filters, static fn ($v) => $v !== ''));
?>
<div class="page-heading">
    <div>
        <div class="page-kicker">SALES</div>
        <h1>INVOICES.</h1>
        <p>Every order gets an invoice when it is placed. Payment status follows the order and its verified payment.</p>
    </div>
</div>

<div class="stat-grid mb-4">
    <a class="stat-card" href="<?= site_url('invoices') ?>">
        <div class="stat-card-label">ALL INVOICES</div>
        <div class="stat-card-value"><?= $summary['total'] ?></div>
        <div class="stat-card-meta">ISSUED SO FAR</div>
    </a>
    <a class="stat-card" href="<?= site_url('invoices') ?>?payment_status=unpaid">
        <div class="stat-card-label">UNPAID</div>
        <div class="stat-card-value text-primary"><?= $summary['unpaid'] ?></div>
        <div class="stat-card-meta">AWAITING OR BEING VERIFIED</div>
    </a>
    <a class="stat-card" href="<?= site_url('invoices') ?>?payment_status=paid">
        <div class="stat-card-label">PAID</div>
        <div class="stat-card-value text-success"><?= $summary['paid'] ?></div>
        <div class="stat-card-meta">VERIFIED OR COLLECTED</div>
    </a>
    <a class="stat-card" href="<?= site_url('invoices') ?>?status=closed">
        <div class="stat-card-label">CANCELLED / REFUNDED</div>
        <div class="stat-card-value"><?= $summary['closed'] ?></div>
        <div class="stat-card-meta">KEPT FOR THE RECORD</div>
    </a>
</div>

<div class="filter-panel">
    <form method="get" action="<?= site_url('invoices') ?>" class="row g-3 align-items-end">
        <div class="col-lg-3">
            <label class="form-label" for="inv_q">Search</label>
            <div class="input-group">
                <span class="input-group-text"><i class="bi bi-search" aria-hidden="true"></i></span>
                <input class="form-control" id="inv_q" type="search" name="q" value="<?= esc($filters['q']) ?>" placeholder="Invoice no., order no. or customer">
            </div>
        </div>
        <div class="col-sm-6 col-lg-2">
            <label class="form-label" for="inv_ps">Payment status</label>
            <select class="form-select" id="inv_ps" name="payment_status">
                <option value="">All</option>
                <option value="unpaid" <?= $filters['payment_status'] === 'unpaid' ? 'selected' : '' ?>>Unpaid (open invoices)</option>
                <option value="paid" <?= $filters['payment_status'] === 'paid' ? 'selected' : '' ?>>Paid (open invoices)</option>
                <?php foreach (InvoiceModel::PAYMENT_STATUSES as $status): ?>
                    <option value="<?= esc($status) ?>" <?= $filters['payment_status'] === $status ? 'selected' : '' ?>><?= esc($status) ?></option>
                <?php endforeach; ?>
            </select>
        </div>
        <div class="col-sm-6 col-lg-2">
            <label class="form-label" for="inv_st">Invoice status</label>
            <select class="form-select" id="inv_st" name="status">
                <option value="">All</option>
                <option value="closed" <?= $filters['status'] === 'closed' ? 'selected' : '' ?>>Cancelled or refunded</option>
                <?php foreach (InvoiceModel::STATUSES as $status): ?>
                    <option value="<?= esc($status) ?>" <?= $filters['status'] === $status ? 'selected' : '' ?>><?= esc($status) ?></option>
                <?php endforeach; ?>
            </select>
        </div>
        <div class="col-6 col-sm-4 col-lg-2">
            <label class="form-label" for="inv_from">From</label>
            <input class="form-control" id="inv_from" type="date" name="from" value="<?= esc($filters['from']) ?>">
        </div>
        <div class="col-6 col-sm-4 col-lg-2">
            <label class="form-label" for="inv_to">To</label>
            <input class="form-control" id="inv_to" type="date" name="to" value="<?= esc($filters['to']) ?>">
        </div>
        <div class="col-sm-4 col-lg-1">
            <button class="btn btn-primary w-100" type="submit">Filter</button>
        </div>
    </form>
    <?php if ($query !== ''): ?><a class="small d-inline-block mt-3" href="<?= site_url('invoices') ?>">Clear filters</a><?php endif; ?>
</div>

<?php if ($invoices === []): ?>
    <div class="empty-state">
        <i class="bi bi-file-earmark-text" aria-hidden="true"></i>
        <h2 class="h5 fw-bold text-uppercase mb-2">No invoices found</h2>
        <p class="text-muted mb-0"><?= $query !== '' ? 'Nothing matches these filters.' : 'Invoices appear here as customers place orders.' ?></p>
    </div>
<?php else: ?>
    <div class="table-shell">
        <table class="table align-middle">
            <thead>
                <tr>
                    <th>Invoice</th>
                    <th>Order</th>
                    <th>Customer</th>
                    <th class="text-end">Total</th>
                    <th>Method</th>
                    <th>Payment status</th>
                    <th>Invoice</th>
                    <th class="text-end">Actions</th>
                </tr>
            </thead>
            <tbody>
            <?php foreach ($invoices as $inv): ?>
                <?php $url = site_url('invoices/' . $inv['invoice_number']); ?>
                <tr>
                    <td class="text-nowrap">
                        <a class="fw-semibold text-reset" href="<?= $url ?>"><?= esc($inv['invoice_number']) ?></a>
                        <div class="small text-muted"><?= esc(date('j M Y', strtotime($inv['invoice_date']))) ?></div>
                    </td>
                    <td class="small text-nowrap"><a class="text-reset" href="<?= site_url('orders/' . $inv['order_id']) ?>"><?= esc($inv['order_number']) ?></a></td>
                    <td class="small">
                        <?= esc($inv['customer_name']) ?>
                        <div class="text-muted"><?= esc($inv['customer_email']) ?></div>
                    </td>
                    <td class="text-end tabular fw-semibold text-nowrap"><?= esc(money($inv['total_amount'], $inv['currency'])) ?></td>
                    <td class="small text-nowrap"><?= esc(OrderModel::PAYMENT_METHODS[$inv['payment_method']] ?? $inv['payment_method']) ?></td>
                    <td><span class="order-badge <?= esc(InvoiceModel::paymentBadgeClass($inv['payment_status'])) ?>"><?= esc($inv['payment_status']) ?></span></td>
                    <td><span class="order-badge <?= esc(InvoiceModel::statusBadgeClass($inv['status'])) ?>"><?= esc($inv['status']) ?></span></td>
                    <td class="text-end text-nowrap">
                        <a class="btn btn-sm btn-light" href="<?= $url ?>">View</a>
                        <a class="btn btn-sm btn-light" href="<?= $url ?>/pdf" aria-label="Download PDF of <?= esc($inv['invoice_number'], 'attr') ?>" title="Download PDF"><i class="bi bi-download" aria-hidden="true"></i></a>
                        <a class="btn btn-sm btn-light" href="<?= $url ?>/print" target="_blank" rel="noopener" aria-label="Print <?= esc($inv['invoice_number'], 'attr') ?>" title="Print"><i class="bi bi-printer" aria-hidden="true"></i></a>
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
