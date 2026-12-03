<?php

namespace App\Controllers;

use App\Libraries\DtrCalculator;
use App\Libraries\PayrollCalculator;
use App\Models\AppSettingModel;
use App\Models\AuditLogModel;
use App\Models\DeductionModel;
use App\Models\EmployeeModel;
use App\Models\JoDtrModel;
use App\Models\OfficeModel;
use App\Models\PayrollModel;
use App\Models\PayrollPeriodModel;
use DateTimeImmutable;

class Dtr extends BaseController
{
    public function index()
    {
        $period      = PayrollCalculator::sanitizePeriod($this->request->getVar('period'));
        $officeId    = $this->request->getVar('office_id');
        $search      = trim((string) $this->request->getVar('search'));
        $empModel    = new EmployeeModel();
        $officeModel = new OfficeModel();
        $dtrModel    = new JoDtrModel();
        $periodModel = new PayrollPeriodModel();

        $query = $empModel->select('employees.*, offices.office_name')
                          ->join('offices', 'offices.id = employees.office_id', 'left')
                          ->where('employees.employment_status', 'Job Order')
                          ->where('employees.is_active', 1);

        if ($officeId) {
            $query->where('employees.office_id', (int) $officeId);
        }
        if ($search !== '') {
            $query->groupStart()
                  ->like('employees.full_name', $search)
                  ->orLike('employees.employee_id', $search)
                  ->groupEnd();
        }

        $employees = $query->orderBy('employees.full_name', 'ASC')->findAll();
        $grouped   = $dtrModel->getLogsGroupedByEmployee($period);

        $rows = [];
        foreach ($employees as $emp) {
            $logs           = $grouped[(int) $emp['id']] ?? [];
            $emp['summary'] = DtrCalculator::summarizePeriod($logs, (float) ($emp['salary_rate'] ?? 0));
            $rows[]         = $emp;
        }

        return view('dtr/index', [
            'employees'    => $rows,
            'offices'      => $officeModel->getOfficesOrdered(true),
            'office_id'    => $officeId,
            'search'       => $search,
            'period'       => $period,
            'period_label' => PayrollCalculator::formatPeriodLabel($period),
            'is_locked'    => $periodModel->isLocked($period),
        ]);
    }

    public function manage($employee_id)
    {
        $period      = PayrollCalculator::sanitizePeriod($this->request->getVar('period'));
        $empModel    = new EmployeeModel();
        $dtrModel    = new JoDtrModel();
        $periodModel = new PayrollPeriodModel();

        $employee = $empModel->select('employees.*, offices.office_name')
                             ->join('offices', 'offices.id = employees.office_id', 'left')
                             ->find($employee_id);
        if (!$employee) {
            return redirect()->to('/dtr?period=' . $period)->with('error', 'Employee not found.');
        }

        $logs  = $dtrModel->getLogsForPeriod((int) $employee_id, $period);
        $byDay = [];
        foreach ($logs as $log) {
            $byDay[$log['work_date']] = $log;
        }

        $calendar = $this->buildMonthCalendar($period, $byDay);
        $summary  = DtrCalculator::summarizePeriod($logs, (float) ($employee['salary_rate'] ?? 0));

        return view('dtr/manage', [
            'employee'     => $employee,
            'calendar'     => $calendar,
            'summary'      => $summary,
            'rates'        => DtrCalculator::ratesForDaily((float) ($employee['salary_rate'] ?? 0)),
            'period'       => $period,
            'period_label' => PayrollCalculator::formatPeriodLabel($period),
            'is_locked'    => $periodModel->isLocked($period),
        ]);
    }

