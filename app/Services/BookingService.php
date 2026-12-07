<?php

namespace App\Services;

use App\Models\ActivityLogModel;
use App\Models\BookingItemModel;
use App\Models\BookingModel;
use App\Models\EventModel;
use App\Models\TicketCategoryModel;

class BookingService
{
    protected BookingModel $bookings;
    protected BookingItemModel $items;
    protected TicketCategoryModel $ticketCategories;

    public function __construct()
    {
        $this->bookings         = new BookingModel();
        $this->items            = new BookingItemModel();
        $this->ticketCategories = new TicketCategoryModel();
    }

    /**
     * Total = (harga x jumlah) + biaya admin - diskon.
     *
     * @param list<array{price: float|int|string, quantity: int}> $lines
     *
     * @return array{subtotal: float, admin_fee: float, discount: float, total: float}
     */
    public static function calculateTotal(array $lines, float $adminFee, float $discount = 0.0): array
    {
        $subtotal = 0.0;

        foreach ($lines as $line) {
            $subtotal += (float) $line['price'] * (int) $line['quantity'];
        }

        $discount = min($discount, $subtotal + $adminFee);

        return [
            'subtotal'  => $subtotal,
            'admin_fee' => $adminFee,
            'discount'  => $discount,
            'total'     => $subtotal + $adminFee - $discount,
        ];
    }

    /**
     * Memeriksa pilihan tiket tanpa mengubah data (dipakai halaman checkout).
     *
     * @param array<int, int> $quantities [ticket_category_id => quantity]
     *
     * @return list<array{ticket: array, quantity: int}>
     *
     * @throws \RuntimeException
     */
    public function preview(int $eventId, array $quantities): array
    {
        $this->assertEventBookable($eventId);

        $lines = [];

        foreach ($quantities as $ticketId => $quantity) {
            $ticket = $this->ticketCategories->where('deleted_at', null)->find((int) $ticketId);
            $this->assertTicketBookable($ticket, $eventId, (int) $quantity);

            $lines[] = ['ticket' => $ticket, 'quantity' => (int) $quantity];
        }

        if ($lines === []) {
            throw new \RuntimeException('Pilih minimal satu tiket.');
        }

        return $lines;
    }

    /**
     * Membuat booking baru dan mereservasi stok secara atomik.
     *
     * @param array<int, int>                                   $quantities [ticket_category_id => quantity]
     * @param array<int, list<array{name?: string, email?: string}>> $attendees  [ticket_category_id => daftar peserta]
     *
     * @throws \RuntimeException
     */
    public function create(int $userId, int $eventId, array $quantities, array $attendees = []): array
    {
        $quantities = array_filter(array_map('intval', $quantities), static fn ($qty) => $qty !== 0);

        if ($quantities === []) {
            throw new \RuntimeException('Pilih minimal satu tiket.');
        }

        // Kunci baris tiket dengan urutan id yang sama di setiap transaksi agar tidak terjadi deadlock.
        ksort($quantities);

        $this->assertEventBookable($eventId);

        $db   = db_connect();
        $conf = tiketin_config();
        $user = $db->table('users')->select('name, email')->where('id', $userId)->get()->getRowArray();

        $db->transBegin();

        try {
            $lines = [];

            foreach ($quantities as $ticketId => $quantity) {
                $ticket = $this->lockTicket((int) $ticketId);
                $this->assertTicketBookable($ticket, $eventId, $quantity);

                $lines[] = [
                    'ticket'    => $ticket,
                    'price'     => (float) $ticket['price'],
                    'quantity'  => $quantity,
                    'attendees' => $this->normalizeAttendees($attendees[(int) $ticketId] ?? [], $quantity, $user ?? []),
                ];
            }

            $totals = self::calculateTotal($lines, (float) $conf->adminFee);
            $code   = $this->bookings->generateCode();

            $bookingId = $this->bookings->insert([
                'booking_code' => $code,
                'user_id'      => $userId,
                'event_id'     => $eventId,
                'booking_date' => date('Y-m-d H:i:s'),
                'subtotal'     => $totals['subtotal'],
                'admin_fee'    => $totals['admin_fee'],
                'discount'     => $totals['discount'],
                'total_amount' => $totals['total'],
                'status'       => 'pending',
                'expired_at'   => date('Y-m-d H:i:s', strtotime('+' . $conf->bookingExpiryMinutes . ' minutes')),
            ], true);

            if (! $bookingId) {
                throw new \RuntimeException('Gagal menyimpan data booking.');
            }

            foreach ($lines as $line) {
                // Snapshot harga disimpan di booking_items supaya perubahan harga tidak memengaruhi transaksi lama.
                $this->items->insert([
                    'booking_id'         => $bookingId,
                    'ticket_category_id' => $line['ticket']['id'],
                    'quantity'           => $line['quantity'],
                    'unit_price'         => $line['price'],
                    'subtotal'           => $line['price'] * $line['quantity'],
                    'attendees'          => json_encode($line['attendees'], JSON_UNESCAPED_UNICODE),
                ]);

                $db->table('ticket_categories')
                    ->where('id', $line['ticket']['id'])
                    ->set('reserved_qty', 'reserved_qty + ' . (int) $line['quantity'], false)
                    ->update();
            }

            $db->transCommit();
        } catch (\Throwable $e) {
            $db->transRollback();

            throw $e;
        }

        (new ActivityLogModel())->record('booking.create', 'Booking ' . $code . ' dibuat', $userId);

        return $this->bookings->findByCode($code);
    }

