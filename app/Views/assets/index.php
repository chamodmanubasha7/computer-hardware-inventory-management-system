<?= $this->extend('layouts/main') ?>
<?= $this->section('content') ?>
<?php
use App\Models\ProductModel;

$statusDotClass = static function (?string $status): string {
    return match ($status) {
        'Available' => 'available',
        'Assigned', 'Reserved' => 'assigned',
        'Under Repair', 'Under Maintenance' => 'warning',
        'Damaged', 'Retired' => 'danger',
        default => '',
    };
};
$badgeClass = static fn (string $status): string => match ($status) {
    ProductModel::STOCK_IN => 'stock-badge--in',
    ProductModel::STOCK_LOW => 'stock-badge--low',
    default => 'stock-badge--out',
};
$hasFilters = $filters['q'] !== '' || $filters['category'] !== '' || $filters['status'] !== ''
    || $filters['unit_status'] !== '' || $filters['assigned_user'] !== '' || $filters['sort'] !== 'name';
$unitFiltersSet = $filters['unit_status'] !== '' || $filters['assigned_user'] !== '';
?>
<div class="page-heading">
    <div>
        <div class="page-kicker">INVENTORY</div>
        <h1>HARDWARE INVENTORY.</h1>
        <p>Every hardware product with its stock, counted from the individually tracked units.</p>
    </div>
    <div class="page-heading__actions">
        <a class="btn btn-light" href="<?= site_url('stock/history') ?>">
            <i class="bi bi-clock-history" aria-hidden="true"></i>
            <span>Stock history</span>
        </a>
        <a class="btn btn-primary" href="<?= site_url('assets/create') ?>">
            <i class="bi bi-plus-lg" aria-hidden="true"></i>
            <span>ADD HARDWARE</span>
        </a>
    </div>
</div>

<div class="stat-grid mb-4">
    <div class="stat-card">
        <div class="stat-card-label">PRODUCTS</div>
        <div class="stat-card-value"><?= number_format($summary['products']) ?></div>
        <div class="stat-card-meta"><?= number_format($summary['units']) ?> UNITS ON HAND</div>
    </div>
    <a class="stat-card" href="<?= site_url('assets') ?>?stock=available">
        <div class="stat-card-label">AVAILABLE</div>
        <div class="stat-card-value"><?= number_format($summary['available']) ?></div>
        <div class="stat-card-meta">READY TO ASSIGN OR SELL</div>
    </a>
    <a class="stat-card" href="<?= site_url('assets') ?>?status=Assigned">
        <div class="stat-card-label">ASSIGNED</div>
        <div class="stat-card-value"><?= number_format($summary['assigned']) ?></div>
        <div class="stat-card-meta">UNITS WITH USERS</div>
    </a>
    <a class="stat-card" href="<?= site_url('assets') ?>?stock=<?= urlencode(ProductModel::STOCK_LOW) ?>">
        <div class="stat-card-label">LOW STOCK</div>
        <div class="stat-card-value text-warning-emphasis"><?= number_format($summary['low']) ?></div>
        <div class="stat-card-meta">PRODUCTS</div>
    </a>
    <a class="stat-card" href="<?= site_url('assets') ?>?stock=<?= urlencode(ProductModel::STOCK_OUT) ?>">
        <div class="stat-card-label">OUT OF STOCK</div>
        <div class="stat-card-value text-danger"><?= number_format($summary['out']) ?></div>
        <div class="stat-card-meta">PRODUCTS</div>
    </a>
</div>

