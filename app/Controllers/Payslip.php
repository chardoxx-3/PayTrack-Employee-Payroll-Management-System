<?php

namespace App\Controllers;

use App\Libraries\PayrollCalculator;
use App\Models\AppSettingModel;
use App\Models\DeductionModel;
use App\Models\EmployeeModel;
use App\Models\OfficeModel;
use App\Models\PayrollModel;
use App\Models\PayrollPeriodModel;

class Payslip extends BaseController
{
    public function index()
    {
        $officeModel = new OfficeModel();
        $empModel    = new EmployeeModel();
        $employees   = $empModel->select('employees.id, employees.employee_id, employees.full_name, employees.employment_status, offices.office_name')
                                ->join('offices', 'offices.id = employees.office_id', 'left')
                                ->where('employees.is_active', 1)
                                ->orderBy('employees.full_name', 'ASC')
                                ->findAll();

        return view('payslip/search', [
            'offices'   => $officeModel->getOfficesOrdered(),
            'employees' => $employees,
        ]);
    }

    public function preview($employee_id)
    {
        $period   = $this->request->getVar('period');
        $settings = (new AppSettingModel())->getAllSettings();
        $db       = \Config\Database::connect();

        $builder = $db->table('payroll_records pr')
            ->select('pr.*, e.full_name as live_full_name, e.position as live_position, e.salary_rate as live_salary_rate,
                      d.gsis_premium, d.gsis_policy, d.gsis_other, d.gsis_ouli, d.gsis_diff,
                      d.pagibig_premium, d.pagibig_loan, d.pagibig_mp2, d.phic, d.phic_diff,
                      d.withholding_tax, d.loans, d.government_cont, d.other_deduct,
                      d.bank_lbp, d.bank_other_payables, d.bank_mcc, d.bank_1stvb, d.bank_rbt')
            ->join('employees e', 'e.id = pr.employee_id', 'left')
            ->join('deductions d', 'd.employee_id = pr.employee_id', 'left')
            ->where('pr.employee_id', (int) $employee_id);

        if ($period) {
            $builder->where('pr.payroll_period', PayrollCalculator::sanitizePeriod($period));
        }
        $row = $builder->orderBy('pr.payroll_period', 'DESC')->get()->getRowArray();

        if (!$row) {
            throw \CodeIgniter\Exceptions\PageNotFoundException::forPageNotFound();
        }

        $deductions = PayrollCalculator::extractSnapshot($row);
        $groups     = PayrollCalculator::groupTotals($deductions);
        $refundRata = (float) ($row['refund_rata'] ?? 0);
        $basicPay   = $row['salary_rate_snapshot'] !== null
            ? (float) $row['salary_rate_snapshot']
            : max(0.0, round((float) ($row['gross_pay'] ?? 0) - $refundRata, 2));

        $row['full_name']  = $row['full_name_snapshot'] ?: ($row['live_full_name'] ?? '');
        $row['position']   = $row['position_snapshot'] ?: ($row['live_position'] ?? '');
        $row['basic_pay']  = $basicPay;
        $row['deductions'] = $deductions;
        $row['groups']     = $groups;

        return view('payslip/preview', [
            'payslip'  => $row,
            'settings' => $settings,
        ]);
    }

    public function individual($employee_id)
    {
        $payrollModel   = new PayrollModel();
        $employeeModel  = new EmployeeModel();
        $deductionModel = new DeductionModel();
        $officeModel    = new OfficeModel();
        $settings       = (new AppSettingModel())->getAllSettings();

        $periodParam = $this->request->getVar('period');
        $payrollQuery = $payrollModel->where('employee_id', (int) $employee_id);
        if ($periodParam) {
            $payrollQuery->where('payroll_period', PayrollCalculator::sanitizePeriod($periodParam));
        }
        $payroll = $payrollQuery->orderBy('payroll_period', 'DESC')->first();

        $employee = $employeeModel->find($employee_id);
        if (!$employee && !$payroll) {
            throw \CodeIgniter\Exceptions\PageNotFoundException::forPageNotFound();
        }

        $standingDeduct = $employee ? ($deductionModel->where('employee_id', (int) $employee_id)->first() ?? []) : [];
        $deductions     = $payroll
            ? PayrollCalculator::extractSnapshot($payroll, $standingDeduct)
            : PayrollCalculator::normalizeDeductions($standingDeduct);

        $period = $payroll['payroll_period'] ?? PayrollCalculator::sanitizePeriod($periodParam);
        $se     = PayrollCalculator::periodStartEnd($period);

        $refundRata = (float) ($payroll['refund_rata'] ?? 0);
        if ($payroll && $payroll['salary_rate_snapshot'] !== null) {
            $basicPay = (float) $payroll['salary_rate_snapshot'];
        } elseif ($payroll) {
            $basicPay = max(0.0, round((float) $payroll['gross_pay'] - $refundRata, 2));
        } else {
            $basicPay = (float) ($employee['salary_rate'] ?? 0);
        }

        $calc = PayrollCalculator::computePayroll(
            $basicPay,
            $refundRata,
            $deductions,
            ($payroll && isset($payroll['first_quincena']) && (float) $payroll['first_quincena'] > 0) ? (float) $payroll['first_quincena'] : null,
            true
        );

        $officeName = $payroll['office_name_snapshot'] ?? '';
        if ($officeName === '' && !empty($employee['office_id'])) {
            $office     = $officeModel->find($employee['office_id']);
            $officeName = $office['office_name'] ?? '';
        }

        return view('payslip/individual', [
            'employee'         => [
                'full_name'  => ($payroll['full_name_snapshot'] ?? '') ?: ($employee['full_name'] ?? ''),
                'position'   => ($payroll['position_snapshot'] ?? '') ?: ($employee['position'] ?? ''),
                'basic_pay'  => $basicPay,
                'refund_rata'=> $refundRata,
                'gross_pay'  => $payroll ? (float) $payroll['gross_pay'] : $calc['gross_pay'],
                'total_deductions' => $payroll ? (float) $payroll['total_deductions'] : $calc['total_deductions'],
                'net_pay'    => $payroll ? (float) $payroll['net_pay'] : $calc['net_pay'],
                'first_quincena'  => $payroll ? (float) $payroll['first_quincena'] : $calc['first_quincena'],
                'second_quincena' => $payroll ? (float) $payroll['second_quincena'] : $calc['second_quincena'],
            ],
            'deductions'       => $deductions,
            'dtr_summary'      => !empty($payroll['dtr_snapshot']) ? json_decode((string) $payroll['dtr_snapshot'], true) : null,
            'office_name'      => $officeName,
            'period'           => $period,
            'period_start'     => $se['start'],
            'period_end'       => $se['end'],
            'settings'         => $settings,
        ]);
    }

    public function batchPrint()
    {
        $officeId    = $this->request->getVar('office_id');
        $period      = PayrollCalculator::sanitizePeriod($this->request->getVar('period'));
        $settings    = (new AppSettingModel())->getAllSettings();
        $periodModel = new PayrollPeriodModel();
        $officeModel = new OfficeModel();
        $isLocked    = $periodModel->isLocked($period);
        $db          = \Config\Database::connect();

        $officeName = 'All Offices';
        if ($officeId) {
            $office = $officeModel->find((int) $officeId);
            $officeName = $office['office_name'] ?? 'Unknown Office';
        }

        if ($isLocked) {
            $builder = $db->table('payroll_records pr')
                ->select('pr.id as payroll_id, pr.employee_id, pr.payroll_period, pr.period_of_service,
                          pr.refund_rata, pr.gross_pay, pr.total_deductions, pr.net_pay,
                          pr.first_quincena, pr.second_quincena, pr.deduction_snapshot, pr.dtr_snapshot,
                          pr.salary_rate_snapshot, pr.employee_code_snapshot, pr.full_name_snapshot,
                          pr.office_id_snapshot, pr.office_name_snapshot, pr.position_snapshot,
                          e.full_name as live_full_name, e.position as live_position,
                          e.employee_id as live_emp_code, e.salary_rate as live_salary_rate,
                          e.employment_status, o.office_name as live_office_name,
                          d.gsis_premium, d.gsis_policy, d.gsis_other, d.gsis_ouli, d.gsis_diff,
                          d.pagibig_premium, d.pagibig_loan, d.pagibig_mp2, d.phic, d.phic_diff,
                          d.withholding_tax, d.loans, d.government_cont, d.other_deduct,
                          d.bank_lbp, d.bank_other_payables, d.bank_mcc, d.bank_1stvb, d.bank_rbt')
                ->join('employees e', 'e.id = pr.employee_id', 'left')
                ->join('offices o', 'o.id = COALESCE(pr.office_id_snapshot, e.office_id)', 'left')
                ->join('deductions d', 'd.employee_id = pr.employee_id', 'left')
                ->where('pr.payroll_period', $period);

            if ($officeId) {
                $builder->where('COALESCE(pr.office_id_snapshot, e.office_id) =', (int) $officeId, false);
            }

            $rows = $builder->orderBy('COALESCE(pr.full_name_snapshot, e.full_name)', 'ASC', false)
                            ->get()->getResultArray();
        } else {
            // Draft period: include active employees (matching /payroll and individual payslip) plus any processed rows
            $rataOfficeIds = [];
            if (!$officeId) {
                foreach ($officeModel->findAll() as $o) {
                    if (PayrollCalculator::isRataOfficeName($o['office_name'] ?? '')) {
                        $rataOfficeIds[] = (int) $o['id'];
                    }
                }
            }

            $builder = $db->table('employees e')
                ->select('e.id as employee_id, e.full_name as live_full_name, e.position as live_position,
                          e.employee_id as live_emp_code, e.salary_rate as live_salary_rate,
                          e.employment_status, o.office_name as live_office_name,
                          d.gsis_premium, d.gsis_policy, d.gsis_other, d.gsis_ouli, d.gsis_diff,
                          d.pagibig_premium, d.pagibig_loan, d.pagibig_mp2, d.phic, d.phic_diff,
                          d.withholding_tax, d.loans, d.government_cont, d.other_deduct,
                          d.bank_lbp, d.bank_other_payables, d.bank_mcc, d.bank_1stvb, d.bank_rbt,
                          pr.id as payroll_id, pr.payroll_period, pr.period_of_service,
                          pr.refund_rata, pr.gross_pay, pr.total_deductions, pr.net_pay,
                          pr.first_quincena, pr.second_quincena, pr.deduction_snapshot, pr.dtr_snapshot,
                          pr.salary_rate_snapshot, pr.employee_code_snapshot, pr.full_name_snapshot,
                          pr.office_id_snapshot, pr.office_name_snapshot, pr.position_snapshot')
                ->join('offices o', 'o.id = e.office_id', 'left')
                ->join('deductions d', 'd.employee_id = e.id', 'left')
                ->join('payroll_records pr', 'pr.employee_id = e.id AND pr.payroll_period = ' . $db->escape($period), 'left')
                ->groupStart()
                    ->where('e.is_active', 1)
                    ->orWhere('pr.id IS NOT NULL', null, false)
                ->groupEnd();

            if ($officeId) {
                $builder->where('e.office_id', (int) $officeId);
            } elseif (!empty($rataOfficeIds)) {
                $builder->groupStart()
                        ->whereNotIn('e.office_id', $rataOfficeIds)
                        ->orWhere('e.office_id IS NULL')
                        ->groupEnd();
            }

            $rows = $builder->orderBy('e.full_name', 'ASC')->get()->getResultArray();
        }

        $serviceRange = PayrollCalculator::periodDateRange($period);
        $records      = [];
        foreach ($rows as $row) {
            $hasPayroll = !empty($row['payroll_id']);
            $isJo       = ($row['employment_status'] ?? 'Regular') === 'Job Order';

            // Skip unprocessed JOs (no DTR encoded yet) and unprocessed zero-rate rows
            if (!$hasPayroll && ($isJo || (float) ($row['live_salary_rate'] ?? 0) <= 0)) {
                continue;
            }

            $deducts    = $hasPayroll ? PayrollCalculator::extractSnapshot($row) : PayrollCalculator::normalizeDeductions($row);
            $refundRata = (float) ($row['refund_rata'] ?? 0);
            if ($hasPayroll && $row['salary_rate_snapshot'] !== null) {
                $basicPay = (float) $row['salary_rate_snapshot'];
            } elseif ($hasPayroll) {
                $basicPay = max(0.0, round((float) $row['gross_pay'] - $refundRata, 2));
            } else {
                $basicPay = (float) ($row['live_salary_rate'] ?? 0);
            }

            $existingQ1 = ($hasPayroll && $row['first_quincena'] !== null && (float) $row['first_quincena'] > 0)
                ? (float) $row['first_quincena']
                : null;
            $calc = PayrollCalculator::computePayroll($basicPay, $refundRata, $deducts, $existingQ1, true);
            if ($hasPayroll && $isJo) {
                $calc['first_quincena']  = (float) ($row['first_quincena'] ?? 0);
                $calc['second_quincena'] = (float) ($row['second_quincena'] ?? 0);
            }

            $row['payroll_period']    = $period;
            $row['period_of_service'] = $row['period_of_service'] ?: $serviceRange;
            $row['full_name']         = ($isLocked && !empty($row['full_name_snapshot'])) ? $row['full_name_snapshot'] : ($row['live_full_name'] ?? $row['full_name_snapshot'] ?? '');
            $row['position']          = ($isLocked && !empty($row['position_snapshot'])) ? $row['position_snapshot'] : ($row['live_position'] ?? $row['position_snapshot'] ?? '');
            $row['emp_code']          = ($isLocked && !empty($row['employee_code_snapshot'])) ? $row['employee_code_snapshot'] : ($row['live_emp_code'] ?? $row['employee_code_snapshot'] ?? '');
            $row['office_name']       = ($isLocked && !empty($row['office_name_snapshot'])) ? $row['office_name_snapshot'] : ($row['live_office_name'] ?? $row['office_name_snapshot'] ?? '');
            $row['basic_pay']         = $basicPay;
            $row['refund_rata']       = $refundRata;
            $row['gross_pay']         = $hasPayroll ? (float) $row['gross_pay'] : $calc['gross_pay'];
            $row['total_deductions']  = $hasPayroll ? (float) $row['total_deductions'] : $calc['total_deductions'];
            $row['net_pay']           = $hasPayroll ? (float) $row['net_pay'] : $calc['net_pay'];
            $row['first_quincena']    = $calc['first_quincena'];
            $row['second_quincena']   = $calc['second_quincena'];
            $row['is_processed']      = $hasPayroll;
            $row['dtr_summary']       = !empty($row['dtr_snapshot']) ? json_decode((string) $row['dtr_snapshot'], true) : null;
            $row['deductions']        = $deducts;
            $row['groups']            = PayrollCalculator::groupTotals($deducts);
            $records[]                = $row;
        }

        return view('payslip/batch_print', [
            'records'      => $records,
            'settings'     => $settings,
            'period'       => $period,
            'period_label' => PayrollCalculator::formatPeriodLabel($period),
            'office_id'    => $officeId,
            'office_name'  => $officeName,
            'is_locked'    => $isLocked,
        ]);
    }
}
