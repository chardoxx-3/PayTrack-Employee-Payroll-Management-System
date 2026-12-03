<?= $this->extend('layout/main') ?>

<?= $this->section('content') ?>
<?php
function peso($value) {
    return $value > 0 ? '₱' . number_format($value, 2) : '';
}
?>
<style>
.deduction-table {
    width: 100%;
    table-layout: fixed;
    font-size: clamp(9.5px, 0.72vw, 12px);
    margin-bottom: 0;
}

.deduction-table thead {
    position: sticky;
    top: 61px;
    z-index: 5;
}

.deduction-table thead th {
    background-color: var(--navy-800) !important;
    color: #fff !important;
    font-size: clamp(8.5px, 0.64vw, 10.5px);
    line-height: 1.15;
    padding: 0.35rem 0.2rem !important;
    vertical-align: middle;
    word-wrap: break-word;
    overflow-wrap: break-word;
}

.deduction-table th,
.deduction-table td {
    border: 1px solid #dee2e6 !important;
}

.deduction-table tbody td {
    padding: 0.32rem 0.22rem !important;
    line-height: 1.2;
    word-wrap: break-word;
    overflow-wrap: break-word;
    font-variant-numeric: tabular-nums;
}

.deduction-table .num-cell {
    text-align: right;
    white-space: nowrap;
    letter-spacing: -0.025em;
    overflow: hidden;
    text-overflow: ellipsis;
}

.deduction-table .total-row td {
    font-size: clamp(8.5px, 0.63vw, 11px);
}

.deduction-table .btn-edit-compact {
    font-size: clamp(9px, 0.65vw, 11px);
    padding: 0.18rem 0.45rem;
}

.deduction-table tbody tr:hover {
    background-color: var(--navy-subtle) !important;
}

.deduction-table .row-selected {
    background-color: var(--navy-subtle) !important;
    border-left: 3px solid var(--navy-600) !important;
}

.deduction-table .row-selected td {
    background-color: var(--navy-subtle) !important;
    color: #1e293b !important;
}

.deduction-table .row-selected td small,
.deduction-table .row-selected td .text-muted {
    color: #4a5f7a !important;
}

.deduction-table .row-selected td .badge {
    color: #ffffff !important;
    background-color: var(--navy-600) !important;
}

