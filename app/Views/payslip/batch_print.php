<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <link rel="stylesheet" href="<?= base_url('assets/vendor/bootstrap/bootstrap.min.css') ?>">
    <style>
        body { background: #f0f2f5; font-size: 14px; }
        .payslip-page { 
            background: white; 
            padding: 40px; 
            margin: 20px auto; 
            width: 210mm; /* A4 width */
            min-height: 148mm; /* A5 height */
            box-shadow: 0 0 10px rgba(0,0,0,0.1);
        }
        @media print {
            body { background: white; margin: 0; padding: 0; }
            .payslip-page { margin: 0; box-shadow: none; page-break-after: always; width: 100%; }
            .no-print { display: none; }
        }
    </style>
</head>
<body>
    <div class="no-print p-4 bg-dark text-white text-center">
        <h5 class="mb-1">Batch Printing Mode: <?= count($records) ?> Payslip<?= count($records) === 1 ? '' : 's' ?> Generated</h5>
        <p class="small text-light opacity-75 mb-3">
            <?= esc($office_name ?? 'All Offices') ?> · <?= esc($period_label ?? ($period ?? '')) ?>
            <?= !empty($is_locked) ? ' · LOCKED' : ' · DRAFT' ?>
        </p>
        <?php if (!empty($records)): ?>
            <button onclick="window.print()" class="btn btn-primary px-5">Launch Print Dialog</button>
        <?php endif; ?>
        <a href="/payslip" class="btn btn-outline-light ms-2">Back to Payslips</a>
    </div>

    <?php if (empty($records)): ?>
        <div class="payslip-page text-center py-5">
            <h5 class="fw-bold mb-2">No Payslips Available for This Selection</h5>
            <p class="text-muted mb-3">
                No active or processed employees matched <strong><?= esc($office_name ?? 'All Offices') ?></strong> for <strong><?= esc($period_label ?? ($period ?? '')) ?></strong>.
            </p>
            <a href="/payroll?period=<?= esc($period ?? date('Y-m')) ?><?= !empty($office_id) ? '&office_id=' . urlencode((string) $office_id) : '' ?>" class="btn btn-primary btn-sm">
                Go to Payroll Processing
            </a>
        </div>
    <?php endif; ?>

<?php foreach($records as $row): $g = $row['groups']; ?>
    <div class="payslip-page">
        <div class="d-flex justify-content-between align-items-center mb-3">
            <h5 class="fw-bold mb-0"><?= esc($settings['lgu_name'] ?? 'LGU-MAHINOG') ?> — PAYROLL SLIP</h5>
            <span class="text-muted small">
                <?= esc($period_label ?? $row['payroll_period']) ?>
                <?php if (empty($row['is_processed'])): ?>
                    <span class="badge bg-secondary ms-1 no-print">Draft Preview</span>
                <?php endif; ?>
            </span>
        </div>
        <table class="table table-bordered table-sm mb-3">
            <tr>
                <td class="bg-light fw-bold" width="22%">Employee Name</td>
                <td width="30%"><?= esc($row['full_name']) ?></td>
                <td class="bg-light fw-bold" width="22%">ID Number</td>
                <td><?= esc($row['emp_code'] ?? $row['employee_id']) ?></td>
            </tr>
            <tr>
                <td class="bg-light fw-bold">Position / Office</td>
                <td><?= esc($row['position'] ?? '') ?><?= !empty($row['office_name']) ? ' (' . esc($row['office_name']) . ')' : '' ?></td>
                <td class="bg-light fw-bold">Period of Service</td>
                <td><?= esc($row['period_of_service'] ?? $row['payroll_period']) ?></td>
            </tr>
            <tr>
                <td class="bg-light fw-bold"><?= !empty($row['dtr_summary']) ? 'DTR Earned Pay' : 'Basic Monthly Pay' ?></td>
                <td class="fw-bold">₱<?= number_format((float) ($row['basic_pay'] ?? $row['gross_pay']), 2) ?></td>
                <td class="bg-light fw-bold">Gross Pay<?= (float) ($row['refund_rata'] ?? 0) > 0 ? ' (+RATA)' : '' ?></td>
                <td class="fw-bold">₱<?= number_format((float) $row['gross_pay'], 2) ?></td>
            </tr>
            <?php if (!empty($row['dtr_summary'])): ?>
            <tr>
                <td class="bg-light fw-bold">J.O. Rendered</td>
                <td><?= esc($row['dtr_summary']['rendered_formatted'] ?? '') ?> (₱<?= number_format((float) ($row['dtr_summary']['daily_rate'] ?? 0), 2) ?>/day)</td>
                <td class="bg-light fw-bold">Late / Undertime</td>
                <td><?= esc($row['dtr_summary']['late_formatted'] ?? '00h 00m 00s') ?> / <?= esc($row['dtr_summary']['undertime_formatted'] ?? '00h 00m 00s') ?></td>
            </tr>
            <?php endif; ?>
        </table>
        <div class="row">
            <div class="col-4">
                <p class="fw-bold border-bottom small">GSIS</p>
                <div class="d-flex justify-content-between small"><span>Premium / OULI / Diff</span><span><?= number_format($g['gsis_col1'], 2) ?></span></div>
                <div class="d-flex justify-content-between small"><span>Conso/MPL</span><span><?= number_format($g['gsis_policy'], 2) ?></span></div>
                <div class="d-flex justify-content-between small"><span>GFAL/EMRGYLN</span><span><?= number_format($g['gsis_other'], 2) ?></span></div>
            </div>
            <div class="col-4">
                <p class="fw-bold border-bottom small">PAG-IBIG</p>
                <div class="d-flex justify-content-between small"><span>Premium</span><span><?= number_format($g['pagibig_premium'], 2) ?></span></div>
                <div class="d-flex justify-content-between small"><span>Salary Loan/MP2</span><span><?= number_format($g['pagibig_col2'], 2) ?></span></div>
                <p class="fw-bold border-bottom small mt-2">OTHER</p>
                <div class="d-flex justify-content-between small"><span>PHIC (+Diff)</span><span><?= number_format($g['phic'], 2) ?></span></div>
                <div class="d-flex justify-content-between small"><span>BIR W/T Tax</span><span><?= number_format($g['tax'], 2) ?></span></div>
            </div>
            <div class="col-4">
                <p class="fw-bold border-bottom small">BANK'S / COOP'S</p>
                <div class="d-flex justify-content-between small"><span>LBP / Other Payables</span><span><?= number_format($g['bank_lbp_col'], 2) ?></span></div>
                <div class="d-flex justify-content-between small"><span>MCC (Over)</span><span><?= number_format($g['bank_mcc'], 2) ?></span></div>
                <div class="d-flex justify-content-between small"><span>1stVB / RBT</span><span><?= number_format($g['bank_1stvb_col'], 2) ?></span></div>
            </div>
        </div>
        <div class="row mt-3 pt-2 border-top text-center">
            <div class="col-4">
                <small class="text-muted d-block">TOTAL DEDUCTIONS</small>
                <span class="fw-bold text-danger">-<?= number_format($row['total_deductions'], 2) ?></span>
            </div>
            <div class="col-4">
                <small class="text-muted d-block">1ST QUINCENA</small>
                <span class="fw-bold"><?= number_format($row['first_quincena'] ?? 0, 2) ?></span>
            </div>
            <div class="col-4">
                <small class="text-muted d-block">2ND QUINCENA</small>
                <span class="fw-bold"><?= number_format($row['second_quincena'] ?? 0, 2) ?></span>
            </div>
        </div>
        <div class="mt-4 text-end">
            <h4 class="fw-bold">NET PAY: ₱<?= number_format($row['net_pay'], 2) ?></h4>
        </div>
        <div class="row mt-5 pt-4">
            <div class="col-6 text-center">
                <div class="border-top d-inline-block px-4 pt-1">Employee Signature</div>
            </div>
            <div class="col-6 text-center">
                <div class="border-top d-inline-block px-4 pt-1">Date Received</div>
            </div>
        </div>
    </div>
    <?php endforeach; ?>
</body>
</html>