<?= $this->extend('layouts/main') ?>
<?= $this->section('content') ?>
<?php $hasFilters = $from !== '' || $to !== ''; ?>
<div class="page-heading">
    <div>
        <div class="page-kicker">ADMINISTRATION</div>
        <h1>SYSTEM ACTIVITY.</h1>
        <p>Transparency and accountability across your inventory operations.</p>
    </div>
    <div class="page-heading__actions">
        <a class="btn btn-primary" href="<?= site_url('audit/csv') ?>">
            <i class="bi bi-download" aria-hidden="true"></i>
            <span>EXPORT CSV</span>
        </a>
    </div>
</div>

<div class="filter-panel">
    <form method="get" action="<?= site_url('audit') ?>" class="row g-3 align-items-end">
        <div class="col-sm-6 col-lg-4">
            <label class="form-label" for="audit_from">From date</label>
            <input type="date" id="audit_from" name="from" class="form-control" value="<?= esc($from) ?>">
        </div>
        <div class="col-sm-6 col-lg-4">
            <label class="form-label" for="audit_to">To date</label>
            <input type="date" id="audit_to" name="to" class="form-control" value="<?= esc($to) ?>">
        </div>
        <div class="col-lg-4 d-flex gap-2">
            <button class="btn btn-primary flex-grow-1" type="submit">Apply filter</button>
            <?php if ($hasFilters): ?>
                <a class="btn btn-light" href="<?= site_url('audit') ?>">Clear</a>
            <?php endif; ?>
        </div>
    </form>
</div>

<div class="app-card">
    <div class="d-flex flex-wrap justify-content-between align-items-center gap-2 mb-4">
        <div>
            <h2 class="h5 fw-bold text-uppercase mb-1">Activity log</h2>
            <p class="text-muted small mb-0">Showing <?= count($logs) ?> event<?= count($logs) === 1 ? '' : 's' ?> (up to 250 latest)</p>
        </div>
    </div>
    <?php if (empty($logs)): ?>
        <div class="empty-state empty-state--compact">
            <i class="bi bi-clock-history" aria-hidden="true"></i>
            <h3 class="h5 fw-bold text-uppercase mb-2">No activity found</h3>
            <p class="text-muted mb-3">Try selecting a wider date range.</p>
            <?php if ($hasFilters): ?>
                <a class="btn btn-primary" href="<?= site_url('audit') ?>">Clear filter</a>
            <?php endif; ?>
        </div>
    <?php else: ?>
        <div class="table-shell">
            <table class="table align-middle">
                <thead>
                    <tr>
                        <th>Date and time</th>
                        <th>User</th>
                        <th>Action</th>
                        <th>Module</th>
                        <th>Description</th>
                        <th>IP address</th>
                    </tr>
                </thead>
                <tbody>
                <?php foreach ($logs as $log): ?>
                    <tr>
                        <td class="text-nowrap small text-muted"><?= esc($log['created_at']) ?></td>
                        <td>
                            <div class="fw-semibold"><?= esc($log['user_name'] ?: 'Unknown') ?></div>
                            <div class="small text-muted"><?= esc($log['user_email'] ?: '') ?></div>
                        </td>
                        <td><span class="badge text-bg-light"><?= esc($log['action']) ?></span></td>
                        <td class="text-nowrap"><?= esc($log['entity_type']) ?> #<?= esc($log['entity_id'] ?? '—') ?></td>
                        <td><?= esc($log['description']) ?></td>
                        <td class="small text-muted text-nowrap"><?= esc($log['ip_address'] ?: '—') ?></td>
                    </tr>
                <?php endforeach; ?>
                </tbody>
            </table>
        </div>
    <?php endif; ?>
</div>
<?= $this->endSection() ?>
