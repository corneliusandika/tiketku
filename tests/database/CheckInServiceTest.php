<?php

use App\Services\BookingService;
use App\Services\CheckInService;
use App\Services\PaymentService;
use Tests\Support\TiketinTestCase;

/**
 * Validasi QR: check-in sekali, tolak pemakaian ulang, acara salah, dan tiket belum lunas.
 *
 * @internal
 */
final class CheckInServiceTest extends TiketinTestCase
{
    private array $officer;
    private array $event;
    private array $eTicket;

    protected function setUp(): void
    {
        parent::setUp();

        $organizer     = $this->makeUser('organizer');
        $customer      = $this->makeUser('customer');
        $this->officer = $this->makeUser('officer');
        $this->event   = $this->makeEvent((int) $organizer['id']);
        $ticket        = $this->makeTicket((int) $this->event['id']);

        $this->assignOfficer((int) $this->event['id'], (int) $this->officer['id']);

        $booking = (new BookingService())->create((int) $customer['id'], (int) $this->event['id'], [$ticket['id'] => 1]);
        $payment = (new PaymentService())->createForBooking($booking, 'qris');
        (new PaymentService())->simulateSuccess($payment);

        $this->eTicket = $this->db->table('e_tickets')->get()->getRowArray();
    }

    private function validate(string $token, ?int $eventId = null, ?array $allowed = null): array
    {
        return (new CheckInService())->validate($token, (int) $this->officer['id'], $eventId, $allowed ?? [(int) $this->event['id']]);
    }

    public function testValidTicketChecksInOnce(): void
    {
        $result = $this->validate($this->eTicket['qr_token'], (int) $this->event['id']);

        $this->assertSame('success', $result['status']);
        $this->assertSame('used', $this->db->table('e_tickets')->where('id', $this->eTicket['id'])->get()->getRow('status'));

        $checkIn = $this->db->table('check_ins')->get()->getRowArray();
        $this->assertSame('success', $checkIn['status']);
        $this->assertSame((int) $this->officer['id'], (int) $checkIn['officer_id']);
        $this->assertNotEmpty($checkIn['checkin_time']);
    }

    public function testUsedTicketIsRejectedAndAttemptIsRecorded(): void
    {
        $this->validate($this->eTicket['qr_token']);
        $second = $this->validate($this->eTicket['qr_token']);

        $this->assertSame('used', $second['status']);
        $this->assertStringContainsString('sudah digunakan', $second['message']);
        $this->assertSame(1, $this->db->table('check_ins')->where('status', 'success')->countAllResults());
        $this->assertSame(1, $this->db->table('check_ins')->where('status', 'rejected')->countAllResults());
    }

    public function testTicketForAnotherEventIsRejected(): void
    {
        $otherEvent = $this->makeEvent((int) $this->event['organizer_id']);
        $this->assignOfficer((int) $otherEvent['id'], (int) $this->officer['id']);

        $result = $this->validate($this->eTicket['qr_token'], (int) $otherEvent['id'], [(int) $this->event['id'], (int) $otherEvent['id']]);

        $this->assertSame('wrong_event', $result['status']);
        $this->assertSame('valid', $this->db->table('e_tickets')->where('id', $this->eTicket['id'])->get()->getRow('status'));
    }

    public function testOfficerOutsideAssignmentGetsNoTicketDetails(): void
    {
        $result = $this->validate($this->eTicket['qr_token'], null, []);

        $this->assertSame('forbidden', $result['status']);
        $this->assertNull($result['ticket']);
        $this->assertSame('valid', $this->db->table('e_tickets')->where('id', $this->eTicket['id'])->get()->getRow('status'));
    }

    public function testUnknownOrMalformedTokenIsInvalid(): void
    {
        $this->assertSame('invalid', $this->validate(str_repeat('a', 48))['status']);
        $this->assertSame('invalid', $this->validate("' OR 1=1 --")['status']);
        $this->assertSame('invalid', $this->validate('')['status']);
    }

    public function testCancelledTicketIsRejected(): void
    {
        $this->db->table('e_tickets')->where('id', $this->eTicket['id'])->update(['status' => 'cancelled']);

        $this->assertSame('cancelled', $this->validate($this->eTicket['qr_token'])['status']);
    }

    public function testTicketOfUnpaidBookingIsRejected(): void
    {
        $this->db->table('bookings')->update(['status' => 'refunded']);

        $this->assertSame('unpaid', $this->validate($this->eTicket['qr_token'])['status']);
    }

    public function testHistoryContainsSuccessAndRejectedAttempts(): void
    {
        $this->validate($this->eTicket['qr_token']);
        $this->validate($this->eTicket['qr_token']);

        $history = (new CheckInService())->history((int) $this->event['id']);

        $this->assertCount(2, $history);
        $this->assertEqualsCanonicalizing(['success', 'rejected'], array_column($history, 'status'));
    }
}
