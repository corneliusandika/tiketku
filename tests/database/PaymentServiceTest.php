<?php

use App\Services\BookingService;
use App\Services\PaymentService;
use Tests\Support\TiketinTestCase;

/**
 * Callback payment gateway: signature, nominal, idempotency, dan pembayaran terlambat.
 *
 * @internal
 */
final class PaymentServiceTest extends TiketinTestCase
{
    private array $customer;
    private array $ticket;
    private array $booking;
    private array $payment;

    protected function setUp(): void
    {
        parent::setUp();

        $organizer      = $this->makeUser('organizer');
        $this->customer = $this->makeUser('customer');
        $event          = $this->makeEvent((int) $organizer['id']);
        $this->ticket   = $this->makeTicket((int) $event['id'], ['price' => 100000, 'quota' => 10]);

        $this->booking = (new BookingService())->create(
            (int) $this->customer['id'],
            (int) $event['id'],
            [$this->ticket['id'] => 2],
            [$this->ticket['id'] => [['name' => 'Peserta Satu'], ['name' => 'Peserta Dua']]]
        );
        $this->payment = (new PaymentService())->createForBooking($this->booking, 'virtual_account');
    }

    private function payload(string $status = 'paid', ?string $amount = null): array
    {
        return [
            'reference' => $this->payment['payment_reference'],
            'status'    => $status,
            'amount'    => $amount ?? number_format((float) $this->payment['amount'], 2, '.', ''),
            'event_id'  => 'EVT-' . bin2hex(random_bytes(3)),
        ];
    }

    private function ticketsIssued(): int
    {
        return $this->db->table('e_tickets')
            ->join('booking_items', 'booking_items.id = e_tickets.booking_item_id')
            ->where('booking_items.booking_id', $this->booking['id'])
            ->countAllResults();
    }

    public function testCreatingPaymentReusesPendingBillForSameMethod(): void
    {
        $service = new PaymentService();

        $same = $service->createForBooking($this->booking, 'virtual_account');
        $this->assertSame($this->payment['id'], $same['id']);

        $qris = $service->createForBooking($this->booking, 'qris');
        $this->assertNotSame($this->payment['id'], $qris['id']);
        $this->assertSame('failed', $this->db->table('payments')->where('id', $this->payment['id'])->get()->getRow('payment_status'));
    }

    public function testDisabledPaymentMethodIsRejected(): void
    {
        tiketin_config()->enabledPaymentMethods = ['qris'];

        try {
            $this->expectException(RuntimeException::class);
            (new PaymentService())->createForBooking($this->booking, 'bank_transfer');
        } finally {
            tiketin_config()->enabledPaymentMethods = array_keys(tiketin_config()->paymentMethods);
        }
    }

    public function testInvalidSignatureIsRejectedAndLogged(): void
    {
        $result = (new PaymentService())->handleCallback($this->payload(), 'signature-palsu');

        $this->assertSame('rejected', $result['status']);
        $this->assertSame('pending', $this->bookingRow((int) $this->booking['id'])['status']);
        $this->assertSame(0, $this->ticketsIssued());

        $log = $this->db->table('payment_logs')->orderBy('id', 'DESC')->get()->getRowArray();
        $this->assertSame('0', (string) $log['signature_valid']);
    }

    public function testAmountMismatchIsRejected(): void
    {
        $payload = $this->payload('paid', '1000.00');
        $result  = (new PaymentService())->handleCallback($payload, PaymentService::sign($payload));

        $this->assertSame('rejected', $result['status']);
        $this->assertSame('pending', $this->bookingRow((int) $this->booking['id'])['status']);
    }

