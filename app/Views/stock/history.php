<?= $this->extend('layouts/main') ?>
<?= $this->section('content') ?>
<?php
$types = \App\Libraries\StockLedger::TYPES;
$query = http_build_query(array_filter($filters, static fn ($v) => $v !== ''));
$changeClass = static fn (int $delta, string $type): string => $type === 'adjusted' ? 'stock-change--adjust' : ($delta > 0 ? 'stock-change--up' : ($delta < 0 ? 'stock-change--down' : 'stock-change--none'));
?>
<div class="page-heading">
    <div>
        <a class="back-link mb-3" href="<?= site_url('assets') ?>"><i class="bi bi-arrow-left" aria-hidden="true"></i><span>HARDWARE INVENTORY</span></a>
        <div class="page-kicker mt-2">INVENTORY</div>
        <h1>STOCK HISTORY.</h1>
        <p><?= $product ? 'Every stock change for ' . esc(trim($product['name'] . ' ' . ($product['brand'] ?? '') . ' ' . ($product['model'] ?? ''))) . '.' : 'Every change to available stock, from any source.' ?></p>
    </div>
</div>

<div class="filter-panel">
    <form method="get" action="<?= site_url('stock/history') ?>" class="row g-3 align-items-end">
        <?php if ($filters['product'] !== ''): ?><input type="hidden" name="product" value="<?= esc($filters['product']) ?>"><?php endif; ?>
        <div class="col-lg-4">
            <label class="form-label" for="history_q">Search</label>
            <input class="form-control" id="history_q" type="search" name="q" value="<?= esc($filters['q']) ?>" placeholder="Product, reason or reference">
        </div>
        <div class="col-sm-6 col-lg-3">
            <label class="form-label" for="history_type">Operation</label>
            <select class="form-select" id="history_type" name="type">
                <option value="">All operations</option>
                <?php foreach ($types as $value => $label): ?>
                    <option value="<?= esc($value) ?>" <?= $filters['type'] === $value ? 'selected' : '' ?>><?= esc($label) ?></option>
                <?php endforeach; ?>
            </select>
        </div>
        <div class="col-sm-6 col-lg-2">
            <label class="form-label" for="history_from">From</label>
            <input class="form-control" id="history_from" type="date" name="from" value="<?= esc($filters['from']) ?>">
        </div>
        <div class="col-sm-6 col-lg-2">
            <label class="form-label" for="history_to">To</label>
            <input class="form-control" id="history_to" type="date" name="to" value="<?= esc($filters['to']) ?>">
        </div>
        <div class="col-sm-6 col-lg-1">
            <button class="btn btn-primary w-100" type="submit">Filter</button>
        </div>
    </form>
    <?php if ($query !== ''): ?><a class="small d-inline-block mt-3" href="<?= site_url('stock/history') ?>">Clear filters</a><?php endif; ?>
</div>

<?php if ($movements === []): ?>
    <div class="empty-state">
        <i class="bi bi-clock-history" aria-hidden="true"></i>
        <h2 class="h5 fw-bold text-uppercase mb-2">No stock changes found</h2>
        <p class="text-muted mb-0"><?= $query !== '' ? 'Nothing matches these filters.' : 'Stock changes will appear here.' ?></p>
    </div>
<?php else: ?>
    <div class="table-shell">
        <table class="table align-middle">
            <thead>
                <tr>
                    <th>Date</th>
                    <th>Product</th>
                    <th>Operation</th>
                    <th class="text-end">Previous</th>
                    <th class="text-end">Change</th>
                    <th class="text-end">New</th>
                    <th>Reason</th>
                    <th>By</th>
                </tr>
            </thead>
            <tbody>
            <?php foreach ($movements as $m): ?>
                <?php $delta = (int) $m['quantity_changed']; ?>
                <tr>
                    <td class="small text-muted text-nowrap"><?= esc(date('j M Y, g:i A', strtotime($m['created_at']))) ?></td>
                    <td>
                        <a class="fw-semibold text-reset" href="<?= site_url('stock/history') ?>?product=<?= (int) $m['product_id'] ?>"><?= esc($m['product_name']) ?></a>
                        <div class="small text-muted"><?= esc(trim(($m['brand'] ?? '') . ' ' . ($m['model'] ?? '')) ?: '') ?><?= $m['asset_tag'] ? ' · ' . esc($m['asset_tag']) : '' ?></div>
                    </td>
                    <td class="text-nowrap"><span class="stock-op"><?= esc($types[$m['movement_type']] ?? $m['movement_type']) ?></span></td>
                    <td class="text-end tabular"><?= (int) $m['previous_quantity'] ?></td>
                    <td class="text-end tabular"><span class="stock-change <?= esc($changeClass($delta, $m['movement_type'])) ?>"><?= $delta > 0 ? '+' . $delta : $delta ?></span></td>
                    <td class="text-end tabular fw-bold"><?= (int) $m['new_quantity'] ?></td>
                    <td class="small">
                        <?= esc($m['reason']) ?>
                        <?php if (! empty($m['reference'])): ?><div class="text-muted">Ref: <?= esc($m['reference']) ?></div><?php endif; ?>
                    </td>
                    <td class="small text-nowrap"><?= esc($m['user_name'] ? $m['user_name'] . ' (' . ucfirst((string) $m['user_role']) . ')' : 'System') ?></td>
                </tr>
            <?php endforeach; ?>
            </tbody>
        </table>
    </div>
    <?php if ($pager->getPageCount() > 1): ?>
        <div class="pager-wrap"><?= $pager->links() ?></div>
    <?php endif; ?>
<?php endif; ?>
<?= $this->endSection() ?>
