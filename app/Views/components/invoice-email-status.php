<?php
/**
 * The latest invoice email for an order, as the customer sees it. "Sent" is shown only when the
 * mail server accepted the message (InvoiceMailer records nothing else as Sent).
 * $invoiceEmail: row from invoice_emails or null; $compact: one line, no explanation.
 */
$compact ??= false;
$status = $invoiceEmail['status'] ?? null;
[$icon, $class, $text] = match ($status) {
    'Sent' => ['bi-envelope-check', 'is-sent', 'Invoice email sent successfully to ' . $invoiceEmail['recipient_email'] . ($invoiceEmail['sent_at'] ? ' on ' . date('j M Y, g:i A', strtotime($invoiceEmail['sent_at'])) : '') . '.'],
    'Failed' => ['bi-envelope-exclamation', 'is-failed', 'Invoice email could not be sent.'],
    'Pending' => ['bi-envelope', 'is-pending', 'Invoice email is pending.'],
    default => ['bi-envelope', 'is-pending', 'Invoice email has not been sent.'],
};
?>
<p class="invoice-email-status <?= $class ?>">
    <i class="bi <?= $icon ?>" aria-hidden="true"></i>
    <span><?= esc($text) ?><?php if (! $compact && $status !== 'Sent'): ?> Your order and invoice are saved: view or download the invoice below at any time.<?php endif; ?></span>
</p>
