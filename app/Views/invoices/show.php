<?= $this->extend('layouts/main') ?>
<?= $this->section('content') ?>
<?php
use App\Models\InvoiceModel;

$base = site_url('invoices/' . $invoice['invoice_number']);
?>
<div class="page-heading">
    <div>
        <a class="back-link mb-3" href="<?= esc($backUrl, 'attr') ?>"><i class="bi bi-arrow-left" aria-hidden="true"></i><span><?= session()->get('role') === 'user' ? 'MY ORDERS' : 'ALL INVOICES' ?></span></a>
        <div class="page-kicker mt-2">INVOICE</div>
        <h1><?= esc($invoice['invoice_number']) ?></h1>
        <p>Order <?= esc($invoice['order_number']) ?> · Issued <?= esc(date('j M Y, g:i A', strtotime($invoice['invoice_date']))) ?></p>
    </div>
    <div class="page-heading__actions">
        <span class="order-badge <?= esc(InvoiceModel::paymentBadgeClass($invoice['payment_status'])) ?>"><?= esc($invoice['payment_status']) ?></span>
        <?php if ($invoice['status'] !== InvoiceModel::ISSUED): ?>
            <span class="order-badge <?= esc(InvoiceModel::statusBadgeClass($invoice['status'])) ?>">Invoice <?= esc(strtolower($invoice['status'])) ?></span>
        <?php endif; ?>
    </div>
</div>

<div class="invoice-actions">
    <a class="btn btn-primary" href="<?= $base ?>/pdf"><i class="bi bi-file-earmark-arrow-down" aria-hidden="true"></i><span>Download PDF</span></a>
    <a class="btn btn-light" href="<?= $base ?>/print" target="_blank" rel="noopener"><i class="bi bi-printer" aria-hidden="true"></i><span>Print invoice</span></a>
    <a class="btn btn-light" href="<?= $base ?>/pdf?inline=1" target="_blank" rel="noopener"><i class="bi bi-file-earmark-pdf" aria-hidden="true"></i><span>Open PDF</span></a>
    <?php if (session()->get('role') === 'admin'): ?>
        <form method="post" action="<?= $base ?>/email" data-confirm-title="Email this invoice?" data-confirm-message="Invoice <?= esc($invoice['invoice_number'], 'attr') ?> will be emailed to the customer's registered address." data-confirm-button="Send">
            <?= csrf_field() ?>
            <button class="btn btn-light" type="submit"><i class="bi bi-envelope" aria-hidden="true"></i><span>Email to customer</span></button>
        </form>
    <?php endif; ?>
    <a class="btn btn-link" href="<?= esc($orderUrl, 'attr') ?>">View order <i class="bi bi-arrow-right" aria-hidden="true"></i></a>
</div>
<div class="invoice-email-line">
    <?= view('components/invoice-email-status', ['invoiceEmail' => $invoiceEmail, 'compact' => true]) ?>
    <?php if (session()->get('role') === 'admin' && $invoiceEmail): ?><a class="small" href="<?= site_url('invoice-emails/' . $invoiceEmail['id']) ?>">Email details</a><?php endif; ?>
</div>

<article class="invoice-paper" aria-label="Invoice <?= esc($invoice['invoice_number'], 'attr') ?>">
    <?= view('invoices/_sheet', compact('invoice', 'items', 'store', 'mode', 'paid', 'payment', 'methodLabel', 'bankAccounts', 'orderStatus')) ?>
</article>
<?= $this->endSection() ?>
