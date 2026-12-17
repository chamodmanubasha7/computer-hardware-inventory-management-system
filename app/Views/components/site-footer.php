<?php
/**
 * Site footer for every page (visitors, User, Staff and Admin). Links follow the viewer's role:
 * visitors and Users get store links, Staff and Admin get their workspace links. Categories are
 * read from the database; nothing here is a placeholder.
 *
 * @var string $role      '' for visitors, otherwise the session role
 */
$role = $role ?? '';
$loggedIn = $role !== '';
$isWorkspace = in_array($role, ['admin', 'staff'], true);

if ($isWorkspace) {
    $homeUrl = site_url($role === 'admin' ? 'dashboard' : 'staff/dashboard');
    $navHeading = 'Workspace';
    $navLinks = [
        ['label' => 'Dashboard', 'url' => $homeUrl],
        ['label' => 'Hardware inventory', 'url' => site_url('assets')],
        ['label' => 'Add hardware', 'url' => site_url('assets/create')],
        ['label' => 'Assignments', 'url' => site_url('assignments')],
        ['label' => 'Orders', 'url' => site_url('orders')],
        ['label' => $role === 'admin' ? 'Inventory reports' : 'Reports', 'url' => site_url('reports')],
    ];
    if ($role === 'admin') {
        $navLinks[] = ['label' => 'User management', 'url' => site_url('admin/users')];
        $navLinks[] = ['label' => 'Audit log', 'url' => site_url('audit')];
    }
} else {
    $homeUrl = site_url($role === 'user' ? 'user/shop' : '/');
    $navHeading = 'Shop';
    $navLinks = $role === 'user'
        ? [
            ['label' => 'Browse hardware', 'url' => site_url('user/shop')],
            ['label' => 'Categories', 'url' => site_url('user/shop/categories')],
            ['label' => 'Latest arrivals', 'url' => site_url('user/shop') . '?sort=recent'],
        ]
        : [
            ['label' => 'Home', 'url' => site_url('/')],
            ['label' => 'Browse hardware', 'url' => site_url('user/shop')],
            ['label' => 'Categories', 'url' => site_url('user/shop/categories')],
            ['label' => 'Latest arrivals', 'url' => site_url('user/shop') . '?sort=recent'],
        ];
}

// Store visitors see the categories with the most Available hardware; Staff and Admin see the
// categories holding the most hardware overall, linked to the inventory filter.
$categoryCount = $isWorkspace ? 'COUNT(a.id)' : "SUM(a.status = 'Available')";
$footerCategories = db_connect()->table('categories c')
    ->select("c.id, c.name, {$categoryCount} AS total", false)
    ->join('assets a', 'a.category_id = c.id', 'left')
    ->groupBy('c.id')
    ->orderBy('total', 'DESC')
    ->orderBy('c.name', 'ASC')
    ->limit(6)
    ->get()->getResultArray();
$categoryUrl = static fn (array $category): string => $isWorkspace
    ? site_url('assets') . '?category=' . (int) $category['id']
    : site_url('user/shop') . '?category=' . (int) $category['id'];
$allCategoriesUrl = site_url($isWorkspace ? 'categories' : 'user/shop/categories');
?>
<footer class="site-footer">
    <div class="site-footer__inner">
        <div class="site-footer__grid">
            <div class="site-footer__brand">
                <?= view('components/brand-logo', ['variant' => 'compact', 'class' => 'site-footer__wordmark', 'href' => $homeUrl], ['saveData' => false]) ?>
                <p>
                    <?= $isWorkspace
                        ? 'Your workspace for tracking, assigning and maintaining the organization\'s computer hardware.'
                        : 'Computer hardware from the organization\'s inventory, with live availability, clear specifications and product photos.' ?>
                </p>
            </div>

            <nav class="site-footer__col" aria-label="<?= esc($navHeading) ?> links">
                <h2 class="site-footer__heading"><?= esc($navHeading) ?></h2>
                <ul>
                    <?php foreach ($navLinks as $link): ?>
                        <li><a href="<?= esc($link['url']) ?>"><?= esc($link['label']) ?></a></li>
                    <?php endforeach; ?>
                </ul>
            </nav>

            <nav class="site-footer__col" aria-label="Hardware categories">
                <h2 class="site-footer__heading">Categories</h2>
                <ul>
                    <?php foreach ($footerCategories as $category): ?>
                        <li><a href="<?= esc($categoryUrl($category)) ?>"><?= esc($category['name']) ?></a></li>
                    <?php endforeach; ?>
                    <li><a class="site-footer__more" href="<?= esc($allCategoriesUrl) ?>">All categories <i class="bi bi-arrow-right" aria-hidden="true"></i></a></li>
                </ul>
            </nav>

            <nav class="site-footer__col" aria-label="Account">
                <h2 class="site-footer__heading">Account</h2>
                <ul>
                    <?php if ($loggedIn): ?>
                        <?php if ($role === 'user'): ?>
                            <li><a href="<?= site_url('user/cart') ?>">Cart</a></li>
                            <li><a href="<?= site_url('user/orders') ?>">My orders</a></li>
                            <li><a href="<?= site_url('user/complaints') ?>">My complaints</a></li>
                        <?php endif; ?>
                        <li><a href="<?= site_url('profile') ?>">My profile</a></li>
                        <li><a href="<?= site_url('profile/edit') ?>">Account settings</a></li>
                        <li>
                            <form method="post" action="<?= site_url('logout') ?>">
                                <?= csrf_field() ?>
                                <button type="submit">Sign out</button>
                            </form>
                        </li>
                    <?php else: ?>
                        <li><a href="<?= site_url('login') ?>">Sign in</a></li>
                        <li><a href="<?= site_url('register') ?>">Create account</a></li>
                    <?php endif; ?>
                </ul>
            </nav>

            <nav class="site-footer__col" aria-label="Customer care">
                <h2 class="site-footer__heading">Customer care</h2>
                <ul>
                    <li><a href="<?= site_url('contact') ?>">Contact &amp; business information</a></li>
                    <li><a href="<?= site_url('legal/shipping-delivery') ?>">Shipping &amp; delivery</a></li>
                    <li><a href="<?= site_url('legal/returns-refunds') ?>">Returns &amp; refunds</a></li>
                    <li><a href="<?= site_url('legal/warranty') ?>">Warranty &amp; guarantee</a></li>
                    <li><a href="<?= site_url('legal/payment') ?>">Payment policy</a></li>
                    <li><a href="<?= site_url('legal/cancellation') ?>">Cancellation policy</a></li>
                    <li><a href="<?= site_url('legal/complaints-policy') ?>">Complaints policy</a></li>
                    <?php if ($role === 'user'): ?><li><a href="<?= site_url('user/complaints') ?>">My complaints</a></li><?php endif; ?>
                </ul>
            </nav>
        </div>

        <div class="site-footer__bottom">
            <span>&copy; <?= date('Y') ?> Hardware Inventory System. All rights reserved.</span>
            <nav class="site-footer__legal" aria-label="Legal">
                <a href="<?= site_url('privacy-policy') ?>">Privacy Policy</a>
                <a href="<?= site_url('cookie-policy') ?>">Cookie Policy</a>
                <a href="<?= site_url('terms') ?>">Terms &amp; Conditions</a>
                <button type="button" class="site-footer__cookie-btn" data-cookie-settings>Cookie Settings</button>
            </nav>
            <a class="site-footer__top-link" href="#main-content">Back to top <i class="bi bi-arrow-up" aria-hidden="true"></i></a>
        </div>
    </div>
</footer>
