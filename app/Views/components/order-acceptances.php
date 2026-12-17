<?php
/** Terms accepted when the order was placed (exact versions), with links to those versions. */
$acceptances = $acceptances ?? [];
?>
<section class="order-summary mt-4">
    <h2 class="order-summary__title">Terms accepted</h2>
    <?php if ($acceptances === []): ?>
        <p class="small text-muted mb-0">No terms were recorded for this order (it was placed before terms were published at checkout).</p>
    <?php else: ?>
        <ul class="list-unstyled small mb-2">
            <?php foreach ($acceptances as $a): ?>
                <li class="mb-1"><a href="<?= site_url('legal/' . $a['slug'] . '/version/' . (int) $a['version_no']) ?>" target="_blank" rel="noopener"><?= esc($a['title']) ?></a> — version <?= (int) $a['version_no'] ?></li>
            <?php endforeach; ?>
        </ul>
        <p class="small text-muted mb-0">Accepted <?= esc(date('d M Y, H:i', strtotime($acceptances[0]['accepted_at']))) ?>.</p>
    <?php endif; ?>
</section>
