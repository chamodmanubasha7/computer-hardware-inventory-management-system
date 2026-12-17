<?php
/**
 * Password reset email (HTML). Inline styles and tables only: email clients ignore stylesheets.
 * Data from App\Libraries\PasswordResets::send(). Never includes a password.
 */
$words = preg_split('/\s+/', strtoupper(trim($store->storeName))) ?: ['STORE'];
$logoMain = array_shift($words);
$logoSub = implode(' ', $words);
$font = 'font-family:Helvetica,Arial,sans-serif;';
?>
<!DOCTYPE html>
<html lang="en">
<head>
<meta charset="utf-8">
<meta name="viewport" content="width=device-width, initial-scale=1">
<title>Password reset request</title>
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
        <p style="margin:0 0 16px;">Hello <?= esc($name) ?>,</p>
        <p style="margin:0 0 16px;">We received a request to reset your account password.</p>
        <p style="margin:0 0 8px;">Click the button below to create a new password.</p>
    </td></tr>
    <tr><td style="padding:12px 32px 8px;<?= $font ?>">
        <a href="<?= esc($resetUrl, 'attr') ?>" style="display:inline-block;background:#111111;color:#ffffff;text-decoration:none;font-size:12px;font-weight:bold;letter-spacing:1.5px;padding:14px 24px;">RESET PASSWORD</a>
    </td></tr>
    <tr><td style="padding:16px 32px 8px;<?= $font ?>color:#111111;font-size:14px;line-height:1.6;">
        <p style="margin:0 0 16px;">This link is valid for <strong><?= (int) $minutes ?> minutes</strong> and can only be used once.</p>
        <p style="margin:0 0 16px;">If you did not request a password reset, please ignore this email. Your password will not change.</p>
        <p style="margin:0 0 16px;font-size:12px;color:#666666;">If the button does not work, copy this link into your browser:<br><a href="<?= esc($resetUrl, 'attr') ?>" style="color:#111111;word-break:break-all;"><?= esc($resetUrl) ?></a></p>
    </td></tr>
    <tr><td style="padding:8px 32px 28px;<?= $font ?>color:#111111;font-size:14px;line-height:1.6;">
        <p style="margin:0;">Best Regards,<br><strong><?= esc($store->storeName) ?> Team</strong></p>
    </td></tr>
    <tr><td style="padding:16px 32px;background:#111111;<?= $font ?>color:#bbbbbb;font-size:11px;line-height:1.6;">
        <?php $contact = array_filter([$store->storeAddress, $store->storeEmail, $store->storePhone], static fn ($v) => $v !== ''); ?>
        <?= esc($store->storeName) ?><?= $contact !== [] ? ' · ' . esc(implode(' · ', $contact)) : '' ?><br>
        You received this email because a password reset was requested for your account. We will never ask for your password by email.
    </td></tr>
</table>
</td></tr>
</table>
</body>
</html>
