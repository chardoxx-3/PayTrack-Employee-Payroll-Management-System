<?php
function joPeso($value) {
    return (float) $value > 0 ? '₱' . number_format((float) $value, 2) : '₱0.00';
}
function joOfficeName($office_id, $offices) {
    if (!$office_id) return 'All Offices';
    foreach ($offices ?? [] as $o) {
        if ((string) $o['id'] === (string) $office_id) {
            return $o['office_name'];
        }
    }
    return 'All Offices';
}
$lguName         = $settings['lgu_name'] ?? 'LGU-MAHINOG';
$municipality    = $settings['municipality_label'] ?? 'Mahinog, Camiguin';
$mayorName       = $settings['mayor_name'] ?? 'REY LAWRENCE K. TAN';
$mayorTitle      = $settings['mayor_title'] ?? 'Municipal Mayor';
$treasurerName   = $settings['treasurer_name'] ?? 'MARY LUSSEL S. PACTO';
$treasurerTitle  = $settings['treasurer_title'] ?? 'Disbursing Officer';
$accountantName  = $settings['accountant_name'] ?? 'MUNICIPAL ACCOUNTANT';
$accountantTitle = $settings['accountant_title'] ?? 'Municipal Accountant';
$hrmoName        = $settings['hrmo_name'] ?? 'DEPARTMENT HEAD / HRMO';
$hrmoTitle       = $settings['hrmo_title'] ?? 'Department Head / HRMO';
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Job Order Payroll — <?= esc($period_label ?? date('F Y')) ?></title>
    <link rel="stylesheet" href="<?= base_url('assets/vendor/bootstrap/bootstrap.min.css') ?>">
    <link rel="stylesheet" href="<?= base_url('assets/vendor/fontawesome/css/all.min.css') ?>">
    <style>
        * { font-family: 'IBM Plex Sans', 'Segoe UI', Arial, sans-serif !important; }
        body { background: #fff; margin: 0; padding: 0; }
        .jo-table thead th { background: #0f2a4a !important; color: #fff !important; font-size: 0.72rem; vertical-align: middle; }
        .jo-table th, .jo-table td { border: 1px solid #495057 !important; padding: 4px 6px !important; font-size: 0.74rem; }
        .coa-box { border: 1px solid #6c757d; padding: 6px 8px; flex: 1; font-size: 0.68rem; }
        @media print {
            .no-print { display: none !important; }
            .jo-table thead th { -webkit-print-color-adjust: exact; print-color-adjust: exact; font-size: 0.62rem; }
            .jo-table td { font-size: 0.64rem; padding: 3px 4px !important; }
            @page { size: 13in 8.5in landscape; margin: 0.35in; }
        }
    </style>
</head>
<body>
<div class="container-fluid py-3">
    <div class="d-flex justify-content-between align-items-center mb-3 no-print">
        <div>
            <h5 class="fw-bold mb-0">Job Order (MOOE) Payroll — <?= esc($period_label) ?> — <?= esc(joOfficeName($office_id ?? null, $offices ?? [])) ?></h5>
            <p class="text-muted small mb-0">Period of Service: <?= esc($service_period ?? '') ?></p>
        </div>
        <div class="d-flex gap-2">
            <button type="button" class="btn btn-success btn-sm" onclick="window.print()"><i class="fas fa-print me-1"></i> Print J.O. Payroll</button>
            <a href="/payroll?period=<?= esc($period) ?>&employment_type=Job+Order<?= $office_id ? '&office_id=' . urlencode((string) $office_id) : '' ?>" class="btn btn-outline-dark btn-sm"><i class="fas fa-arrow-left me-1"></i> Back</a>
        </div>
    </div>

    <div class="text-center mb-2">
        <h5 class="fw-bold mb-0"><?= esc($lguName) ?></h5>
        <div class="small fw-bold">JOB ORDER / CONTRACT OF SERVICE PAYROLL (MOOE)</div>
        <div class="small text-muted"><?= esc($municipality) ?> — <?= esc(joOfficeName($office_id ?? null, $offices ?? [])) ?> | Period: <?= esc($service_period ?? '') ?></div>
    </div>

    <table class="table jo-table align-middle mb-3">
        <thead>
            <tr class="text-center">
                <th style="width: 3%;">No.</th>
                <th style="width: 17%;">Employee Name</th>
                <th style="width: 12%;">Designation</th>
                <th style="width: 8%;">Daily Rate</th>
                <th style="width: 11%;">Rendered Time</th>
                <th style="width: 9%;">Late / UT</th>
                <th style="width: 8%;">Gross Earned</th>
                <th style="width: 7%;">Deductions</th>
                <th style="width: 8%;">Net Pay</th>
                <th style="width: 9%;">1st / 2nd Q</th>
                <th style="width: 8%;">Signature / ATM</th>
            </tr>
        </thead>
        <tbody>
            <?php
            $no = 1; $tGross = 0; $tDed = 0; $tNet = 0; $tQ1 = 0; $tQ2 = 0;
            foreach ($employees as $emp):
                $dtr = $emp['dtr_summary'] ?? null;
                $dailyRate = $dtr ? (float) ($dtr['daily_rate'] ?? 0) : (float) ($emp['live_salary_rate'] ?? 0);
                $rendered  = $dtr['rendered_formatted'] ?? 'No DTR';
                $lateUt    = $dtr ? (($dtr['late_formatted'] ?? '00h 00m 00s') . ' / ' . ($dtr['undertime_formatted'] ?? '00h 00m 00s')) : '-';
                $gross     = (float) $emp['gross_pay_effective'];
                $ded       = (float) $emp['total_deductions_effective'];
                $net       = (float) $emp['net_pay_effective'];
                $q1        = (float) ($emp['first_quincena'] ?? 0);
                $q2        = (float) ($emp['second_quincena'] ?? 0);
                $tGross += $gross; $tDed += $ded; $tNet += $net; $tQ1 += $q1; $tQ2 += $q2;
            ?>
            <tr>
                <td class="text-center"><?= $no++ ?></td>
                <td class="fw-bold"><?= esc($emp['full_name']) ?></td>
                <td><?= esc($emp['position']) ?></td>
                <td class="text-end"><?= joPeso($dailyRate) ?></td>
                <td class="text-center font-monospace"><?= esc($rendered) ?></td>
                <td class="text-center font-monospace"><?= esc($lateUt) ?></td>
                <td class="text-end"><?= joPeso($gross) ?></td>
                <td class="text-end text-danger"><?= joPeso($ded) ?></td>
                <td class="text-end fw-bold text-success"><?= joPeso($net) ?></td>
                <td class="text-end">1st: <?= joPeso($q1) ?><br>2nd: <?= joPeso($q2) ?></td>
                <td class="text-center"><?= esc($emp['signature_display'] ?: '-') ?></td>
            </tr>
            <?php endforeach; ?>
            <?php if (empty($employees)): ?>
            <tr><td colspan="11" class="text-center text-muted py-4">No Job Order payroll records for this filter.</td></tr>
            <?php endif; ?>
        </tbody>
        <tfoot>
            <tr class="fw-bold table-light">
                <td colspan="6" class="text-end">TOTAL</td>
                <td class="text-end"><?= joPeso($tGross) ?></td>
                <td class="text-end text-danger"><?= joPeso($tDed) ?></td>
                <td class="text-end text-success"><?= joPeso($tNet) ?></td>
                <td class="text-end">1st: <?= joPeso($tQ1) ?><br>2nd: <?= joPeso($tQ2) ?></td>
                <td></td>
            </tr>
        </tfoot>
    </table>

    <div class="d-flex gap-2 mt-3">
        <div class="coa-box">
            <div><strong>A. CERTIFIED:</strong> Services duly rendered as stated.</div>
            <div class="text-center mt-4 fw-bold text-decoration-underline"><?= esc($hrmoName) ?></div>
            <div class="text-center text-muted"><?= esc($hrmoTitle) ?></div>
        </div>
        <div class="coa-box">
            <div><strong>B. CERTIFIED:</strong> Supporting documents complete and proper; allotment available.</div>
            <div class="text-center mt-4 fw-bold text-decoration-underline"><?= esc($accountantName) ?></div>
            <div class="text-center text-muted"><?= esc($accountantTitle) ?></div>
        </div>
        <div class="coa-box">
            <div><strong>C. CERTIFIED:</strong> Cash available &amp; paid to each employee above.</div>
            <div class="text-center mt-4 fw-bold text-decoration-underline"><?= esc($treasurerName) ?></div>
            <div class="text-center text-muted"><?= esc($treasurerTitle) ?></div>
        </div>
        <div class="coa-box">
            <div><strong>D. APPROVED FOR PAYMENT:</strong></div>
            <div class="text-center mt-4 fw-bold text-decoration-underline"><?= esc($mayorName) ?></div>
            <div class="text-center text-muted"><?= esc($mayorTitle) ?></div>
        </div>
    </div>
</div>
</body>
</html>
