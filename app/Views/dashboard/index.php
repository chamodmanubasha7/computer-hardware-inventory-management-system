<?= $this->extend('layouts/main') ?>
<?= $this->section('content') ?>
<?php
$statusDotClass = static function (?string $status): string {
    return match ($status) {
        'Available' => 'available',
        'Assigned', 'Reserved' => 'assigned',
        'Under Repair', 'Under Maintenance' => 'warning',
        'Damaged', 'Retired' => 'danger',
        default => '',
    };
};
?>
<div class="page-heading">
    <div>
        <div class="page-kicker">ADMINISTRATOR OVERVIEW</div>
        <h1>INVENTORY OVERVIEW.</h1>
        <p>Live hardware metrics, allocation distribution, and system activity at a glance.</p>
    </div>
    <?php if (in_array(session()->get('role'), ['admin', 'staff'], true)): ?>
        <div class="page-heading__actions">
            <a class="btn btn-primary" href="<?= site_url('assets/create') ?>">
                <i class="bi bi-plus-lg" aria-hidden="true"></i>
                <span>ADD HARDWARE</span>
            </a>
        </div>
    <?php endif; ?>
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
        <div class="stat-card-value"><?= number_format($maintenance + ($repair ?? 0)) ?></div>
        <div class="stat-card-meta">REPAIR &amp; SERVICE</div>
    </div>
    <div class="stat-card">
        <div class="stat-card-label">DAMAGED</div>
        <div class="stat-card-value"><?= number_format($damaged) ?></div>
        <div class="stat-card-meta">NEEDS ATTENTION</div>
    </div>
    <div class="stat-card">
        <div class="stat-card-label">RETIRED</div>
        <div class="stat-card-value"><?= number_format($retired) ?></div>
        <div class="stat-card-meta">OUT OF SERVICE</div>
    </div>
    <div class="stat-card">
        <div class="stat-card-label">CATEGORIES</div>
        <div class="stat-card-value"><?= number_format($categoryCount) ?></div>
        <div class="stat-card-meta">ACTIVE TYPES</div>
    </div>
    <a class="stat-card" href="<?= site_url('orders') ?>?status=Pending">
        <div class="stat-card-label">NEW ORDERS</div>
        <div class="stat-card-value"><?= number_format($pendingOrders) ?></div>
        <div class="stat-card-meta">AWAITING CONFIRMATION</div>
    </a>
    <a class="stat-card" href="<?= site_url('orders') ?>?payment=Pending">
        <div class="stat-card-label">UNPAID ORDERS</div>
        <div class="stat-card-value"><?= number_format($unpaidOrders) ?></div>
        <div class="stat-card-meta">PAYMENT TO VERIFY</div>
    </a>
</div>

<?php if (session()->get('role') === 'admin'): ?>
<div class="panel-split panel-split--1-2 mb-5">
    <div class="panel-split__cell">
        <div class="stat-card-label">SYSTEM ACCOUNTS</div>
        <div class="h2 fw-bold mt-2 mb-1"><?= number_format($userCount) ?></div>
        <div class="small text-muted mb-3">Active and registered accounts</div>
        <div class="d-flex flex-wrap gap-2">
            <span class="role-badge role-badge--admin"><?= number_format((int) ($roleCounts['admin'] ?? 0)) ?> Admin<?= (int) ($roleCounts['admin'] ?? 0) === 1 ? '' : 's' ?></span>
            <span class="role-badge role-badge--staff"><?= number_format((int) ($roleCounts['staff'] ?? 0)) ?> Staff</span>
            <span class="role-badge role-badge--user"><?= number_format((int) ($roleCounts['user'] ?? 0)) ?> User<?= (int) ($roleCounts['user'] ?? 0) === 1 ? '' : 's' ?></span>
        </div>
    </div>
    <div class="panel-split__cell d-flex align-items-center justify-content-between gap-4 flex-wrap">
        <div>
            <h2 class="h5 fw-bold text-uppercase mb-1">Administration &amp; Governance</h2>
            <p class="text-muted small mb-0">Review system audit trails, manage users, and oversee staff accounts.</p>
        </div>
        <div class="d-flex flex-wrap gap-3">
            <a class="editorial-link" href="<?= site_url('audit') ?>">AUDIT REPORTS</a>
            <a class="editorial-link" href="<?= site_url('admin/users') ?>">USER MANAGEMENT</a>
            <a class="editorial-link" href="<?= site_url('admin/staff') ?>">STAFF MANAGEMENT</a>
        </div>
    </div>
</div>
<?php endif; ?>

<?php if (! empty($lowStock)): ?>
<div class="alert alert-warning d-flex align-items-start gap-2 mb-5" role="status">
    <i class="bi bi-exclamation-triangle" aria-hidden="true"></i>
    <div>
        <strong>Low stock:</strong>
        no hardware is available to assign in <?= esc(implode(', ', array_column($lowStock, 'name'))) ?>.
        <a class="alert-link" href="<?= site_url('assets') ?>?status=Available">View available hardware</a>
    </div>
