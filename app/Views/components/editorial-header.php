<?php
$role = $role ?? '';
$authenticated = $authenticated ?? false;
$path = trim((string) uri_string(), '/');
$query = (string) ($_SERVER['QUERY_STRING'] ?? '');
$userName = (string) (session()->get('name') ?? 'Account');
$isUser = $role === 'user';
$isStaff = $role === 'staff';
$isAdmin = $role === 'admin';

$homeUrl = $isUser ? site_url('user/shop') : ($isStaff ? site_url('staff/dashboard') : ($isAdmin ? site_url('dashboard') : site_url('/')));
$searchUrl = $isUser ? site_url('user/shop') : ($authenticated ? site_url('assets') : site_url('user/shop'));
$searchPlaceholder = ($isAdmin || $isStaff)
    ? 'Search hardware by tag, name, brand, model, or serial number...'
    : 'Search the collection by name, brand, model, or category...';

if ($isUser) {
    $menuItems = [
        ['label' => 'HOME', 'url' => site_url('/'), 'match' => ''],
        ['label' => 'SHOP', 'url' => site_url('user/shop'), 'match' => 'user/shop'],
        ['label' => 'CATEGORIES', 'url' => site_url('user/shop/categories'), 'match' => 'user/shop/categories'],
        ['label' => 'CART', 'url' => site_url('user/cart'), 'match' => 'user/cart'],
        ['label' => 'MY ORDERS', 'url' => site_url('user/orders'), 'match' => 'user/orders'],
        ['label' => 'MY COMPLAINTS', 'url' => site_url('user/complaints'), 'match' => 'user/complaints'],
        ['label' => 'MY PROFILE', 'url' => site_url('profile'), 'match' => 'profile'],
        ['label' => 'ACCOUNT SETTINGS', 'url' => site_url('profile/edit'), 'match' => 'profile/edit'],
    ];
} elseif ($isStaff || $isAdmin) {
    // On desktop Admin and Staff use the sidebar, so this menu shows only their account links.
    // The sidebar is hidden below 992px, so there the workspace links ('compact') appear here too.
    $workspaceItems = $isAdmin
        ? [
            ['label' => 'OVERVIEW', 'url' => site_url('dashboard')],
            ['label' => 'HARDWARE', 'url' => site_url('assets')],
            ['label' => 'ADD HARDWARE', 'url' => site_url('assets/create')],
            ['label' => 'CATEGORIES', 'url' => site_url('categories')],
            ['label' => 'ASSIGNMENTS', 'url' => site_url('assignments')],
            ['label' => 'RETURNS', 'url' => site_url('assignments') . '#assignment-history'],
            ['label' => 'ORDERS', 'url' => site_url('orders')],
            ['label' => 'PAYMENT VERIFICATION', 'url' => site_url('payments')],
            ['label' => 'COMPLAINTS', 'url' => site_url('complaints')],
            ['label' => 'COMPLIANCE & LEGAL', 'url' => site_url('admin/legal')],
            ['label' => 'BANK ACCOUNTS', 'url' => site_url('admin/bank-accounts')],
            ['label' => 'USER MANAGEMENT', 'url' => site_url('admin/users')],
            ['label' => 'AUDIT REPORTS', 'url' => site_url('audit')],
            ['label' => 'INVENTORY REPORTS', 'url' => site_url('reports')],
        ]
        : [
            ['label' => 'OVERVIEW', 'url' => site_url('staff/dashboard')],
            ['label' => 'HARDWARE', 'url' => site_url('assets')],
            ['label' => 'ADD HARDWARE', 'url' => site_url('assets/create')],
            ['label' => 'CATEGORIES', 'url' => site_url('categories')],
            ['label' => 'ASSIGNMENTS', 'url' => site_url('assignments')],
            ['label' => 'RETURNS', 'url' => site_url('assignments') . '#assignment-history'],
            ['label' => 'ORDERS', 'url' => site_url('orders')],
            ['label' => 'PAYMENT VERIFICATION', 'url' => site_url('payments')],
            ['label' => 'COMPLAINTS', 'url' => site_url('complaints')],
            ['label' => 'REPORTS', 'url' => site_url('reports')],
        ];
    $menuItems = array_map(static fn ($item) => $item + ['compact' => true], $workspaceItems);
    $menuItems[] = ['label' => 'MY PROFILE', 'url' => site_url('profile'), 'match' => 'profile'];
    $menuItems[] = ['label' => 'SETTINGS', 'url' => site_url('profile/edit'), 'match' => 'profile/edit'];
} else {
    $menuItems = [
        ['label' => 'HOME', 'url' => site_url('/'), 'match' => ''],
        ['label' => 'SHOP', 'url' => site_url('user/shop'), 'match' => 'user/shop'],
        ['label' => 'CATEGORIES', 'url' => site_url('user/shop/categories'), 'match' => 'user/shop/categories'],
        ['label' => 'NEW ARRIVALS', 'url' => site_url('user/shop') . '?sort=recent', 'match' => 'user/shop?sort=recent'],
        ['label' => 'AVAILABLE HARDWARE', 'url' => site_url('user/shop') . '?status=available', 'match' => 'user/shop?status=available'],
    ];
}
?>
<header class="editorial-header">
    <div class="editorial-header__inner">
        <div class="editorial-header__left">
            <button class="editorial-header__menu" type="button" aria-label="Open menu" aria-controls="editorial-menu" aria-expanded="false" data-editorial-menu-toggle>
                <span class="editorial-header__menu-icon" aria-hidden="true"><span></span><span></span></span>
                <span>MENU</span>
            </button>
        </div>

        <?= view('components/brand-logo', [
            'variant' => 'compact',
            'class' => 'editorial-header__wordmark',
            'href' => $homeUrl,
        ], ['saveData' => false]) ?>

        <nav class="editorial-header__actions" aria-label="Header actions">
            <button class="editorial-header__action-btn" type="button" aria-label="Open search" aria-controls="editorial-search" aria-expanded="false" data-editorial-search-toggle>
                <i class="bi bi-search" aria-hidden="true"></i>
                <span class="editorial-header__action-label--hide-xs">SEARCH</span>
            </button>

            <?php if ($isUser): ?>
                <?php $cartCount = (new \App\Models\CartModel())->countFor((int) session()->get('user_id')); ?>
                <a class="editorial-header__action-btn header-cart" href="<?= site_url('user/cart') ?>" aria-label="Cart, <?= $cartCount ?> item<?= $cartCount === 1 ? '' : 's' ?>">
                    <i class="bi bi-bag" aria-hidden="true"></i>
                    <span class="editorial-header__action-label--hide-xs">CART</span>
                    <?php if ($cartCount > 0): ?><span class="header-cart__count"><?= $cartCount ?></span><?php endif; ?>
                </a>
            <?php endif; ?>

            <?php if ($authenticated): ?>
                <div class="header-account" data-account-menu>
                    <button class="editorial-header__action-btn" type="button" aria-haspopup="true" aria-expanded="false" aria-controls="header-account-dropdown" data-account-toggle>
                        <span>ACCOUNT</span>
                        <i class="bi bi-chevron-down" aria-hidden="true"></i>
                    </button>
                    <div class="header-account__dropdown" id="header-account-dropdown" data-account-dropdown role="menu" aria-label="Account menu">
                        <div class="header-account__meta">
                            <div class="header-account__name"><?= esc($userName) ?></div>
                            <div class="header-account__role"><?= esc(strtoupper($role ?: 'USER')) ?></div>
                        </div>
                        <a class="header-account__link" href="<?= esc($homeUrl) ?>" role="menuitem">
                            <span><?= $isUser ? 'SHOP COLLECTION' : 'DASHBOARD' ?></span>
                            <i class="bi bi-arrow-right" aria-hidden="true"></i>
                        </a>
                        <?php if ($isUser): ?>
                            <a class="header-account__link" href="<?= site_url('user/orders') ?>" role="menuitem">
                                <span>MY ORDERS</span>
                            </a>
                            <a class="header-account__link" href="<?= site_url('user/complaints') ?>" role="menuitem">
                                <span>MY COMPLAINTS</span>
                            </a>
                        <?php endif; ?>
                        <a class="header-account__link" href="<?= site_url('profile') ?>" role="menuitem">
                            <span>MY PROFILE</span>
                        </a>
                        <a class="header-account__link" href="<?= site_url('profile/edit') ?>" role="menuitem">
                            <span>ACCOUNT SETTINGS</span>
                        </a>
                        <div class="header-account__divider"></div>
                        <form method="post" action="<?= site_url('logout') ?>">
                            <?= csrf_field() ?>
                            <button class="header-account__logout" type="submit" role="menuitem">
                                <span>LOGOUT</span>
                                <i class="bi bi-box-arrow-right" aria-hidden="true"></i>
                            </button>
                        </form>
                    </div>
                </div>
            <?php else: ?>
                <a href="<?= site_url('login') ?>">LOGIN</a>
                <a class="editorial-header__action-label--hide-xs" href="<?= site_url('register') ?>">ACCOUNT</a>
            <?php endif; ?>
        </nav>
    </div>