.deduction-table .row-selected td .btn {
    color: #ffffff !important;
    background-color: var(--navy-600) !important;
    border-color: var(--navy-600) !important;
}
</style>
<div class="container-fluid px-2 py-3">
    <div class="d-flex justify-content-between align-items-center mb-3">
        <div>
            <h4 class="fw-bold mb-1">
                Deduction Management
                <?php if (!empty($is_locked)): ?>
                    <span class="badge bg-danger ms-2 fs-6"><i class="fas fa-lock me-1"></i>LOCKED</span>
                <?php else: ?>
                    <span class="badge bg-secondary ms-2 fs-6">DRAFT</span>
                <?php endif; ?>
            </h4>
            <p class="text-muted small mb-1">Period: <strong><?= esc($period_label ?? date('F Y')) ?></strong></p>
            <p class="text-muted small mb-0">Period of Service: <strong><?= esc($service_period ?? '') ?></strong></p>
        </div>
        <a href="/payroll?period=<?= esc($period) ?><?= $office_id ? '&office_id=' . urlencode((string) $office_id) : '' ?>" class="btn btn-outline-dark btn-sm"><i class="fas fa-arrow-left me-1"></i> Back to Payroll</a>
    </div>

    <div class="card border-0 shadow-sm p-3 mb-4 bg-light">
        <form action="/deduction" method="get" class="row g-2 align-items-center">
            <div class="col-md-2">
                <input type="month" name="period" class="form-control border-0 shadow-sm" value="<?= esc($period) ?>" onchange="this.form.submit()">
            </div>
            <div class="col-md-2">
                <select name="office_id" class="form-select border-0 shadow-sm" onchange="this.form.submit()">
                    <option value="">All Offices</option>
                    <?php foreach ($offices as $office): ?>
                        <option value="<?= $office['id'] ?>" <?= ($office_id == $office['id']) ? 'selected' : '' ?>>
                            <?= esc($office['office_name']) ?>
                        </option>
                    <?php endforeach; ?>
                </select>
            </div>
            <div class="col-md-2">
                <select name="employment_type" class="form-select border-0 shadow-sm" onchange="this.form.submit()">
                    <option value="">All Types</option>
                    <option value="Regular" <?= ($employment_type ?? '') === 'Regular' ? 'selected' : '' ?>>Regular / Plantilla (PS)</option>
                    <option value="Job Order" <?= ($employment_type ?? '') === 'Job Order' ? 'selected' : '' ?>>Job Order (MOOE)</option>
                </select>
            </div>
            <div class="col-md-2">
                <select name="bank_filter" class="form-select border-0 shadow-sm" onchange="this.form.submit()">
                    <option value="">Bank / Payable...</option>
                    <option value="lbp" <?= ($bank_filter ?? '') === 'lbp' ? 'selected' : '' ?>>LandBank (LBP)</option>
                    <option value="mcc" <?= ($bank_filter ?? '') === 'mcc' ? 'selected' : '' ?>>MCC</option>
                    <option value="1stvb" <?= ($bank_filter ?? '') === '1stvb' ? 'selected' : '' ?>>1stVB</option>
                    <option value="rbt" <?= ($bank_filter ?? '') === 'rbt' ? 'selected' : '' ?>>RBT</option>
                    <option value="other" <?= ($bank_filter ?? '') === 'other' ? 'selected' : '' ?>>Other Payables</option>
                </select>
            </div>
            <div class="col-md-2">
                <select name="gsis_filter" class="form-select border-0 shadow-sm" onchange="this.form.submit()">
                    <option value="">GSIS Type...</option>
                    <option value="premium" <?= ($gsis_filter ?? '') === 'premium' ? 'selected' : '' ?>>GSIS Personal Premium (9%)</option>
                    <option value="policy" <?= ($gsis_filter ?? '') === 'policy' ? 'selected' : '' ?>>GSIS Conso / Policy</option>
                    <option value="other" <?= ($gsis_filter ?? '') === 'other' ? 'selected' : '' ?>>GSIS GFAL / Emergency</option>
                    <option value="ouli" <?= ($gsis_filter ?? '') === 'ouli' ? 'selected' : '' ?>>GSIS OULI</option>
                    <option value="diff" <?= ($gsis_filter ?? '') === 'diff' ? 'selected' : '' ?>>GSIS Differential</option>
                </select>
            </div>
            <div class="col-md-2">
                <div class="input-group shadow-sm">
                    <span class="input-group-text bg-white border-0"><i class="fas fa-search text-muted"></i></span>
                    <input type="text" name="search" class="form-control border-0"
                           placeholder="Search ID or name..." value="<?= esc($search ?? '') ?>">
                    <?php if (!empty($search) || !empty($employment_type) || !empty($bank_filter) || !empty($gsis_filter)): ?>
                        <a href="/deduction?period=<?= esc($period) ?><?= $office_id ? '&office_id=' . urlencode((string) $office_id) : '' ?>" class="btn btn-outline-danger border-0 bg-white" title="Reset filters"><i class="fas fa-times"></i></a>
                    <?php endif; ?>
                </div>
            </div>
        </form>
    </div>

