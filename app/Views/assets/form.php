<?= $this->extend('layouts/main') ?>
<?= $this->section('content') ?>
<?php $value = static function (string $key, $default = '') use ($asset) { return old($key, $asset[$key] ?? $default); }; ?>
<div class="page-heading">
    <div>
        <div class="page-kicker"><?= $isEdit ? 'UPDATE RECORD' : 'NEW RECORD' ?></div>
        <h1><?= $isEdit ? 'EDIT HARDWARE.' : 'ADD HARDWARE.' ?></h1>
        <p><?= $isEdit ? 'Keep this asset record accurate and complete.' : 'Create a complete, searchable hardware record.' ?></p>
    </div>
    <div class="page-heading__actions">
        <a class="btn btn-light" href="<?= site_url('assets') ?>">CANCEL</a>
    </div>
</div>

<form method="post" action="<?= $isEdit ? site_url('assets/' . $asset['id'] . '/update') : site_url('assets') ?>" enctype="multipart/form-data" data-asset-form>
    <?= csrf_field() ?>
    <div class="row g-4">
        <div class="col-lg-8">
            <div class="app-card mb-4">
                <h2 class="h5 fw-bold text-uppercase mb-1">Basic information</h2>
                <p class="text-muted small mb-4">Identify the hardware and its category.</p>
                <div class="row g-3">
                    <div class="col-md-4">
                        <label class="form-label" for="asset_tag">Asset tag *</label>
                        <input class="form-control" id="asset_tag" name="asset_tag" value="<?= esc($value('asset_tag')) ?>" placeholder="IT-LAP-001" required>
                    </div>
                    <div class="col-md-5">
                        <label class="form-label" for="asset_name">Hardware name *</label>
                        <input class="form-control" id="asset_name" name="name" value="<?= esc($value('name')) ?>" required>
                    </div>
                    <div class="col-md-3">
                        <label class="form-label" for="asset_category">Category *</label>
                        <select class="form-select" id="asset_category" name="category_id" required>
                            <option value="">Choose</option>
                            <?php foreach ($categories as $category): ?>
                                <option value="<?= $category['id'] ?>" <?= (string) $value('category_id') === (string) $category['id'] ? 'selected' : '' ?>><?= esc($category['name']) ?></option>
                            <?php endforeach; ?>
                        </select>
                    </div>
                    <div class="col-md-4">
                        <label class="form-label" for="asset_brand">Brand</label>
                        <input class="form-control" id="asset_brand" name="brand" value="<?= esc($value('brand')) ?>">
                    </div>
                    <div class="col-md-4">
                        <label class="form-label" for="asset_model">Model</label>
                        <input class="form-control" id="asset_model" name="model" value="<?= esc($value('model')) ?>">
                    </div>
                    <div class="col-md-4">
                        <label class="form-label" for="asset_serial">Serial number</label>
                        <input class="form-control" id="asset_serial" name="serial_number" value="<?= esc($value('serial_number')) ?>">
                    </div>
                </div>
            </div>

            <div class="app-card mb-4">
                <h2 class="h5 fw-bold text-uppercase mb-1">Hardware specifications</h2>
                <p class="text-muted small mb-4">Record the technical details that matter to your team.</p>
                <div class="row g-3">
                    <div class="col-md-6">
                        <label class="form-label" for="asset_processor">Processor</label>
                        <input class="form-control" id="asset_processor" name="processor" value="<?= esc($value('processor')) ?>">
                    </div>
                    <div class="col-md-3">
                        <label class="form-label" for="asset_ram">RAM</label>
                        <input class="form-control" id="asset_ram" name="ram" value="<?= esc($value('ram')) ?>" placeholder="16 GB">
                    </div>
                    <div class="col-md-3">
                        <label class="form-label" for="asset_storage">Storage</label>
                        <input class="form-control" id="asset_storage" name="storage" value="<?= esc($value('storage')) ?>" placeholder="512 GB SSD">
                    </div>
                    <div class="col-12">
                        <label class="form-label" for="asset_os">Operating system</label>
                        <input class="form-control" id="asset_os" name="operating_system" value="<?= esc($value('operating_system')) ?>">
                    </div>
                </div>
            </div>

            <div class="app-card">
                <h2 class="h5 fw-bold text-uppercase mb-1">Purchase and warranty</h2>
                <p class="text-muted small mb-4">Keep ownership and lifecycle information current.</p>
                <div class="row g-3">
                    <div class="col-md-4">
                        <label class="form-label" for="asset_purchase_date">Purchase date</label>
                        <input class="form-control" id="asset_purchase_date" type="date" name="purchase_date" value="<?= esc($value('purchase_date')) ?>">
                    </div>
                    <div class="col-md-4">
                        <label class="form-label" for="asset_purchase_cost">Purchase cost</label>
                        <input class="form-control" id="asset_purchase_cost" type="number" min="0" step="0.01" name="purchase_cost" value="<?= esc($value('purchase_cost')) ?>">
                    </div>
                    <div class="col-md-4">
                        <label class="form-label" for="asset_supplier">Supplier</label>
                        <input class="form-control" id="asset_supplier" name="supplier" value="<?= esc($value('supplier')) ?>">
                    </div>
                    <div class="col-md-6">
                        <label class="form-label" for="asset_warranty">Warranty expiry</label>
                        <input class="form-control" id="asset_warranty" type="date" name="warranty_expiry" value="<?= esc($value('warranty_expiry')) ?>">
                    </div>
                    <div class="col-md-6">
                        <label class="form-label" for="asset_sale_price">Selling price (<?= esc(config('Store')->currency) ?>)</label>
                        <input class="form-control" id="asset_sale_price" type="number" min="0" step="0.01" name="sale_price" value="<?= esc($value('sale_price')) ?>" aria-describedby="asset_sale_price_help">
                        <div class="form-text" id="asset_sale_price_help">Shown in the Shop. Leave empty if this item is not for sale online.</div>
                    </div>
                </div>
            </div>
        </div>

        <div class="col-lg-4">
            <div class="app-card mb-4">
                <h2 class="h5 fw-bold text-uppercase mb-1">Status and location</h2>
                <p class="text-muted small mb-4">Where the asset is and how it is being used.</p>
                <div class="mb-3">
                    <label class="form-label" for="asset_status">Status *</label>
                    <select class="form-select" id="asset_status" name="status" required>
                        <?php foreach (\App\Models\AssetModel::STATUSES as $status): ?>
                            <option value="<?= esc($status) ?>" <?= $value('status', 'Available') === $status ? 'selected' : '' ?>><?= esc($status) ?></option>
                        <?php endforeach; ?>
                    </select>
                </div>
                <div class="mb-3">
                    <label class="form-label" for="asset_condition">Condition *</label>
                    <select class="form-select" id="asset_condition" name="condition" required>
                        <?php foreach (['Excellent', 'Good', 'Fair', 'Damaged'] as $condition): ?>
                            <option value="<?= esc($condition) ?>" <?= $value('condition', 'Good') === $condition ? 'selected' : '' ?>><?= esc($condition) ?></option>
                        <?php endforeach; ?>
                    </select>
                </div>
                <div class="mb-3">
                    <label class="form-label" for="asset_location">Location</label>
                    <input class="form-control" id="asset_location" name="location" value="<?= esc($value('location')) ?>">
                </div>
                <div>
                    <label class="form-label" for="asset_assigned_to">Assigned to</label>
                    <input class="form-control" id="asset_assigned_to" name="assigned_to" value="<?= esc($value('assigned_to')) ?>">
                </div>
            </div>

            <?= view('components/image-manager', ['images' => $images ?? [], 'asset' => $asset], ['saveData' => false]) ?>

            <div class="app-card">
                <div class="mb-3">
                    <label class="form-label" for="asset_description">Description</label>
                    <textarea class="form-control" id="asset_description" name="description" rows="4"><?= esc($value('description')) ?></textarea>
                </div>
                <div>
                    <label class="form-label" for="asset_notes">Notes</label>
                    <textarea class="form-control" id="asset_notes" name="notes" rows="4"><?= esc($value('notes')) ?></textarea>
                </div>
            </div>
            <div class="app-card mt-4">
                <h2 class="h5 fw-bold text-uppercase mb-1">Customer information</h2>
                <p class="text-muted small mb-4">Shown on the product page in the Shop. State only what is true for this item.</p>
                <div class="mb-3">
                    <label class="form-label" for="asset_sale_condition">Condition sold as</label>
                    <select class="form-select" id="asset_sale_condition" name="sale_condition">
                        <option value="">Not stated</option>
                        <?php foreach (['New', 'Used', 'Refurbished'] as $saleCondition): ?>
                            <option value="<?= $saleCondition ?>" <?= $value('sale_condition') === $saleCondition ? 'selected' : '' ?>><?= $saleCondition ?></option>
                        <?php endforeach; ?>
                    </select>
                    <div class="form-text">Never mark a used or refurbished item as New.</div>
                </div>
                <div class="mb-3">
                    <label class="form-label" for="asset_warranty_terms">Warranty</label>
                    <input class="form-control" id="asset_warranty_terms" name="warranty_terms" maxlength="255" value="<?= esc($value('warranty_terms')) ?>" placeholder="e.g. 1 year manufacturer warranty">
                </div>
                <div>
                    <label class="form-label" for="asset_safety_notes">Safety information</label>
                    <textarea class="form-control" id="asset_safety_notes" name="safety_notes" rows="3" maxlength="2000"><?= esc($value('safety_notes')) ?></textarea>
                    <div class="form-text">Any safety requirements customers should know before buying.</div>
                </div>
            </div>
        </div>
    </div>

    <div class="d-flex flex-wrap justify-content-end gap-2 mt-4">
        <a class="btn btn-light" href="<?= site_url('assets') ?>">Cancel</a>
        <button class="btn btn-primary" type="submit" data-busy-label="<?= $isEdit ? 'Saving…' : 'Creating…' ?>"><?= $isEdit ? 'Save changes' : 'Create hardware' ?></button>
    </div>
</form>
<?= $this->endSection() ?>
