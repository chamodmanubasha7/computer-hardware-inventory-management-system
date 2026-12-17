<?php
/**
 * A store bank account for bank-transfer payments, with copy buttons.
 *
 * @var array       $account   bank_accounts row
 * @var string|null $amount    formatted amount to transfer (optional)
 * @var string|null $amountRaw plain amount for copying, e.g. "300000.00"
 * @var string|null $reference order number to use as the transfer reference (optional)
 */
$amount ??= null;
$amountRaw ??= null;
$reference ??= null;
$logo = ! empty($account['logo']) && is_file(FCPATH . $account['logo']) ? $account['logo'] : null;
$copyRow = static function (string $label, string $value, ?string $copyValue = null, bool $strong = false): string {
    return '<div class="bank-card__row"><dt>' . esc($label) . '</dt><dd><span class="' . ($strong ? 'bank-card__value--strong' : '') . '">' . esc($value) . '</span>'
        . '<button type="button" class="bank-card__copy" data-copy="' . esc($copyValue ?? $value, 'attr') . '" data-copy-label="' . esc($label, 'attr') . '" aria-label="Copy ' . esc(strtolower($label), 'attr') . '"><i class="bi bi-copy" aria-hidden="true"></i><span>Copy</span></button></dd></div>';
};
?>
<div class="bank-card">
    <div class="bank-card__head">
        <span class="bank-card__logo">
            <?php if ($logo): ?><img src="<?= base_url($logo) ?>" alt=""><?php else: ?><i class="bi bi-bank" aria-hidden="true"></i><?php endif; ?>
        </span>
        <div>
            <div class="bank-card__bank"><?= esc($account['bank_name']) ?></div>
            <div class="bank-card__branch"><?= esc($account['branch_name']) ?><?= ! empty($account['branch_code']) ? ' · Branch code ' . esc($account['branch_code']) : '' ?></div>
        </div>
    </div>
    <dl class="bank-card__rows">
        <?= $copyRow('Account holder', $account['account_holder']) ?>
        <?= $copyRow('Account number', $account['account_number'], preg_replace('/\s+/', '', $account['account_number']), true) ?>
        <?php if ($amount !== null): ?><?= $copyRow('Amount to transfer', $amount, $amountRaw, true) ?><?php endif; ?>
        <?php if ($reference !== null): ?><?= $copyRow('Reference (order number)', $reference, null, true) ?><?php endif; ?>
    </dl>
</div>
