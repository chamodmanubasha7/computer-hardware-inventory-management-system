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
<body>
<?php
$role = (string) session()->get('role');
$hasWorkspaceSidebar = in_array($role, ['admin', 'staff'], true);
?>
<a class="skip-link" href="#main-content">Skip to main content</a>
<div class="app-shell">
    <?= view('components/editorial-header', ['role' => $role, 'authenticated' => true], ['saveData' => false]) ?>

    <?php if ($hasWorkspaceSidebar): ?>
        <div class="workspace-layout">
            <?= view('components/workspace-sidebar', ['role' => $role], ['saveData' => false]) ?>
            <main id="main-content" class="editorial-main" tabindex="-1">
    <?php else: ?>
            <main id="main-content" class="editorial-main" tabindex="-1">
    <?php endif; ?>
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
                <?= $this->renderSection('content') ?>
            </main>
    <?php if ($hasWorkspaceSidebar): ?>
        </div>
    <?php endif; ?>

    <?= view('components/site-footer', ['role' => $role], ['saveData' => false]) ?>
</div>

<div class="modal fade" id="confirmActionModal" tabindex="-1" aria-labelledby="confirmActionModalLabel" aria-hidden="true">
    <div class="modal-dialog modal-dialog-centered">
        <div class="modal-content">
            <div class="modal-header">
                <h2 class="modal-title" id="confirmActionModalLabel">Confirm Action</h2>
                <button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Close"></button>
            </div>
            <div class="modal-body">
                <p class="mb-0" id="confirmActionMessage">Are you sure you want to proceed?</p>
            </div>
            <div class="modal-footer">
                <button type="button" class="btn btn-light" data-bs-dismiss="modal">Cancel</button>
                <button type="button" class="btn btn-primary" id="confirmActionProceed">Confirm</button>
            </div>
        </div>
    </div>
</div>

<?= view('components/cookie-consent', [], ['saveData' => false]) ?>
<script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/js/bootstrap.bundle.min.js"></script>
<script src="<?= base_url('app-assets/js/app.js') ?>?v=<?= filemtime(FCPATH . 'app-assets/js/app.js') ?>"></script>
</body>
</html>
