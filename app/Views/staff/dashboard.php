<?= $this->extend('layouts/main') ?>
<?= $this->section('content') ?>
<div class="page-heading">
    <div>
        <div class="page-kicker">STAFF OPERATIONS</div>
        <h1>INVENTORY OPERATIONS.</h1>
        <p>Manage hardware records, assignments, and returns from one focused workspace.</p>
    </div>
    <div class="page-heading__actions">
        <a class="btn btn-primary" href="<?= site_url('assets/create') ?>">
            <i class="bi bi-plus-lg" aria-hidden="true"></i>
            <span>ADD HARDWARE</span>
        </a>
    </div>
</div>

<?= view('components/payment-alert', [], ['saveData' => false]) ?>
<div class="stat-grid mb-5">
    <div class="stat-card">
        <div class="stat-card-label">TOTAL HARDWARE</div>
        <div class="stat-card-value"><?= number_format($total) ?></div>
        <div class="stat-card-meta">REGISTERED ASSETS</div>
    </div>
    <div class="stat-card">
        <div class="stat-card-label">AVAILABLE</div>
        <div class="stat-card-value"><?= number_format($available) ?></div>
        <div class="stat-card-meta">READY TO ASSIGN</div>
    </div>
    <div class="stat-card">
        <div class="stat-card-label">ASSIGNED</div>
        <div class="stat-card-value"><?= number_format($assigned) ?></div>
        <div class="stat-card-meta">CURRENTLY IN USE</div>
    </div>
    <div class="stat-card">
        <div class="stat-card-label">MAINTENANCE</div>
        <div class="stat-card-value"><?= number_format($maintenance) ?></div>
        <div class="stat-card-meta">UNDER SERVICE</div>
    </div>
</div>

<div class="panel-split panel-split--3 mb-5">
    <a class="staff-action-card" href="<?= site_url('assets') ?>">
        <div class="page-kicker">01 · INVENTORY</div>
        <h2 class="h5 fw-bold text-uppercase mt-3 mb-2">Manage hardware</h2>
        <p class="text-muted small mb-0">Search, inspect, create, and update hardware inventory records.</p>
        <span class="staff-action-card__footer">OPEN HARDWARE <i class="bi bi-arrow-right" aria-hidden="true"></i></span>
    </a>
    <a class="staff-action-card" href="<?= site_url('assignments') ?>">
        <div class="page-kicker">02 · ALLOCATION</div>
        <h2 class="h5 fw-bold text-uppercase mt-3 mb-2">Assignments &amp; returns</h2>
        <p class="text-muted small mb-0">Assign available hardware to users and record hardware returns.</p>
        <span class="staff-action-card__footer">OPEN ASSIGNMENTS <i class="bi bi-arrow-right" aria-hidden="true"></i></span>
    </a>
    <a class="staff-action-card" href="<?= site_url('categories') ?>">
        <div class="page-kicker">03 · STRUCTURE</div>
        <h2 class="h5 fw-bold text-uppercase mt-3 mb-2">View categories</h2>
        <p class="text-muted small mb-0">Review the hardware category taxonomy and asset counts.</p>
        <span class="staff-action-card__footer">OPEN CATEGORIES <i class="bi bi-arrow-right" aria-hidden="true"></i></span>
    </a>
</div>

<div class="panel-split mb-5">
    <div class="panel-split__cell">
        <h2 class="h5 fw-bold text-uppercase mb-1">Allocation activity</h2>
        <p class="text-muted small mb-4">Assignments and returns over the last 30 days</p>
        <div class="chart-frame">
            <canvas id="staffAllocationChart" role="img" aria-label="Assignments and returns: <?= (int) $activeAssignments ?> currently assigned, <?= (int) $overdueAssignments ?> overdue, <?= (int) $assignedThisMonth ?> assigned and <?= (int) $returnedThisMonth ?> returned in the last 30 days"></canvas>
        </div>
        <a class="editorial-link d-inline-block mt-4" href="<?= site_url('assignments') ?>#assignment-history">VIEW HISTORY</a>
    </div>
    <div class="panel-split__cell">
        <h2 class="h5 fw-bold text-uppercase mb-1">Hardware by category</h2>
        <p class="text-muted small mb-4">Assets across categories</p>
        <div class="chart-frame">
            <?php if (empty($categoryRows)): ?>
                <div class="chart-empty">No category distribution data recorded yet.</div>
            <?php else: ?>
                <canvas id="staffCategoryChart" aria-label="Hardware by category chart"></canvas>
            <?php endif; ?>
        </div>
    </div>
