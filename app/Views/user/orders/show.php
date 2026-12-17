<?= $this->extend('layouts/main') ?>
<?= $this->section('content') ?>
<?php
$methods = \App\Models\OrderModel::PAYMENT_METHODS;
$steps = ['Pending' => 'Placed', 'Confirmed' => 'Confirmed', 'Processing' => 'Processing', 'Shipped' => 'Shipped', 'Delivered' => 'Delivered'];
$reached = array_search($order['order_status'], array_keys($steps), true);
$cancelled = $order['order_status'] === 'Cancelled';
use App\Models\PaymentModel;
use App\Models\PaymentReceiptModel;
use App\Models\InvoiceModel;

$isBank = $payment !== null;
$current = null;
foreach ($receipts as $r) {
    if ($r['status'] === PaymentReceiptModel::CURRENT) {
        $current = $r;
        break;
    }
}
$canUpload = $isBank && ! $cancelled && in_array($payment['status'], PaymentModel::UPLOADABLE, true);
$receiptBadge = static fn (string $status): string => match ($status) {
    PaymentReceiptModel::ACCEPTED => 'order-badge--success',
    PaymentReceiptModel::REJECTED => 'order-badge--danger',
    PaymentReceiptModel::REPLACED => 'order-badge--muted',
    default => 'order-badge--info',
};
$paymentLabel = $isBank && $cancelled && in_array($payment['status'], [PaymentModel::AWAITING, PaymentModel::REJECTED], true) ? 'No payment needed' : ($isBank ? $payment['status'] : null);
$paymentClass = $paymentLabel === 'No payment needed' ? 'order-badge--muted' : ($isBank ? PaymentModel::badgeClass($payment['status']) : '');
$canCancel = $order['order_status'] === 'Pending'
    && (! $isBank || ! in_array($payment['status'], [PaymentModel::UPLOADED, PaymentModel::REVIEW, PaymentModel::VERIFIED], true));
?>
<?php if ($justPlaced): ?>
    <div class="order-confirmation">
        <i class="bi bi-check-circle" aria-hidden="true"></i>
        <div>
            <h2>Order placed successfully.</h2>
            <p>We have reserved your hardware; <?= $isBank ? 'transfer the total and upload your receipt below to complete your payment.' : 'the store will confirm your order shortly.' ?></p>
            <dl class="order-confirmation__facts">
                <div><dt>Order number</dt><dd><?= esc($order['order_number']) ?></dd></div>
                <?php if ($invoice): ?><div><dt>Invoice number</dt><dd><?= esc($invoice['invoice_number']) ?></dd></div><?php endif; ?>
                <div><dt>Total amount</dt><dd><?= esc(money($order['total_amount'], $order['currency'])) ?></dd></div>
                <div><dt>Payment method</dt><dd><?= esc($methods[$order['payment_method']] ?? $order['payment_method']) ?></dd></div>
                <div><dt>Payment status</dt><dd><?= esc($invoice ? ($order['payment_method'] === 'cod' && $invoice['payment_status'] === 'Awaiting Payment' ? 'Payment Pending (pay on delivery)' : $invoice['payment_status']) : $order['payment_status']) ?></dd></div>
            </dl>
            <?php if ($invoice): ?>
                <?= view('components/invoice-email-status', ['invoiceEmail' => $invoiceEmail]) ?>
            <?php endif; ?>
            <div class="order-confirmation__actions">
                <?php if ($invoice): ?>
                    <a class="btn btn-primary btn-sm" href="<?= site_url('invoices/' . $invoice['invoice_number']) ?>"><i class="bi bi-file-earmark-text" aria-hidden="true"></i> View invoice</a>
                    <a class="btn btn-light btn-sm" href="<?= site_url('invoices/' . $invoice['invoice_number'] . '/pdf') ?>"><i class="bi bi-download" aria-hidden="true"></i> Download invoice PDF</a>
                <?php endif; ?>
                <a class="btn btn-light btn-sm" href="<?= site_url('user/orders') ?>"><i class="bi bi-list-ul" aria-hidden="true"></i> View my orders</a>
            </div>
        </div>
    </div>
