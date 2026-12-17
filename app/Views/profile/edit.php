<?= $this->extend('layouts/main') ?>
<?= $this->section('content') ?>
<div class="page-heading">
    <div>
        <div class="page-kicker">ACCOUNT SETTINGS</div>
        <h1>EDIT MY PROFILE.</h1>
        <p>Keep your personal details and password current.</p>
    </div>
    <div class="page-heading__actions">
        <a class="btn btn-light" href="<?= site_url('profile') ?>">BACK TO PROFILE</a>
    </div>
</div>

<div class="row justify-content-center">
    <div class="col-lg-8">
        <form class="app-card" method="post" action="<?= site_url('profile/edit') ?>">
            <?= csrf_field() ?>
            <h2 class="h5 fw-bold text-uppercase mb-1">Personal information</h2>
            <p class="text-muted small mb-4">These details identify your account across the system.</p>
            <div class="row g-3">
                <div class="col-md-6">
                    <label class="form-label" for="profile_name">Full name *</label>
                    <input class="form-control" id="profile_name" name="name" autocomplete="name" value="<?= esc(old('name', $user['name'])) ?>" required>
                </div>
                <div class="col-md-6">
                    <label class="form-label" for="profile_email">Email address *</label>
                    <input class="form-control" id="profile_email" type="email" name="email" autocomplete="email" value="<?= esc(old('email', $user['email'])) ?>" required>
                </div>
                <div class="col-12">
                    <label class="form-label" for="profile_phone">Phone number</label>
                    <input class="form-control" id="profile_phone" type="tel" name="phone" autocomplete="tel" value="<?= esc(old('phone', $user['phone'])) ?>" maxlength="30">
                </div>
            </div>

            <hr class="my-4">

            <h2 class="h5 fw-bold text-uppercase mb-1">Change password</h2>
            <p class="text-muted small mb-4">Leave both fields blank to keep your current password.</p>
            <div class="row g-3">
                <div class="col-md-6">
                    <label class="form-label" for="profile_new_password">New password</label>
                    <div class="password-field">
                        <input class="form-control" id="profile_new_password" type="password" name="password" autocomplete="new-password" minlength="8" maxlength="72" placeholder="Minimum 8 characters">
                        <button class="password-field__toggle" type="button" aria-label="Show password" aria-pressed="false" data-password-toggle="profile_new_password">
                            <i class="bi bi-eye" aria-hidden="true"></i>
                        </button>
                    </div>
                </div>
                <div class="col-md-6">
                    <label class="form-label" for="profile_current_password">Current password</label>
                    <div class="password-field">
                        <input class="form-control" id="profile_current_password" type="password" name="current_password" autocomplete="current-password" placeholder="Required when changing password">
                        <button class="password-field__toggle" type="button" aria-label="Show password" aria-pressed="false" data-password-toggle="profile_current_password">
                            <i class="bi bi-eye" aria-hidden="true"></i>
                        </button>
                    </div>
                </div>
            </div>

            <div class="d-flex flex-wrap justify-content-end gap-2 mt-4">
                <a class="btn btn-light" href="<?= site_url('profile') ?>">Cancel</a>
                <button class="btn btn-primary" type="submit">Save changes</button>
            </div>
        </form>
    </div>
</div>
<?= $this->endSection() ?>
