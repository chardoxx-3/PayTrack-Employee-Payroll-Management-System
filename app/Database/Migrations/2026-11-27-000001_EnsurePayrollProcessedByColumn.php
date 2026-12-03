<?php

namespace App\Database\Migrations;

use CodeIgniter\Database\Migration;

class EnsurePayrollProcessedByColumn extends Migration
{
    public function up()
    {
        if (!$this->db->fieldExists('processed_by', 'payroll_records')) {
            $this->forge->addColumn('payroll_records', [
                'processed_by' => [
                    'type'       => 'INT',
                    'constraint' => 11,
                    'unsigned'   => true,
                    'null'       => true,
                ],
            ]);
        }
    }

    public function down()
    {
        // Keep column intact on rollback to avoid dropping audit data on legacy DBs
    }
}
