<?= $this->extend('layouts/main') ?>
<?= $this->section('content') ?>
<?php
$field = static fn (string $key) => old($key, $customer[$key] ?? '');
$method = old('payment_method', 'cod');
?>
<div class="page-heading">
    <div>
        <div class="page-kicker">SECURE CHECKOUT</div>
        <h1>CHECKOUT.</h1>
        <p>Review your order, add delivery details and choose how to pay.</p>
    </div>
    <div class="page-heading__actions">
        <a class="btn btn-light" href="<?= site_url('user/cart') ?>"><i class="bi bi-arrow-left" aria-hidden="true"></i> Back to cart</a>
    </div>
</div>

<?php if ($skipped > 0): ?>
    <div class="alert alert-warning small"><?= (int) $skipped ?> item<?= $skipped === 1 ? ' in your cart is' : 's in your cart are' ?> no longer available and will not be ordered.</div>
<?php endif; ?>

<form method="post" action="<?= site_url('user/checkout') ?>" class="store-layout" data-submit-once>
    <?= csrf_field() ?>
    <input type="hidden" name="checkout_token" value="<?= esc($token, 'attr') ?>">

    <div>
        <section class="app-card mb-4">
            <h2 class="h5 fw-bold text-uppercase mb-1">Customer information</h2>
            <p class="text-muted small mb-4">Filled in from your account. Changes here apply to this order only.</p>
            <div class="row g-3">
                <div class="col-md-6">
                    <label class="form-label" for="customer_name">Full name *</label>
                    <input class="form-control" id="customer_name" name="customer_name" value="<?= esc($field('customer_name')) ?>" maxlength="120" autocomplete="name" required>
                </div>
                <div class="col-md-6">
                    <label class="form-label" for="customer_email">Email address *</label>
                    <input class="form-control" id="customer_email" type="email" name="customer_email" value="<?= esc($field('customer_email')) ?>" maxlength="190" autocomplete="email" required>
                </div>
                <div class="col-md-6">
                    <label class="form-label" for="customer_phone">Phone number *</label>
                    <input class="form-control" id="customer_phone" type="tel" name="customer_phone" value="<?= esc($field('customer_phone')) ?>" maxlength="30" autocomplete="tel" required>
                </div>
            </div>
        </section>

        <section class="app-card mb-4">
            <h2 class="h5 fw-bold text-uppercase mb-1">Delivery address</h2>
            <p class="text-muted small mb-4">Where the hardware should be delivered.</p>
            <div class="row g-3">
                <div class="col-12">
                    <label class="form-label" for="delivery_address">Address *</label>
                    <input class="form-control" id="delivery_address" name="delivery_address" value="<?= esc($field('delivery_address')) ?>" maxlength="255" autocomplete="street-address" required>
                </div>
                <div class="col-md-7">
                    <label class="form-label" for="delivery_city">City *</label>
                    <input class="form-control" id="delivery_city" name="delivery_city" value="<?= esc($field('delivery_city')) ?>" maxlength="100" autocomplete="address-level2" required>
                </div>
                <div class="col-md-5">
                    <label class="form-label" for="delivery_postal_code">Postal code *</label>
                    <input class="form-control" id="delivery_postal_code" name="delivery_postal_code" value="<?= esc($field('delivery_postal_code')) ?>" maxlength="20" autocomplete="postal-code" required>
                </div>
                <div class="col-12">
                    <label class="form-label" for="delivery_notes">Delivery notes</label>
                    <textarea class="form-control" id="delivery_notes" name="delivery_notes" rows="2" maxlength="500" placeholder="Optional: building, floor, best time to deliver"><?= esc(old('delivery_notes', '')) ?></textarea>
                </div>
            </div>
        </section>

        <section class="app-card">
            <h2 class="h5 fw-bold text-uppercase mb-1">Payment method</h2>
            <p class="text-muted small mb-4">No payment is taken now. The store confirms your order and payment before it is shipped.</p>
            <div class="payment-options">
                <label class="payment-option">
                    <input type="radio" name="payment_method" value="cod" <?= $method === 'cod' ? 'checked' : '' ?>>
                    <span class="payment-option__body">
                        <strong><i class="bi bi-cash-coin" aria-hidden="true"></i> Cash on delivery</strong>
                        <span>Pay when the hardware is delivered.</span>
                    </span>
                </label>
                <?php $bankEnabled = $bankAccounts !== []; ?>
                <label class="payment-option <?= $bankEnabled ? '' : 'is-disabled' ?>">
                    <input type="radio" name="payment_method" value="bank_transfer" <?= $bankEnabled ? '' : 'disabled' ?> <?= $method === 'bank_transfer' && $bankEnabled ? 'checked' : '' ?>>
                    <span class="payment-option__body">
                        <strong><i class="bi bi-bank" aria-hidden="true"></i> Bank transfer</strong>
                        <span><?= $bankEnabled
                            ? 'Transfer the total to our bank account, then upload your receipt. Your order is processed once the payment is verified.'
                            : 'Not available right now.' ?></span>
                    </span>
                </label>
                <label class="payment-option <?= $store->onlinePaymentEnabled ? '' : 'is-disabled' ?>">
                    <input type="radio" name="payment_method" value="online" <?= $store->onlinePaymentEnabled ? '' : 'disabled' ?> <?= $method === 'online' ? 'checked' : '' ?>>
                    <span class="payment-option__body">
                        <strong><i class="bi bi-credit-card" aria-hidden="true"></i> Online card payment</strong>
                        <span><?= $store->onlinePaymentEnabled ? 'Pay securely by card.' : 'Not available yet.' ?></span>
                    </span>
                </label>
            </div>

            <?php if ($bankEnabled): ?>
                <div class="bank-transfer-panel" data-bank-panel <?= $method === 'bank_transfer' ? '' : 'hidden' ?>>
                    <h3 class="bank-transfer-panel__title">Bank transfer details</h3>
                    <div class="bank-card-grid">
                        <?php foreach ($bankAccounts as $account): ?>
                            <?= view('components/bank-account-card', ['account' => $account, 'amount' => money($total), 'amountRaw' => number_format($total, 2, '.', '')], ['saveData' => false]) ?>
                        <?php endforeach; ?>
                    </div>
                    <?= view('components/payment-instructions', [], ['saveData' => false]) ?>
                </div>
            <?php endif; ?>
        </section>
    </div>

    <aside class="order-summary">
        <h2 class="order-summary__title"><?= $isBuyNow ? 'Buying now' : 'Your order' ?></h2>
        <ul class="summary-lines">
            <?php foreach ($lines as $line): ?>
                <?php $image = ! empty($line['image']) && is_file(FCPATH . $line['image']) ? $line['image'] : null; ?>
                <li>
                    <span class="summary-lines__media">
                        <?php if ($image): ?><img src="<?= base_url($image) ?>" alt="" loading="lazy"><?php else: ?><i class="bi bi-image" aria-hidden="true"></i><?php endif; ?>
                    </span>
                    <span class="summary-lines__text">
                        <strong><?= esc($line['name']) ?></strong>
                        <span><?= esc(trim(($line['brand'] ?? '') . ' ' . ($line['model'] ?? '')) ?: $line['asset_tag']) ?> · Qty <?= (int) $line['quantity'] ?> × <?= $line['mixed_prices'] ? 'from ' : '' ?><?= esc(money($line['unit_price'])) ?></span>
                    </span>
                    <span class="summary-lines__price"><?= esc(money($line['line_total'])) ?></span>
                </li>
            <?php endforeach; ?>
        </ul>
        <dl>
            <div><dt>Subtotal</dt><dd><?= esc(money($subtotal)) ?></dd></div>
            <div><dt>Delivery</dt><dd><?= $deliveryFee > 0 ? esc(money($deliveryFee)) : 'Free' ?></dd></div>
            <div class="order-summary__total"><dt>Total payable</dt><dd><?= esc(money($total)) ?></dd></div>
        </dl>
        <p class="small text-muted">This is the full amount payable for this order. No other charges are added by the store.</p>

        <div class="checkout-review">
            <h3 class="checkout-review__title">Review before you order</h3>
            <dl>
                <div><dt>Deliver to</dt><dd data-review-address><?= esc(trim($field('delivery_address') . ', ' . $field('delivery_city') . ' ' . $field('delivery_postal_code'), ', ')) ?: '—' ?></dd></div>
                <div><dt>Payment</dt><dd data-review-payment>—</dd></div>
            </dl>
            <p class="small mb-0">Before placing your order please read how
                <a href="<?= site_url('legal/shipping-delivery') ?>" target="_blank" rel="noopener">delivery</a>,
                <a href="<?= site_url('legal/payment') ?>" target="_blank" rel="noopener">payment</a>,
                <a href="<?= site_url('legal/cancellation') ?>" target="_blank" rel="noopener">cancellation</a>,
                <a href="<?= site_url('legal/returns-refunds') ?>" target="_blank" rel="noopener">returns and refunds</a> and
                <a href="<?= site_url('legal/warranty') ?>" target="_blank" rel="noopener">warranties</a> work.
                You can cancel online while the order is Pending and before you upload a payment receipt.</p>
        </div>

        <?php if ($legalDocs !== []): ?>
            <input type="hidden" name="legal_fingerprint" value="<?= esc($legalFingerprint, 'attr') ?>">
            <div class="form-check checkout-accept">
                <input class="form-check-input" type="checkbox" id="accept_terms" name="accept_terms" value="1" required>
                <label class="form-check-label small" for="accept_terms">
                    I have read and accept the
                    <?php foreach ($legalDocs as $i => $doc): ?><?= $i > 0 ? ($i === count($legalDocs) - 1 ? ' and ' : ', ') : '' ?><a href="<?= site_url('legal/' . $doc['slug'] . '/version/' . (int) $doc['version']['version_no']) ?>" target="_blank" rel="noopener"><?= esc($doc['title']) ?></a> (version <?= (int) $doc['version']['version_no'] ?>)<?php endforeach; ?>.
                    This does not affect my statutory rights as a consumer.
                </label>
            </div>
        <?php endif; ?>
        <?php if ($privacyPublished): ?>
            <p class="small text-muted">Your details are used to process and deliver this order, as explained in our <a href="<?= site_url('privacy-policy') ?>" target="_blank" rel="noopener">Privacy Policy</a>.</p>
        <?php endif; ?>
        <button class="btn btn-primary w-100" type="submit" data-busy-label="Placing order…">Place order</button>
        <p class="small text-muted mt-3 mb-0">Prices and availability are checked again when you place the order. You will see your order number and invoice straight away.</p>
    </aside>
</form>
<?= $this->endSection() ?>
