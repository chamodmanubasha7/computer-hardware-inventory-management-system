<?= $this->extend('layouts/main') ?>
<?= $this->section('content') ?>
<?php
$statusBadgeClass = match ($asset['status'] ?? '') {
    'Available' => 'availability-badge--available',
    'Assigned' => 'availability-badge--assigned',
    'Under Repair', 'Under Maintenance' => 'availability-badge--warning',
    'Damaged', 'Retired' => 'availability-badge--danger',
    default => '',
};

$lowerCat = strtolower((string) ($asset['category_name'] ?? ''));
$iconClass = str_contains($lowerCat, 'laptop') ? 'bi-laptop'
    : (str_contains($lowerCat, 'desktop') ? 'bi-pc-display'
    : (str_contains($lowerCat, 'monitor') ? 'bi-display'
    : (str_contains($lowerCat, 'network') ? 'bi-router'
    : (str_contains($lowerCat, 'server') ? 'bi-server' : 'bi-device-hdd'))));
?>
<div class="page-heading page-heading--editorial">
    <div>
        <a class="back-link mb-3" href="<?= site_url('user/shop') ?>">
            <i class="bi bi-arrow-left" aria-hidden="true"></i>
            <span>BACK TO COLLECTION</span>
        </a>
        <div class="page-kicker mt-2">HARDWARE SPECIFICATION</div>
        <h1><?= esc($asset['name']) ?></h1>
        <p><?= esc(trim(($asset['brand'] ?? '') . ' ' . ($asset['model'] ?? '')) ?: 'Organization Hardware Asset') ?></p>
    </div>
    <div class="page-heading__actions">
        <span class="availability-badge <?= esc($statusBadgeClass) ?>"><?= esc($asset['status']) ?></span>
    </div>
</div>

