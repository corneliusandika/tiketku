<?php

namespace App\Controllers\Manage;

use App\Controllers\BaseController;
use App\Models\ActivityLogModel;
use App\Models\EventModel;
use App\Models\TicketCategoryModel;

class TicketCategoryController extends BaseController
{
    public function index(int $eventId)
    {
        $event = $this->findOwnedEvent($eventId);

        return $this->render('manage/tickets/index', [
            'title'   => 'Kategori Tiket',
            'event'   => $event,
            'tickets' => (new TicketCategoryModel())->forEvent($eventId)->findAll(),
        ]);
    }

    public function store(int $eventId)
    {
        $event = $this->findOwnedEvent($eventId);

        if (! $this->validate($this->rules())) {
            return redirect()->back()->withInput()->with('errors', $this->validator->getErrors());
        }

        if (($error = $this->periodError()) !== null) {
            return redirect()->back()->withInput()->with('error', $error);
        }

        $ticketId = (new TicketCategoryModel())->insert([
            'event_id'      => $eventId,
            'ticket_name'   => $this->request->getPost('ticket_name'),
            'price'         => round((float) $this->request->getPost('price'), 2),
            'quota'         => (int) $this->request->getPost('quota'),
            'max_per_order' => (int) ($this->request->getPost('max_per_order') ?: 5),
            'sale_start'    => $this->request->getPost('sale_start') ?: null,
            'sale_end'      => $this->request->getPost('sale_end') ?: null,
            'status'        => $this->request->getPost('status') === 'inactive' ? 'inactive' : 'active',
        ], true);

        (new ActivityLogModel())->record('ticket.create', 'Menambah kategori tiket ' . $this->request->getPost('ticket_name') . ' pada acara: ' . $event['event_name']);

        return redirect()->to('/admin/events/' . $eventId . '/tickets')->with('success', 'Kategori tiket berhasil ditambahkan.');
    }

    public function update(int $id)
    {
        $ticket = $this->findOwnedTicket($id);

        if (! $this->validate($this->rules())) {
            return redirect()->back()->withInput()->with('errors', $this->validator->getErrors());
        }

        if (($error = $this->periodError()) !== null) {
            return redirect()->back()->withInput()->with('error', $error);
        }

        $quota = (int) $this->request->getPost('quota');

        if ($quota < (int) $ticket['sold_qty'] + (int) $ticket['reserved_qty']) {
            return redirect()->back()->with('error', 'Kuota tidak boleh lebih kecil dari tiket terjual + reservasi (' . ($ticket['sold_qty'] + $ticket['reserved_qty']) . ').');
        }

        (new TicketCategoryModel())->update($id, [
            'ticket_name'   => $this->request->getPost('ticket_name'),
            'price'         => round((float) $this->request->getPost('price'), 2),
            'quota'         => $quota,
            'max_per_order' => (int) ($this->request->getPost('max_per_order') ?: 5),
            'sale_start'    => $this->request->getPost('sale_start') ?: null,
            'sale_end'      => $this->request->getPost('sale_end') ?: null,
            'status'        => $this->request->getPost('status') === 'inactive' ? 'inactive' : 'active',
        ]);

        (new ActivityLogModel())->record('ticket.update', 'Mengubah kategori tiket #' . $id . ' (' . $this->request->getPost('ticket_name') . ')');

        return redirect()->to('/admin/events/' . $ticket['event_id'] . '/tickets')->with('success', 'Kategori tiket berhasil diperbarui.');
    }

    public function delete(int $id)
    {
        $ticket = $this->findOwnedTicket($id);

        if ((int) $ticket['sold_qty'] > 0 || (int) $ticket['reserved_qty'] > 0) {
            return redirect()->back()->with('error', 'Kategori tiket yang sudah terjual atau sedang direservasi tidak dapat dihapus. Nonaktifkan saja.');
        }

        (new TicketCategoryModel())->delete($id);
        (new ActivityLogModel())->record('ticket.delete', 'Menghapus kategori tiket ' . $ticket['ticket_name'] . ' (acara #' . $ticket['event_id'] . ')');

        return redirect()->to('/admin/events/' . $ticket['event_id'] . '/tickets')->with('success', 'Kategori tiket berhasil dihapus.');
    }

    protected function rules(): array
    {
        return [
            'ticket_name'   => 'required|min_length[2]|max_length[120]',
            'price'         => 'required|numeric|greater_than_equal_to[0]',
            'quota'         => 'required|is_natural_no_zero',
            'max_per_order' => 'permit_empty|is_natural_no_zero',
            'sale_start'    => 'permit_empty|valid_date[Y-m-d\TH:i]',
            'sale_end'      => 'permit_empty|valid_date[Y-m-d\TH:i]',
            'status'        => 'permit_empty|in_list[active,inactive]',
        ];
    }

    protected function periodError(): ?string
    {
        $start = (string) $this->request->getPost('sale_start');
        $end   = (string) $this->request->getPost('sale_end');

        if ($start !== '' && $end !== '' && strtotime($end) <= strtotime($start)) {
            return 'Akhir periode penjualan harus setelah awal periode.';
        }

        $max = (int) ($this->request->getPost('max_per_order') ?: 5);

        if ($max > (int) $this->request->getPost('quota')) {
            return 'Maksimal tiket per pesanan tidak boleh melebihi kuota.';
        }

        return null;
    }

    protected function findOwnedEvent(int $eventId): array
    {
        $user  = current_user();
        $event = (new EventModel())->findWithRelations($eventId);

        if ($event === null) {
            throw \CodeIgniter\Exceptions\PageNotFoundException::forPageNotFound('Acara tidak ditemukan.');
        }

        if ($user['role_name'] !== 'admin' && (int) $event['organizer_id'] !== (int) $user['id']) {
            throw \CodeIgniter\Exceptions\PageNotFoundException::forPageNotFound('Acara tidak ditemukan.');
        }

        return $event;
    }

    protected function findOwnedTicket(int $id): array
    {
        $ticket = (new TicketCategoryModel())->where('deleted_at', null)->find($id);

        if ($ticket === null) {
            throw \CodeIgniter\Exceptions\PageNotFoundException::forPageNotFound('Kategori tiket tidak ditemukan.');
        }

        $this->findOwnedEvent((int) $ticket['event_id']);

        return $ticket;
    }
}
