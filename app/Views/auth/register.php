<?= $this->extend('layouts/public') ?>
<?= $this->section('content') ?>
<section class="auth-page">
    <div class="auth-card auth-card-wide">
        <div class="auth-heading text-center">
            <div class="page-kicker mb-2">Registration</div>
            <h1>Create your account.</h1>
            <p class="mb-0">Join the workspace and explore your organization's hardware collection.</p>
        </div>
        <form method="post" action="<?= site_url('register') ?>">
            <?= csrf_field() ?>
            <div class="row g-3">
                <div class="col-12">
                    <label class="form-label" for="reg_name">Full name *</label>
                    <input class="form-control" id="reg_name" name="name" autocomplete="name" value="<?= esc(old('name')) ?>" placeholder="Enter your full name" required autofocus>
                </div>
                <div class="col-md-6">
                    <label class="form-label" for="reg_email">Email address *</label>
                    <input class="form-control" id="reg_email" name="email" type="email" autocomplete="email" value="<?= esc(old('email')) ?>" placeholder="name@example.com" required>
                </div>
                <div class="col-md-6">
                    <label class="form-label" for="reg_phone">Phone number</label>
                    <input class="form-control" id="reg_phone" name="phone" type="tel" autocomplete="tel" value="<?= esc(old('phone')) ?>" placeholder="Optional" maxlength="30">
                </div>
                <div class="col-md-6">
                    <label class="form-label" for="reg_password">Password *</label>
                    <div class="password-field">
                        <input class="form-control" id="reg_password" name="password" type="password" autocomplete="new-password" minlength="8" maxlength="72" placeholder="Minimum 8 characters" required>
                        <button class="password-field__toggle" type="button" aria-label="Show password" aria-pressed="false" data-password-toggle="reg_password">
                            <i class="bi bi-eye" aria-hidden="true"></i>
                        </button>
                    </div>
                </div>
                <div class="col-md-6">
                    <label class="form-label" for="reg_password_confirm">Confirm password *</label>
                    <div class="password-field">
                        <input class="form-control" id="reg_password_confirm" name="password_confirm" type="password" autocomplete="new-password" minlength="8" maxlength="72" placeholder="Re-enter password" required>
                        <button class="password-field__toggle" type="button" aria-label="Show password" aria-pressed="false" data-password-toggle="reg_password_confirm">
                            <i class="bi bi-eye" aria-hidden="true"></i>
                        </button>
                    </div>
                </div>
            </div>
            <p class="small text-muted mt-4 mb-0">We use your name, email address and phone number to run your account and your orders. <?php $privacyDoc = (new \App\Libraries\LegalDocuments())->bySlug('privacy-policy'); ?><?php if ($privacyDoc && (int) $privacyDoc['is_published'] === 1): ?>Read our <a href="<?= site_url('privacy-policy') ?>" target="_blank" rel="noopener">Privacy Policy</a> to see how your information is handled and protected.<?php else: ?>Our <a href="<?= site_url('contact') ?>" target="_blank" rel="noopener">contact page</a> explains how to reach us with any questions about your information.<?php endif; ?></p>
            <button class="btn btn-primary w-100 mt-3" type="submit">Create account</button>
        </form>
        <p class="text-center small text-muted mt-4 mb-0">
            Already have an account? <a class="editorial-link ms-1" href="<?= site_url('login') ?>">Sign in</a>
        </p>
    </div>
</section>
<?= $this->endSection() ?>
