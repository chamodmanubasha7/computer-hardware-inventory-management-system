<?= $this->extend('layouts/public') ?>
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
    if (str_contains($lower, 'storage')) return 'bi-hdd-stack';
    return 'bi-device-hdd';
};
// The landing page shows categories only; individual hardware is listed in the Shop.
$featuredCategories = array_slice($categories, 0, 8);
?>
<section class="hero">
    <div class="hero__content">
        <div class="page-kicker reveal">ENTERPRISE HARDWARE STORE</div>
        <h1 class="hero-title reveal">Technology.<br>Without Limits.</h1>
        <p class="hero-copy reveal">One destination for your organization's computer hardware: browse what is available, compare specifications, and find the right equipment.</p>
        <div class="hero-actions reveal">
            <a class="btn-editorial-light" href="<?= site_url('user/shop') ?>">EXPLORE OUR STORE</a>
            <a class="btn-editorial-outline-light" href="<?= site_url('user/shop/categories') ?>">BROWSE CATEGORIES</a>
        </div>
    </div>
    <div class="hero-visual reveal">
        <img src="https://images.unsplash.com/photo-1496181133206-80ce9b88a853?auto=format&fit=crop&w=1800&q=90" alt="Minimalist laptop on a desk">
    </div>
</section>

<section class="section">
    <div class="section-inner landing-about">
        <div class="reveal">
            <div class="page-kicker">ABOUT OUR STORE</div>
            <h2 class="section-title">HARDWARE,<br>ORGANIZED.</h2>
        </div>
        <div class="reveal">
            <p class="section-copy mt-0">The store brings the organization's computer hardware into one place. Every item is kept up to date by the inventory team, so what you see is what is ready to use today.</p>
            <p class="section-copy">Browse by category, search by name, brand or model, and open any item for its full specifications and photos.</p>
            <dl class="landing-stats">
                <div><dt>Available now</dt><dd><?= number_format($availableCount) ?></dd></div>
                <div><dt>Categories</dt><dd><?= number_format(count($categories)) ?></dd></div>
                <div><dt>Availability</dt><dd>Live</dd></div>
            </dl>
        </div>
    </div>
</section>

<section class="showcase">
    <div class="showcase-copy reveal">
        <div class="page-kicker">LAPTOP COLLECTION</div>
        <h2 class="section-title">MOBILE<br>POWER.</h2>
        <p class="section-copy">Professional laptops organized for every team, location, and modern workflow.</p>
        <a class="editorial-link editorial-link--light" href="<?= esc($categoryLinks['Laptop Computers'] ?? site_url('user/shop')) ?>">EXPLORE LAPTOPS</a>
    </div>
    <div class="showcase-media reveal">
        <img src="https://images.unsplash.com/photo-1517336714731-489689fd1ca8?auto=format&fit=crop&w=1400&q=90" alt="Minimalist aluminum laptop collection" loading="lazy">
    </div>
</section>

<section class="showcase reverse">
    <div class="showcase-copy reveal">
        <div class="page-kicker">DESKTOP COLLECTION</div>
        <h2 class="section-title">DESKTOP<br>PERFORMANCE.</h2>
        <p class="section-copy">Workstations and desktop systems with clear specifications and real-time availability.</p>
        <a class="editorial-link editorial-link--light" href="<?= esc($categoryLinks['Desktop Computers'] ?? site_url('user/shop')) ?>">EXPLORE DESKTOPS</a>
    </div>
    <div class="showcase-media reveal">
        <img src="https://images.unsplash.com/photo-1593640408182-31c70c8268f5?auto=format&fit=crop&w=1400&q=90" alt="Studio desktop computer setup" loading="lazy">
    </div>
</section>

<section class="showcase">
    <div class="showcase-copy reveal">
        <div class="page-kicker">MONITORS &amp; ACCESSORIES</div>
        <h2 class="section-title">COMPLETE<br>THE SETUP.</h2>
        <p class="section-copy">High-resolution monitors, keyboards, mice, printers, and essential hardware accessories.</p>
        <a class="editorial-link editorial-link--light" href="<?= esc($categoryLinks['Monitors'] ?? site_url('user/shop')) ?>">EXPLORE MONITORS</a>
    </div>
    <div class="showcase-media reveal">
        <img src="https://images.unsplash.com/photo-1527443224154-c4a3942d3acf?auto=format&fit=crop&w=1400&q=90" alt="Minimalist studio display monitor" loading="lazy">
    </div>
