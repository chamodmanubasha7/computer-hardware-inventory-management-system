<?= $this->extend('layouts/public') ?>
<?= $this->section('content') ?>
<section class="auth-page">
    <div class="auth-card">
        <div class="auth-heading text-center">
            <div class="page-kicker mb-2">Account Access</div>
            <h1>Welcome back.</h1>
            <p class="mb-0">Sign in to access your hardware inventory workspace.</p>
        </div>
        <form method="post" action="<?= site_url('login') ?>" novalidate>
            <?= csrf_field() ?>
            <div class="mb-3">
                <label class="form-label" for="email">Email address *</label>
                <input class="form-control" id="email" name="email" type="email" autocomplete="email" value="<?= esc(old('email')) ?>" placeholder="name@example.com" required autofocus>
            </div>
            <div class="mb-4">
                <div class="auth-label-row">
                    <label class="form-label" for="password">Password *</label>
                    <a class="auth-forgot" href="<?= site_url('forgot-password') ?>">Forgot password?</a>
                </div>
                <div class="password-field">
                    <input class="form-control" id="password" name="password" type="password" autocomplete="current-password" placeholder="Enter your password" required>
                    <button class="password-field__toggle" type="button" aria-label="Show password" aria-pressed="false" data-password-toggle="password">
                        <i class="bi bi-eye" aria-hidden="true"></i>
                    </button>
                </div>
            </div>
            <button class="btn btn-primary w-100" type="submit">Sign in</button>
        </form>
        <p class="text-center small text-muted mt-4 mb-0">
            New to the workspace? <a class="editorial-link ms-1" href="<?= site_url('register') ?>">Create an account</a>
        </p>
    </div>
</section>
<?= $this->endSection() ?>
