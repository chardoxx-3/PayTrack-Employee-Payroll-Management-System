<?= $this->extend('layout/main') ?>

<?= $this->section('content') ?>
<div class="container-fluid py-4">
    <div class="d-flex flex-wrap justify-content-between align-items-center gap-2 mb-3">
        <div>
            <nav aria-label="breadcrumb" class="mb-1">
                <ol class="breadcrumb mb-0 small">
                    <li class="breadcrumb-item"><a href="/dtr?period=<?= esc($period) ?>">JO DTR</a></li>
                    <li class="breadcrumb-item active"><?= esc($employee['full_name']) ?></li>
                </ol>
            </nav>
            <h4 class="fw-bold mb-0">
                <?= esc($employee['full_name']) ?>
                <span class="badge bg-warning text-dark ms-2 fs-6">J.O.</span>
                <?php if (!empty($is_locked)): ?>
                    <span class="badge bg-danger ms-1 fs-6"><i class="fas fa-lock me-1"></i>LOCKED</span>
                <?php endif; ?>
            </h4>
            <p class="text-muted small mb-0">
                <?= esc($employee['employee_id']) ?> · <?= esc($employee['position']) ?> · <?= esc($employee['office_name'] ?? '—') ?> · Period: <strong><?= esc($period_label) ?></strong>
            </p>
        </div>
        <div class="d-flex flex-wrap gap-2 align-items-center">
            <form action="/dtr/manage/<?= $employee['id'] ?>" method="get" class="d-inline">
                <input type="month" name="period" class="form-control form-control-sm" value="<?= esc($period) ?>" onchange="this.form.submit()">
            </form>
            <a href="/dtr/print/<?= $employee['id'] ?>?period=<?= esc($period) ?>" target="_blank" class="btn btn-outline-secondary btn-sm">
                <i class="fas fa-print me-1"></i> Print DTR
            </a>
            <a href="/dtr?period=<?= esc($period) ?>" class="btn btn-outline-dark btn-sm">Back</a>
        </div>
    </div>

    <!-- Rate Breakdown & Live Summary Strip -->
    <div class="card border-0 shadow-sm mb-3" style="background: linear-gradient(135deg, var(--navy-800) 0%, var(--navy-700) 100%); color: #fff;">
        <div class="card-body py-3 px-4">
            <div class="row g-3 text-center text-md-start align-items-center">
                <div class="col-6 col-md-3">
                    <div class="small text-light opacity-75">RATES (8h / 480m / 28,800s)</div>
                    <div class="fw-bold">₱<?= number_format($rates['daily_rate'], 2) ?> / day</div>
                    <div class="small font-monospace opacity-75" style="font-size:0.74rem;">
                        ₱<?= number_format($rates['hourly_rate'], 4) ?>/hr · ₱<?= number_format($rates['per_minute_rate'], 4) ?>/min · ₱<?= number_format($rates['per_second_rate'], 6) ?>/sec
                    </div>
                </div>
                <div class="col-6 col-md-3">
                    <div class="small text-light opacity-75">TOTAL RENDERED</div>
                    <div class="fw-bold fs-5 font-monospace" id="sumRendered"><?= esc($summary['rendered_formatted']) ?></div>
                    <div class="small opacity-75" id="sumDaysEq"><?= number_format($summary['rendered_days_equivalent'], 4) ?> equivalent day(s)</div>
                </div>
                <div class="col-6 col-md-3">
                    <div class="small text-light opacity-75">TOTAL LATE / UNDERTIME</div>
                    <div class="fw-bold font-monospace text-warning" id="sumLateUt">L: <?= esc($summary['late_formatted']) ?> · UT: <?= esc($summary['undertime_formatted']) ?></div>
                    <div class="small text-danger bg-white px-2 d-inline-block mt-1 fw-bold" id="sumLateDeduct">Deduct: ₱<?= number_format($summary['late_deduction'] + $summary['undertime_deduction'], 2) ?></div>
                </div>
                <div class="col-6 col-md-3">
                    <div class="small text-light opacity-75">COMPUTED EARNED PAY</div>
                    <div class="fw-bold fs-4" style="color: #4ade80;" id="sumEarned">₱<?= number_format($summary['gross_earned'], 2) ?></div>
                    <div class="small opacity-75" id="sumQuincena">1st: ₱<?= number_format($summary['first_quincena_earned'], 2) ?> · 2nd: ₱<?= number_format($summary['second_quincena_earned'], 2) ?></div>
                </div>
            </div>
        </div>
    </div>

    <?php if (!empty($is_locked)): ?>
        <div class="alert alert-warning small">
            <i class="fas fa-lock me-1"></i> Period <strong><?= esc($period) ?></strong> is locked. Unlock the period in Payroll to edit this DTR.
        </div>
    <?php endif; ?>

    <?php if (empty($is_locked)): ?>
    <div class="card border-0 shadow-sm mb-3 bg-light">
        <div class="card-body py-2 px-3">
            <form action="/dtr/import" method="post" enctype="multipart/form-data" data-loading="true" class="row g-2 align-items-center">
                <?= csrf_field() ?>
                <input type="hidden" name="employee_id" value="<?= $employee['id'] ?>">
                <input type="hidden" name="period" value="<?= esc($period) ?>">
                <div class="col-md-5 small text-muted">
                    <i class="fas fa-file-upload text-primary me-1"></i>
                    <strong>Biometric DTR Import (.csv / .xlsx):</strong> columns <code>Date, AM In, AM Out, PM In, PM Out[, Remarks]</code> or raw punch timestamps.
                </div>
                <div class="col-md-5">
                    <input type="file" name="dtr_file" accept=".csv,.txt,.xlsx,.xls" class="form-control form-control-sm" required>
                </div>
                <div class="col-md-2 d-grid">
                    <button type="submit" class="btn btn-primary btn-sm fw-bold">
                        <i class="fas fa-upload me-1"></i> Import Logs
                    </button>
                </div>
            </form>
        </div>
    </div>
    <?php endif; ?>

    <form action="/dtr/save" method="post" id="dtrForm">
        <?= csrf_field() ?>
        <input type="hidden" name="employee_id" value="<?= $employee['id'] ?>">
        <input type="hidden" name="period" value="<?= esc($period) ?>">

        <?php if (empty($is_locked)): ?>
        <div class="d-flex flex-wrap justify-content-between align-items-center gap-2 mb-2">
            <div class="d-flex gap-2">
                <button type="button" class="btn btn-outline-primary btn-sm" onclick="fillWeekdays()">
                    <i class="fas fa-magic me-1"></i> Fill Weekdays (08:00–12:00 / 13:00–17:00)
                </button>
                <button type="button" class="btn btn-outline-danger btn-sm" onclick="clearAllDays()">
                    <i class="fas fa-eraser me-1"></i> Clear All
                </button>
            </div>
            <button type="submit" class="btn btn-success btn-sm px-4 fw-bold">
                <i class="fas fa-save me-1"></i> Save DTR &amp; Update Payroll
            </button>
        </div>
        <?php endif; ?>

        <div class="table-responsive">
            <table class="table table-sm table-bordered bg-white align-middle mb-3" id="dtrTable">
                <thead class="table-dark small text-center" style="position: sticky; top: 0; z-index: 3;">
                    <tr>
                        <th style="width: 115px;">DATE</th>
                        <th>AM IN</th>
                        <th>AM OUT</th>
                        <th>PM IN</th>
                        <th>PM OUT</th>
                        <th style="width: 120px;">RENDERED</th>
                        <th style="width: 105px;">LATE</th>
                        <th style="width: 105px;">UNDERTIME</th>
                        <th style="width: 95px;">DAY PAY</th>
                        <th>REMARKS</th>
                    </tr>
                </thead>
                <tbody>
                    <?php foreach ($calendar as $row): $disabled = !empty($is_locked) ? 'disabled' : ''; ?>
                    <tr class="dtr-row <?= $row['is_weekend'] ? 'table-light text-muted' : '' ?>"
                        data-day="<?= $row['day'] ?>"
                        data-weekend="<?= $row['is_weekend'] ? '1' : '0' ?>">
                        <td class="small fw-semibold text-nowrap px-2">
                            <?= sprintf('%02d', $row['day']) ?> <span class="text-muted">(<?= esc($row['dow']) ?>)</span>
                        </td>
                        <td><input type="time" step="1" name="days[<?= esc($row['work_date']) ?>][am_in]" value="<?= esc($row['am_in']) ?>" class="form-control form-control-sm dtr-time am-in" <?= $disabled ?>></td>
                        <td><input type="time" step="1" name="days[<?= esc($row['work_date']) ?>][am_out]" value="<?= esc($row['am_out']) ?>" class="form-control form-control-sm dtr-time am-out" <?= $disabled ?>></td>
                        <td><input type="time" step="1" name="days[<?= esc($row['work_date']) ?>][pm_in]" value="<?= esc($row['pm_in']) ?>" class="form-control form-control-sm dtr-time pm-in" <?= $disabled ?>></td>
                        <td><input type="time" step="1" name="days[<?= esc($row['work_date']) ?>][pm_out]" value="<?= esc($row['pm_out']) ?>" class="form-control form-control-sm dtr-time pm-out" <?= $disabled ?>></td>
                        <td class="text-center font-monospace small cell-rendered">00h 00m 00s</td>
                        <td class="text-center font-monospace small cell-late text-danger">—</td>
                        <td class="text-center font-monospace small cell-ut text-danger">—</td>
                        <td class="text-end font-monospace small fw-semibold cell-pay">₱0.00</td>
                        <td>
                            <div class="input-group input-group-sm">
                                <input type="text" name="days[<?= esc($row['work_date']) ?>][remarks]" value="<?= esc($row['remarks']) ?>" class="form-control form-control-sm dtr-remarks" placeholder="Optional..." <?= $disabled ?>>
                                <?php if (empty($is_locked)): ?>
                                    <button type="button" class="btn btn-outline-secondary" onclick="markHoliday(this)" title="Mark as Holiday (clears time entries)">H</button>
                                <?php endif; ?>
                            </div>
                        </td>
                    </tr>
                    <?php endforeach; ?>
                </tbody>
            </table>
        </div>

        <?php if (empty($is_locked)): ?>
        <div class="text-end">
            <button type="submit" class="btn btn-success px-5 fw-bold">
                <i class="fas fa-save me-1"></i> Save DTR &amp; Update Payroll
            </button>
        </div>
        <?php endif; ?>
    </form>
