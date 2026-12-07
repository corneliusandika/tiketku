<?php

namespace App\Controllers;

use App\Models\ActivityLogModel;
use App\Models\RoleModel;
use App\Models\UserModel;
use App\Services\NotificationService;

class AuthController extends BaseController
{
    public function login()
    {
        $next = self::safeNext((string) $this->request->getGet('next'));

        return $this->render('auth/login', ['title' => 'Masuk', 'next' => $next]);
    }

    public function processLogin()
    {
        $rules = [
            'email'    => 'required|valid_email',
            'password' => 'required|min_length[8]',
        ];

        if (! $this->validate($rules)) {
            return redirect()->back()->withInput()->with('errors', $this->validator->getErrors());
        }

        $model = new UserModel();
        $user  = $model->select('users.*, roles.role_name')
            ->join('roles', 'roles.id = users.role_id')
            ->where('users.email', $this->request->getPost('email'))
            ->where('users.deleted_at', null)
            ->first();

        if ($user === null || ! password_verify((string) $this->request->getPost('password'), $user['password'])) {
            return redirect()->back()->withInput()->with('error', 'Email atau password salah.');
        }

        if ($user['status'] !== 'active') {
            return redirect()->back()->withInput()->with('error', 'Akun Anda sedang dinonaktifkan. Hubungi administrator.');
        }

        session()->regenerate();
        session()->set([
            'user_id' => $user['id'],
            'role'    => $user['role_name'],
        ]);

        (new ActivityLogModel())->record('auth.login', 'Pengguna login', (int) $user['id']);

        $next = self::safeNext((string) ($this->request->getPost('next') ?: session('intended_url')));
        session()->remove('intended_url');

        return redirect()->to($next !== '' ? base_url($next) : '/dashboard')->with('success', 'Selamat datang, ' . $user['name'] . '.');
    }

    /**
     * Hanya path relatif di aplikasi ini yang boleh dipakai sebagai tujuan setelah login
     * (mencegah open redirect ke situs lain).
     */
    public static function safeNext(string $next): string
    {
        $next = trim($next);

        // "//host" dianggap URL eksternal oleh browser. Backslash dan karakter lain ditolak regex di bawah.
        if (str_starts_with($next, '//')) {
            return '';
        }

        $next = ltrim($next, '/');

        if ($next === '' || ! preg_match('#^[A-Za-z0-9][A-Za-z0-9/_\-.]*$#', $next) || str_contains($next, '..') || str_contains($next, '//')) {
            return '';
        }

        return $next;
    }

    public function register()
    {
        return $this->render('auth/register', ['title' => 'Daftar']);
    }

    public function processRegister()
    {
        $rules = [
            'name'     => 'required|min_length[3]|max_length[120]',
            'email'    => 'required|valid_email|is_unique[users.email]',
            'phone'    => 'permit_empty|min_length[8]|max_length[30]',
            'password' => 'required|min_length[8]',
            'confirm'  => 'required|matches[password]',
        ];

        if (! $this->validate($rules)) {
            return redirect()->back()->withInput()->with('errors', $this->validator->getErrors());
        }

        if (! is_strong_password((string) $this->request->getPost('password'))) {
            return redirect()->back()->withInput()->with('error', 'Password harus memuat huruf besar, huruf kecil, angka, dan simbol.');
        }

        $role  = (new RoleModel())->where('role_name', 'customer')->first();
        $model = new UserModel();

        $userId = $model->insert([
            'role_id'  => $role['id'],
            'name'     => $this->request->getPost('name'),
            'email'    => $this->request->getPost('email'),
            'phone'    => $this->request->getPost('phone'),
            'password' => password_hash((string) $this->request->getPost('password'), PASSWORD_DEFAULT),
            'status'   => 'active',
        ], true);

        (new ActivityLogModel())->record('auth.register', 'Registrasi akun baru', (int) $userId);

        return redirect()->to('/login')->with('success', 'Akun berhasil dibuat. Silakan masuk.');
    }

    public function logout()
    {
        (new ActivityLogModel())->record('auth.logout', 'Pengguna logout');

        // Data login dihapus dan ID sesi diganti (bukan destroy) supaya pesan flash tetap sampai ke halaman login.
        $session = session();
        $session->remove(['user_id', 'role', 'intended_url']);
        $session->regenerate(true);

        return redirect()->to('/login')->with('success', 'Anda telah keluar.');
    }

    public function forgotPassword()
    {
        return $this->render('auth/forgot_password', ['title' => 'Lupa Password']);
    }

    public function processForgotPassword()
    {
        $rules = ['email' => 'required|valid_email'];

        if (! $this->validate($rules)) {
            return redirect()->back()->withInput()->with('errors', $this->validator->getErrors());
        }

        $email   = (string) $this->request->getPost('email');
        $model   = new UserModel();
        $user    = $model->where('email', $email)->where('status', 'active')->first();
        $message = 'Jika email tersebut terdaftar, tautan reset password sudah dikirim. Tautan berlaku 30 menit.';

        if ($user === null) {
            // Pesan sama untuk email terdaftar maupun tidak, supaya daftar akun tidak bisa ditebak.
            return redirect()->to('/forgot-password')->with('success', $message);
        }

        $token = bin2hex(random_bytes(24));

        $model->update($user['id'], [
            'reset_token'   => hash('sha256', $token),
            'reset_expires' => date('Y-m-d H:i:s', strtotime('+30 minutes')),
        ]);

        $resetLink = base_url('reset-password/' . $token);
        $sent      = (new NotificationService())->sendPasswordReset($user['email'], $user['name'], $resetLink);
        $redirect  = redirect()->to('/forgot-password')->with('success', $message);

        if (! $sent && ENVIRONMENT !== 'production') {
            // SMTP belum diatur di lingkungan pengembangan: tampilkan tautan agar alur tetap bisa diuji.
            $redirect->with('devResetLink', $resetLink);
        }

        return $redirect;
    }

    public function resetPassword(string $token)
    {
        $user = (new UserModel())->where('reset_token', hash('sha256', $token))->first();

        if ($user === null || empty($user['reset_expires']) || strtotime($user['reset_expires']) < time()) {
            return redirect()->to('/forgot-password')->with('error', 'Tautan reset password tidak valid atau sudah kedaluwarsa.');
        }

        return $this->render('auth/reset_password', ['title' => 'Reset Password', 'token' => $token]);
    }

    public function processResetPassword()
    {
        $rules = [
            'token'    => 'required',
            'password' => 'required|min_length[8]',
            'confirm'  => 'required|matches[password]',
        ];

        if (! $this->validate($rules)) {
            return redirect()->back()->with('errors', $this->validator->getErrors());
        }

        if (! is_strong_password((string) $this->request->getPost('password'))) {
            return redirect()->back()->with('error', 'Password harus memuat huruf besar, huruf kecil, angka, dan simbol.');
        }

        $model = new UserModel();
        $user  = $model->where('reset_token', hash('sha256', (string) $this->request->getPost('token')))->first();

        if ($user === null || empty($user['reset_expires']) || strtotime($user['reset_expires']) < time()) {
            return redirect()->to('/forgot-password')->with('error', 'Tautan reset password tidak valid atau sudah kedaluwarsa.');
        }

        $model->update($user['id'], [
            'password'      => password_hash((string) $this->request->getPost('password'), PASSWORD_DEFAULT),
            'reset_token'   => null,
            'reset_expires' => null,
        ]);

        (new ActivityLogModel())->record('auth.reset', 'Password direset lewat tautan email', (int) $user['id']);

        return redirect()->to('/login')->with('success', 'Password berhasil diperbarui. Silakan masuk.');
    }
}
