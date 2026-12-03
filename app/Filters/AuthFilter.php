<?php

namespace App\Filters;

use App\Models\AuditLogModel;
use CodeIgniter\Filters\FilterInterface;
use CodeIgniter\HTTP\RequestInterface;
use CodeIgniter\HTTP\ResponseInterface;

class AuthFilter implements FilterInterface
{
    public const IDLE_TIMEOUT_SECONDS = 1200; // 20 minutes

    public function before(RequestInterface $request, $arguments = null)
    {
        $session = session();
        if (!$session->get('isLoggedIn')) {
            return redirect()->to('/auth/login')->with('error', 'Please login to access the system.');
        }

        $now          = time();
        $lastActivity = (int) ($session->get('last_activity') ?? 0);
        if ($lastActivity > 0 && ($now - $lastActivity) > self::IDLE_TIMEOUT_SECONDS) {
            AuditLogModel::record('auth.timeout', 'user', $session->get('id'), 'Session expired after inactivity');
            $session->remove(['id', 'username', 'role', 'isLoggedIn', 'last_activity', 'using_default_password']);
            $session->destroy();
            return redirect()->to('/auth/login')->with('error', 'Session timed out after 20 minutes of inactivity. Please sign in again.');
        }

        $session->set('last_activity', $now);
    }

    public function after(RequestInterface $request, ResponseInterface $response, $arguments = null)
    {
        // Prevent browser back-button caching of confidential payroll pages after logout
        $response->setHeader('Cache-Control', 'no-store, no-cache, must-revalidate, max-age=0');
        $response->setHeader('Pragma', 'no-cache');
        $response->setHeader('Expires', '0');

        return $response;
    }
}