</div>

<script>
const DAILY_RATE = <?= json_encode((float) $rates['daily_rate']) ?>;
const WORKDAY_SEC = 28800;
const AM_START = 28800, AM_END = 43200, PM_START = 46800, PM_END = 61200;

function parseSecs(val) {
    if (!val) return null;
    const p = val.split(':').map(Number);
    if (p.length < 2 || p.some(isNaN)) return null;
    return p[0] * 3600 + p[1] * 60 + (p[2] || 0);
}

function calcSession(inVal, outVal, start, end) {
    const i = parseSecs(inVal), o = parseSecs(outVal);
    if (i === null || o === null) return { r: 0, l: 0, u: 0 };
    const ei = Math.max(i, start), eo = Math.min(o, end);
    if (eo <= ei) return { r: 0, l: end - start, u: 0 };
    return { r: eo - ei, l: Math.max(0, Math.min(i, end) - start), u: Math.max(0, end - Math.max(o, start)) };
}

function fmtDur(secs, withDays) {
    secs = Math.max(0, Math.round(secs));
    const pad = n => String(n).padStart(2, '0');
    if (withDays) {
        const d = Math.floor(secs / WORKDAY_SEC);
        const rem = secs % WORKDAY_SEC;
        return `${d}d ${pad(Math.floor(rem / 3600))}h ${pad(Math.floor((rem % 3600) / 60))}m ${pad(rem % 60)}s`;
    }
    return `${pad(Math.floor(secs / 3600))}h ${pad(Math.floor((secs % 3600) / 60))}m ${pad(secs % 60)}s`;
}

