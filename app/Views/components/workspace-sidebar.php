<?php
$role = $role ?? '';
$path = trim((string) uri_string(), '/');
$isAdmin = $role === 'admin';
$isStaff = $role === 'staff';

if (! $isAdmin && ! $isStaff) {
    return;
}

$isMatch = static function (string $prefix) use ($path): bool {
    return $path === $prefix || str_starts_with($path, $prefix . '/');
};
?>
<aside class="workspace-sidebar" aria-label="Workspace navigation">
    <div class="workspace-sidebar__inner">
        <div class="workspace-sidebar__heading"><?= $isAdmin ? 'Administration' : 'Staff Workspace' ?></div>
        <nav class="workspace-sidebar__nav">
            <a class="workspace-sidebar__link <?= $isMatch($isAdmin ? 'dashboard' : 'staff/dashboard') ? 'is-active' : '' ?>" href="<?= site_url($isAdmin ? 'dashboard' : 'staff/dashboard') ?>">
                <i class="bi bi-grid-1x2" aria-hidden="true"></i>
                <span>Overview</span>
            </a>
            <a class="workspace-sidebar__link <?= ($isMatch('assets') && $path !== 'assets/create') || $isMatch('stock') ? 'is-active' : '' ?>" href="<?= site_url('assets') ?>">
                <i class="bi bi-pc-display" aria-hidden="true"></i>
                <span>Hardware</span>
            </a>
            <a class="workspace-sidebar__link <?= $path === 'assets/create' ? 'is-active' : '' ?>" href="<?= site_url('assets/create') ?>">
                <i class="bi bi-plus-square" aria-hidden="true"></i>
                <span>Add Hardware</span>
            </a>
            <a class="workspace-sidebar__link <?= $isMatch('categories') ? 'is-active' : '' ?>" href="<?= site_url('categories') ?>">
                <i class="bi bi-tags" aria-hidden="true"></i>
                <span>Categories</span>
            </a>
            <a class="workspace-sidebar__link <?= $isMatch('assignments') ? 'is-active' : '' ?>" href="<?= site_url('assignments') ?>">
                <i class="bi bi-arrow-left-right" aria-hidden="true"></i>
                <span>Assignments</span>
            </a>
            <a class="workspace-sidebar__link <?= $isMatch('orders') ? 'is-active' : '' ?>" href="<?= site_url('orders') ?>">
                <i class="bi bi-receipt" aria-hidden="true"></i>
                <span>Orders</span>
            </a>
            <a class="workspace-sidebar__link <?= $isMatch('invoices') ? 'is-active' : '' ?>" href="<?= site_url('invoices') ?>">
                <i class="bi bi-file-earmark-text" aria-hidden="true"></i>
                <span>Invoices</span>
            </a>
            <?php $toVerify = db_connect()->table('payments')->whereIn('status', \App\Models\PaymentModel::NEEDS_REVIEW)->countAllResults(); ?>
            <a class="workspace-sidebar__link <?= $isMatch('payments') ? 'is-active' : '' ?>" href="<?= site_url('payments') ?>">
                <i class="bi bi-patch-check" aria-hidden="true"></i>
                <span>Payments</span>
                <?php if ($toVerify > 0): ?><span class="workspace-sidebar__badge" aria-label="<?= $toVerify ?> to verify"><?= $toVerify ?></span><?php endif; ?>
            </a>
            <a class="workspace-sidebar__link" href="<?= site_url('assignments') ?>#assignment-history">
                <i class="bi bi-box-arrow-in-left" aria-hidden="true"></i>
                <span>Returns</span>
            </a>
            <?php $activeComplaints = db_connect()->table('complaints')->whereIn('status', ['Open', 'In Progress', 'Awaiting Customer'])->countAllResults(); ?>
            <a class="workspace-sidebar__link <?= $isMatch('complaints') ? 'is-active' : '' ?>" href="<?= site_url('complaints') ?>">
                <i class="bi bi-chat-left-text" aria-hidden="true"></i>
                <span>Complaints</span>
                <?php if ($activeComplaints > 0): ?><span class="workspace-sidebar__badge" aria-label="<?= $activeComplaints ?> active"><?= $activeComplaints ?></span><?php endif; ?>
            </a>
            <?php if ($isStaff): ?>
                <a class="workspace-sidebar__link <?= $isMatch('reports') ? 'is-active' : '' ?>" href="<?= site_url('reports') ?>">
                    <i class="bi bi-file-earmark-spreadsheet" aria-hidden="true"></i>
                    <span>Reports</span>
                </a>
            <?php endif; ?>
        </nav>

        <?php if ($isAdmin): ?>
            <div class="workspace-sidebar__section">
                <div class="workspace-sidebar__heading">People &amp; Reports</div>
                <nav class="workspace-sidebar__nav">
                    <a class="workspace-sidebar__link <?= ($isMatch('admin/users') || $isMatch('users') || $isMatch('admin/staff')) ? 'is-active' : '' ?>" href="<?= site_url('admin/users') ?>">
                        <i class="bi bi-people" aria-hidden="true"></i>
                        <span>User Management</span>
                    </a>
                    <?php $failedEmails = db_connect()->table('invoice_emails')->where('status', 'Failed')->countAllResults(); ?>
                    <a class="workspace-sidebar__link <?= $isMatch('invoice-emails') ? 'is-active' : '' ?>" href="<?= site_url('invoice-emails') ?>">
                        <i class="bi bi-envelope-paper" aria-hidden="true"></i>
                        <span>Invoice Emails</span>
                        <?php if ($failedEmails > 0): ?><span class="workspace-sidebar__badge" aria-label="<?= $failedEmails ?> failed"><?= $failedEmails ?></span><?php endif; ?>
                    </a>
                    <a class="workspace-sidebar__link <?= $isMatch('admin/bank-accounts') ? 'is-active' : '' ?>" href="<?= site_url('admin/bank-accounts') ?>">
                        <i class="bi bi-bank" aria-hidden="true"></i>
                        <span>Bank Accounts</span>
                    </a>
                    <a class="workspace-sidebar__link <?= $isMatch('admin/legal') ? 'is-active' : '' ?>" href="<?= site_url('admin/legal') ?>">
                        <i class="bi bi-file-earmark-ruled" aria-hidden="true"></i>
                        <span>Compliance &amp; Legal</span>
                    </a>
                    <a class="workspace-sidebar__link <?= $isMatch('admin/cookie-settings') ? 'is-active' : '' ?>" href="<?= site_url('admin/cookie-settings') ?>">
                        <i class="bi bi-shield-check" aria-hidden="true"></i>
                        <span>Cookie Settings</span>
                    </a>
                    <a class="workspace-sidebar__link <?= $isMatch('audit') ? 'is-active' : '' ?>" href="<?= site_url('audit') ?>">
                        <i class="bi bi-journal-text" aria-hidden="true"></i>
                        <span>Audit Reports</span>
                    </a>
                    <a class="workspace-sidebar__link <?= $isMatch('reports') ? 'is-active' : '' ?>" href="<?= site_url('reports') ?>">
                        <i class="bi bi-file-earmark-spreadsheet" aria-hidden="true"></i>
                        <span>Inventory Reports</span>
                    </a>
                </nav>
            </div>
        <?php endif; ?>

        <div class="workspace-sidebar__section">
            <div class="workspace-sidebar__heading">Account</div>
            <nav class="workspace-sidebar__nav">
                <a class="workspace-sidebar__link <?= $path === 'profile' ? 'is-active' : '' ?>" href="<?= site_url('profile') ?>">
                    <i class="bi bi-person" aria-hidden="true"></i>
                    <span>My Profile</span>
                </a>
                <a class="workspace-sidebar__link <?= $path === 'profile/edit' ? 'is-active' : '' ?>" href="<?= site_url('profile/edit') ?>">
                    <i class="bi bi-sliders" aria-hidden="true"></i>
                    <span>Settings</span>
                </a>
            </nav>
        </div>
    </div>
</aside>