    /**
     * @throws \RuntimeException
     */
    protected function assertEventBookable(int $eventId): array
    {
        $event = (new EventModel())->findWithRelations($eventId);

        if ($event === null || $event['status'] !== 'published') {
            throw new \RuntimeException('Acara tidak tersedia untuk dipesan.');
        }

        if ($event['event_date'] < date('Y-m-d')) {
            throw new \RuntimeException('Acara ini sudah berlangsung.');
        }

        return $event;
    }

    /**
     * @throws \RuntimeException
     */
    protected function assertTicketBookable(?array $ticket, int $eventId, int $quantity): void
    {
        if ($ticket === null || (int) $ticket['event_id'] !== $eventId) {
            throw new \RuntimeException('Kategori tiket tidak ditemukan pada acara ini.');
        }

        if ($quantity < 1) {
            throw new \RuntimeException('Jumlah tiket tidak valid.');
        }

        if (! $this->ticketCategories->isOnSale($ticket)) {
            throw new \RuntimeException(available_stock($ticket) === 0 && $ticket['status'] === 'active'
                ? 'Tiket "' . $ticket['ticket_name'] . '" sudah habis.'
                : 'Tiket "' . $ticket['ticket_name'] . '" sedang tidak dijual.');
        }

        if ($quantity > (int) $ticket['max_per_order']) {
            throw new \RuntimeException('Maksimal pembelian tiket "' . $ticket['ticket_name'] . '" adalah ' . $ticket['max_per_order'] . ' per transaksi.');
        }

        if (available_stock($ticket) < $quantity) {
            throw new \RuntimeException('Stok tiket "' . $ticket['ticket_name'] . '" tidak mencukupi. Tersisa ' . available_stock($ticket) . '.');
        }
    }

    /**
     * Satu tiket untuk satu peserta. Nama kosong diisi nama pemesan.
     *
     * @return list<array{name: string, email: ?string}>
     */
    protected function normalizeAttendees(array $rows, int $quantity, array $booker): array
    {
        $rows   = array_values($rows);
        $result = [];

        for ($i = 0; $i < $quantity; $i++) {
            $name  = trim(strip_tags((string) ($rows[$i]['name'] ?? '')));
            $email = trim((string) ($rows[$i]['email'] ?? ''));

            if (mb_strlen($name) > 120) {
                throw new \RuntimeException('Nama peserta maksimal 120 karakter.');
            }

            if ($email !== '' && ! filter_var($email, FILTER_VALIDATE_EMAIL)) {
                throw new \RuntimeException('Email peserta "' . $email . '" tidak valid.');
            }

            $result[] = [
                'name'  => $name !== '' ? $name : (string) ($booker['name'] ?? 'Peserta'),
                'email' => $email !== '' ? $email : ($booker['email'] ?? null),
            ];
        }

        return $result;
    }

    /**
     * Mengunci baris kategori tiket untuk mencegah overselling.
     */
    protected function lockTicket(int $ticketId): ?array
    {
        $db = db_connect();

        if ($db->DBDriver === 'MySQLi') {
            $row = $db->query('SELECT * FROM ticket_categories WHERE id = ? AND deleted_at IS NULL FOR UPDATE', [$ticketId])->getRowArray();
        } else {
            $row = $db->table('ticket_categories')->where('id', $ticketId)->where('deleted_at', null)->get()->getRowArray();
        }

        return $row ?: null;
    }

    /**
     * Mengunci baris booking selama transaksi berjalan.
     */
    public static function lockBooking(int $bookingId): ?array
    {
        $db = db_connect();

        if ($db->DBDriver === 'MySQLi') {
            $row = $db->query('SELECT * FROM bookings WHERE id = ? FOR UPDATE', [$bookingId])->getRowArray();
        } else {
            $row = $db->table('bookings')->where('id', $bookingId)->get()->getRowArray();
        }

        return $row ?: null;
    }

    public function findForUser(string $code, int $userId): ?array
    {
        $booking = $this->bookings->findByCode($code);

        if ($booking === null || (int) $booking['user_id'] !== $userId) {
            return null;
        }

        $booking = $this->expireIfOverdue($booking);
        $booking['items'] = $this->bookings->items((int) $booking['id']);

        return $booking;
    }

