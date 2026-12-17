<?php
$variant = $variant ?? 'primary';
$href = $href ?? site_url('/');
$class = $class ?? '';
$label = $label ?? 'Hardware Inventory System';
?>
<a class="brand-wordmark brand-wordmark--<?= esc($variant) ?> <?= esc($class) ?>" href="<?= esc($href) ?>" aria-label="<?= esc($label) ?>">
    <span class="brand-wordmark__main">HARDWARE</span>
    <span class="brand-wordmark__sub">INVENTORY SYSTEM</span>
</a>
