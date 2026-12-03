<?php

namespace App\Controllers;

use App\Models\AuditLogModel;
use App\Models\UserModel;

class User extends BaseController
{
    public const MIN_PASSWORD_LENGTH = 8;

    public function index()
    {
        if (session()->get('role') !== 'admin') {
            return redirect()->to('/dashboard')->with('error', 'Administrator access is required.');
        }

        $model = new UserModel();
        return view('user/index', [
            'users'          => $model->orderBy('role', 'ASC')->orderBy('username', 'ASC')->findAll(),
            'current_userId' => (int) session()->get('id'),
        ]);
    }

    public function register()
    {
        if (session()->get('role') !== 'admin') {
            return redirect()->to('/dashboard')->with('error', 'Administrator access is required.');
        }

        $model       = new UserModel();
        $username    = trim((string) $this->request->getPost('username'));
        $rawPassword = (string) $this->request->getPost('password');
        $role        = trim((string) $this->request->getPost('role'));
        $name        = trim((string) $this->request->getPost('name'));

        if (!in_array($role, ['admin', 'staff'], true)) {
            return redirect()->back()->with('error', 'Invalid user role.');
        }

        if (strlen($rawPassword) < self::MIN_PASSWORD_LENGTH) {
            return redirect()->back()->with('error', 'Password must be at least ' . self::MIN_PASSWORD_LENGTH . ' characters long.');
        }

        $data = [
            'username' => $username,
            'password' => password_hash($rawPassword, PASSWORD_DEFAULT),
            'role'     => $role,
            'name'     => $name,
        ];

        if ($model->where('username', $data['username'])->first()) {
            return redirect()->back()->with('error', 'Username already exists.');
        }

        if (!$model->save($data)) {
            return redirect()->back()->with('errors', $model->errors());
        }

        AuditLogModel::record('user.register', 'user', $model->getInsertID(), "Created {$role} account '@{$username}'");
        return redirect()->to('/user')->with('success', "New {$role} user '@{$username}' registered.");
    }

    public function resetPassword($id)
    {
        if (session()->get('role') !== 'admin') {
            return redirect()->to('/dashboard')->with('error', 'Administrator access is required.');
        }

        $model       = new UserModel();
        $target      = $model->find((int) $id);
        $newPassword = (string) $this->request->getPost('new_password');

        if (!$target) {
            return redirect()->to('/user')->with('error', 'User not found.');
        }
        if (strlen($newPassword) < self::MIN_PASSWORD_LENGTH) {
            return redirect()->to('/user')->with('error', 'New password must be at least ' . self::MIN_PASSWORD_LENGTH . ' characters long.');
        }

        $model->skipValidation(true)->update((int) $id, [
            'password' => password_hash($newPassword, PASSWORD_DEFAULT),
        ]);
        if ((int) $id === (int) session()->get('id')) {
            session()->set('using_default_password', false);
        }

        AuditLogModel::record('user.reset_password', 'user', $id, "Reset password for '@{$target['username']}'");
        return redirect()->to('/user')->with('success', "Password reset for @{$target['username']}.");
    }

    public function delete($id)
    {
        if (session()->get('role') !== 'admin') {
            return redirect()->to('/dashboard')->with('error', 'Administrator access is required.');
        }

        $targetId = (int) $id;
        if ($targetId === (int) session()->get('id')) {
            return redirect()->to('/user')->with('error', 'You cannot delete your own currently signed-in account.');
        }

        $model  = new UserModel();
        $target = $model->find($targetId);
        if (!$target) {
            return redirect()->to('/user')->with('error', 'User not found.');
        }

        if (($target['role'] ?? '') === 'admin') {
            $adminCount = $model->where('role', 'admin')->countAllResults();
            if ($adminCount <= 1) {
                return redirect()->to('/user')->with('error', 'Cannot delete the last remaining administrator account.');
            }
        }

        $model->delete($targetId);
        AuditLogModel::record('user.delete', 'user', $targetId, "Removed {$target['role']} account '@{$target['username']}'");
        return redirect()->to('/user')->with('success', "User '@{$target['username']}' removed.");
    }

    public function settings()
    {
        return view('user/settings');
    }

    public function updatePassword()
    {
        $userId = session()->get('id');
        if (!$userId) {
            return redirect()->to('/auth/login');
        }

        $model           = new UserModel();
        $user            = $model->find($userId);
        $oldPassword     = (string) $this->request->getPost('old_password');
        $newPassword     = (string) $this->request->getPost('new_password');
        $confirmPassword = (string) $this->request->getPost('confirm_password');

        if (!$user || !password_verify($oldPassword, $user['password'])) {
            return redirect()->back()->with('error', 'Current password is incorrect.');
        }

        if (strlen($newPassword) < self::MIN_PASSWORD_LENGTH) {
            return redirect()->back()->with('error', 'New password must be at least ' . self::MIN_PASSWORD_LENGTH . ' characters long.');
        }

        if ($newPassword !== $confirmPassword) {
            return redirect()->back()->with('error', 'New password and confirmation do not match.');
        }

        $model->skipValidation(true)->update($userId, [
            'password' => password_hash($newPassword, PASSWORD_DEFAULT),
        ]);
        session()->set('using_default_password', false);
        AuditLogModel::record('user.password_change', 'user', $userId, 'Updated own account password');

        return redirect()->back()->with('success', 'Password updated successfully.');
    }
}
