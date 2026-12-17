<?= $this->extend('layouts/main') ?>
<?= $this->section('content') ?>
<div class="page-heading">
    <div>
        <a class="back-link mb-3" href="<?= site_url('admin/staff') ?>">
            <i class="bi bi-arrow-left" aria-hidden="true"></i>
            <span>BACK TO STAFF MANAGEMENT</span>
        </a>
        <div class="page-kicker mt-2">STAFF PROFILE</div>
        <h1><?= esc($staff['name']) ?></h1>
        <p><?= esc($staff['employee_id'] ?: 'Employee ID not set') ?> &middot; <?= esc($staff['department'] ?: 'Department not set') ?></p>
    </div>
    <div class="page-heading__actions">
        <a class="btn btn-primary" href="<?= site_url('admin/staff/' . $staff['id'] . '/edit') ?>">Edit profile</a>
        <a class="btn btn-light" href="<?= site_url('admin/staff/' . $staff['id'] . '/reset-password') ?>">Reset password</a>
        <form
            method="post"
            action="<?= site_url('admin/staff/' . $staff['id'] . '/toggle-status') ?>"
            data-confirm-title="<?= $staff['status'] === 'active' ? 'Deactivate Staff Account' : 'Activate Staff Account' ?>"
            data-confirm-message="Change account status for <?= esc($staff['name'], 'attr') ?>?"
            data-confirm-button="<?= $staff['status'] === 'active' ? 'Deactivate' : 'Activate' ?>"
            data-confirm-variant="<?= $staff['status'] === 'active' ? 'danger' : 'primary' ?>">
            <?= csrf_field() ?>
            <button class="btn <?= $staff['status'] === 'active' ? 'btn-outline-danger' : 'btn-outline-success' ?>" type="submit">
                <?= $staff['status'] === 'active' ? 'Deactivate account' : 'Activate account' ?>
            </button>
        </form>
    </div>
</div>

<div class="row g-4 mb-4">
    <div class="col-lg-4">
        <div class="app-card text-center h-100">
            <span class="profile-avatar profile-avatar--lg mx-auto mb-3"><?= esc(strtoupper(substr($staff['name'], 0, 1))) ?></span>
            <h2 class="h5 fw-bold text-uppercase mb-1"><?= esc($staff['name']) ?></h2>
            <p class="text-muted small mb-3"><?= esc($staff['job_position'] ?: 'Staff member') ?></p>
            <span class="status-pill justify-content-center">
                <span class="status-dot <?= $staff['status'] === 'active' ? 'available' : 'danger' ?>"></span>
                <span><?= esc(ucfirst($staff['status'])) ?></span>
            </span>
        </div>
    </div>
    <div class="col-lg-8">
        <div class="app-card h-100">
            <h2 class="h5 fw-bold text-uppercase mb-4">Profile information</h2>
            <div class="row g-4">
                <div class="col-sm-6"><div class="page-kicker mb-1">Full name</div><div class="fw-semibold"><?= esc($staff['name']) ?></div></div>
                <div class="col-sm-6"><div class="page-kicker mb-1">Employee ID</div><div class="fw-semibold"><?= esc($staff['employee_id'] ?: '—') ?></div></div>
                <div class="col-sm-6"><div class="page-kicker mb-1">Email address</div><div class="fw-semibold"><?= esc($staff['email']) ?></div></div>
                <div class="col-sm-6"><div class="page-kicker mb-1">Phone number</div><div class="fw-semibold"><?= esc($staff['phone'] ?: '—') ?></div></div>
                <div class="col-sm-6"><div class="page-kicker mb-1">Department</div><div class="fw-semibold"><?= esc($staff['department'] ?: '—') ?></div></div>
                <div class="col-sm-6"><div class="page-kicker mb-1">Job position</div><div class="fw-semibold"><?= esc($staff['job_position'] ?: '—') ?></div></div>
                <div class="col-sm-6"><div class="page-kicker mb-1">Account role</div><div class="fw-semibold text-capitalize"><?= esc($staff['role']) ?></div></div>
                <div class="col-sm-6"><div class="page-kicker mb-1">Account status</div><div class="fw-semibold text-capitalize"><?= esc($staff['status']) ?></div></div>
                <div class="col-sm-6"><div class="page-kicker mb-1">Created</div><div class="fw-semibold"><?= esc($staff['created_at']) ?></div></div>
                <div class="col-sm-6"><div class="page-kicker mb-1">Last login</div><div class="fw-semibold"><?= esc($staff['last_login_at'] ?: 'Not recorded') ?></div></div>
            </div>
        </div>
    </div>
