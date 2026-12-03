<?php

namespace App\Controllers;

use App\Libraries\PayrollCalculator;
use App\Models\AppSettingModel;
use App\Models\OfficeModel;
use App\Models\PayrollModel;
use PhpOffice\PhpSpreadsheet\Spreadsheet;
use PhpOffice\PhpSpreadsheet\Writer\Xlsx;

class Report extends BaseController
{
    public function index()
    {
        $officeModel  = new OfficeModel();
        $payrollModel = new PayrollModel();

        $period  = PayrollCalculator::sanitizePeriod($this->request->getVar('period'));
        $summary = $payrollModel->getPayrollSummary($period);

        return view('report/index', [
            'offices'          => $officeModel->getOfficesOrdered(),
            'period'           => $period,
            'period_label'     => PayrollCalculator::formatPeriodLabel($period),
            'total_gross'      => (float) ($summary['gross_pay'] ?? 0),
            'total_deductions' => (float) ($summary['total_deductions'] ?? 0),
            'total_net'        => (float) ($summary['net_pay'] ?? 0),
            'total_employees'  => $payrollModel->where('payroll_period', $period)->countAllResults(),
        ]);
    }

    public function generate()
    {
        $data = $this->buildReportPayload();
        return view('report/summary', $data);
    }

    public function exportExcel()
    {
        $data        = $this->buildReportPayload();
        $settings    = (new AppSettingModel())->getAllSettings();
        $spreadsheet = new Spreadsheet();
        $sheet       = $spreadsheet->getActiveSheet();
        $sheet->setTitle('Report');

        $sheet->setCellValue('A1', ($settings['lgu_name'] ?? 'LGU-MAHINOG') . ' — ' . $data['report_title']);
        $sheet->setCellValue('A2', 'Office Scope: ' . $data['office_name'] . ' | Generated: ' . date('F d, Y'));
        $sheet->getStyle('A1')->getFont()->setBold(true)->setSize(12);

        $table = $this->buildExportTable($data);
        $headers = $table['headers'];
        $rows    = $table['rows'];
        $totals  = $table['totals'];

        $colIdx = 1;
        foreach ($headers as $h) {
            $coord = \PhpOffice\PhpSpreadsheet\Cell\Coordinate::stringFromColumnIndex($colIdx++) . '4';
            $sheet->setCellValue($coord, $h);
            $sheet->getStyle($coord)->getFont()->setBold(true);
        }

        $rNum = 5;
        foreach ($rows as $row) {
            $c = 1;
            foreach ($row as $val) {
                $coord = \PhpOffice\PhpSpreadsheet\Cell\Coordinate::stringFromColumnIndex($c++) . $rNum;
                if (is_float($val)) {
                    $sheet->setCellValue($coord, $val);
                    $sheet->getStyle($coord)->getNumberFormat()->setFormatCode('#,##0.00');
                } else {
                    $sheet->setCellValueExplicit($coord, PayrollCalculator::safeSpreadsheetText((string) $val), \PhpOffice\PhpSpreadsheet\Cell\DataType::TYPE_STRING);
                }
            }
            $rNum++;
        }

        if (!empty($totals)) {
            $c = 1;
            foreach ($totals as $val) {
                $coord = \PhpOffice\PhpSpreadsheet\Cell\Coordinate::stringFromColumnIndex($c++) . $rNum;
                if (is_float($val)) {
                    $sheet->setCellValue($coord, $val);
                    $sheet->getStyle($coord)->getNumberFormat()->setFormatCode('#,##0.00');
                } else {
                    $sheet->setCellValue($coord, (string) $val);
                }
                $sheet->getStyle($coord)->getFont()->setBold(true);
            }
        }

        for ($i = 1; $i <= count($headers); $i++) {
            $sheet->getColumnDimension(\PhpOffice\PhpSpreadsheet\Cell\Coordinate::stringFromColumnIndex($i))->setAutoSize(true);
        }

        $safeSlug = preg_replace('/[^a-zA-Z0-9_-]/', '_', $data['report_type'] . '_' . $data['period']);
        $filename = 'paytrack_' . $safeSlug . '.xlsx';

        $writer = new Xlsx($spreadsheet);
        header('Content-Type: application/vnd.openxmlformats-officedocument.spreadsheetml.sheet');
        header('Content-Disposition: attachment;filename="' . $filename . '"');
        header('Cache-Control: max-age=0');
        header('Expires: 0');
        $writer->save('php://output');
        exit;
    }

