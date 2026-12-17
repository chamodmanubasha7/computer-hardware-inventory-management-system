<?php
// Plain-text version of emails/invoice.php (same data).
$isPayment = $type === 'payment_confirmation';
$total = money($invoice['total_amount'], $invoice['currency']);
$lines = [];
$lines[] = 'Dear ' . $invoice['customer_name'] . ',';
$lines[] = '';
if ($isPayment) {
    $lines[] = 'We have received and verified your payment of ' . $total . ' for order ' . $invoice['order_number'] . '. Thank you!';
    $lines[] = 'Your updated invoice is attached to this email as a PDF document.';
} else {
    $lines[] = 'Thank you for shopping with us!';
    $lines[] = '';
    $lines[] = 'Your order has been successfully placed. Your invoice is attached to this email as a PDF document.';
}
$lines[] = '';
$lines[] = 'Order Details:';
$lines[] = '- Order Number: ' . $invoice['order_number'];
$lines[] = '- Invoice Number: ' . $invoice['invoice_number'];
$lines[] = '- Order Date: ' . date('j M Y, g:i A', strtotime($invoice['order_date']));
$lines[] = '- Total Amount: ' . $total;
$lines[] = '- Payment Method: ' . $methodLabel;
$lines[] = '- Payment Status: ' . ($invoice['payment_method'] === 'cod' && $invoice['payment_status'] === 'Awaiting Payment' ? 'Payment Pending (pay on delivery)' : $invoice['payment_status']);
if (! $isPayment && ! $paid && $invoice['status'] === 'Issued') {
    $lines[] = '';
    if ($invoice['payment_method'] === 'bank_transfer') {
        $lines[] = 'How to pay: transfer ' . $total . ' using ' . $invoice['order_number'] . ' as the payment reference, then upload your receipt on your order page.';
        foreach ($bankAccounts as $a) {
            $lines[] = '  ' . $a['bank_name'] . ' - ' . $a['account_holder'] . ' - ' . $a['account_number'] . ' - ' . $a['branch_name'] . ($a['branch_code'] ? ' (' . $a['branch_code'] . ')' : '');
        }
    } elseif ($invoice['payment_method'] === 'cod') {
        $lines[] = 'Please have ' . $total . ' ready in cash when your order is delivered.';
    }
}
$lines[] = '';
$lines[] = 'View your order: ' . $orderUrl;
$lines[] = 'View your invoice: ' . $invoiceUrl;
$lines[] = '';
$lines[] = 'Please find your invoice attached.';
$lines[] = '';
$lines[] = 'Thank you for choosing our store.';
$lines[] = '';
$lines[] = 'Best Regards,';
$lines[] = $store->storeName;
$lines[] = 'Customer Support Team';
echo implode("\n", $lines);
