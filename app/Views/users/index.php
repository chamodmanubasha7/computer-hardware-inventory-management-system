<?= $this->extend('layouts/main') ?>
<?= $this->section('content') ?>
<div class="page-heading">
    <div>
        <div class="page-kicker">ADMINISTRATION</div>
        <h1>USER ACCOUNTS.</h1>
        <p>Create accounts and manage user access.</p>
    </div>
    <div class="page-heading__actions">
        <a class="btn btn-primary" href="<?= site_url('users/create') ?>">
            <i class="bi bi-person-plus" aria-hidden="true"></i>
            <span>CREATE USER</span>
        </a>
    </div>
</div>

<div class="app-card">
    <div class="table-shell">
        <table class="table align-middle">
            <thead>
                <tr>
                    <th>User</th>
                    <th>Email</th>
                    <th>Phone</th>
                    <th>Role</th>
                    <th>Status</th>
                    <th>Created</th>
                    <th class="text-end">Action</th>
                </tr>
            </thead>
            <tbody>
            <?php foreach ($users as $user): ?>
                <tr>
                    <td class="fw-semibold"><?= esc($user['name']) ?></td>
                    <td><?= esc($user['email']) ?></td>
                    <td><?= esc($user['phone'] ?: '—') ?></td>
                    <td><span class="badge text-bg-light text-capitalize"><?= esc($user['role']) ?></span></td>
                    <td>
                        <span class="status-pill">
                            <span class="status-dot <?= $user['status'] === 'active' ? 'available' : 'danger' ?>"></span>
                            <span><?= esc(ucfirst($user['status'])) ?></span>
                        </span>
                    </td>
                    <td class="small text-muted text-nowrap"><?= esc($user['created_at']) ?></td>
                    <td class="text-end text-nowrap">
                        <a class="btn btn-light btn-sm" href="<?= site_url('users/' . $user['id'] . '/edit') ?>">Edit</a>
                    </td>
                </tr>
            <?php endforeach; ?>
            </tbody>
        </table>
    </div>
</div>
<?= $this->endSection() ?>
