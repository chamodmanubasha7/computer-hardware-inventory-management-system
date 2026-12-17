<?php
/**
 * The stock dialog for Add, Remove, Update and the low-stock threshold, shared by the Stock page
 * and the Hardware tab. app.js fills it from the clicked row's [data-stock-product] attributes.
 * The server re-checks everything; this only guides the person entering it.
 */
$token = bin2hex(random_bytes(16));
$maxUnits = config('Inventory')->maxUnitsPerOperation;
$defaultThreshold = config('Inventory')->defaultLowStockThreshold;
$removalReasons = array_keys(\App\Libraries\StockLedger::REMOVAL_REASONS);
?>
<div class="modal fade" id="stockModal" tabindex="-1" aria-labelledby="stockModalTitle" aria-hidden="true">
    <div class="modal-dialog modal-dialog-centered">
        <div class="modal-content">
            <form method="post" action="<?= site_url('stock') ?>" data-base="<?= site_url('stock') ?>" data-stock-form data-submit-once data-max="<?= (int) $maxUnits ?>">
                <?= csrf_field() ?>
                <input type="hidden" name="op_token" value="<?= esc($token, 'attr') ?>">
                <div class="modal-header">
                    <h2 class="modal-title" id="stockModalTitle">Stock</h2>
                    <button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Close"></button>
                </div>
                <div class="modal-body">
                    <p class="stock-modal__product" data-stock-label></p>

                    <div data-stock-section="add remove">
                        <label class="form-label" for="stock_quantity">Quantity</label>
                        <div class="qty-input mb-3" data-qty>
                            <button type="button" data-qty-step="-1" aria-label="Decrease"><i class="bi bi-dash" aria-hidden="true"></i></button>
                            <input id="stock_quantity" type="number" name="quantity" value="1" min="1" max="<?= (int) $maxUnits ?>" step="1" inputmode="numeric">
                            <button type="button" data-qty-step="1" aria-label="Increase"><i class="bi bi-plus" aria-hidden="true"></i></button>
                        </div>
                    </div>

                    <div data-stock-section="adjust">
                        <label class="form-label" for="stock_new_quantity">New available quantity</label>
                        <div class="qty-input mb-3" data-qty>
                            <button type="button" data-qty-step="-1" aria-label="Decrease"><i class="bi bi-dash" aria-hidden="true"></i></button>
                            <input id="stock_new_quantity" type="number" name="new_quantity" value="0" min="0" step="1" inputmode="numeric">
                            <button type="button" data-qty-step="1" aria-label="Increase"><i class="bi bi-plus" aria-hidden="true"></i></button>
                        </div>
                    </div>

                    <div class="stock-preview" data-stock-section="add remove adjust" aria-live="polite">
                        <div><span>Current</span><strong data-preview-current>0</strong></div>
                        <div><span>Change</span><strong data-preview-change>0</strong></div>
                        <div><span>New stock</span><strong data-preview-new>0</strong></div>
                    </div>
                    <p class="small text-danger mt-2 mb-0" data-stock-error hidden></p>

                    <div class="mt-3" data-stock-section="add">
                        <label class="form-label" for="stock_add_reason">Reason *</label>
                        <input class="form-control mb-3" id="stock_add_reason" name="reason" maxlength="200" placeholder="e.g. New purchase, supplier delivery" data-stock-input="add">
                        <label class="form-label" for="stock_supplier_ref">Supplier reference</label>
                        <input class="form-control" id="stock_supplier_ref" name="supplier_reference" maxlength="120" placeholder="Optional: invoice or delivery note number" data-stock-input="add">
                        <p class="small text-muted mt-2 mb-0">New units copy the specifications, price and photos of the latest unit. Their asset tags are generated; add serial numbers from Edit Hardware.</p>
                    </div>

                    <div class="mt-3" data-stock-section="remove">
                        <label class="form-label" for="stock_remove_reason">Reason *</label>
                        <select class="form-select mb-3" id="stock_remove_reason" name="reason" data-stock-input="remove">
                            <?php foreach ($removalReasons as $reason): ?>
                                <option value="<?= esc($reason) ?>"><?= esc($reason) ?></option>
                            <?php endforeach; ?>
                        </select>
                        <label class="form-label" for="stock_remove_note">Details</label>
                        <input class="form-control" id="stock_remove_note" name="note" maxlength="150" placeholder="Required for Other" data-stock-input="remove">
                        <p class="small text-muted mt-2 mb-0">Only available units are removed. They are kept on record as Damaged (for that reason) or Retired; assigned and reserved units are never touched.</p>
                    </div>

                    <div class="mt-3" data-stock-section="adjust">
                        <label class="form-label" for="stock_adjust_reason">Reason *</label>
                        <input class="form-control" id="stock_adjust_reason" name="reason" maxlength="200" placeholder="e.g. Stock count correction" data-stock-input="adjust">
                    </div>

                    <div data-stock-section="threshold">
                        <label class="form-label" for="stock_threshold">Low-stock threshold</label>
                        <input class="form-control" id="stock_threshold" type="number" name="threshold" min="0" max="1000" step="1" placeholder="Default: <?= (int) $defaultThreshold ?>" data-stock-input="threshold">
                        <p class="small text-muted mt-2 mb-0">The product shows as Low stock when its available units are at or below this number. Leave empty to use the default (<?= (int) $defaultThreshold ?>).</p>
                    </div>
                </div>
                <div class="modal-footer">
                    <button type="button" class="btn btn-light" data-bs-dismiss="modal">Cancel</button>
                    <button type="submit" class="btn btn-primary" data-stock-submit data-busy-label="Saving…">Save</button>
                </div>
            </form>
        </div>
    </div>
</div>