<div class="filter-panel">
    <form method="get" action="<?= site_url('assets') ?>" class="row g-3 align-items-end">
        <div class="col-lg-4">
            <label class="form-label" for="q">Search hardware</label>
            <div class="input-group">
                <span class="input-group-text"><i class="bi bi-search" aria-hidden="true"></i></span>
                <input class="form-control" id="q" type="search" name="q" value="<?= esc($filters['q']) ?>" placeholder="Name, brand, model, asset tag or serial">
            </div>
        </div>
        <div class="col-sm-6 col-lg-2">
            <label class="form-label" for="category">Category</label>
            <select class="form-select" id="category" name="category">
                <option value="">All categories</option>
                <?php foreach ($categories as $category): ?>
                    <option value="<?= (int) $category['id'] ?>" <?= $filters['category'] === (string) $category['id'] ? 'selected' : '' ?>><?= esc($category['name']) ?></option>
                <?php endforeach; ?>
            </select>
        </div>
        <div class="col-sm-6 col-lg-2">
            <label class="form-label" for="stock">Stock status</label>
            <select class="form-select" id="stock" name="stock">
                <option value="">All products</option>
                <option value="available" <?= $filters['status'] === 'available' ? 'selected' : '' ?>>Has available units</option>
                <?php foreach ([ProductModel::STOCK_IN, ProductModel::STOCK_LOW, ProductModel::STOCK_OUT] as $stockStatus): ?>
                    <option value="<?= esc($stockStatus) ?>" <?= $filters['status'] === $stockStatus ? 'selected' : '' ?>><?= esc($stockStatus) ?></option>
                <?php endforeach; ?>
            </select>
        </div>
        <div class="col-sm-6 col-lg-2">
            <label class="form-label" for="sort">Sort by</label>
            <select class="form-select" id="sort" name="sort">
                <?php foreach (['name' => 'Name A–Z', 'available_desc' => 'Most available', 'available_asc' => 'Least available', 'total_desc' => 'Most total stock', 'newest' => 'Recently added'] as $value => $label): ?>
                    <option value="<?= esc($value) ?>" <?= $filters['sort'] === $value ? 'selected' : '' ?>><?= esc($label) ?></option>
                <?php endforeach; ?>
            </select>
        </div>
        <div class="col-sm-6 col-lg-2 d-flex gap-2">
            <button class="btn btn-primary flex-grow-1" type="submit">Apply</button>
            <?php if ($hasFilters): ?>
                <a class="btn btn-light" href="<?= site_url('assets') ?>">Clear</a>
            <?php endif; ?>
        </div>
        <div class="col-12">
            <details class="inventory-more-filters" <?= $unitFiltersSet ? 'open' : '' ?>>
                <summary>Unit filters</summary>
                <div class="row g-3 mt-1">
                    <div class="col-sm-6 col-lg-3">
                        <label class="form-label" for="status">Unit status</label>
                        <select class="form-select" id="status" name="status">
                            <option value="">Any status</option>
                            <?php foreach (\App\Models\AssetModel::STATUSES as $option): ?>
                                <option value="<?= esc($option) ?>" <?= $filters['unit_status'] === $option ? 'selected' : '' ?>><?= esc($option) ?></option>
                            <?php endforeach; ?>
                        </select>
                    </div>
                    <div class="col-sm-6 col-lg-3">
                        <label class="form-label" for="assigned_user">Assigned to</label>
                        <select class="form-select" id="assigned_user" name="assigned_user">
                            <option value="">Anyone</option>
                            <?php foreach ($assignedUsers as $assignedUser): ?>
                                <option value="<?= (int) $assignedUser['id'] ?>" <?= $filters['assigned_user'] === (string) $assignedUser['id'] ? 'selected' : '' ?>><?= esc($assignedUser['name']) ?></option>
                            <?php endforeach; ?>
                        </select>
                    </div>
                </div>
            </details>
        </div>
    </form>
</div>

<div class="page-kicker mb-3"><?= number_format($total) ?> PRODUCT<?= $total === 1 ? '' : 'S' ?></div>

<?php if ($rows === []): ?>
    <div class="empty-state">
        <i class="bi bi-search" aria-hidden="true"></i>
        <h2 class="h5 fw-bold text-uppercase mb-2">No hardware found</h2>
        <p class="text-muted mb-3"><?= $hasFilters ? 'Try another search or clear your filters.' : 'Add your first hardware item to get started.' ?></p>
        <?php if ($hasFilters): ?>
            <a class="btn btn-primary" href="<?= site_url('assets') ?>">Clear filters</a>
        <?php endif; ?>
    </div>