</div>

<div class="app-card mb-5">
    <div class="d-flex flex-wrap justify-content-between align-items-center gap-3 mb-4">
        <div>
            <h2 class="h5 fw-bold text-uppercase mb-1">Recently added hardware</h2>
            <p class="text-muted small mb-0">Newest hardware records</p>
        </div>
        <a class="editorial-link" href="<?= site_url('assets') ?>">VIEW ALL</a>
    </div>
    <?php if (empty($recentAssets)): ?>
        <div class="empty-state empty-state--compact">
            <p class="text-muted mb-0">No hardware records found.</p>
        </div>
    <?php else: ?>
        <div class="table-shell">
            <table class="table align-middle">
                <thead>
                    <tr>
                        <th>Asset tag</th>
                        <th>Hardware</th>
                        <th>Category</th>
                        <th>Status</th>
                        <th class="text-end">Action</th>
                    </tr>
                </thead>
                <tbody>
                <?php foreach ($recentAssets as $asset): ?>
                    <tr>
                        <td class="fw-semibold text-nowrap"><?= esc($asset['asset_tag']) ?></td>
                        <td>
                            <div class="d-flex align-items-center gap-3">
                                <?= view('components/asset-thumb', ['asset' => $asset], ['saveData' => false]) ?>
                                <div>
                                    <div class="fw-semibold"><?= esc($asset['name']) ?></div>
                                    <div class="small text-muted"><?= esc(trim(($asset['brand'] ?? '') . ' ' . ($asset['model'] ?? ''))) ?></div>
                                </div>
                            </div>
                        </td>
                        <td><?= esc($asset['category_name'] ?? '—') ?></td>
                        <td>
                            <span class="status-pill">
                                <span class="status-dot <?= esc(match ($asset['status']) {
                                    'Available' => 'available',
                                    'Assigned', 'Reserved' => 'assigned',
                                    'Under Repair', 'Under Maintenance' => 'warning',
                                    'Damaged', 'Retired' => 'danger',
                                    default => '',
                                }) ?>"></span>
                                <span><?= esc($asset['status']) ?></span>
                            </span>
                        </td>
                        <td class="text-end text-nowrap">
                            <a class="btn btn-light btn-sm" href="<?= site_url('assets/' . $asset['id']) ?>">Details</a>
                        </td>
                    </tr>
                <?php endforeach; ?>
                </tbody>
            </table>
        </div>
    <?php endif; ?>
</div>

<div class="app-card">
    <div class="d-flex flex-wrap justify-content-between align-items-center gap-3 mb-4">
        <div>
            <h2 class="h5 fw-bold text-uppercase mb-1">Recent inventory activities</h2>
            <p class="text-muted small mb-0">Latest hardware, category, and assignment actions</p>
        </div>
        <a class="editorial-link" href="<?= site_url('assets') ?>">VIEW HARDWARE</a>
    </div>
    <?php if (empty($recent)): ?>
        <div class="empty-state empty-state--compact">
            <p class="text-muted mb-0">No recent inventory activity recorded.</p>
        </div>
    <?php else: ?>
        <div class="table-shell">
            <table class="table align-middle">
                <thead>
                    <tr>
                        <th>Date</th>
                        <th>User</th>
                        <th>Action</th>
                        <th>Module</th>
                        <th>Description</th>
                    </tr>
                </thead>
                <tbody>
                <?php foreach ($recent as $log): ?>
                    <tr>
                        <td class="small text-muted text-nowrap"><?= esc($log['created_at']) ?></td>
                        <td class="text-nowrap"><?= esc($log['user_name'] ?: 'System') ?></td>
                        <td><span class="badge text-bg-light"><?= esc($log['action']) ?></span></td>
                        <td class="text-nowrap"><?= esc($log['entity_type']) ?></td>
                        <td><?= esc($log['description']) ?></td>
                    </tr>
                <?php endforeach; ?>
                </tbody>
            </table>
        </div>
    <?php endif; ?>
</div>