</div>

<div class="app-card mb-4">
    <h2 class="h5 fw-bold text-uppercase mb-1">Currently assigned hardware</h2>
    <p class="text-muted small mb-3">Active assignments for this staff member.</p>
    <?php $current = array_values(array_filter($assignments, static fn(array $row): bool => $row['assignment_status'] === 'Assigned')); ?>
    <?php if (empty($current)): ?>
        <div class="empty-state empty-state--compact">
            <i class="bi bi-device-hdd" aria-hidden="true"></i>
            <p class="text-muted mb-0">No hardware is currently assigned.</p>
        </div>
    <?php else: ?>
        <div class="table-shell">
            <table class="table align-middle">
                <thead><tr><th>Asset</th><th>Assigned date</th><th>Expected return</th><th>Assigned by</th><th>Notes</th></tr></thead>
                <tbody>
                <?php foreach ($current as $assignment): ?>
                    <tr>
                        <td><strong><?= esc($assignment['asset_tag']) ?></strong><div class="small text-muted"><?= esc($assignment['asset_name']) ?></div></td>
                        <td class="small text-nowrap"><?= esc($assignment['assigned_date']) ?></td>
                        <td class="small text-nowrap"><?= esc($assignment['expected_return_date'] ?: '—') ?></td>
                        <td><?= esc($assignment['assigned_by_name'] ?: '—') ?></td>
                        <td><?= esc($assignment['notes'] ?: '—') ?></td>
                    </tr>
                <?php endforeach; ?>
                </tbody>
            </table>
        </div>
    <?php endif; ?>
</div>

<div class="row g-4">
    <div class="col-lg-7">
        <div class="app-card h-100">
            <h2 class="h5 fw-bold text-uppercase mb-1">Hardware assignment history</h2>
            <p class="text-muted small mb-3">Complete assignment and return history.</p>
            <?php if (empty($assignments)): ?>
                <div class="empty-state empty-state--compact">
                    <i class="bi bi-arrow-left-right" aria-hidden="true"></i>
                    <p class="text-muted mb-0">No assignment history.</p>
                </div>
            <?php else: ?>
                <div class="table-shell">
                    <table class="table align-middle">
                        <thead><tr><th>Asset</th><th>Assigned</th><th>Returned</th><th>Status</th></tr></thead>
                        <tbody>
                        <?php foreach ($assignments as $assignment): ?>
                            <tr>
                                <td><strong><?= esc($assignment['asset_tag']) ?></strong><div class="small text-muted"><?= esc($assignment['asset_name']) ?></div></td>
                                <td class="small text-nowrap"><?= esc($assignment['assigned_date']) ?></td>
                                <td class="small text-nowrap"><?= esc($assignment['actual_return_date'] ?: '—') ?></td>
                                <td>
                                    <span class="status-pill">
                                        <span class="status-dot <?= $assignment['assignment_status'] === 'Assigned' ? 'assigned' : 'available' ?>"></span>
                                        <span><?= esc($assignment['assignment_status']) ?></span>
                                    </span>
                                </td>
                            </tr>
                        <?php endforeach; ?>
                        </tbody>
                    </table>
                </div>
            <?php endif; ?>
        </div>
    </div>
    <div class="col-lg-5" id="activity">
        <div class="app-card h-100">
            <h2 class="h5 fw-bold text-uppercase mb-1">Recent system activity</h2>
            <p class="text-muted small mb-3">Actions recorded for this staff account.</p>
            <?php if (empty($activity)): ?>
                <div class="empty-state empty-state--compact">
                    <i class="bi bi-clock-history" aria-hidden="true"></i>
                    <p class="text-muted mb-0">No activity recorded.</p>
                </div>
            <?php else: ?>
                <div class="d-grid gap-3">
                    <?php foreach ($activity as $log): ?>
                        <div class="border-bottom pb-3">
                            <div class="d-flex justify-content-between gap-2">
                                <strong><?= esc($log['action']) ?></strong>
                                <span class="small text-muted"><?= esc($log['created_at']) ?></span>
                            </div>
                            <div class="small text-muted"><?= esc($log['description']) ?></div>
                        </div>
                    <?php endforeach; ?>
                </div>
            <?php endif; ?>
        </div>
    </div>
</div>
<?= $this->endSection() ?>
