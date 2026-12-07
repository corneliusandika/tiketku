<?php

namespace App\Models;

use CodeIgniter\Model;

class ETicketModel extends Model
{
    protected $table         = 'e_tickets';
    protected $primaryKey    = 'id';
    protected $returnType    = 'array';
    protected $allowedFields = [
        'booking_item_id', 'ticket_code', 'attendee_name', 'attendee_email',
        'qr_token', 'status', 'issued_at',
    ];
    protected $useTimestamps = true;

    public function baseQuery()
    {
        return $this->db->table('e_tickets')
            ->select('e_tickets.*, booking_items.booking_id, booking_items.quantity, booking_items.ticket_category_id,
                bookings.booking_code, bookings.user_id, bookings.status AS booking_status,
                events.id AS event_id, events.event_name, events.event_date, events.start_time, events.end_time, events.venue, events.address, events.slug,
                ticket_categories.ticket_name')
            ->join('booking_items', 'booking_items.id = e_tickets.booking_item_id', 'left')
            ->join('bookings', 'bookings.id = booking_items.booking_id', 'left')
            ->join('events', 'events.id = bookings.event_id', 'left')
            ->join('ticket_categories', 'ticket_categories.id = booking_items.ticket_category_id', 'left');
    }

    public function findByCode(string $code): ?array
    {
        return $this->baseQuery()->where('e_tickets.ticket_code', $code)->get()->getRowArray();
    }

    public function findByToken(string $token): ?array
    {
        return $this->baseQuery()->where('e_tickets.qr_token', $token)->get()->getRowArray();
    }

    public function forUser(int $userId): array
    {
        return $this->baseQuery()
            ->where('bookings.user_id', $userId)
            ->where('bookings.status', 'paid')
            ->orderBy('events.event_date', 'DESC')
            ->get()->getResultArray();
    }

    public function generateTicketCode(): string
    {
        do {
            $code = 'ETK-' . strtoupper(bin2hex(random_bytes(5)));
        } while ($this->where('ticket_code', $code)->countAllResults() > 0);

        return $code;
    }
}
