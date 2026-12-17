<?= $this->extend('layouts/main') ?>
<?= $this->section('content') ?>
<?php
$statusDotClass = match ($asset['status'] ?? '') {
    'Available' => 'available',
    'Assigned', 'Reserved' => 'assigned',
    'Under Repair', 'Under Maintenance' => 'warning',
    'Damaged', 'Retired' => 'danger',
    default => '',
};
?>
<div class="page-heading">
    <div>
        <a class="back-link mb-3" href="<?= site_url('assets') ?>">
            <i class="bi bi-arrow-left" aria-hidden="true"></i>
            <span>BACK TO INVENTORY</span>
        </a>
        <div class="page-kicker mt-2">HARDWARE DETAILS</div>
        <h1><?= esc($asset['name']) ?></h1>
        <p><?= esc($asset['asset_tag']) ?> &middot; <?= esc($asset['category_name'] ?? '—') ?></p>
    </div>
    <?php if (in_array(session()->get('role'), ['admin', 'staff'], true)): ?>
        <div class="page-heading__actions">
            <a class="btn btn-primary" href="<?= site_url('assets/' . $asset['id'] . '/edit') ?>">Edit record</a>
            <?= view('components/asset-delete-form', ['asset' => $asset, 'size' => ''], ['saveData' => false]) ?>
        </div>
    <?php endif; ?>
</div>

<div class="row g-4">
    <div class="col-lg-4">
        <div class="app-card text-center">
            <?= view('components/product-gallery', [
                'images' => $images,
                'name' => $asset['name'],
                'tag' => $asset['asset_tag'],
                'variant' => 'compact',
            ], ['saveData' => false]) ?>
            <span class="status-pill justify-content-center">
                <span class="status-dot <?= esc($statusDotClass) ?>"></span>
                <span><?= esc($asset['status']) ?></span>
            </span>
        </div>
    </div>

    <div class="col-lg-8">
        <div class="app-card">
            <h2 class="h5 fw-bold text-uppercase mb-4">Hardware information</h2>
            <div class="row g-4">
                <?php
                $fields = [
                    'Brand' => $asset['brand'],
                    'Model' => $asset['model'],
                    'Serial number' => $asset['serial_number'],
                    'Processor' => $asset['processor'],
                    'RAM' => $asset['ram'],
                    'Storage' => $asset['storage'],
                    'Operating system' => $asset['operating_system'],
                    'Purchase date' => $asset['purchase_date'],
                    'Purchase cost' => $asset['purchase_cost'] !== null ? number_format((float) $asset['purchase_cost'], 2) : null,
                    'Supplier' => $asset['supplier'],
                    'Warranty expiry' => $asset['warranty_expiry'],
                    'Condition' => $asset['condition'],
                    'Location' => $asset['location'],
                    'Assigned to' => $asset['assigned_to'],
                ];
                foreach ($fields as $label => $value): ?>
                    <div class="col-sm-6 col-xl-4">
                        <div class="page-kicker mb-1"><?= esc($label) ?></div>
                        <div class="fw-semibold"><?= esc($value ?: '—') ?></div>
                    </div>
                <?php endforeach; ?>
                <div class="col-12 pt-2 border-top">
                    <div class="page-kicker mb-1">Description</div>
                    <div class="small"><?= nl2br(esc($asset['description'] ?: 'No description provided.')) ?></div>
                </div>
                <div class="col-12">
                    <div class="page-kicker mb-1">Notes</div>
                    <div class="small"><?= nl2br(esc($asset['notes'] ?: 'No notes added.')) ?></div>
                </div>
            </div>
        </div>
    </div>
</div>
<?= $this->endSection() ?>
