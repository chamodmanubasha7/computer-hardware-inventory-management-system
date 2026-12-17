<?= $this->extend('layouts/main') ?>
<?= $this->section('content') ?>
<div class="page-heading">
    <div>
        <a class="back-link mb-3" href="<?= site_url('admin/users') ?>">
            <i class="bi bi-arrow-left" aria-hidden="true"></i>
            <span>BACK TO USER MANAGEMENT</span>
        </a>
        <div class="page-kicker mt-2">ACCOUNT PROFILE</div>
        <h1><?= esc($user['name']) ?></h1>
        <p><?= esc(ucfirst($user['role'])) ?> account &middot; <?= esc($user['email']) ?></p>
    </div>
    <?php if ($user['status'] !== 'deleted' && $user['role'] === 'user'): ?>
        <div class="page-heading__actions">
            <a class="btn btn-primary" href="<?= site_url('admin/users/' . $user['id'] . '/edit') ?>">Edit account</a>
        </div>
    <?php endif; ?>
</div>

<div class="row g-4 mb-4">
    <div class="col-lg-4">
        <div class="app-card text-center h-100">
            <span class="profile-avatar profile-avatar--lg mx-auto mb-3"><?= esc(strtoupper(substr($user['name'], 0, 1))) ?></span>
            <p class="mb-3"><span class="role-badge role-badge--<?= esc($user['role']) ?>"><?= esc(ucfirst($user['role'])) ?></span></p>
            <span class="status-pill justify-content-center">
                <span class="status-dot <?= $user['status'] === 'active' ? 'available' : ($user['status'] === 'deleted' ? 'danger' : 'warning') ?>"></span>
                <span><?= esc(ucfirst($user['status'])) ?></span>
            </span>
        </div>
    </div>
    <div class="col-lg-8">
        <div class="app-card h-100">
            <h2 class="h5 fw-bold text-uppercase mb-4">Account information</h2>
            <div class="row g-4">
                <div class="col-sm-6"><div class="page-kicker mb-1">User ID</div><div class="fw-semibold">#<?= (int) $user['id'] ?></div></div>
                <div class="col-sm-6"><div class="page-kicker mb-1">Phone</div><div class="fw-semibold"><?= esc($user['phone'] ?: '—') ?></div></div>
                <div class="col-sm-6"><div class="page-kicker mb-1">Registration date</div><div class="fw-semibold"><?= esc($user['created_at']) ?></div></div>
                <div class="col-sm-6"><div class="page-kicker mb-1">Last login</div><div class="fw-semibold"><?= esc($user['last_login_at'] ?: 'Not recorded') ?></div></div>
            </div>
        </div>
    </div>
</div>

<div class="row g-4">
    <div class="col-lg-7">
        <div class="app-card h-100">
            <h2 class="h5 fw-bold text-uppercase mb-1">Hardware assignment history</h2>
            <p class="text-muted small mb-3">Preserved assignment and return records.</p>
            <?php if (empty($assignments)): ?>
                <div class="empty-state empty-state--compact">
                    <i class="bi bi-arrow-left-right" aria-hidden="true"></i>
                    <p class="text-muted mb-0">No hardware assignment history.</p>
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
    <div class="col-lg-5">
        <div class="app-card h-100">
            <h2 class="h5 fw-bold text-uppercase mb-1">Recent account activity</h2>
            <p class="text-muted small mb-3">Latest actions associated with this account.</p>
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
