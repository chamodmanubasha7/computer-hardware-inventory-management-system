<?= $this->extend('layouts/main') ?>
<?= $this->section('content') ?>
<div class="page-heading">
    <div>
        <div class="page-kicker">STAFF MANAGEMENT</div>
        <h1>ADD NEW STAFF.</h1>
        <p>Create a secure staff account for your inventory operations team.</p>
    </div>
    <div class="page-heading__actions">
        <a class="btn btn-light" href="<?= site_url('admin/staff') ?>">CANCEL</a>
    </div>
</div>

<div class="row justify-content-center">
    <div class="col-lg-9">
        <form class="app-card" method="post" action="<?= site_url('admin/staff/store') ?>">
            <?= csrf_field() ?>
            <h2 class="h5 fw-bold text-uppercase mb-1">Staff information</h2>
            <p class="text-muted small mb-4">The staff role is assigned securely by the server.</p>
            <div class="row g-3">
                <div class="col-md-6">
                    <label class="form-label" for="staff_create_name">Full name *</label>
                    <input class="form-control" id="staff_create_name" name="name" value="<?= esc(old('name')) ?>" required>
                </div>
                <div class="col-md-6">
                    <label class="form-label" for="staff_create_email">Email address *</label>
                    <input class="form-control" id="staff_create_email" type="email" name="email" value="<?= esc(old('email')) ?>" required>
                </div>
                <div class="col-md-6">
                    <label class="form-label" for="staff_create_phone">Phone number</label>
                    <input class="form-control" id="staff_create_phone" type="tel" name="phone" value="<?= esc(old('phone')) ?>" maxlength="30">
                </div>
                <div class="col-md-6">
                    <label class="form-label" for="staff_create_emp_id">Employee ID *</label>
                    <input class="form-control" id="staff_create_emp_id" name="employee_id" value="<?= esc(old('employee_id')) ?>" placeholder="EMP-000001" required>
                    <div class="form-text">Use the format EMP- followed by letters or numbers.</div>
                </div>
                <div class="col-md-6">
                    <label class="form-label" for="staff_create_department">Department *</label>
                    <input class="form-control" id="staff_create_department" name="department" value="<?= esc(old('department')) ?>" required>
                </div>
                <div class="col-md-6">
                    <label class="form-label" for="staff_create_position">Job position *</label>
                    <input class="form-control" id="staff_create_position" name="job_position" value="<?= esc(old('job_position')) ?>" required>
                </div>
                <div class="col-md-6">
                    <label class="form-label" for="staff_create_password">Password *</label>
                    <div class="password-field">
                        <input class="form-control" id="staff_create_password" type="password" name="password" autocomplete="new-password" minlength="8" maxlength="72" required>
                        <button class="password-field__toggle" type="button" aria-label="Show password" aria-pressed="false" data-password-toggle="staff_create_password">
                            <i class="bi bi-eye" aria-hidden="true"></i>
                        </button>
                    </div>
                </div>
                <div class="col-md-6">
                    <label class="form-label" for="staff_create_password_confirm">Confirm password *</label>
                    <div class="password-field">
                        <input class="form-control" id="staff_create_password_confirm" type="password" name="password_confirm" autocomplete="new-password" minlength="8" maxlength="72" required>
                        <button class="password-field__toggle" type="button" aria-label="Show password" aria-pressed="false" data-password-toggle="staff_create_password_confirm">
                            <i class="bi bi-eye" aria-hidden="true"></i>
                        </button>
                    </div>
                </div>
                <div class="col-md-6">
                    <label class="form-label" for="staff_create_status">Account status *</label>
                    <select class="form-select" id="staff_create_status" name="status" required>
                        <option value="active" <?= old('status', 'active') === 'active' ? 'selected' : '' ?>>Active</option>
                        <option value="inactive" <?= old('status') === 'inactive' ? 'selected' : '' ?>>Inactive</option>
                    </select>
                </div>
            </div>
            <div class="d-flex flex-wrap justify-content-end gap-2 mt-4">
                <a class="btn btn-light" href="<?= site_url('admin/staff') ?>">Cancel</a>
                <button class="btn btn-primary" type="submit">Create staff account</button>
            </div>
        </form>
    </div>
</div>
<?= $this->endSection() ?>
