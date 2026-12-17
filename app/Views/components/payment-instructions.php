<?php
/**
 * Step-by-step bank transfer instructions.
 *
 * @var string|null $orderNumber shown in step 3 once the order exists
 */
$orderNumber ??= null;
?>
<div class="payment-instructions">
    <h3 class="payment-instructions__title">How to pay by bank transfer</h3>
    <ol>
        <li>Place your order.</li>
        <li>Transfer the exact order amount to the bank account shown.</li>
        <li>Use your order number<?= $orderNumber ? ' <strong>' . esc($orderNumber) . '</strong>' : '' ?> as the bank transfer reference.</li>
        <li>Save your bank deposit slip or transaction receipt.</li>
        <li>Upload your payment receipt on your order page.</li>
        <li>Wait for the store to verify the payment.</li>
        <li>Check this order page for the verification result.</li>
    </ol>
    <p class="payment-instructions__notice"><i class="bi bi-info-circle" aria-hidden="true"></i> Your order will remain pending until your bank transfer has been verified.</p>
</div>
