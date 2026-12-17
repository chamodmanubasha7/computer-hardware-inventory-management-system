<?= $this->extend('layouts/main') ?>
<?= $this->section('content') ?>
<?php $value = static fn (string $key) => old($key, $business[$key] ?? ''); ?>
<div class="page-heading">
    <div>
        <a class="back-link mb-3" href="<?= site_url('admin/legal') ?>"><i class="bi bi-arrow-left" aria-hidden="true"></i><span>COMPLIANCE &amp; LEGAL</span></a>
        <div class="page-kicker mt-2">SETTINGS</div>
        <h1>BUSINESS INFORMATION.</h1>
        <p>Shown on the Contact &amp; Business Information page, in legal documents and on invoices. Enter only real, verified details; leave a field empty if it does not apply.</p>
    </div>
    <div class="page-heading__actions">
        <a class="btn btn-light" href="<?= site_url('contact') ?>" target="_blank" rel="noopener"><i class="bi bi-box-arrow-up-right" aria-hidden="true"></i><span>View contact page</span></a>
    </div>
</div>

<form method="post" action="<?= site_url('admin/legal/business') ?>" class="app-card" data-submit-once>
    <?= csrf_field() ?>
    <div class="row g-3">
        <div class="col-md-6">
            <label class="form-label" for="business_legal_name">Legal business name</label>
            <input class="form-control" id="business_legal_name" name="business_legal_name" maxlength="150" value="<?= esc($value('business_legal_name')) ?>">
            <div class="form-text">The name the business is registered under, if different from the trading name.</div>
        </div>
        <div class="col-md-6">
            <label class="form-label" for="business_trading_name">Trading name *</label>
            <input class="form-control" id="business_trading_name" name="business_trading_name" maxlength="150" required value="<?= esc($value('business_trading_name')) ?>">
        </div>
        <div class="col-md-6">
            <label class="form-label" for="business_registration_no">Business registration number</label>
            <input class="form-control" id="business_registration_no" name="business_registration_no" maxlength="60" value="<?= esc($value('business_registration_no')) ?>">
            <div class="form-text">Only if the business is registered. Shown on the contact page and invoices.</div>
        </div>
        <div class="col-md-6">
            <label class="form-label" for="business_tax_registration">Tax registration details</label>
            <input class="form-control" id="business_tax_registration" name="business_tax_registration" maxlength="200" value="<?= esc($value('business_tax_registration')) ?>" placeholder="Leave empty if not registered">
        </div>
        <div class="col-12">
            <label class="form-label" for="business_address">Business address *</label>
            <textarea class="form-control" id="business_address" name="business_address" rows="2" maxlength="300" required><?= esc($value('business_address')) ?></textarea>
        </div>
        <div class="col-md-6">
            <label class="form-label" for="business_email">Contact email *</label>
            <input class="form-control" id="business_email" name="business_email" type="email" maxlength="190" required value="<?= esc($value('business_email')) ?>">
        </div>
        <div class="col-md-6">
            <label class="form-label" for="business_phone">Telephone number *</label>
            <input class="form-control" id="business_phone" name="business_phone" maxlength="40" required value="<?= esc($value('business_phone')) ?>">
        </div>
        <div class="col-12">
            <label class="form-label" for="business_support_hours">Customer support hours</label>
            <input class="form-control" id="business_support_hours" name="business_support_hours" maxlength="200" value="<?= esc($value('business_support_hours')) ?>" placeholder="e.g. Monday to Friday, 9.00 am to 5.00 pm">
        </div>
        <div class="col-12">
            <label class="form-label" for="complaint_contact_info">Complaint contact details</label>
            <textarea class="form-control" id="complaint_contact_info" name="complaint_contact_info" rows="3" maxlength="1000"><?= esc($value('complaint_contact_info')) ?></textarea>
            <div class="form-text">Shown on the contact page under "Questions and complaints", for example a named contact person or a dedicated email.</div>
        </div>
    </div>
    <div class="mt-4">
        <button class="btn btn-primary" type="submit"><i class="bi bi-check2" aria-hidden="true"></i><span>Save business information</span></button>
    </div>
</form>
<?= $this->endSection() ?>
