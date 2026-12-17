<?= $this->extend('layouts/main') ?>
<?= $this->section('content') ?>
<div class="page-heading">
    <div>
        <div class="page-kicker">CATEGORY SETUP</div>
        <h1>EDIT CATEGORY.</h1>
        <p>Update the category name and description.</p>
    </div>
    <div class="page-heading__actions">
        <a class="btn btn-light" href="<?= site_url('categories') ?>">CANCEL</a>
    </div>
</div>

<div class="row justify-content-center">
    <div class="col-lg-7">
        <form class="app-card" method="post" action="<?= site_url('categories/' . $category['id'] . '/update') ?>">
            <?= csrf_field() ?>
            <div class="mb-3">
                <label class="form-label" for="edit_cat_name">Category name *</label>
                <input class="form-control" id="edit_cat_name" name="name" value="<?= esc(old('name', $category['name'])) ?>" required>
            </div>
            <div class="mb-4">
                <label class="form-label" for="edit_cat_description">Description</label>
                <textarea class="form-control" id="edit_cat_description" name="description" rows="5"><?= esc(old('description', $category['description'])) ?></textarea>
            </div>
            <div class="d-flex flex-wrap justify-content-end gap-2">
                <a class="btn btn-light" href="<?= site_url('categories') ?>">Cancel</a>
                <button class="btn btn-primary" type="submit">Save changes</button>
            </div>
        </form>
    </div>
</div>
<?= $this->endSection() ?>