</section>

<section class="section section-soft" id="categories">
    <div class="section-inner">
        <div class="section-header reveal">
            <div>
                <div class="page-kicker">EXPLORE BY CATEGORY</div>
                <h2 class="section-title">THE<br>CATEGORIES.</h2>
            </div>
            <a class="editorial-link" href="<?= site_url('user/shop/categories') ?>">ALL <?= number_format(count($categories)) ?> CATEGORIES</a>
        </div>
        <?php if ($featuredCategories === []): ?>
            <div class="empty-state">
                <i class="bi bi-tags" aria-hidden="true"></i>
                <p class="text-muted mb-0">Hardware categories will appear here once they are set up.</p>
            </div>
        <?php else: ?>
            <div class="row g-4">
                <?php foreach ($featuredCategories as $category): ?>
                    <?php $count = (int) $category['available_count']; ?>
                    <div class="col-sm-6 col-xl-3 reveal">
                        <a class="category-card" href="<?= esc($categoryLinks[$category['name']]) ?>">
                            <span class="feature-icon"><i class="bi <?= esc($categoryIcon($category['name'])) ?>" aria-hidden="true"></i></span>
                            <h3 class="h5 fw-bold text-uppercase mb-2"><?= esc($category['name']) ?></h3>
                            <p class="text-muted small mb-4"><?= esc($category['description'] ?: 'Browse hardware in this category.') ?></p>
                            <div class="mt-auto pt-3 border-top d-flex justify-content-between align-items-center">
                                <span class="page-kicker"><?= $count ?> AVAILABLE</span>
                                <i class="bi bi-arrow-right" aria-hidden="true"></i>
                            </div>
                        </a>
                    </div>
                <?php endforeach; ?>
            </div>
        <?php endif; ?>
    </div>
</section>

<section class="section">
    <div class="section-inner">
        <div class="section-header reveal">
            <div>
                <div class="page-kicker">WHY CHOOSE OUR STORE</div>
                <h2 class="section-title">BUILT FOR<br>FINDING HARDWARE.</h2>
            </div>
        </div>
        <div class="row g-4">
            <div class="col-sm-6 col-xl-3 reveal">
                <span class="feature-icon"><i class="bi bi-broadcast" aria-hidden="true"></i></span>
                <h3 class="h6 fw-bold text-uppercase mb-2">Live availability</h3>
                <p class="text-muted small mb-0">Only hardware marked Available is listed, kept current by the inventory team as items are assigned and returned.</p>
            </div>
            <div class="col-sm-6 col-xl-3 reveal">
                <span class="feature-icon"><i class="bi bi-cpu" aria-hidden="true"></i></span>
                <h3 class="h6 fw-bold text-uppercase mb-2">Quality information</h3>
                <p class="text-muted small mb-0">Processor, memory, storage, operating system and condition, laid out the same way for every item.</p>
            </div>
            <div class="col-sm-6 col-xl-3 reveal">
                <span class="feature-icon"><i class="bi bi-grid" aria-hidden="true"></i></span>
                <h3 class="h6 fw-bold text-uppercase mb-2">Organized inventory</h3>
                <p class="text-muted small mb-0">Every item belongs to a category, so related hardware is always one click away.</p>
            </div>
            <div class="col-sm-6 col-xl-3 reveal">
                <span class="feature-icon"><i class="bi bi-search" aria-hidden="true"></i></span>
                <h3 class="h6 fw-bold text-uppercase mb-2">Easy browsing</h3>
                <p class="text-muted small mb-0">Search, filter by category or brand, sort, and view each item's photo gallery with zoom.</p>
            </div>
        </div>
    </div>
</section>

<section class="section section-dark">
    <div class="section-inner text-center">
        <div class="page-kicker">THE COMPLETE COLLECTION</div>
        <h2 class="section-title mx-auto">FIND YOUR NEXT<br>PIECE OF HARDWARE.</h2>
        <p class="section-copy mx-auto landing-cta-copy">Everything currently available, in one place, with search and filters to narrow it down.</p>
        <div class="mt-5">
            <a class="btn-editorial-light" href="<?= site_url('user/shop') ?>">SHOP NOW</a>
        </div>
    </div>
</section>
<?= $this->endSection() ?>