    public function save()
    {
        $empId       = (int) $this->request->getPost('employee_id');
        $period      = PayrollCalculator::sanitizePeriod($this->request->getPost('period'));
        $empModel    = new EmployeeModel();
        $dtrModel    = new JoDtrModel();
        $periodModel = new PayrollPeriodModel();

        if ($periodModel->isLocked($period)) {
            return redirect()->to("/dtr/manage/{$empId}?period={$period}")
                             ->with('error', "Period {$period} is locked. Unlock it first to modify DTR.");
        }

        $emp = $empModel->select('employees.*, offices.office_name')
                        ->join('offices', 'offices.id = employees.office_id', 'left')
                        ->find($empId);
        if (!$emp) {
            return redirect()->to('/dtr?period=' . $period)->with('error', 'Employee not found.');
        }

        $days      = $this->request->getPost('days') ?? [];
        $dailyRate = (float) ($emp['salary_rate'] ?? 0);
        $now       = date('Y-m-d H:i:s');
        $savedLogs = [];

        $db = $dtrModel->db;
        $db->transBegin();
        try {
            $dtrModel->where('employee_id', $empId)
                     ->where('payroll_period', $period)
                     ->delete();

            foreach ($days as $workDate => $entry) {
                if (!preg_match('/^\d{4}-\d{2}-\d{2}$/', (string) $workDate) || strpos((string) $workDate, $period . '-') !== 0) {
                    continue;
                }
                $amIn    = trim((string) ($entry['am_in'] ?? ''));
                $amOut   = trim((string) ($entry['am_out'] ?? ''));
                $pmIn    = trim((string) ($entry['pm_in'] ?? ''));
                $pmOut   = trim((string) ($entry['pm_out'] ?? ''));
                $remarks = trim((string) ($entry['remarks'] ?? ''));

                if ($amIn === '' && $amOut === '' && $pmIn === '' && $pmOut === '' && $remarks === '') {
                    continue;
                }

                $calc = DtrCalculator::calculateDay($amIn, $amOut, $pmIn, $pmOut, $dailyRate);
                $row  = [
                    'employee_id'       => $empId,
                    'payroll_period'    => $period,
                    'work_date'         => $workDate,
                    'am_in'             => $calc['am_in'],
                    'am_out'            => $calc['am_out'],
                    'pm_in'             => $calc['pm_in'],
                    'pm_out'            => $calc['pm_out'],
                    'rendered_seconds'  => $calc['rendered_seconds'],
                    'late_seconds'      => $calc['late_seconds'],
                    'undertime_seconds' => $calc['undertime_seconds'],
                    'remarks'           => $remarks !== '' ? mb_substr($remarks, 0, 100) : null,
                    'created_at'        => $now,
                    'updated_at'        => $now,
                ];
                $dtrModel->insert($row);
                $savedLogs[] = $row;
            }

            $summary = $this->syncPayrollFromDtr($emp, $period, $savedLogs);

            if ($db->transStatus() === false) {
                throw new \RuntimeException('Database error while saving DTR.');
            }
            $db->transCommit();
        } catch (\Throwable $e) {
            $db->transRollback();
            return redirect()->to("/dtr/manage/{$empId}?period={$period}")
                             ->with('error', 'Failed to save DTR: ' . $e->getMessage());
        }

        AuditLogModel::record(
            'dtr.save',
            'employee',
            $empId,
            sprintf('%s (%s): %s rendered, gross=%.2f', $emp['full_name'], $period, $summary['rendered_formatted'], $summary['gross_earned'])
        );

        return redirect()->to("/dtr/manage/{$empId}?period={$period}")->with(
            'success',
            "DTR saved & payroll synced for {$emp['full_name']} ({$period}): {$summary['rendered_formatted']} rendered, ₱" . number_format($summary['gross_earned'], 2) . ' earned.'
        );
    }

