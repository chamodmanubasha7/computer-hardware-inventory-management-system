<?= $this->extend('layouts/main') ?>
<?= $this->section('content') ?>
<div class="page-heading">
    <div>
        <div class="page-kicker">YOUR SELECTION</div>
        <h1>SHOPPING CART.</h1>
        <p><?= (int) $unitCount ?> item<?= $unitCount === 1 ? '' : 's' ?> in your cart.</p>
    </div>
</div>

<?php foreach ($notices as $notice): ?>
    <div class="alert alert-warning small"><?= esc($notice) ?></div>
<?php endforeach; ?>

<?php if ($lines === []): ?>
    <div class="empty-state">
        <i class="bi bi-bag" aria-hidden="true"></i>
        <h2 class="h5 fw-bold text-uppercase mb-2">Your cart is empty</h2>
        <p class="text-muted mb-4">Browse the collection and add the hardware you need.</p>
        <a class="btn btn-primary" href="<?= site_url('user/shop') ?>">Continue shopping</a>
    </div>
<?php else: ?>
    <div class="store-layout">
        <div>
            <ul class="cart-lines">
                <?php foreach ($lines as $line): ?>
                    <?php $image = ! empty($line['image']) && is_file(FCPATH . $line['image']) ? $line['image'] : null; ?>
                    <li class="cart-line <?= $line['purchasable'] ? '' : 'is-unavailable' ?>">
                        <a class="cart-line__media" href="<?= site_url('user/shop/' . $line['asset_id']) ?>" tabindex="-1" aria-hidden="true">
                            <?php if ($image): ?>
                                <img src="<?= base_url($image) ?>" alt="" loading="lazy">
                            <?php else: ?>
                                <i class="bi bi-image"></i>
                            <?php endif; ?>
                        </a>
                        <div class="cart-line__info">
                            <span class="shop-card__category"><?= esc($line['category_name'] ?: 'Hardware') ?></span>
                            <a class="cart-line__name" href="<?= site_url('user/shop/' . $line['asset_id']) ?>"><?= esc($line['name']) ?></a>
                            <span class="cart-line__meta">
                                <?= esc(trim(($line['brand'] ?? '') . ' ' . ($line['model'] ?? '')) ?: $line['asset_tag']) ?>
                                <?php if ($line['purchasable']): ?>
                                    · <?= $line['mixed_prices'] ? 'from ' : '' ?><?= esc(money($line['unit_price'])) ?> each · <?= (int) $line['in_stock'] ?> in stock
                                <?php endif; ?>
                            </span>
                            <?php if ($line['purchasable']): ?>
                                <div class="cart-line__qty">
                                    <form method="post" action="<?= site_url('user/cart/update/' . $line['line_id']) ?>">
                                        <?= csrf_field() ?>
                                        <input type="hidden" name="quantity" value="<?= max(1, $line['quantity'] - 1) ?>">
                                        <button class="qty-btn" type="submit" <?= $line['quantity'] <= 1 ? 'disabled' : '' ?> aria-label="Decrease quantity of <?= esc($line['name'], 'attr') ?>"><i class="bi bi-dash" aria-hidden="true"></i></button>
                                    </form>
                                    <form class="cart-line__qty-set" method="post" action="<?= site_url('user/cart/update/' . $line['line_id']) ?>">
                                        <?= csrf_field() ?>
                                        <label class="visually-hidden" for="qty-<?= (int) $line['line_id'] ?>">Quantity of <?= esc($line['name']) ?></label>
                                        <input id="qty-<?= (int) $line['line_id'] ?>" type="number" name="quantity" value="<?= (int) $line['quantity'] ?>" min="1" max="<?= (int) $line['in_stock'] ?>" step="1" inputmode="numeric" required>
                                        <button class="cart-line__qty-save" type="submit">Update</button>
                                    </form>
                                    <form method="post" action="<?= site_url('user/cart/update/' . $line['line_id']) ?>">
                                        <?= csrf_field() ?>
                                        <input type="hidden" name="quantity" value="<?= $line['quantity'] + 1 ?>">
                                        <button class="qty-btn" type="submit" <?= $line['quantity'] >= $line['in_stock'] ? 'disabled' : '' ?> aria-label="Increase quantity of <?= esc($line['name'], 'attr') ?>"><i class="bi bi-plus" aria-hidden="true"></i></button>
                                    </form>
                                </div>
                            <?php else: ?>
                                <span class="cart-line__warning"><i class="bi bi-exclamation-circle" aria-hidden="true"></i> Out of stock, so it will not be ordered. Please remove it.</span>
                            <?php endif; ?>
                        </div>
                        <div class="cart-line__price"><?= $line['purchasable'] ? esc(money($line['line_total'])) : '—' ?></div>
                        <form method="post" action="<?= site_url('user/cart/remove/' . $line['line_id']) ?>">
                            <?= csrf_field() ?>
                            <button class="cart-line__remove" type="submit" aria-label="Remove <?= esc($line['name'], 'attr') ?> from cart"><i class="bi bi-x-lg" aria-hidden="true"></i><span>Remove</span></button>
                        </form>
                    </li>
                <?php endforeach; ?>
            </ul>
            <div class="d-flex flex-wrap justify-content-between gap-2 mt-4">
                <a class="btn btn-light" href="<?= site_url('user/shop') ?>"><i class="bi bi-arrow-left" aria-hidden="true"></i> Continue shopping</a>
                <form method="post" action="<?= site_url('user/cart/clear') ?>" data-confirm-title="Clear your cart?" data-confirm-message="All items will be removed from your cart." data-confirm-button="Clear cart" data-confirm-variant="danger">
                    <?= csrf_field() ?>
                    <button class="btn btn-outline-danger" type="submit">Clear cart</button>
                </form>
            </div>
        </div>

        <aside class="order-summary">
            <h2 class="order-summary__title">Order summary</h2>
            <dl>
                <div><dt>Items</dt><dd><?= (int) $unitCount ?></dd></div>
                <div><dt>Subtotal</dt><dd><?= esc(money($subtotal)) ?></dd></div>
                <div><dt>Delivery</dt><dd><?= $deliveryFee > 0 ? esc(money($deliveryFee)) : 'Free' ?></dd></div>
                <div class="order-summary__total"><dt>Estimated total</dt><dd><?= esc(money($total)) ?></dd></div>
            </dl>
            <?php if ($purchasableCount > 0): ?>
                <a class="btn btn-primary w-100" href="<?= site_url('user/checkout') ?>">Proceed to checkout</a>
            <?php else: ?>
                <button class="btn btn-primary w-100" type="button" disabled>Proceed to checkout</button>
                <p class="small text-muted mt-2 mb-0">Nothing in your cart can be ordered right now.</p>
            <?php endif; ?>
        </aside>
    </div>
<?php endif; ?>
<?= $this->endSection() ?>