</header>

<div class="editorial-search-drawer" id="editorial-search" data-editorial-search aria-hidden="true" role="search" aria-label="Search hardware">
    <div class="editorial-search-drawer__inner">
        <form class="editorial-search-drawer__form" method="get" action="<?= esc($searchUrl) ?>">
            <label class="visually-hidden" for="globalHeaderSearch">Search hardware</label>
            <input class="editorial-search-drawer__input" id="globalHeaderSearch" type="search" name="q" placeholder="<?= esc($searchPlaceholder) ?>" value="<?= esc((string) ($_GET['q'] ?? '')) ?>">
            <button class="btn btn-primary" type="submit">SEARCH</button>
        </form>
        <button class="editorial-search-drawer__close" type="button" aria-label="Close search" data-editorial-search-close>CLOSE</button>
    </div>
</div>

<div class="editorial-menu" id="editorial-menu" data-editorial-menu aria-hidden="true" role="dialog" aria-modal="true" aria-label="Navigation menu" tabindex="-1">
    <div class="editorial-menu__top">
        <?= view('components/brand-logo', [
            'variant' => 'compact',
            'class' => 'editorial-menu__wordmark',
            'href' => $homeUrl,
        ], ['saveData' => false]) ?>
        <button type="button" class="editorial-menu__close" aria-label="Close menu" data-editorial-menu-close>
            <span>CLOSE</span>
            <i class="bi bi-x-lg" aria-hidden="true"></i>
        </button>
    </div>
    <nav class="editorial-menu__nav" aria-label="Expanded navigation">
        <?php foreach ($menuItems as $item): ?>
            <?php
            $itemPath = trim((string) parse_url($item['url'], PHP_URL_PATH), '/');
            $itemQuery = (string) parse_url($item['url'], PHP_URL_QUERY);
            $isActive = ($itemQuery !== '' && $path === $itemPath && $query === $itemQuery)
                || ($itemQuery === '' && $path === $itemPath && $query === '' && ! str_contains($item['url'], '#'));
            ?>
            <a class="<?= trim(($isActive ? 'is-active ' : '') . (! empty($item['compact']) ? 'd-lg-none' : '')) ?>" href="<?= esc($item['url']) ?>">
                <span><?= esc($item['label']) ?></span>
            </a>
        <?php endforeach; ?>
    </nav>
    <div class="editorial-menu__footer">
        <?php if ($authenticated): ?>
            <form method="post" action="<?= site_url('logout') ?>">
                <?= csrf_field() ?>
                <button type="submit">LOGOUT</button>
            </form>
        <?php else: ?>
            <a href="<?= site_url('login') ?>">LOGIN</a>
            <a href="<?= site_url('register') ?>">CREATE ACCOUNT</a>
        <?php endif; ?>
    </div>
</div>