<div class="w-100">
    <table class="table table-hover bg-white rounded shadow-sm align-middle deduction-table">
        <colgroup>
            <col style="width: 2.2%;">
            <col style="width: 9.8%;">
            <col style="width: 6.8%;">
            <col style="width: 5.8%;">
            <col style="width: 4.8%;">
            <col style="width: 5.1%;">
            <col style="width: 4.8%;">
            <col style="width: 4.8%;">
            <col style="width: 4.5%;">
            <col style="width: 4.8%;">
            <col style="width: 4.6%;">
            <col style="width: 5.1%;">
            <col style="width: 4.3%;">
            <col style="width: 4.6%;">
            <col style="width: 4.6%;">
            <col style="width: 6.0%;">
            <col style="width: 8.2%;">
            <col style="width: 5.2%;">
            <col style="width: 4.0%;">
        </colgroup>
        <thead class="text-muted fw-bold">
            <tr>
                <th rowspan="2" class="text-center">NO.</th>
                <th rowspan="2">EMPLOYEE</th>
                <th rowspan="2">DESIGNATION</th>
                <th rowspan="2" class="text-center border-start" title="Monthly / Earned Rate">RATE</th>
                <th rowspan="2" class="text-center border-start" title="Refund / RATA / PERA / ACA / Differential">REFUND RATA</th>
                <th colspan="3" class="text-center border-start">GSIS</th>
                <th colspan="2" class="text-center border-start">PAG-IBIG</th>
                <th rowspan="2" class="text-center border-start" title="PHIC & PHIC-Diff">PHIC / Diff</th>
                <th colspan="3" class="text-center border-start">BANKS / COOP'S</th>
                <th rowspan="2" class="text-center border-start" title="BIR Withholding Tax">BIR TAX</th>
                <th rowspan="2" class="text-center border-start">NET PAY</th>
                <th rowspan="2" class="text-center border-start">QUINCENA</th>
                <th rowspan="2" class="text-center border-start">SIGNATURE</th>
                <th rowspan="2" class="text-center">ACTION</th>
            </tr>
            <tr>
                <th class="text-center border-start" title="GSIS Personal Premium, OULI & Differential">Prem / OULI</th>
                <th class="text-center" title="Conso / Policy / MPL">Conso / Pol</th>
                <th class="text-center" title="GFAL / Emergency / MPL Lite / CPL">GFAL / MPL</th>
                <th class="text-center border-start" title="Pag-IBIG Personal Premium">Prem</th>
                <th class="text-center" title="Salary / Calamity / MP2">Loan / MP2</th>
                <th class="text-center border-start" title="LBP & Other Payables">LBP / Oth</th>
                <th class="text-center" title="MCC (over)">MCC</th>
                <th class="text-center" title="1stVB & RBT">1stVB / RBT</th>
            </tr>
        </thead>
        <tbody>
            <?php
            $no = 1;
            $totalFirstQ = 0;
            $totalSecondQ = 0;
            $totalSalaryRate = 0;
            $totalRefund = 0;
            $totalGsisPremium = 0;
            $totalGsisPolicy = 0;
            $totalGsisOther = 0;
            $totalPagibigPremium = 0;
            $totalPagibigLoan = 0;
            $totalPhic = 0;
            $totalBankLbp = 0;
            $totalBankMcc = 0;
            $totalBank1stvb = 0;
            $totalWithholdingTax = 0;
            $totalNetPay = 0;
            foreach ($records as $r):
            ?>
            <?php
                $g       = $r['groups'];
                $netPay  = $r['net_pay_effective'];
                $firstQ  = $r['first_q_effective'];
                $secondQ = $r['second_q_effective'];
                $totalFirstQ += $firstQ;
                $totalSecondQ += $secondQ;
                $totalSalaryRate += $r['salary_rate_effective'];
                $totalRefund += $r['refund_rata'] ?? 0;
                $totalGsisPremium += $g['gsis_col1'];
                $totalGsisPolicy += $g['gsis_policy'];
                $totalGsisOther += $g['gsis_other'];
                $totalPagibigPremium += $g['pagibig_premium'];
                $totalPagibigLoan += $g['pagibig_col2'];
                $totalPhic += $g['phic'];
                $totalBankLbp += $g['bank_lbp_col'];
                $totalBankMcc += $g['bank_mcc'];
                $totalBank1stvb += $g['bank_1stvb_col'];
                $totalWithholdingTax += $g['tax'];
                $totalNetPay += $netPay;
            ?>
    <tr class="border-bottom">
        <td class="align-middle text-center"><?= $no++ ?></td>
        <td><div class="fw-bold"><?= esc($r['full_name']) ?></div></td>
        <td><?= esc($r['position']) ?></td>
        <td class="num-cell"><?= peso($r['salary_rate_effective']) ?></td>
        <td class="text-muted num-cell border-start"><?= peso($r['refund_rata'] ?? 0) ?></td>
        <td class="text-danger num-cell border-start"><?= peso($g['gsis_col1']) ?></td>
        <td class="text-danger num-cell"><?= peso($g['gsis_policy']) ?></td>
        <td class="text-danger num-cell"><?= peso($g['gsis_other']) ?></td>
        <td class="text-danger num-cell border-start"><?= peso($g['pagibig_premium']) ?></td>
        <td class="text-danger num-cell"><?= peso($g['pagibig_col2']) ?></td>
        <td class="text-danger num-cell border-start"><?= peso($g['phic']) ?></td>
        <td class="text-danger num-cell border-start"><?= peso($g['bank_lbp_col']) ?></td>
        <td class="text-danger num-cell"><?= peso($g['bank_mcc']) ?></td>
        <td class="text-danger num-cell"><?= peso($g['bank_1stvb_col']) ?></td>
        <td class="text-danger num-cell border-start"><?= peso($g['tax']) ?></td>
        <td class="fw-bold text-success num-cell border-start"><?= peso($netPay) ?></td>
        <td class="text-muted border-start num-cell">1st: <?= peso($firstQ) ?><br>2nd: <?= peso($secondQ) ?></td>
        <td class="text-muted border-start text-end sensitive-value"><?= esc($r['signature_display'] ?? '') ?></td>
        <td class="text-center text-nowrap">
            <a href="/deduction/manage/<?= $r['id'] ?>?period=<?= esc($period) ?>" class="btn btn-success btn-edit-compact">Edit</a>
        </td>
    </tr>
            <?php endforeach; ?>
            <?php if (empty($records)): ?>
            <tr><td colspan="19" class="text-center text-muted py-4">No employees found.</td></tr>
            <?php endif; ?>

            <tr>
                <td colspan="16" class="text-end fw-bold">1st Quincena:</td>
                <td class="text-muted border-start fw-bold num-cell">₱<?= number_format($totalFirstQ, 2) ?></td>
                <td colspan="2"></td>
            </tr>
            <tr>
                <td colspan="16" class="text-end fw-bold">2nd Quincena:</td>
                <td class="text-muted border-start fw-bold num-cell">₱<?= number_format($totalSecondQ, 2) ?></td>
                <td colspan="2"></td>
            </tr>
            <tr class="fw-bold total-row">
                <td colspan="3" class="text-center">TOTAL</td>
                <td class="num-cell"><?= peso($totalSalaryRate) ?></td>
                <td class="num-cell border-start"><?= peso($totalRefund) ?></td>
                <td class="num-cell border-start"><?= peso($totalGsisPremium) ?></td>
                <td class="num-cell"><?= peso($totalGsisPolicy) ?></td>
                <td class="num-cell"><?= peso($totalGsisOther) ?></td>
                <td class="num-cell border-start"><?= peso($totalPagibigPremium) ?></td>
                <td class="num-cell"><?= peso($totalPagibigLoan) ?></td>
                <td class="num-cell border-start"><?= peso($totalPhic) ?></td>
                <td class="num-cell border-start"><?= peso($totalBankLbp) ?></td>
                <td class="num-cell"><?= peso($totalBankMcc) ?></td>
                <td class="num-cell"><?= peso($totalBank1stvb) ?></td>
                <td class="num-cell border-start"><?= peso($totalWithholdingTax) ?></td>
                <td class="num-cell border-start"><?= peso($totalNetPay) ?></td>
                <td class="num-cell border-start"><?= peso($totalFirstQ + $totalSecondQ) ?></td>
                <td colspan="2"></td>
            </tr>
        </tbody>
    </table>
