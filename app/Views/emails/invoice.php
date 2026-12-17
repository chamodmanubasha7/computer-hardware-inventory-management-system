<?php
/**
 * Invoice email / payment confirmation (HTML). Inline styles and tables only: email clients
 * ignore stylesheets. Data from App\Libraries\InvoiceMailer::emailData().
 */
use App\Models\InvoiceModel;

$isPayment = $type === 'payment_confirmation';
$cur = $invoice['currency'];
$total = money($invoice['total_amount'], $cur);
$words = preg_split('/\s+/', strtoupper(trim($store->storeName))) ?: ['STORE'];
$logoMain = array_shift($words);
$logoSub = implode(' ', $words);
$row = static fn (string $k, string $v, bool $bold = false): string => '<tr><td style="padding:6px 0;color:#666666;font-size:13px;width:45%;">' . esc($k) . '</td><td style="padding:6px 0;font-size:13px;color:#111111;' . ($bold ? 'font-weight:bold;' : '') . '">' . esc($v) . '</td></tr>';
$font = 'font-family:Helvetica,Arial,sans-serif;';
?>
<!DOCTYPE html>
<html lang="en">
<head>
<meta charset="utf-8">
<meta name="viewport" content="width=device-width, initial-scale=1">
<title><?= esc($isPayment ? 'Payment received' : 'Order confirmation') ?></title>
</head>
<body style="margin:0;padding:0;background:#f2f2f2;<?= $font ?>">
<table role="presentation" width="100%" cellpadding="0" cellspacing="0" style="background:#f2f2f2;">
<tr><td align="center" style="padding:28px 12px;">
<table role="presentation" width="100%" cellpadding="0" cellspacing="0" style="max-width:600px;background:#ffffff;border:1px solid #e2e2e2;">
    <tr><td style="padding:28px 32px 20px;border-bottom:2px solid #111111;<?= $font ?>">
        <div style="font-size:22px;font-weight:bold;letter-spacing:2px;color:#111111;"><?= esc($logoMain) ?></div>
        <?php if ($logoSub !== ''): ?><div style="font-size:10px;font-weight:bold;letter-spacing:3px;color:#666666;margin-top:3px;"><?= esc($logoSub) ?></div><?php endif; ?>
    </td></tr>
    <tr><td style="padding:28px 32px 8px;<?= $font ?>color:#111111;font-size:14px;line-height:1.6;">
        <p style="margin:0 0 16px;">Dear <?= esc($invoice['customer_name']) ?>,</p>
        <?php if ($isPayment): ?>
            <p style="margin:0 0 16px;">We have received and verified your payment of <strong><?= esc($total) ?></strong> for order <strong><?= esc($invoice['order_number']) ?></strong>. Thank you!</p>
            <p style="margin:0 0 16px;">Your updated invoice is attached to this email as a PDF document.</p>
        <?php else: ?>
            <p style="margin:0 0 16px;">Thank you for shopping with us!</p>
            <p style="margin:0 0 16px;">Your order has been successfully placed. Your invoice is attached to this email as a PDF document.</p>
        <?php endif; ?>
    </td></tr>
    <tr><td style="padding:0 32px;<?= $font ?>">
        <div style="font-size:11px;font-weight:bold;letter-spacing:1.5px;color:#666666;border-bottom:1px solid #dddddd;padding-bottom:6px;margin-bottom:4px;">ORDER DETAILS</div>
        <table role="presentation" width="100%" cellpadding="0" cellspacing="0">
            <?= $row('Order number', $invoice['order_number'], true) ?>
            <?= $row('Invoice number', $invoice['invoice_number'], true) ?>
            <?= $row('Order date', date('j M Y, g:i A', strtotime($invoice['order_date']))) ?>
            <?= $row('Total amount', $total, true) ?>
            <?= $row('Payment method', $methodLabel) ?>
            <?= $row('Payment status', $invoice['payment_method'] === 'cod' && $invoice['payment_status'] === 'Awaiting Payment' ? 'Payment Pending (pay on delivery)' : $invoice['payment_status'], true) ?>
        </table>
    </td></tr>
    <?php if (! $isPayment && $invoice['status'] === InvoiceModel::ISSUED && ! $paid): ?>
        <tr><td style="padding:20px 32px 0;<?= $font ?>font-size:13px;line-height:1.6;color:#111111;">
            <?php if ($invoice['payment_method'] === 'bank_transfer'): ?>
                <div style="background:#f6f6f6;padding:14px 16px;">
                    <strong>How to pay:</strong> transfer <strong><?= esc($total) ?></strong> and use <strong><?= esc($invoice['order_number']) ?></strong> as the payment reference, then upload your receipt on your order page. Your order is confirmed once the store verifies the payment.
                    <?php foreach ($bankAccounts as $a): ?>
                        <div style="margin-top:10px;padding-top:10px;border-top:1px solid #e2e2e2;">
                            <strong><?= esc($a['bank_name']) ?></strong><br>
                            Account name: <?= esc($a['account_holder']) ?><br>
                            Account number: <strong><?= esc($a['account_number']) ?></strong><br>
                            Branch: <?= esc($a['branch_name']) ?><?= $a['branch_code'] ? ' (' . esc($a['branch_code']) . ')' : '' ?>
                        </div>
                    <?php endforeach; ?>
                </div>
            <?php elseif ($invoice['payment_method'] === 'cod'): ?>
                <div style="background:#f6f6f6;padding:14px 16px;">Please have <strong><?= esc($total) ?></strong> ready in cash when your order is delivered.</div>
            <?php endif; ?>
        </td></tr>
    <?php endif; ?>
    <tr><td style="padding:24px 32px 8px;<?= $font ?>">
        <a href="<?= esc($orderUrl, 'attr') ?>" style="display:inline-block;background:#111111;color:#ffffff;text-decoration:none;font-size:12px;font-weight:bold;letter-spacing:1.5px;padding:12px 20px;">VIEW YOUR ORDER</a>
        <a href="<?= esc($invoiceUrl, 'attr') ?>" style="display:inline-block;border:1px solid #111111;color:#111111;text-decoration:none;font-size:12px;font-weight:bold;letter-spacing:1.5px;padding:11px 20px;margin-left:6px;">VIEW INVOICE</a>
    </td></tr>
    <tr><td style="padding:16px 32px 28px;<?= $font ?>color:#111111;font-size:14px;line-height:1.6;">
        <p style="margin:0 0 16px;">Please find your invoice attached.</p>
        <p style="margin:0 0 16px;">Thank you for choosing our store.</p>
        <p style="margin:0;">Best Regards,<br><strong><?= esc($store->storeName) ?></strong><br>Customer Support Team</p>
    </td></tr>
    <tr><td style="padding:16px 32px;background:#111111;<?= $font ?>color:#bbbbbb;font-size:11px;line-height:1.6;">
        <?php $contact = array_filter([$store->storeAddress, $store->storeEmail, $store->storePhone], static fn ($v) => $v !== ''); ?>
        <?= esc($store->storeName) ?><?= $contact !== [] ? ' · ' . esc(implode(' · ', $contact)) : '' ?><br>
        You received this email because an order was placed with your account.
    </td></tr>
</table>
</td></tr>
</table>
</body>
</html>
