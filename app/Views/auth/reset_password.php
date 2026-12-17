<?php
/** @var list<string>|null $errors problems with the submitted password */
$errors ??= [];
?>
<?= $this->extend('layouts/public') ?>
<?= $this->section('content') ?>
<section class="auth-page">
    <div class="auth-card">
        <div class="auth-heading text-center">
            <div class="page-kicker mb-2">Account Recovery</div>
            <h1>Choose a new password.</h1>
            <p class="mb-0">Create a new password for your account. You will then sign in with it.</p>
        </div>
        <?php if ($errors !== []): ?>
            <div class="editorial-alert alert alert-danger" role="alert">
                <strong>PLEASE REVIEW THE FOLLOWING.</strong>
                <ul class="mb-0"><?php foreach ($errors as $error): ?><li><?= esc($error) ?></li><?php endforeach; ?></ul>
            </div>
        <?php endif; ?>
        <form method="post" action="<?= site_url('reset-password') ?>" novalidate data-submit-once>
            <?= csrf_field() ?>
            <div class="mb-3">
                <label class="form-label" for="password">New password *</label>
                <div class="password-field">
                    <input class="form-control" id="password" name="password" type="password" autocomplete="new-password" minlength="8" maxlength="72" placeholder="At least 8 characters" required autofocus aria-describedby="password-rules">
                    <button class="password-field__toggle" type="button" aria-label="Show password" aria-pressed="false" data-password-toggle="password">
                        <i class="bi bi-eye" aria-hidden="true"></i>
                    </button>
                </div>
                <ul class="auth-rules" id="password-rules" data-password-rules="password">
                    <li data-rule="length"><i class="bi bi-circle" aria-hidden="true"></i> 8 to 72 characters</li>
                    <li data-rule="letter"><i class="bi bi-circle" aria-hidden="true"></i> At least one letter</li>
                    <li data-rule="number"><i class="bi bi-circle" aria-hidden="true"></i> At least one number</li>
                </ul>
            </div>
            <div class="mb-4">
                <label class="form-label" for="password_confirm">Confirm new password *</label>
                <div class="password-field">
                    <input class="form-control" id="password_confirm" name="password_confirm" type="password" autocomplete="new-password" maxlength="72" placeholder="Enter it again" required>
                    <button class="password-field__toggle" type="button" aria-label="Show password" aria-pressed="false" data-password-toggle="password_confirm">
                        <i class="bi bi-eye" aria-hidden="true"></i>
                    </button>
                </div>
            </div>
            <button class="btn btn-primary w-100" type="submit">Reset password</button>
        </form>
        <p class="text-center small text-muted mt-4 mb-0">
            <a class="editorial-link" href="<?= site_url('login') ?>">Back to login</a>
        </p>
    </div>
</section>
<?= $this->endSection() ?>
