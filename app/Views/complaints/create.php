<?= $this->extend('layouts/main') ?>
<?= $this->section('content') ?>
<?php
use App\Libraries\BusinessInfo;
use App\Libraries\Complaints;

$selected = old('order_number', $selectedOrder);
$business = BusinessInfo::get();
?>
<div class="page-heading">
    <div>
        <a class="back-link mb-3" href="<?= site_url('user/complaints') ?>"><i class="bi bi-arrow-left" aria-hidden="true"></i><span>MY COMPLAINTS</span></a>
        <div class="page-kicker mt-2">CUSTOMER CARE</div>
        <h1>SUBMIT A COMPLAINT.</h1>
        <p>Tell us what went wrong. You will get a reference number and can follow our response in your account.</p>
    </div>
</div>

<div class="row g-4">
    <div class="col-lg-8">
        <form method="post" action="<?= site_url('user/complaints') ?>" enctype="multipart/form-data" class="app-card" data-submit-once>
            <?= csrf_field() ?>
            <div class="row g-3">
                <div class="col-md-6">
                    <label class="form-label" for="category">Category *</label>
                    <select class="form-select" id="category" name="category" required>
                        <option value="">Choose…</option>
                        <?php foreach (Complaints::CATEGORIES as $category): ?>
                            <option value="<?= esc($category) ?>" <?= old('category') === $category ? 'selected' : '' ?>><?= esc($category) ?></option>
                        <?php endforeach; ?>
                    </select>
                </div>
                <div class="col-md-6">
                    <label class="form-label" for="order_number">Related order</label>
                    <select class="form-select" id="order_number" name="order_number">
                        <option value="">Not about a specific order</option>
                        <?php foreach ($orders as $order): ?>
                            <option value="<?= esc($order['order_number']) ?>" <?= $selected === $order['order_number'] ? 'selected' : '' ?>><?= esc($order['order_number']) ?> · <?= esc(date('d M Y', strtotime($order['created_at']))) ?> · <?= esc(money($order['total_amount'])) ?></option>
                        <?php endforeach; ?>
                    </select>
                </div>
                <div class="col-12">
                    <label class="form-label" for="subject">Subject *</label>
                    <input class="form-control" id="subject" name="subject" maxlength="150" required value="<?= esc(old('subject')) ?>">
                </div>
                <div class="col-12">
                    <label class="form-label" for="message">Details *</label>
                    <textarea class="form-control" id="message" name="message" rows="7" minlength="10" maxlength="5000" required><?= esc(old('message')) ?></textarea>
                    <div class="form-text">What happened, when, and what you would like us to do.</div>
                </div>
                <div class="col-12">
                    <label class="form-label" for="attachment">Supporting document <span class="text-muted">(optional: photo or PDF, up to 5 MB)</span></label>
                    <input class="form-control" id="attachment" type="file" name="attachment" accept="image/jpeg,image/png,image/webp,application/pdf">
                </div>
            </div>
            <button class="btn btn-primary mt-4" type="submit" data-busy-label="Submitting…">Submit complaint</button>
        </form>
    </div>
    <div class="col-lg-4">
        <div class="app-card small">
            <h2 class="h6 text-uppercase">Other ways to reach us</h2>
            <?php if ($business['business_email'] !== ''): ?><p class="mb-1">Email: <a href="mailto:<?= esc($business['business_email'], 'attr') ?>"><?= esc($business['business_email']) ?></a></p><?php endif; ?>
            <?php if ($business['business_phone'] !== ''): ?><p class="mb-1">Telephone: <?= esc($business['business_phone']) ?></p><?php endif; ?>
            <?php if ($business['business_support_hours'] !== ''): ?><p class="mb-1">Hours: <?= esc($business['business_support_hours']) ?></p><?php endif; ?>
            <p class="mt-3 mb-0">If you are not satisfied with our response, you can contact the Consumer Affairs Authority of Sri Lanka (<a href="https://www.caa.gov.lk/" target="_blank" rel="noopener">caa.gov.lk</a>).</p>
        </div>
    </div>
</div>
<?= $this->endSection() ?>
