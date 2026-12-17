<?php
/**
 * Product image gallery manager for the hardware forms: current images (Main / Remove) and new uploads.
 *
 * @var array  $images asset_images rows
 * @var array  $asset  the hardware row (uses name)
 * @var string $note   optional extra line under the intro
 */
$images = $images ?? [];
$note = $note ?? '';
$maxImages = \App\Models\AssetImageModel::MAX_IMAGES;
$maxSizeMb = \App\Models\AssetImageModel::MAX_SIZE_KB / 1024;
$removed = array_map('intval', (array) old('remove_images', []));
$primaryChoice = (string) old('primary_image', '');
if ($primaryChoice === '' && $images !== []) {
    foreach ($images as $image) {
        if ((int) $image['is_primary'] === 1) {
            $primaryChoice = 'existing-' . $image['id'];
        }
    }
}
?>
<div class="app-card mb-4" data-image-manager data-max-images="<?= (int) $maxImages ?>" data-max-size-mb="<?= esc((string) $maxSizeMb, 'attr') ?>" data-existing-count="<?= count($images) ?>">
    <h2 class="h5 fw-bold text-uppercase mb-1">Product images</h2>
    <p class="text-muted small mb-3">Up to <?= (int) $maxImages ?> images · JPG, PNG or WebP · <?= esc((string) $maxSizeMb) ?> MB each. Larger photos and other formats your browser can open are resized automatically. Choose one as the main image.</p>
    <?php if ($note !== ''): ?><p class="small mb-3"><?= esc($note) ?></p><?php endif; ?>


    <?php if ($images !== []): ?>
        <div class="page-kicker mb-2">Current images</div>
        <div class="image-manager__grid mb-3">
            <?php foreach ($images as $image): ?>
                <?php $isRemoved = in_array((int) $image['id'], $removed, true); ?>
                <div class="image-tile <?= $isRemoved ? 'is-removed' : '' ?>" data-image-tile>
                    <img src="<?= base_url($image['path']) ?>" alt="<?= esc($asset['name'] ?? 'Hardware') ?> image" loading="lazy">
                    <label class="image-tile__primary">
                        <input type="radio" name="primary_image" value="existing-<?= (int) $image['id'] ?>" <?= $primaryChoice === 'existing-' . $image['id'] ? 'checked' : '' ?> <?= $isRemoved ? 'disabled' : '' ?>>
                        <span>Main</span>
                    </label>
                    <label class="image-tile__remove">
                        <input type="checkbox" name="remove_images[]" value="<?= (int) $image['id'] ?>" data-remove-existing <?= $isRemoved ? 'checked' : '' ?>>
                        <span>Remove</span>
                    </label>
                </div>
            <?php endforeach; ?>
        </div>
    <?php endif; ?>

    <input class="visually-hidden" id="asset_images" type="file" name="images[]" accept="image/jpeg,image/png,image/webp" multiple data-image-input>
    <label class="image-drop" for="asset_images" data-image-drop>
        <i class="bi bi-images" aria-hidden="true"></i>
        <span class="image-drop__title">Add images</span>
        <span class="image-drop__hint">Click to choose files or drag them here</span>
    </label>
    <div class="image-manager__status small mt-2" data-image-status role="status" aria-live="polite" hidden></div>
    <div class="alert alert-warning small py-2 mt-2 mb-0" data-image-message role="alert" hidden></div>
    <div class="image-manager__grid mt-3" data-image-previews></div>
    <?php if ($images === []): ?>
        <p class="small text-muted mb-0 mt-2" data-image-empty>No images yet. Items without images show a placeholder in the store.</p>
    <?php endif; ?>
</div>
