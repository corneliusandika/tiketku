<?php

namespace App\Services;

/**
 * Query laporan dan statistik dashboard.
 *
 * Semua laporan menerima filter yang sama: organizer (null = seluruh acara),
 * rentang tanggal (Y-m-d), dan acara tertentu.
 */
class ReportService
{
    protected $db;

    public function __construct()
    {
        $this->db = db_connect();
    }

    /**
     * Id acara milik organizer. null berarti tanpa batasan (admin).
     * Organizer tanpa acara mendapat [-1] supaya query tetap valid dan hasilnya kosong.
     */
    protected function scopedEventIds(?int $organizerId): ?array
    {
        if ($organizerId === null) {
            return null;
        }

        $rows = $this->db->table('events')
            ->select('id')
            ->where('organizer_id', $organizerId)
            ->get()->getResultArray();

        $ids = array_map(static fn ($row) => (int) $row['id'], $rows);

        return $ids === [] ? [-1] : $ids;
    }

    protected function applyScope($builder, string $eventColumn, ?int $organizerId, ?int $eventId): void
    {
        $scope = $this->scopedEventIds($organizerId);

        if ($scope !== null) {
            $builder->whereIn($eventColumn, $scope);
        }

        if ($eventId !== null) {
            $builder->where($eventColumn, $eventId);
        }
    }

    protected function applyDates($builder, string $column, ?string $dateFrom, ?string $dateTo, bool $isDateOnly = false): void
    {
        if ($dateFrom) {
            $builder->where($column . ' >=', $isDateOnly ? $dateFrom : $dateFrom . ' 00:00:00');
        }

        if ($dateTo) {
            $builder->where($column . ' <=', $isDateOnly ? $dateTo : $dateTo . ' 23:59:59');
        }
    }

