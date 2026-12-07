<?php

namespace App\Models;

use CodeIgniter\Model;

class PaymentModel extends Model
{
    protected $table         = 'payments';
    protected $primaryKey    = 'id';
    protected $returnType    = 'array';
    protected $allowedFields = [
        'booking_id', 'payment_reference', 'payment_method', 'amount',
        'payment_status', 'paid_at',
    ];
    protected $useTimestamps = true;

    public function baseQuery()
    {
        return $this->db->table('payments')
            ->select('payments.*, bookings.booking_code, bookings.total_amount, bookings.status AS booking_status, users.name AS customer_name, events.event_name')
            ->join('bookings', 'bookings.id = payments.booking_id', 'left')
            ->join('users', 'users.id = bookings.user_id', 'left')
            ->join('events', 'events.id = bookings.event_id', 'left');
    }

    public function findByReference(string $reference): ?array
    {
        return $this->where('payment_reference', $reference)->first();
    }

    public function generateReference(): string
    {
        do {
            $reference = 'PAY-' . date('ymd') . '-' . strtoupper(bin2hex(random_bytes(4)));
        } while ($this->where('payment_reference', $reference)->countAllResults() > 0);

        return $reference;
    }
}