<script src="https://cdn.jsdelivr.net/npm/chart.js@4.4.7/dist/chart.umd.min.js"></script>
<script>
(function () {
    const categoryRows = <?= json_encode($categoryRows, JSON_HEX_TAG | JSON_HEX_APOS | JSON_HEX_QUOT | JSON_HEX_AMP) ?>;
    if (typeof Chart === 'undefined') {
        return;
    }

    // Assignments & returns: one bar per measure, coloured like the matching status.
    const allocation = [
        { label: 'Currently assigned', value: <?= (int) $activeAssignments ?>, color: '#3B82F6' },
        { label: 'Overdue for return', value: <?= (int) $overdueAssignments ?>, color: '#EF4444' },
        { label: 'Assigned (30 days)', value: <?= (int) $assignedThisMonth ?>, color: '#6366F1' },
        { label: 'Returned (30 days)', value: <?= (int) $returnedThisMonth ?>, color: '#10B981' }
    ];
    const allocationCanvas = document.getElementById('staffAllocationChart');
    if (allocationCanvas) {
        new Chart(allocationCanvas, {
            type: 'bar',
            data: {
                labels: allocation.map(function (x) { return x.label; }),
                datasets: [{
                    data: allocation.map(function (x) { return x.value; }),
                    backgroundColor: allocation.map(function (x) { return x.color; }),
                    borderRadius: { topRight: 6, bottomRight: 6 },
                    borderSkipped: 'start',
                    maxBarThickness: 28
                }]
            },
            options: {
                indexAxis: 'y',
                responsive: true,
                maintainAspectRatio: false,
                layout: { padding: { right: 28 } },
                scales: {
                    x: {
                        beginAtZero: true,
                        suggestedMax: 4,
                        grid: { color: '#E5E7EB' },
                        border: { display: false },
                        ticks: { precision: 0, color: '#6B7280', font: { size: 12 } }
                    },
                    y: {
                        grid: { display: false },
                        border: { color: '#E5E7EB' },
                        ticks: { color: '#111827', font: { size: 12 } }
                    }
                },
                plugins: {
                    legend: { display: false },
                    tooltip: {
                        backgroundColor: '#111827',
                        padding: 12,
                        cornerRadius: 8,
                        displayColors: false,
                        callbacks: {
                            label: function (ctx) { return ctx.parsed.x + (ctx.parsed.x === 1 ? ' assignment' : ' assignments'); }
                        }
                    }
                }
            },
            // Print each count at the end of its bar so the numbers read without hovering.
            plugins: [{
                id: 'barValues',
                afterDatasetsDraw: function (chart) {
                    const ctx = chart.ctx;
                    ctx.save();
                    ctx.font = '600 12px sans-serif';
                    ctx.fillStyle = '#111827';
                    ctx.textBaseline = 'middle';
                    chart.getDatasetMeta(0).data.forEach(function (bar, i) {
                        ctx.fillText(String(allocation[i].value), bar.x + 6, bar.y);
                    });
                    ctx.restore();
                }
            }]
        });
    }

    const canvas = document.getElementById('staffCategoryChart');
    if (!canvas) {
        return;
    }

    // Same look as the admin overview: horizontal bars, one row per category.
    canvas.parentElement.style.height = Math.max(260, categoryRows.length * 24 + 40) + 'px';
    new Chart(canvas, {
        type: 'bar',
        data: {
            labels: categoryRows.map(function (x) { return x.name; }),
            datasets: [{
                data: categoryRows.map(function (x) { return Number(x.total); }),
                backgroundColor: '#3B82F6',
                hoverBackgroundColor: '#2563EB',
                borderRadius: { topRight: 6, bottomRight: 6 },
                borderSkipped: 'start',
                maxBarThickness: 16,
                categoryPercentage: 0.8
            }]
        },
        options: {
            indexAxis: 'y',
            responsive: true,
            maintainAspectRatio: false,
            scales: {
                x: {
                    beginAtZero: true,
                    suggestedMax: 4,
                    grid: { color: '#E5E7EB' },
                    border: { display: false },
                    ticks: { precision: 0, color: '#6B7280', font: { size: 12 } }
                },
                y: {
                    grid: { display: false },
                    border: { color: '#E5E7EB' },
                    ticks: { color: '#111827', font: { size: 12 }, autoSkip: false }
                }
            },
            plugins: {
                legend: { display: false },
                tooltip: {
                    backgroundColor: '#111827',
                    padding: 12,
                    cornerRadius: 8,
                    displayColors: false,
                    callbacks: {
                        label: function (ctx) { return ctx.parsed.x + (ctx.parsed.x === 1 ? ' item' : ' items'); }
                    }
                }
            }
        }
    });
})();
</script>
<?= $this->endSection() ?>
