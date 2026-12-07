<?php

namespace App\Controllers\Manage;

use App\Controllers\BaseController;
use App\Models\ActivityLogModel;
use App\Models\EventCategoryModel;
use App\Models\EventModel;
use App\Models\EventOfficerModel;
use App\Models\TicketCategoryModel;
use App\Models\UserModel;

class EventController extends BaseController
{
    public function index()
    {
        $user     = current_user();
        $events   = new EventModel();
        $search   = trim((string) $this->request->getGet('q'));
        $status   = (string) $this->request->getGet('status');
        $category = (int) $this->request->getGet('category');

        $builder = $user['role_name'] === 'admin' ? $events->baseQuery() : $events->forOrganizer((int) $user['id']);

        if ($search !== '') {
            $builder->like('events.event_name', $search);
        }

        if (in_array($status, ['draft', 'published', 'archived'], true)) {
            $builder->where('events.status', $status);
        }

        if ($category > 0) {
            $builder->where('events.category_id', $category);
        }

        $list = $builder->orderBy('events.event_date', 'DESC')->get()->getResultArray();

        foreach ($list as &$event) {
            $event['tickets_count'] = (new TicketCategoryModel())->forEvent((int) $event['id'])->countAllResults();
        }
        unset($event);

        return $this->render('manage/events/index', [
            'title'      => 'Kelola Acara',
            'events'     => $list,
            'categories' => (new EventCategoryModel())->orderBy('category_name')->findAll(),
            'search'     => $search,
            'status'     => $status,
            'category'   => $category,
        ]);
    }

    public function new()
    {
        return $this->render('manage/events/form', [
            'title'      => 'Tambah Acara',
            'event'      => null,
            'categories' => (new EventCategoryModel())->orderBy('category_name')->findAll(),
            'organizers' => current_user()['role_name'] === 'admin' ? $this->organizerOptions() : [],
        ]);
    }

    public function store()
    {
        if (! $this->validateEvent()) {
            return redirect()->back()->withInput()->with('errors', $this->validator->getErrors());
        }

        $user  = current_user();
        $model = new EventModel();

        $organizerId = (int) $user['id'];

        if ($user['role_name'] === 'admin' && $this->request->getPost('organizer_id')) {
            $organizerId = (int) $this->request->getPost('organizer_id');

            if (! $this->isOrganizer($organizerId)) {
                return redirect()->back()->withInput()->with('error', 'Organizer yang dipilih tidak valid.');
            }
        }

        // Acara baru belum punya kategori tiket, jadi selalu disimpan sebagai draft dulu.
        $requested = (string) ($this->request->getPost('status') ?: 'draft');
        $status    = $requested === 'published' ? 'draft' : $requested;

        $poster = $this->uploadPoster();

        if ($poster === false) {
            return redirect()->back()->withInput()->with('error', 'Poster gagal diunggah. Pastikan format JPG/PNG/WEBP dan maksimal 2 MB.');
        }

        $id = $model->insert([
            'organizer_id' => $organizerId,
            'category_id' => (int) $this->request->getPost('category_id'),
            'event_name'  => $this->request->getPost('event_name'),
            'slug'        => $this->uniqueSlug((string) $this->request->getPost('event_name')),
            'description' => $this->request->getPost('description'),
            'poster'      => $poster,
            'event_date'  => $this->request->getPost('event_date'),
            'start_time'  => $this->request->getPost('start_time'),
            'end_time'    => $this->request->getPost('end_time'),
            'venue'       => $this->request->getPost('venue'),
            'address'     => $this->request->getPost('address'),
            'status'      => $status,
        ], true);

        (new ActivityLogModel())->record('event.create', 'Membuat acara: ' . $this->request->getPost('event_name'));

        $message = 'Acara berhasil dibuat. Tambahkan kategori tiket di bawah.';

        if ($requested === 'published') {
            $message .= ' Acara disimpan sebagai draft dan bisa diterbitkan setelah ada kategori tiket.';
        }

        return redirect()->to('/admin/events/' . $id . '/edit')->with('success', $message);
    }

    public function edit(int $id)
    {
        $event = $this->findOwnedEvent($id);

        return $this->render('manage/events/form', [
            'title'      => 'Edit Acara',
            'event'      => $event,
            'categories' => (new EventCategoryModel())->orderBy('category_name')->findAll(),
            'tickets'    => (new TicketCategoryModel())->forEvent($id)->findAll(),
            'organizers' => current_user()['role_name'] === 'admin' ? $this->organizerOptions() : [],
            'officers'   => (new EventOfficerModel())->officersForEvent($id),
            'allOfficers'=> (new UserModel())->select('users.id, users.name')->join('roles', 'roles.id = users.role_id')->where('roles.role_name', 'officer')->where('users.deleted_at', null)->findAll(),
        ]);
    }

