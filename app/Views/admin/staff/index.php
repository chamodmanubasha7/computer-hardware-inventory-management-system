<?= $this->extend('layouts/main') ?>
<?= $this->section('content') ?>
<?php
$hasFilters = $q !== '' || $selectedDepartment !== '' || $selectedStatus !== '' || $from !== '' || $to !== '';
$totalStaff = isset($pager) && $pager ? (int) $pager->getTotal() : count($staff);
?>
<div class="page-heading">
    <div>
        <div class="page-kicker">ADMINISTRATION</div>
        <h1>STAFF MANAGEMENT.</h1>
        <p>Manage employees authorized to operate the hardware inventory system.</p>
    </div>
    <div class="page-heading__actions">
        <a class="btn btn-primary" href="<?= site_url('admin/staff/create') ?>">
            <i class="bi bi-person-plus" aria-hidden="true"></i>
            <span>ADD NEW STAFF</span>
        </a>
    </div>
</div>

<div class="filter-panel">
    <form method="get" action="<?= site_url('admin/staff') ?>" class="row g-3 align-items-end">
        <div class="col-lg-4">
            <label class="form-label" for="staff_q">Search staff</label>
            <div class="input-group">
                <span class="input-group-text"><i class="bi bi-search" aria-hidden="true"></i></span>
                <input class="form-control" id="staff_q" type="search" name="q" value="<?= esc($q) ?>" placeholder="Name, email, employee ID, or department">
            </div>
        </div>
        <div class="col-sm-6 col-lg-2">
            <label class="form-label" for="staff_department">Department</label>
            <select class="form-select" id="staff_department" name="department">
                <option value="">All departments</option>
                <?php foreach ($departments as $option): ?>
                    <option value="<?= esc($option) ?>" <?= $selectedDepartment === $option ? 'selected' : '' ?>><?= esc($option) ?></option>
                <?php endforeach; ?>
            </select>
        </div>
        <div class="col-sm-6 col-lg-2">
            <label class="form-label" for="staff_status">Status</label>
            <select class="form-select" id="staff_status" name="status">
                <option value="">All statuses</option>
                <option value="active" <?= $selectedStatus === 'active' ? 'selected' : '' ?>>Active</option>
                <option value="inactive" <?= $selectedStatus === 'inactive' ? 'selected' : '' ?>>Inactive</option>
            </select>
        </div>
        <div class="col-sm-6 col-lg-2">
            <label class="form-label" for="staff_from">From date</label>
            <input type="date" class="form-control" id="staff_from" name="from" value="<?= esc($from) ?>">
        </div>
        <div class="col-sm-6 col-lg-2">
            <label class="form-label" for="staff_to">To date</label>
            <input type="date" class="form-control" id="staff_to" name="to" value="<?= esc($to) ?>">
        </div>
        <div class="col-12 d-flex flex-wrap gap-2">
            <button class="btn btn-primary" type="submit">Apply filters</button>
            <?php if ($hasFilters): ?>
                <a class="btn btn-light" href="<?= site_url('admin/staff') ?>">Clear</a>
            <?php endif; ?>
        </div>
    </form>
</div>

