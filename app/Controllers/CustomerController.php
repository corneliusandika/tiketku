<?php

namespace App\Controllers;

use App\Models\BookingModel;
use App\Models\ETicketModel;

class CustomerController extends BaseController
{
    public function index()
    {
        $user    = current_user();
        $booking = new BookingModel();
        $tickets = new ETicketModel();

        $myBookings = $booking->baseQuery()
            ->where('bookings.user_id', $user['id'])
            ->orderBy('bookings.created_at', 'DESC')
            ->limit(5)
            ->get()->getResultArray();

        $myTickets = $tickets->forUser((int) $user['id']);

        $spent = array_sum(array_map(
            static fn ($row) => $row['status'] === 'paid' ? (float) $row['total_amount'] : 0,
            $booking->where('user_id', $user['id'])->findAll()
        ));

        return $this->render('customer/dashboard', [
            'title'      => 'Dashboard Saya',
            'bookings'   => $myBookings,
            'tickets'    => array_slice($myTickets, 0, 4),
            'totalSpent' => $spent,
            'totalPaid'  => count(array_filter($myTickets, static fn ($t) => $t['status'] === 'valid')),
            'totalTicket'=> count($myTickets),
        ]);
    }
}
