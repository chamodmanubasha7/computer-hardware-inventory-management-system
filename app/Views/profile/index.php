<?= $this->extend('layouts/main') ?>
<?= $this->section('content') ?>
<div class="page-heading">
    <div>
        <div class="page-kicker">ACCOUNT</div>
        <h1>MY PROFILE.</h1>
        <p>Review your personal account details and security settings.</p>
    </div>
    <div class="page-heading__actions">
        <a class="btn btn-primary" href="<?= site_url('profile/edit') ?>">EDIT PROFILE</a>
    </div>
</div>

<div class="row g-4">
    <div class="col-lg-8">
        <div class="app-card h-100">
            <div class="d-flex align-items-center gap-3 pb-4 mb-4 border-bottom">
                <span class="profile-avatar profile-avatar--lg"><?= esc(strtoupper(substr($user['name'], 0, 1))) ?></span>
                <div>
                    <h2 class="h4 fw-bold text-uppercase mb-1"><?= esc($user['name']) ?></h2>
                    <div class="small text-muted"><?= esc($user['email']) ?></div>
                </div>
            </div>
            <dl class="row g-3 mb-0">
                <dt class="col-sm-4 text-muted small text-uppercase">Phone number</dt>
                <dd class="col-sm-8 fw-semibold mb-0"><?= esc($user['phone'] ?: '—') ?></dd>
                <dt class="col-sm-4 text-muted small text-uppercase">Account role</dt>
                <dd class="col-sm-8 fw-semibold text-capitalize mb-0"><?= esc($user['role']) ?></dd>
                <dt class="col-sm-4 text-muted small text-uppercase">Account status</dt>
                <dd class="col-sm-8 mb-0">
                    <span class="status-pill">
                        <span class="status-dot <?= $user['status'] === 'active' ? 'available' : 'danger' ?>"></span>
                        <span><?= esc(ucfirst($user['status'])) ?></span>
                    </span>
                </dd>
                <dt class="col-sm-4 text-muted small text-uppercase">Registration date</dt>
                <dd class="col-sm-8 fw-semibold mb-0"><?= esc($user['created_at']) ?></dd>
            </dl>
        </div>
    </div>
    <div class="col-lg-4">
        <div class="app-card app-card--danger h-100 d-flex flex-column">
            <div class="page-kicker text-danger mb-2">DANGER ZONE</div>
            <h2 class="h5 fw-bold text-uppercase mb-2">Delete my account</h2>
            <p class="small text-muted mb-4">Deleting your account deactivates access and prevents future sign-in. Assignment and audit history remain preserved.</p>
            <div class="mt-auto">
                <button class="btn btn-outline-danger w-100" type="button" data-bs-toggle="modal" data-bs-target="#deleteAccountModal">Delete My Account</button>
            </div>
        </div>
    </div>
</div>

<div class="modal fade" id="deleteAccountModal" tabindex="-1" aria-labelledby="deleteAccountModalLabel" aria-hidden="true">
    <div class="modal-dialog modal-dialog-centered">
        <div class="modal-content">
            <form method="post" action="<?= site_url('profile/delete') ?>">
                <?= csrf_field() ?>
                <div class="modal-header">
                    <h2 class="modal-title" id="deleteAccountModalLabel">Delete my account?</h2>
                    <button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Close"></button>
                </div>
                <div class="modal-body">
                    <p class="small text-muted">Your account will be deactivated and you will no longer be able to sign in. Hardware assignment and audit history will be preserved.</p>
                    <label class="form-label" for="delete_password">Current password *</label>
                    <input class="form-control" id="delete_password" name="password" type="password" autocomplete="current-password" required>
                </div>
                <div class="modal-footer">
                    <button type="button" class="btn btn-light" data-bs-dismiss="modal">Cancel</button>
                    <button type="submit" class="btn btn-danger">Confirm deletion</button>
                </div>
            </form>
        </div>
    </div>
</div>
<?= $this->endSection() ?>
