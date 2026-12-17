<?= $this->extend('layouts/main') ?>
<?= $this->section('content') ?>
<?php $value = static fn(string $key, $default = '') => old($key, $user[$key] ?? $default); ?>
<div class="page-heading">
    <div>
        <div class="page-kicker">USER MANAGEMENT</div>
        <h1><?= $isEdit ? 'EDIT USER.' : 'CREATE USER.' ?></h1>
        <p><?= $isEdit ? 'Update account access and details.' : 'Create a regular user account with read-only shop access.' ?></p>
    </div>
    <div class="page-heading__actions">
        <a class="btn btn-light" href="<?= site_url('admin/users') ?>">CANCEL</a>
    </div>
</div>

<div class="row justify-content-center">
    <div class="col-lg-8">
        <form class="app-card" method="post" action="<?= $isEdit ? site_url('users/' . $user['id'] . '/update') : site_url('users') ?>">
            <?= csrf_field() ?>
            <div class="row g-3">
                <div class="col-md-6">
                    <label class="form-label" for="u_name">Full name *</label>
                    <input class="form-control" id="u_name" name="name" value="<?= esc($value('name')) ?>" required>
                </div>
                <div class="col-md-6">
                    <label class="form-label" for="u_email">Email address *</label>
                    <input class="form-control" id="u_email" type="email" name="email" value="<?= esc($value('email')) ?>" required>
                </div>
                <div class="col-md-6">
                    <label class="form-label" for="u_phone">Phone number</label>
                    <input class="form-control" id="u_phone" type="tel" name="phone" value="<?= esc($value('phone')) ?>" maxlength="30">
                </div>
                <div class="col-md-6">
                    <label class="form-label" for="u_password"><?= $isEdit ? 'New password' : 'Temporary password *' ?></label>
                    <div class="password-field">
                        <input class="form-control" id="u_password" type="password" name="password" autocomplete="new-password" minlength="8" <?= $isEdit ? '' : 'required' ?>>
                        <button class="password-field__toggle" type="button" aria-label="Show password" aria-pressed="false" data-password-toggle="u_password">
                            <i class="bi bi-eye" aria-hidden="true"></i>
                        </button>
                    </div>
                    <div class="form-text"><?= $isEdit ? 'Leave blank to keep the current password.' : 'At least 8 characters.' ?></div>
                </div>
                <div class="col-md-6">
                    <label class="form-label" for="u_type">Account type</label>
                    <input class="form-control" id="u_type" value="Regular user" disabled>
                    <input type="hidden" name="role" value="user">
                </div>
                <?php if ($isEdit): ?>
                    <div class="col-md-6">
                        <label class="form-label" for="u_status">Account status *</label>
                        <select class="form-select" id="u_status" name="status" required>
                            <option value="active" <?= $value('status', 'active') === 'active' ? 'selected' : '' ?>>Active</option>
                            <option value="inactive" <?= $value('status') === 'inactive' ? 'selected' : '' ?>>Inactive</option>
                        </select>
                    </div>
                <?php endif; ?>
            </div>
            <div class="d-flex flex-wrap justify-content-end gap-2 mt-4">
                <a class="btn btn-light" href="<?= site_url('admin/users') ?>">Cancel</a>
                <button class="btn btn-primary" type="submit"><?= $isEdit ? 'Save changes' : 'Create account' ?></button>
            </div>
        </form>
    </div>
</div>
<?= $this->endSection() ?>