</div>
<?php endif; ?>

<div class="panel-split mb-5">
    <div class="panel-split__cell">
        <h2 class="h5 fw-bold text-uppercase mb-1">Hardware by status</h2>
        <p class="text-muted small mb-4">Current inventory distribution</p>
        <div class="chart-frame">
            <?php if (empty($statusRows)): ?>
                <div class="chart-empty">No status distribution data recorded yet.</div>
            <?php else: ?>
                <canvas id="statusChart" aria-label="Hardware by status chart"></canvas>
            <?php endif; ?>
        </div>
    </div>
    <div class="panel-split__cell">
        <h2 class="h5 fw-bold text-uppercase mb-1">Hardware by category</h2>
        <p class="text-muted small mb-4">Assets across categories</p>
        <div class="chart-frame">
            <?php if (empty($categoryRows)): ?>
                <div class="chart-empty">No category distribution data recorded yet.</div>
            <?php else: ?>
                <canvas id="categoryChart" aria-label="Hardware by category chart"></canvas>
            <?php endif; ?>
        </div>
    </div>
</div>

<div class="app-card mb-5">
    <h2 class="h5 fw-bold text-uppercase mb-1">Hardware purchase overview</h2>
    <p class="text-muted small mb-4">Purchased assets by month</p>
    <div class="chart-frame chart-frame--wide">
        <?php if (empty($purchaseRows)): ?>
            <div class="chart-empty">No purchase dates recorded on assets yet. Add purchase dates to track monthly acquisition trends.</div>
        <?php else: ?>
            <canvas id="purchaseChart" aria-label="Hardware purchase overview chart"></canvas>
        <?php endif; ?>
    </div>
</div>

