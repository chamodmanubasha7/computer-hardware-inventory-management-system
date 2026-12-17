<?php
/**
 * Product image gallery: one large image, thumbnails underneath, previous/next arrows.
 *
 * @var list<array{path: string}> $images     gallery rows, primary first
 * @var string                    $name       product name, used for alt text
 * @var string                    $icon       Bootstrap icon for the placeholder
 * @var string                    $tag        asset tag shown on the placeholder
 * @var bool                      $zoom       open images in #imageZoomModal
 * @var string                    $variant    'detail' (store page) or 'compact' (inventory page)
 */
$zoom = $zoom ?? false;
$variant = $variant ?? 'detail';
// Skip rows whose file has gone missing so a broken image is never shown.
$images = array_values(array_filter($images ?? [], static fn ($image) => is_file(FCPATH . $image['path'])));
$count = count($images);
?>
<div class="product-gallery product-gallery--<?= esc($variant, 'attr') ?>" data-gallery>
    <div class="product-gallery__stage">
        <?php if ($count === 0): ?>
            <span class="product-placeholder">
                <i class="bi <?= esc($icon ?? 'bi-device-hdd') ?>" aria-hidden="true"></i>
                <span class="product-placeholder__tag"><?= esc($tag ?? '') ?> · NO IMAGE UPLOADED</span>
            </span>
        <?php else: ?>
            <img
                class="product-gallery__main"
                src="<?= base_url($images[0]['path']) ?>"
                alt="<?= esc($name) ?> – image 1 of <?= $count ?>"
                data-gallery-main
                <?php if ($zoom): ?>
                    data-bs-toggle="modal"
                    data-bs-target="#imageZoomModal"
                    data-zoom-src="<?= base_url($images[0]['path']) ?>"
                    data-zoom-title="<?= esc($name, 'attr') ?>"
                <?php endif; ?>>
            <?php if ($count > 1): ?>
                <button type="button" class="product-gallery__arrow product-gallery__arrow--prev" data-gallery-prev aria-label="Previous image">
                    <i class="bi bi-chevron-left" aria-hidden="true"></i>
                </button>
                <button type="button" class="product-gallery__arrow product-gallery__arrow--next" data-gallery-next aria-label="Next image">
                    <i class="bi bi-chevron-right" aria-hidden="true"></i>
                </button>
                <span class="product-gallery__counter" data-gallery-counter aria-live="polite">1 / <?= $count ?></span>
            <?php endif; ?>
            <?php if ($zoom): ?>
                <button
                    type="button"
                    class="product-detail-zoom-btn"
                    data-bs-toggle="modal"
                    data-bs-target="#imageZoomModal"
                    data-gallery-zoom
                    data-zoom-src="<?= base_url($images[0]['path']) ?>"
                    data-zoom-title="<?= esc($name, 'attr') ?>">
                    <i class="bi bi-arrows-fullscreen" aria-hidden="true"></i>
                    <span>ZOOM</span>
                </button>
            <?php endif; ?>
        <?php endif; ?>
    </div>

    <?php if ($count > 1): ?>
        <div class="product-gallery__thumbs" aria-label="<?= esc($name, 'attr') ?> images">
            <?php foreach ($images as $i => $image): ?>
                <button
                    type="button"
                    class="product-gallery__thumb <?= $i === 0 ? 'is-active' : '' ?>"
                    data-gallery-thumb
                    data-src="<?= base_url($image['path']) ?>"
                    aria-label="Show image <?= $i + 1 ?> of <?= $count ?>"
                    <?= $i === 0 ? 'aria-current="true"' : '' ?>>
                    <img src="<?= base_url($image['path']) ?>" alt="" loading="lazy">
                </button>
            <?php endforeach; ?>
        </div>
    <?php endif; ?>
</div>
