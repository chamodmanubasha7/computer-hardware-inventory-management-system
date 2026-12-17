<?= $this->extend('layouts/main') ?>
<?= $this->section('content') ?>
<div class="page-heading">
    <div>
        <a class="back-link mb-3" href="<?= site_url('admin/legal') ?>"><i class="bi bi-arrow-left" aria-hidden="true"></i><span>COMPLIANCE &amp; LEGAL</span></a>
        <div class="page-kicker mt-2">RECORDS</div>
        <h1>ACCEPTANCE RECORDS.</h1>
        <p>Which version of each document a customer accepted, and when. Records are never edited. Latest 200 shown.</p>
    </div>
</div>
<div class="app-card">
    <?php if ($rows === []): ?>
        <p class="text-muted mb-0">No acceptances recorded yet. Customers accept published checkout documents when they place an order.</p>
    <?php else: ?>
        <div class="table-responsive">
            <table class="table table-sm align-middle mb-0">
                <thead><tr><th scope="col">Accepted</th><th scope="col">Customer</th><th scope="col">Order</th><th scope="col">Document</th><th scope="col">Version</th><th scope="col">Where</th></tr></thead>
                <tbody>
                    <?php foreach ($rows as $row): ?>
                        <tr>
                            <td class="text-nowrap"><?= esc(date('d M Y H:i:s', strtotime($row['accepted_at']))) ?></td>
                            <td><?= esc($row['user_name']) ?> <span class="text-muted small">#<?= (int) $row['user_id'] ?></span></td>
                            <td><?= $row['order_number'] ? '<a href="' . site_url('orders/' . (int) $row['order_id']) . '">' . esc($row['order_number']) . '</a>' : '—' ?></td>
                            <td><?= esc($row['title']) ?></td>
                            <td><a href="<?= site_url('legal/' . $row['slug'] . '/version/' . (int) $row['version_no']) ?>" target="_blank" rel="noopener">v<?= (int) $row['version_no'] ?></a></td>
                            <td><?= esc(ucfirst($row['context'])) ?></td>
                        </tr>
                    <?php endforeach; ?>
                </tbody>
            </table>
        </div>
    <?php endif; ?>
</div>
<?= $this->endSection() ?>
