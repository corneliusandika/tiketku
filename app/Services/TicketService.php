<?php

namespace App\Services;

use App\Models\ETicketModel;

class TicketService
{
    protected ETicketModel $tickets;

    public function __construct()
    {
        $this->tickets = new ETicketModel();
    }

    /**
     * Menerbitkan satu e-ticket untuk setiap kuantitas tiket pada booking.
     * Idempotent: tiket yang sudah terbit tidak dibuat ulang, jadi aman dipanggil berkali-kali.
     * Dipanggil di dalam transaksi pembayaran agar status lunas dan tiket selalu konsisten.
     */
    public function issueForBooking(int $bookingId): int
    {
        $db    = db_connect();
        $items = $db->table('booking_items')
            ->where('booking_id', $bookingId)
            ->orderBy('id', 'ASC')
            ->get()->getResultArray();

        $booker = $db->table('users')
            ->select('users.name, users.email')
            ->join('bookings', 'bookings.user_id = users.id')
            ->where('bookings.id', $bookingId)
            ->get()->getRowArray() ?? [];

        $issued = 0;

        foreach ($items as $item) {
            $existing = $db->table('e_tickets')
                ->where('booking_item_id', $item['id'])
                ->countAllResults();

            if ($existing >= (int) $item['quantity']) {
                continue;
            }

            $attendees = $this->attendeesFor($item);

            for ($i = $existing; $i < (int) $item['quantity']; $i++) {
                $attendee = $attendees[$i] ?? [];

                $this->tickets->insert([
                    'booking_item_id' => $item['id'],
                    'ticket_code'     => $this->tickets->generateTicketCode(),
                    'attendee_name'   => $attendee['name'] ?? ($booker['name'] ?? 'Peserta'),
                    'attendee_email'  => $attendee['email'] ?? ($booker['email'] ?? null),
                    // Token acak 48 karakter heksadesimal, bukan nomor urut, sehingga tidak bisa ditebak.
                    'qr_token'        => self::generateToken(),
                    'status'          => 'valid',
                    'issued_at'       => date('Y-m-d H:i:s'),
                ]);

                $issued++;
            }
        }

        return $issued;
    }

    public static function generateToken(): string
    {
        return bin2hex(random_bytes(24));
    }

    /**
     * Data peserta yang diisi saat checkout (satu tiket satu peserta).
     *
     * @return list<array{name?: string, email?: ?string}>
     */
    protected function attendeesFor(array $item): array
    {
        if (empty($item['attendees'])) {
            return [];
        }

        $rows = json_decode((string) $item['attendees'], true);

        return is_array($rows) ? array_values($rows) : [];
    }

    public function forBooking(int $bookingId): array
    {
        return $this->tickets->baseQuery()
            ->where('booking_items.booking_id', $bookingId)
            ->orderBy('e_tickets.id', 'ASC')
            ->get()->getResultArray();
    }

    public function findForUser(string $ticketCode, int $userId): ?array
    {
        $ticket = $this->tickets->findByCode($ticketCode);

        if ($ticket === null || (int) $ticket['user_id'] !== $userId) {
            return null;
        }

        return $ticket;
    }
}
