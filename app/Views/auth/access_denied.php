<?= $this->extend('layouts/main') ?>
<?= $this->section('content') ?>
<?php
$role = (string) session()->get('role');
$homeUrl = $role === 'user' ? site_url('user/shop') : ($role === 'staff' ? site_url('staff/dashboard') : site_url('dashboard'));
?>
<div class="row justify-content-center py-4">
    <div class="col-lg-6">
        <div class="app-card text-center py-5">
            <div class="feature-icon mx-auto"><i class="bi bi-shield-lock" aria-hidden="true"></i></div>
            <div class="page-kicker">Permission required</div>
            <h1 class="h2 fw-bold text-uppercase mt-2 mb-3">Access denied.</h1>
            <p class="text-muted mb-4">Your account does not have permission to view this page.</p>
            <a class="btn btn-primary" href="<?= esc($homeUrl) ?>"><?= $role === 'user' ? 'Return to shop' : 'Return to overview' ?></a>
        </div>
    </div>
</div>
<?= $this->endSection() ?>
