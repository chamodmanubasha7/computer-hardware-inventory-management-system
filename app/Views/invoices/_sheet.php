<?php
/**
 * The invoice itself, shared by the web page, the print view and the PDF (Dompdf), so it uses
 * table layout and plain CSS only. Expects the data from App\Libraries\Invoices::documentData().
 */
use App\Models\InvoiceModel;
use App\Models\PaymentModel;

$cur = $invoice['currency'];
$amount = static fn ($v): string => money($v, $cur);
$pdf = $mode === 'pdf';
$words = preg_split('/\s+/', strtoupper(trim($store->storeName))) ?: ['STORE'];
$logoMain = array_shift($words);
$logoSub = implode(' ', $words);
$ps = $invoice['payment_status'];
$total = (float) $invoice['total_amount'];

[$stampText, $stampClass] = match (true) {
    $invoice['status'] === InvoiceModel::REFUNDED => ['REFUNDED', 'muted'],
    $invoice['status'] === InvoiceModel::CANCELLED => ['CANCELLED', 'muted'],
    $paid => ['PAID', 'solid'],
    in_array($ps, PaymentModel::NEEDS_REVIEW, true) => ['PAYMENT BEING VERIFIED', 'outline'],
    default => ['UNPAID', 'outline'],
};
$hasImages = array_filter(array_column($items, 'image_src')) !== [];
$date = static fn (?string $v): string => $v ? date('j M Y', strtotime($v)) : '—';
?>
<style>
    .inv { color: #111; font-family: <?= $pdf ? '"DejaVu Sans", sans-serif' : '"Helvetica Neue", Helvetica, Arial, sans-serif' ?>; font-size: 9pt; line-height: 1.45; }
    .inv table { width: 100%; border-collapse: collapse; }
    .inv td, .inv th { vertical-align: top; padding: 0; }
    .inv-head td { padding-bottom: 18px; }
    .inv-logo__main { display: block; font-size: 19pt; font-weight: bold; letter-spacing: 2px; line-height: 1.05; }
    .inv-logo__sub { display: block; font-size: 7pt; font-weight: bold; letter-spacing: 3px; color: #555; margin-top: 3px; }
    .inv-store { margin-top: 12px; color: #555; font-size: 8pt; line-height: 1.6; }
    .inv-title { text-align: right; width: 46%; }
    .inv-title__word { font-size: 24pt; font-weight: bold; letter-spacing: 6px; line-height: 1; margin-bottom: 12px; }
    .inv-meta { width: auto !important; margin-left: auto; }
    .inv-meta td { padding: 1px 0 1px 18px; font-size: 8.5pt; text-align: right; white-space: nowrap; }
    .inv-meta td.inv-k { color: #666; }
    .inv-stamp { display: inline-block; margin-top: 12px; padding: 4px 12px; font-size: 7.5pt; font-weight: bold; letter-spacing: 2px; border: 1.5px solid #111; }
    .inv-stamp--solid { background: #111; color: #fff; }
    .inv-stamp--muted { border-color: #888; color: #666; }
    .inv-rule { border-top: 2px solid #111; margin: 0 0 18px; height: 0; }
    .inv-cols td { width: 33.33%; padding: 0 16px 20px 0; }
    .inv-cols td:last-child { padding-right: 0; }
    .inv-label { display: block; font-size: 7pt; font-weight: bold; letter-spacing: 1.6px; color: #666; text-transform: uppercase; border-bottom: 1px solid #ddd; padding-bottom: 5px; margin-bottom: 7px; }
    .inv-strong { font-weight: bold; }
    .inv-muted { color: #666; }
    .inv-kv td { padding: 1px 0; font-size: 8.5pt; }
    .inv-kv td.inv-k { color: #666; width: 38%; padding-right: 8px; white-space: nowrap; }
    .inv-kv td { white-space: nowrap; }
    .inv-items { margin-bottom: 18px; }
    .inv-items thead { display: table-header-group; }
    .inv-items tr { page-break-inside: avoid; }
    .inv-items th { background: #111; color: #fff; font-size: 7pt; font-weight: bold; letter-spacing: 1.2px; text-transform: uppercase; text-align: left; padding: 7px 8px; }
    .inv-items td { border-bottom: 1px solid #e2e2e2; padding: 9px 8px; font-size: 8.5pt; }
    .inv-items .inv-num { text-align: right; white-space: nowrap; }
    .inv-items .inv-no { width: 22px; color: #666; }
    .inv-items .inv-img { width: 46px; padding-right: 0; }
    .inv-items .inv-img img { width: 42px; height: 42px; object-fit: contain; border: 1px solid #e2e2e2; }
    .inv-items .inv-img span { display: block; width: 42px; height: 42px; border: 1px solid #e2e2e2; background: #f5f5f5; }
    .inv-items .inv-desc { word-wrap: break-word; }
    .inv-refs { display: block; font-size: 7.5pt; color: #666; margin-top: 2px; word-wrap: break-word; }
    .inv-bottom { page-break-inside: avoid; }
    .inv-bottom > tbody > tr > td.inv-pay { width: 54%; padding-right: 28px; }
    .inv-pay p { margin: 0 0 6px; font-size: 8.5pt; }
    .inv-pay strong { white-space: nowrap; }
    .inv-bank { border: 1px solid #ddd; padding: 7px 9px; margin-top: 6px; font-size: 8pt; line-height: 1.5; }
    .inv-totals td { padding: 4px 10px; font-size: 9pt; }
    .inv-totals td.inv-num { text-align: right; white-space: nowrap; }
    .inv-totals tr.inv-grand td { background: #111; color: #fff; font-weight: bold; font-size: 11pt; padding: 9px 10px; }
    .inv-totals tr.inv-after td { border-bottom: 1px solid #e2e2e2; }
    .inv-totals tr.inv-due td { font-weight: bold; }
    .inv-foot { margin-top: 28px; border-top: 1px solid #ddd; padding-top: 12px; font-size: 8pt; color: #555; page-break-inside: avoid; }
    .inv-foot__thanks { font-size: 10pt; font-weight: bold; color: #111; margin-bottom: 4px; }
    .inv-foot p { margin: 0 0 4px; }
    .inv-terms { margin-top: 8px; font-size: 7.5pt; color: #666; white-space: pre-line; }
<?php if ($mode === 'web'): ?>
    .inv-scroll { overflow-x: auto; }
    @media (max-width: 640px) {
        .inv-head > tbody > tr > td, .inv-cols > tbody > tr > td, .inv-bottom > tbody > tr > td { display: block; width: auto !important; padding-right: 0 !important; }
        .inv-title { text-align: left; }
        .inv-meta { margin-left: 0; }
        .inv-meta td { text-align: left; padding: 1px 18px 1px 0; }
        .inv-items .inv-img, .inv-items .inv-brand, .inv-items .inv-unit { display: none; }
        .inv-items th, .inv-items td { padding-left: 6px; padding-right: 6px; }
        .inv-pay { margin-bottom: 18px; }
    }
<?php endif; ?>
</style>

<div class="inv">
    <table class="inv-head">
        <tr>
            <td>
                <span class="inv-logo__main"><?= esc($logoMain) ?></span>
                <?php if ($logoSub !== ''): ?><span class="inv-logo__sub"><?= esc($logoSub) ?></span><?php endif; ?>
                <div class="inv-store">
                    <?php if ($store->storeAddress !== ''): ?><?= nl2br(esc($store->storeAddress)) ?><br><?php endif; ?>
                    <?php if ($store->storeEmail !== ''): ?><?= esc($store->storeEmail) ?><br><?php endif; ?>
                    <?php if ($store->storePhone !== ''): ?><?= esc($store->storePhone) ?><?php endif; ?>
                    <?php $biz = \App\Libraries\BusinessInfo::get(); ?>
                    <?php if ($biz['business_legal_name'] !== '' && $biz['business_legal_name'] !== $store->storeName): ?><br><?= esc($biz['business_legal_name']) ?><?php endif; ?>
                    <?php if ($biz['business_registration_no'] !== ''): ?><br>Reg. No: <?= esc($biz['business_registration_no']) ?><?php endif; ?>
                    <?php if ($biz['business_tax_registration'] !== ''): ?><br><?= esc($biz['business_tax_registration']) ?><?php endif; ?>
                </div>
            </td>
            <td class="inv-title">
                <div class="inv-title__word">INVOICE</div>
                <table class="inv-meta">
                    <tr><td class="inv-k">Invoice no.</td><td class="inv-strong"><?= esc($invoice['invoice_number']) ?></td></tr>
                    <tr><td class="inv-k">Invoice date</td><td><?= esc($date($invoice['invoice_date'])) ?></td></tr>
                    <tr><td class="inv-k">Order no.</td><td><?= esc($invoice['order_number']) ?></td></tr>
                </table>
                <span class="inv-stamp inv-stamp--<?= $stampClass ?>"><?= $stampText ?></span>
            </td>
        </tr>
    </table>
    <div class="inv-rule"></div>

    <table class="inv-cols">
        <tr>
            <td>
                <span class="inv-label">Billed to</span>
                <div class="inv-strong"><?= esc($invoice['customer_name']) ?></div>
                <div><?= esc($invoice['customer_email']) ?></div>
                <div><?= esc($invoice['customer_phone']) ?></div>
                <div class="inv-muted"><?= esc($invoice['billing_address']) ?></div>
            </td>
            <td>
                <span class="inv-label">Deliver to</span>
                <div class="inv-strong"><?= esc($invoice['customer_name']) ?></div>
                <div><?= esc($invoice['delivery_address']) ?></div>
            </td>
            <td>
                <span class="inv-label">Order details</span>
                <table class="inv-kv">
                    <tr><td class="inv-k">Order date</td><td><?= esc($date($invoice['order_date'])) ?></td></tr>
                    <tr><td class="inv-k">Payment</td><td><?= esc($methodLabel) ?></td></tr>
                    <tr><td class="inv-k">Payment status</td><td class="inv-strong"><?= esc($ps) ?></td></tr>
                    <tr><td class="inv-k">Order status</td><td><?= esc($orderStatus) ?></td></tr>
                </table>
            </td>
        </tr>
    </table>

    <div class="inv-scroll">
        <table class="inv-items">
            <thead>
                <tr>
                    <th class="inv-no">No.</th>
                    <?php if ($hasImages): ?><th class="inv-img"></th><?php endif; ?>
                    <th>Hardware</th>
                    <th class="inv-brand">Brand / Model</th>
                    <th class="inv-num">Qty</th>
                    <th class="inv-num inv-unit">Unit price</th>
                    <th class="inv-num">Subtotal</th>
                </tr>
            </thead>
            <tbody>
                <?php foreach ($items as $item): ?>
                    <tr>
                        <td class="inv-no"><?= (int) $item['line_no'] ?></td>
                        <?php if ($hasImages): ?>
                            <td class="inv-img"><?php if ($item['image_src']): ?><img src="<?= esc($item['image_src'], 'attr') ?>" alt=""><?php else: ?><span></span><?php endif; ?></td>
                        <?php endif; ?>
                        <td class="inv-desc">
                            <span class="inv-strong"><?= esc($item['description']) ?></span>
                            <?php if ($item['category']): ?><span class="inv-refs"><?= esc($item['category']) ?></span><?php endif; ?>
                            <?php if ($item['unit_refs']): ?><span class="inv-refs">Unit<?= (int) $item['quantity'] === 1 ? '' : 's' ?>: <?= esc($item['unit_refs']) ?></span><?php endif; ?>
                        </td>
                        <td class="inv-brand"><?= esc($item['brand_model'] ?: '—') ?></td>
                        <td class="inv-num"><?= (int) $item['quantity'] ?></td>
                        <td class="inv-num inv-unit"><?= esc($amount($item['unit_price'])) ?></td>
                        <td class="inv-num inv-strong"><?= esc($amount($item['line_total'])) ?></td>
                    </tr>
                <?php endforeach; ?>
            </tbody>
        </table>
    </div>

    <table class="inv-bottom">
        <tr>
            <td class="inv-pay">
                <span class="inv-label">Payment</span>
                <?php if ($invoice['status'] === InvoiceModel::REFUNDED): ?>
                    <p>The payment for this invoice has been refunded.</p>
                <?php elseif ($invoice['status'] === InvoiceModel::CANCELLED): ?>
                    <p><?= $paid ? 'This order was cancelled after payment was received. Please contact the store about your refund.' : 'This order was cancelled. No payment is due.' ?></p>
                <?php elseif ($paid): ?>
                    <p>
                        <?php if ($payment && $payment['verified_at']): ?>
                            Bank transfer verified on <?= esc($date($payment['verified_at'])) ?>. Thank you.
                        <?php else: ?>
                            Payment received. Thank you.
                        <?php endif; ?>
                    </p>
                <?php elseif ($invoice['payment_method'] === 'bank_transfer'): ?>
                    <?php if (in_array($ps, PaymentModel::NEEDS_REVIEW, true)): ?>
                        <p>Your bank transfer receipt has been received and is being verified by the store. This invoice will show as paid once the payment is confirmed.</p>
                    <?php else: ?>
                        <p>Transfer <strong><?= esc($amount($total)) ?></strong> by bank transfer and use <strong><?= esc($invoice['order_number']) ?></strong> as the payment reference. Then upload your receipt on your order page.</p>
                        <?php if ($ps === PaymentModel::REJECTED && $payment && $payment['rejection_reason']): ?>
                            <p>Your last receipt was not accepted: <?= esc($payment['rejection_reason']) ?>.</p>
                        <?php endif; ?>
                        <?php foreach ($bankAccounts as $account): ?>
                            <div class="inv-bank">
                                <strong><?= esc($account['bank_name']) ?></strong><br>
                                Account name: <?= esc($account['account_holder']) ?><br>
                                Account number: <strong><?= esc($account['account_number']) ?></strong><br>
                                Branch: <?= esc($account['branch_name']) ?><?= $account['branch_code'] ? ' (' . esc($account['branch_code']) . ')' : '' ?>
                            </div>
                        <?php endforeach; ?>
                    <?php endif; ?>
                <?php elseif ($invoice['payment_method'] === 'cod'): ?>
                    <p>Pay <strong><?= esc($amount($total)) ?></strong> in cash when your order is delivered.</p>
                <?php else: ?>
                    <p>Payment has not been received yet.</p>
                <?php endif; ?>
            </td>
            <td>
                <table class="inv-totals">
                    <tr><td>Subtotal</td><td class="inv-num"><?= esc($amount($invoice['subtotal'])) ?></td></tr>
                    <tr><td>Delivery</td><td class="inv-num"><?= (float) $invoice['delivery_fee'] > 0 ? esc($amount($invoice['delivery_fee'])) : 'Free' ?></td></tr>
                    <?php if ((float) $invoice['discount'] > 0): ?>
                        <tr><td>Discount</td><td class="inv-num">− <?= esc($amount($invoice['discount'])) ?></td></tr>
                    <?php endif; ?>
                    <?php if ((float) $invoice['tax_amount'] > 0): ?>
                        <tr><td>Tax</td><td class="inv-num"><?= esc($amount($invoice['tax_amount'])) ?></td></tr>
                    <?php endif; ?>
                    <tr class="inv-grand"><td>Grand total</td><td class="inv-num"><?= esc($amount($total)) ?></td></tr>
                    <?php if ($invoice['status'] === InvoiceModel::ISSUED): ?>
                        <tr class="inv-after"><td>Amount paid</td><td class="inv-num"><?= esc($amount($paid ? $total : 0)) ?></td></tr>
                        <tr class="inv-due"><td>Balance due</td><td class="inv-num"><?= esc($amount($paid ? 0 : $total)) ?></td></tr>
                    <?php endif; ?>
                </table>
            </td>
        </tr>
    </table>

    <div class="inv-foot">
        <div class="inv-foot__thanks">Thank you for your purchase.</div>
        <?php $contact = array_filter([$store->storeEmail, $store->storePhone], static fn ($v) => $v !== ''); ?>
        <?php if ($contact !== []): ?><p>Questions about this invoice? Contact us at <?= esc(implode(' · ', $contact)) ?>.</p><?php endif; ?>
        <p class="inv-muted">Prices are in <?= esc($cur) ?>. This invoice was issued electronically for order <?= esc($invoice['order_number']) ?>.</p>
        <?php if (trim($store->invoiceTerms) !== ''): ?>
            <div class="inv-terms"><strong>Terms and conditions</strong><br><?= esc(trim($store->invoiceTerms)) ?></div>
        <?php endif; ?>
    </div>
</div>