    public function events(?int $organizerId = null, ?string $dateFrom = null, ?string $dateTo = null, ?int $eventId = null): array
    {
        $builder = $this->db->table('events')
            ->select('events.id, events.event_name, events.event_date, events.venue, events.status,
                event_categories.category_name, users.name AS organizer_name,
                (SELECT COALESCE(SUM(tc.quota), 0) FROM ticket_categories tc WHERE tc.event_id = events.id AND tc.deleted_at IS NULL) AS total_quota,
                (SELECT COALESCE(SUM(tc.sold_qty), 0) FROM ticket_categories tc WHERE tc.event_id = events.id AND tc.deleted_at IS NULL) AS total_sold,
                (SELECT COALESCE(SUM(tc.reserved_qty), 0) FROM ticket_categories tc WHERE tc.event_id = events.id AND tc.deleted_at IS NULL) AS total_reserved', false)
            ->join('event_categories', 'event_categories.id = events.category_id', 'left')
            ->join('users', 'users.id = events.organizer_id', 'left')
            ->where('events.deleted_at', null)
            ->orderBy('events.event_date', 'DESC');

        $this->applyScope($builder, 'events.id', $organizerId, $eventId);
        $this->applyDates($builder, 'events.event_date', $dateFrom, $dateTo, true);

        return $builder->get()->getResultArray();
    }

    public function sales(?int $organizerId = null, ?string $dateFrom = null, ?string $dateTo = null, ?int $eventId = null): array
    {
        $builder = $this->db->table('bookings')
            ->select('bookings.booking_code, bookings.booking_date, bookings.status, bookings.total_amount,
                events.event_name, users.name AS customer_name,
                SUM(booking_items.quantity) AS total_tickets,
                SUM(booking_items.subtotal) AS ticket_revenue')
            ->join('events', 'events.id = bookings.event_id')
            ->join('users', 'users.id = bookings.user_id')
            ->join('booking_items', 'booking_items.booking_id = bookings.id')
            ->groupBy('bookings.id')
            ->orderBy('bookings.booking_date', 'DESC');

        $this->applyScope($builder, 'bookings.event_id', $organizerId, $eventId);
        $this->applyDates($builder, 'bookings.booking_date', $dateFrom, $dateTo);

        return $builder->get()->getResultArray();
    }

    public function payments(?int $organizerId = null, ?string $dateFrom = null, ?string $dateTo = null, ?int $eventId = null): array
    {
        $builder = $this->db->table('payments')
            ->select('payments.payment_reference, payments.payment_method, payments.amount,
                payments.payment_status, payments.paid_at, payments.created_at, bookings.booking_code, events.event_name')
            ->join('bookings', 'bookings.id = payments.booking_id')
            ->join('events', 'events.id = bookings.event_id')
            ->orderBy('payments.created_at', 'DESC');

        $this->applyScope($builder, 'bookings.event_id', $organizerId, $eventId);
        $this->applyDates($builder, 'payments.created_at', $dateFrom, $dateTo);

        return $builder->get()->getResultArray();
    }

    /**
     * Pendapatan tiket (tanpa biaya admin) per acara dari booking lunas.
     */
    public function revenue(?int $organizerId = null, ?string $dateFrom = null, ?string $dateTo = null, ?int $eventId = null): array
    {
        $builder = $this->db->table('bookings')
            ->select('events.event_name, COUNT(DISTINCT bookings.id) AS total_transactions,
                COALESCE(SUM(booking_items.quantity), 0) AS total_tickets,
                COALESCE(SUM(booking_items.subtotal), 0) AS revenue')
            ->join('events', 'events.id = bookings.event_id')
            ->join('booking_items', 'booking_items.booking_id = bookings.id')
            ->where('bookings.status', 'paid')
            ->groupBy('events.id')
            ->orderBy('revenue', 'DESC');

        $this->applyScope($builder, 'bookings.event_id', $organizerId, $eventId);
        $this->applyDates($builder, 'bookings.paid_at', $dateFrom, $dateTo);

        return $builder->get()->getResultArray();
    }

    public function byTicketCategory(?int $organizerId = null, ?string $dateFrom = null, ?string $dateTo = null, ?int $eventId = null): array
    {
        $builder = $this->db->table('booking_items')
            ->select('ticket_categories.ticket_name, events.event_name,
                SUM(booking_items.quantity) AS total_qty,
                SUM(booking_items.subtotal) AS revenue')
            ->join('ticket_categories', 'ticket_categories.id = booking_items.ticket_category_id')
            ->join('bookings', 'bookings.id = booking_items.booking_id')
            ->join('events', 'events.id = bookings.event_id')
            ->where('bookings.status', 'paid')
            ->groupBy('ticket_categories.id')
            ->orderBy('events.event_name')
            ->orderBy('total_qty', 'DESC');

        $this->applyScope($builder, 'bookings.event_id', $organizerId, $eventId);
        $this->applyDates($builder, 'bookings.paid_at', $dateFrom, $dateTo);

        return $builder->get()->getResultArray();
    }

    public function attendees(?int $organizerId = null, ?string $dateFrom = null, ?string $dateTo = null, ?int $eventId = null): array
    {
        $builder = $this->db->table('e_tickets')
            ->select('e_tickets.ticket_code, e_tickets.attendee_name, e_tickets.attendee_email, e_tickets.status,
                ticket_categories.ticket_name, events.event_name, bookings.booking_code, e_tickets.issued_at')
            ->join('booking_items', 'booking_items.id = e_tickets.booking_item_id')
            ->join('bookings', 'bookings.id = booking_items.booking_id')
            ->join('events', 'events.id = bookings.event_id')
            ->join('ticket_categories', 'ticket_categories.id = booking_items.ticket_category_id')
            ->orderBy('events.event_name')
            ->orderBy('e_tickets.attendee_name');

        $this->applyScope($builder, 'bookings.event_id', $organizerId, $eventId);
        $this->applyDates($builder, 'e_tickets.issued_at', $dateFrom, $dateTo);

        return $builder->get()->getResultArray();
    }

    /**
     * Kehadiran = check-in yang berhasil. Percobaan yang ditolak tidak dihitung.
     */
    public function attendance(?int $organizerId = null, ?string $dateFrom = null, ?string $dateTo = null, ?int $eventId = null): array
    {
        $builder = $this->db->table('check_ins')
            ->select('e_tickets.attendee_name, e_tickets.ticket_code, events.event_name, ticket_categories.ticket_name,
                users.name AS officer_name, check_ins.checkin_time, check_ins.status, check_ins.note')
            ->join('e_tickets', 'e_tickets.id = check_ins.e_ticket_id')
            ->join('booking_items', 'booking_items.id = e_tickets.booking_item_id')
            ->join('ticket_categories', 'ticket_categories.id = booking_items.ticket_category_id')
            ->join('bookings', 'bookings.id = booking_items.booking_id')
            ->join('events', 'events.id = bookings.event_id')
            ->join('users', 'users.id = check_ins.officer_id', 'left')
            ->where('check_ins.status', 'success')
            ->orderBy('check_ins.checkin_time', 'DESC');

        $this->applyScope($builder, 'bookings.event_id', $organizerId, $eventId);
        $this->applyDates($builder, 'check_ins.checkin_time', $dateFrom, $dateTo);

        return $builder->get()->getResultArray();
    }

    /**
     * Rekap kehadiran per acara: tiket terbit vs sudah check-in.
     */
    public function attendanceSummary(?int $organizerId = null, int $limit = 5): array
    {
        $builder = $this->db->table('events')
            ->select('events.id, events.event_name, events.event_date,
                COUNT(DISTINCT CASE WHEN e_tickets.status IN ("valid","used") THEN e_tickets.id END) AS issued,
                COUNT(DISTINCT CASE WHEN e_tickets.status = "used" THEN e_tickets.id END) AS checked_in', false)
            ->join('bookings', 'bookings.event_id = events.id AND bookings.status = "paid"', 'left', false)
            ->join('booking_items', 'booking_items.booking_id = bookings.id', 'left')
            ->join('e_tickets', 'e_tickets.booking_item_id = booking_items.id', 'left')
            ->where('events.deleted_at', null)
            ->groupBy('events.id')
            ->having('issued >', 0)
            ->orderBy('events.event_date', 'DESC')
            ->limit($limit);

        $this->applyScope($builder, 'events.id', $organizerId, null);

        return $builder->get()->getResultArray();
    }

    public function dashboardStats(): array
    {
        $now = date('Y-m-d');

        $paidRevenue = $this->db->table('bookings')
            ->selectSum('total_amount', 'revenue')
            ->where('status', 'paid')
            ->get()->getRowArray();

        $ticketsSold = $this->db->table('ticket_categories')
            ->selectSum('sold_qty', 'sold')
            ->where('deleted_at', null)
            ->get()->getRowArray();

        return [
            'total_events'     => $this->db->table('events')->where('deleted_at', null)->countAllResults(),
            'published_events' => $this->db->table('events')->where('status', 'published')->where('deleted_at', null)->countAllResults(),
            'upcoming_events'  => $this->db->table('events')->where('event_date >=', $now)->where('deleted_at', null)->countAllResults(),
            'total_bookings'   => $this->db->table('bookings')->countAllResults(),
            'paid_bookings'    => $this->db->table('bookings')->where('status', 'paid')->countAllResults(),
            'pending_bookings' => $this->db->table('bookings')->where('status', 'pending')->countAllResults(),
            'total_users'      => $this->db->table('users')->where('deleted_at', null)->countAllResults(),
            'total_revenue'    => (float) ($paidRevenue['revenue'] ?? 0),
            'tickets_sold'     => (int) ($ticketsSold['sold'] ?? 0),
            'total_checkins'   => $this->db->table('check_ins')->where('status', 'success')->countAllResults(),
        ];
    }

    public function organizerStats(int $organizerId): array
    {
        $eventIds = $this->scopedEventIds($organizerId);

        $revenue = $this->db->table('bookings')
            ->selectSum('total_amount', 'revenue')
            ->where('status', 'paid')
            ->whereIn('event_id', $eventIds)
            ->get()->getRowArray();

        $tickets = $this->db->table('ticket_categories')
            ->select('COALESCE(SUM(quota),0) AS quota, COALESCE(SUM(sold_qty),0) AS sold, COALESCE(SUM(reserved_qty),0) AS reserved')
            ->whereIn('event_id', $eventIds)
            ->where('deleted_at', null)
            ->get()->getRowArray();

        $checkins = $this->db->table('check_ins')
            ->join('e_tickets', 'e_tickets.id = check_ins.e_ticket_id')
            ->join('booking_items', 'booking_items.id = e_tickets.booking_item_id')
            ->join('bookings', 'bookings.id = booking_items.booking_id')
            ->whereIn('bookings.event_id', $eventIds)
            ->where('check_ins.status', 'success')
            ->countAllResults();

        $participants = $this->db->table('e_tickets')
            ->join('booking_items', 'booking_items.id = e_tickets.booking_item_id')
            ->join('bookings', 'bookings.id = booking_items.booking_id')
            ->whereIn('bookings.event_id', $eventIds)
            ->whereIn('e_tickets.status', ['valid', 'used'])
            ->countAllResults();

        $quota    = (int) ($tickets['quota'] ?? 0);
        $sold     = (int) ($tickets['sold'] ?? 0);
        $reserved = (int) ($tickets['reserved'] ?? 0);

        return [
            'total_events'      => $this->db->table('events')->where('organizer_id', $organizerId)->where('deleted_at', null)->countAllResults(),
            'total_quota'       => $quota,
            'tickets_sold'      => $sold,
            'tickets_reserved'  => $reserved,
            'tickets_available' => max(0, $quota - $sold - $reserved),
            'total_revenue'     => (float) ($revenue['revenue'] ?? 0),
            'total_participants'=> $participants,
            'total_checkins'    => $checkins,
            'attendance_rate'   => $participants > 0 ? (int) round($checkins / $participants * 100) : 0,
        ];
    }

    /**
     * Pendapatan harian booking lunas selama $days hari terakhir (satu query).
     */
    public function salesChart(?int $organizerId = null, int $days = 14): array
    {
        $start = date('Y-m-d', strtotime('-' . ($days - 1) . ' days'));

        $builder = $this->db->table('bookings')
            ->select('DATE(paid_at) AS day, SUM(total_amount) AS total, COUNT(*) AS transactions')
            ->where('status', 'paid')
            ->where('paid_at >=', $start . ' 00:00:00')
            ->groupBy('DATE(paid_at)');

        $this->applyScope($builder, 'event_id', $organizerId, null);

        $rows = array_column($builder->get()->getResultArray(), null, 'day');

        $labels = $data = $count = [];

        for ($i = $days - 1; $i >= 0; $i--) {
            $date     = date('Y-m-d', strtotime('-' . $i . ' days'));
            $labels[] = date('d/m', strtotime($date));
            $data[]   = (float) ($rows[$date]['total'] ?? 0);
            $count[]  = (int) ($rows[$date]['transactions'] ?? 0);
        }

        return ['labels' => $labels, 'data' => $data, 'transactions' => $count];
    }

    public function popularEvents(int $limit = 5, ?int $organizerId = null): array
    {
        $builder = $this->db->table('events')
            ->select('events.id, events.event_name, events.event_date, events.venue,
                COALESCE(SUM(ticket_categories.sold_qty), 0) AS sold,
                COALESCE(SUM(ticket_categories.quota), 0) AS quota')
            ->join('ticket_categories', 'ticket_categories.event_id = events.id AND ticket_categories.deleted_at IS NULL', 'left', false)
            ->where('events.deleted_at', null)
            ->groupBy('events.id')
            ->orderBy('sold', 'DESC')
            ->limit($limit);

        $this->applyScope($builder, 'events.id', $organizerId, null);

        return $builder->get()->getResultArray();
    }

    public function recentBookings(int $limit = 8, ?int $organizerId = null): array
    {
        $builder = $this->db->table('bookings')
            ->select('bookings.booking_code, bookings.total_amount, bookings.status, bookings.booking_date,
                events.event_name, users.name AS customer_name')
            ->join('events', 'events.id = bookings.event_id', 'left')
            ->join('users', 'users.id = bookings.user_id', 'left')
            ->orderBy('bookings.created_at', 'DESC')
            ->limit($limit);

        $this->applyScope($builder, 'bookings.event_id', $organizerId, null);

        return $builder->get()->getResultArray();
    }

    /**
     * Ringkasan angka untuk bagian atas laporan.
     *
     * @return array<string, int|float>
     */
    public function summary(string $type, array $rows): array
    {
        return match ($type) {
            'sales'      => [
                'Transaksi'     => count($rows),
                'Lunas'         => count(array_filter($rows, static fn ($r) => $r['status'] === 'paid')),
                'Tiket terjual' => array_sum(array_map(static fn ($r) => $r['status'] === 'paid' ? (int) $r['total_tickets'] : 0, $rows)),
                'Nilai lunas'   => array_sum(array_map(static fn ($r) => $r['status'] === 'paid' ? (float) $r['total_amount'] : 0, $rows)),
            ],
            'payments'   => ['Percobaan' => count($rows), 'Lunas' => count(array_filter($rows, static fn ($r) => $r['payment_status'] === 'paid')), 'Nominal lunas' => array_sum(array_map(static fn ($r) => $r['payment_status'] === 'paid' ? (float) $r['amount'] : 0, $rows))],
            'revenue'    => ['Acara' => count($rows), 'Tiket terjual' => array_sum(array_column($rows, 'total_tickets')), 'Pendapatan' => array_sum(array_column($rows, 'revenue'))],
            'categories' => ['Kategori' => count($rows), 'Tiket terjual' => array_sum(array_column($rows, 'total_qty')), 'Pendapatan' => array_sum(array_column($rows, 'revenue'))],
            'attendees'  => ['Peserta' => count($rows), 'Sudah hadir' => count(array_filter($rows, static fn ($r) => $r['status'] === 'used')), 'Dibatalkan' => count(array_filter($rows, static fn ($r) => $r['status'] === 'cancelled'))],
            'attendance' => ['Check-in' => count($rows)],
            default      => ['Acara' => count($rows)],
        };
    }
}
