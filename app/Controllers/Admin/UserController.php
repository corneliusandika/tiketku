<?php

namespace App\Controllers\Admin;

use App\Controllers\BaseController;
use App\Models\ActivityLogModel;
use App\Models\RoleModel;
use App\Models\UserModel;

class UserController extends BaseController
{
    public function index()
    {
        $search = trim((string) $this->request->getGet('q'));
        $role   = (string) $this->request->getGet('role');

        $builder = (new UserModel())
            ->select('users.*, roles.role_name')
            ->join('roles', 'roles.id = users.role_id')
            ->where('users.deleted_at', null)
            ->orderBy('users.created_at', 'DESC');

        if ($search !== '') {
            $builder->groupStart()
                ->like('users.name', $search)
                ->orLike('users.email', $search)
                ->groupEnd();
        }

        if ($role !== '') {
            $builder->where('roles.role_name', $role);
        }

        return $this->render('admin/users/index', [
            'title' => 'Manajemen Pengguna',
            'users' => $builder->findAll(),
            'roles' => (new RoleModel())->orderBy('role_name')->findAll(),
            'search'=> $search,
            'role'  => $role,
        ]);
    }

    public function new()
    {
        return $this->render('admin/users/form', [
            'title' => 'Tambah Pengguna',
            'user'  => null,
            'roles' => (new RoleModel())->orderBy('role_name')->findAll(),
        ]);
    }

    public function store()
    {
        $rules = [
            'name'     => 'required|min_length[3]|max_length[120]',
            'email'    => 'required|valid_email|is_unique[users.email]',
            'role_id'  => 'required|is_natural_no_zero',
            'password' => 'required|min_length[8]',
        ];

        if (! $this->validate($rules)) {
            return redirect()->back()->withInput()->with('errors', $this->validator->getErrors());
        }

        if (! is_strong_password((string) $this->request->getPost('password'))) {
            return redirect()->back()->withInput()->with('error', 'Password harus memuat huruf besar, huruf kecil, angka, dan simbol.');
        }

        if ((new RoleModel())->find((int) $this->request->getPost('role_id')) === null) {
            return redirect()->back()->withInput()->with('error', 'Role tidak valid.');
        }

        (new UserModel())->insert([
            'role_id'  => (int) $this->request->getPost('role_id'),
            'name'     => $this->request->getPost('name'),
            'email'    => $this->request->getPost('email'),
            'phone'    => $this->request->getPost('phone'),
            'password' => password_hash((string) $this->request->getPost('password'), PASSWORD_DEFAULT),
            'status'   => $this->request->getPost('status') === 'inactive' ? 'inactive' : 'active',
        ]);

        (new ActivityLogModel())->record('user.create', 'Menambah pengguna: ' . $this->request->getPost('email'));

        return redirect()->to('/admin/users')->with('success', 'Pengguna berhasil ditambahkan.');
    }

    public function edit(int $id)
    {
        $user = (new UserModel())->find($id);

        if ($user === null) {
            throw \CodeIgniter\Exceptions\PageNotFoundException::forPageNotFound('Pengguna tidak ditemukan.');
        }

        return $this->render('admin/users/form', [
            'title' => 'Edit Pengguna',
            'user'  => $user,
            'roles' => (new RoleModel())->orderBy('role_name')->findAll(),
        ]);
    }

    public function update(int $id)
    {
        $model = new UserModel();
        $user  = $model->find($id);

        if ($user === null) {
            throw \CodeIgniter\Exceptions\PageNotFoundException::forPageNotFound('Pengguna tidak ditemukan.');
        }

        $rules = [
            'name'    => 'required|min_length[3]|max_length[120]',
            'email'   => 'required|valid_email',
            'role_id' => 'required|is_natural_no_zero',
        ];

        if (! $this->validate($rules)) {
            return redirect()->back()->withInput()->with('errors', $this->validator->getErrors());
        }

        $email = (string) $this->request->getPost('email');

        if ($model->where('email', $email)->where('id !=', $id)->countAllResults() > 0) {
            return redirect()->back()->withInput()->with('error', 'Email sudah digunakan pengguna lain.');
        }

        $data = [
            'name'    => $this->request->getPost('name'),
            'email'   => $email,
            'phone'   => $this->request->getPost('phone'),
            'role_id' => (int) $this->request->getPost('role_id'),
            'status'  => $this->request->getPost('status') === 'inactive' ? 'inactive' : 'active',
        ];

        if ($id === (int) current_user()['id']) {
            // Admin tidak boleh mengunci dirinya sendiri dari halaman ini.
            $data['role_id'] = (int) $user['role_id'];
            $data['status']  = 'active';
        }

        if ((new RoleModel())->find($data['role_id']) === null) {
            return redirect()->back()->withInput()->with('error', 'Role tidak valid.');
        }

        $password = (string) $this->request->getPost('password');

        if ($password !== '') {
            if (strlen($password) < 8 || ! is_strong_password($password)) {
                return redirect()->back()->withInput()->with('error', 'Password baru minimal 8 karakter dengan huruf besar, kecil, angka, dan simbol.');
            }

            $data['password'] = password_hash($password, PASSWORD_DEFAULT);
        }

        $model->update($id, $data);
        (new ActivityLogModel())->record('user.update', 'Mengubah pengguna: ' . $email);

        return redirect()->to('/admin/users')->with('success', 'Pengguna berhasil diperbarui.');
    }

    public function toggle(int $id)
    {
        $model = new UserModel();
        $user  = $model->find($id);

        if ($user === null) {
            throw \CodeIgniter\Exceptions\PageNotFoundException::forPageNotFound('Pengguna tidak ditemukan.');
        }

        if ((int) $user['id'] === (int) current_user()['id']) {
            return redirect()->back()->with('error', 'Anda tidak dapat menonaktifkan akun sendiri.');
        }

        $status = $user['status'] === 'active' ? 'inactive' : 'active';
        $model->update($id, ['status' => $status]);
        (new ActivityLogModel())->record('user.toggle', 'Status pengguna ' . $user['email'] . ' menjadi ' . $status);

        return redirect()->back()->with('success', 'Status pengguna berhasil diubah menjadi ' . status_label($status) . '.');
    }

    public function delete(int $id)
    {
        if ($id === (int) current_user()['id']) {
            return redirect()->back()->with('error', 'Anda tidak dapat menghapus akun sendiri.');
        }

        $model = new UserModel();
        $user  = $model->find($id);

        if ($user === null) {
            throw \CodeIgniter\Exceptions\PageNotFoundException::forPageNotFound('Pengguna tidak ditemukan.');
        }

        $model->delete($id);
        (new ActivityLogModel())->record('user.delete', 'Menghapus pengguna: ' . $user['email']);

        return redirect()->back()->with('success', 'Pengguna berhasil dihapus.');
    }
}
