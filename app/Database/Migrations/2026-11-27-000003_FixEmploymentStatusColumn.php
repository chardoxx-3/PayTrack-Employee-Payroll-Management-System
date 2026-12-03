<?php

namespace App\Database\Migrations;

use CodeIgniter\Database\Migration;

/**
 * Legacy pms_db installs defined employees.employment_status as
 * ENUM('Regular','Probationary','Contractual'), causing MySQL to silently
 * store '' whenever 'Job Order' was saved. Convert it to VARCHAR(50) and
 * backfill blank rows.
 */
class FixEmploymentStatusColumn extends Migration
{
    public function up()
    {
        if (!$this->db->tableExists('employees') || !$this->db->fieldExists('employment_status', 'employees')) {
            return;
        }

        if ($this->db->DBDriver !== 'SQLite3') {
            $this->forge->modifyColumn('employees', [
                'employment_status' => [
                    'type'       => 'VARCHAR',
                    'constraint' => 50,
                    'default'    => 'Regular',
                ],
            ]);
        }

        // Backfill JO-* employees whose status was truncated to '' or NULL
        $this->db->table('employees')
            ->groupStart()
                ->where('employment_status', '')
                ->orWhere('employment_status IS NULL', null, false)
            ->groupEnd()
            ->like('employee_id', 'JO-', 'after')
            ->update(['employment_status' => 'Job Order']);

        // Backfill any other blank/NULL status rows to Regular
        $this->db->table('employees')
            ->groupStart()
                ->where('employment_status', '')
                ->orWhere('employment_status IS NULL', null, false)
            ->groupEnd()
            ->update(['employment_status' => 'Regular']);
    }

    public function down()
    {
        // Non-destructive: keep VARCHAR(50) so Job Order records are never truncated.
    }
}
