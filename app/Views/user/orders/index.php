<?= $this->extend('layouts/main') ?>
<?= $this->section('content') ?>
<?php
use App\Models\OrderModel;
use App\Models\PaymentModel;
?>
<div class="page-heading">
    <div>
        <div class="page-kicker">YOUR ACCOUNT</div>
        <h1>MY ORDERS.</h1>
        <p>Track your orders and see their delivery and payment status.</p>
    </div>
</div>

<?php if ($orders === []): ?>
    <div class="empty-state">
        <i class="bi bi-receipt" aria-hidden="true"></i>
        <h2 class="h5 fw-bold text-uppercase mb-2">No orders yet</h2>
        <p class="text-muted mb-4">When you place an order it will appear here.</p>
        <a class="btn btn-primary" href="<?= site_url('user/shop') ?>">Browse hardware</a>
    </div>
<?php else: ?>
    <div class="order-list">
        <?php foreach ($orders as $order): ?>
            <?php
            $orderItems = $items[$order['id']] ?? [];
            $payment = $payments[$order['id']] ?? null;
            $open = $order['order_status'] !== 'Cancelled';
            $orderUrl = site_url('user/orders/' . $order['order_number']);
            $notNeeded = $payment && ! $open && in_array($payment['status'], [PaymentModel::AWAITING, PaymentModel::REJECTED], true);
            $canUpload = $payment && $open && in_array($payment['status'], PaymentModel::UPLOADABLE, true);
            $hasCurrent = $payment && $payment['receipt_id'] && in_array($payment['status'], PaymentModel::NEEDS_REVIEW, true);
            $invoice = $invoices[$order['id']] ?? null;
            $invoiceUrl = $invoice ? site_url('invoices/' . $invoice['invoice_number']) : null;
            $invoiceEmail = $invoice ? ($invoiceEmails[$invoice['id']] ?? null) : null;
            ?>
            <article class="order-card">
                <div class="order-card__head">
                    <div>
                        <a class="order-card__number" href="<?= $orderUrl ?>"><?= esc($order['order_number']) ?></a>
                        <span class="text-muted small">Placed <?= esc(date('j M Y, g:i A', strtotime($order['created_at']))) ?></span>
                        <?php if ($invoice): ?><span class="order-card__invoice">Invoice <a href="<?= $invoiceUrl ?>"><?= esc($invoice['invoice_number']) ?></a></span><?php endif; ?>
                    </div>
                    <div class="d-flex flex-wrap gap-2">
                        <span class="order-badge <?= esc(order_badge_class($order['order_status'])) ?>"><?= esc($order['order_status']) ?></span>
                        <?php if ($notNeeded): ?>
                            <span class="order-badge order-badge--muted">No payment needed</span>
                        <?php elseif ($payment): ?>
                            <span class="order-badge <?= esc(PaymentModel::badgeClass($payment['status'])) ?>"><?= esc($payment['status']) ?></span>
                        <?php else: ?>
                            <span class="order-badge <?= esc(order_badge_class($order['payment_status'])) ?>">Payment <?= esc(strtolower($order['payment_status'])) ?></span>
                        <?php endif; ?>
                    </div>
                </div>
                <div class="order-card__body">
                    <span class="order-card__items">
                        <?= esc(implode(', ', array_column($orderItems, 'name_snapshot'))) ?>
                    </span>
                    <span class="order-card__total"><?= count($orderItems) ?> item<?= count($orderItems) === 1 ? '' : 's' ?> · <strong><?= esc(money($order['total_amount'], $order['currency'])) ?></strong></span>
                </div>
                <div class="order-card__payment">
                    <span><i class="bi <?= $payment ? 'bi-bank' : 'bi-cash-coin' ?>" aria-hidden="true"></i> <?= esc(OrderModel::PAYMENT_METHODS[$order['payment_method']] ?? $order['payment_method']) ?></span>
                    <?php if ($invoice): ?>
                        <span class="text-muted"><i class="bi <?= ($invoiceEmail['status'] ?? '') === 'Sent' ? 'bi-envelope-check' : (($invoiceEmail['status'] ?? '') === 'Failed' ? 'bi-envelope-exclamation' : 'bi-envelope') ?>" aria-hidden="true"></i>
                            Invoice email: <strong class="<?= ($invoiceEmail['status'] ?? '') === 'Failed' ? 'text-danger' : '' ?>"><?= esc(match ($invoiceEmail['status'] ?? null) { 'Sent' => 'Sent', 'Failed' => 'Not sent', 'Pending' => 'Pending', default => 'Not sent yet' }) ?></strong>
                            · <?= esc($invoiceEmail['recipient_email'] ?? $accountEmail) ?></span>
                    <?php endif; ?>
                    <?php if ($payment): ?>
                        <span class="text-muted">Receipt: <?= $payment['last_receipt_at'] ? 'uploaded ' . esc(date('j M Y, g:i A', strtotime($payment['last_receipt_at']))) : 'not uploaded' ?></span>
                    <?php endif; ?>
                </div>
                <?php if ($payment && $payment['status'] === PaymentModel::REJECTED && $open): ?>
                    <div class="order-card__notice"><i class="bi bi-exclamation-circle" aria-hidden="true"></i> Receipt rejected: <?= esc($payment['rejection_reason']) ?>. Please upload a corrected receipt.</div>
                <?php endif; ?>
                <div class="order-card__actions">
                    <a class="btn btn-sm btn-light" href="<?= $orderUrl ?>"><i class="bi bi-box-seam" aria-hidden="true"></i> View order</a>
                    <?php if ($invoice): ?>
                        <a class="btn btn-sm btn-light" href="<?= $invoiceUrl ?>"><i class="bi bi-file-earmark-text" aria-hidden="true"></i> View invoice</a>
                        <a class="btn btn-sm btn-light" href="<?= $invoiceUrl ?>/pdf"><i class="bi bi-download" aria-hidden="true"></i> Download PDF</a>
                        <a class="btn btn-sm btn-light" href="<?= $invoiceUrl ?>/print" target="_blank" rel="noopener"><i class="bi bi-printer" aria-hidden="true"></i> Print invoice</a>
                        <form method="post" action="<?= site_url('user/orders/' . $order['order_number'] . '/invoice-email') ?>" class="d-inline-flex">
                            <?= csrf_field() ?>
                            <button class="btn btn-sm btn-light" type="submit"><i class="bi bi-envelope" aria-hidden="true"></i> <?= ($invoiceEmail['status'] ?? '') === 'Sent' ? 'Resend invoice' : 'Email me the invoice' ?></button>
                        </form>
                    <?php endif; ?>
                    <?php if ($canUpload && ! $hasCurrent): ?>
                        <a class="btn btn-sm btn-primary" href="<?= $orderUrl ?>#receipt-upload"><i class="bi bi-upload" aria-hidden="true"></i> <?= $payment['status'] === PaymentModel::REJECTED ? 'Upload corrected receipt' : 'Upload receipt' ?></a>
                    <?php endif; ?>
                    <?php if ($payment && $payment['receipt_id']): ?>
                        <a class="btn btn-sm btn-light" href="<?= $orderUrl ?>/receipts/<?= (int) $payment['receipt_id'] ?>" target="_blank" rel="noopener"><i class="bi bi-eye" aria-hidden="true"></i> View uploaded receipt</a>
                    <?php endif; ?>
                    <?php if ($canUpload && $hasCurrent): ?>
                        <a class="btn btn-sm btn-light" href="<?= $orderUrl ?>#receipt-upload"><i class="bi bi-arrow-repeat" aria-hidden="true"></i> Replace receipt</a>
                    <?php endif; ?>
                    <?php if ($payment): ?>
                        <a class="btn btn-sm btn-light" href="<?= $orderUrl ?>#bank-transfer"><i class="bi bi-bank" aria-hidden="true"></i> View payment details</a>
                    <?php endif; ?>
                </div>
            </article>
        <?php endforeach; ?>
    </div>
<?php endif; ?>
<?= $this->endSection() ?>
