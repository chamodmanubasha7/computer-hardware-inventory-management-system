Hello <?= $name ?>,

We received a request to reset your account password.

Open the link below to create a new password:
<?= $resetUrl ?>


This link is valid for <?= (int) $minutes ?> minutes and can only be used once.

If you did not request a password reset, please ignore this email. Your password will not change.

Best Regards,
<?= $store->storeName ?> Team
