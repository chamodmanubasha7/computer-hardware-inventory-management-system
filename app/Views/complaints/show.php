<?= $this->extend('layouts/main') ?>
<?= $this->section('content') ?>
<?php
use App\Libraries\Complaints;

$c = $complaint;
$closed = $c['status'] === Complaints::CLOSED;
$fmt = static fn (string $d) => date('d M Y, H:i', strtotime($d));
?>
<div class="page-heading">
    <div>
        <a class="back-link mb-3" href="<?= site_url($isStore ? 'complaints' : 'user/complaints') ?>"><i class="bi bi-arrow-left" aria-hidden="true"></i><span><?= $isStore ? 'COMPLAINTS' : 'MY COMPLAINTS' ?></span></a>
        <div class="page-kicker mt-2"><?= esc($c['reference']) ?> · <?= esc(strtoupper($c['category'])) ?></div>
        <h1><?= esc($c['subject']) ?></h1>
        <p>
            <span class="order-badge <?= Complaints::badgeClass($c['status']) ?>"><?= esc($c['status']) ?></span>
            Submitted <?= esc($fmt($c['created_at'])) ?><?= $isStore ? ' by ' . esc($c['user_name']) . ' (' . esc($c['user_email']) . ')' : '' ?>
            <?php if ($c['order_number']): ?> · Order <a href="<?= $isStore ? site_url('orders/' . (int) $c['order_id']) : site_url('user/orders/' . $c['order_number']) ?>"><?= esc($c['order_number']) ?></a><?php endif; ?>
        </p>
    </div>
</div>

<div class="row g-4">
    <div class="col-lg-8">
        <?php if (! empty($c['resolution'])): ?>
            <div class="alert alert-success"><strong>Resolution<?= $c['resolved_at'] ? ' (' . esc($fmt($c['resolved_at'])) . ')' : '' ?>:</strong><br><?= nl2br(esc($c['resolution'])) ?></div>
        <?php endif; ?>

        <ol class="complaint-thread">
            <?php foreach ($messages as $m): ?>
                <li class="complaint-thread__item <?= $m['author_type'] === 'store' ? 'is-store' : 'is-customer' ?>">
                    <div class="complaint-thread__meta">
                        <strong><?= $m['author_type'] === 'store' ? ($isStore ? esc($m['author_name'] ?? 'Store') . ' (store)' : 'Store') : ($isStore ? esc($m['author_name'] ?? 'Customer') : 'You') ?></strong>
                        · <?= esc($fmt($m['created_at'])) ?>
                        <?php if ($m['status_to'] && $m['status_from']): ?> · status <?= esc($m['status_from']) ?> → <strong><?= esc($m['status_to']) ?></strong><?php endif; ?>
                    </div>
                    <?php if ($m['message']): ?><div class="complaint-thread__body"><?= nl2br(esc($m['message'])) ?></div><?php endif; ?>
                    <?php if ($m['attachment_path']): ?>
                        <a class="complaint-thread__file" href="<?= site_url('complaints/attachment/' . (int) $m['id']) ?>"><i class="bi bi-paperclip" aria-hidden="true"></i> <?= esc($m['attachment_name']) ?> (<?= (int) $m['attachment_size'] < 1024 ? (int) $m['attachment_size'] . ' bytes' : number_format(((int) $m['attachment_size']) / 1024, 0) . ' KB' ?>)</a>
                    <?php endif; ?>
                </li>
            <?php endforeach; ?>
        </ol>

        <?php if (! $isStore): ?>
            <?php if ($closed): ?>
                <p class="text-muted">This complaint is closed. If you need more help, please <a href="<?= site_url('user/complaints/new') ?>">submit a new complaint</a>.</p>
            <?php else: ?>
                <form method="post" action="<?= site_url('user/complaints/' . $c['reference'] . '/reply') ?>" enctype="multipart/form-data" class="app-card" data-submit-once>
                    <?= csrf_field() ?>
                    <label class="form-label" for="message">Add a message</label>
                    <textarea class="form-control" id="message" name="message" rows="4" maxlength="5000" required><?= esc(old('message')) ?></textarea>
                    <label class="form-label mt-3" for="attachment">Attachment <span class="text-muted">(optional: photo or PDF, up to 5 MB)</span></label>
                    <input class="form-control" id="attachment" type="file" name="attachment" accept="image/jpeg,image/png,image/webp,application/pdf">
                    <?php if ($c['status'] === Complaints::RESOLVED): ?><p class="small text-muted mt-2 mb-0">Replying reopens this complaint.</p><?php endif; ?>
                    <button class="btn btn-primary mt-3" type="submit" data-busy-label="Sending…">Send</button>
                </form>
            <?php endif; ?>
        <?php endif; ?>
    </div>

    <div class="col-lg-4">
        <?php if ($isStore): ?>
            <form method="post" action="<?= site_url('complaints/' . $c['reference'] . '/respond') ?>" class="app-card" data-submit-once>
                <?= csrf_field() ?>
                <h2 class="h6 text-uppercase mb-3">Respond</h2>
                <label class="form-label" for="message">Response to the customer</label>
                <textarea class="form-control" id="message" name="message" rows="5" maxlength="5000"><?= esc(old('message')) ?></textarea>
                <label class="form-label mt-3" for="status">Status</label>
                <select class="form-select" id="status" name="status">
                    <?php foreach (Complaints::STATUSES as $status): ?>
                        <option value="<?= esc($status) ?>" <?= old('status', $c['status']) === $status ? 'selected' : '' ?>><?= esc($status) ?></option>
                    <?php endforeach; ?>
                </select>
                <label class="form-label mt-3" for="resolution">Resolution</label>
                <textarea class="form-control" id="resolution" name="resolution" rows="3" maxlength="2000" placeholder="What was done to resolve the complaint (required to mark it Resolved or Closed)"><?= esc(old('resolution', $c['resolution'] ?? '')) ?></textarea>
                <p class="small text-muted mt-2 mb-0">The customer sees your response, status and resolution. Everything is kept in the history.</p>
                <button class="btn btn-primary w-100 mt-3" type="submit" data-busy-label="Saving…">Save response</button>
            </form>
        <?php else: ?>
            <div class="app-card small">
                <h2 class="h6 text-uppercase">What happens next</h2>
                <p>We review your complaint and reply here. You can add information at any time while it is open.</p>
                <p class="mb-0">If you are not satisfied with our response, you can contact the Consumer Affairs Authority of Sri Lanka (<a href="https://www.caa.gov.lk/" target="_blank" rel="noopener">caa.gov.lk</a>).</p>
            </div>
        <?php endif; ?>
    </div>
</div>
<?= $this->endSection() ?>
