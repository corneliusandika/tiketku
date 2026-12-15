<?php

use App\Services\BookingService;
use App\Services\CheckInService;
use App\Services\PaymentService;
use App\Services\ReportService;
use Tests\Support\TiketinTestCase;

/**
 * Angka rekap laporan penjualan, pendapatan, peserta, dan kehadiran.
 *
 * Skenario: acara A milik organizer punya 2 booking lunas (3 tiket) dan 1 booking pending,
 * satu peserta sudah check-in. Acara B milik organizer lain punya 1 booking lunas.
 *
 * @internal
 */
final class ReportServiceTest extends TiketinTestCase
{
    private array $organizer;
    private array $eventA;
    private array $regular;
    private array $vip;
    private array $paidBooking;

    protected function setUp(): void
    {
        parent::setUp();

        $this->organizer = $this->makeUser('organizer');
        $other           = $this->makeUser('organizer');
        $customer        = $this->makeUser('customer');
        $officer         = $this->makeUser('officer');

        $this->eventA  = $this->makeEvent((int) $this->organizer['id'], ['event_name' => 'Acara A']);
        $this->regular = $this->makeTicket((int) $this->eventA['id'], ['ticket_name' => 'Reguler', 'price' => 100000]);
        $this->vip     = $this->makeTicket((int) $this->eventA['id'], ['ticket_name' => 'VIP', 'price' => 250000]);

        $eventB  = $this->makeEvent((int) $other['id'], ['event_name' => 'Acara B']);
        $ticketB = $this->makeTicket((int) $eventB['id'], ['price' => 50000]);

        // Lunas: 2 reguler.
        $this->paidBooking = $this->buyAndPay((int) $customer['id'], (int) $this->eventA['id'], [$this->regular['id'] => 2]);
        // Lunas: 1 VIP.
        $this->buyAndPay((int) $customer['id'], (int) $this->eventA['id'], [$this->vip['id'] => 1]);
        // Pending: 3 reguler, tidak boleh ikut dihitung sebagai penjualan.
        (new BookingService())->create((int) $customer['id'], (int) $this->eventA['id'], [$this->regular['id'] => 3]);
        // Acara organizer lain.
        $this->buyAndPay((int) $customer['id'], (int) $eventB['id'], [$ticketB['id'] => 1]);

        // Satu peserta acara A check-in, lalu tiket yang sama discan ulang (ditolak).
        $this->assignOfficer((int) $this->eventA['id'], (int) $officer['id']);
        $token = $this->db->table('e_tickets')
            ->select('e_tickets.qr_token')
            ->join('booking_items', 'booking_items.id = e_tickets.booking_item_id')
            ->where('booking_items.booking_id', $this->paidBooking['id'])
            ->get()->getRow('qr_token');

        $checkIn = new CheckInService();
        $checkIn->validate($token, (int) $officer['id'], null, [(int) $this->eventA['id']]);
        $checkIn->validate($token, (int) $officer['id'], null, [(int) $this->eventA['id']]);
    }

    private function buyAndPay(int $userId, int $eventId, array $quantities): array
    {
        $booking = (new BookingService())->create($userId, $eventId, $quantities);
        $payment = (new PaymentService())->createForBooking($booking, 'virtual_account');
        (new PaymentService())->simulateSuccess($payment);

        return $this->bookingRow((int) $booking['id']);
    }

    public function testSalesSummaryCountsOnlyPaidBookings(): void
    {
        $service = new ReportService();
        $rows    = $service->sales((int) $this->organizer['id']);
        $summary = $service->summary('sales', $rows);

        $this->assertSame(3, $summary['Transaksi']);
        $this->assertSame(2, $summary['Lunas']);
        $this->assertSame(3, $summary['Tiket terjual']);

        $fee = (float) tiketin_config()->adminFee;
        $this->assertEqualsWithDelta(200000 + 250000 + 2 * $fee, $summary['Nilai lunas'], 0.01);
    }

    public function testRevenueExcludesAdminFeeAndPendingBookings(): void
    {
        $rows = (new ReportService())->revenue((int) $this->organizer['id']);

        $this->assertCount(1, $rows);
        $this->assertSame('Acara A', $rows[0]['event_name']);
        $this->assertSame(2, (int) $rows[0]['total_transactions']);
        $this->assertSame(3, (int) $rows[0]['total_tickets']);
        $this->assertEqualsWithDelta(450000, (float) $rows[0]['revenue'], 0.01);
    }

    public function testRevenuePerTicketCategory(): void
    {
        $rows = (new ReportService())->byTicketCategory((int) $this->organizer['id']);
        $map  = array_column($rows, null, 'ticket_name');

        $this->assertSame(2, (int) $map['Reguler']['total_qty']);
        $this->assertEqualsWithDelta(200000, (float) $map['Reguler']['revenue'], 0.01);
        $this->assertSame(1, (int) $map['VIP']['total_qty']);
        $this->assertEqualsWithDelta(250000, (float) $map['VIP']['revenue'], 0.01);
    }

    public function testAttendeesAndAttendance(): void
    {
        $service = new ReportService();

        $attendees = $service->summary('attendees', $service->attendees((int) $this->organizer['id']));
        $this->assertSame(3, $attendees['Peserta']);
        $this->assertSame(1, $attendees['Sudah hadir']);

        // Scan ulang yang ditolak tidak dihitung sebagai kehadiran.
        $this->assertCount(1, $service->attendance((int) $this->organizer['id']));

        $summary = $service->attendanceSummary((int) $this->organizer['id']);
        $this->assertSame(3, (int) $summary[0]['issued']);
        $this->assertSame(1, (int) $summary[0]['checked_in']);
    }

    public function testOrganizerOnlySeesOwnEventsButAdminSeesAll(): void
    {
        $service = new ReportService();

        $this->assertSame(['Acara A'], array_values(array_unique(array_column($service->sales((int) $this->organizer['id']), 'event_name'))));

        $all = array_unique(array_column($service->sales(), 'event_name'));
        sort($all);
        $this->assertSame(['Acara A', 'Acara B'], $all);

        $this->assertSame([], $service->sales((int) $this->makeUser('organizer')['id']));
    }

    public function testDateAndEventFilters(): void
    {
        $service  = new ReportService();
        $tomorrow = date('Y-m-d', strtotime('+1 day'));
        $today    = date('Y-m-d');

        $this->assertSame([], $service->sales(null, $tomorrow, $tomorrow));
        $this->assertCount(4, $service->sales(null, $today, $today));
        $this->assertCount(3, $service->sales(null, null, null, (int) $this->eventA['id']));
    }

    public function testDashboardStatsMatchData(): void
    {
        $stats = (new ReportService())->dashboardStats();

        $this->assertSame(4, $stats['total_bookings']);
        $this->assertSame(3, $stats['paid_bookings']);
        $this->assertSame(1, $stats['pending_bookings']);
        $this->assertSame(4, $stats['tickets_sold']);
        $this->assertSame(1, $stats['total_checkins']);
    }
}
