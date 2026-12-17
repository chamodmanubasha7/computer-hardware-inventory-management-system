<!doctype html>
<html lang="en">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title><?= esc($title ?? 'Hardware Inventory') ?> · HARDWARE INVENTORY SYSTEM</title>
    <link rel="icon" href="<?= base_url('assets/images/logo/favicon.svg') ?>" type="image/svg+xml">
    <link rel="alternate icon" href="<?= base_url('assets/images/logo/favicon.png') ?>" type="image/png">
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/css/bootstrap.min.css" rel="stylesheet">
    <link href="https://cdn.jsdelivr.net/npm/bootstrap-icons@1.11.3/font/bootstrap-icons.css" rel="stylesheet">
    <link href="<?= base_url('app-assets/css/app.css') ?>?v=<?= filemtime(FCPATH . 'app-assets/css/app.css') ?>" rel="stylesheet">
</head>
<body class="<?= ! empty($authPage) ? 'auth-layout' : '' ?>">
<a class="skip-link" href="#main-content">Skip to main content</a>
<div class="page-shell">
    <?php if (! empty($authPage)): ?>
        <?= view('components/auth-header', ['mode' => $authMode ?? 'login'], ['saveData' => false]) ?>
    <?php else: ?>
        <?php /* The landing page is also open to signed-in Users, so show their own header there. */ ?>
        <?= view('components/editorial-header', [
            'role' => session()->get('logged_in') ? (string) session()->get('role') : '',
            'authenticated' => (bool) session()->get('logged_in'),
        ], ['saveData' => false]) ?>
    <?php endif; ?>

    <main id="main-content" tabindex="-1">
        <?php if (session()->getFlashdata('success') || session()->getFlashdata('error') || (isset($validation) && $validation->getErrors())): ?>
            <div class="public-alerts">
                <?php if (session()->getFlashdata('success')): ?>
                    <div class="editorial-alert alert alert-success alert-dismissible fade show" role="alert">
                        <?= esc(session()->getFlashdata('success')) ?>
                        <button type="button" class="btn-close" data-bs-dismiss="alert" aria-label="Close"></button>
                    </div>
                <?php endif; ?>
                <?php if (session()->getFlashdata('error')): ?>
                    <div class="editorial-alert alert alert-danger alert-dismissible fade show" role="alert">
                        <?= esc(session()->getFlashdata('error')) ?>
                        <button type="button" class="btn-close" data-bs-dismiss="alert" aria-label="Close"></button>
                    </div>
                <?php endif; ?>
                <?php if (isset($validation) && $validation->getErrors()): ?>
                    <div class="editorial-alert alert alert-danger" role="alert">
                        <strong>PLEASE REVIEW THE FOLLOWING.</strong>
                        <ul><?php foreach ($validation->getErrors() as $error): ?><li><?= esc($error) ?></li><?php endforeach; ?></ul>
                    </div>
                <?php endif; ?>
            </div>
        <?php endif; ?>

        <?= $this->renderSection('content') ?>
    </main>

    <?php if (empty($authPage)): ?>
        <?= view('components/site-footer', ['role' => session()->get('logged_in') ? (string) session()->get('role') : ''], ['saveData' => false]) ?>
    <?php else: ?>
        <nav class="auth-legal" aria-label="Legal">
            <a href="<?= site_url('privacy-policy') ?>">Privacy Policy</a>
            <a href="<?= site_url('cookie-policy') ?>">Cookie Policy</a>
            <a href="<?= site_url('terms') ?>">Terms &amp; Conditions</a>
            <button type="button" data-cookie-settings>Cookie Settings</button>
        </nav>
    <?php endif; ?>
</div>
<?= view('components/cookie-consent', [], ['saveData' => false]) ?>
<script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/js/bootstrap.bundle.min.js"></script>
<script src="<?= base_url('app-assets/js/app.js') ?>?v=<?= filemtime(FCPATH . 'app-assets/js/app.js') ?>"></script>
</body>
</html>