    public function testPaidCallbackMovesStockAndIssuesOneTicketPerAttendee(): void
    {
        $payload = $this->payload();
        $result  = (new PaymentService())->handleCallback($payload, PaymentService::sign($payload));

        $this->assertSame('ok', $result['status']);

        $booking = $this->bookingRow((int) $this->booking['id']);
        $this->assertSame('paid', $booking['status']);
        $this->assertNotEmpty($booking['paid_at']);
        $this->assertSame('paid', $this->db->table('payments')->where('id', $this->payment['id'])->get()->getRow('payment_status'));

        $ticket = $this->ticketRow((int) $this->ticket['id']);
        $this->assertSame(0, (int) $ticket['reserved_qty']);
        $this->assertSame(2, (int) $ticket['sold_qty']);

        $names = array_column(
            $this->db->table('e_tickets')->select('attendee_name')->orderBy('id')->get()->getResultArray(),
            'attendee_name'
        );
        $this->assertSame(['Peserta Satu', 'Peserta Dua'], $names);
    }

    public function testRepeatedCallbackIsIdempotent(): void
    {
        $service = new PaymentService();
        $payload = $this->payload();

        $service->handleCallback($payload, PaymentService::sign($payload));
        $second = $service->handleCallback($payload, PaymentService::sign($payload));

        $this->assertSame('duplicate', $second['status']);
        $this->assertSame(2, $this->ticketsIssued());
        $this->assertSame(2, (int) $this->ticketRow((int) $this->ticket['id'])['sold_qty']);
    }

    public function testLateCallbackAfterExpiryDoesNotSellReleasedStock(): void
    {
        $this->db->table('bookings')->where('id', $this->booking['id'])->update(['expired_at' => date('Y-m-d H:i:s', strtotime('-1 minute'))]);
        (new BookingService())->expireOverdue();

        $this->assertSame('expired', $this->db->table('payments')->where('id', $this->payment['id'])->get()->getRow('payment_status'));

        // Gateway tetap mengirim "paid" setelah booking kedaluwarsa.
        $this->db->table('payments')->where('id', $this->payment['id'])->update(['payment_status' => 'pending']);
        $payload = $this->payload();
        $result  = (new PaymentService())->handleCallback($payload, PaymentService::sign($payload));

        $this->assertSame('late', $result['status']);
        $this->assertSame('expired', $this->bookingRow((int) $this->booking['id'])['status']);
        $this->assertSame(0, (int) $this->ticketRow((int) $this->ticket['id'])['sold_qty']);
        $this->assertSame(0, $this->ticketsIssued());
        $this->assertSame(1, $this->db->table('activity_logs')->where('activity', 'payment.late')->countAllResults());
    }

    public function testFailedCallbackKeepsBookingPending(): void
    {
        $payload = $this->payload('failed');
        $result  = (new PaymentService())->handleCallback($payload, PaymentService::sign($payload));

        $this->assertSame('ok', $result['status']);
        $this->assertSame('failed', $this->db->table('payments')->where('id', $this->payment['id'])->get()->getRow('payment_status'));
        $this->assertSame('pending', $this->bookingRow((int) $this->booking['id'])['status']);
    }

    public function testRefundCancelsTicketsAndReturnsQuota(): void
    {
        $payload = $this->payload();
        (new PaymentService())->handleCallback($payload, PaymentService::sign($payload));

        (new BookingService())->refund((int) $this->booking['id']);

        $this->assertSame('refunded', $this->bookingRow((int) $this->booking['id'])['status']);
        $this->assertSame('refunded', $this->db->table('payments')->where('id', $this->payment['id'])->get()->getRow('payment_status'));
        $this->assertSame(0, (int) $this->ticketRow((int) $this->ticket['id'])['sold_qty']);
        $this->assertSame(2, $this->db->table('e_tickets')->where('status', 'cancelled')->countAllResults());
    }

    public function testRefundIsBlockedWhenATicketWasUsed(): void
    {
        $payload = $this->payload();
        (new PaymentService())->handleCallback($payload, PaymentService::sign($payload));

        $this->db->table('e_tickets')->limit(1)->update(['status' => 'used']);

        $this->expectException(RuntimeException::class);
        $this->expectExceptionMessage('sudah dipakai');

        (new BookingService())->refund((int) $this->booking['id']);
    }
}