function peso(n) {
    return '₱' + n.toLocaleString('en-US', { minimumFractionDigits: 2, maximumFractionDigits: 2 });
}

function recalcAll() {
    let totR = 0, totL = 0, totU = 0, q1R = 0;
    const perSec = DAILY_RATE / WORKDAY_SEC;

    document.querySelectorAll('.dtr-row').forEach(tr => {
        const am = calcSession(tr.querySelector('.am-in').value, tr.querySelector('.am-out').value, AM_START, AM_END);
        const pm = calcSession(tr.querySelector('.pm-in').value, tr.querySelector('.pm-out').value, PM_START, PM_END);
        const r = am.r + pm.r, l = am.l + pm.l, u = am.u + pm.u;

        totR += r; totL += l; totU += u;
        if (parseInt(tr.dataset.day, 10) <= 15) q1R += r;

        tr.querySelector('.cell-rendered').textContent = r > 0 ? fmtDur(r, false) : '—';
        tr.querySelector('.cell-late').textContent     = l > 0 ? fmtDur(l, false) : '—';
        tr.querySelector('.cell-ut').textContent       = u > 0 ? fmtDur(u, false) : '—';
        tr.querySelector('.cell-pay').textContent      = peso(Math.round(r * perSec * 100) / 100);
    });

    const gross  = Math.round(totR * perSec * 100) / 100;
    const q1     = Math.round(q1R * perSec * 100) / 100;
    const q2     = Math.round((gross - q1) * 100) / 100;
    const deduct = Math.round((totL + totU) * perSec * 100) / 100;

    document.getElementById('sumRendered').textContent   = fmtDur(totR, true);
    document.getElementById('sumDaysEq').textContent     = (totR / WORKDAY_SEC).toFixed(4) + ' equivalent day(s)';
    document.getElementById('sumLateUt').textContent     = 'L: ' + fmtDur(totL, false) + ' · UT: ' + fmtDur(totU, false);
    document.getElementById('sumLateDeduct').textContent = 'Deduct: ' + peso(deduct);
    document.getElementById('sumEarned').textContent     = peso(gross);
    document.getElementById('sumQuincena').textContent   = '1st: ' + peso(q1) + ' · 2nd: ' + peso(q2);
}

