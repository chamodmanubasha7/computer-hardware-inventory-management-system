<?= $this->extend('layouts/main') ?>
<?= $this->section('content') ?>
<?php $methods = \App\Models\OrderModel::PAYMENT_METHODS; ?>
<div class="page-heading">
    <div>
        <a class="back-link mb-3" href="<?= site_url('orders') ?>"><i class="bi bi-arrow-left" aria-hidden="true"></i><span>ALL ORDERS</span></a>
        <div class="page-kicker mt-2">ORDER</div>
        <h1><?= esc($order['order_number']) ?></h1>
        <p>Placed <?= esc(date('j M Y, g:i A', strtotime($order['created_at']))) ?> · <?= esc(money($order['total_amount'], $order['currency'])) ?></p>
    </div>
    <div class="page-heading__actions">
        <span class="order-badge <?= esc(order_badge_class($order['order_status'])) ?>"><?= esc($order['order_status']) ?></span>
        <span class="order-badge <?= esc(order_badge_class($order['payment_status'])) ?>">Payment <?= esc(strtolower($order['payment_status'])) ?></span>
        <?php if ($invoice): ?>
            <a class="btn btn-light btn-sm" href="<?= site_url('invoices/' . $invoice['invoice_number']) ?>"><i class="bi bi-file-earmark-text" aria-hidden="true"></i><span>Invoice <?= esc($invoice['invoice_number']) ?></span></a>
            <a class="btn btn-light btn-sm" href="<?= site_url('invoices/' . $invoice['invoice_number'] . '/pdf') ?>" aria-label="Download invoice PDF" title="Download PDF"><i class="bi bi-download" aria-hidden="true"></i></a>
            <a class="btn btn-light btn-sm" href="<?= site_url('invoices/' . $invoice['invoice_number'] . '/print') ?>" target="_blank" rel="noopener" aria-label="Print invoice" title="Print invoice"><i class="bi bi-printer" aria-hidden="true"></i></a>
        <?php endif; ?>
    </div>
</div>

