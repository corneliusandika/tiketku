<?php

namespace App\Controllers;

use App\Models\ActivityLogModel;
use App\Models\UserModel;

/**
 * Profil akun untuk semua role: data akun, ubah password, dan riwayat aktivitas.
 */
class ProfileController extends BaseController
{
    public function index()
    {
        $user = current_user();

        return $this->render('profile/index', [
            'title'      => 'Profil Saya',
            'user'       => $user,
            'activities' => (new ActivityLogModel())->forUser((int) $user['id'], 15),
        ]);
    }

    public function update()
    {
        $user  = current_user();
        $model = new UserModel();
        $rules = [
            'name'  => 'required|min_length[3]|max_length[120]',
            'email' => 'required|valid_email|max_length[150]',
            'phone' => 'permit_empty|min_length[8]|max_length[30]',
        ];

        if (! $this->validate($rules)) {
            return redirect()->back()->withInput()->with('errors', $this->validator->getErrors());
        }

        $email = (string) $this->request->getPost('email');

        if ($model->where('email', $email)->where('id !=', $user['id'])->countAllResults() > 0) {
            return redirect()->back()->withInput()->with('error', 'Email sudah digunakan akun lain.');
        }

        $model->update($user['id'], [
            'name'  => $this->request->getPost('name'),
            'email' => $email,
            'phone' => $this->request->getPost('phone'),
        ]);

        (new ActivityLogModel())->record('profile.update', 'Memperbarui data profil');

        return redirect()->to('/profile')->with('success', 'Profil berhasil diperbarui.');
    }

    public function updatePassword()
    {
        $user  = current_user();
        $rules = [
            'current_password' => 'required',
            'password'         => 'required|min_length[8]',
            'confirm'          => 'required|matches[password]',
        ];

        if (! $this->validate($rules)) {
            return redirect()->back()->with('errors', $this->validator->getErrors());
        }

        if (! password_verify((string) $this->request->getPost('current_password'), $user['password'])) {
            return redirect()->back()->with('error', 'Password saat ini tidak cocok.');
        }

        if (! is_strong_password((string) $this->request->getPost('password'))) {
            return redirect()->back()->with('error', 'Password harus memuat huruf besar, huruf kecil, angka, dan simbol.');
        }

        (new UserModel())->update($user['id'], [
            'password' => password_hash((string) $this->request->getPost('password'), PASSWORD_DEFAULT),
        ]);

        (new ActivityLogModel())->record('profile.password', 'Mengubah password');

        return redirect()->to('/profile')->with('success', 'Password berhasil diubah.');
    }
}