</div>
</div>

<script>
document.addEventListener('DOMContentLoaded', function() {
    let selectedRow = null;

function selectRow(row) {
    if (selectedRow && selectedRow !== row) {
        selectedRow.classList.remove('row-selected');
        selectedRow.setAttribute('aria-selected', 'false');
    }
    row.classList.add('row-selected');
    row.setAttribute('aria-selected', 'true');
    selectedRow = row;
}

function deselectRow(row) {
    row.classList.remove('row-selected');
    row.setAttribute('aria-selected', 'false');
    if (selectedRow === row) selectedRow = null;
}

    document.querySelectorAll('.deduction-table tbody tr').forEach(function(row, index) {
        const firstCell = row.querySelector('td');
        if (!firstCell) return;
        firstCell.style.cursor = 'pointer';
        firstCell.setAttribute('tabindex', '0');
        firstCell.setAttribute('role', 'button');
        firstCell.setAttribute('aria-label', 'Select row ' + (index + 1));

        firstCell.addEventListener('click', function(e) {
            const currentRow = this.closest('tr');
            if (currentRow.classList.contains('row-selected')) {
                deselectRow(currentRow);
            } else {
                selectRow(currentRow);
            }
        });

        firstCell.addEventListener('keydown', function(e) {
            if (e.key === 'Enter' || e.key === ' ') {
                e.preventDefault();
                const currentRow = this.closest('tr');
                if (currentRow.classList.contains('row-selected')) {
                    deselectRow(currentRow);
                } else {
                    selectRow(currentRow);
                }
            }
        });
    });

    document.querySelectorAll('.deduction-table tbody tr').forEach(function(row) {
        row.addEventListener('dblclick', function(e) {
            if (this.classList.contains('row-selected')) {
                deselectRow(this);
            } else {
                selectRow(this);
            }
        });
    });
});
</script>

<?= $this->endSection() ?>