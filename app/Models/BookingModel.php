<?php

namespace App\Models;

use CodeIgniter\Model;

class BookingModel extends Model
{
    protected $table         = 'bookings';
    protected $primaryKey    = 'id';
    protected $returnType    = 'array';
    protected $allowedFields = [
        'booking_code', 'user_id', 'event_id', 'booking_date', 'subtotal',
        'admin_fee', 'discount', 'total_amount', 'status', 'expired_at', 'paid_at',
    ];
    protected $useTimestamps = true;

    public function baseQuery()
    {
        return $this->db->table('bookings')
            ->select('bookings.*, events.event_name, events.slug AS event_slug, events.event_date, events.start_time, events.venue, users.name AS customer_name, users.email AS customer_email')
            ->join('events', 'events.id = bookings.event_id', 'left')
            ->join('users', 'users.id = bookings.user_id', 'left');
    }

    public function findByCode(string $code): ?array
    {
        return $this->baseQuery()->where('bookings.booking_code', $code)->get()->getRowArray();
    }

    public function items(int $bookingId): array
    {
        return $this->db->table('booking_items')
            ->select('booking_items.*, ticket_categories.ticket_name')
            ->join('ticket_categories', 'ticket_categories.id = booking_items.ticket_category_id', 'left')
            ->where('booking_items.booking_id', $bookingId)
            ->get()->getResultArray();
    }

    public function generateCode(): string
    {
        do {
            $code = 'TKT-' . date('ymd') . '-' . strtoupper(bin2hex(random_bytes(3)));
        } while ($this->where('booking_code', $code)->countAllResults() > 0);

        return $code;
    }
}
