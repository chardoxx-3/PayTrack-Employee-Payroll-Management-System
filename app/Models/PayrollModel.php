<?php

namespace App\Models;

use CodeIgniter\Model;

class PayrollModel extends Model
{
    protected $table            = 'payroll_records';
    protected $primaryKey       = 'id';
    protected $useAutoIncrement = true;
    protected $returnType       = 'array';
    protected $allowedFields    = [
        'employee_id',
        'payroll_period',
        'period_of_service',
        'refund_rata',
        'gross_pay',
        'total_deductions',
        'net_pay',
        'first_quincena',
        'second_quincena',
        'cash_paid',
        'processed_by',
        'deduction_snapshot',
        'salary_rate_snapshot',
        'employee_code_snapshot',
        'full_name_snapshot',
        'office_id_snapshot',
        'office_name_snapshot',
        'position_snapshot',
        'atm_account_no_snapshot',
        'dtr_snapshot',
    ];

    /**
     * Summary Report logic
     */
    public function getPayrollSummary($period)
    {
        return $this->selectSum('gross_pay')
                    ->selectSum('total_deductions')
                    ->selectSum('net_pay')
                    ->where('payroll_period', $period)
                    ->first();
    }
}