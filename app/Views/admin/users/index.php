<?= $this->extend('layouts/main') ?>
<?= $this->section('content') ?>
<?php
$hasFilters = $q !== '' || $selectedStatus !== '' || $selectedRole !== '' || $from !== '' || $to !== '';
$totalUsers = isset($pager) && $pager ? (int) $pager->getTotal() : count($users);
?>
<div class="page-heading">
    <div>
        <div class="page-kicker">ADMINISTRATION</div>
        <h1>USER MANAGEMENT.</h1>
        <p>Manage user, staff and administrator accounts, including their roles.</p>
    </div>
    <div class="page-heading__actions">
        <a class="btn btn-primary" href="<?= site_url('users/create') ?>">
            <i class="bi bi-person-plus" aria-hidden="true"></i>
            <span>CREATE USER</span>
        </a>
    </div>
</div>

<div class="filter-panel">
    <form method="get" action="<?= site_url('admin/users') ?>" class="row g-3 align-items-end">
        <div class="col-lg-4">
            <label class="form-label" for="user_q">Search users</label>
            <div class="input-group">
                <span class="input-group-text"><i class="bi bi-search" aria-hidden="true"></i></span>
                <input class="form-control" id="user_q" type="search" name="q" value="<?= esc($q) ?>" placeholder="Name, email, or user ID">
            </div>
        </div>
        <div class="col-sm-6 col-lg-2">
            <label class="form-label" for="user_role">Role</label>
            <select class="form-select" id="user_role" name="role">
                <option value="">All roles</option>
                <?php foreach ($roles as $roleValue => $roleLabel): ?>
                    <option value="<?= esc($roleValue) ?>" <?= $selectedRole === $roleValue ? 'selected' : '' ?>><?= esc($roleLabel) ?></option>
                <?php endforeach; ?>
            </select>
        </div>
        <div class="col-sm-6 col-lg-2">
            <label class="form-label" for="user_status">Status</label>
            <select class="form-select" id="user_status" name="status">
                <option value="">Active &amp; inactive</option>
                <option value="active" <?= $selectedStatus === 'active' ? 'selected' : '' ?>>Active</option>
                <option value="inactive" <?= $selectedStatus === 'inactive' ? 'selected' : '' ?>>Inactive</option>
                <option value="deleted" <?= $selectedStatus === 'deleted' ? 'selected' : '' ?>>Deleted</option>
            </select>
        </div>
        <div class="col-sm-6 col-lg-2">
            <label class="form-label" for="user_from">Registered from</label>
            <input type="date" class="form-control" id="user_from" name="from" value="<?= esc($from) ?>">
        </div>
        <div class="col-sm-6 col-lg-2">
            <label class="form-label" for="user_to">Registered to</label>
            <input type="date" class="form-control" id="user_to" name="to" value="<?= esc($to) ?>">
        </div>
        <div class="col-sm-6 col-lg-2">
            <label class="form-label" for="user_sort">Sort by</label>
            <select class="form-select" id="user_sort" name="sort">
                <option value="created_at" <?= $sort === 'created_at' ? 'selected' : '' ?>>Registration date</option>
                <option value="name" <?= $sort === 'name' ? 'selected' : '' ?>>Name</option>
                <option value="email" <?= $sort === 'email' ? 'selected' : '' ?>>Email</option>
                <option value="role" <?= $sort === 'role' ? 'selected' : '' ?>>Role</option>
                <option value="status" <?= $sort === 'status' ? 'selected' : '' ?>>Status</option>
            </select>
        </div>
        <div class="col-sm-6 col-lg-2">
            <label class="form-label" for="user_direction">Direction</label>
            <select class="form-select" id="user_direction" name="direction">
                <option value="desc" <?= $direction === 'DESC' ? 'selected' : '' ?>>Newest / Z–A</option>
                <option value="asc" <?= $direction === 'ASC' ? 'selected' : '' ?>>Oldest / A–Z</option>
            </select>
        </div>
        <div class="col-sm-6 col-lg-4 d-flex gap-2">
            <button class="btn btn-primary flex-grow-1" type="submit">Apply filters</button>
            <?php if ($hasFilters): ?>
                <a class="btn btn-light" href="<?= site_url('admin/users') ?>">Clear</a>
            <?php endif; ?>
        </div>
    </form>
</div>