    public function update(int $id)
    {
        $event = $this->findOwnedEvent($id);

        if (! $this->validateEvent($id)) {
            return redirect()->back()->withInput()->with('errors', $this->validator->getErrors());
        }

        $data = [
            'category_id' => (int) $this->request->getPost('category_id'),
            'event_name'  => $this->request->getPost('event_name'),
            'description' => $this->request->getPost('description'),
            'event_date'  => $this->request->getPost('event_date'),
            'start_time'  => $this->request->getPost('start_time'),
            'end_time'    => $this->request->getPost('end_time'),
            'venue'       => $this->request->getPost('venue'),
            'address'     => $this->request->getPost('address'),
            'status'      => $this->request->getPost('status') ?: 'draft',
        ];

        if ($data['status'] === 'published' && (new TicketCategoryModel())->forEvent($id)->countAllResults() === 0) {
            return redirect()->back()->withInput()->with('error', 'Tambahkan minimal satu kategori tiket sebelum menerbitkan acara.');
        }

        if ($data['event_name'] !== $event['event_name']) {
            $data['slug'] = $this->uniqueSlug((string) $data['event_name'], $id);
        }

        if (current_user()['role_name'] === 'admin' && $this->request->getPost('organizer_id')) {
            $organizerId = (int) $this->request->getPost('organizer_id');

            if (! $this->isOrganizer($organizerId)) {
                return redirect()->back()->withInput()->with('error', 'Organizer yang dipilih tidak valid.');
            }

            $data['organizer_id'] = $organizerId;
        }

        $poster = $this->uploadPoster();

        if ($poster === false) {
            return redirect()->back()->withInput()->with('error', 'Poster gagal diunggah. Pastikan format JPG/PNG/WEBP dan maksimal 2 MB.');
        }

        if ($poster !== null) {
            if (! empty($event['poster']) && is_file(FCPATH . 'uploads/posters/' . $event['poster'])) {
                @unlink(FCPATH . 'uploads/posters/' . $event['poster']);
            }

            $data['poster'] = $poster;
        }

        (new EventModel())->update($id, $data);
        (new ActivityLogModel())->record('event.update', 'Mengubah acara #' . $id);

        return redirect()->to('/admin/events/' . $id . '/edit')->with('success', 'Acara berhasil diperbarui.');
    }

    public function changeStatus(int $id)
    {
        $event  = $this->findOwnedEvent($id);
        $status = (string) $this->request->getPost('status');

        if (! in_array($status, ['draft', 'published', 'archived'], true)) {
            return redirect()->back()->with('error', 'Status tidak valid.');
        }

        if ($status === 'published') {
            $tickets = (new TicketCategoryModel())->forEvent($id)->countAllResults();

            if ($tickets === 0) {
                return redirect()->back()->with('error', 'Tambahkan minimal satu kategori tiket sebelum menerbitkan acara.');
            }
        }

        (new EventModel())->update($id, ['status' => $status]);
        (new ActivityLogModel())->record('event.status', 'Status acara #' . $id . ' menjadi ' . $status);

        return redirect()->back()->with('success', 'Status acara berhasil diubah menjadi ' . status_label($status) . '.');
    }

    public function delete(int $id)
    {
        $event = $this->findOwnedEvent($id);

        $active = db_connect()->table('bookings')
            ->where('event_id', $id)
            ->whereIn('status', ['pending', 'paid'])
            ->countAllResults();

        if ($active > 0) {
            return redirect()->back()->with('error', 'Acara masih memiliki pemesanan aktif. Arsipkan acara alih-alih menghapusnya.');
        }

        (new EventModel())->delete($id);
        (new ActivityLogModel())->record('event.delete', 'Mengarsipkan acara: ' . $event['event_name']);

        return redirect()->to('/admin/events')->with('success', 'Acara berhasil dihapus.');
    }

    public function officers(int $id)
    {
        $event = $this->findOwnedEvent($id);

        return $this->render('manage/events/officers', [
            'title'       => 'Petugas Acara',
            'event'       => $event,
            'officers'    => (new EventOfficerModel())->officersForEvent($id),
            'allOfficers' => (new UserModel())->select('users.id, users.name, users.email')
                ->join('roles', 'roles.id = users.role_id')
                ->where('roles.role_name', 'officer')
                ->where('users.deleted_at', null)
                ->findAll(),
        ]);
    }