    /**
     * Shared payload builder used by both HTML views and Excel exports (also unit-testable).
     */
    public function buildReportPayload(): array
    {
        $officeModel = new OfficeModel();
        $db          = \Config\Database::connect();

        $type     = (string) ($this->request->getVar('report_type') ?? 'period');
        $period   = PayrollCalculator::sanitizePeriod($this->request->getVar('period'));
        $quarter  = (string) ($this->request->getVar('quarter') ?? 'Q1');
        $year     = preg_replace('/[^0-9]/', '', (string) ($this->request->getVar('year') ?? date('Y'))) ?: date('Y');
        $officeId = $this->request->getVar('office_id') ?? 'all';

        $data = [
            'report_type'     => $type,
            'period'          => $period,
            'quarter'         => $quarter,
            'year'            => $year,
            'office_id'       => $officeId,
            'periodFormatted' => PayrollCalculator::formatPeriodLabel($period),
            'office_name'     => 'All Offices',
        ];

        if ($officeId !== 'all' && $officeId !== '') {
            $office = $officeModel->find($officeId);
            $data['office_name'] = $office['office_name'] ?? 'Unknown';
        }

        if ($type === 'quarterly') {
            $quarterMonths = [
                'Q1' => ["{$year}-01", "{$year}-02", "{$year}-03"],
                'Q2' => ["{$year}-04", "{$year}-05", "{$year}-06"],
                'Q3' => ["{$year}-07", "{$year}-08", "{$year}-09"],
                'Q4' => ["{$year}-10", "{$year}-11", "{$year}-12"],
            ];
            $periods                 = $quarterMonths[$quarter] ?? $quarterMonths['Q1'];
            $data['periodFormatted'] = "{$quarter} {$year}";
            $data['results']         = $this->querySnapshotRows($db, $periods, $officeId);
            $data['report_title']    = "Quarterly Payroll Summary ({$quarter} {$year})";
        } elseif ($type === 'annual') {
            $periods = [];
            for ($m = 1; $m <= 12; $m++) {
                $periods[] = sprintf('%s-%02d', $year, $m);
            }
            $data['periodFormatted'] = $year;
            $data['results']         = $this->querySnapshotRows($db, $periods, $officeId);
            $data['report_title']    = "Annual Payroll Summary ({$year})";
        } elseif ($type === 'office') {
            $rows    = $this->querySnapshotRows($db, [$period], 'all');
            $grouped = [];
            foreach ($rows as $row) {
                $oName = $row['office_name'] ?: 'Unassigned';
                if (!isset($grouped[$oName])) {
                    $grouped[$oName] = [
                        'office_name'      => $oName,
                        'employees'        => [],
                        'total_gross'      => 0.0,
                        'total_deductions' => 0.0,
                        'total_net'        => 0.0,
                        'count'            => 0,
                    ];
                }
                $grouped[$oName]['employees'][]       = $row;
                $grouped[$oName]['total_gross']      += (float) $row['gross_pay'];
                $grouped[$oName]['total_deductions'] += (float) $row['total_deductions'];
                $grouped[$oName]['total_net']        += (float) $row['net_pay'];
                $grouped[$oName]['count']++;
            }
            $data['results']      = array_values($grouped);
            $data['office_name']  = 'All Offices';
            $data['report_title'] = 'Office-wise Payroll Summary (' . $data['periodFormatted'] . ')';
        } elseif ($type === 'deductions') {
            $data['results']      = $this->querySnapshotRows($db, [$period], $officeId);
            $data['report_title'] = 'Deduction Analysis (' . $data['periodFormatted'] . ')';
        } elseif ($type === 'remit_gsis') {
            $rows = $this->querySnapshotRows($db, [$period], $officeId);
            $data['results']      = array_values(array_filter($rows, fn ($r) => $r['groups']['gsis'] > 0));
            $data['report_title'] = 'GSIS Remittance List (' . $data['periodFormatted'] . ')';
        } elseif ($type === 'remit_pagibig') {
            $rows = $this->querySnapshotRows($db, [$period], $officeId);
            $data['results']      = array_values(array_filter($rows, fn ($r) => $r['groups']['pagibig'] > 0));
            $data['report_title'] = 'Pag-IBIG Remittance List (' . $data['periodFormatted'] . ')';
        } elseif ($type === 'remit_phic') {
            $rows = $this->querySnapshotRows($db, [$period], $officeId);
            $data['results']      = array_values(array_filter($rows, fn ($r) => $r['groups']['phic'] > 0));
            $data['report_title'] = 'PhilHealth Remittance List (' . $data['periodFormatted'] . ')';
        } elseif ($type === 'remit_bir') {
            $rows = $this->querySnapshotRows($db, [$period], $officeId);
            $data['results']      = array_values(array_filter($rows, fn ($r) => $r['groups']['tax'] > 0));
            $data['report_title'] = 'BIR Withholding Tax Remittance (' . $data['periodFormatted'] . ')';
        } elseif ($type === 'bank_atm') {
            $data['results']      = $this->querySnapshotRows($db, [$period], $officeId);
            $data['report_title'] = 'Bank ATM Payroll Advice (' . $data['periodFormatted'] . ')';
        } else {
            $data['results']      = $this->querySnapshotRows($db, [$period], $officeId);
            $data['report_title'] = 'Monthly Payroll Record (' . $data['periodFormatted'] . ')';
        }

        return $data;
    }

