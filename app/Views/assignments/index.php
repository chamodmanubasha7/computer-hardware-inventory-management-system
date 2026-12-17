<?= $this->extend('layouts/main') ?>
<?= $this->section('content') ?>
<div class="page-heading">
    <div>
        <div class="page-kicker">ALLOCATION</div>
        <h1>HARDWARE ASSIGNMENTS.</h1>
        <p>Assign available hardware to users and maintain a complete return history.</p>
    </div>
</div>

<div class="app-card mb-4">
    <h2 class="h5 fw-bold text-uppercase mb-1">Assign hardware</h2>
    <p class="text-muted small mb-4">Only hardware currently marked Available can be assigned.</p>
    <form method="post" action="<?= site_url('assignments') ?>" class="row g-3">
        <?= csrf_field() ?>
        <div class="col-md-4">
            <label class="form-label" for="assign_asset_id">Available hardware *</label>
            <select class="form-select" id="assign_asset_id" name="asset_id" required>
                <option value="">Choose hardware</option>
                <?php foreach ($assets as $asset): ?>
                    <option value="<?= $asset['id'] ?>" <?= (string) old('asset_id') === (string) $asset['id'] ? 'selected' : '' ?>><?= esc($asset['asset_tag'] . ' · ' . $asset['name']) ?></option>
                <?php endforeach; ?>
            </select>
        </div>
        <div class="col-md-4">
            <label class="form-label" for="assign_user_id">Assigned user *</label>
            <select class="form-select" id="assign_user_id" name="user_id" required>
                <option value="">Choose user</option>
                <?php foreach ($users as $user): ?>
                    <option value="<?= $user['id'] ?>" <?= (string) old('user_id') === (string) $user['id'] ? 'selected' : '' ?>><?= esc($user['name'] . ' · ' . $user['email']) ?></option>
                <?php endforeach; ?>
            </select>
        </div>
        <div class="col-md-4">
            <label class="form-label" for="assigned_date">Assigned date *</label>
            <input type="datetime-local" class="form-control" id="assigned_date" name="assigned_date" value="<?= esc(old('assigned_date', date('Y-m-d\TH:i'))) ?>" required>
        </div>
        <div class="col-md-4">
            <label class="form-label" for="expected_return_date">Expected return date</label>
            <input type="datetime-local" class="form-control" id="expected_return_date" name="expected_return_date" value="<?= esc(old('expected_return_date')) ?>">
        </div>
        <div class="col-md-8">
            <label class="form-label" for="assign_notes">Notes</label>
            <input class="form-control" id="assign_notes" name="notes" value="<?= esc(old('notes')) ?>" placeholder="Purpose or allocation notes">
        </div>
        <div class="col-12 d-flex justify-content-end pt-2">
            <button class="btn btn-primary" type="submit">Assign hardware</button>
        </div>
    </form>
</div>

<div class="app-card" id="assignment-history">
    <div class="d-flex justify-content-between align-items-center mb-4">
        <div>
            <h2 class="h5 fw-bold text-uppercase mb-1">Assignment &amp; return history</h2>
            <p class="text-muted small mb-0"><?= count($assignments) ?> record<?= count($assignments) === 1 ? '' : 's' ?></p>
        </div>
    </div>
    <?php if (empty($assignments)): ?>
        <div class="empty-state empty-state--compact">
            <i class="bi bi-arrow-left-right" aria-hidden="true"></i>
            <p class="text-muted mb-0">No hardware assignments have been recorded yet.</p>
        </div>
    <?php else: ?>
        <div class="table-shell">
            <table class="table align-middle">
                <thead>
                    <tr>
                        <th>Hardware</th>
                        <th>User</th>
                        <th>Assigned</th>
                        <th>Expected return</th>
                        <th>Status</th>
                        <th class="text-end">Action</th>
                    </tr>
                </thead>
                <tbody>
                <?php foreach ($assignments as $assignment): ?>
                    <tr>
                        <td>
                            <div class="fw-semibold"><?= esc($assignment['asset_tag']) ?></div>
                            <div class="small text-muted"><?= esc($assignment['asset_name']) ?></div>
                        </td>
                        <td>
                            <div><?= esc($assignment['user_name']) ?></div>
                            <div class="small text-muted"><?= esc($assignment['user_email']) ?></div>
                        </td>
                        <td class="text-nowrap small"><?= esc($assignment['assigned_date']) ?></td>
                        <td class="text-nowrap small"><?= esc($assignment['expected_return_date'] ?: '—') ?></td>
                        <td>
                            <span class="status-pill">
                                <span class="status-dot <?= $assignment['assignment_status'] === 'Assigned' ? 'assigned' : 'available' ?>"></span>
                                <span><?= esc($assignment['assignment_status']) ?></span>
                            </span>
                        </td>
                        <td class="text-end text-nowrap">
                            <?php if ($assignment['assignment_status'] === 'Assigned'): ?>
                                <form
                                    class="d-inline-flex align-items-center gap-2"
                                    method="post"
                                    action="<?= site_url('assignments/' . $assignment['id'] . '/return') ?>"
                                    data-confirm-title="Record Hardware Return"
                                    data-confirm-message="Confirm return of <?= esc($assignment['asset_tag'], 'attr') ?> from <?= esc($assignment['user_name'], 'attr') ?>?"
                                    data-confirm-button="Record Return">
                                    <?= csrf_field() ?>
                                    <label class="visually-hidden" for="return_status_<?= (int) $assignment['id'] ?>">Condition on return</label>
                                    <select class="form-select form-select-sm w-auto" id="return_status_<?= (int) $assignment['id'] ?>" name="return_status" title="Hardware status after return">
                                        <option value="Available">Passed inspection</option>
                                        <option value="Under Maintenance">Needs maintenance</option>
                                        <option value="Damaged">Damaged</option>
                                    </select>
                                    <button class="btn btn-light btn-sm" type="submit">Record return</button>
                                </form>
                            <?php else: ?>
                                <span class="small text-muted">Returned <?= esc($assignment['actual_return_date'] ?: '') ?></span>
                            <?php endif; ?>
                        </td>
                    </tr>
                <?php endforeach; ?>
                </tbody>
            </table>
        </div>
    <?php endif; ?>
</div>
<?= $this->endSection() ?>