<div class="store-layout">
    <div>
        <section class="app-card mb-4">
            <h2 class="h5 fw-bold text-uppercase mb-4">Items</h2>
            <ul class="summary-lines">
                <?php foreach ($items as $item): ?>
                    <?php $image = ! empty($item['image_snapshot']) && is_file(FCPATH . $item['image_snapshot']) ? $item['image_snapshot'] : null; ?>
                    <li>
                        <span class="summary-lines__media">
                            <?php if ($image): ?><img src="<?= base_url($image) ?>" alt="" loading="lazy"><?php else: ?><i class="bi bi-image" aria-hidden="true"></i><?php endif; ?>
                        </span>
                        <span class="summary-lines__text">
                            <a class="fw-bold text-reset" href="<?= site_url('assets/' . $item['asset_id']) ?>"><?= esc($item['name_snapshot']) ?></a>
                            <span><?= esc($item['asset_tag_snapshot']) ?><?= $item['brand_model_snapshot'] ? ' · ' . esc($item['brand_model_snapshot']) : '' ?> · Qty <?= (int) $item['quantity'] ?></span>
                        </span>
                        <span class="summary-lines__price"><?= esc(money($item['subtotal'], $order['currency'])) ?></span>
                    </li>
                <?php endforeach; ?>
            </ul>
            <dl class="order-totals">
                <div><dt>Subtotal</dt><dd><?= esc(money($order['subtotal'], $order['currency'])) ?></dd></div>
                <div><dt>Delivery</dt><dd><?= (float) $order['delivery_fee'] > 0 ? esc(money($order['delivery_fee'], $order['currency'])) : 'Free' ?></dd></div>
                <div class="order-summary__total"><dt>Total</dt><dd><?= esc(money($order['total_amount'], $order['currency'])) ?></dd></div>
            </dl>
        </section>

        <section class="app-card">
            <h2 class="h5 fw-bold text-uppercase mb-4">History</h2>
            <ul class="order-timeline">
                <?php foreach ($events as $event): ?>
                    <li>
                        <span class="order-timeline__when"><?= esc(date('j M Y, g:i A', strtotime($event['created_at']))) ?> · <?= esc($event['user_name'] ? $event['user_name'] . ' (' . ucfirst((string) $event['user_role']) . ')' : 'System') ?></span>
                        <strong><?= $event['type'] === 'payment_note' ? 'Internal payment note' : ($event['type'] === 'payment' ? 'Payment ' . esc(strtolower($event['value'])) : esc($event['value'])) ?></strong>
                        <?php if (! empty($event['note'])): ?><span class="text-muted small d-block"><?= esc($event['note']) ?></span><?php endif; ?>
                    </li>
                <?php endforeach; ?>
            </ul>
        </section>
    </div>

    <aside>
        <section class="order-summary mb-4">
            <h2 class="order-summary__title">Update status</h2>
            <?php if ($nextStatuses === []): ?>
                <p class="small text-muted mb-0">
                    <?= in_array($order['order_status'], ['Delivered', 'Cancelled'], true)
                        ? 'This order is ' . strtolower($order['order_status']) . '; no further status changes.'
                        : 'The next step for a ' . strtolower($order['order_status']) . ' order is taken by an administrator.' ?>
                </p>
            <?php else: ?>
                <form method="post" action="<?= site_url('orders/' . $order['id'] . '/status') ?>">
                    <?= csrf_field() ?>
                    <label class="form-label" for="new_status">Move to</label>
                    <select class="form-select mb-3" id="new_status" name="order_status" required>
                        <?php foreach ($nextStatuses as $status): ?>
                            <option value="<?= esc($status) ?>"><?= esc($status) ?></option>
                        <?php endforeach; ?>
                    </select>
                    <label class="form-label" for="status_note">Note <span class="text-muted">(optional, shown in history)</span></label>
                    <input class="form-control mb-3" id="status_note" name="note" maxlength="500" placeholder="e.g. courier and tracking number">
                    <button class="btn btn-primary w-100" type="submit">Update status</button>
                </form>
                <?php if (in_array('Cancelled', $nextStatuses, true)): ?>
                    <p class="small text-muted mt-2 mb-0">Cancelling releases the hardware back to Available.</p>
                <?php endif; ?>
            <?php endif; ?>
        </section>

        <section class="order-summary mb-4">
            <h2 class="order-summary__title">Payment</h2>
            <p class="mb-1"><?= esc($methods[$order['payment_method']] ?? $order['payment_method']) ?></p>
            <span class="order-badge <?= esc(order_badge_class($order['payment_status'])) ?>"><?= esc($order['payment_status']) ?></span>
            <?php if (! empty($order['payment_reference'])): ?><p class="small text-muted mt-2 mb-0">Reference: <?= esc($order['payment_reference']) ?></p><?php endif; ?>
            <?php if ($bankPayment): ?>
                <p class="mt-3 mb-2"><span class="order-badge <?= esc(\App\Models\PaymentModel::badgeClass($bankPayment['status'])) ?>"><?= esc($bankPayment['status']) ?></span></p>
                <a class="btn <?= in_array($bankPayment['status'], \App\Models\PaymentModel::NEEDS_REVIEW, true) ? 'btn-primary' : 'btn-light' ?> w-100" href="<?= site_url('payments/' . $bankPayment['id']) ?>"><i class="bi bi-patch-check" aria-hidden="true"></i> Bank transfer verification</a>
                <?php if ($order['order_status'] === 'Pending' && $bankPayment['status'] !== \App\Models\PaymentModel::VERIFIED): ?>
                    <p class="small text-muted mt-2 mb-0">The order is confirmed automatically when its payment is verified.</p>
                <?php endif; ?>
            <?php elseif ($canManagePayment): ?>
                <form method="post" action="<?= site_url('orders/' . $order['id'] . '/payment') ?>" class="mt-3 pt-3 border-top">
                    <?= csrf_field() ?>
                    <label class="form-label" for="payment_status">Set payment to</label>
                    <select class="form-select mb-3" id="payment_status" name="payment_status" required>
                        <?php foreach (\App\Models\OrderModel::PAYMENT_STATUSES as $status): ?>
                            <?php if ($status !== $order['payment_status']): ?><option value="<?= esc($status) ?>"><?= esc($status) ?></option><?php endif; ?>
                        <?php endforeach; ?>
                    </select>
                    <label class="form-label" for="payment_reference">Verification reference</label>
                    <input class="form-control mb-1" id="payment_reference" name="payment_reference" maxlength="120" placeholder="Receipt, bank or transaction reference">
                    <div class="form-text mb-3">Required for Paid and Refunded. Only record a payment once you have verified it.</div>
                    <input class="form-control mb-3" name="note" maxlength="500" placeholder="Note (optional)" aria-label="Payment note">
                    <button class="btn btn-light w-100" type="submit">Update payment</button>
                </form>
            <?php else: ?>
                <p class="small text-muted mt-2 mb-0">Payments are verified and recorded by an administrator.</p>
            <?php endif; ?>
        </section>

        <section class="order-summary">
            <h2 class="order-summary__title">Customer &amp; delivery</h2>
            <p class="mb-1 fw-semibold"><?= esc($order['customer_name']) ?></p>
            <p class="small mb-3"><?= esc($order['customer_email']) ?><br><?= esc($order['customer_phone']) ?></p>
            <p class="small text-muted mb-0"><?= esc($order['delivery_address']) ?><br><?= esc($order['delivery_city']) ?> <?= esc($order['delivery_postal_code']) ?></p>
            <?php if (! empty($order['delivery_notes'])): ?><p class="small text-muted mt-3 mb-0">Note: <?= esc($order['delivery_notes']) ?></p><?php endif; ?>
        </section>
        <?= view('components/order-acceptances', ['acceptances' => $acceptances], ['saveData' => false]) ?>
    </aside>
</div>
<?= $this->endSection() ?>
