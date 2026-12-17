<?php
/**
 * Small square thumbnail of a hardware item's main image, for tables and lists.
 * Shows a neutral icon when there is no image or its file is missing.
 *
 * @var array $asset assets row (uses image and name)
 */
$hasImage = ! empty($asset['image']) && is_file(FCPATH . $asset['image']);
?>
<span class="asset-thumb">
    <?php if ($hasImage): ?>
        <img src="<?= base_url($asset['image']) ?>" alt="" loading="lazy" decoding="async">
    <?php else: ?>
        <i class="bi bi-image" aria-hidden="true"></i>
    <?php endif; ?>
</span>
