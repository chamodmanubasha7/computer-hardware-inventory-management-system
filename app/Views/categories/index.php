<?= $this->extend('layouts/main') ?>
<?= $this->section('content') ?>
<?php $isAdmin = session()->get('role') === 'admin'; ?>
<div class="page-heading">
    <div>
        <div class="page-kicker">INVENTORY SETUP</div>
        <h1>HARDWARE CATEGORIES.</h1>
        <p>Organize hardware records with clear, reusable categories.</p>
    </div>
</div>

<div class="row g-4">
    <?php if ($isAdmin): ?>
        <div class="col-lg-4">
            <div class="app-card">
                <h2 class="h5 fw-bold text-uppercase mb-1">Add category</h2>
                <p class="text-muted small mb-4">Create a category for future hardware records.</p>
                <form method="post" action="<?= site_url('categories') ?>">
                    <?= csrf_field() ?>
                    <div class="mb-3">
                        <label class="form-label" for="cat_name">Category name *</label>
                        <input class="form-control" id="cat_name" name="name" value="<?= esc(old('name')) ?>" required>
                    </div>
                    <div class="mb-4">
                        <label class="form-label" for="cat_description">Description</label>
                        <textarea class="form-control" id="cat_description" name="description" rows="4"><?= esc(old('description')) ?></textarea>
                    </div>
                    <button class="btn btn-primary w-100" type="submit">Create category</button>
                </form>
            </div>
        </div>
    <?php endif; ?>

    <div class="<?= $isAdmin ? 'col-lg-8' : 'col-12' ?>">
        <div class="app-card">
            <div class="d-flex justify-content-between align-items-center mb-4">
                <div>
                    <h2 class="h5 fw-bold text-uppercase mb-1">All categories</h2>
                    <p class="text-muted small mb-0"><?= count($categories) ?> categor<?= count($categories) === 1 ? 'y' : 'ies' ?></p>
                </div>
            </div>
            <?php if (empty($categories)): ?>
                <div class="empty-state empty-state--compact">
                    <i class="bi bi-tags" aria-hidden="true"></i>
                    <p class="text-muted mb-0">No categories created yet.</p>
                </div>
            <?php else: ?>
                <div class="table-shell">
                    <table class="table align-middle">
                        <thead>
                            <tr>
                                <th>Category</th>
                                <th>Description</th>
                                <th>Hardware</th>
                                <?php if ($isAdmin): ?><th class="text-end">Actions</th><?php endif; ?>
                            </tr>
                        </thead>
                        <tbody>
                        <?php foreach ($categories as $category): ?>
                            <tr>
                                <td class="fw-semibold text-nowrap"><?= esc($category['name']) ?></td>
                                <td><?= esc($category['description'] ?: '—') ?></td>
                                <td><span class="badge text-bg-light"><?= (int) $category['asset_count'] ?></span></td>
                                <?php if ($isAdmin): ?>
                                    <td class="text-end">
                                        <div class="table-actions">
                                            <a class="btn btn-light btn-sm" href="<?= site_url('categories/' . $category['id'] . '/edit') ?>">Edit</a>
                                            <form
                                                class="d-inline"
                                                method="post"
                                                action="<?= site_url('categories/' . $category['id'] . '/delete') ?>"
                                                data-confirm-title="Delete Category"
                                                data-confirm-message="Delete the category <?= esc($category['name'], 'attr') ?>?"
                                                data-confirm-button="Delete"
                                                data-confirm-variant="danger">
                                                <?= csrf_field() ?>
                                                <button class="btn btn-light btn-sm text-danger" type="submit" <?= (int) $category['asset_count'] > 0 ? 'disabled title="Category is in use"' : '' ?>>Delete</button>
                                            </form>
                                        </div>
                                    </td>
                                <?php endif; ?>
                            </tr>
                        <?php endforeach; ?>
                        </tbody>
                    </table>
                </div>
            <?php endif; ?>
        </div>
    </div>
</div>
<?= $this->endSection() ?>
