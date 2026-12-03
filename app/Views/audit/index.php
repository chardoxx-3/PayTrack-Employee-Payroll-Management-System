<?= $this->extend('layout/main') ?>

<?= $this->section('content') ?>
<div class="container-fluid py-3">
    <div class="d-flex justify-content-between align-items-center mb-3">
        <div>
            <h4 class="fw-bold mb-1"><i class="fas fa-clipboard-list me-2 text-primary"></i>Audit Trail</h4>
            <p class="text-muted small mb-0">Immutable activity log of payroll processing, period locks, deduction updates, DTR changes, and backups (latest 200 entries).</p>
        </div>
    </div>

    <div class="card border-0 shadow-sm p-3 mb-3 bg-light">
        <form action="/audit" method="get" class="row g-2 align-items-center">
            <div class="col-md-4">
                <select name="action" class="form-select border-0 shadow-sm" onchange="this.form.submit()">
                    <option value="">All Actions</option>
                    <?php foreach ($actions as $act): ?>
                        <option value="<?= esc($act) ?>" <?= ($action === $act) ? 'selected' : '' ?>><?= esc($act) ?></option>
                    <?php endforeach; ?>
                </select>
            </div>
            <div class="col-md-6">
                <div class="input-group shadow-sm">
                    <span class="input-group-text bg-white border-0"><i class="fas fa-search text-muted"></i></span>
                    <input type="text" name="search" class="form-control border-0" placeholder="Search user, period, employee, or details..." value="<?= esc($search) ?>">
                    <button type="submit" class="btn btn-outline-secondary border-0 bg-white">Filter</button>
                </div>
            </div>
            <div class="col-md-2 text-end">
                <a href="/audit" class="btn btn-outline-dark btn-sm w-100">Reset</a>
            </div>
        </form>
    </div>

    <div class="card border-0 shadow-sm">
        <div class="table-responsive">
            <table class="table table-sm table-hover align-middle mb-0">
                <thead class="table-dark small">
                    <tr>
                        <th class="ps-3" style="width: 155px;">TIMESTAMP</th>
                        <th style="width: 120px;">USER</th>
                        <th style="width: 170px;">ACTION</th>
                        <th style="width: 130px;">TARGET</th>
                        <th>DETAILS</th>
                    </tr>
                </thead>
                <tbody class="small">
                    <?php foreach ($logs as $log): ?>
                    <tr>
                        <td class="ps-3 font-monospace text-muted"><?= esc($log['created_at']) ?></td>
                        <td class="fw-bold"><?= esc($log['username'] ?? 'system') ?></td>
                        <td><span class="badge bg-secondary"><?= esc($log['action']) ?></span></td>
                        <td class="text-muted"><?= esc(trim(($log['entity_type'] ?? '') . ($log['entity_id'] ? ' #' . $log['entity_id'] : ''))) ?></td>
                        <td><?= esc($log['details'] ?? '') ?></td>
                    </tr>
                    <?php endforeach; ?>
                    <?php if (empty($logs)): ?>
                    <tr><td colspan="5" class="text-center text-muted py-4">No audit log entries recorded yet.</td></tr>
                    <?php endif; ?>
                </tbody>
            </table>
        </div>
    </div>
</div>
<?= $this->endSection() ?>
