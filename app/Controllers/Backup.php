<?php

namespace App\Controllers;

use App\Libraries\DatabaseBackup;
use App\Models\AppSettingModel;
use App\Models\AuditLogModel;

class Backup extends BaseController
{
    public function index()
    {
        if (session()->get('role') !== 'admin') {
            return redirect()->to('/dashboard')->with('error', 'Administrator access is required.');
        }

        $settings = (new AppSettingModel())->getAllSettings();
        $dir = rtrim(WRITEPATH, DIRECTORY_SEPARATOR) . DIRECTORY_SEPARATOR . 'backups';
        $localBackups = [];
        if (is_dir($dir)) {
            $files = glob($dir . DIRECTORY_SEPARATOR . '*.sql') ?: [];
            rsort($files);
            foreach (array_slice($files, 0, 15) as $file) {
                $localBackups[] = [
                    'name'     => basename($file),
                    'size'     => filesize($file),
                    'modified' => date('M d, Y g:i A', filemtime($file)),
                ];
            }
        }

        return view('backup/index', [
            'last_backup_at' => $settings['last_backup_at'] ?? '',
            'local_backups'  => $localBackups,
        ]);
    }

    public function download()
    {
        if (session()->get('role') !== 'admin') {
            return redirect()->to('/dashboard')->with('error', 'Administrator access is required.');
        }

        $backup = new DatabaseBackup();
        $savedPath = $backup->saveBackupFile('paytrack_backup', 10);
        (new AppSettingModel())->setMany(['last_backup_at' => date('Y-m-d H:i:s')]);
        AuditLogModel::record('backup.download', 'backup', basename($savedPath), 'Downloaded full SQL backup');

        return $this->response->download($savedPath, null)->setFileName(basename($savedPath));
    }

    public function downloadLocal(string $filename)
    {
        if (session()->get('role') !== 'admin') {
            return redirect()->to('/dashboard')->with('error', 'Administrator access is required.');
        }

        // Strict basename & .sql extension check to block path traversal
        $safeName = basename($filename);
        if ($safeName !== $filename || !preg_match('/^[A-Za-z0-9._-]+\.sql$/', $safeName)) {
            return redirect()->to('/backup')->with('error', 'Invalid backup file name.');
        }

        $path = rtrim(WRITEPATH, DIRECTORY_SEPARATOR) . DIRECTORY_SEPARATOR . 'backups' . DIRECTORY_SEPARATOR . $safeName;
        if (!is_file($path)) {
            return redirect()->to('/backup')->with('error', 'Backup file not found.');
        }

        AuditLogModel::record('backup.download_local', 'backup', $safeName, 'Downloaded existing local backup copy');
        return $this->response->download($path, null)->setFileName($safeName);
    }

    public function restore()
    {
        if (session()->get('role') !== 'admin') {
            return redirect()->to('/dashboard')->with('error', 'Administrator access is required.');
        }

        if ($this->request->getPost('confirm') !== 'RESTORE') {
            return redirect()->to('/backup')->with('error', 'Please type RESTORE to confirm database restore.');
        }

        $file = $this->request->getFile('backup_file');
        if (!$file || !$file->isValid() || strtolower($file->getClientExtension()) !== 'sql') {
            return redirect()->to('/backup')->with('error', 'Please upload a valid PayTrack .sql backup file.');
        }
        if ($file->getSize() > 50 * 1024 * 1024) {
            return redirect()->to('/backup')->with('error', 'Backup file exceeds the 50 MB safety limit.');
        }

        try {
            $sql = file_get_contents($file->getTempName());
            $result = (new DatabaseBackup())->restoreSql((string) $sql, true);
            AuditLogModel::record('backup.restore', 'backup', $file->getClientName(), 'Restored database (' . $result['statements'] . ' statements)');
            return redirect()->to('/backup')->with(
                'success',
                'Database restored successfully (' . $result['statements'] . ' statements executed). A pre-restore safety copy was saved locally.'
            );
        } catch (\Throwable $e) {
            return redirect()->to('/backup')->with('error', $e->getMessage());
        }
    }
}
