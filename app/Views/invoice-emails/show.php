<?= $this->extend('layouts/main') ?>
<?= $this->section('content') ?>
<?php use App\Models\InvoiceEmailModel; ?>
<?php $when = static fn (?string $v): string => $v ? date('j M Y, g:i:s A', strtotime($v)) : '—'; ?>
<div class="page-heading">
    <div>
        <a class="back-link mb-3" href="<?= site_url('invoice-emails') ?>"><i class="bi bi-arrow-left" aria-hidden="true"></i><span>INVOICE EMAILS</span></a>
        <div class="page-kicker mt-2">EMAIL #<?= (int) $email['id'] ?></div>
        <h1><?= esc($email['order_number']) ?></h1>
        <p><?= esc($email['subject']) ?></p>
    </div>
    <div class="page-heading__actions">
        <span class="order-badge <?= esc(InvoiceEmailModel::badgeClass($email['status'])) ?>"><?= esc($email['status']) ?></span>
    </div>
</div>

<div class="store-layout">
    <section class="app-card">
        <h2 class="h5 fw-bold text-uppercase mb-4">Details</h2>
        <dl class="detail-list">
            <div><dt>Email ID</dt><dd><?= (int) $email['id'] ?></dd></div>
            <div><dt>Type</dt><dd><?= $email['type'] === 'payment_confirmation' ? 'Payment confirmation' : 'Invoice' ?> · <?= esc(InvoiceEmailModel::SOURCES[$email['source']] ?? $email['source']) ?><?= $email['requested_by_name'] ? ' (' . esc($email['requested_by_name']) . ')' : '' ?></dd></div>
            <div><dt>Order</dt><dd><a href="<?= site_url('orders/' . $email['order_id']) ?>"><?= esc($email['order_number']) ?></a></dd></div>
            <div><dt>Invoice</dt><dd><a href="<?= site_url('invoices/' . $email['invoice_number']) ?>"><?= esc($email['invoice_number']) ?></a></dd></div>
            <div><dt>Customer</dt><dd><?= esc($email['customer_name']) ?></dd></div>
            <div><dt>Recipient</dt><dd><?= esc($email['recipient_email']) ?></dd></div>
            <div><dt>Subject</dt><dd><?= esc($email['subject']) ?></dd></div>
            <div><dt>Attachment</dt><dd><?= $email['attachment_path'] ? 'Invoice-' . esc($email['invoice_number']) . '.pdf <span class="text-muted small">(private: ' . esc('writable/' . $email['attachment_path']) . ')</span>' : '<span class="text-muted">None (not sent)</span>' ?></dd></div>
            <div><dt>Status</dt><dd><?= esc($email['status']) ?></dd></div>
            <div><dt>Retries</dt><dd><?= (int) $email['retry_count'] ?></dd></div>
            <div><dt>Created</dt><dd><?= esc($when($email['created_at'])) ?></dd></div>
            <div><dt>Last attempt</dt><dd><?= esc($when($email['last_attempt_at'])) ?></dd></div>
            <div><dt>Sent</dt><dd><?= esc($when($email['sent_at'])) ?></dd></div>
            <?php if ($email['error_message']): ?>
                <div><dt>Error</dt><dd><code class="text-danger"><?= esc($email['error_message']) ?></code></dd></div>
            <?php endif; ?>
        </dl>
    </section>
    <aside>
        <section class="order-summary">
            <h2 class="order-summary__title">Actions</h2>
            <?php if ($email['status'] === 'Failed'): ?>
                <form method="post" action="<?= site_url('invoice-emails/' . $email['id'] . '/retry') ?>" class="d-grid mb-2">
                    <?= csrf_field() ?>
                    <button class="btn btn-primary" type="submit"><i class="bi bi-arrow-repeat" aria-hidden="true"></i> Retry this email</button>
                </form>
            <?php endif; ?>
            <form method="post" action="<?= site_url('invoices/' . $email['invoice_number'] . '/email') ?>" class="d-grid" data-confirm-title="Resend invoice?" data-confirm-message="Invoice <?= esc($email['invoice_number'], 'attr') ?> will be emailed again to the customer's registered address." data-confirm-button="Resend">
                <?= csrf_field() ?>
                <button class="btn btn-light" type="submit"><i class="bi bi-envelope" aria-hidden="true"></i> Resend invoice</button>
            </form>
            <p class="small text-muted mt-3 mb-0">Emails always go to the customer's current registered account address.</p>
        </section>
    </aside>
</div>
<?= $this->endSection() ?>
