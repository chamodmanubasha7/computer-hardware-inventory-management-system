<?= $this->extend('layouts/main') ?>
<?= $this->section('content') ?>
<?php
use App\Libraries\BankTransfer;
use App\Models\PaymentModel;
use App\Models\PaymentReceiptModel;

$current = null;
foreach ($receipts as $r) {
    if ($r['status'] === PaymentReceiptModel::CURRENT) {
        $current = $r;
        break;
    }
}
// The receipt to preview: the one awaiting verification, otherwise the one that was accepted.
$shown = $current;
if (! $shown) {
    foreach ($receipts as $r) {
        if ($r['status'] === PaymentReceiptModel::ACCEPTED) {
            $shown = $r;
            break;
        }
    }
}
$kb = static fn (array $r): string => number_format(max(1, (int) ceil($r['file_size'] / 1024))) . ' KB';
$needsReview = in_array($payment['status'], PaymentModel::NEEDS_REVIEW, true);
$cancelled = $payment['order_status'] === 'Cancelled';
$receiptUrl = static fn (array $r): string => site_url('payments/' . $payment['id'] . '/receipts/' . $r['id']);
$amount = money($payment['amount'], $payment['currency']);
?>
<div class="page-heading">
    <div>
        <a class="back-link mb-3" href="<?= site_url('payments') ?>"><i class="bi bi-arrow-left" aria-hidden="true"></i><span>BANK TRANSFER VERIFICATION</span></a>
        <div class="page-kicker mt-2">PAYMENT</div>
        <h1><?= esc($payment['reference_number']) ?></h1>
        <p><?= esc($amount) ?> · <?= esc($payment['customer_name']) ?> · ordered <?= esc(date('j M Y, g:i A', strtotime($payment['order_created_at']))) ?></p>
    </div>
    <div class="page-heading__actions">
        <span class="order-badge <?= esc(PaymentModel::badgeClass($payment['status'])) ?>"><?= esc($payment['status']) ?></span>
        <a class="btn btn-light" href="<?= site_url('orders/' . $payment['order_id']) ?>"><i class="bi bi-receipt" aria-hidden="true"></i><span>Open order</span></a>
    </div>
</div>

<?php if ($cancelled): ?>
    <div class="alert alert-secondary small">This order was cancelled<?= $payment['status'] === PaymentModel::VERIFIED ? '. The payment was verified, so arrange a refund and record it below.' : '.' ?></div>
<?php endif; ?>

