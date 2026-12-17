<?php
/**
 * Delete button for one hardware item (Admin and Staff). Opens the shared confirmation dialog;
 * the server checks the role, CSRF token and assignments again before deleting anything.
 *
 * @var array  $asset  assets row (id, name, asset_tag)
 * @var string $size   'sm' for table rows, '' for page headers
 */
$size = $size ?? 'sm';
?>
<form
    class="d-inline"
    method="post"
    action="<?= site_url('assets/' . $asset['id'] . '/delete') ?>"
    data-confirm-title="Delete hardware?"
    data-confirm-message="Are you sure you want to delete this hardware item? <?= esc($asset['name'], 'attr') ?> (<?= esc($asset['asset_tag'], 'attr') ?>) and its photos will be permanently removed."
    data-confirm-button="Delete"
    data-confirm-variant="danger">
    <?= csrf_field() ?>
    <button class="btn btn-outline-danger <?= $size === 'sm' ? 'btn-sm' : '' ?>" type="submit" aria-label="Delete <?= esc($asset['name'], 'attr') ?>">
        <i class="bi bi-trash3" aria-hidden="true"></i>
        <span>Delete</span>
    </button>
</form>