<div class="app-card">
    <div class="d-flex flex-wrap justify-content-between align-items-center gap-3 mb-4">
        <div>
            <h2 class="h5 fw-bold text-uppercase mb-1">Staff accounts</h2>
            <p class="text-muted small mb-0"><?= number_format($totalStaff) ?> staff account<?= $totalStaff === 1 ? '' : 's' ?></p>
        </div>
        <div class="d-flex flex-wrap gap-2">
            <a class="btn btn-light btn-sm <?= $sort === 'name' ? 'active' : '' ?>" href="<?= site_url('admin/staff') . '?' . http_build_query(['q' => $q, 'department' => $selectedDepartment, 'status' => $selectedStatus, 'from' => $from, 'to' => $to, 'sort' => 'name', 'direction' => $direction === 'ASC' ? 'desc' : 'asc']) ?>">Sort by name</a>
            <a class="btn btn-light btn-sm <?= $sort === 'created_at' ? 'active' : '' ?>" href="<?= site_url('admin/staff') . '?' . http_build_query(['q' => $q, 'department' => $selectedDepartment, 'status' => $selectedStatus, 'from' => $from, 'to' => $to, 'sort' => 'created_at', 'direction' => $direction === 'ASC' ? 'desc' : 'asc']) ?>">Sort by date</a>
        </div>
    </div>

    <?php if (empty($staff)): ?>
        <div class="empty-state empty-state--compact">
            <i class="bi bi-person-badge" aria-hidden="true"></i>
            <h3 class="h5 fw-bold text-uppercase mb-2">No staff found</h3>
            <p class="text-muted mb-3">Try another search or add a new staff account.</p>
            <?php if ($hasFilters): ?>
                <a class="btn btn-primary" href="<?= site_url('admin/staff') ?>">Reset filters</a>
            <?php endif; ?>
        </div>
    <?php else: ?>
        <div class="table-shell">
            <table class="table align-middle">
                <thead>
                    <tr>
                        <th>ID</th>
                        <th>Employee ID</th>
                        <th>Staff member</th>
                        <th>Phone</th>
                        <th>Department</th>
                        <th>Position</th>
                        <th>Status</th>
                        <th>Registered</th>
                        <th class="text-end">Actions</th>
                    </tr>
                </thead>
                <tbody>
                <?php foreach ($staff as $person): ?>
                    <tr>
                        <td class="text-muted text-nowrap">#<?= (int) $person['id'] ?></td>
                        <td class="fw-semibold text-nowrap"><?= esc($person['employee_id'] ?: '—') ?></td>
                        <td>
                            <div class="d-flex align-items-center gap-2">
                                <span class="profile-avatar"><?= esc(strtoupper(substr($person['name'], 0, 1))) ?></span>
                                <div>
                                    <div class="fw-semibold"><?= esc($person['name']) ?></div>
                                    <div class="small text-muted"><?= esc($person['email']) ?></div>
                                </div>
                            </div>
                        </td>
                        <td class="text-nowrap"><?= esc($person['phone'] ?: '—') ?></td>
                        <td><?= esc($person['department'] ?: '—') ?></td>
                        <td><?= esc($person['job_position'] ?: '—') ?></td>
                        <td>
                            <span class="status-pill">
                                <span class="status-dot <?= $person['status'] === 'active' ? 'available' : 'danger' ?>"></span>
                                <span><?= esc(ucfirst($person['status'])) ?></span>
                            </span>
                        </td>
                        <td class="small text-muted text-nowrap"><?= esc($person['created_at']) ?></td>
                        <td class="text-end">
                            <div class="table-actions">
                                <a class="btn btn-light btn-sm" href="<?= site_url('admin/staff/' . $person['id']) ?>">View</a>
                                <a class="btn btn-light btn-sm" href="<?= site_url('admin/staff/' . $person['id'] . '/edit') ?>">Edit</a>
                                <a class="btn btn-light btn-sm" href="<?= site_url('admin/staff/' . $person['id'] . '/reset-password') ?>">Reset</a>
                                <form
                                    class="d-inline"
                                    method="post"
                                    action="<?= site_url('admin/staff/' . $person['id'] . '/toggle-status') ?>"
                                    data-confirm-title="<?= $person['status'] === 'active' ? 'Deactivate Staff Account' : 'Activate Staff Account' ?>"
                                    data-confirm-message="Change account status for <?= esc($person['name'], 'attr') ?>?"
                                    data-confirm-button="<?= $person['status'] === 'active' ? 'Deactivate' : 'Activate' ?>"
                                    data-confirm-variant="<?= $person['status'] === 'active' ? 'danger' : 'primary' ?>">
                                    <?= csrf_field() ?>
                                    <button class="btn btn-light btn-sm <?= $person['status'] === 'active' ? 'text-danger' : 'text-success' ?>" type="submit">
                                        <?= $person['status'] === 'active' ? 'Deactivate' : 'Activate' ?>
                                    </button>
                                </form>
                                <button
                                    class="btn btn-light btn-sm text-danger"
                                    type="button"
                                    data-bs-toggle="modal"
                                    data-bs-target="#deleteAccountModal"
                                    data-delete-account="<?= site_url('admin/staff/' . $person['id'] . '/delete') ?>"
                                    data-delete-name="<?= esc($person['name'], 'attr') ?>">Delete</button>
                            </div>
                        </td>
                    </tr>
                <?php endforeach; ?>
                </tbody>
            </table>
        </div>
        <?php if (isset($pager) && $pager->getPageCount() > 1): ?>
            <div class="pager-wrap"><?= $pager->links() ?></div>
        <?php endif; ?>
    <?php endif; ?>
</div>

<div class="modal fade" id="deleteAccountModal" tabindex="-1" aria-labelledby="deleteAccountModalLabel" aria-hidden="true">
    <div class="modal-dialog modal-dialog-centered">
        <div class="modal-content">
            <form id="deleteAccountForm" method="post">
                <?= csrf_field() ?>
                <div class="modal-header">
                    <h2 class="modal-title" id="deleteAccountModalLabel">Delete Staff Account?</h2>
                    <button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Close"></button>
                </div>
                <div class="modal-body">
                    <p class="small text-muted">Are you sure you want to delete <strong id="deleteAccountName" class="text-dark"></strong>? The staff account will no longer be able to access the system.</p>
                    <label class="form-label" for="deleteAdminPassword">Your current administrator password *</label>
                    <input class="form-control" id="deleteAdminPassword" name="password" type="password" autocomplete="current-password" required>
                </div>
                <div class="modal-footer">
                    <button type="button" class="btn btn-light" data-bs-dismiss="modal">Cancel</button>
                    <button type="submit" class="btn btn-danger">Delete Account</button>
                </div>
            </form>
        </div>
    </div>
</div>
<?= $this->endSection() ?>
