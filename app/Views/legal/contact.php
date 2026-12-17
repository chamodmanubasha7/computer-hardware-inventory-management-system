<?= $this->extend('layouts/public') ?>
<?= $this->section('content') ?>
<?php
use App\Libraries\BusinessInfo;

$rows = [
    'business_legal_name' => 'Legal business name',
    'business_trading_name' => 'Trading name',
    'business_registration_no' => 'Business registration number',
    'business_address' => 'Address',
    'business_email' => 'Email',
    'business_phone' => 'Telephone',
    'business_support_hours' => 'Customer support hours',
    'business_tax_registration' => 'Tax registration',
];
?>
<section class="section">
    <div class="section-inner legal-page">
        <div class="page-kicker">CUSTOMER CARE</div>
        <h1 class="section-title">CONTACT &amp; BUSINESS INFORMATION.</h1>

        <dl class="legal-facts">
            <?php foreach ($rows as $key => $label): ?>
                <?php if ($business[$key] === '' && in_array($key, ['business_registration_no', 'business_tax_registration', 'business_support_hours', 'business_legal_name'], true)) continue; ?>
                <div>
                    <dt><?= esc($label) ?></dt>
                    <dd>
                        <?php if ($business[$key] === ''): ?>
                            <span class="text-muted">Not provided</span>
                        <?php elseif ($key === 'business_email'): ?>
                            <a href="mailto:<?= esc($business[$key], 'attr') ?>"><?= esc($business[$key]) ?></a>
                        <?php elseif ($key === 'business_phone'): ?>
                            <a href="tel:<?= esc(preg_replace('/[^0-9+]/', '', $business[$key]), 'attr') ?>"><?= esc($business[$key]) ?></a>
                        <?php else: ?>
                            <?= nl2br(esc($business[$key])) ?>
                        <?php endif; ?>
                    </dd>
                </div>
            <?php endforeach; ?>
        </dl>

        <h2 class="legal-page__heading">Questions and complaints</h2>
        <?php if ($business['complaint_contact_info'] !== ''): ?>
            <p><?= nl2br(esc($business['complaint_contact_info'])) ?></p>
        <?php endif; ?>
        <p>If you have an account, you can submit and follow a complaint from <a href="<?= site_url('user/complaints') ?>">My complaints</a>. Our <a href="<?= site_url('legal/complaints-policy') ?>">Consumer Complaints Policy</a> explains how complaints are handled.</p>

        <?php if ($documents !== []): ?>
            <h2 class="legal-page__heading">Policies</h2>
            <ul>
                <?php foreach ($documents as $doc): ?>
                    <li><a href="<?= site_url('legal/' . $doc['slug']) ?>"><?= esc($doc['title']) ?></a></li>
                <?php endforeach; ?>
                <li><a href="<?= site_url('cookie-policy') ?>">Cookie Policy</a></li>
            </ul>
        <?php endif; ?>
    </div>
</section>
<?= $this->endSection() ?>
