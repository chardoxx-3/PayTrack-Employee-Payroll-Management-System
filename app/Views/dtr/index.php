<?= $this->extend('layout/main') ?>

<?= $this->section('content') ?>
<div class="container-fluid py-4">
    <div class="d-flex flex-wrap justify-content-between align-items-center gap-2 mb-4">
        <div>
            <h4 class="fw-bold mb-1">
                Job Order (J.O.) Daily Time Record
                <?php if (!empty($is_locked)): ?>
                    <span class="badge bg-danger ms-2 fs-6"><i class="fas fa-lock me-1"></i>LOCKED</span>
                <?php else: ?>
                    <span class="badge bg-secondary ms-2 fs-6">DRAFT</span>
                <?php endif; ?>
            </h4>
            <p class="text-muted small mb-0">
                Period: <strong><?= esc($period_label) ?></strong> — Standard 8-hr shift (08:00–12:00 / 13:00–17:00), exact per-day / per-minute / per-second calculation.
            </p>
        </div>
        <div class="d-flex gap-2">
            <a href="/employee/create-jo" class="btn btn-warning btn-sm text-dark fw-bold"><i class="fas fa-user-plus me-1"></i> Add J.O.</a>
            <a href="/payroll?period=<?= esc($period) ?>" class="btn btn-outline-dark btn-sm"><i class="fas fa-wallet me-1"></i> Payroll</a>
        </div>
    </div>

    <div class="card border-0 shadow-sm p-3 mb-4 bg-light">
        <form action="/dtr" method="get" class="row g-2 align-items-center">
            <div class="col-md-3">
                <input type="month" name="period" class="form-control border-0 shadow-sm" value="<?= esc($period) ?>" onchange="this.form.submit()">
            </div>
            <div class="col-md-4">
                <select name="office_id" class="form-select border-0 shadow-sm" onchange="this.form.submit()">
                    <option value="">All Offices</option>
                    <?php foreach ($offices as $office): ?>
                        <option value="<?= $office['id'] ?>" <?= ((string) ($office_id ?? '') === (string) $office['id']) ? 'selected' : '' ?>><?= esc($office['office_name']) ?></option>
                    <?php endforeach; ?>
                </select>
            </div>
            <div class="col-md-5">
                <div class="input-group shadow-sm">
                    <span class="input-group-text bg-white border-0"><i class="fas fa-search text-muted"></i></span>
                    <input type="text" name="search" class="form-control border-0" placeholder="Search J.O. name or ID..." value="<?= esc($search ?? '') ?>">
                    <button type="submit" class="btn btn-outline-secondary border-0 bg-white">Filter</button>
                </div>
            </div>
        </form>
    </div>

    <div class="table-responsive">
        <table class="table table-hover bg-white shadow-sm align-middle">
            <thead class="table-dark small">
                <tr>
                    <th class="text-center" style="width: 45px;">NO.</th>
                    <th>J.O. EMPLOYEE</th>
                    <th>OFFICE</th>
                    <th class="text-end">DAILY RATE</th>
                    <th class="text-center">TIME RENDERED</th>
                    <th class="text-center">LATE / UNDERTIME</th>
                    <th class="text-end">LATE / UT DEDUCT</th>
                    <th class="text-end">1ST / 2ND HALF</th>
                    <th class="text-end">EARNED PAY</th>
                    <th class="text-end pe-3">ACTION</th>
                </tr>
            </thead>
            <tbody>
                <?php $no = 1; foreach ($employees as $emp): $s = $emp['summary']; ?>
                <tr>
                    <td class="text-center"><?= $no++ ?></td>
                    <td>
                        <div class="fw-bold"><?= esc($emp['full_name']) ?></div>
                        <small class="text-muted font-monospace"><?= esc($emp['employee_id']) ?> · <?= esc($emp['position']) ?></small>
                    </td>
                    <td class="small text-muted"><?= esc($emp['office_name'] ?? '—') ?></td>
                    <td class="text-end fw-semibold">₱<?= number_format($s['daily_rate'], 2) ?></td>
                    <td class="text-center font-monospace small">
                        <span class="fw-bold text-primary"><?= esc($s['rendered_formatted']) ?></span>
                        <div class="text-muted" style="font-size:0.72rem;"><?= number_format($s['rendered_days_equivalent'], 4) ?> day(s)</div>
                    </td>
                    <td class="text-center font-monospace small">
                        <span class="<?= ($s['late_seconds'] + $s['undertime_seconds']) > 0 ? 'text-danger fw-bold' : 'text-muted' ?>">
                            L: <?= esc($s['late_formatted']) ?><br>UT: <?= esc($s['undertime_formatted']) ?>
                        </span>
                    </td>
                    <td class="text-end text-danger small">
                        ₱<?= number_format($s['late_deduction'] + $s['undertime_deduction'], 2) ?>
                    </td>
                    <td class="text-end small text-muted">
                        1st: ₱<?= number_format($s['first_quincena_earned'], 2) ?><br>
                        2nd: ₱<?= number_format($s['second_quincena_earned'], 2) ?>
                    </td>
                    <td class="text-end fw-bold text-success">₱<?= number_format($s['gross_earned'], 2) ?></td>
                    <td class="text-end pe-3 text-nowrap">
                        <a href="/dtr/manage/<?= $emp['id'] ?>?period=<?= esc($period) ?>" class="btn btn-primary btn-sm">
                            <i class="fas fa-clock me-1"></i> <?= !empty($is_locked) ? 'View DTR' : 'Encode DTR' ?>
                        </a>
                        <a href="/dtr/print/<?= $emp['id'] ?>?period=<?= esc($period) ?>" class="btn btn-outline-secondary btn-sm" target="_blank" title="Print DTR">
                            <i class="fas fa-print"></i>
                        </a>
                    </td>
                </tr>
                <?php endforeach; ?>
                <?php if (empty($employees)): ?>
                    <tr><td colspan="10" class="text-center text-muted py-4">No active Job Order employees found. Add one via <strong>+ Add J.O.</strong></td></tr>
                <?php endif; ?>
            </tbody>
        </table>
    </div>
</div>
<?= $this->endSection() ?>
