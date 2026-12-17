<?= $this->extend('layouts/main') ?>
<?= $this->section('content') ?>
<?php
$value = static fn (string $key, $default = '') => old($key, $account[$key] ?? $default);
$logo = $account && ! empty($account['logo']) && is_file(FCPATH . $account['logo']) ? $account['logo'] : null;
$active = old('is_active', $account ? (string) $account['is_active'] : '1') === '1';
?>
<div class="page-heading">
    <div>
        <a class="back-link mb-3" href="<?= site_url('admin/bank-accounts') ?>"><i class="bi bi-arrow-left" aria-hidden="true"></i><span>BANK ACCOUNTS</span></a>
        <div class="page-kicker mt-2">SETTINGS</div>
        <h1><?= $account ? 'EDIT BANK ACCOUNT.' : 'ADD BANK ACCOUNT.' ?></h1>
        <p>Enter the store's real account details exactly as the bank shows them.</p>
    </div>
</div>

<form method="post" action="<?= site_url($account ? 'admin/bank-accounts/' . $account['id'] . '/update' : 'admin/bank-accounts') ?>" enctype="multipart/form-data" class="app-card bank-form" data-submit-once>
    <?= csrf_field() ?>
    <div class="row g-3">
        <div class="col-md-6">
            <label class="form-label" for="bank_name">Bank name *</label>
            <input class="form-control" id="bank_name" name="bank_name" value="<?= esc($value('bank_name')) ?>" maxlength="120" required>
        </div>
        <div class="col-md-6">
            <label class="form-label" for="account_holder">Account holder name *</label>
            <input class="form-control" id="account_holder" name="account_holder" value="<?= esc($value('account_holder')) ?>" maxlength="150" required>
        </div>
        <div class="col-md-6">
            <label class="form-label" for="account_number">Account number *</label>
            <input class="form-control font-monospace" id="account_number" name="account_number" value="<?= esc($value('account_number')) ?>" maxlength="40" required inputmode="text" autocomplete="off">
        </div>
        <div class="col-md-4">
            <label class="form-label" for="branch_name">Branch name *</label>
            <input class="form-control" id="branch_name" name="branch_name" value="<?= esc($value('branch_name')) ?>" maxlength="120" required>
        </div>
        <div class="col-md-2">
            <label class="form-label" for="branch_code">Branch code</label>
            <input class="form-control" id="branch_code" name="branch_code" value="<?= esc($value('branch_code')) ?>" maxlength="20">
        </div>
        <div class="col-md-6">
            <label class="form-label" for="logo">Bank logo <span class="text-muted">(optional, JPG, PNG or WebP up to 1 MB)</span></label>
            <input class="form-control" id="logo" type="file" name="logo" accept="image/jpeg,image/png,image/webp">
            <?php if ($logo): ?>
                <div class="d-flex align-items-center gap-3 mt-2">
                    <img src="<?= base_url($logo) ?>" alt="Current logo" class="bank-form__logo">
                    <div class="form-check">
                        <input class="form-check-input" type="checkbox" id="remove_logo" name="remove_logo" value="1">
                        <label class="form-check-label small" for="remove_logo">Remove logo</label>
                    </div>
                </div>
            <?php endif; ?>
        </div>
        <div class="col-md-6 d-flex align-items-end">
            <div class="form-check form-switch">
                <input type="hidden" name="is_active" value="0">
                <input class="form-check-input" type="checkbox" role="switch" id="is_active" name="is_active" value="1" <?= $active ? 'checked' : '' ?>>
                <label class="form-check-label" for="is_active">Active: show this account at checkout</label>
            </div>
        </div>
    </div>
    <div class="d-flex gap-2 mt-4">
        <a class="btn btn-light" href="<?= site_url('admin/bank-accounts') ?>">Cancel</a>
        <button class="btn btn-primary" type="submit" data-busy-label="Saving…"><?= $account ? 'Save changes' : 'Add bank account' ?></button>
    </div>
</form>
<?= $this->endSection() ?>
