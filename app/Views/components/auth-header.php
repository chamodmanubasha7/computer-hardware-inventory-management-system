<?php
$mode = $mode ?? 'login';
$isLogin = $mode === 'login';
?>
<header class="auth-header">
    <div class="auth-header__inner">
        <?= view('components/brand-logo', [
            'variant' => 'compact',
            'class' => 'auth-header__logo',
            'href' => site_url('/'),
        ], ['saveData' => false]) ?>
        <nav class="auth-header__nav" aria-label="Account navigation">
            <?php if ($isLogin): ?>
                <span class="auth-header__prompt">Don't have an account?</span>
                <a class="auth-header__link" href="<?= site_url('register') ?>">Create Account</a>
            <?php else: ?>
                <span class="auth-header__prompt">Already have an account?</span>
                <a class="auth-header__link" href="<?= site_url('login') ?>">Sign In</a>
            <?php endif; ?>
        </nav>
    </div>
</header>
