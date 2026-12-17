<?= $this->extend('layouts/public') ?>
<?= $this->section('content') ?>
<section class="auth-page">
    <div class="auth-card">
        <div class="auth-heading text-center">
            <span class="auth-status-icon" aria-hidden="true"><i class="bi bi-link-45deg"></i></span>
            <div class="page-kicker mb-2">Account Recovery</div>
            <h1><?= esc($heading) ?></h1>
            <p class="mb-0"><?= esc($message) ?></p>
        </div>
        <a class="btn btn-primary w-100" href="<?= site_url('forgot-password') ?>">Request a new link</a>
        <p class="text-center small text-muted mt-4 mb-0">
            <a class="editorial-link" href="<?= site_url('login') ?>">Back to login</a>
        </p>
    </div>
</section>
<?= $this->endSection() ?>
