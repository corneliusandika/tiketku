<?php

use App\Services\BookingService;
use Tests\Support\TiketinTestCase;

/**
 * Reservasi stok, pencegahan overselling, pembatalan, dan booking kedaluwarsa.
 *
 * @internal
 */
final class BookingServiceTest extends TiketinTestCase
{
    private array $customer;
    private array $event;
    private array $ticket;

    protected function setUp(): void
    {
        parent::setUp();

        $organizer      = $this->makeUser('organizer');
        $this->customer = $this->makeUser('customer', ['name' => 'Budi Pemesan']);
        $this->event    = $this->makeEvent((int) $organizer['id']);
        $this->ticket   = $this->makeTicket((int) $this->event['id'], ['price' => 150000, 'quota' => 5, 'max_per_order' => 4]);
    }

    public function testCreateBookingReservesStockAndStoresPriceSnapshot(): void
    {
        $booking = (new BookingService())->create((int) $this->customer['id'], (int) $this->event['id'], [$this->ticket['id'] => 2]);

        $this->assertSame('pending', $booking['status']);
        $this->assertMatchesRegularExpression('/^TKT-\d{6}-[A-F0-9]{6}$/', $booking['booking_code']);
        $this->assertEquals(300000 + tiketin_config()->adminFee, (float) $booking['total_amount']);

        $expiresIn = strtotime($booking['expired_at']) - time();
        $this->assertEqualsWithDelta(tiketin_config()->bookingExpiryMinutes * 60, $expiresIn, 5);

        $ticket = $this->ticketRow((int) $this->ticket['id']);
        $this->assertSame(2, (int) $ticket['reserved_qty']);
        $this->assertSame(0, (int) $ticket['sold_qty']);

        $item = $this->db->table('booking_items')->where('booking_id', $booking['id'])->get()->getRowArray();
        $this->assertEquals(150000, (float) $item['unit_price']);

        // Harga berubah setelah booking tidak memengaruhi transaksi lama.
        $this->db->table('ticket_categories')->where('id', $this->ticket['id'])->update(['price' => 999000]);
        $this->assertEquals(150000, (float) $this->db->table('booking_items')->where('id', $item['id'])->get()->getRow('unit_price'));
    }

    public function testAttendeesAreSavedAndBlankNamesFallBackToBooker(): void
    {
        $booking = (new BookingService())->create(
            (int) $this->customer['id'],
            (int) $this->event['id'],
            [$this->ticket['id'] => 2],
            [$this->ticket['id'] => [['name' => 'Siti Peserta', 'email' => 'siti@test.local'], ['name' => '', 'email' => '']]]
        );

        $item      = $this->db->table('booking_items')->where('booking_id', $booking['id'])->get()->getRowArray();
        $attendees = json_decode($item['attendees'], true);

        $this->assertSame('Siti Peserta', $attendees[0]['name']);
        $this->assertSame('siti@test.local', $attendees[0]['email']);
        $this->assertSame('Budi Pemesan', $attendees[1]['name']);
        $this->assertSame($this->customer['email'], $attendees[1]['email']);
    }

    public function testInvalidAttendeeEmailIsRejectedWithoutReservingStock(): void
    {
        try {
            (new BookingService())->create(
                (int) $this->customer['id'],
                (int) $this->event['id'],
                [$this->ticket['id'] => 1],
                [$this->ticket['id'] => [['name' => 'A', 'email' => 'bukan-email']]]
            );
            $this->fail('Email tidak valid seharusnya ditolak.');
        } catch (RuntimeException $e) {
            $this->assertStringContainsString('tidak valid', $e->getMessage());
        }

        $this->assertSame(0, (int) $this->ticketRow((int) $this->ticket['id'])['reserved_qty']);
        $this->assertSame(0, $this->db->table('bookings')->countAllResults());
    }

    public function testCannotBuyMoreThanAvailableStock(): void
    {
        $service = new BookingService();
        $service->create((int) $this->customer['id'], (int) $this->event['id'], [$this->ticket['id'] => 4]);

        $other = $this->makeUser('customer');

        $this->expectException(RuntimeException::class);
        $this->expectExceptionMessage('tidak mencukupi');

        // Kuota 5, sudah direservasi 4: permintaan 2 harus ditolak (mencegah overselling).
        $service->create((int) $other['id'], (int) $this->event['id'], [$this->ticket['id'] => 2]);
    }

    public function testSoldOutTicketIsRejected(): void
    {
        $this->db->table('ticket_categories')->where('id', $this->ticket['id'])->update(['sold_qty' => 5]);

        $this->expectException(RuntimeException::class);
        $this->expectExceptionMessage('habis');

        (new BookingService())->create((int) $this->customer['id'], (int) $this->event['id'], [$this->ticket['id'] => 1]);
    }

