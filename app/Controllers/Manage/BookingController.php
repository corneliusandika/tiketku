<?php

namespace App\Controllers\Manage;

use App\Controllers\BaseController;
use App\Models\BookingModel;
use App\Models\EventModel;
use App\Services\BookingService;
use App\Services\PaymentService;
use App\Services\TicketService;

class BookingController extends BaseController
{
    public function index()
    {
        $user   = current_user();
        $status = (string) $this->request->getGet('status');
        $search = trim((string) $this->request->getGet('q'));

        $builder = (new BookingModel())->baseQuery()->orderBy('bookings.created_at', 'DESC');

        if ($user['role_name'] === 'organizer') {
            $builder->whereIn('bookings.event_id', $this->organizerEventIds((int) $user['id']));
        }

        if (in_array($status, ['pending', 'paid', 'expired', 'cancelled', 'refunded'], true)) {
            $builder->where('bookings.status', $status);
        }

        if ($search !== '') {
            $builder->groupStart()
                ->like('bookings.booking_code', $search)
                ->orLike('events.event_name', $search)
                ->orLike('users.name', $search)
                ->groupEnd();
        }

        return $this->render('manage/bookings/index', [
            'title'    => 'Data Pemesanan',
            'bookings' => $builder->get()->getResultArray(),
            'status'   => $status,
            'search'   => $search,
        ]);
    }

    public function show(string $code)
    {
        $booking = (new BookingService())->expireIfOverdue($this->findAccessible($code));
        $booking['items'] = (new BookingModel())->items((int) $booking['id']);

        return $this->render('manage/bookings/show', [
            'title'    => 'Detail Booking',
            'booking'  => $booking,
            'payments' => (new PaymentService())->forBooking((int) $booking['id']),
            'tickets'  => (new TicketService())->forBooking((int) $booking['id']),
        ]);
    }

    public function receipt(string $code)
    {
        return \App\Controllers\BookingController::receiptPdf($this->findAccessible($code));
    }

    /**
     * Refund booking lunas (tiket dibatalkan, stok terjual dikembalikan).
     */
    public function refund(string $code)
    {
        $booking = $this->findAccessible($code);

        try {
            (new BookingService())->refund((int) $booking['id']);
        } catch (\RuntimeException $e) {
            return redirect()->back()->with('error', $e->getMessage());
        }

        return redirect()->to('/admin/bookings/' . $code)->with('success', 'Booking direfund. E-ticket dibatalkan dan stok tiket dikembalikan.');
    }

    protected function findAccessible(string $code): array
    {
        $user    = current_user();
        $booking = (new BookingModel())->findByCode($code);

        if ($booking === null || ($user['role_name'] === 'organizer' && ! $this->ownsEvent((int) $booking['event_id']))) {
            throw \CodeIgniter\Exceptions\PageNotFoundException::forPageNotFound('Booking tidak ditemukan.');
        }

        return $booking;
    }

    protected function organizerEventIds(int $organizerId): array
    {
        $rows = (new EventModel())->select('id')->where('organizer_id', $organizerId)->findAll();
        $ids  = array_map(static fn ($row) => (int) $row['id'], $rows);

        return $ids === [] ? [-1] : $ids;
    }

    protected function ownsEvent(int $eventId): bool
    {
        return (new EventModel())->ownedBy($eventId, (int) current_user()['id']);
    }
}
