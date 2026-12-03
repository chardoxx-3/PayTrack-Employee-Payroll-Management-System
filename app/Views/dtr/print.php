<?php
use App\Libraries\DtrCalculator;

$lguName = $settings['lgu_name'] ?? 'LGU-MAHINOG';
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>DTR — <?= esc($employee['full_name']) ?> (<?= esc($period_label) ?>)</title>
    <link rel="stylesheet" href="<?= base_url('assets/vendor/bootstrap/bootstrap.min.css') ?>">
    <style>
        body { background: #fff; font-family: Arial, sans-serif; font-size: 11px; color: #000; }
        .dtr-sheet { max-width: 780px; margin: 16px auto; padding: 16px; }
        table th, table td { padding: 2px 5px !important; border-color: #000 !important; }
        @media print {
            .no-print { display: none !important; }
            .dtr-sheet { margin: 0; padding: 0; max-width: 100%; }
            @page { size: A4 portrait; margin: 10mm; }
        }
    </style>
</head>
<body>
<div class="dtr-sheet">
    <div class="no-print d-flex justify-content-between align-items-center mb-3">
        <strong>Printable Monthly DTR</strong>
        <button class="btn btn-dark btn-sm" onclick="window.print()">Print</button>
    </div>

    <div class="text-center mb-2">
        <div class="small">Civil Service Form No. 48 (J.O. Time Sheet)</div>
        <h5 class="fw-bold mb-0"><?= esc($lguName) ?> — DAILY TIME RECORD</h5>
        <div><strong><?= esc(strtoupper($employee['full_name'])) ?></strong> (<?= esc($employee['employee_id']) ?>)</div>
        <div class="small"><?= esc($employee['position']) ?> · <?= esc($employee['office_name'] ?? '') ?> · For the month of <strong><?= esc($period_label) ?></strong></div>
    </div>

    <table class="table table-bordered table-sm text-center align-middle mb-2">
        <thead class="table-light">
            <tr>
                <th>Day</th>
                <th>AM In</th>
                <th>AM Out</th>
                <th>PM In</th>
                <th>PM Out</th>
                <th>Rendered</th>
                <th>Late</th>
                <th>Undertime</th>
                <th>Remarks</th>
            </tr>
        </thead>
        <tbody>
            <?php foreach ($calendar as $row): ?>
            <tr>
                <td><?= sprintf('%02d', $row['day']) ?> <?= esc($row['dow']) ?></td>
                <td><?= esc($row['am_in'] ?: '—') ?></td>
                <td><?= esc($row['am_out'] ?: '—') ?></td>
                <td><?= esc($row['pm_in'] ?: '—') ?></td>
                <td><?= esc($row['pm_out'] ?: '—') ?></td>
                <td><?= $row['rendered_seconds'] > 0 ? esc(DtrCalculator::formatDuration($row['rendered_seconds'])) : '—' ?></td>
                <td><?= $row['late_seconds'] > 0 ? esc(DtrCalculator::formatDuration($row['late_seconds'])) : '—' ?></td>
                <td><?= $row['undertime_seconds'] > 0 ? esc(DtrCalculator::formatDuration($row['undertime_seconds'])) : '—' ?></td>
                <td class="text-start"><?= esc($row['remarks']) ?></td>
            </tr>
            <?php endforeach; ?>
        </tbody>
    </table>

    <table class="table table-bordered table-sm mb-3">
        <tr>
            <td><strong>Daily Rate:</strong> ₱<?= number_format($rates['daily_rate'], 2) ?></td>
            <td><strong>Per Minute:</strong> ₱<?= number_format($rates['per_minute_rate'], 4) ?></td>
            <td><strong>Per Second:</strong> ₱<?= number_format($rates['per_second_rate'], 6) ?></td>
        </tr>
        <tr>
            <td><strong>Total Rendered:</strong> <?= esc($summary['rendered_formatted']) ?> (<?= number_format($summary['rendered_days_equivalent'], 4) ?> days)</td>
            <td><strong>Late / UT:</strong> <?= esc($summary['late_formatted']) ?> / <?= esc($summary['undertime_formatted']) ?></td>
            <td><strong>Earned Pay:</strong> ₱<?= number_format($summary['gross_earned'], 2) ?> (1st: ₱<?= number_format($summary['first_quincena_earned'], 2) ?> | 2nd: ₱<?= number_format($summary['second_quincena_earned'], 2) ?>)</td>
        </tr>
    </table>

    <p class="small mb-4">I certify on my honor that the above is a true and correct report of the hours of work performed, record of which was made daily at the time of arrival and departure from office.</p>
    <div class="row text-center mt-4">
        <div class="col-6">
            <div class="border-top border-dark d-inline-block px-5 pt-1 fw-bold"><?= esc(strtoupper($employee['full_name'])) ?></div>
            <div class="small">Employee</div>
        </div>
        <div class="col-6">
            <div class="border-top border-dark d-inline-block px-5 pt-1 fw-bold">Verified as to prescribed office hours</div>
            <div class="small">In-Charge / Department Head</div>
        </div>
    </div>
</div>
</body>
</html>