<div class="product-detail-shell">
    <div class="product-detail-image">
        <?= view('components/product-gallery', [
            'images' => $images,
            'name' => $asset['name'],
            'icon' => $iconClass,
            'tag' => $asset['asset_tag'],
            'zoom' => true,
        ], ['saveData' => false]) ?>
    </div>

    <div class="product-detail-info">
        <?php $canAddMore = $purchasableCount - $cartQuantity; ?>
        <div class="buy-box">
            <?php if ($minPrice !== null): ?>
                <div class="buy-box__price"><?= $maxPrice !== $minPrice ? '<span class="buy-box__from">From</span> ' : '' ?><?= esc(money($minPrice)) ?></div>
            <?php else: ?>
                <div class="buy-box__price buy-box__price--none">Not for sale online</div>
            <?php endif; ?>
            <div class="buy-box__stock <?= $inStock <= $lowStockAt ? 'is-low' : '' ?>">
                <span class="shop-results__dot" aria-hidden="true"></span>
                <?= $inStock <= $lowStockAt ? 'Only ' . (int) $inStock . ' left in stock' : (int) $inStock . ' in stock' ?>
            </div>
            <?php if ($purchasableCount > 0): ?>
                <form class="buy-box__form" method="post" action="<?= site_url('user/cart/add/' . $asset['id']) ?>">
                    <?= csrf_field() ?>
                    <label class="buy-box__qty-label" for="buyQuantity">Quantity</label>
                    <div class="qty-input" data-qty>
                        <button type="button" data-qty-step="-1" aria-label="Decrease quantity"><i class="bi bi-dash" aria-hidden="true"></i></button>
                        <input id="buyQuantity" type="number" name="quantity" value="1" min="1" max="<?= (int) $purchasableCount ?>" step="1" inputmode="numeric" required>
                        <button type="button" data-qty-step="1" aria-label="Increase quantity"><i class="bi bi-plus" aria-hidden="true"></i></button>
                    </div>
                    <div class="buy-box__actions">
                        <button class="btn btn-light buy-box__btn" type="submit" <?= $canAddMore <= 0 ? 'disabled' : '' ?>><i class="bi bi-bag-plus" aria-hidden="true"></i> Add to cart</button>
                        <button class="btn btn-primary buy-box__btn" type="submit" formaction="<?= site_url('user/buy-now/' . $asset['id']) ?>">Buy now</button>
                    </div>
                </form>
                <?php if ($cartQuantity > 0): ?>
                    <p class="buy-box__note"><i class="bi bi-bag-check" aria-hidden="true"></i> You have <?= (int) $cartQuantity ?> in your <a href="<?= site_url('user/cart') ?>">cart</a><?= $canAddMore <= 0 ? ', which is all that is in stock' : '' ?>.</p>
                <?php endif; ?>
            <?php else: ?>
                <p class="buy-box__note">This item is in the catalogue but has no online price yet.</p>
            <?php endif; ?>
        </div>

        <h2 class="page-kicker mb-3">PRODUCT INFORMATION</h2>

        <div class="product-spec-table">
            <?php
            $fields = [
                'Asset tag' => $asset['asset_tag'],
                'Brand' => $asset['brand'],
                'Model' => $asset['model'],
                'Category' => $asset['category_name'],
                'Sold as' => $asset['sale_condition'] ?: 'Not stated — please ask us',
                'Condition grade' => $asset['condition'],
                'Warranty' => $asset['warranty_terms'] ?: (! empty($asset['warranty_expiry']) ? 'Until ' . date('j M Y', strtotime($asset['warranty_expiry'])) : 'Not stated — please ask us'),
                'Availability' => $asset['status'],
                'Location' => $asset['location'],
                'Processor' => $asset['processor'],
                'RAM' => $asset['ram'],
                'Storage' => $asset['storage'],
                'Operating system' => $asset['operating_system'],
            ];
            foreach ($fields as $label => $value): ?>
                <div class="product-spec-row">
                    <span><?= esc(strtoupper($label)) ?></span>
                    <strong><?= esc($value ?: '—') ?></strong>
                </div>
            <?php endforeach; ?>
        </div>

        <?php if (! empty($asset['description'])): ?>
            <div class="mt-4 pt-3 border-top">
                <div class="page-kicker mb-2">DESCRIPTION</div>
                <p class="text-muted small mb-0"><?= nl2br(esc($asset['description'])) ?></p>
            </div>
        <?php endif; ?>

        <?php if (! empty($asset['safety_notes'])): ?>
            <div class="mt-4 pt-3 border-top">
                <div class="page-kicker mb-2">SAFETY INFORMATION</div>
                <p class="small mb-0"><?= nl2br(esc($asset['safety_notes'])) ?></p>
            </div>
        <?php endif; ?>

        <div class="product-policies mt-4 pt-3 border-top">
            <div class="page-kicker mb-2">PRICE, DELIVERY &amp; RETURNS</div>
            <ul class="small mb-0">
                <li>The price shown is the price you pay for this item. <?php $fee = config('Store')->deliveryFee; ?><?= $fee > 0 ? 'Delivery: ' . esc(money($fee)) . ' per order, shown at checkout.' : 'Delivery: no delivery charge is added at checkout.' ?></li>
                <li><a href="<?= site_url('legal/shipping-delivery') ?>">Shipping &amp; delivery</a> · <a href="<?= site_url('legal/returns-refunds') ?>">Returns &amp; refunds</a> · <a href="<?= site_url('legal/warranty') ?>">Warranty</a></li>
            </ul>
        </div>

        <?php if (! empty($asset['category_id'])): ?>
            <div class="mt-auto pt-4 d-flex flex-wrap gap-2">
                <a class="btn btn-light" href="<?= site_url('user/shop') . '?category=' . (int) $asset['category_id'] ?>">MORE IN <?= esc(strtoupper($asset['category_name'] ?: 'CATEGORY')) ?></a>
            </div>
        <?php endif; ?>
    </div>
</div>

<?php if (! empty($asset['image'])): ?>
<div class="modal fade" id="imageZoomModal" tabindex="-1" aria-labelledby="imageZoomModalLabel" aria-hidden="true">
    <div class="modal-dialog modal-xl modal-dialog-centered">
        <div class="modal-content">
            <div class="modal-header">
                <h2 class="modal-title" id="imageZoomModalLabel"><?= esc($asset['name']) ?></h2>
                <button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Close"></button>
            </div>
            <div class="modal-body text-center bg-light">
                <img id="imageZoomTarget" src="<?= base_url($asset['image']) ?>" alt="<?= esc($asset['name']) ?>" class="img-fluid mx-auto">
            </div>
        </div>
    </div>
</div>
<?php endif; ?>
<?= $this->endSection() ?>