<?php else: ?>
    <div class="table-shell">
        <table class="table align-middle inventory-table">
            <thead>
                <tr>
                    <th>Hardware</th>
                    <th class="d-none d-md-table-cell">Brand</th>
                    <th class="d-none d-md-table-cell">Model</th>
                    <th class="d-none d-lg-table-cell">Category</th>
                    <th class="text-end" title="Units on hand: every unit except sold and retired ones">Total</th>
                    <th class="text-end">Available</th>
                    <th class="text-end">Assigned</th>
                    <th>Stock status</th>
                    <th class="text-end">Actions</th>
                </tr>
            </thead>
            <?php foreach ($rows as $row): ?>
                <?php
                $units = $unitsByProduct[$row['id']] ?? [];
                $label = trim($row['name'] . ' ' . trim(($row['brand'] ?? '') . ' ' . ($row['model'] ?? '')));
                $panelId = 'units-' . (int) $row['id'];
                $open = $unitFilterActive;
                ?>
                <tbody class="inventory-group">
                    <tr>
                        <td>
                            <div class="d-flex align-items-center gap-3">
                                <?= view('components/asset-thumb', ['asset' => ['image' => $row['image'] ?? null, 'name' => $row['name']]], ['saveData' => false]) ?>
                                <div>
                                    <div class="fw-semibold"><?= esc($row['name']) ?></div>
                                    <div class="small text-muted d-md-none"><?= esc(trim(($row['brand'] ?? '') . ' ' . ($row['model'] ?? '')) ?: '—') ?></div>
                                </div>
                            </div>
                        </td>
                        <td class="d-none d-md-table-cell"><?= esc(($row['brand'] ?? '') ?: '—') ?></td>
                        <td class="d-none d-md-table-cell"><?= esc(($row['model'] ?? '') ?: '—') ?></td>
                        <td class="d-none d-lg-table-cell"><?= esc($row['category_name'] ?? '—') ?></td>
                        <td class="text-end tabular" data-stock-total><?= (int) $row['on_hand'] ?></td>
                        <td class="text-end tabular fw-bold" data-stock-available-count><?= (int) $row['available'] ?></td>
                        <td class="text-end tabular" data-stock-assigned><?= (int) $row['assigned'] ?></td>
                        <td>
                            <span class="stock-badge <?= esc($badgeClass($row['stock_status'])) ?>"><?= esc($row['stock_status']) ?></span>
                            <?php if ((int) $row['reserved'] > 0 || (int) $row['unavailable'] > 0): ?>
                                <div class="small text-muted mt-1 text-nowrap">
                                    <?= implode(' · ', array_filter([
                                        (int) $row['reserved'] > 0 ? (int) $row['reserved'] . ' reserved' : '',
                                        (int) $row['unavailable'] > 0 ? (int) $row['unavailable'] . ' in service' : '',
                                    ])) ?>
                                </div>
                            <?php endif; ?>
                        </td>
                        <td class="text-end">
                            <div class="table-actions inventory-actions"
                                 data-stock-product="<?= (int) $row['id'] ?>"
                                 data-stock-name="<?= esc($label, 'attr') ?>"
                                 data-stock-available="<?= (int) $row['available'] ?>"
                                 data-stock-threshold="<?= esc((string) ($row['low_stock_threshold'] ?? ''), 'attr') ?>">
                                <button class="stock-action units-toggle" type="button" data-bs-toggle="collapse" data-bs-target="#<?= $panelId ?>" aria-expanded="<?= $open ? 'true' : 'false' ?>" aria-controls="<?= $panelId ?>" title="Show units" aria-label="Show the units of <?= esc($label, 'attr') ?>">
                                    <i class="bi bi-list-ul" aria-hidden="true"></i><span class="units-toggle__count"><?= count($units) ?></span>
                                </button>
                                <div class="dropdown">
                                    <button class="btn btn-light btn-sm inventory-actions__toggle" type="button" data-bs-toggle="dropdown" data-bs-popper-config='{"strategy":"fixed"}' aria-expanded="false" aria-label="Actions for <?= esc($label, 'attr') ?>">
                                        <span>Actions</span><i class="bi bi-chevron-down" aria-hidden="true"></i>
                                    </button>
                                    <ul class="dropdown-menu dropdown-menu-end inventory-menu">
                                        <li><a class="dropdown-item" href="<?= site_url('assets/' . (int) $row['template_id']) ?>"><i class="bi bi-eye" aria-hidden="true"></i>View details</a></li>
                                        <li><a class="dropdown-item" href="<?= site_url('assets/product/' . (int) $row['id'] . '/edit') ?>"><i class="bi bi-pencil-square" aria-hidden="true"></i>Edit product</a></li>
                                        <li><hr class="dropdown-divider"></li>
                                        <li><button class="dropdown-item" type="button" data-stock-open="add"><i class="bi bi-plus-circle" aria-hidden="true"></i>Add stock</button></li>
                                        <li><button class="dropdown-item" type="button" data-stock-open="remove" <?= (int) $row['available'] === 0 ? 'disabled' : '' ?>><i class="bi bi-dash-circle" aria-hidden="true"></i>Remove stock</button></li>
                                        <li><button class="dropdown-item" type="button" data-stock-open="adjust"><i class="bi bi-sliders" aria-hidden="true"></i>Update stock</button></li>
                                        <?php if ($isAdmin): ?>
                                            <li><button class="dropdown-item" type="button" data-stock-open="threshold"><i class="bi bi-bell" aria-hidden="true"></i>Low-stock alert</button></li>
                                        <?php endif; ?>
                                        <li><a class="dropdown-item" href="<?= site_url('stock/history') ?>?product=<?= (int) $row['id'] ?>"><i class="bi bi-clock-history" aria-hidden="true"></i>Stock history</a></li>
                                        <li><hr class="dropdown-divider"></li>
                                        <li>
                                            <form method="post" action="<?= site_url('assets/product/' . (int) $row['id'] . '/delete') ?>"
                                                  data-confirm-title="Delete hardware?"
                                                  data-confirm-message="Delete <?= esc($label, 'attr') ?> and all <?= (int) $row['registered'] ?> of its unit<?= (int) $row['registered'] === 1 ? '' : 's' ?>? Their records and photos are permanently removed; stock history is kept. Units that are assigned, reserved, ordered or have assignment history block the delete."
                                                  data-confirm-button="Delete"
                                                  data-confirm-variant="danger">
                                                <?= csrf_field() ?>
                                                <button class="dropdown-item text-danger" type="submit"><i class="bi bi-trash3" aria-hidden="true"></i>Delete hardware</button>
                                            </form>
                                        </li>
                                    </ul>
                                </div>
                            </div>
                        </td>
                    </tr>
                    <tr class="inventory-units-row">
                        <td colspan="9" class="p-0 border-0">
                            <div class="collapse <?= $open ? 'show' : '' ?>" id="<?= $panelId ?>">
                                <div class="inventory-units">
                                    <?php if ($units === []): ?>
                                        <p class="small text-muted mb-0">No units<?= $unitFilterActive ? ' match these filters' : '' ?>.</p>
                                    <?php else: ?>
                                        <table class="table table-sm align-middle mb-0">
                                            <thead>
                                                <tr>
                                                    <th>Asset tag</th>
                                                    <th class="d-none d-sm-table-cell">Serial number</th>
                                                    <th>Status</th>
                                                    <th class="d-none d-md-table-cell">Condition</th>
                                                    <th class="d-none d-md-table-cell">Location</th>
                                                    <th class="text-end">Unit actions</th>
                                                </tr>
                                            </thead>
                                            <tbody>
                                            <?php foreach ($units as $asset): ?>
                                                <tr>
                                                    <td class="fw-semibold text-nowrap"><?= esc($asset['asset_tag']) ?></td>
                                                    <td class="small text-nowrap d-none d-sm-table-cell"><?= esc($asset['serial_number'] ?: '—') ?></td>
                                                    <td>
                                                        <span class="status-pill">
                                                            <span class="status-dot <?= esc($statusDotClass($asset['status'])) ?>"></span>
                                                            <span><?= esc($asset['status']) ?></span>
                                                        </span>
                                                    </td>
                                                    <td class="d-none d-md-table-cell small"><?= esc($asset['condition'] ?? '—') ?></td>
                                                    <td class="d-none d-md-table-cell small"><?= esc(($asset['location'] ?? '') ?: '—') ?></td>
                                                    <td class="text-end">
                                                        <div class="table-actions">
                                                            <a class="btn btn-light btn-sm" href="<?= site_url('assets/' . $asset['id']) ?>">View</a>
                                                            <a class="btn btn-light btn-sm" href="<?= site_url('assets/' . $asset['id'] . '/edit') ?>">Edit</a>
                                                            <?= view('components/asset-delete-form', ['asset' => $asset], ['saveData' => false]) ?>
                                                        </div>
                                                    </td>
                                                </tr>
                                            <?php endforeach; ?>
                                            </tbody>
                                        </table>
                                    <?php endif; ?>
                                </div>
                            </div>
                        </td>
                    </tr>
                </tbody>
            <?php endforeach; ?>
        </table>
    </div>

    <?php if ($pagerLinks !== ''): ?>
        <div class="pager-wrap"><?= $pagerLinks ?></div>
    <?php endif; ?>
<?php endif; ?>

<?= view('components/stock-modal', [], ['saveData' => false]) ?>
<?= $this->endSection() ?>
