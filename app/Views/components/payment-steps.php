<?php
/**
 * Payment progress: Order Placed → Awaiting Payment → Receipt Uploaded → Under Verification → Payment Verified.
 *
 * @var array $payment payments row
 */
use App\Models\PaymentModel;

$reached = PaymentModel::stepIndex($payment['status']);
$rejected = $payment['status'] === PaymentModel::REJECTED;
?>
<ol class="order-tracker payment-tracker" aria-label="Payment progress">
    <?php foreach (PaymentModel::STEPS as $i => $label): ?>
        <?php $failed = $rejected && $i === $reached; ?>
        <li class="<?= $i <= $reached ? 'is-done' : '' ?> <?= $i === $reached ? 'is-current' : '' ?> <?= $failed ? 'is-failed' : '' ?>">
            <span class="order-tracker__dot" aria-hidden="true"></span><?= esc($failed ? 'Payment Rejected' : $label) ?>
        </li>
    <?php endforeach; ?>
</ol>