    private function buildExportTable(array $data): array
    {
        $type    = $data['report_type'];
        $results = $data['results'];

        if ($type === 'remit_gsis') {
            $rows = [];
            $t = [0.0, 0.0, 0.0, 0.0, 0.0, 0.0, 0.0, 0.0];
            foreach ($results as $r) {
                $d   = $r['deducts'];
                $ps  = (float) $d['gsis_premium'];
                $gs  = $ps > 0 ? round($r['basic_pay'] * 0.12, 2) : 0.0;
                $ec  = $ps > 0 ? 100.0 : 0.0;
                $pol = (float) $d['gsis_policy'];
                $oth = (float) $d['gsis_other'];
                $oul = (float) $d['gsis_ouli'];
                $dif = (float) $d['gsis_diff'];
                $tot = round($ps + $gs + $ec + $pol + $oth + $oul + $dif, 2);
                $rows[] = [$r['full_name'], $r['gsis_bp_no'] ?: '-', $r['office_name'], $ps, $gs, $ec, $pol, $oth, $oul, $dif, $tot];
                $vals = [$ps, $gs, $ec, $pol, $oth, $oul, $dif, $tot];
                foreach ($vals as $i => $v) $t[$i] = round($t[$i] + $v, 2);
            }
            return [
                'headers' => ['Employee Name', 'GSIS BP No.', 'Office', 'PS (9%)', 'GS (12%)', 'EC', 'Conso/Policy', 'GFAL/MPL', 'OULI', 'GSIS Diff', 'Total Remittance'],
                'rows'    => $rows,
                'totals'  => array_merge(['TOTAL', '', ''], $t),
            ];
        }

        if ($type === 'remit_pagibig') {
            $rows = [];
            $t = [0.0, 0.0, 0.0, 0.0, 0.0];
            foreach ($results as $r) {
                $d    = $r['deducts'];
                $ps   = (float) $d['pagibig_premium'];
                $gs   = $ps > 0 ? min(200.0, $ps) : 0.0;
                $mp2  = (float) $d['pagibig_mp2'];
                $loan = (float) $d['pagibig_loan'];
                $tot  = round($ps + $gs + $mp2 + $loan, 2);
                $rows[] = [$r['full_name'], $r['pagibig_mid'] ?: '-', $r['office_name'], $ps, $gs, $mp2, $loan, $tot];
                foreach ([$ps, $gs, $mp2, $loan, $tot] as $i => $v) $t[$i] = round($t[$i] + $v, 2);
            }
            return [
                'headers' => ['Employee Name', 'Pag-IBIG MID', 'Office', 'PS', 'GS (Match)', 'MP2', 'Salary/Calamity Loan', 'Total Remittance'],
                'rows'    => $rows,
                'totals'  => array_merge(['TOTAL', '', ''], $t),
            ];
        }

        if ($type === 'remit_phic') {
            $rows = [];
            $t = [0.0, 0.0, 0.0, 0.0];
            foreach ($results as $r) {
                $d   = $r['deducts'];
                $ps  = (float) $d['phic'];
                $gs  = $ps;
                $dif = (float) $d['phic_diff'];
                $tot = round($ps + $gs + $dif, 2);
                $rows[] = [$r['full_name'], $r['phic_pin'] ?: '-', $r['office_name'], $ps, $gs, $dif, $tot];
                foreach ([$ps, $gs, $dif, $tot] as $i => $v) $t[$i] = round($t[$i] + $v, 2);
            }
            return [
                'headers' => ['Employee Name', 'PhilHealth PIN', 'Office', 'PS', 'GS (Match)', 'PHIC Diff', 'Total Remittance'],
                'rows'    => $rows,
                'totals'  => array_merge(['TOTAL', '', ''], $t),
            ];
        }

        if ($type === 'remit_bir') {
            $rows = [];
            $tGross = 0.0; $tTax = 0.0;
            foreach ($results as $r) {
                $gross = (float) $r['gross_pay'];
                $tax   = (float) $r['groups']['tax'];
                $rows[] = [$r['full_name'], $r['tin_no'] ?: '-', $r['office_name'], $gross, $tax];
                $tGross = round($tGross + $gross, 2);
                $tTax   = round($tTax + $tax, 2);
            }
            return [
                'headers' => ['Employee Name', 'TIN', 'Office', 'Gross Pay', 'Withholding Tax'],
                'rows'    => $rows,
                'totals'  => ['TOTAL', '', '', $tGross, $tTax],
            ];
        }

        if ($type === 'bank_atm') {
            $rows = [];
            $tQ1 = 0.0; $tQ2 = 0.0; $tNet = 0.0;
            foreach ($results as $r) {
                $q1  = (float) ($r['first_quincena'] ?? 0);
                $q2  = (float) ($r['second_quincena'] ?? 0);
                $net = (float) $r['net_pay'];
                $rows[] = [$r['full_name'], $r['atm_account_no'] ?: '-', $r['office_name'], $q1, $q2, $net];
                $tQ1  = round($tQ1 + $q1, 2);
                $tQ2  = round($tQ2 + $q2, 2);
                $tNet = round($tNet + $net, 2);
            }
            return [
                'headers' => ['Employee Name', 'ATM Account No.', 'Office', '1st Quincena', '2nd Quincena', 'Total Net Pay'],
                'rows'    => $rows,
                'totals'  => ['TOTAL', '', '', $tQ1, $tQ2, $tNet],
            ];
        }

        if ($type === 'deductions') {
            $rows = [];
            $t = [0.0, 0.0, 0.0, 0.0, 0.0, 0.0, 0.0];
            foreach ($results as $r) {
                $g = $r['groups'];
                $vals = [(float) $g['gsis'], (float) $g['pagibig'], (float) $g['phic'], (float) $g['banks'], (float) $g['tax'], (float) $g['other'], (float) $r['total_deductions']];
                $rows[] = array_merge([$r['full_name'], $r['office_name']], $vals);
                foreach ($vals as $i => $v) $t[$i] = round($t[$i] + $v, 2);
            }
            return [
                'headers' => ['Employee Name', 'Office', 'GSIS', 'Pag-IBIG', 'PHIC', 'Banks/Coop', 'W/Tax', 'Other', 'Total Deductions'],
                'rows'    => $rows,
                'totals'  => array_merge(['TOTAL', ''], $t),
            ];
        }

        if ($type === 'office') {
            $rows = [];
            $tG = 0.0; $tD = 0.0; $tN = 0.0;
            foreach ($results as $grp) {
                foreach ($grp['employees'] as $r) {
                    $g = (float) $r['gross_pay'];
                    $d = (float) $r['total_deductions'];
                    $n = (float) $r['net_pay'];
                    $rows[] = [$grp['office_name'], $r['full_name'], $r['position'], $g, $d, $n];
                    $tG = round($tG + $g, 2);
                    $tD = round($tD + $d, 2);
                    $tN = round($tN + $n, 2);
                }
            }
            return [
                'headers' => ['Office', 'Employee Name', 'Designation', 'Gross Pay', 'Deductions', 'Net Payable'],
                'rows'    => $rows,
                'totals'  => ['TOTAL', '', '', $tG, $tD, $tN],
            ];
        }

        // Default: period / quarterly / annual
        $rows = [];
        $tG = 0.0; $tD = 0.0; $tN = 0.0;
        foreach ($results as $r) {
            $g = (float) $r['gross_pay'];
            $d = (float) $r['total_deductions'];
            $n = (float) $r['net_pay'];
            $rows[] = [$r['payroll_period'], $r['full_name'], $r['office_name'], $g, $d, $n];
            $tG = round($tG + $g, 2);
            $tD = round($tD + $d, 2);
            $tN = round($tN + $n, 2);
        }
        return [
            'headers' => ['Period', 'Employee Name', 'Office', 'Gross Pay', 'Deductions', 'Net Payable'],
            'rows'    => $rows,
            'totals'  => ['TOTAL', '', '', $tG, $tD, $tN],
        ];
    }

