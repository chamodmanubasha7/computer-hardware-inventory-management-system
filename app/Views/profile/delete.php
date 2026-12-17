<?= $this->extend('layouts/main') ?>
<?= $this->section('content') ?>
<div class="row justify-content-center py-4">
    <div class="col-lg-6">
        <div class="app-card app-card--danger">
            <div class="page-kicker text-danger">ACCOUNT DELETION</div>
            <h1 class="h2 fw-bold text-uppercase mt-2 mb-3">Delete My Account.</h1>
            <p class="text-muted small mb-4">This action deactivates your account and prevents future sign-in. Hardware assignment and audit history will remain preserved.</p>
            <form method="post" action="<?= site_url('profile/delete') ?>">
                <?= csrf_field() ?>
                <div class="mb-4">
                    <label class="form-label" for="confirm_delete_password">Current password *</label>
                    <input class="form-control" id="confirm_delete_password" name="password" type="password" autocomplete="current-password" required>
                </div>
                <div class="d-flex flex-wrap gap-2">
                    <button class="btn btn-danger" type="submit">Confirm account deletion</button>
                    <a class="btn btn-light" href="<?= site_url('profile') ?>">Cancel</a>
                </div>
            </form>
        </div>
    </div>
</div>
<?= $this->endSection() ?>
