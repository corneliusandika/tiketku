<?php

namespace App\Controllers\Manage;

use App\Controllers\BaseController;
use App\Models\ETicketModel;
use App\Models\EventModel;

/**
 * Daftar e-ticket yang sudah terbit beserta status validasinya.
 */
class ETicketController extends BaseController
{
    public function index()
    {
        $user    = current_user();
        $search  = trim((string) $this->request->getGet('q'));
        $status  = (string) $this->request->getGet('status');
        $eventId = (int) $this->request->getGet('event_id');

        $events = (new EventModel())->select('id, event_name, event_date')->orderBy('event_date', 'DESC');

        if ($user['role_name'] === 'organizer') {
            $events->where('organizer_id', $user['id']);
        }

        $eventOptions = $events->findAll();
        $allowedIds   = array_map(static fn ($row) => (int) $row['id'], $eventOptions);

        $builder = (new ETicketModel())->baseQuery()
            ->select('users.name AS customer_name, (SELECT MAX(c.checkin_time) FROM check_ins c WHERE c.e_ticket_id = e_tickets.id AND c.status = "success") AS checkin_time', false)
            ->join('users', 'users.id = bookings.user_id', 'left')
            ->orderBy('e_tickets.issued_at', 'DESC');

        if ($user['role_name'] === 'organizer') {
            $builder->whereIn('bookings.event_id', $allowedIds === [] ? [-1] : $allowedIds);
        }

        if ($eventId > 0) {
            $builder->where('bookings.event_id', $eventId);
        }

        if (in_array($status, ['valid', 'used', 'cancelled'], true)) {
            $builder->where('e_tickets.status', $status);
        }

        if ($search !== '') {
            $builder->groupStart()
                ->like('e_tickets.ticket_code', $search)
                ->orLike('e_tickets.attendee_name', $search)
                ->orLike('e_tickets.attendee_email', $search)
                ->orLike('bookings.booking_code', $search)
                ->groupEnd();
        }

        $tickets = $builder->get()->getResultArray();

        $counts = ['valid' => 0, 'used' => 0, 'cancelled' => 0];

        foreach ($tickets as $ticket) {
            $counts[$ticket['status']] = ($counts[$ticket['status']] ?? 0) + 1;
        }

        return $this->render('manage/etickets/index', [
            'title'   => 'Data E-Ticket',
            'tickets' => $tickets,
            'counts'  => $counts,
            'events'  => $eventOptions,
            'search'  => $search,
            'status'  => $status,
            'eventId' => $eventId,
        ]);
    }
}