<?php endif; ?>

<div class="page-heading">
    <div>
        <a class="back-link mb-3" href="<?= site_url('user/orders') ?>"><i class="bi bi-arrow-left" aria-hidden="true"></i><span>MY ORDERS</span></a>
        <div class="page-kicker mt-2">ORDER</div>
        <h1><?= esc($order['order_number']) ?></h1>
        <p>Placed <?= esc(date('j M Y, g:i A', strtotime($order['created_at']))) ?></p>
    </div>
    <div class="page-heading__actions">
        <span class="order-badge <?= esc(order_badge_class($order['order_status'])) ?>"><?= esc($order['order_status']) ?></span>
        <?php if ($isBank): ?>
            <span class="order-badge <?= esc($paymentClass) ?>"><?= esc($paymentLabel) ?></span>
        <?php else: ?>
            <span class="order-badge <?= esc(order_badge_class($order['payment_status'])) ?>">Payment <?= esc(strtolower($order['payment_status'])) ?></span>
        <?php endif; ?>
    </div>
</div>

<?php if ($cancelled): ?>
    <div class="alert alert-secondary small">This order was cancelled. Its hardware has been released.</div>
<?php else: ?>
    <ol class="order-tracker" aria-label="Order progress">
        <?php foreach (array_values($steps) as $i => $label): ?>
            <li class="<?= $reached !== false && $i <= $reached ? 'is-done' : '' ?> <?= $i === $reached ? 'is-current' : '' ?>">
                <span class="order-tracker__dot" aria-hidden="true"></span><?= esc($label) ?>
            </li>
        <?php endforeach; ?>
    </ol>
<?php endif; ?>

