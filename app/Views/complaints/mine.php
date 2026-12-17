<?= $this->extend('layouts/main') ?>
<?= $this->section('content') ?>
<?php use App\Libraries\Complaints; ?>
<div class="page-heading">
    <div>
        <div class="page-kicker">CUSTOMER CARE</div>
        <h1>MY COMPLAINTS.</h1>
        <p>Report a problem with a product, delivery, payment, refund or warranty, and follow our response. See our <a href="<?= site_url('legal/complaints-policy') ?>">Consumer Complaints Policy</a>.</p>
    </div>
    <div class="page-heading__actions">
        <a class="btn btn-primary" href="<?= site_url('user/complaints/new') ?>"><i class="bi bi-plus-lg" aria-hidden="true"></i><span>Submit a complaint</span></a>
    </div>
</div>

<?php if ($complaints === []): ?>
    <div class="app-card text-center py-5">
        <p class="mb-3">You have not submitted any complaints.</p>
        <a class="btn btn-light" href="<?= site_url('user/complaints/new') ?>">Submit a complaint</a>
    </div>
<?php else: ?>
    <div class="app-card">
        <div class="table-responsive">
            <table class="table align-middle mb-0">
                <thead><tr><th scope="col">Reference</th><th scope="col">Subject</th><th scope="col">Category</th><th scope="col">Order</th><th scope="col">Status</th><th scope="col">Last update</th></tr></thead>
                <tbody>
                    <?php foreach ($complaints as $c): ?>
                        <tr>
                            <td class="text-nowrap"><a href="<?= site_url('user/complaints/' . $c['reference']) ?>"><?= esc($c['reference']) ?></a></td>
                            <td><?= esc($c['subject']) ?></td>
                            <td><?= esc($c['category']) ?></td>
                            <td class="text-nowrap"><?= esc($c['order_number'] ?? '—') ?></td>
                            <td><span class="order-badge <?= Complaints::badgeClass($c['status']) ?>"><?= esc($c['status']) ?></span></td>
                            <td class="text-nowrap"><?= esc(date('d M Y H:i', strtotime($c['updated_at']))) ?></td>
                        </tr>
                    <?php endforeach; ?>
                </tbody>
            </table>
        </div>
    </div>
<?php endif; ?>
<?= $this->endSection() ?>
