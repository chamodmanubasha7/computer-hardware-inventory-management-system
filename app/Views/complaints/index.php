<?= $this->extend('layouts/main') ?>
<?= $this->section('content') ?>
<?php
use App\Libraries\Complaints;

$count = static fn (string $s): int => (int) ($counts[$s] ?? 0);
$active = $count(Complaints::OPEN) + $count(Complaints::IN_PROGRESS) + $count(Complaints::AWAITING_CUSTOMER);
?>
<div class="page-heading">
    <div>
        <div class="page-kicker">CUSTOMER CARE</div>
        <h1>COMPLAINTS.</h1>
        <p>Customer complaints with their full history. Respond, update the status and record how each was resolved.</p>
    </div>
</div>

<div class="stat-grid mb-4">
    <a class="stat-card" href="<?= site_url('complaints') ?>?status=active"><div class="stat-card-label">ACTIVE</div><div class="stat-card-value text-danger"><?= $active ?></div><div class="stat-card-meta">OPEN, IN PROGRESS OR AWAITING CUSTOMER</div></a>
    <a class="stat-card" href="<?= site_url('complaints') ?>?status=Open"><div class="stat-card-label">OPEN</div><div class="stat-card-value"><?= $count(Complaints::OPEN) ?></div><div class="stat-card-meta">NEEDS A RESPONSE</div></a>
    <a class="stat-card" href="<?= site_url('complaints') ?>?status=Resolved"><div class="stat-card-label">RESOLVED</div><div class="stat-card-value text-success"><?= $count(Complaints::RESOLVED) ?></div><div class="stat-card-meta">RESOLUTION RECORDED</div></a>
    <a class="stat-card" href="<?= site_url('complaints') ?>?status=Closed"><div class="stat-card-label">CLOSED</div><div class="stat-card-value"><?= $count(Complaints::CLOSED) ?></div><div class="stat-card-meta">NO FURTHER ACTION</div></a>
</div>

<form method="get" action="<?= site_url('complaints') ?>" class="app-card mb-4">
    <div class="row g-2 align-items-end">
        <div class="col-md-4"><label class="form-label" for="q">Search</label><input class="form-control" id="q" name="q" value="<?= esc($filters['q']) ?>" placeholder="Reference, subject, customer or order"></div>
        <div class="col-md-3"><label class="form-label" for="status">Status</label>
            <select class="form-select" id="status" name="status">
                <option value="">All</option>
                <option value="active" <?= $filters['status'] === 'active' ? 'selected' : '' ?>>Active</option>
                <?php foreach (Complaints::STATUSES as $s): ?><option value="<?= esc($s) ?>" <?= $filters['status'] === $s ? 'selected' : '' ?>><?= esc($s) ?></option><?php endforeach; ?>
            </select>
        </div>
        <div class="col-md-3"><label class="form-label" for="category">Category</label>
            <select class="form-select" id="category" name="category">
                <option value="">All</option>
                <?php foreach (Complaints::CATEGORIES as $cat): ?><option value="<?= esc($cat) ?>" <?= $filters['category'] === $cat ? 'selected' : '' ?>><?= esc($cat) ?></option><?php endforeach; ?>
            </select>
        </div>
        <div class="col-md-2"><button class="btn btn-primary w-100" type="submit">Filter</button></div>
    </div>
</form>

<div class="app-card">
    <?php if ($complaints === []): ?>
        <p class="text-muted mb-0">No complaints match.</p>
    <?php else: ?>
        <div class="table-responsive">
            <table class="table align-middle mb-0">
                <thead><tr><th scope="col">Reference</th><th scope="col">Customer</th><th scope="col">Subject</th><th scope="col">Category</th><th scope="col">Order</th><th scope="col">Status</th><th scope="col">Updated</th></tr></thead>
                <tbody>
                    <?php foreach ($complaints as $c): ?>
                        <tr>
                            <td class="text-nowrap"><a href="<?= site_url('complaints/' . $c['reference']) ?>"><?= esc($c['reference']) ?></a></td>
                            <td><?= esc($c['user_name']) ?></td>
                            <td><?= esc($c['subject']) ?></td>
                            <td><?= esc($c['category']) ?></td>
                            <td class="text-nowrap"><?= esc($c['order_number'] ?? '—') ?></td>
                            <td><span class="order-badge <?= Complaints::badgeClass($c['status']) ?>"><?= esc($c['status']) ?></span></td>
                            <td class="text-nowrap"><?= esc(date('d M Y H:i', strtotime($c['updated_at']))) ?></td>
                        </tr>
                    <?php endforeach; ?>
                </tbody>
            </table>
        </div>
    <?php endif; ?>
</div>
<?= $this->endSection() ?>