<div class="store-layout">
    <div>
        <section class="app-card mb-4">
            <h2 class="h5 fw-bold text-uppercase mb-3">Payment receipt</h2>
            <?php if (! $shown && $receipts === []): ?>
                <p class="text-muted mb-0">The customer has not uploaded a receipt yet.</p>
            <?php elseif ($shown): ?>
                <?php $isPdf = $shown['mime_type'] === 'application/pdf'; ?>
                <?php if ($shown !== $current): ?><p class="small text-muted mb-2">Accepted receipt:</p><?php endif; ?>
                <div class="receipt-viewer <?= $isPdf ? 'receipt-viewer--pdf' : '' ?>" <?= $isPdf ? '' : 'data-receipt-zoom' ?>>
                    <?php if ($isPdf): ?>
                        <iframe src="<?= $receiptUrl($shown) ?>#toolbar=1&amp;view=FitH" title="PDF receipt for <?= esc($payment['reference_number'], 'attr') ?>" loading="lazy"></iframe>
                    <?php else: ?>
                        <img src="<?= $receiptUrl($shown) ?>" alt="Payment receipt for <?= esc($payment['reference_number'], 'attr') ?>" title="Click to zoom">
                    <?php endif; ?>
                </div>
                <div class="receipt-toolbar">
                    <span class="small text-muted">Uploaded <?= esc(date('j M Y, g:i A', strtotime($shown['created_at']))) ?> · <?= esc($shown['original_name']) ?> · <?= esc($kb($shown)) ?></span>
                    <span class="d-flex gap-2">
                        <?php if (! $isPdf): ?><button type="button" class="btn btn-sm btn-light" data-receipt-zoom-toggle><i class="bi bi-zoom-in" aria-hidden="true"></i> <span>Zoom</span></button><?php endif; ?>
                        <a class="btn btn-sm btn-light" href="<?= $receiptUrl($shown) ?>" target="_blank" rel="noopener"><i class="bi bi-box-arrow-up-right" aria-hidden="true"></i> Open</a>
                        <a class="btn btn-sm btn-primary" href="<?= $receiptUrl($shown) ?>?download=1"><i class="bi bi-download" aria-hidden="true"></i> Download</a>
                    </span>
                </div>
            <?php else: ?>
                <p class="text-muted mb-0">No receipt is waiting for verification. Earlier receipts are listed below.</p>
            <?php endif; ?>

            <?php if ($receipts !== []): ?>
                <h3 class="receipt-upload__title mt-4">All receipts</h3>
                <ul class="receipt-list">
                    <?php foreach ($receipts as $receipt): ?>
                        <li>
                            <i class="bi <?= $receipt['mime_type'] === 'application/pdf' ? 'bi-file-earmark-pdf' : 'bi-file-earmark-image' ?>" aria-hidden="true"></i>
                            <span class="receipt-list__name">
                                <a href="<?= $receiptUrl($receipt) ?>" target="_blank" rel="noopener"><?= esc($receipt['original_name']) ?></a>
                                <span class="text-muted small d-block"><?= esc(date('j M Y, g:i A', strtotime($receipt['created_at']))) ?> · <?= esc($kb($receipt)) ?> · SHA-256 <?= esc(substr($receipt['file_hash'], 0, 12)) ?>…</span>
                            </span>
                            <span class="order-badge <?= esc(match ($receipt['status']) { 'Accepted' => 'order-badge--success', 'Rejected' => 'order-badge--danger', 'Replaced' => 'order-badge--muted', default => 'order-badge--info' }) ?>"><?= esc($receipt['status']) ?></span>
                            <span class="receipt-list__actions">
                                <a class="btn btn-sm btn-light" href="<?= $receiptUrl($receipt) ?>" target="_blank" rel="noopener" aria-label="View <?= esc($receipt['original_name'], 'attr') ?>"><i class="bi bi-eye" aria-hidden="true"></i></a>
                                <a class="btn btn-sm btn-light" href="<?= $receiptUrl($receipt) ?>?download=1" aria-label="Download <?= esc($receipt['original_name'], 'attr') ?>"><i class="bi bi-download" aria-hidden="true"></i></a>
                            </span>
                        </li>
                    <?php endforeach; ?>
                </ul>
            <?php endif; ?>
        </section>

        <section class="app-card mb-4">
            <h2 class="h5 fw-bold text-uppercase mb-3">Payment history</h2>
            <?php if ($events === []): ?>
                <p class="text-muted mb-0">No payment activity yet.</p>
            <?php else: ?>
                <ul class="order-timeline">
                    <?php foreach ($events as $event): ?>
                        <li class="<?= $event['type'] === BankTransfer::NOTE_EVENT ? 'is-note' : '' ?>">
                            <span class="order-timeline__when"><?= esc(date('j M Y, g:i A', strtotime($event['created_at']))) ?> · <?= esc($event['user_name'] ? $event['user_name'] . ' (' . ucfirst((string) $event['user_role']) . ')' : 'System') ?></span>
                            <strong><?= $event['type'] === BankTransfer::NOTE_EVENT ? 'Internal note' : ($event['type'] === 'payment' ? 'Payment ' . esc(strtolower($event['value'])) : esc($event['value'])) ?></strong>
                            <?php if (! empty($event['note'])): ?><span class="small d-block <?= $event['type'] === BankTransfer::NOTE_EVENT ? '' : 'text-muted' ?>"><?= esc($event['note']) ?></span><?php endif; ?>
                        </li>
                    <?php endforeach; ?>
                </ul>
            <?php endif; ?>
            <form method="post" action="<?= site_url('payments/' . $payment['id'] . '/note') ?>" class="mt-3 pt-3 border-top" data-submit-once>
                <?= csrf_field() ?>
                <label class="form-label" for="note_text">Add internal note <span class="text-muted">(Admin and Staff only)</span></label>
                <textarea class="form-control mb-2" id="note_text" name="note" rows="2" maxlength="500" required placeholder="e.g. Checked statement for 14 Dec, not credited yet"></textarea>
                <button class="btn btn-light btn-sm" type="submit">Add note</button>
            </form>
        </section>
    </div>

    <aside>
        <section class="order-summary mb-4">
            <h2 class="order-summary__title">Payment details</h2>
            <dl class="payment-facts">
                <div><dt>Order</dt><dd><?= esc($payment['reference_number']) ?></dd></div>
                <div><dt>Customer</dt><dd><?= esc($payment['customer_name']) ?></dd></div>
                <div><dt>Status</dt><dd><span class="order-badge <?= esc(PaymentModel::badgeClass($payment['status'])) ?>"><?= esc($payment['status']) ?></span></dd></div>
                <?php if ($shown): ?><div><dt>Uploaded</dt><dd><?= esc(date('j M Y, g:i A', strtotime($shown['created_at']))) ?></dd></div><?php endif; ?>
                <div><dt>Amount due</dt><dd class="fw-bold"><?= esc($amount) ?></dd></div>
                <div><dt>Order total</dt><dd><?= esc(money($payment['total_amount'], $payment['currency'])) ?></dd></div>
                <div><dt>Paid into</dt><dd><?= $payment['bank_name'] ? esc($payment['bank_name'] . ' · ' . $payment['account_number']) : '<span class="text-muted">Not stated</span>' ?></dd></div>
                <div><dt>Payment reference</dt><dd><?= $payment['transaction_reference'] ? esc($payment['transaction_reference']) : '<span class="text-muted">None</span>' ?></dd></div>
                <div><dt>Order status</dt><dd><?= esc($payment['order_status']) ?></dd></div>
                <?php if ($payment['verified_at']): ?>
                    <div><dt>Verified by</dt><dd><?= esc($payment['verified_by_name'] ?? '—') ?><br><span class="small text-muted"><?= esc(date('j M Y, g:i A', strtotime($payment['verified_at']))) ?></span></dd></div>
                <?php endif; ?>
                <?php if ($payment['verification_reference']): ?><div><dt>Bank reference</dt><dd><?= esc($payment['verification_reference']) ?></dd></div><?php endif; ?>
                <?php if ($payment['rejection_reason']): ?><div><dt>Rejected because</dt><dd><?= esc($payment['rejection_reason']) ?></dd></div><?php endif; ?>
            </dl>
        </section>

        <section class="order-summary mb-4">
            <h2 class="order-summary__title">Verify</h2>
            <?php if ($payment['status'] === PaymentModel::UPLOADED): ?>
                <form method="post" action="<?= site_url('payments/' . $payment['id'] . '/review') ?>" class="mb-3" data-submit-once>
                    <?= csrf_field() ?>
                    <button class="btn btn-light w-100" type="submit"><i class="bi bi-hourglass-split" aria-hidden="true"></i> Mark under verification</button>
                    <div class="form-text">Tells the customer you are checking the bank account.</div>
                </form>
            <?php endif; ?>

            <?php if ($needsReview && $canVerify): ?>
                <?php if ($current && ! $cancelled): ?>
                    <form method="post" action="<?= site_url('payments/' . $payment['id'] . '/approve') ?>" class="verify-form verify-form--approve"
                          data-confirm-title="Approve this payment?" data-confirm-message="<?= esc($payment['reference_number'], 'attr') ?> will be marked Payment Verified (<?= esc($amount, 'attr') ?>) and the order confirmed. Only approve if the money is in the bank account." data-confirm-button="Approve payment">
                        <?= csrf_field() ?>
                        <label class="form-label" for="verification_reference">Bank statement reference *</label>
                        <input class="form-control mb-2" id="verification_reference" name="verification_reference" maxlength="120" required placeholder="Transaction ID from your bank statement">
                        <div class="form-check mb-2">
                            <input class="form-check-input" type="checkbox" id="confirm_received" name="confirm_received" value="1" required>
                            <label class="form-check-label small" for="confirm_received">I confirmed <?= esc($amount) ?> was received in the store's bank account.</label>
                        </div>
                        <input class="form-control mb-2" name="note" maxlength="500" placeholder="Internal note (optional)" aria-label="Internal note">
                        <button class="btn btn-success w-100" type="submit"><i class="bi bi-check-circle" aria-hidden="true"></i> Approve payment</button>
                    </form>
                <?php endif; ?>
                <form method="post" action="<?= site_url('payments/' . $payment['id'] . '/reject') ?>" class="verify-form mt-3 pt-3 border-top"
                      data-confirm-title="Reject this receipt?" data-confirm-message="The customer will be told the reason and asked to upload a corrected receipt." data-confirm-button="Reject payment" data-confirm-variant="danger">
                    <?= csrf_field() ?>
                    <label class="form-label" for="reject_reason">Rejection reason *</label>
                    <select class="form-select mb-2" id="reject_reason" name="reason" required>
                        <option value="">Choose a reason…</option>
                        <?php foreach (PaymentModel::REJECTION_REASONS as $reason): ?>
                            <option value="<?= esc($reason) ?>"><?= esc($reason) ?></option>
                        <?php endforeach; ?>
                    </select>
                    <input class="form-control mb-2" name="reason_detail" maxlength="300" placeholder="Details for the customer (required for Other)" aria-label="Details for the customer">
                    <input class="form-control mb-2" name="note" maxlength="500" placeholder="Internal note (optional)" aria-label="Internal note">
                    <button class="btn btn-outline-danger w-100" type="submit"><i class="bi bi-x-circle" aria-hidden="true"></i> Reject payment</button>
                </form>
            <?php elseif ($needsReview): ?>
                <p class="small text-muted mb-0">Approving or rejecting payments is done by an administrator. You can view the receipt, add notes and mark it under verification.</p>
            <?php elseif ($payment['status'] === PaymentModel::VERIFIED && $isAdmin): ?>
                <p class="small text-muted">This payment is verified. If you return the money to the customer, record the refund here.</p>
                <form method="post" action="<?= site_url('payments/' . $payment['id'] . '/refund') ?>"
                      data-confirm-title="Record a refund?" data-confirm-message="<?= esc($payment['reference_number'], 'attr') ?> will be marked Refunded. Only do this after sending the money back." data-confirm-button="Mark refunded" data-confirm-variant="danger">
                    <?= csrf_field() ?>
                    <input class="form-control mb-2" name="refund_reference" maxlength="120" required placeholder="Refund transfer reference" aria-label="Refund transfer reference">
                    <input class="form-control mb-2" name="note" maxlength="500" placeholder="Internal note (optional)" aria-label="Internal note">
                    <button class="btn btn-outline-secondary w-100" type="submit">Mark refunded</button>
                </form>
            <?php elseif ($payment['status'] === PaymentModel::AWAITING || $payment['status'] === PaymentModel::REJECTED): ?>
                <p class="small text-muted mb-0">Waiting for the customer to upload <?= $payment['status'] === PaymentModel::REJECTED ? 'a corrected' : 'a' ?> receipt.</p>
            <?php else: ?>
                <p class="small text-muted mb-0">No action needed: this payment is <?= esc(strtolower($payment['status'])) ?>.</p>
            <?php endif; ?>
        </section>

        <section class="order-summary">
            <h2 class="order-summary__title">Customer</h2>
            <p class="mb-1 fw-semibold"><?= esc($payment['customer_name']) ?></p>
            <p class="small mb-3"><?= esc($payment['customer_email']) ?><br><?= esc($payment['customer_phone']) ?></p>
            <ul class="small text-muted ps-3 mb-0">
                <?php foreach ($items as $item): ?><li><?= esc($item['name_snapshot']) ?> · <?= esc(money($item['subtotal'], $payment['currency'])) ?></li><?php endforeach; ?>
            </ul>
        </section>
    </aside>
</div>
<?= $this->endSection() ?>
