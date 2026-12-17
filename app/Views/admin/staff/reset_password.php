<?= $this->extend('layouts/main') ?>
<?= $this->section('content') ?>
<div class="page-heading">
    <div>
        <div class="page-kicker">SECURE PASSWORD RESET</div>
        <h1>RESET STAFF PASSWORD.</h1>
        <p>Set a new temporary password for <?= esc($staff['name']) ?>.</p>
    </div>
    <div class="page-heading__actions">
        <a class="btn btn-light" href="<?= site_url('admin/staff/' . $staff['id']) ?>">CANCEL</a>
    </div>
</div>

<div class="row justify-content-center">
    <div class="col-lg-6">
        <form class="app-card" method="post" action="<?= site_url('admin/staff/' . $staff['id'] . '/reset-password') ?>">
            <?= csrf_field() ?>
            <div class="alert alert-warning mb-4">
                The existing password cannot be retrieved. Communicate the new temporary password to the staff member securely.
            </div>
            <div class="mb-3">
                <label class="form-label" for="reset_password">New password *</label>
                <div class="password-field">
                    <input class="form-control" id="reset_password" type="password" name="password" autocomplete="new-password" minlength="8" maxlength="72" required>
                    <button class="password-field__toggle" type="button" aria-label="Show password" aria-pressed="false" data-password-toggle="reset_password">
                        <i class="bi bi-eye" aria-hidden="true"></i>
                    </button>
                </div>
            </div>
            <div class="mb-4">
                <label class="form-label" for="reset_password_confirm">Confirm password *</label>
                <div class="password-field">
                    <input class="form-control" id="reset_password_confirm" type="password" name="password_confirm" autocomplete="new-password" minlength="8" maxlength="72" required>
                    <button class="password-field__toggle" type="button" aria-label="Show password" aria-pressed="false" data-password-toggle="reset_password_confirm">
                        <i class="bi bi-eye" aria-hidden="true"></i>
                    </button>
                </div>
            </div>
            <div class="d-flex flex-wrap justify-content-end gap-2">
                <a class="btn btn-light" href="<?= site_url('admin/staff/' . $staff['id']) ?>">Cancel</a>
                <button class="btn btn-primary" type="submit">Reset password</button>
            </div>
        </form>
    </div>
</div>
<?= $this->endSection() ?>