    /**
     * Imports biometric attendance logs (.csv or .xlsx) for a single JO employee & period.
     * Supports standard 5/6-column sheets (Date, AM In, AM Out, PM In, PM Out[, Remarks])
     * as well as raw timestamp logs (DateTime or Date + Time) grouped by date.
     */
    public function importBiometric()
    {
        $empId  = (int) $this->request->getPost('employee_id');
        $period = PayrollCalculator::sanitizePeriod($this->request->getPost('period'));

        if ((new PayrollPeriodModel())->isLocked($period)) {
            return redirect()->to("/dtr/manage/{$empId}?period={$period}")
                             ->with('error', "Period {$period} is locked. Unlock it first to import DTR.");
        }

        $emp = (new EmployeeModel())->select('employees.*, offices.office_name')
                                    ->join('offices', 'offices.id = employees.office_id', 'left')
                                    ->find($empId);
        if (!$emp) {
            return redirect()->to('/dtr?period=' . $period)->with('error', 'Employee not found.');
        }

        $file = $this->request->getFile('dtr_file');
        if (!$file || !$file->isValid()) {
            return redirect()->to("/dtr/manage/{$empId}?period={$period}")
                             ->with('error', 'Please select a valid CSV or Excel (.xlsx) DTR file.');
        }
        $ext = strtolower($file->getClientExtension());
        if (!in_array($ext, ['csv', 'txt', 'xlsx', 'xls'], true)) {
            return redirect()->to("/dtr/manage/{$empId}?period={$period}")
                             ->with('error', 'Only .csv, .txt, .xlsx, or .xls attendance files are allowed.');
        }
        if ($file->getSize() > 10 * 1024 * 1024) {
            return redirect()->to("/dtr/manage/{$empId}?period={$period}")
                             ->with('error', 'DTR file exceeds the 10 MB safety limit.');
        }

        try {
            $ext = strtolower($file->getClientExtension());
            $rawRows = [];
            if ($ext === 'csv' || $ext === 'txt') {
                $fh = fopen($file->getTempName(), 'rb');
                if ($fh !== false) {
                    while (($cols = fgetcsv($fh)) !== false) {
                        $rawRows[] = $cols;
                    }
                    fclose($fh);
                }
            } else {
                $spreadsheet = \PhpOffice\PhpSpreadsheet\IOFactory::load($file->getTempName());
                $rawRows     = $spreadsheet->getActiveSheet()->toArray(null, true, true, false);
            }
        } catch (\Throwable $e) {
            return redirect()->to("/dtr/manage/{$empId}?period={$period}")
                             ->with('error', 'Could not read DTR file: ' . $e->getMessage());
        }

        $byDate = [];
        foreach ($rawRows as $cols) {
            $first = trim((string) ($cols[0] ?? ''));
            if ($first === '') {
                continue;
            }
            $date = $this->parseImportDate($first);
            if ($date === null || strpos($date, $period . '-') !== 0) {
                continue;
            }

            // Detect 4-slot layout (Date, AM In, AM Out, PM In, PM Out[, Remarks]) vs raw punch log
            if (count($cols) >= 4 && (trim((string) ($cols[2] ?? '')) !== '' || trim((string) ($cols[3] ?? '')) !== '' || trim((string) ($cols[4] ?? '')) !== '')) {
                $byDate[$date] = [
                    'am_in'   => $this->parseImportTime($cols[1] ?? null),
                    'am_out'  => $this->parseImportTime($cols[2] ?? null),
                    'pm_in'   => $this->parseImportTime($cols[3] ?? null),
                    'pm_out'  => $this->parseImportTime($cols[4] ?? null),
                    'remarks' => trim((string) ($cols[5] ?? '')),
                ];
            } else {
                // Raw punch row: either "YYYY-MM-DD HH:MM:SS" in col 0 or Date in col 0 + Time in col 1
                $punchTime = trim((string) ($cols[1] ?? ''));
                if ($punchTime === '' && preg_match('/\b(\d{1,2}:\d{2}(?::\d{2})?)/', $first, $tm)) {
                    $punchTime = $tm[1];
                }
                $norm = $this->parseImportTime($punchTime);
                if ($norm !== null) {
                    $byDate[$date]['_punches'][] = $norm;
                }
            }
        }

        // Convert grouped raw punches into AM/PM slots
        foreach ($byDate as $date => $entry) {
            if (!isset($entry['_punches'])) {
                continue;
            }
            $punches = array_values(array_unique($entry['_punches']));
            sort($punches);
            $am = [];
            $pm = [];
            foreach ($punches as $p) {
                if (DtrCalculator::parseTimeToSeconds($p) < 45000) { // before 12:30 -> AM
                    $am[] = $p;
                } else {
                    $pm[] = $p;
                }
            }
            $byDate[$date] = [
                'am_in'   => $am[0] ?? null,
                'am_out'  => count($am) >= 2 ? end($am) : null,
                'pm_in'   => $pm[0] ?? null,
                'pm_out'  => count($pm) >= 2 ? end($pm) : null,
                'remarks' => 'Biometric import',
            ];
        }

        if (empty($byDate)) {
            return redirect()->to("/dtr/manage/{$empId}?period={$period}")
                             ->with('error', "No attendance rows matching {$period} were found in the uploaded file.");
        }

        $dtrModel  = new JoDtrModel();
        $dailyRate = (float) ($emp['salary_rate'] ?? 0);
        $now       = date('Y-m-d H:i:s');
        $db        = $dtrModel->db;

        $db->transBegin();
        try {
            foreach ($byDate as $date => $slot) {
                $calc = DtrCalculator::calculateDay($slot['am_in'], $slot['am_out'], $slot['pm_in'], $slot['pm_out'], $dailyRate);
                $row  = [
                    'employee_id'       => $empId,
                    'payroll_period'    => $period,
                    'work_date'         => $date,
                    'am_in'             => $calc['am_in'],
                    'am_out'            => $calc['am_out'],
                    'pm_in'             => $calc['pm_in'],
                    'pm_out'            => $calc['pm_out'],
                    'rendered_seconds'  => $calc['rendered_seconds'],
                    'late_seconds'      => $calc['late_seconds'],
                    'undertime_seconds' => $calc['undertime_seconds'],
                    'remarks'           => $slot['remarks'] !== '' ? mb_substr($slot['remarks'], 0, 100) : null,
                    'updated_at'        => $now,
                ];
                $existing = $dtrModel->where('employee_id', $empId)->where('work_date', $date)->first();
                if ($existing) {
                    $dtrModel->update($existing['id'], $row);
                } else {
                    $row['created_at'] = $now;
                    $dtrModel->insert($row);
                }
            }

            $allLogs = $dtrModel->getLogsForPeriod($empId, $period);
            $summary = $this->syncPayrollFromDtr($emp, $period, $allLogs);

            if ($db->transStatus() === false) {
                throw new \RuntimeException('Database error while importing DTR.');
            }
            $db->transCommit();
        } catch (\Throwable $e) {
            $db->transRollback();
            return redirect()->to("/dtr/manage/{$empId}?period={$period}")
                             ->with('error', 'Failed to import DTR: ' . $e->getMessage());
        }

        AuditLogModel::record(
            'dtr.import',
            'employee',
            $empId,
            sprintf('Imported %d day(s) for %s (%s): %s rendered', count($byDate), $emp['full_name'], $period, $summary['rendered_formatted'])
        );

        return redirect()->to("/dtr/manage/{$empId}?period={$period}")->with(
            'success',
            'Imported ' . count($byDate) . " day(s) & synced payroll for {$emp['full_name']} ({$summary['rendered_formatted']}, ₱" . number_format($summary['gross_earned'], 2) . ').'
        );
    }