    private function querySnapshotRows($db, array $periods, $officeId): array
    {
        $builder = $db->table('payroll_records pr')
            ->select('pr.*, e.full_name as live_full_name, e.position as live_position,
                      e.employee_id as live_emp_code, e.salary_rate as live_salary_rate,
                      e.atm_account_no as live_atm_account_no,
                      e.gsis_bp_no, e.pagibig_mid, e.phic_pin, e.tin_no,
                      o.office_name as live_office_name,
                      d.gsis_premium, d.gsis_policy, d.gsis_other, d.gsis_ouli, d.gsis_diff,
                      d.pagibig_premium, d.pagibig_loan, d.pagibig_mp2, d.phic, d.phic_diff,
                      d.withholding_tax, d.loans, d.government_cont, d.other_deduct,
                      d.bank_lbp, d.bank_other_payables, d.bank_mcc, d.bank_1stvb, d.bank_rbt')
            ->join('employees e', 'e.id = pr.employee_id', 'left')
            ->join('offices o', 'o.id = COALESCE(pr.office_id_snapshot, e.office_id)', 'left')
            ->join('deductions d', 'd.employee_id = pr.employee_id', 'left')
            ->whereIn('pr.payroll_period', $periods);

        if ($officeId !== 'all' && $officeId !== '' && $officeId !== null) {
            $builder->where('COALESCE(pr.office_id_snapshot, e.office_id) =', (int) $officeId, false);
        }

        $rows = $builder->orderBy('pr.payroll_period', 'ASC')
                        ->orderBy('COALESCE(pr.full_name_snapshot, e.full_name)', 'ASC', false)
                        ->get()->getResultArray();

        $out = [];
        foreach ($rows as $row) {
            $deducts              = PayrollCalculator::extractSnapshot($row);
            $refundRata           = (float) ($row['refund_rata'] ?? 0);
            $row['basic_pay']     = $row['salary_rate_snapshot'] !== null
                ? (float) $row['salary_rate_snapshot']
                : max(0.0, round((float) ($row['gross_pay'] ?? 0) - $refundRata, 2));
            $row['full_name']      = $row['full_name_snapshot'] ?: ($row['live_full_name'] ?? 'Unknown');
            $row['position']       = $row['position_snapshot'] ?: ($row['live_position'] ?? '');
            $row['emp_code']       = $row['employee_code_snapshot'] ?: ($row['live_emp_code'] ?? '');
            $row['office_name']    = $row['office_name_snapshot'] ?: ($row['live_office_name'] ?? 'Unassigned');
            $row['atm_account_no'] = ($row['atm_account_no_snapshot'] ?? '') !== '' ? $row['atm_account_no_snapshot'] : ($row['live_atm_account_no'] ?? '');
            $row['deducts']        = $deducts;
            $row['groups']         = PayrollCalculator::groupTotals($deducts);
            $out[]                 = $row;
        }
        return $out;
    }
}
