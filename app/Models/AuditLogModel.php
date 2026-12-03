<?php

namespace App\Models;

use CodeIgniter\Model;

class AuditLogModel extends Model
{
    protected $table            = 'audit_logs';
    protected $primaryKey       = 'id';
    protected $useAutoIncrement = true;
    protected $returnType       = 'array';
    protected $allowedFields    = [
        'user_id',
        'username',
        'action',
        'entity_type',
        'entity_id',
        'details',
        'created_at',
    ];

    public static function record(string $action, ?string $entityType = null, $entityId = null, string $details = ''): void
    {
        try {
            $model = new self();
            if (!$model->db->tableExists($model->table)) {
                return;
            }
            $sess = session();
            $model->insert([
                'user_id'     => $sess->get('id') ? (int) $sess->get('id') : null,
                'username'    => (string) ($sess->get('username') ?? 'system'),
                'action'      => $action,
                'entity_type' => $entityType,
                'entity_id'   => $entityId !== null ? (string) $entityId : null,
                'details'     => $details !== '' ? $details : null,
                'created_at'  => date('Y-m-d H:i:s'),
            ]);
        } catch (\Throwable $e) {
            log_message('warning', 'Audit log failed for {action}: {msg}', [
                'action' => $action,
                'msg'    => $e->getMessage(),
            ]);
        }
    }
}