function fillWeekdays() {
    document.querySelectorAll('.dtr-row').forEach(tr => {
        if (tr.dataset.weekend === '1') return;
        tr.querySelector('.am-in').value  = '08:00:00';
        tr.querySelector('.am-out').value = '12:00:00';
        tr.querySelector('.pm-in').value  = '13:00:00';
        tr.querySelector('.pm-out').value = '17:00:00';
    });
    recalcAll();
}

function clearAllDays() {
    if (!confirm('Clear all time entries for this month?')) return;
    document.querySelectorAll('.dtr-time').forEach(inp => { inp.value = ''; });
    recalcAll();
}

function markHoliday(btn) {
    const tr = btn.closest('tr');
    if (!tr) return;
    tr.querySelectorAll('.dtr-time').forEach(inp => { inp.value = ''; });
    const rem = tr.querySelector('.dtr-remarks');
    if (rem) rem.value = 'Holiday';
    recalcAll();
}

let dtrDirty = false;
document.querySelectorAll('#dtrForm input').forEach(inp => inp.addEventListener('change', () => { dtrDirty = true; }));
document.getElementById('dtrForm')?.addEventListener('submit', () => { dtrDirty = false; });
window.addEventListener('beforeunload', (e) => {
    if (dtrDirty) { e.preventDefault(); e.returnValue = ''; }
});

document.querySelectorAll('.dtr-time').forEach(inp => inp.addEventListener('change', recalcAll));
recalcAll();
</script>
<?= $this->endSection() ?>
