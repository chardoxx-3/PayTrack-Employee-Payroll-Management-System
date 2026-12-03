<?php

namespace App\Controllers;

use App\Models\AuditLogModel;
use App\Models\UserModel;
use CodeIgniter\Controller;

class Auth extends Controller
{
    public const MAX_FAILED_ATTEMPTS = 5;
    public const LOCKOUT_SECONDS     = 600; // 10 minutes

    public function login()
    {
        if (session()->get('isLoggedIn')) {
            return redirect()->to('/dashboard');
        }
        return view('auth/login');
    }

    public function authenticate()
    {
        $session  = session();
        $model    = new UserModel();
        $cache    = cache();
        $username = trim((string) $this->request->getPost('username'));
        $password = (string) $this->request->getPost('password');
        $ip       = (string) $this->request->getIPAddress();
        $key      = 'login_fail_' . md5(strtolower($username) . '|' . $ip);

        $attempts = (int) ($cache->get($key) ?? 0);
        if ($attempts >= self::MAX_FAILED_ATTEMPTS) {
            AuditLogModel::record('auth.login_locked', 'user', null, "Locked login attempt for '{$username}' from {$ip}");
            return redirect()->to('/auth/login')->with('error', 'Too many failed sign-in attempts. Please wait 10 minutes before trying again.');
        }

        $user = $model->where('username', $username)->first();

        if ($user && password_verify($password, $user['password'])) {
            $cache->delete($key);
            $session->regenerate(true);
            $session->set([
                'id'                     => $user['id'],
                'username'               => $user['username'],
                'role'                   => $user['role'],
                'isLoggedIn'             => true,
                'last_activity'          => time(),
                'using_default_password' => ($user['username'] === 'admin' && $password === 'admin123'),
            ]);
            AuditLogModel::record('auth.login', 'user', $user['id'], "Signed in from {$ip}");
            return redirect()->to('/dashboard');
        }

        $attempts++;
        $cache->save($key, $attempts, self::LOCKOUT_SECONDS);
        AuditLogModel::record('auth.login_failed', 'user', null, "Failed login #{$attempts} for '{$username}' from {$ip}");

        $remaining = max(0, self::MAX_FAILED_ATTEMPTS - $attempts);
        $msg = $remaining > 0
            ? "Invalid username or password. ({$remaining} attempt(s) remaining)"
            : 'Too many failed sign-in attempts. Account login temporarily locked for 10 minutes.';

        return redirect()->to('/auth/login')->with('error', $msg);
    }

    public function logout()
    {
        $session = session();
        if ($session->get('isLoggedIn')) {
            AuditLogModel::record('auth.logout', 'user', $session->get('id'), 'Signed out');
        }
        $session->remove(['id', 'username', 'role', 'isLoggedIn', 'last_activity', 'using_default_password']);
        $session->destroy();
        return redirect()->to('/auth/login');
    }
}