    /**
     * Membatalkan booking pending dan melepaskan stok yang direservasi.
     *
     * @param string $reason cancelled|expired
     */
    public function cancel(int $bookingId, string $reason = 'cancelled'): bool
    {
        if (! in_array($reason, ['cancelled', 'expired'], true)) {
            throw new \InvalidArgumentException('Alasan pembatalan tidak valid.');
        }

        $db = db_connect();
        $db->transBegin();

        try {
            $booking = self::lockBooking($bookingId);

            if ($booking === null || $booking['status'] !== 'pending') {
                $db->transRollback();

                return false;
            }

            $items = $db->table('booking_items')->where('booking_id', $bookingId)->orderBy('ticket_category_id')->get()->getResultArray();

            foreach ($items as $item) {
                $db->table('ticket_categories')
                    ->where('id', $item['ticket_category_id'])
                    ->set('reserved_qty', 'GREATEST(reserved_qty - ' . (int) $item['quantity'] . ', 0)', false)
                    ->update();
            }

            $db->table('bookings')->where('id', $bookingId)->update([
                'status'     => $reason,
                'updated_at' => date('Y-m-d H:i:s'),
            ]);

            // Tagihan yang masih menunggu ikut ditutup.
            $db->table('payments')
                ->where('booking_id', $bookingId)
                ->where('payment_status', 'pending')
                ->update(['payment_status' => $reason === 'expired' ? 'expired' : 'failed', 'updated_at' => date('Y-m-d H:i:s')]);

            $db->transCommit();
        } catch (\Throwable $e) {
            $db->transRollback();

            throw $e;
        }

        (new ActivityLogModel())->record(
            $reason === 'expired' ? 'booking.expire' : 'booking.cancel',
            'Booking ' . $booking['booking_code'] . ($reason === 'expired' ? ' melewati batas pembayaran' : ' dibatalkan'),
            $reason === 'expired' ? (int) $booking['user_id'] : null
        );

        return true;
    }

    /**
     * Refund booking lunas: dana dikembalikan, tiket dibatalkan, stok terjual dikembalikan.
     * Ditolak jika ada tiket yang sudah dipakai check-in.
     *
     * @throws \RuntimeException
     */
    public function refund(int $bookingId): void
    {
        $db = db_connect();
        $db->transBegin();

        try {
            $booking = self::lockBooking($bookingId);

            if ($booking === null || $booking['status'] !== 'paid') {
                throw new \RuntimeException('Hanya booking lunas yang bisa direfund.');
            }

            $used = $db->table('e_tickets')
                ->join('booking_items', 'booking_items.id = e_tickets.booking_item_id')
                ->where('booking_items.booking_id', $bookingId)
                ->where('e_tickets.status', 'used')
                ->countAllResults();

            if ($used > 0) {
                throw new \RuntimeException('Booking tidak bisa direfund karena ' . $used . ' tiket sudah dipakai check-in.');
            }

            $items = $db->table('booking_items')->where('booking_id', $bookingId)->orderBy('ticket_category_id')->get()->getResultArray();

            foreach ($items as $item) {
                $db->table('ticket_categories')
                    ->where('id', $item['ticket_category_id'])
                    ->set('sold_qty', 'GREATEST(sold_qty - ' . (int) $item['quantity'] . ', 0)', false)
                    ->update();

                $db->table('e_tickets')
                    ->where('booking_item_id', $item['id'])
                    ->update(['status' => 'cancelled', 'updated_at' => date('Y-m-d H:i:s')]);
            }

            $db->table('payments')
                ->where('booking_id', $bookingId)
                ->where('payment_status', 'paid')
                ->update(['payment_status' => 'refunded', 'updated_at' => date('Y-m-d H:i:s')]);

            $db->table('bookings')->where('id', $bookingId)->update([
                'status'     => 'refunded',
                'updated_at' => date('Y-m-d H:i:s'),
            ]);

            $db->transCommit();
        } catch (\Throwable $e) {
            $db->transRollback();

            throw $e;
        }

        (new ActivityLogModel())->record('booking.refund', 'Booking ' . $booking['booking_code'] . ' direfund');
    }

    /**
     * Jika booking pending sudah lewat batas waktu, langsung tandai expired.
     */
    public function expireIfOverdue(array $booking): array
    {
        if ($booking['status'] === 'pending' && strtotime((string) $booking['expired_at']) < time()) {
            $this->cancel((int) $booking['id'], 'expired');
            $booking['status'] = 'expired';
        }

        return $booking;
    }

    /**
     * Menandai semua booking pending yang melewati batas waktu sebagai expired
     * dan mengembalikan stok yang direservasi.
     */
    public function expireOverdue(): int
    {
        $expired = db_connect()->table('bookings')
            ->select('id')
            ->where('status', 'pending')
            ->where('expired_at <', date('Y-m-d H:i:s'))
            ->get()->getResultArray();

        $count = 0;

        foreach ($expired as $booking) {
            if ($this->cancel((int) $booking['id'], 'expired')) {
                $count++;
            }
        }

        return $count;
    }

    /**
     * Menjalankan expireOverdue() paling sering sekali per menit, dipanggil saat halaman diakses.
     * Untuk produksi tetap disarankan cron "php spark bookings:expire".
     */
    public function sweepIfDue(): void
    {
        $cache = cache();

        if ($cache === null || $cache->get('tiketin_expiry_sweep')) {
            return;
        }

        $cache->save('tiketin_expiry_sweep', 1, 60);

        try {
            $this->expireOverdue();
        } catch (\Throwable $e) {
            log_message('error', 'Gagal memproses booking kedaluwarsa: ' . $e->getMessage());
        }
    }
}