<?php if ($isBank): ?>
    <section class="app-card bank-transfer-section mb-4" id="bank-transfer">
        <div class="d-flex flex-wrap justify-content-between align-items-start gap-2 mb-3">
            <div>
                <div class="page-kicker">PAYMENT</div>
                <h2 class="h5 fw-bold text-uppercase mb-0">Bank transfer</h2>
            </div>
            <span class="order-badge <?= esc($paymentClass) ?>"><?= esc($paymentLabel) ?></span>
        </div>
        <?php if (! $cancelled): ?>
            <?= view('components/payment-steps', ['payment' => $payment], ['saveData' => false]) ?>
        <?php endif; ?>

        <?php if ($payment['status'] === PaymentModel::REJECTED && ! $cancelled): ?>
            <div class="alert alert-danger small"><strong>Payment rejected.</strong> <?= esc($payment['rejection_reason']) ?>. Please upload a corrected receipt below.</div>
        <?php elseif ($payment['status'] === PaymentModel::VERIFIED): ?>
            <div class="alert alert-success small mb-0"><strong>Payment verified.</strong> Thank you, your payment of <?= esc(money($payment['amount'], $payment['currency'])) ?> was confirmed<?= $payment['verified_at'] ? ' on ' . esc(date('j M Y, g:i A', strtotime($payment['verified_at']))) : '' ?>.</div>
        <?php elseif ($payment['status'] === PaymentModel::REFUNDED): ?>
            <div class="alert alert-secondary small mb-0">This payment has been refunded.</div>
        <?php elseif (in_array($payment['status'], PaymentModel::NEEDS_REVIEW, true)): ?>
            <div class="alert alert-info small"><?= $payment['status'] === PaymentModel::REVIEW ? 'The store is checking your bank transfer.' : 'Your receipt was received and is waiting for verification.' ?> This page will show the result once it is checked.</div>
        <?php elseif ($cancelled): ?>
            <div class="alert alert-secondary small mb-0">This order was cancelled, so no payment is needed.</div>
        <?php endif; ?>

        <?php if ($canUpload && $payment['status'] !== PaymentModel::REVIEW && $payment['status'] !== PaymentModel::UPLOADED): ?>
            <?php if ($bankAccounts === []): ?>
                <p class="small text-muted">The store's bank details are being updated. Please contact the store for the account to pay into.</p>
            <?php else: ?>
                <div class="bank-card-grid mb-3">
                    <?php foreach ($bankAccounts as $account): ?>
                        <?= view('components/bank-account-card', ['account' => $account, 'amount' => money($payment['amount'], $payment['currency']), 'amountRaw' => number_format((float) $payment['amount'], 2, '.', ''), 'reference' => $order['order_number']], ['saveData' => false]) ?>
                    <?php endforeach; ?>
                </div>
            <?php endif; ?>
            <?= view('components/payment-instructions', ['orderNumber' => $order['order_number']], ['saveData' => false]) ?>
        <?php elseif ($canUpload): ?>
            <details class="payment-details-toggle mb-3">
                <summary>View payment details and instructions</summary>
                <div class="bank-card-grid my-3">
                    <?php foreach ($bankAccounts as $account): ?>
                        <?= view('components/bank-account-card', ['account' => $account, 'amount' => money($payment['amount'], $payment['currency']), 'amountRaw' => number_format((float) $payment['amount'], 2, '.', ''), 'reference' => $order['order_number']], ['saveData' => false]) ?>
                    <?php endforeach; ?>
                </div>
                <?= view('components/payment-instructions', ['orderNumber' => $order['order_number']], ['saveData' => false]) ?>
            </details>
        <?php endif; ?>

        <?php if ($canUpload): ?>
            <form method="post" action="<?= site_url('user/orders/' . $order['order_number'] . '/receipt') ?>" enctype="multipart/form-data" id="receipt-upload" class="receipt-upload" data-submit-once data-receipt-form>
                <?= csrf_field() ?>
                <h3 class="receipt-upload__title"><?= $current ? 'Replace payment receipt' : 'Upload payment receipt' ?></h3>
                <?php if ($current): ?><p class="small text-muted mb-3">You can replace your receipt until the payment is verified. The store sees the newest one.</p><?php endif; ?>
                <label class="receipt-drop" data-receipt-drop>
                    <input type="file" name="receipt" accept=".jpg,.jpeg,.png,.webp,.pdf,image/jpeg,image/png,image/webp,application/pdf" required data-receipt-input>
                    <span class="receipt-drop__empty" data-receipt-empty>
                        <i class="bi bi-cloud-arrow-up" aria-hidden="true"></i>
                        <strong>Choose your deposit slip or transfer screenshot</strong>
                        <span>Drag a file here or click to choose · JPG, PNG, WebP or PDF, up to <?= PaymentReceiptModel::MAX_SIZE_KB / 1024 ?> MB</span>
                    </span>
                    <span class="receipt-drop__preview" data-receipt-preview hidden></span>
                </label>
                <div class="row g-3 mt-1">
                    <?php if (count($bankAccounts) > 1): ?>
                        <div class="col-md-6">
                            <label class="form-label" for="bank_account_id">Account you paid into</label>
                            <select class="form-select" id="bank_account_id" name="bank_account_id" required>
                                <option value="">Choose…</option>
                                <?php foreach ($bankAccounts as $account): ?>
                                    <option value="<?= (int) $account['id'] ?>"><?= esc($account['bank_name'] . ' · ' . $account['account_number']) ?></option>
                                <?php endforeach; ?>
                            </select>
                        </div>
                    <?php endif; ?>
                    <div class="col-md-6">
                        <label class="form-label" for="transaction_reference">Bank transaction reference <span class="text-muted">(optional)</span></label>
                        <input class="form-control" id="transaction_reference" name="transaction_reference" maxlength="120" placeholder="From your slip or banking app">
                    </div>
                </div>
                <button class="btn btn-primary mt-3" type="submit" data-busy-label="Uploading receipt…"><i class="bi bi-upload" aria-hidden="true"></i> <?= $current ? 'Replace receipt' : 'Upload receipt' ?></button>
            </form>
        <?php endif; ?>

        <?php if ($receipts !== []): ?>
            <h3 class="receipt-upload__title mt-4">Your receipts</h3>
            <ul class="receipt-list">
                <?php foreach ($receipts as $receipt): ?>
                    <li>
                        <i class="bi <?= $receipt['mime_type'] === 'application/pdf' ? 'bi-file-earmark-pdf' : 'bi-file-earmark-image' ?>" aria-hidden="true"></i>
                        <span class="receipt-list__name">
                            <a href="<?= site_url('user/orders/' . $order['order_number'] . '/receipts/' . $receipt['id']) ?>" target="_blank" rel="noopener"><?= esc($receipt['original_name']) ?></a>
                            <span class="text-muted small d-block">Uploaded <?= esc(date('j M Y, g:i A', strtotime($receipt['created_at']))) ?></span>
                        </span>
                        <span class="order-badge <?= esc($receiptBadge($receipt['status'])) ?>"><?= esc($receipt['status'] === PaymentReceiptModel::CURRENT ? 'Awaiting verification' : $receipt['status']) ?></span>
                        <span class="receipt-list__actions">
                            <a class="btn btn-sm btn-light" href="<?= site_url('user/orders/' . $order['order_number'] . '/receipts/' . $receipt['id']) ?>" target="_blank" rel="noopener" aria-label="View <?= esc($receipt['original_name'], 'attr') ?>"><i class="bi bi-eye" aria-hidden="true"></i></a>
                            <a class="btn btn-sm btn-light" href="<?= site_url('user/orders/' . $order['order_number'] . '/receipts/' . $receipt['id']) ?>?download=1" aria-label="Download <?= esc($receipt['original_name'], 'attr') ?>"><i class="bi bi-download" aria-hidden="true"></i></a>
                        </span>
                    </li>
                <?php endforeach; ?>
            </ul>
        <?php endif; ?>
    </section>