    private function parseImportDate(string $raw): ?string
    {
        if (preg_match('/(\d{4}-\d{2}-\d{2})/', $raw, $m)) {
            return $m[1];
        }
        $ts = strtotime($raw);
        return $ts !== false ? date('Y-m-d', $ts) : null;
    }

    private function parseImportTime($raw): ?string
    {
        $str = trim((string) ($raw ?? ''));
        if ($str === '') {
            return null;
        }
        $direct = DtrCalculator::normalizeTime($str);
        if ($direct !== null) {
            return $direct;
        }
        $ts = strtotime($str);
        return $ts !== false ? date('H:i:s', $ts) : null;
    }

    public function printDtr($employee_id)
    {
        $period   = PayrollCalculator::sanitizePeriod($this->request->getVar('period'));
        $empModel = new EmployeeModel();
        $dtrModel = new JoDtrModel();
        $settings = (new AppSettingModel())->getAllSettings();

        $employee = $empModel->select('employees.*, offices.office_name')
                             ->join('offices', 'offices.id = employees.office_id', 'left')
                             ->find($employee_id);
        if (!$employee) {
            throw \CodeIgniter\Exceptions\PageNotFoundException::forPageNotFound();
        }

        $logs  = $dtrModel->getLogsForPeriod((int) $employee_id, $period);
        $byDay = [];
        foreach ($logs as $log) {
            $byDay[$log['work_date']] = $log;
        }

        return view('dtr/print', [
            'employee'     => $employee,
            'calendar'     => $this->buildMonthCalendar($period, $byDay),
            'summary'      => DtrCalculator::summarizePeriod($logs, (float) ($employee['salary_rate'] ?? 0)),
            'rates'        => DtrCalculator::ratesForDaily((float) ($employee['salary_rate'] ?? 0)),
            'period'       => $period,
            'period_label' => PayrollCalculator::formatPeriodLabel($period),
            'settings'     => $settings,
        ]);
    }