    public function assignOfficer(int $id)
    {
        $event     = $this->findOwnedEvent($id);
        $officerId = (int) $this->request->getPost('officer_id');

        if ($officerId <= 0) {
            return redirect()->back()->with('error', 'Pilih petugas terlebih dahulu.');
        }

        $officer = (new UserModel())->select('users.id, users.name')
            ->join('roles', 'roles.id = users.role_id')
            ->where('roles.role_name', 'officer')
            ->where('users.id', $officerId)
            ->first();

        if ($officer === null) {
            return redirect()->back()->with('error', 'Pengguna yang dipilih bukan Ticket Officer.');
        }

        $model = new EventOfficerModel();

        if ($model->where('event_id', $id)->where('officer_id', $officerId)->countAllResults() > 0) {
            return redirect()->back()->with('error', 'Petugas sudah ditugaskan pada acara ini.');
        }

        $model->insert([
            'event_id'    => $id,
            'officer_id'  => $officerId,
            'assigned_at' => date('Y-m-d H:i:s'),
        ]);

        (new ActivityLogModel())->record('event.officer', 'Menugaskan ' . $officer['name'] . ' pada acara: ' . $event['event_name']);

        return redirect()->back()->with('success', 'Petugas berhasil ditugaskan.');
    }

    public function removeOfficer(int $id, int $officerId)
    {
        $event = $this->findOwnedEvent($id);

        (new EventOfficerModel())->where('event_id', $id)->where('officer_id', $officerId)->delete();
        (new ActivityLogModel())->record('event.officer', 'Menghapus penugasan petugas #' . $officerId . ' dari acara: ' . $event['event_name']);

        return redirect()->back()->with('success', 'Penugasan petugas dihapus.');
    }

    protected function organizerOptions(): array
    {
        return (new UserModel())->select('users.id, users.name')
            ->join('roles', 'roles.id = users.role_id')
            ->where('roles.role_name', 'organizer')
            ->orderBy('users.name')
            ->findAll();
    }

    protected function isOrganizer(int $userId): bool
    {
        return (new UserModel())->join('roles', 'roles.id = users.role_id')
            ->where('roles.role_name', 'organizer')
            ->where('users.id', $userId)
            ->countAllResults() > 0;
    }

    protected function findOwnedEvent(int $id): array
    {
        $user  = current_user();
        $model = new EventModel();
        $event = $model->findWithRelations($id);

        if ($event === null) {
            throw \CodeIgniter\Exceptions\PageNotFoundException::forPageNotFound('Acara tidak ditemukan.');
        }

        if ($user['role_name'] !== 'admin' && (int) $event['organizer_id'] !== (int) $user['id']) {
            throw \CodeIgniter\Exceptions\PageNotFoundException::forPageNotFound('Acara tidak ditemukan.');
        }

        return $event;
    }

    protected function validateEvent(?int $id = null): bool
    {
        $rules = [
            'event_name' => 'required|min_length[3]|max_length[180]',
            'category_id'=> 'required|is_natural_no_zero',
            'event_date' => 'required|valid_date[Y-m-d]',
            'start_time' => 'required',
            'end_time'   => 'required',
            'venue'      => 'required|max_length[180]',
            'status'     => 'permit_empty|in_list[draft,published,archived]',
        ];

        if (! $this->validate($rules)) {
            return false;
        }

        if ($this->request->getPost('end_time') <= $this->request->getPost('start_time')) {
            $this->validator->setError('end_time', 'Waktu selesai harus lebih lambat dari waktu mulai.');

            return false;
        }

        return true;
    }

    protected function uniqueSlug(string $name, ?int $ignoreId = null): string
    {
        $base = url_title($name, '-', true);
        $slug = $base;
        $i    = 1;
        $db   = db_connect();

        while (true) {
            // Cek juga acara yang sudah dihapus: unique index di database tetap berlaku untuk baris soft-delete.
            $builder = $db->table('events')->where('slug', $slug);

            if ($ignoreId !== null) {
                $builder->where('id !=', $ignoreId);
            }

            if ($builder->countAllResults() === 0) {
                break;
            }

            $slug = $base . '-' . (++$i);
        }

        return $slug;
    }

    /**
     * @return string|false|null Nama file poster, null jika tidak ada upload, false jika gagal.
     */
    protected function uploadPoster()
    {
        $file = $this->request->getFile('poster');

        if ($file === null || ! $file->isValid() || $file->getError() === UPLOAD_ERR_NO_FILE) {
            return null;
        }

        $maxBytes = tiketin_config()->maxPosterSize * 1024;

        if ($file->getSize() > $maxBytes) {
            return false;
        }

        $allowed = ['image/jpeg' => 'jpg', 'image/png' => 'png', 'image/webp' => 'webp'];

        if (! array_key_exists($file->getMimeType(), $allowed)) {
            return false;
        }

        $name = $file->getRandomName();

        if (! $file->move(FCPATH . 'uploads/posters', $name)) {
            return false;
        }

        return $name;
    }
}
