<?php

namespace App\Database\Migrations;

use CodeIgniter\Database\Migration;

/**
 * Adds LGU statutory ID fields on employees, immutable audit_logs table,
 * and COA 4-box signatory defaults (Municipal Accountant & HRMO/Dept. Head).
 */
class AddLguAuditAndStatutoryFields extends Migration
{
    public function up()
    {
        // 1. Optional statutory ID numbers for LGU remittance lists
        $empFields = [
            'gsis_bp_no'  => ['type' => 'VARCHAR', 'constraint' => 50, 'null' => true],
            'pagibig_mid' => ['type' => 'VARCHAR', 'constraint' => 50, 'null' => true],
            'phic_pin'    => ['type' => 'VARCHAR', 'constraint' => 50, 'null' => true],
            'tin_no'      => ['type' => 'VARCHAR', 'constraint' => 50, 'null' => true],
        ];
        $toAdd = [];
        foreach ($empFields as $col => $def) {
            if ($this->db->tableExists('employees') && !$this->db->fieldExists($col, 'employees')) {
                $toAdd[$col] = $def;
            }
        }
        if ($toAdd !== []) {
            $this->forge->addColumn('employees', $toAdd);
        }

        // 2. Audit logs table
        $this->forge->addField([
            'id' => [
                'type'           => 'INT',
                'constraint'     => 11,
                'unsigned'       => true,
                'auto_increment' => true,
            ],
            'user_id' => [
                'type'       => 'INT',
                'constraint' => 11,
                'unsigned'   => true,
                'null'       => true,
            ],
            'username' => [
                'type'       => 'VARCHAR',
                'constraint' => 100,
                'null'       => true,
            ],
            'action' => [
                'type'       => 'VARCHAR',
                'constraint' => 80,
            ],
            'entity_type' => [
                'type'       => 'VARCHAR',
                'constraint' => 50,
                'null'       => true,
            ],
            'entity_id' => [
                'type'       => 'VARCHAR',
                'constraint' => 50,
                'null'       => true,
            ],
            'details' => [
                'type' => 'TEXT',
                'null' => true,
            ],
            'created_at' => [
                'type' => 'DATETIME',
                'null' => true,
            ],
        ]);
        $this->forge->addKey('id', true);
        $this->forge->createTable('audit_logs', true);

        $auditTable = $this->db->prefixTable('audit_logs');
        $this->createIndexSafe("CREATE INDEX idx_audit_logs_created ON {$auditTable} (created_at)");
        $this->createIndexSafe("CREATE INDEX idx_audit_logs_action ON {$auditTable} (action)");

        // 3. Seed Accountant & HRMO/Dept Head defaults for 4-box COA General Payroll
        if ($this->db->tableExists('app_settings')) {
            $extraDefaults = [
                'accountant_name'  => 'MUNICIPAL ACCOUNTANT',
                'accountant_title' => 'Municipal Accountant',
                'hrmo_name'        => 'DEPARTMENT HEAD / HRMO',
                'hrmo_title'       => 'Department Head / HRMO',
            ];
            $now = date('Y-m-d H:i:s');
            foreach ($extraDefaults as $key => $val) {
                $exists = $this->db->table('app_settings')->where('setting_key', $key)->countAllResults();
                if ($exists === 0) {
                    $this->db->table('app_settings')->insert([
                        'setting_key'   => $key,
                        'setting_value' => $val,
                        'updated_at'    => $now,
                    ]);
                }
            }
        }
    }

    public function down()
    {
        $this->forge->dropTable('audit_logs', true);
        foreach (['gsis_bp_no', 'pagibig_mid', 'phic_pin', 'tin_no'] as $col) {
            if ($this->db->tableExists('employees') && $this->db->fieldExists($col, 'employees')) {
                $this->forge->dropColumn('employees', $col);
            }
        }
    }

    private function createIndexSafe(string $sql): void
    {
        try {
            $this->db->query($sql);
        } catch (\Throwable $e) {
            // Index already exists.
        }
    }
}