    public function testMaxPerOrderIsEnforced(): void
    {
        $this->expectException(RuntimeException::class);
        $this->expectExceptionMessage('Maksimal pembelian');

        (new BookingService())->create((int) $this->customer['id'], (int) $this->event['id'], [$this->ticket['id'] => 5]);
    }

    public function testTicketOutsideSalePeriodIsRejected(): void
    {
        $this->db->table('ticket_categories')->where('id', $this->ticket['id'])->update([
            'sale_start' => date('Y-m-d H:i:s', strtotime('+1 day')),
        ]);

        $this->expectException(RuntimeException::class);
        $this->expectExceptionMessage('tidak dijual');

        (new BookingService())->create((int) $this->customer['id'], (int) $this->event['id'], [$this->ticket['id'] => 1]);
    }

    public function testDraftOrPastEventCannotBeBooked(): void
    {
        $this->db->table('events')->where('id', $this->event['id'])->update(['status' => 'draft']);

        try {
            (new BookingService())->create((int) $this->customer['id'], (int) $this->event['id'], [$this->ticket['id'] => 1]);
            $this->fail('Acara draft seharusnya tidak bisa dipesan.');
        } catch (RuntimeException $e) {
            $this->assertStringContainsString('tidak tersedia', $e->getMessage());
        }

        $this->db->table('events')->where('id', $this->event['id'])->update([
            'status'     => 'published',
            'event_date' => date('Y-m-d', strtotime('-1 day')),
        ]);

        $this->expectException(RuntimeException::class);
        $this->expectExceptionMessage('sudah berlangsung');

        (new BookingService())->create((int) $this->customer['id'], (int) $this->event['id'], [$this->ticket['id'] => 1]);
    }

    public function testTicketFromAnotherEventIsRejected(): void
    {
        $otherEvent  = $this->makeEvent((int) $this->event['organizer_id']);
        $otherTicket = $this->makeTicket((int) $otherEvent['id']);

        $this->expectException(RuntimeException::class);
        $this->expectExceptionMessage('tidak ditemukan pada acara ini');

        (new BookingService())->create((int) $this->customer['id'], (int) $this->event['id'], [$otherTicket['id'] => 1]);
    }

    public function testCancelReleasesReservedStockOnce(): void
    {
        $service = new BookingService();
        $booking = $service->create((int) $this->customer['id'], (int) $this->event['id'], [$this->ticket['id'] => 3]);

        $this->assertTrue($service->cancel((int) $booking['id']));
        $this->assertFalse($service->cancel((int) $booking['id']), 'Pembatalan kedua tidak boleh melepas stok lagi.');

        $this->assertSame('cancelled', $this->bookingRow((int) $booking['id'])['status']);
        $this->assertSame(0, (int) $this->ticketRow((int) $this->ticket['id'])['reserved_qty']);
    }

    public function testOverdueBookingsExpireAndReleaseStock(): void
    {
        $service = new BookingService();
        $overdue = $service->create((int) $this->customer['id'], (int) $this->event['id'], [$this->ticket['id'] => 2]);
        $active  = $service->create((int) $this->customer['id'], (int) $this->event['id'], [$this->ticket['id'] => 1]);

        $this->db->table('bookings')->where('id', $overdue['id'])->update(['expired_at' => date('Y-m-d H:i:s', strtotime('-1 minute'))]);

        $this->assertSame(1, $service->expireOverdue());

        $this->assertSame('expired', $this->bookingRow((int) $overdue['id'])['status']);
        $this->assertSame('pending', $this->bookingRow((int) $active['id'])['status']);
        $this->assertSame(1, (int) $this->ticketRow((int) $this->ticket['id'])['reserved_qty']);

        // Stok yang dilepas bisa dibeli orang lain lagi.
        $other = $this->makeUser('customer');
        $again = $service->create((int) $other['id'], (int) $this->event['id'], [$this->ticket['id'] => 4]);
        $this->assertSame('pending', $again['status']);
    }

    public function testOverdueBookingIsExpiredWhenOpened(): void
    {
        $service = new BookingService();
        $booking = $service->create((int) $this->customer['id'], (int) $this->event['id'], [$this->ticket['id'] => 1]);

        $this->db->table('bookings')->where('id', $booking['id'])->update(['expired_at' => date('Y-m-d H:i:s', strtotime('-5 minutes'))]);

        $found = $service->findForUser($booking['booking_code'], (int) $this->customer['id']);

        $this->assertSame('expired', $found['status']);
        $this->assertSame(0, (int) $this->ticketRow((int) $this->ticket['id'])['reserved_qty']);
    }

    public function testBookingIsOnlyVisibleToItsOwner(): void
    {
        $service = new BookingService();
        $booking = $service->create((int) $this->customer['id'], (int) $this->event['id'], [$this->ticket['id'] => 1]);
        $other   = $this->makeUser('customer');

        $this->assertNull($service->findForUser($booking['booking_code'], (int) $other['id']));
        $this->assertNotNull($service->findForUser($booking['booking_code'], (int) $this->customer['id']));
    }
}
