<?php
/** Dashboard notice for Admin and Staff when bank-transfer payments are waiting for verification. */
$waiting = db_connect()->table('payments')->select('status, COUNT(*) AS total')
    ->whereIn('status', \App\Models\PaymentModel::NEEDS_REVIEW)->groupBy('status')->get()->getResultArray();
$byStatus = array_column($waiting, 'total', 'status');
$total = array_sum(array_map('intval', $byStatus));
if ($total === 0) {
    return;
}
?>
<a class="payment-alert mb-4" href="<?= site_url('payments') ?>?status=review">
    <i class="bi bi-bank" aria-hidden="true"></i>
    <span>
        <strong>Bank transfer verification: <?= $total ?> payment<?= $total === 1 ? '' : 's' ?> awaiting verification</strong>
        <span><?= (int) ($byStatus['Receipt Uploaded'] ?? 0) ?> new receipt<?= (int) ($byStatus['Receipt Uploaded'] ?? 0) === 1 ? '' : 's' ?> · <?= (int) ($byStatus['Under Verification'] ?? 0) ?> under verification</span>
    </span>
    <span class="payment-alert__cta">Review <i class="bi bi-arrow-right" aria-hidden="true"></i></span>
</a>