<?php endif; ?>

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
                            <strong><?= esc($item['name_snapshot']) ?></strong>
                            <span><?= esc($item['brand_model_snapshot'] ?: $item['asset_tag_snapshot']) ?> · Qty <?= (int) $item['quantity'] ?> × <?= esc(money($item['unit_price'], $order['currency'])) ?></span>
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
            <h2 class="h5 fw-bold text-uppercase mb-4">Order history</h2>
            <ul class="order-timeline">
                <?php foreach ($events as $event): ?>
                    <li>
                        <span class="order-timeline__when"><?= esc(date('j M Y, g:i A', strtotime($event['created_at']))) ?></span>
                        <strong><?= $event['type'] === 'payment' ? 'Payment ' . esc(strtolower($event['value'])) : esc($event['value']) ?></strong>
                        <?php if (! empty($event['note']) && $event['type'] !== 'payment'): ?><span class="text-muted small d-block"><?= esc($event['note']) ?></span><?php endif; ?>
                    </li>
                <?php endforeach; ?>
            </ul>
        </section>
    </div>

    <aside>
        <section class="order-summary mb-4">
            <h2 class="order-summary__title">Delivery</h2>
            <p class="mb-1 fw-semibold"><?= esc($order['customer_name']) ?></p>
            <p class="small text-muted mb-3"><?= esc($order['delivery_address']) ?><br><?= esc($order['delivery_city']) ?> <?= esc($order['delivery_postal_code']) ?></p>
            <p class="small mb-0"><?= esc($order['customer_phone']) ?><br><?= esc($order['customer_email']) ?></p>
            <?php if (! empty($order['delivery_notes'])): ?><p class="small text-muted mt-3 mb-0">Note: <?= esc($order['delivery_notes']) ?></p><?php endif; ?>
        </section>

        <section class="order-summary mb-4">
            <h2 class="order-summary__title">Payment</h2>
            <p class="mb-2"><?= esc($methods[$order['payment_method']] ?? $order['payment_method']) ?></p>
            <?php if ($isBank): ?>
                <span class="order-badge <?= esc($paymentClass) ?>"><?= esc($paymentLabel) ?></span>
                <p class="small text-muted mt-3 mb-0">Amount: <strong><?= esc(money($payment['amount'], $payment['currency'])) ?></strong></p>
                <p class="small text-muted mt-1 mb-0">Receipt: <?= $current ? 'uploaded ' . esc(date('j M Y, g:i A', strtotime($current['created_at']))) : (array_filter($receipts, static fn ($r) => $r['status'] === PaymentReceiptModel::ACCEPTED) ? 'accepted' : 'not uploaded yet') ?></p>
                <?php if ($canUpload): ?><a class="btn btn-light btn-sm w-100 mt-3" href="#bank-transfer"><?= $current ? 'Replace receipt' : 'Upload payment receipt' ?></a><?php endif; ?>
            <?php else: ?>
                <span class="order-badge <?= esc(order_badge_class($order['payment_status'])) ?>"><?= esc($order['payment_status']) ?></span>
            <?php endif; ?>
            <?php if (! $isBank && $order['payment_method'] === 'cod' && $order['payment_status'] === 'Pending' && ! $cancelled): ?>
                <p class="small text-muted mt-3 mb-0">Please have <?= esc(money($order['total_amount'], $order['currency'])) ?> ready on delivery.</p>
            <?php endif; ?>
        </section>

        <?php if ($invoice): ?>
            <?php $invoiceUrl = site_url('invoices/' . $invoice['invoice_number']); ?>
            <section class="order-summary mb-4" id="invoice">
                <h2 class="order-summary__title">Invoice</h2>
                <p class="mb-2 fw-semibold"><?= esc($invoice['invoice_number']) ?></p>
                <span class="order-badge <?= esc(InvoiceModel::paymentBadgeClass($invoice['payment_status'])) ?>"><?= esc($invoice['payment_status']) ?></span>
                <div class="mt-3"><?= view('components/invoice-email-status', ['invoiceEmail' => $invoiceEmail, 'compact' => true]) ?></div>
                <div class="d-grid gap-2 mt-3">
                    <a class="btn btn-light btn-sm" href="<?= $invoiceUrl ?>"><i class="bi bi-file-earmark-text" aria-hidden="true"></i> View invoice</a>
                    <a class="btn btn-light btn-sm" href="<?= $invoiceUrl ?>/pdf"><i class="bi bi-download" aria-hidden="true"></i> Download PDF</a>
                    <a class="btn btn-light btn-sm" href="<?= $invoiceUrl ?>/print" target="_blank" rel="noopener"><i class="bi bi-printer" aria-hidden="true"></i> Print invoice</a>
                    <form method="post" action="<?= site_url('user/orders/' . $order['order_number'] . '/invoice-email') ?>" class="d-grid">
                        <?= csrf_field() ?>
                        <button class="btn btn-light btn-sm" type="submit"><i class="bi bi-envelope" aria-hidden="true"></i> Email me this invoice</button>
                    </form>
                </div>
                <p class="small text-muted mt-2 mb-0">Invoices are sent only to your account email address.</p>
            </section>
        <?php endif; ?>

        <?php if ($canCancel): ?>
            <form method="post" action="<?= site_url('user/orders/' . $order['order_number'] . '/cancel') ?>" data-confirm-title="Cancel this order?" data-confirm-message="Order <?= esc($order['order_number'], 'attr') ?> will be cancelled and its hardware released." data-confirm-button="Cancel order" data-confirm-variant="danger">
                <?= csrf_field() ?>
                <button class="btn btn-outline-danger w-100" type="submit">Cancel order</button>
            </form>
            <p class="small text-muted mt-2">You can cancel until the store confirms the order.</p>
        <?php elseif ($order['order_status'] === 'Pending' && $isBank): ?>
            <p class="small text-muted">You have sent a payment receipt, so this order can no longer be cancelled online. Please contact the store to cancel and arrange a refund.</p>
        <?php endif; ?>

        <?= view('components/order-acceptances', ['acceptances' => $acceptances], ['saveData' => false]) ?>
        <p class="small mt-3"><a href="<?= site_url('user/complaints/new') ?>?order=<?= esc($order['order_number'], 'url') ?>"><i class="bi bi-chat-left-text" aria-hidden="true"></i> Report a problem with this order</a></p>
    </aside>
</div>
<?= $this->endSection() ?>
