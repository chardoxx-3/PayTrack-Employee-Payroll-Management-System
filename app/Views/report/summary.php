<?= $this->extend('layout/main') ?>

<?= $this->section('content') ?>
<div class="container-fluid">
    <?php
        $exportQs = http_build_query([
            'report_type' => $report_type ?? 'period',
            'period'      => $period ?? date('Y-m'),
            'quarter'     => $quarter ?? 'Q1',
            'year'        => $year ?? date('Y'),
            'office_id'   => $office_id ?? 'all',
        ]);
        $displayTitle = $report_title ?? 'Payroll Summary Report';
    ?>
    <div class="d-flex justify-content-between align-items-center mb-4">
        <div>
            <h5 class="fw-bold mb-0"><i class="fas fa-chart-bar text-primary me-2"></i><?= esc($displayTitle) ?></h5>
            <p class="text-muted small mb-0">Office Scope: <strong><?= esc($office_name) ?></strong> | Generated: <strong><?= date('F d, Y') ?></strong></p>
        </div>
        <div class="d-flex gap-2">
            <a href="/report/export?<?= esc($exportQs) ?>" class="btn btn-success btn-sm"><i class="fas fa-file-excel me-1"></i>Export Excel</a>
            <button onclick="window.print()" class="btn btn-outline-dark btn-sm"><i class="fas fa-print me-1"></i>Print Report</button>
            <a href="/report?period=<?= esc($period ?? date('Y-m')) ?>" class="btn btn-light btn-sm">Back</a>
        </div>
    </div>

    <?php if (empty($results)): ?>
        <div class="card border-0 shadow-sm">
            <div class="card-body p-5 text-center text-muted">
                <i class="fas fa-inbox fa-3x mb-3"></i>
                <h5>No records found</h5>
                <p class="mb-0">There are no payroll records for <?= esc($periodFormatted) ?> in <?= esc($office_name) ?>.</p>
            </div>
        </div>
    <?php elseif ($report_type === 'office'): ?>
        <?php foreach ($results as $officeGroup): ?>
            <div class="card border-0 shadow-sm mb-4 overflow-hidden">
                <div class="card-header bg-dark text-white py-2">
                    <h6 class="mb-0 fw-bold"><?= esc($officeGroup['office_name']) ?> <span class="badge bg-light text-dark ms-2"><?= $officeGroup['count'] ?> Employee<?= $officeGroup['count'] == 1 ? '' : 's' ?></span></h6>
                </div>
                <div class="table-responsive">
                    <table class="table table-hover align-middle mb-0">
                        <thead class="table-light text-muted small">
                            <tr>
                                <th class="ps-4">EMPLOYEE NAME</th>
                                <th>DESIGNATION</th>
                                <th class="text-end">GROSS PAY</th>
                                <th class="text-end">DEDUCTIONS</th>
                                <th class="text-end pe-4">NET PAYABLE</th>
                            </tr>
                        </thead>
                        <tbody>
                            <?php foreach ($officeGroup['employees'] as $row): ?>
                            <tr>
                                <td class="ps-4 fw-bold"><?= esc($row['full_name']) ?></td>
                                <td><?= esc($row['position']) ?></td>
                                <td class="text-end">₱<?= number_format($row['gross_pay'], 2) ?></td>
                                <td class="text-end text-danger">₱<?= number_format($row['total_deductions'], 2) ?></td>
                                <td class="text-end pe-4 fw-bold">₱<?= number_format($row['net_pay'], 2) ?></td>
                            </tr>
                            <?php endforeach; ?>
                        </tbody>
                        <tfoot class="table-light">
                            <tr>
                                <td colspan="2" class="ps-4 fw-bold">OFFICE TOTAL</td>
                                <td class="text-end fw-bold">₱<?= number_format($officeGroup['total_gross'], 2) ?></td>
                                <td class="text-end fw-bold text-danger">₱<?= number_format($officeGroup['total_deductions'], 2) ?></td>
                                <td class="text-end pe-4 fw-bold text-success">₱<?= number_format($officeGroup['total_net'], 2) ?></td>
                            </tr>
                        </tfoot>
                    </table>
                </div>
            </div>
        <?php endforeach; ?>
    <?php elseif ($report_type === 'deductions'): ?>
        <div class="card border-0 shadow-sm overflow-hidden">
            <div class="table-responsive">
                <table class="table table-hover align-middle mb-0">
                    <thead class="table-light text-muted small">
                        <tr>
                            <th class="ps-4">EMPLOYEE NAME</th>
                            <th>OFFICE</th>
                            <th class="text-end">GSIS</th>
                            <th class="text-end">PAG-IBIG</th>
                            <th class="text-end">PHIC</th>
                            <th class="text-end">BANKS/COOP</th>
                            <th class="text-end">W/TAX</th>
                            <th class="text-end">OTHER</th>
                            <th class="text-end pe-4">TOTAL DEDUCT</th>
                        </tr>
                    </thead>
                    <tbody>
                        <?php
                            $totalGsis = 0; $totalPagibig = 0; $totalPhic = 0;
                            $totalBank = 0; $totalTax = 0; $totalOther = 0; $totalDeduct = 0;
                        ?>
                        <?php foreach ($results as $row):
                            $g = $row['groups'];
                            $gsis = $g['gsis'];
                            $pagibig = $g['pagibig'];
                            $phic = $g['phic'];
                            $bank = $g['banks'];
                            $tax = $g['tax'];
                            $other = $g['other'];
                            $totalGsis += $gsis;
                            $totalPagibig += $pagibig;
                            $totalPhic += $phic;
                            $totalBank += $bank;
                            $totalTax += $tax;
                            $totalOther += $other;
                            $totalDeduct += (float) $row['total_deductions'];
                        ?>
                        <tr>
                            <td class="ps-4 fw-bold"><?= esc($row['full_name']) ?></td>
                            <td><?= esc($row['office_name']) ?></td>
                            <td class="text-end text-danger">₱<?= number_format($gsis, 2) ?></td>
                            <td class="text-end text-danger">₱<?= number_format($pagibig, 2) ?></td>
                            <td class="text-end text-danger">₱<?= number_format($phic, 2) ?></td>
                            <td class="text-end text-danger">₱<?= number_format($bank, 2) ?></td>
                            <td class="text-end text-danger">₱<?= number_format($tax, 2) ?></td>
                            <td class="text-end text-danger">₱<?= number_format($other, 2) ?></td>
                            <td class="text-end pe-4 fw-bold">₱<?= number_format($row['total_deductions'], 2) ?></td>
                        </tr>
                        <?php endforeach; ?>
                    </tbody>
                    <tfoot class="table-dark">
                        <tr>
                            <td colspan="2" class="ps-4">TOTALS</td>
                            <td class="text-end">₱<?= number_format($totalGsis, 2) ?></td>
                            <td class="text-end">₱<?= number_format($totalPagibig, 2) ?></td>
                            <td class="text-end">₱<?= number_format($totalPhic, 2) ?></td>
                            <td class="text-end">₱<?= number_format($totalBank, 2) ?></td>
                            <td class="text-end">₱<?= number_format($totalTax, 2) ?></td>
                            <td class="text-end">₱<?= number_format($totalOther, 2) ?></td>
                            <td class="text-end pe-4 fw-bold text-success">₱<?= number_format($totalDeduct, 2) ?></td>
                        </tr>
                    </tfoot>
                </table>
            </div>
        </div>
    <?php elseif ($report_type === 'remit_gsis'): ?>
        <div class="card border-0 shadow-sm overflow-hidden">
            <div class="table-responsive">
                <table class="table table-sm table-hover align-middle mb-0">
                    <thead class="table-light text-muted small">
                        <tr>
                            <th class="ps-3">EMPLOYEE NAME</th>
                            <th>GSIS BP NO.</th>
                            <th>OFFICE</th>
                            <th class="text-end">PS (9%)</th>
                            <th class="text-end">GS (12%)</th>
                            <th class="text-end">EC</th>
                            <th class="text-end">CONSO/POL</th>
                            <th class="text-end">GFAL/MPL</th>
                            <th class="text-end">OULI</th>
                            <th class="text-end">DIFF</th>
                            <th class="text-end pe-3">TOTAL</th>
                        </tr>
                    </thead>
                    <tbody class="small">
                        <?php $tg = array_fill(0, 8, 0.0); foreach ($results as $row):
                            $d = $row['deducts'];
                            $ps = (float) $d['gsis_premium'];
                            $gs = $ps > 0 ? round($row['basic_pay'] * 0.12, 2) : 0.0;
                            $ec = $ps > 0 ? 100.0 : 0.0;
                            $pol = (float) $d['gsis_policy']; $oth = (float) $d['gsis_other'];
                            $oul = (float) $d['gsis_ouli'];   $dif = (float) $d['gsis_diff'];
                            $tot = round($ps + $gs + $ec + $pol + $oth + $oul + $dif, 2);
                            foreach ([$ps, $gs, $ec, $pol, $oth, $oul, $dif, $tot] as $i => $v) $tg[$i] += $v;
                        ?>
                        <tr>
                            <td class="ps-3 fw-bold"><?= esc($row['full_name']) ?></td>
                            <td class="font-monospace"><?= esc($row['gsis_bp_no'] ?: '—') ?></td>
                            <td><?= esc($row['office_name']) ?></td>
                            <td class="text-end">₱<?= number_format($ps, 2) ?></td>
                            <td class="text-end text-muted">₱<?= number_format($gs, 2) ?></td>
                            <td class="text-end text-muted">₱<?= number_format($ec, 2) ?></td>
                            <td class="text-end">₱<?= number_format($pol, 2) ?></td>
                            <td class="text-end">₱<?= number_format($oth, 2) ?></td>
                            <td class="text-end">₱<?= number_format($oul, 2) ?></td>
                            <td class="text-end">₱<?= number_format($dif, 2) ?></td>
                            <td class="text-end pe-3 fw-bold">₱<?= number_format($tot, 2) ?></td>
                        </tr>
                        <?php endforeach; ?>
                    </tbody>
                    <tfoot class="table-dark small fw-bold">
                        <tr>
                            <td colspan="3" class="ps-3">TOTAL GSIS REMITTANCE</td>
                            <?php foreach ($tg as $i => $v): ?>
                                <td class="text-end <?= $i === 7 ? 'pe-3 text-success' : '' ?>">₱<?= number_format($v, 2) ?></td>
                            <?php endforeach; ?>
                        </tr>
                    </tfoot>
                </table>
            </div>
        </div>
    <?php elseif ($report_type === 'remit_pagibig'): ?>
        <div class="card border-0 shadow-sm overflow-hidden">
            <div class="table-responsive">
                <table class="table table-sm table-hover align-middle mb-0">
                    <thead class="table-light text-muted small">
                        <tr>
                            <th class="ps-3">EMPLOYEE NAME</th>
                            <th>PAG-IBIG MID</th>
                            <th>OFFICE</th>
                            <th class="text-end">PS</th>
                            <th class="text-end">GS (MATCH)</th>
                            <th class="text-end">MP2</th>
                            <th class="text-end">LOANS</th>
                            <th class="text-end pe-3">TOTAL</th>
                        </tr>
                    </thead>
                    <tbody class="small">
                        <?php $tp = array_fill(0, 5, 0.0); foreach ($results as $row):
                            $d = $row['deducts'];
                            $ps = (float) $d['pagibig_premium'];
                            $gs = $ps > 0 ? min(200.0, $ps) : 0.0;
                            $mp2 = (float) $d['pagibig_mp2'];
                            $loan = (float) $d['pagibig_loan'];
                            $tot = round($ps + $gs + $mp2 + $loan, 2);
                            foreach ([$ps, $gs, $mp2, $loan, $tot] as $i => $v) $tp[$i] += $v;
                        ?>
                        <tr>
                            <td class="ps-3 fw-bold"><?= esc($row['full_name']) ?></td>
                            <td class="font-monospace"><?= esc($row['pagibig_mid'] ?: '—') ?></td>
                            <td><?= esc($row['office_name']) ?></td>
                            <td class="text-end">₱<?= number_format($ps, 2) ?></td>
                            <td class="text-end text-muted">₱<?= number_format($gs, 2) ?></td>
                            <td class="text-end">₱<?= number_format($mp2, 2) ?></td>
                            <td class="text-end">₱<?= number_format($loan, 2) ?></td>
                            <td class="text-end pe-3 fw-bold">₱<?= number_format($tot, 2) ?></td>
                        </tr>
                        <?php endforeach; ?>
                    </tbody>
                    <tfoot class="table-dark small fw-bold">
                        <tr>
                            <td colspan="3" class="ps-3">TOTAL PAG-IBIG REMITTANCE</td>
                            <?php foreach ($tp as $i => $v): ?>
                                <td class="text-end <?= $i === 4 ? 'pe-3 text-success' : '' ?>">₱<?= number_format($v, 2) ?></td>
                            <?php endforeach; ?>
                        </tr>
                    </tfoot>
                </table>
            </div>
        </div>
    <?php elseif ($report_type === 'remit_phic'): ?>
        <div class="card border-0 shadow-sm overflow-hidden">
            <div class="table-responsive">
                <table class="table table-sm table-hover align-middle mb-0">
                    <thead class="table-light text-muted small">
                        <tr>
                            <th class="ps-3">EMPLOYEE NAME</th>
                            <th>PHILHEALTH PIN</th>
                            <th>OFFICE</th>
                            <th class="text-end">PS</th>
                            <th class="text-end">GS (MATCH)</th>
                            <th class="text-end">PHIC DIFF</th>
                            <th class="text-end pe-3">TOTAL</th>
                        </tr>
                    </thead>
                    <tbody class="small">
                        <?php $tph = array_fill(0, 4, 0.0); foreach ($results as $row):
                            $d = $row['deducts'];
                            $ps = (float) $d['phic']; $gs = $ps; $dif = (float) $d['phic_diff'];
                            $tot = round($ps + $gs + $dif, 2);
                            foreach ([$ps, $gs, $dif, $tot] as $i => $v) $tph[$i] += $v;
                        ?>
                        <tr>
                            <td class="ps-3 fw-bold"><?= esc($row['full_name']) ?></td>
                            <td class="font-monospace"><?= esc($row['phic_pin'] ?: '—') ?></td>
                            <td><?= esc($row['office_name']) ?></td>
                            <td class="text-end">₱<?= number_format($ps, 2) ?></td>
                            <td class="text-end text-muted">₱<?= number_format($gs, 2) ?></td>
                            <td class="text-end">₱<?= number_format($dif, 2) ?></td>
                            <td class="text-end pe-3 fw-bold">₱<?= number_format($tot, 2) ?></td>
                        </tr>
                        <?php endforeach; ?>
                    </tbody>
                    <tfoot class="table-dark small fw-bold">
                        <tr>
                            <td colspan="3" class="ps-3">TOTAL PHILHEALTH REMITTANCE</td>
                            <?php foreach ($tph as $i => $v): ?>
                                <td class="text-end <?= $i === 3 ? 'pe-3 text-success' : '' ?>">₱<?= number_format($v, 2) ?></td>
                            <?php endforeach; ?>
                        </tr>
                    </tfoot>
                </table>
            </div>
        </div>
    <?php elseif ($report_type === 'remit_bir'): ?>
        <div class="card border-0 shadow-sm overflow-hidden">
            <div class="table-responsive">
                <table class="table table-sm table-hover align-middle mb-0">
                    <thead class="table-light text-muted small">
                        <tr>
                            <th class="ps-3">EMPLOYEE NAME</th>
                            <th>TIN</th>
                            <th>OFFICE</th>
                            <th class="text-end">GROSS PAY</th>
                            <th class="text-end pe-3">WITHHOLDING TAX</th>
                        </tr>
                    </thead>
                    <tbody class="small">
                        <?php $tbG = 0.0; $tbT = 0.0; foreach ($results as $row):
                            $g = (float) $row['gross_pay']; $t = (float) $row['groups']['tax'];
                            $tbG += $g; $tbT += $t;
                        ?>
                        <tr>
                            <td class="ps-3 fw-bold"><?= esc($row['full_name']) ?></td>
                            <td class="font-monospace"><?= esc($row['tin_no'] ?: '—') ?></td>
                            <td><?= esc($row['office_name']) ?></td>
                            <td class="text-end">₱<?= number_format($g, 2) ?></td>
                            <td class="text-end pe-3 fw-bold text-danger">₱<?= number_format($t, 2) ?></td>
                        </tr>
                        <?php endforeach; ?>
                    </tbody>
                    <tfoot class="table-dark small fw-bold">
                        <tr>
                            <td colspan="3" class="ps-3">TOTAL BIR WITHHOLDING TAX</td>
                            <td class="text-end">₱<?= number_format($tbG, 2) ?></td>
                            <td class="text-end pe-3 text-success">₱<?= number_format($tbT, 2) ?></td>
                        </tr>
                    </tfoot>
                </table>
            </div>
        </div>
    <?php elseif ($report_type === 'bank_atm'): ?>
        <div class="card border-0 shadow-sm overflow-hidden">
            <div class="table-responsive">
                <table class="table table-sm table-hover align-middle mb-0">
                    <thead class="table-light text-muted small">
                        <tr>
                            <th class="ps-3">EMPLOYEE NAME</th>
                            <th>ATM ACCOUNT NO.</th>
                            <th>OFFICE</th>
                            <th class="text-end">1ST QUINCENA</th>
                            <th class="text-end">2ND QUINCENA</th>
                            <th class="text-end pe-3">TOTAL NET PAY</th>
                        </tr>
                    </thead>
                    <tbody class="small">
                        <?php $ta1 = 0.0; $ta2 = 0.0; $taN = 0.0; foreach ($results as $row):
                            $q1 = (float) ($row['first_quincena'] ?? 0);
                            $q2 = (float) ($row['second_quincena'] ?? 0);
                            $n  = (float) $row['net_pay'];
                            $ta1 += $q1; $ta2 += $q2; $taN += $n;
                        ?>
                        <tr>
                            <td class="ps-3 fw-bold"><?= esc($row['full_name']) ?></td>
                            <td class="font-monospace"><?= esc($row['atm_account_no'] ?: 'CASH / NO ATM') ?></td>
                            <td><?= esc($row['office_name']) ?></td>
                            <td class="text-end">₱<?= number_format($q1, 2) ?></td>
                            <td class="text-end">₱<?= number_format($q2, 2) ?></td>
                            <td class="text-end pe-3 fw-bold text-success">₱<?= number_format($n, 2) ?></td>
                        </tr>
                        <?php endforeach; ?>
                    </tbody>
                    <tfoot class="table-dark small fw-bold">
                        <tr>
                            <td colspan="3" class="ps-3">TOTAL BANK ATM ADVICE</td>
                            <td class="text-end">₱<?= number_format($ta1, 2) ?></td>
                            <td class="text-end">₱<?= number_format($ta2, 2) ?></td>
                            <td class="text-end pe-3 text-success">₱<?= number_format($taN, 2) ?></td>
                        </tr>
                    </tfoot>
                </table>
            </div>
        </div>
    <?php else: ?>
        <div class="card border-0 shadow-sm overflow-hidden">
            <div class="table-responsive">
                <table class="table table-hover align-middle mb-0">
                    <thead class="table-light text-muted small">
                        <tr>
                            <th class="ps-4">EMPLOYEE NAME</th>
                            <th>OFFICE</th>
                            <th class="text-end">GROSS PAY</th>
                            <th class="text-end">DEDUCTIONS</th>
                            <th class="text-end pe-4">NET PAYABLE</th>
                        </tr>
                    </thead>
                    <tbody>
                        <?php
                            $totalGross = 0; $totalDeduct = 0; $totalNet = 0;
                        ?>
                        <?php foreach ($results as $row):
                            $totalGross += $row['gross_pay'];
                            $totalDeduct += $row['total_deductions'];
                            $totalNet += $row['net_pay'];
                        ?>
                        <tr>
                            <td class="ps-4 fw-bold"><?= esc($row['full_name']) ?></td>
                            <td><?= esc($row['office_name']) ?></td>
                            <td class="text-end">₱<?= number_format($row['gross_pay'], 2) ?></td>
                            <td class="text-end text-danger">₱<?= number_format($row['total_deductions'], 2) ?></td>
                            <td class="text-end pe-4 fw-bold">₱<?= number_format($row['net_pay'], 2) ?></td>
                        </tr>
                        <?php endforeach; ?>
                    </tbody>
                    <tfoot class="table-dark">
                        <tr>
                            <td colspan="2" class="ps-4">TOTALS FOR PERIOD</td>
                            <td class="text-end">₱<?= number_format($totalGross, 2) ?></td>
                            <td class="text-end">₱<?= number_format($totalDeduct, 2) ?></td>
                            <td class="text-end pe-4 fw-bold text-success">₱<?= number_format($totalNet, 2) ?></td>
                        </tr>
                    </tfoot>
                </table>
            </div>
        </div>
    <?php endif; ?>
</div>
<?= $this->endSection() ?>