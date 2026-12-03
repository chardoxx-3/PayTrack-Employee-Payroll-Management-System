<?php

namespace App\Database\Migrations;

use CodeIgniter\Database\Migration;

class AddJoDtrTables extends Migration
{
    public function up()
    {
        $this->forge->addField([
            'id' => [
                'type'           => 'INT',
                'constraint'     => 11,
                'unsigned'       => true,
                'auto_increment' => true,
            ],
            'employee_id' => [
                'type'       => 'INT',
                'constraint' => 11,
                'unsigned'   => true,
            ],
            'payroll_period' => [
                'type'       => 'VARCHAR',
                'constraint' => 7,
            ],
            'work_date' => [
                'type' => 'DATE',
            ],
            'am_in' => [
                'type'       => 'VARCHAR',
                'constraint' => 8,
                'null'       => true,
            ],
            'am_out' => [
                'type'       => 'VARCHAR',
                'constraint' => 8,
                'null'       => true,
            ],
            'pm_in' => [
                'type'       => 'VARCHAR',
                'constraint' => 8,
                'null'       => true,
            ],
            'pm_out' => [
                'type'       => 'VARCHAR',
                'constraint' => 8,
                'null'       => true,
            ],
            'rendered_seconds' => [
                'type'       => 'INT',
                'constraint' => 11,
                'unsigned'   => true,
                'default'    => 0,
            ],
            'late_seconds' => [
                'type'       => 'INT',
                'constraint' => 11,
                'unsigned'   => true,
                'default'    => 0,
            ],
            'undertime_seconds' => [
                'type'       => 'INT',
                'constraint' => 11,
                'unsigned'   => true,
                'default'    => 0,
            ],
            'remarks' => [
                'type'       => 'VARCHAR',
                'constraint' => 100,
                'null'       => true,
            ],
            'created_at' => [
                'type' => 'DATETIME',
                'null' => true,
            ],
            'updated_at' => [
                'type' => 'DATETIME',
                'null' => true,
            ],
        ]);
        $this->forge->addKey('id', true);
        $this->forge->createTable('jo_dtr_logs', true);

        $dtrTable = $this->db->prefixTable('jo_dtr_logs');
        $this->createIndexSafe("CREATE UNIQUE INDEX ux_jo_dtr_emp_date ON {$dtrTable} (employee_id, work_date)");
        $this->createIndexSafe("CREATE INDEX idx_jo_dtr_emp_period ON {$dtrTable} (employee_id, payroll_period)");

        if (!$this->db->fieldExists('dtr_snapshot', 'payroll_records')) {
            $this->forge->addColumn('payroll_records', [
                'dtr_snapshot' => [
                    'type' => 'TEXT',
                    'null' => true,
                ],
            ]);
        }
    }

    public function down()
    {
        $this->forge->dropTable('jo_dtr_logs', true);
        if ($this->db->fieldExists('dtr_snapshot', 'payroll_records')) {
            $this->forge->dropColumn('payroll_records', 'dtr_snapshot');
        }
    }

    private function createIndexSafe(string $sql): void
    {
        try {
            $this->db->query($sql);
        } catch (\Throwable $e) {
            // Index already exists on re-run.
        }
    }
}
