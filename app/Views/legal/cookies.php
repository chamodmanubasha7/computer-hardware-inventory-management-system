<?= $this->extend('layouts/public') ?>
<?= $this->section('content') ?>
<?php
$days = (int) $settings['cookie_expiry_days'];
$hasAnalytics = $settings['analytics_ga_id'] !== '';
?>
<section class="section">
    <div class="section-inner legal-page">
        <div class="page-kicker">LEGAL</div>
        <h1 class="section-title">COOKIE POLICY.</h1>
        <p>This page lists the cookies this website sets, what each one is for and how long it lasts. Optional cookies are only set after you allow their category, and you can change or withdraw your choice at any time.</p>
        <p><button type="button" class="cookie-btn" data-cookie-settings>Open Cookie Settings</button></p>

        <h2 class="legal-page__heading">Strictly necessary</h2>
        <p>Needed for the website to work. They cannot be switched off.</p>
        <div class="table-responsive">
            <table class="table legal-table">
                <thead><tr><th scope="col">Cookie</th><th scope="col">Purpose</th><th scope="col">Duration</th></tr></thead>
                <tbody>
                    <tr><td><code>ci_session</code></td><td>Keeps you signed in and holds your session, including your shopping cart and checkout.</td><td>Up to <?= $sessionMinutes ?> minutes of inactivity</td></tr>
                    <tr><td><code>csrf_cookie_name</code></td><td>Protects forms (sign-in, registration, cart, checkout) against cross-site request forgery.</td><td><?= $csrfMinutes ?> minutes</td></tr>
                    <tr><td><code>hw_cookie_consent</code></td><td>Remembers your cookie choices: which optional categories you allowed and when.</td><td><?= $days ?> days</td></tr>
                </tbody>
            </table>
        </div>

        <h2 class="legal-page__heading">Functional</h2>
        <p>No functional cookies are in use on this website at present.</p>

        <h2 class="legal-page__heading">Analytics</h2>
        <?php if ($hasAnalytics): ?>
            <p>If you allow Analytics cookies, Google Analytics is loaded to measure how the website is used.</p>
            <div class="table-responsive">
                <table class="table legal-table">
                    <thead><tr><th scope="col">Cookie</th><th scope="col">Purpose</th><th scope="col">Duration</th></tr></thead>
                    <tbody>
                        <tr><td><code>_ga</code>, <code>_ga_*</code></td><td>Set by Google Analytics to distinguish visitors and sessions.</td><td>Up to 2 years</td></tr>
                    </tbody>
                </table>
            </div>
        <?php else: ?>
            <p>No analytics cookies are in use on this website at present.</p>
        <?php endif; ?>

        <h2 class="legal-page__heading">Marketing</h2>
        <p>No marketing cookies are in use on this website at present.</p>

        <h2 class="legal-page__heading">Your choice</h2>
        <p>Your choice is saved for <?= $days ?> days. After that, or if this list of cookies changes, you will be asked again. Use <strong>Cookie Settings</strong> at the bottom of any page to review, change or withdraw your consent to optional cookies. You can also delete cookies in your browser settings.</p>

        <p class="legal-page__more"><a href="<?= site_url('privacy-policy') ?>">Privacy Policy</a> · <a href="<?= site_url('terms') ?>">Terms &amp; Conditions</a></p>
    </div>
</section>
<?= $this->endSection() ?>
