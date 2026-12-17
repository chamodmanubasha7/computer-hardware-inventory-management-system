<?= $this->extend('layouts/main') ?>
<?= $this->section('content') ?>
<?php
$isAdmin = session()->get('role') === 'admin';
$query = http_build_query(array_filter($filters, static fn ($v) => $v !== ''));
$hasFilters = $query !== '';
?>
<div class="page-heading">
    <div>
        <div class="page-kicker">STORE</div>
        <h1>ORDERS.</h1>
        <p>Customer orders from the online store.</p>
    </div>
    <?php if ($isAdmin): ?>
        <div class="page-heading__actions">
            <a class="btn btn-light" href="<?= site_url('orders/export') . ($query !== '' ? '?' . $query : '') ?>"><i class="bi bi-download" aria-hidden="true"></i> Export CSV</a>
        </div>
    <?php endif; ?>
</div>

<div class="stat-grid mb-4">
    <?php foreach (\App\Models\OrderModel::ORDER_STATUSES as $status): ?>
        <a class="stat-card" href="<?= site_url('orders') ?>?status=<?= urlencode($status) ?>">
            <div class="stat-card-label"><?= esc(strtoupper($status)) ?></div>
            <div class="stat-card-value"><?= number_format((int) ($counts[$status] ?? 0)) ?></div>
        </a>
    <?php endforeach; ?>
</div>

<div class="filter-panel">
    <form method="get" action="<?= site_url('orders') ?>" class="row g-3 align-items-end">
        <div class="col-lg-3">
            <label class="form-label" for="order_q">Search</label>
            <input class="form-control" id="order_q" type="search" name="q" value="<?= esc($filters['q']) ?>" placeholder="Order number, name, email or phone">
        </div>
        <div class="col-sm-6 col-lg-2">
            <label class="form-label" for="order_status">Order status</label>
            <select class="form-select" id="order_status" name="status">
                <option value="">All</option>
                <?php foreach (\App\Models\OrderModel::ORDER_STATUSES as $status): ?>
                    <option value="<?= esc($status) ?>" <?= $filters['status'] === $status ? 'selected' : '' ?>><?= esc($status) ?></option>
                <?php endforeach; ?>
            </select>
        </div>
        <div class="col-sm-6 col-lg-2">
            <label class="form-label" for="order_payment">Payment</label>
            <select class="form-select" id="order_payment" name="payment">
                <option value="">All</option>
                <?php foreach (\App\Models\OrderModel::PAYMENT_STATUSES as $status): ?>
                    <option value="<?= esc($status) ?>" <?= $filters['payment'] === $status ? 'selected' : '' ?>><?= esc($status) ?></option>
                <?php endforeach; ?>
            </select>
        </div>
        <div class="col-sm-6 col-lg-2">
            <label class="form-label" for="order_from">From</label>
            <input class="form-control" id="order_from" type="date" name="from" value="<?= esc($filters['from']) ?>">
        </div>
        <div class="col-sm-6 col-lg-2">
            <label class="form-label" for="order_to">To</label>
            <input class="form-control" id="order_to" type="date" name="to" value="<?= esc($filters['to']) ?>">
        </div>
        <div class="col-lg-1 d-flex gap-2">
            <button class="btn btn-primary flex-grow-1" type="submit">Filter</button>
        </div>
    </form>
    <?php if ($hasFilters): ?>
        <a class="small d-inline-block mt-3" href="<?= site_url('orders') ?>">Clear filters</a>
    <?php endif; ?>
</div>

<?php if ($orders === []): ?>
    <div class="empty-state">
        <i class="bi bi-receipt" aria-hidden="true"></i>
        <h2 class="h5 fw-bold text-uppercase mb-2">No orders found</h2>
        <p class="text-muted mb-0"><?= $hasFilters ? 'No orders match these filters.' : 'Orders placed in the store will appear here.' ?></p>
    </div>
<?php else: ?>
    <div class="table-shell">
        <table class="table align-middle">
            <thead>
                <tr>
                    <th>Order</th>
                    <th>Customer</th>
                    <th>Items</th>
                    <th>Total</th>
                    <th>Payment</th>
                    <th>Status</th>
                    <th class="text-end">Action</th>
                </tr>
            </thead>
            <tbody>
            <?php foreach ($orders as $order): ?>
                <tr>
                    <td>
                        <div class="fw-semibold text-nowrap"><?= esc($order['order_number']) ?></div>
                        <div class="small text-muted"><?= esc(date('j M Y, g:i A', strtotime($order['created_at']))) ?></div>
                    </td>
                    <td>
                        <div><?= esc($order['customer_name']) ?></div>
                        <div class="small text-muted"><?= esc($order['delivery_city']) ?></div>
                    </td>
                    <td><?= (int) $order['item_count'] ?></td>
                    <td class="text-nowrap fw-semibold"><?= esc(money($order['total_amount'], $order['currency'])) ?></td>
                    <td>
                        <span class="order-badge <?= esc(order_badge_class($order['payment_status'])) ?>"><?= esc($order['payment_status']) ?></span>
                        <div class="small text-muted mt-1"><?= esc(\App\Models\OrderModel::PAYMENT_METHODS[$order['payment_method']] ?? $order['payment_method']) ?></div>
                    </td>
                    <td><span class="order-badge <?= esc(order_badge_class($order['order_status'])) ?>"><?= esc($order['order_status']) ?></span></td>
                    <td class="text-end"><a class="btn btn-light btn-sm" href="<?= site_url('orders/' . $order['id']) ?>">Manage</a></td>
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
