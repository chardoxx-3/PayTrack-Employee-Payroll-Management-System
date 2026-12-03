<?php

namespace App\Models;

use CodeIgniter\Model;

class DeductionModel extends Model
{
    protected $table            = 'deductions';
    protected $primaryKey       = 'id';
    protected $useAutoIncrement = true;
    protected $returnType       = 'array';
protected $allowedFields    = [
    'employee_id', 
    'withholding_tax', 
    'loans', 
    'government_cont', 
    'other_deduct',
    'gsis_premium',
    'gsis_policy',
    'gsis_other',
    'gsis_ouli',           // NEW — GSIS "OULI" row, stacks under the same GSIS column as gsis_premium
    'gsis_diff',           // NEW — GSIS "DIFF-GSIS" row, stacks under the same GSIS column
    'pagibig_premium',
    'pagibig_loan',
    'pagibig_mp2',         // NEW — Pag-IBIG "MP2" row, stacks under the same column as pagibig_loan
    'phic',
    'phic_diff',           // NEW — "PHIC-Diff" row, stacks under the same column as phic
    'bank_lbp',
    'bank_other_payables', // NEW — "Other Payables" row, stacks under the same column as bank_lbp
    'bank_mcc',
    'bank_1stvb',
    'bank_rbt'             // NEW — "RBT" row, stacks under the same column as bank_1stvb
];
}