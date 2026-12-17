<?= $this->extend('layouts/main') ?>
<?= $this->section('content') ?>
<?php
$statusDotClass = static function (?string $status): string {
    return match ($status) {
        'Available' => 'available',
        'Assigned', 'Reserved' => 'assigned',
        'Under Repair', 'Under Maintenance' => 'warning',
        'Damaged', 'Retired' => 'danger',
        default => '',
    };
};
?>
<div class="page-heading">
    <div>
        <div class="page-kicker">ADMINISTRATION</div>
        <h1>INVENTORY REPORTS.</h1>
        <p>Review hardware stock breakdown and export structured CSV reports.</p>
    </div>
    <div class="page-heading__actions">
        <a class="btn btn-primary" href="<?= site_url('reports/csv') ?>">
            <i class="bi bi-download" aria-hidden="true"></i>
            <span>EXPORT CSV</span>
        </a>
    </div>
</div>

<div class="filter-panel">
    <form method="get" action="<?= site_url('reports') ?>" class="row g-3 align-items-end">
        <div class="col-sm-8 col-md-5 col-lg-4">
            <label class="form-label" for="report_status">Filter by status</label>
            <select class="form-select" id="report_status" name="status">
                <option value="">All statuses</option>
                <?php foreach (\App\Models\AssetModel::STATUSES as $option): ?>
                    <option value="<?= esc($option) ?>" <?= $status === $option ? 'selected' : '' ?>><?= esc($option) ?></option>
                <?php endforeach; ?>
            </select>
        </div>
        <div class="col-sm-4 col-md-4 col-lg-3 d-flex gap-2">
            <button class="btn btn-primary flex-grow-1" type="submit">Apply filter</button>
            <?php if ($status !== ''): ?>
                <a class="btn btn-light" href="<?= site_url('reports') ?>">Clear</a>
            <?php endif; ?>
        </div>
    </form>
</div>

<div class="app-card">
    <div class="d-flex justify-content-between align-items-center mb-4">
        <div>
            <h2 class="h5 fw-bold text-uppercase mb-1">Inventory report</h2>
            <p class="text-muted small mb-0"><?= count($assets) ?> record<?= count($assets) === 1 ? '' : 's' ?></p>
        </div>
    </div>
    <?php if (empty($assets)): ?>
        <div class="empty-state empty-state--compact">
            <i class="bi bi-file-earmark-spreadsheet" aria-hidden="true"></i>
            <h3 class="h5 fw-bold text-uppercase mb-2">No records match this status</h3>
            <p class="text-muted mb-3">Adjust the status filter or clear it to view all inventory.</p>
            <?php if ($status !== ''): ?>
                <a class="btn btn-primary" href="<?= site_url('reports') ?>">Clear filter</a>
            <?php endif; ?>
        </div>
    <?php else: ?>
        <div class="table-shell">
            <table class="table align-middle">
                <thead>
                    <tr>
                        <th>Asset tag</th>
                        <th>Hardware</th>
                        <th>Category</th>
                        <th>Status</th>
                        <th>Condition</th>
                        <th>Location</th>
                        <th class="text-end">Cost</th>
                    </tr>
                </thead>
                <tbody>
                <?php foreach ($assets as $asset): ?>
                    <tr>
                        <td class="fw-semibold text-nowrap"><?= esc($asset['asset_tag']) ?></td>
                        <td><?= esc($asset['name']) ?></td>
                        <td><?= esc($asset['category_name'] ?: '—') ?></td>
                        <td>
                            <span class="status-pill">
                                <span class="status-dot <?= esc($statusDotClass($asset['status'])) ?>"></span>
                                <span><?= esc($asset['status']) ?></span>
                            </span>
                        </td>
                        <td><?= esc($asset['condition'] ?: '—') ?></td>
                        <td><?= esc($asset['location'] ?: '—') ?></td>
                        <td class="text-end text-nowrap"><?= $asset['purchase_cost'] !== null ? number_format((float) $asset['purchase_cost'], 2) : '—' ?></td>
                    </tr>
                <?php endforeach; ?>
                </tbody>
            </table>
        </div>
    <?php endif; ?>
</div>
<?= $this->endSection() ?>
