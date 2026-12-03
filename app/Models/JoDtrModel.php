<?php

namespace App\Models;

use CodeIgniter\Model;

class JoDtrModel extends Model
{
    protected $table            = 'jo_dtr_logs';
    protected $primaryKey       = 'id';
    protected $useAutoIncrement = true;
    protected $returnType       = 'array';
    protected $allowedFields    = [
        'employee_id',
        'payroll_period',
        'work_date',
        'am_in',
        'am_out',
        'pm_in',
        'pm_out',
        'rendered_seconds',
        'late_seconds',
        'undertime_seconds',
        'remarks',
        'created_at',
        'updated_at',
    ];

    public function getLogsForPeriod(int $employeeId, string $period): array
    {
        if (!$this->db->tableExists($this->table)) {
            return [];
        }
        return $this->where('employee_id', $employeeId)
                    ->where('payroll_period', $period)
                    ->orderBy('work_date', 'ASC')
                    ->findAll();
    }

    /**
     * Returns logs keyed by employee_id for a whole payroll period in a single query.
     *
     * @return array<int, list<array<string, mixed>>>
     */
    public function getLogsGroupedByEmployee(string $period): array
    {
        if (!$this->db->tableExists($this->table)) {
            return [];
        }
        $rows = $this->where('payroll_period', $period)
                     ->orderBy('work_date', 'ASC')
                     ->findAll();
        $grouped = [];
        foreach ($rows as $row) {
            $grouped[(int) $row['employee_id']][] = $row;
        }
        return $grouped;
    }
}
