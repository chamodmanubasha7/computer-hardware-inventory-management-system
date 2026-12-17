<?= $this->extend('layouts/main') ?>
<?= $this->section('content') ?>
<div class="page-heading">
    <div>
        <div class="page-kicker">SETTINGS</div>
        <h1>BANK ACCOUNTS.</h1>
        <p>The accounts customers pay into by bank transfer. Only active accounts are shown at checkout.</p>
    </div>
    <div class="page-heading__actions">
        <a class="btn btn-light" href="<?= site_url('payments') ?>"><i class="bi bi-patch-check" aria-hidden="true"></i><span>Verify payments</span></a>
        <a class="btn btn-primary" href="<?= site_url('admin/bank-accounts/create') ?>"><i class="bi bi-plus-lg" aria-hidden="true"></i><span>ADD BANK ACCOUNT</span></a>
    </div>
</div>

<?php if ($accounts === []): ?>
    <div class="empty-state">
        <i class="bi bi-bank" aria-hidden="true"></i>
        <h2 class="h5 fw-bold text-uppercase mb-2">No bank accounts yet</h2>
        <p class="text-muted mb-4">Bank transfer is not offered at checkout until you add an active account.</p>
        <a class="btn btn-primary" href="<?= site_url('admin/bank-accounts/create') ?>">Add bank account</a>
    </div>
<?php else: ?>
    <?php if (! array_filter($accounts, static fn ($a) => (int) $a['is_active'] === 1)): ?>
        <div class="alert alert-warning small">No account is active, so customers cannot choose Bank transfer at checkout.</div>
    <?php endif; ?>
    <div class="bank-admin-grid">
        <?php foreach ($accounts as $account): ?>
            <div class="bank-admin-card <?= (int) $account['is_active'] === 1 ? '' : 'is-inactive' ?>">
                <?= view('components/bank-account-card', ['account' => $account], ['saveData' => false]) ?>
                <div class="bank-admin-card__foot">
                    <span class="order-badge <?= (int) $account['is_active'] === 1 ? 'order-badge--success' : 'order-badge--muted' ?>"><?= (int) $account['is_active'] === 1 ? 'Active' : 'Inactive' ?></span>
                    <span class="small text-muted"><?= (int) $account['payment_count'] ?> payment<?= (int) $account['payment_count'] === 1 ? '' : 's' ?></span>
                    <span class="ms-auto d-flex gap-2">
                        <a class="btn btn-sm btn-light" href="<?= site_url('admin/bank-accounts/' . $account['id'] . '/edit') ?>">Edit</a>
                        <form method="post" action="<?= site_url('admin/bank-accounts/' . $account['id'] . '/toggle') ?>"
                              data-confirm-title="<?= (int) $account['is_active'] === 1 ? 'Deactivate this account?' : 'Activate this account?' ?>"
                              data-confirm-message="<?= (int) $account['is_active'] === 1 ? 'It will no longer be shown to customers at checkout.' : 'Customers will see it at checkout and can pay into it.' ?>"
                              data-confirm-button="<?= (int) $account['is_active'] === 1 ? 'Deactivate' : 'Activate' ?>">
                            <?= csrf_field() ?>
                            <button class="btn btn-sm btn-light" type="submit"><?= (int) $account['is_active'] === 1 ? 'Deactivate' : 'Activate' ?></button>
                        </form>
                        <?php if ((int) $account['payment_count'] === 0): ?>
                            <form method="post" action="<?= site_url('admin/bank-accounts/' . $account['id'] . '/delete') ?>"
                                  data-confirm-title="Delete this bank account?" data-confirm-message="<?= esc($account['bank_name'], 'attr') ?> will be removed. This cannot be undone." data-confirm-button="Delete" data-confirm-variant="danger">
                                <?= csrf_field() ?>
                                <button class="btn btn-sm btn-outline-danger" type="submit" aria-label="Delete <?= esc($account['bank_name'], 'attr') ?>"><i class="bi bi-trash" aria-hidden="true"></i></button>
                            </form>
                        <?php endif; ?>
                    </span>
                </div>
            </div>
        <?php endforeach; ?>
    </div>
<?php endif; ?>
<?= $this->endSection() ?>
