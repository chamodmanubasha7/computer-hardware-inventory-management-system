<?= $this->extend('layouts/main') ?>
<?= $this->section('content') ?>
<?php
$categoryIcon = static function (string $name): string {
    $lower = strtolower($name);
    if (str_contains($lower, 'laptop')) return 'bi-laptop';
    if (str_contains($lower, 'desktop')) return 'bi-pc-display';
    if (str_contains($lower, 'monitor')) return 'bi-display';
    if (str_contains($lower, 'keyboard')) return 'bi-keyboard';
    if (str_contains($lower, 'mouse')) return 'bi-mouse';
    if (str_contains($lower, 'printer') || str_contains($lower, 'scanner')) return 'bi-printer';
    if (str_contains($lower, 'network')) return 'bi-router';
    if (str_contains($lower, 'server')) return 'bi-server';
    if (str_contains($lower, 'projector')) return 'bi-projector';
    return 'bi-device-hdd';
};
?>
<div class="page-heading page-heading--editorial">
    <div>
        <div class="page-kicker">SHOP DIRECTORY</div>
        <h1>HARDWARE<br>CATEGORIES.</h1>
        <p>Browse the curated hardware collection organized by category.</p>
    </div>
    <div class="page-heading__actions">
        <a class="btn btn-light" href="<?= site_url('user/shop') ?>">BACK TO COLLECTION</a>
    </div>
</div>

<?php if (empty($categories)): ?>
    <div class="empty-state">
        <i class="bi bi-tags" aria-hidden="true"></i>
        <h2 class="h5 fw-bold text-uppercase mb-2">No categories available</h2>
        <p class="text-muted mb-0">Hardware categories will appear here once configured.</p>
    </div>
<?php else: ?>
    <div class="row g-4">
        <?php foreach ($categories as $category): ?>
            <div class="col-md-6 col-xl-4">
                <a class="category-card" href="<?= site_url('user/shop') . '?category=' . (int) $category['id'] ?>">
                    <span class="feature-icon"><i class="bi <?= esc($categoryIcon($category['name'])) ?>" aria-hidden="true"></i></span>
                    <h2 class="h5 fw-bold text-uppercase mb-2"><?= esc($category['name']) ?></h2>
                    <p class="text-muted small mb-4"><?= esc($category['description'] ?: 'Browse available hardware in this category.') ?></p>
                    <div class="mt-auto pt-3 border-top d-flex justify-content-between align-items-center">
                        <span class="page-kicker"><?= (int) $category['asset_count'] ?> AVAILABLE ITEM<?= (int) $category['asset_count'] === 1 ? '' : 'S' ?></span>
                        <i class="bi bi-arrow-right" aria-hidden="true"></i>
                    </div>
                </a>
            </div>
        <?php endforeach; ?>
    </div>
<?php endif; ?>
<?= $this->endSection() ?>
