<?php

namespace App\Models;

use CodeIgniter\Model;

class CheckInModel extends Model
{
    protected $table         = 'check_ins';
    protected $primaryKey    = 'id';
    protected $returnType    = 'array';
    protected $allowedFields = ['e_ticket_id', 'officer_id', 'checkin_time', 'status', 'note'];
    protected $useTimestamps = true;

    public function historyForEvent(int $eventId): array
    {
        return $this->db->table('check_ins')
            ->select('check_ins.*, e_tickets.ticket_code, e_tickets.attendee_name, users.name AS officer_name, events.event_name')
            ->join('e_tickets', 'e_tickets.id = check_ins.e_ticket_id', 'left')
            ->join('booking_items', 'booking_items.id = e_tickets.booking_item_id', 'left')
            ->join('bookings', 'bookings.id = booking_items.booking_id', 'left')
            ->join('events', 'events.id = bookings.event_id', 'left')
            ->join('users', 'users.id = check_ins.officer_id', 'left')
            ->where('bookings.event_id', $eventId)
            ->orderBy('check_ins.checkin_time', 'DESC')
            ->get()->getResultArray();
    }
}
