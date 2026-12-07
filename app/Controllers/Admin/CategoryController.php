<?php

namespace App\Controllers\Admin;

use App\Controllers\BaseController;
use App\Models\ActivityLogModel;
use App\Models\EventCategoryModel;

class CategoryController extends BaseController
{
    public function index()
    {
        return $this->render('admin/categories/index', [
            'title'      => 'Kategori Acara',
            'categories' => (new EventCategoryModel())->orderBy('category_name')->findAll(),
        ]);
    }

    public function store()
    {
        $rules = [
            'category_name' => 'required|min_length[3]|max_length[100]|is_unique[event_categories.category_name]',
            'description'   => 'permit_empty',
        ];

        if (! $this->validate($rules)) {
            return redirect()->back()->withInput()->with('errors', $this->validator->getErrors());
        }

        (new EventCategoryModel())->insert([
            'category_name' => $this->request->getPost('category_name'),
            'description'   => $this->request->getPost('description'),
        ]);

        (new ActivityLogModel())->record('category.create', 'Menambah kategori acara: ' . $this->request->getPost('category_name'));

        return redirect()->to('/admin/categories')->with('success', 'Kategori acara berhasil ditambahkan.');
    }

    public function update(int $id)
    {
        $model = new EventCategoryModel();

        if ($model->find($id) === null) {
            throw \CodeIgniter\Exceptions\PageNotFoundException::forPageNotFound('Kategori tidak ditemukan.');
        }

        $rules = [
            'category_name' => 'required|min_length[3]|max_length[100]|is_unique[event_categories.category_name,id,' . $id . ']',
            'description'   => 'permit_empty',
        ];

        if (! $this->validate($rules)) {
            return redirect()->back()->withInput()->with('errors', $this->validator->getErrors());
        }

        $model->update($id, [
            'category_name' => $this->request->getPost('category_name'),
            'description'   => $this->request->getPost('description'),
        ]);

        (new ActivityLogModel())->record('category.update', 'Mengubah kategori acara #' . $id . ' menjadi ' . $this->request->getPost('category_name'));

        return redirect()->to('/admin/categories')->with('success', 'Kategori acara berhasil diperbarui.');
    }

    public function delete(int $id)
    {
        $model = new EventCategoryModel();

        $category = $model->find($id);

        if ($category === null) {
            throw \CodeIgniter\Exceptions\PageNotFoundException::forPageNotFound('Kategori tidak ditemukan.');
        }

        $used = db_connect()->table('events')->where('category_id', $id)->countAllResults();

        if ($used > 0) {
            return redirect()->back()->with('error', 'Kategori masih digunakan oleh ' . $used . ' acara.');
        }

        $model->delete($id);
        (new ActivityLogModel())->record('category.delete', 'Menghapus kategori acara: ' . $category['category_name']);

        return redirect()->to('/admin/categories')->with('success', 'Kategori acara berhasil dihapus.');
    }
}