<div class="app-card">
    <div class="d-flex justify-content-between align-items-center mb-4">
        <div>
            <h2 class="h5 fw-bold text-uppercase mb-1">All accounts</h2>
            <p class="text-muted small mb-0"><?= number_format($totalUsers) ?> account<?= $totalUsers === 1 ? '' : 's' ?></p>
        </div>
    </div>

    <?php if (empty($users)): ?>
        <div class="empty-state empty-state--compact">
            <i class="bi bi-people" aria-hidden="true"></i>
            <h3 class="h5 fw-bold text-uppercase mb-2">No accounts found</h3>
            <p class="text-muted mb-3">Try another search or clear the filters.</p>
            <?php if ($hasFilters): ?>
                <a class="btn btn-primary" href="<?= site_url('admin/users') ?>">Reset filters</a>
            <?php endif; ?>
        </div>
    <?php else: ?>
        <div class="table-shell">
            <table class="table align-middle">
                <thead>
                    <tr>
                        <th>ID</th>
                        <th>User</th>
                        <th>Role</th>
                        <th class="d-none d-xxl-table-cell">Phone</th>
                        <th>Status</th>
                        <th>Registered</th>
                        <th class="text-end">Actions</th>
                    </tr>
                </thead>
                <tbody>
                <?php foreach ($users as $user): ?>
                    <tr>
                        <td class="text-muted text-nowrap">#<?= (int) $user['id'] ?></td>
                        <td>
                            <div class="d-flex align-items-center gap-2">
                                <span class="profile-avatar"><?= esc(strtoupper(substr($user['name'], 0, 1))) ?></span>
                                <div>
                                    <div class="fw-semibold"><?= esc($user['name']) ?></div>
                                    <div class="small text-muted"><?= esc($user['email']) ?></div>
                                </div>
                            </div>
                        </td>
                        <td class="text-nowrap">
                            <?php if ($user['status'] === 'deleted' || (int) $user['id'] === $currentUserId): ?>
                                <span class="role-badge role-badge--<?= esc($user['role']) ?>"><?= esc($roles[$user['role']] ?? ucfirst($user['role'])) ?></span>
                                <?php if ((int) $user['id'] === $currentUserId): ?>
                                    <span class="d-block small text-muted mt-1">You</span>
                                <?php endif; ?>
                            <?php else: ?>
                                <form
                                    class="role-form"
                                    method="post"
                                    action="<?= site_url('admin/users/' . $user['id'] . '/role') ?>"
                                    data-role-form
                                    data-account-name="<?= esc($user['name'], 'attr') ?>"
                                    data-account-id="<?= (int) $user['id'] ?>"
                                    data-confirm-title="Change role"
                                    data-confirm-message="Change the role for <?= esc($user['name'], 'attr') ?>?"
                                    data-confirm-button="Change role">
                                    <?= csrf_field() ?>
                                    <label class="visually-hidden" for="role-<?= (int) $user['id'] ?>">Role for <?= esc($user['name']) ?></label>
                                    <select class="role-select role-select--<?= esc($user['role']) ?>" id="role-<?= (int) $user['id'] ?>" name="role" data-role-select data-current="<?= esc($user['role']) ?>">
                                        <?php foreach ($roles as $roleValue => $roleLabel): ?>
                                            <option value="<?= esc($roleValue) ?>" <?= $user['role'] === $roleValue ? 'selected' : '' ?>><?= esc($roleLabel) ?></option>
                                        <?php endforeach; ?>
                                    </select>
                                    <button class="btn btn-light btn-sm" type="submit" data-role-save>Save</button>
                                </form>
                            <?php endif; ?>
                        </td>
                        <td class="text-nowrap d-none d-xxl-table-cell"><?= esc($user['phone'] ?: '—') ?></td>
                        <td>
                            <span class="status-pill">
                                <span class="status-dot <?= $user['status'] === 'active' ? 'available' : ($user['status'] === 'deleted' ? 'danger' : 'warning') ?>"></span>
                                <span><?= esc(ucfirst($user['status'])) ?></span>
                            </span>
                        </td>
                        <td class="small text-muted text-nowrap" title="<?= esc($user['created_at'], 'attr') ?>"><?= esc(substr((string) $user['created_at'], 0, 10)) ?></td>
                        <td class="text-end">
                            <div class="table-actions">
                                <?php if ($user['role'] === 'staff'): ?>
                                    <a class="btn btn-light btn-sm" href="<?= site_url('admin/staff/' . $user['id']) ?>">View staff profile</a>
                                <?php else: ?>
                                    <a class="btn btn-light btn-sm" href="<?= site_url('admin/users/' . $user['id']) ?>">View</a>
                                <?php endif; ?>
                                <?php if ($user['status'] !== 'deleted' && $user['role'] === 'user'): ?>
                                    <a class="btn btn-light btn-sm" href="<?= site_url('admin/users/' . $user['id'] . '/edit') ?>">Edit</a>
                                    <form
                                        class="d-inline"
                                        method="post"
                                        action="<?= site_url('admin/users/' . $user['id'] . '/toggle-status') ?>"
                                        data-confirm-title="<?= $user['status'] === 'active' ? 'Deactivate Account' : 'Activate Account' ?>"
                                        data-confirm-message="Change account status for <?= esc($user['name'], 'attr') ?>?"
                                        data-confirm-button="<?= $user['status'] === 'active' ? 'Deactivate' : 'Activate' ?>"
                                        data-confirm-variant="<?= $user['status'] === 'active' ? 'danger' : 'primary' ?>">
                                        <?= csrf_field() ?>
                                        <button class="btn btn-light btn-sm <?= $user['status'] === 'active' ? 'text-danger' : 'text-success' ?>" type="submit">
                                            <?= $user['status'] === 'active' ? 'Deactivate' : 'Activate' ?>
                                        </button>
                                    </form>
                                    <button
                                        class="btn btn-light btn-sm text-danger"
                                        type="button"
                                        data-bs-toggle="modal"
                                        data-bs-target="#deleteAccountModal"
                                        data-delete-account="<?= site_url('admin/users/' . $user['id'] . '/delete') ?>"
                                        data-delete-name="<?= esc($user['name'], 'attr') ?>">Delete</button>
                                <?php endif; ?>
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
                    <h2 class="modal-title" id="deleteAccountModalLabel">Delete Account?</h2>
                    <button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Close"></button>
                </div>
                <div class="modal-body">
                    <p class="small text-muted">Are you sure you want to delete <strong id="deleteAccountName" class="text-dark"></strong>? The account will no longer be able to access the system.</p>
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
