<?= $this->extend('layouts/main') ?>
<?= $this->section('content') ?>
<?php
$categoryIcon = static function (?string $name): string {
    $lower = strtolower((string) $name);
    if (str_contains($lower, 'laptop')) return 'bi-laptop';
    if (str_contains($lower, 'desktop')) return 'bi-pc-display';
    if (str_contains($lower, 'monitor')) return 'bi-display';
    if (str_contains($lower, 'keyboard')) return 'bi-keyboard';
    if (str_contains($lower, 'mouse')) return 'bi-mouse';
    if (str_contains($lower, 'printer') || str_contains($lower, 'scanner')) return 'bi-printer';
    if (str_contains($lower, 'network')) return 'bi-router';
    if (str_contains($lower, 'server')) return 'bi-server';
    if (str_contains($lower, 'projector')) return 'bi-projector';
    return 'bi-device-hdd';
};

$totalResults = isset($pager) && $pager ? (int) $pager->getTotal() : count($assets);
$sortLabels = [
    'name' => 'Name A–Z',
    'name_desc' => 'Name Z–A',
    'recent' => 'Newest first',
    'category' => 'Category',
];
$selectedSort = array_key_exists($selectedSort, $sortLabels) ? $selectedSort : 'name';
// Show the brand as stored ("APPLE"), whatever case the link used.
foreach ($brands as $brand) {
    if (strcasecmp($brand, $selectedBrand) === 0) {
        $selectedBrand = $brand;
    }
}

// Current filters, and shop URLs with one of them changed or removed.
$current = array_filter(['q' => $q, 'category' => $selectedCategory, 'brand' => $selectedBrand, 'sort' => $selectedSort === 'name' ? '' : $selectedSort], static fn ($v) => $v !== '');
$shopUrl = static function (array $changes) use ($current): string {
    $params = array_filter(array_merge($current, $changes), static fn ($v) => $v !== '' && $v !== null);
    return site_url('user/shop') . ($params === [] ? '' : '?' . http_build_query($params));
};
$categoryNames = array_column($categories, 'name', 'id');
$chips = [];
if ($q !== '') {
    $chips[] = ['label' => '“' . $q . '”', 'url' => $shopUrl(['q' => ''])];
}
if ($selectedCategory !== '') {
    // A category with nothing available is not in the list, but it is still an active filter.
    $chips[] = ['label' => $categoryNames[$selectedCategory] ?? 'Selected category', 'url' => $shopUrl(['category' => ''])];
}
if ($selectedBrand !== '') {
    $chips[] = ['label' => $selectedBrand, 'url' => $shopUrl(['brand' => ''])];
}
$hasFilters = $chips !== [];
?>
<section class="shop-hero">
    <div class="page-kicker">HARDWARE COLLECTION</div>
    <h1>THE<br>COLLECTION.</h1>
    <p>Welcome back, <?= esc((string) session()->get('name')) ?>. <?= number_format($availableCount) ?> hardware item<?= $availableCount === 1 ? ' is' : 's are' ?> available now across <?= number_format(count($categories)) ?> categor<?= count($categories) === 1 ? 'y' : 'ies' ?>.</p>
</section>

<nav class="shop-category-nav" aria-label="Shop categories">
    <a class="<?= $selectedCategory === '' ? 'is-active' : '' ?>" href="<?= esc($shopUrl(['category' => ''])) ?>">ALL HARDWARE <span class="shop-category-nav__count"><?= number_format($productCount) ?></span></a>
    <?php foreach ($categories as $category): ?>
        <a class="<?= (string) $selectedCategory === (string) $category['id'] ? 'is-active' : '' ?>" href="<?= esc($shopUrl(['category' => (string) $category['id']])) ?>"><?= esc(strtoupper($category['name'])) ?> <span class="shop-category-nav__count"><?= (int) $category['available_count'] ?></span></a>
    <?php endforeach; ?>
</nav>

<form class="shop-toolbar" method="get" action="<?= site_url('user/shop') ?>" role="search">
    <div class="shop-toolbar__search">
        <label class="visually-hidden" for="shopSearch">Search hardware</label>
        <i class="bi bi-search" aria-hidden="true"></i>
        <input id="shopSearch" type="search" name="q" value="<?= esc($q) ?>" placeholder="Search by name, brand, model or category">
    </div>
    <div class="shop-toolbar__field">
        <label for="shopCategory">Category</label>
        <select class="form-select" id="shopCategory" name="category">
            <option value="">All categories</option>
            <?php foreach ($categories as $category): ?>
                <option value="<?= (int) $category['id'] ?>" <?= (string) $selectedCategory === (string) $category['id'] ? 'selected' : '' ?>><?= esc($category['name']) ?></option>
            <?php endforeach; ?>
        </select>
    </div>
    <?php if ($brands !== []): ?>
        <div class="shop-toolbar__field">
            <label for="shopBrand">Brand</label>
            <select class="form-select" id="shopBrand" name="brand">
                <option value="">All brands</option>
                <?php foreach ($brands as $brand): ?>
                    <option value="<?= esc($brand, 'attr') ?>" <?= strcasecmp($selectedBrand, $brand) === 0 ? 'selected' : '' ?>><?= esc($brand) ?></option>
                <?php endforeach; ?>
            </select>
        </div>
    <?php endif; ?>
    <div class="shop-toolbar__field">
        <label for="shopSort">Sort by</label>
        <select class="form-select" id="shopSort" name="sort">
            <?php foreach ($sortLabels as $value => $label): ?>
                <option value="<?= esc($value, 'attr') ?>" <?= $selectedSort === $value ? 'selected' : '' ?>><?= esc($label) ?></option>
            <?php endforeach; ?>
        </select>
    </div>
    <button class="btn btn-primary shop-toolbar__apply" type="submit">Apply</button>
