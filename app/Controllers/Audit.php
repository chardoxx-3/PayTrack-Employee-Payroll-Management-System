<?php

namespace App\Controllers;

use App\Models\AuditLogModel;

class Audit extends BaseController
{
    public function index()
    {
        if (session()->get('role') !== 'admin') {
            return redirect()->to('/dashboard')->with('error', 'Administrator access is required.');
        }

        $action = trim((string) $this->request->getVar('action'));
        $search = trim((string) $this->request->getVar('search'));

        $model = new AuditLogModel();
        if ($action !== '') {
            $model->where('action', $action);
        }
        if ($search !== '') {
            $model->groupStart()
                  ->like('username', $search)
                  ->orLike('details', $search)
                  ->orLike('entity_id', $search)
                  ->groupEnd();
        }

        $logs = $model->orderBy('id', 'DESC')->findAll(200);

        $actionRows = (new AuditLogModel())->select('action')->distinct()->orderBy('action', 'ASC')->findAll();
        $actions    = array_column($actionRows, 'action');

        return view('audit/index', [
            'logs'    => $logs,
            'actions' => $actions,
            'action'  => $action,
            'search'  => $search,
        ]);
    }
}
