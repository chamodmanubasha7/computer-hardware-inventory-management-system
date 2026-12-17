<?= $this->extend('layouts/public') ?>
<?= $this->section('content') ?>
<section class="auth-page">
    <div class="auth-card">
        <div class="auth-heading text-center">
            <div class="page-kicker mb-2">Account Recovery</div>
            <h1>Forgot your password?</h1>
            <p class="mb-0">Enter your registered email address. We will send you a secure link to reset your password.</p>
        </div>
        <form method="post" action="<?= site_url('forgot-password') ?>" novalidate data-submit-once>
            <?= csrf_field() ?>
            <div class="mb-4">
                <label class="form-label" for="email">Email address *</label>
                <input class="form-control" id="email" name="email" type="email" autocomplete="email" maxlength="190" value="<?= esc(old('email')) ?>" placeholder="name@example.com" required autofocus>
            </div>
            <button class="btn btn-primary w-100" type="submit">Send reset link</button>
        </form>
        <p class="text-center small text-muted mt-4 mb-0">
            Remembered it? <a class="editorial-link ms-1" href="<?= site_url('login') ?>">Back to login</a>
        </p>
    </div>
</section>
<?= $this->endSection() ?>