<div class="app-card mb-5">
    <div class="d-flex flex-wrap justify-content-between align-items-center gap-3 mb-4">
        <div>
            <h2 class="h5 fw-bold text-uppercase mb-1">Recently added hardware</h2>
            <p class="text-muted small mb-0">Latest inventory records</p>
        </div>
        <a class="editorial-link" href="<?= site_url('assets') ?>">VIEW ALL HARDWARE</a>
    </div>
    <?php if (empty($recent)): ?>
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
                <?php foreach ($recent as $asset): ?>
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
                                <span class="status-dot <?= esc($statusDotClass($asset['status'])) ?>"></span>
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
            <h2 class="h5 fw-bold text-uppercase mb-1">Recent activities</h2>
            <p class="text-muted small mb-0">Latest system activity</p>
        </div>
        <?php if (session()->get('role') === 'admin'): ?>
            <a class="editorial-link" href="<?= site_url('audit') ?>">VIEW AUDIT LOG</a>
        <?php endif; ?>
    </div>
    <?php if (empty($recentActivities)): ?>
        <div class="empty-state empty-state--compact">
            <p class="text-muted mb-0">No recent activity recorded.</p>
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
                <?php foreach ($recentActivities as $activity): ?>
                    <tr>
                        <td class="small text-muted text-nowrap"><?= esc($activity['created_at']) ?></td>
                        <td class="text-nowrap"><?= esc($activity['user_name'] ?: 'System') ?></td>
                        <td><span class="badge text-bg-light"><?= esc($activity['action']) ?></span></td>
                        <td class="text-nowrap"><?= esc($activity['entity_type']) ?></td>
                        <td><?= esc($activity['description']) ?></td>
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
    const statusRows = <?= json_encode($statusRows, JSON_HEX_TAG | JSON_HEX_APOS | JSON_HEX_QUOT | JSON_HEX_AMP) ?>;
    const categoryRows = <?= json_encode($categoryRows, JSON_HEX_TAG | JSON_HEX_APOS | JSON_HEX_QUOT | JSON_HEX_AMP) ?>;
    const purchaseRows = <?= json_encode($purchaseRows, JSON_HEX_TAG | JSON_HEX_APOS | JSON_HEX_QUOT | JSON_HEX_AMP) ?>;

    // Shared chart styling: light grid, muted axis text, dark tooltips.
    const gridColor = '#E5E7EB';
    const axisColor = '#6B7280';
    const textColor = '#111827';
    const tooltipStyle = {
        backgroundColor: '#111827',
        titleColor: '#FFFFFF',
        bodyColor: '#E5E7EB',
        titleFont: { size: 13, weight: '600' },
        bodyFont: { size: 12 },
        padding: 12,
        cornerRadius: 8,
        boxPadding: 6,
        usePointStyle: true
    };
    const animation = { duration: 900, easing: 'easeOutQuart' };
    const plural = function (n) { return n + (n === 1 ? ' item' : ' items'); };

    // Each status keeps its own colour wherever it appears.
    const statusColors = {
        'Available': '#10B981',
        'Assigned': '#3B82F6',
        'Under Repair': '#F59E0B',
        'Under Maintenance': '#FBBF24',
        'Damaged': '#EF4444',
        'Retired': '#64748B'
    };

    const statusCanvas = document.getElementById('statusChart');
    if (statusCanvas && statusRows.length) {
        const statusTotals = statusRows.map(function (x) { return Number(x.total); });
        const statusSum = statusTotals.reduce(function (a, b) { return a + b; }, 0);
        const percentOf = function (n) { return statusSum ? Math.round(n / statusSum * 100) : 0; };
        statusCanvas.parentElement.style.height = '320px';

        new Chart(statusCanvas, {
            type: 'doughnut',
            data: {
                labels: statusRows.map(function (x) { return x.status; }),
                datasets: [{
                    data: statusTotals,
                    backgroundColor: statusRows.map(function (x) { return statusColors[x.status] || '#94A3B8'; }),
                    borderWidth: statusRows.length > 1 ? 3 : 0,
                    borderColor: '#FFFFFF',
                    hoverOffset: 8
                }]
            },
            options: {
                responsive: true,
                maintainAspectRatio: false,
                cutout: '68%',
                layout: { padding: 8 },
                animation: Object.assign({ animateRotate: true, animateScale: false }, animation),
                plugins: {
                    legend: {
                        position: 'bottom',
                        labels: {
                            usePointStyle: true,
                            pointStyle: 'circle',
                            boxWidth: 8,
                            boxHeight: 8,
                            padding: 18,
                            color: textColor,
                            font: { size: 13 },
                            // Legend entries read "Available · 3 (100%)".
                            generateLabels: function (chart) {
                                return Chart.overrides.doughnut.plugins.legend.labels.generateLabels(chart).map(function (item) {
                                    const value = statusTotals[item.index];
                                    item.text = item.text + ' · ' + value + ' (' + percentOf(value) + '%)';
                                    item.strokeStyle = item.fillStyle;
                                    return item;
                                });
                            }
                        }
                    },
                    tooltip: Object.assign({}, tooltipStyle, {
                        callbacks: {
                            label: function (ctx) {
                                return ' ' + plural(ctx.parsed) + ' · ' + percentOf(ctx.parsed) + '%';
                            }
                        }
                    })
                }
            }
        });
    }

    const categoryPalette = ['#3B82F6', '#6366F1', '#14B8A6', '#0EA5E9', '#8B5CF6'];
    const categoryHover = ['#2563EB', '#4F46E5', '#0D9488', '#0284C7', '#7C3AED'];

    const categoryCanvas = document.getElementById('categoryChart');
    if (categoryCanvas && categoryRows.length) {
        // Horizontal bars give every category name its own readable line; grow the frame to fit them.
        categoryCanvas.parentElement.style.height = Math.max(260, categoryRows.length * 24 + 40) + 'px';

        new Chart(categoryCanvas, {
            type: 'bar',
            data: {
                labels: categoryRows.map(function (x) { return x.name; }),
                datasets: [{
                    data: categoryRows.map(function (x) { return Number(x.total); }),
                    backgroundColor: categoryRows.map(function (x, i) { return categoryPalette[i % categoryPalette.length]; }),
                    hoverBackgroundColor: categoryRows.map(function (x, i) { return categoryHover[i % categoryHover.length]; }),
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
                animation: Object.assign({ delay: function (ctx) { return ctx.type === 'data' ? ctx.dataIndex * 30 : 0; } }, animation),
                scales: {
                    x: {
                        beginAtZero: true,
                        suggestedMax: 4,
                        grid: { color: gridColor },
                        border: { display: false },
                        ticks: { precision: 0, color: axisColor, font: { size: 12 }, padding: 6 }
                    },
                    y: {
                        grid: { display: false },
                        border: { color: gridColor },
                        ticks: { color: textColor, font: { size: 12 }, autoSkip: false, padding: 8 }
                    }
                },
                plugins: {
                    legend: { display: false },
                    tooltip: Object.assign({}, tooltipStyle, {
                        displayColors: false,
                        callbacks: {
                            label: function (ctx) { return plural(ctx.parsed.x); }
                        }
                    })
                }
            }
        });
    }

    const purchaseCanvas = document.getElementById('purchaseChart');
    if (purchaseCanvas && purchaseRows.length) {
        new Chart(purchaseCanvas, {
            type: 'line',
            data: {
                labels: purchaseRows.map(function (x) { return x.month; }),
                datasets: [{
                    data: purchaseRows.map(function (x) { return Number(x.total); }),
                    borderColor: '#000000',
                    backgroundColor: 'rgba(0, 0, 0, 0.06)',
                    fill: true,
                    tension: 0.3,
                    pointRadius: 4,
                    pointBackgroundColor: '#000000'
                }]
            },
            options: {
                responsive: true,
                maintainAspectRatio: false,
                scales: {
                    x: { ticks: { color: '#595959' } },
                    y: { beginAtZero: true, ticks: { precision: 0, color: '#595959' } }
                },
                plugins: { legend: { display: false } }
            }
        });
    }
})();
</script>
<?= $this->endSection() ?>
