<?= $this->extend('layouts/main') ?>
<?= $this->section('content') ?>
<?php
/**
 * Edit a product: the details every unit of it shares. Values come from its newest unit;
 * only fields that are changed here are written to all units.
 *
 * @var array $product   products row
 * @var array $asset     the product's newest unit (form values)
 * @var int   $unitCount
 * @var array $varies    fields whose value differs between units
 */
$value = static function (string $key) use ($asset) { return old($key, $asset[$key] ?? ''); };
$varies = $varies ?? [];
$hint = static function (string $field) use ($varies): string {
    return in_array($field, $varies, true)
        ? '<div class="form-text text-warning-emphasis"><i class="bi bi-info-circle" aria-hidden="true"></i> Differs between units. Leave it as is to keep each unit\'s own value.</div>'
        : '';
};
$label = trim($product['name'] . ' ' . ($product['brand'] ?? '') . ' ' . ($product['model'] ?? ''));
$listUrl = site_url('assets') . '?q=' . rawurlencode($product['name']);
?>
<div class="page-heading">
    <div>
        <a class="back-link mb-3" href="<?= esc($listUrl, 'attr') ?>"><i class="bi bi-arrow-left" aria-hidden="true"></i><span>HARDWARE INVENTORY</span></a>
        <div class="page-kicker mt-2">EDIT PRODUCT</div>
        <h1><?= esc(strtoupper($label)) ?>.</h1>
        <p>Changes apply to all <?= (int) $unitCount ?> unit<?= $unitCount === 1 ? '' : 's' ?> of this product. Asset tags, serial numbers, status and location stay per unit; edit those from the unit list.</p>
    </div>
    <div class="page-heading__actions">
        <a class="btn btn-light" href="<?= site_url('stock/history') ?>?product=<?= (int) $product['id'] ?>"><i class="bi bi-clock-history" aria-hidden="true"></i> Stock history</a>
    </div>
</div>