</form>

<div class="shop-results">
    <div class="shop-results__count">
        <strong><?= number_format($totalResults) ?></strong> <?= $totalResults === 1 ? 'item' : 'items' ?>
        <span class="shop-results__note"><span class="shop-results__dot" aria-hidden="true"></span>Available hardware only</span>
    </div>
    <?php if ($hasFilters): ?>
        <div class="shop-results__chips" aria-label="Active filters">
            <?php foreach ($chips as $chip): ?>
                <a class="shop-chip" href="<?= esc($chip['url']) ?>" aria-label="Remove filter <?= esc($chip['label'], 'attr') ?>"><?= esc($chip['label']) ?> <i class="bi bi-x" aria-hidden="true"></i></a>
            <?php endforeach; ?>
            <a class="shop-results__clear" href="<?= site_url('user/shop') ?>">Clear all</a>
        </div>
    <?php endif; ?>
</div>

<?php if (empty($assets)): ?>
    <div class="empty-state">
        <i class="bi bi-search" aria-hidden="true"></i>
        <h2 class="h5 fw-bold text-uppercase mb-2">No hardware found</h2>
        <p class="text-muted mb-4"><?= $hasFilters ? 'No available hardware matches these filters. Try a different search or clear the filters.' : 'There is no available hardware right now. New items appear here as soon as they are marked Available.' ?></p>
        <?php if ($hasFilters): ?>
            <a class="btn btn-primary" href="<?= site_url('user/shop') ?>">Clear all filters</a>
        <?php endif; ?>
    </div>
<?php else: ?>
    <div class="shop-grid">
        <?php foreach ($assets as $asset): ?>
            <?php
            $url = site_url('user/shop/' . $asset['id']);
            $hasImage = ! empty($asset['image']) && is_file(FCPATH . $asset['image']);
            $hoverImage = $hoverImages[$asset['id']] ?? null;
            $hoverImage = $hasImage && $hoverImage && is_file(FCPATH . $hoverImage) ? $hoverImage : null;
            $subtitle = trim(($asset['brand'] ?? '') . ' ' . ($asset['model'] ?? ''));
            ?>
            <article class="shop-card">
                <a class="shop-card__media" href="<?= $url ?>" tabindex="-1" aria-hidden="true">
                    <?php if ($hasImage): ?>
                        <img src="<?= base_url($asset['image']) ?>" alt="" loading="lazy" decoding="async">
                        <?php if ($hoverImage): ?>
                            <img class="shop-card__hover" src="<?= base_url($hoverImage) ?>" alt="" loading="lazy" decoding="async">
                        <?php endif; ?>
                    <?php else: ?>
                        <span class="shop-card__placeholder">
                            <i class="bi <?= esc($categoryIcon($asset['category_name'] ?? '')) ?>"></i>
                        </span>
                    <?php endif; ?>
                    <span class="shop-card__badge"><span class="shop-results__dot"></span><?= (int) $asset['available_count'] ?> in stock</span>
                </a>
                <div class="shop-card__body">
                    <span class="shop-card__category"><?= esc($asset['category_name'] ?: 'Hardware') ?></span>
                    <h2 class="shop-card__title"><a href="<?= $url ?>"><?= esc($asset['name']) ?></a></h2>
                    <?php if ($subtitle !== ''): ?>
                        <p class="shop-card__subtitle"><?= esc($subtitle) ?></p>
                    <?php endif; ?>
                    <p class="shop-card__price">
                        <?php if ($asset['min_price'] !== null): ?>
                            <?= $asset['max_price'] !== $asset['min_price'] ? '<span>From</span> ' : '' ?><?= esc(money($asset['min_price'])) ?>
                        <?php else: ?>
                            <span>Not for sale online</span>
                        <?php endif; ?>
                    </p>
                    <?php if (! empty($asset['description'])): ?>
                        <p class="shop-card__description"><?= esc($asset['description']) ?></p>
                    <?php endif; ?>
                    <a class="shop-card__cta" href="<?= $url ?>" aria-label="View details of <?= esc($asset['name'], 'attr') ?>">View details <i class="bi bi-arrow-right" aria-hidden="true"></i></a>
                </div>
            </article>
        <?php endforeach; ?>
    </div>
    <?php if (isset($pager) && $pager->getPageCount() > 1): ?>
        <div class="pager-wrap"><?= $pager->links() ?></div>
    <?php endif; ?>
<?php endif; ?>
<?= $this->endSection() ?>
