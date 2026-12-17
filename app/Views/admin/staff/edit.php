<?= $this->extend('layouts/main') ?>
<?= $this->section('content') ?>
<?php $value = static fn(string $key, $default = '') => old($key, $staff[$key] ?? $default); ?>
<div class="page-heading">
    <div>
        <div class="page-kicker">STAFF MANAGEMENT</div>
        <h1>EDIT STAFF PROFILE.</h1>
        <p>Update staff details, organizational role, and account status.</p>
    </div>
    <div class="page-heading__actions">
        <a class="btn btn-light" href="<?= site_url('admin/staff/' . $staff['id']) ?>">CANCEL</a>
    </div>
</div>

<div class="row justify-content-center">
    <div class="col-lg-9">
        <form class="app-card" method="post" action="<?= site_url('admin/staff/' . $staff['id'] . '/update') ?>">
            <?= csrf_field() ?>
            <div class="row g-3">
                <div class="col-md-6">
                    <label class="form-label" for="staff_edit_name">Full name *</label>
                    <input class="form-control" id="staff_edit_name" name="name" value="<?= esc($value('name')) ?>" required>
                </div>
                <div class="col-md-6">
                    <label class="form-label" for="staff_edit_email">Email address *</label>
                    <input class="form-control" id="staff_edit_email" type="email" name="email" value="<?= esc($value('email')) ?>" required>
                </div>
                <div class="col-md-6">
                    <label class="form-label" for="staff_edit_phone">Phone number</label>
                    <input class="form-control" id="staff_edit_phone" type="tel" name="phone" value="<?= esc($value('phone')) ?>" maxlength="30">
                </div>
                <div class="col-md-6">
                    <label class="form-label" for="staff_edit_emp_id">Employee ID *</label>
                    <input class="form-control" id="staff_edit_emp_id" name="employee_id" value="<?= esc($value('employee_id')) ?>" required>
                </div>
                <div class="col-md-6">
                    <label class="form-label" for="staff_edit_department">Department *</label>
                    <input class="form-control" id="staff_edit_department" name="department" value="<?= esc($value('department')) ?>" required>
                </div>
                <div class="col-md-6">
                    <label class="form-label" for="staff_edit_position">Job position *</label>
                    <input class="form-control" id="staff_edit_position" name="job_position" value="<?= esc($value('job_position')) ?>" required>
                </div>
                <div class="col-md-6">
                    <label class="form-label" for="staff_edit_status">Account status *</label>
                    <select class="form-select" id="staff_edit_status" name="status" required>
                        <option value="active" <?= $value('status', 'active') === 'active' ? 'selected' : '' ?>>Active</option>
                        <option value="inactive" <?= $value('status') === 'inactive' ? 'selected' : '' ?>>Inactive</option>
                    </select>
                </div>
            </div>
            <div class="d-flex flex-wrap justify-content-end gap-2 mt-4">
                <a class="btn btn-light" href="<?= site_url('admin/staff/' . $staff['id']) ?>">Cancel</a>
                <button class="btn btn-primary" type="submit">Save changes</button>
            </div>
        </form>
    </div>
</div>
<?= $this->endSection() ?>