    private function buildMonthCalendar(string $period, array $logsByDate): array
    {
        $first = DateTimeImmutable::createFromFormat('!Y-m', $period) ?: new DateTimeImmutable('first day of this month');
        $daysInMonth = (int) $first->format('t');
        $rows = [];
        for ($d = 1; $d <= $daysInMonth; $d++) {
            $dt   = $first->setDate((int) $first->format('Y'), (int) $first->format('m'), $d);
            $date = $dt->format('Y-m-d');
            $log  = $logsByDate[$date] ?? null;
            $rows[] = [
                'day'        => $d,
                'work_date'  => $date,
                'dow'        => $dt->format('D'),
                'is_weekend' => in_array($dt->format('N'), ['6', '7'], true),
                'am_in'      => $log['am_in'] ?? '',
                'am_out'     => $log['am_out'] ?? '',
                'pm_in'      => $log['pm_in'] ?? '',
                'pm_out'     => $log['pm_out'] ?? '',
                'rendered_seconds'  => (int) ($log['rendered_seconds'] ?? 0),
                'late_seconds'      => (int) ($log['late_seconds'] ?? 0),
                'undertime_seconds' => (int) ($log['undertime_seconds'] ?? 0),
                'remarks'    => $log['remarks'] ?? '',
            ];
        }
        return $rows;
    }

    private function syncPayrollFromDtr(array $emp, string $period, array $logs): array
    {
        $payrollModel = new PayrollModel();
        $deductModel  = new DeductionModel();

        $empId      = (int) $emp['id'];
        $dailyRate  = (float) ($emp['salary_rate'] ?? 0);
        $summary    = DtrCalculator::summarizePeriod($logs, $dailyRate);
        $existing   = $payrollModel->where('employee_id', $empId)->where('payroll_period', $period)->first();
        $deductRow  = $deductModel->where('employee_id', $empId)->first() ?? [];
        $deductions = PayrollCalculator::normalizeDeductions($deductRow);

        $refundRata      = (float) ($existing['refund_rata'] ?? 0);
        $grossPay        = round($summary['gross_earned'] + $refundRata, 2);
        $totalDeductions = PayrollCalculator::totalDeductions($deductions);
        $netPay          = round($grossPay - $totalDeductions, 2);

        // Actual rendered half-month pay (1-15 vs 16-end), clamped cleanly so q1 + q2 === net_pay
        $firstQ  = $netPay > 0 ? round(min($summary['first_quincena_earned'], $netPay), 2) : 0.0;
        $secondQ = round($netPay - $firstQ, 2);

        $payrollData = [
            'period_of_service'       => $existing['period_of_service'] ?? PayrollCalculator::periodDateRange($period),
            'refund_rata'             => $refundRata,
            'gross_pay'               => $grossPay,
            'total_deductions'        => $totalDeductions,
            'net_pay'                 => $netPay,
            'first_quincena'          => $firstQ,
            'second_quincena'         => $secondQ,
            'cash_paid'               => $netPay,
            'processed_by'            => session()->get('id') ?: null,
            'deduction_snapshot'      => json_encode($deductions),
            'dtr_snapshot'            => $summary['dtr_snapshot'],
            'salary_rate_snapshot'    => $summary['gross_earned'],
            'employee_code_snapshot'  => $emp['employee_id'],
            'full_name_snapshot'      => $emp['full_name'],
            'office_id_snapshot'      => $emp['office_id'] ? (int) $emp['office_id'] : null,
            'office_name_snapshot'    => $emp['office_name'] ?? null,
            'position_snapshot'       => $emp['position'] ?? '',
            'atm_account_no_snapshot' => $emp['atm_account_no'] ?? null,
        ];

        if ($existing) {
            $payrollModel->update($existing['id'], $payrollData);
        } else {
            $payrollData['employee_id']    = $empId;
            $payrollData['payroll_period'] = $period;
            $payrollModel->insert($payrollData);
        }

        return $summary;
    }
}
