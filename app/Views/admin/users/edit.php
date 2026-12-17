<?= $this->extend('layouts/main') ?>
<?= $this->section('content') ?>
<?php $value = static fn(string $key, $default = '') => old($key, $user[$key] ?? $default); ?>
<div class="page-heading">
    <div>
        <div class="page-kicker">USER MANAGEMENT</div>
        <h1>EDIT ACCOUNT.</h1>
        <p>Update user account information and status.</p>
    </div>
    <div class="page-heading__actions">
        <a class="btn btn-light" href="<?= site_url('admin/users/' . $user['id']) ?>">CANCEL</a>
    </div>
</div>

<div class="row justify-content-center">
    <div class="col-lg-8">
        <form class="app-card" method="post" action="<?= site_url('admin/users/' . $user['id'] . '/update') ?>">
            <?= csrf_field() ?>
            <div class="row g-3">
                <div class="col-md-6">
                    <label class="form-label" for="edit_user_name">Full name *</label>
                    <input class="form-control" id="edit_user_name" name="name" value="<?= esc($value('name')) ?>" required>
                </div>
                <div class="col-md-6">
                    <label class="form-label" for="edit_user_email">Email address *</label>
                    <input class="form-control" id="edit_user_email" type="email" name="email" value="<?= esc($value('email')) ?>" required>
                </div>
                <div class="col-md-6">
                    <label class="form-label" for="edit_user_phone">Phone number</label>
                    <input class="form-control" id="edit_user_phone" type="tel" name="phone" value="<?= esc($value('phone')) ?>" maxlength="30">
                </div>
                <div class="col-md-6">
                    <label class="form-label" for="edit_user_role">Account role</label>
                    <input class="form-control" id="edit_user_role" value="<?= esc(ucfirst($user['role'])) ?>" disabled>
                </div>
                <div class="col-md-6">
                    <label class="form-label" for="edit_user_status">Account status *</label>
                    <select class="form-select" id="edit_user_status" name="status" required>
                        <option value="active" <?= $value('status', 'active') === 'active' ? 'selected' : '' ?>>Active</option>
                        <option value="inactive" <?= $value('status') === 'inactive' ? 'selected' : '' ?>>Inactive</option>
                    </select>
                </div>
            </div>
            <div class="d-flex flex-wrap justify-content-end gap-2 mt-4">
                <a class="btn btn-light" href="<?= site_url('admin/users/' . $user['id']) ?>">Cancel</a>
                <button class="btn btn-primary" type="submit">Save changes</button>
            </div>
        </form>
    </div>
</div>
<?= $this->endSection() ?>