<form method="post" action="<?= site_url('assets/product/' . $product['id'] . '/update') ?>" enctype="multipart/form-data" data-asset-form>
    <?= csrf_field() ?>
    <div class="row g-4">
        <div class="col-lg-8">
            <div class="app-card mb-4">
                <h2 class="h5 fw-bold text-uppercase mb-1">Product information</h2>
                <p class="text-muted small mb-4">Name, brand, model and category identify the product. Another product cannot share all four.</p>
                <div class="row g-3">
                    <div class="col-md-8">
                        <label class="form-label" for="product_name">Hardware name *</label>
                        <input class="form-control" id="product_name" name="name" value="<?= esc($value('name')) ?>" maxlength="150" required>
                    </div>
                    <div class="col-md-4">
                        <label class="form-label" for="product_category">Category *</label>
                        <select class="form-select" id="product_category" name="category_id" required>
                            <?php foreach ($categories as $category): ?>
                                <option value="<?= (int) $category['id'] ?>" <?= (string) $value('category_id') === (string) $category['id'] ? 'selected' : '' ?>><?= esc($category['name']) ?></option>
                            <?php endforeach; ?>
                        </select>
                    </div>
                    <div class="col-md-6">
                        <label class="form-label" for="product_brand">Brand</label>
                        <input class="form-control" id="product_brand" name="brand" value="<?= esc($value('brand')) ?>" maxlength="100">
                    </div>
                    <div class="col-md-6">
                        <label class="form-label" for="product_model">Model</label>
                        <input class="form-control" id="product_model" name="model" value="<?= esc($value('model')) ?>" maxlength="100">
                    </div>
                    <div class="col-md-6">
                        <label class="form-label" for="product_price">Selling price (<?= esc(config('Store')->currency) ?>)</label>
                        <input class="form-control" id="product_price" type="number" min="0" step="0.01" name="sale_price" value="<?= esc($value('sale_price')) ?>">
                        <div class="form-text">Shown in the Shop. Leave empty if it is not for sale online.</div>
                        <?= $hint('sale_price') ?>
                    </div>
                </div>
            </div>

            <div class="app-card mb-4">
                <h2 class="h5 fw-bold text-uppercase mb-1">Specifications</h2>
                <p class="text-muted small mb-4">Technical details shared by the units.</p>
                <div class="row g-3">
                    <div class="col-md-6">
                        <label class="form-label" for="product_processor">Processor</label>
                        <input class="form-control" id="product_processor" name="processor" value="<?= esc($value('processor')) ?>" maxlength="120">
                        <?= $hint('processor') ?>
                    </div>
                    <div class="col-md-3">
                        <label class="form-label" for="product_ram">RAM</label>
                        <input class="form-control" id="product_ram" name="ram" value="<?= esc($value('ram')) ?>" maxlength="60" placeholder="16 GB">
                        <?= $hint('ram') ?>
                    </div>
                    <div class="col-md-3">
                        <label class="form-label" for="product_storage">Storage</label>
                        <input class="form-control" id="product_storage" name="storage" value="<?= esc($value('storage')) ?>" maxlength="60" placeholder="512 GB SSD">
                        <?= $hint('storage') ?>
                    </div>
                    <div class="col-12">
                        <label class="form-label" for="product_os">Operating system</label>
                        <input class="form-control" id="product_os" name="operating_system" value="<?= esc($value('operating_system')) ?>" maxlength="120">
                        <?= $hint('operating_system') ?>
                    </div>
                </div>
            </div>

            <div class="app-card">
                <label class="form-label" for="product_description">Description</label>
                <textarea class="form-control" id="product_description" name="description" rows="5" maxlength="2000"><?= esc($value('description')) ?></textarea>
                <?= $hint('description') ?>
            </div>
            <div class="app-card mt-4">
                <h2 class="h5 fw-bold text-uppercase mb-1">Customer information</h2>
                <p class="text-muted small mb-4">Shown on the product page in the Shop. State only what is true for this item.</p>
                <div class="mb-3">
                    <label class="form-label" for="product_sale_condition">Condition sold as</label>
                    <select class="form-select" id="product_sale_condition" name="sale_condition">
                        <option value="">Not stated</option>
                        <?php foreach (['New', 'Used', 'Refurbished'] as $saleCondition): ?>
                            <option value="<?= $saleCondition ?>" <?= $value('sale_condition') === $saleCondition ? 'selected' : '' ?>><?= $saleCondition ?></option>
                        <?php endforeach; ?>
                    </select>
                    <div class="form-text">Never mark a used or refurbished item as New.</div>
                <?= $hint('sale_condition') ?>
                </div>
                <div class="mb-3">
                    <label class="form-label" for="product_warranty_terms">Warranty</label>
                    <input class="form-control" id="product_warranty_terms" name="warranty_terms" maxlength="255" value="<?= esc($value('warranty_terms')) ?>" placeholder="e.g. 1 year manufacturer warranty">
                <?= $hint('warranty_terms') ?>
                </div>
                <div>
                    <label class="form-label" for="product_safety_notes">Safety information</label>
                    <textarea class="form-control" id="product_safety_notes" name="safety_notes" rows="3" maxlength="2000"><?= esc($value('safety_notes')) ?></textarea>
                    <div class="form-text">Any safety requirements customers should know before buying.</div>
                <?= $hint('safety_notes') ?>
                </div>
            </div>
        </div>

        <div class="col-lg-4">
            <?= view('components/image-manager', [
                'images' => $images,
                'asset' => $asset,
                'note' => $unitCount > 1 ? 'Image changes are applied to all ' . $unitCount . ' units.' : '',
            ], ['saveData' => false]) ?>
        </div>
    </div>

    <div class="d-flex flex-wrap justify-content-end gap-2 mt-4">
        <a class="btn btn-light" href="<?= esc($listUrl, 'attr') ?>">Cancel</a>
        <button class="btn btn-primary" type="submit" data-busy-label="Saving…">Save changes</button>
    </div>
</form>
<?= $this->endSection() ?>
