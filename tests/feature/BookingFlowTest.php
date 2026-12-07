<?php

use App\Services\PaymentService;
use CodeIgniter\Test\FeatureTestTrait;
use Tests\Support\TiketinTestCase;

/**
 * Alur lengkap lewat HTTP: checkout -> booking -> tagihan -> lunas -> e-ticket/PDF -> refund.
 *
 * @internal
 */
final class BookingFlowTest extends TiketinTestCase
{
    use FeatureTestTrait;

    private array $customer;
    private array $organizer;
    private array $event;
    private array $ticket;

    protected function setUp(): void
    {
        parent::setUp();

        $filters = config('Filters');
        unset($filters->globals['before']['csrf']);

        $this->organizer = $this->makeUser('organizer');
        $this->customer  = $this->makeUser('customer', ['name' => 'Rina Customer']);
        $this->event     = $this->makeEvent((int) $this->organizer['id'], ['event_name' => 'Konser Test', 'slug' => 'konser-test']);
        $this->ticket    = $this->makeTicket((int) $this->event['id'], ['price' => 120000, 'quota' => 3]);
    }

    private function asUser(array $user): self
    {
        $role = $this->db->table('roles')->where('id', $user['role_id'])->get()->getRow('role_name');

        return $this->withSession(['user_id' => $user['id'], 'role' => $role]);
    }

    private function book(int $qty = 2): array
    {
        $this->asUser($this->customer)->post('customer/bookings', [
            'event_id'  => $this->event['id'],
            'quantity'  => [$this->ticket['id'] => $qty],
            'attendees' => [$this->ticket['id'] => [['name' => 'Andi', 'email' => 'andi@test.local']]],
            'agree'     => '1',
        ])->assertRedirect();

        return $this->db->table('bookings')->orderBy('id', 'DESC')->get()->getRowArray();
    }

    private function pay(array $booking): array
    {
        $this->asUser($this->customer)->post('customer/payments', [
            'booking_code'   => $booking['booking_code'],
            'payment_method' => 'virtual_account',
        ])->assertRedirect();

        return $this->db->table('payments')->where('booking_id', $booking['id'])->orderBy('id', 'DESC')->get()->getRowArray();
    }

    public function testPublicEventPageAndCheckoutPage(): void
    {
        $page = $this->get('events/konser-test');
        $page->assertOK();
        $page->assertSee('Konser Test');

        $checkout = $this->asUser($this->customer)->post('customer/checkout', [
            'event_id' => $this->event['id'],
            'quantity' => [$this->ticket['id'] => 2],
        ]);

        $checkout->assertOK();
        $checkout->assertSee('Data Peserta');
        $this->assertStringContainsString('name="attendees[' . $this->ticket['id'] . '][1][name]"', $checkout->response()->getBody());
    }

    public function testCheckoutRequiresAgreement(): void
    {
        $result = $this->asUser($this->customer)->post('customer/bookings', [
            'event_id' => $this->event['id'],
            'quantity' => [$this->ticket['id'] => 1],
        ]);

        $result->assertStatus(422);
        $this->assertSame(0, $this->db->table('bookings')->countAllResults());
    }

    public function testOverQuotaCheckoutShowsErrorAndBooksNothing(): void
    {
        $this->db->table('ticket_categories')->where('id', $this->ticket['id'])->update(['max_per_order' => 10]);

        $result = $this->asUser($this->customer)->post('customer/bookings', [
            'event_id' => $this->event['id'],
            'quantity' => [$this->ticket['id'] => 4],
            'agree'    => '1',
        ]);

        // Stok tidak cukup: kembali ke halaman acara dengan pesan error.
        $result->assertRedirect();
        $this->assertStringEndsWith('/events/konser-test', $result->getRedirectUrl());
        $result->assertSessionHas('error');
        $this->assertStringContainsString('tidak mencukupi', (string) session('error'));
        $this->assertSame(0, (int) $this->ticketRow((int) $this->ticket['id'])['reserved_qty']);
    }

    public function testOfficerCannotCreateBooking(): void
    {
        $officer = $this->makeUser('officer');

        $this->asUser($officer)->post('customer/bookings', [
            'event_id' => $this->event['id'],
            'quantity' => [$this->ticket['id'] => 1],
            'agree'    => '1',
        ])->assertRedirect();

        $this->assertSame(0, $this->db->table('bookings')->countAllResults());
    }

    public function testFullPurchaseFlowIssuesTicketsAndDocuments(): void
    {
        $booking = $this->book(2);
        $this->assertSame('pending', $booking['status']);

        $detail = $this->asUser($this->customer)->get('customer/bookings/' . $booking['booking_code']);
        $detail->assertOK();
        $detail->assertSee($booking['booking_code']);

        // Bukti transaksi belum tersedia sebelum lunas.
        $this->asUser($this->customer)->get('customer/bookings/' . $booking['booking_code'] . '/receipt')->assertRedirect();

        $payment = $this->pay($booking);
        $this->assertSame('pending', $payment['payment_status']);

        $this->asUser($this->customer)->post('customer/payments/' . $payment['payment_reference'] . '/simulate')->assertRedirect();

        $this->assertSame('paid', $this->bookingRow((int) $booking['id'])['status']);

        $tickets = $this->db->table('e_tickets')->orderBy('id')->get()->getResultArray();
        $this->assertCount(2, $tickets);
        $this->assertSame('Andi', $tickets[0]['attendee_name']);
        $this->assertSame('Rina Customer', $tickets[1]['attendee_name']);

        $show = $this->asUser($this->customer)->get('customer/tickets/' . $tickets[0]['ticket_code']);
        $show->assertOK();
        $this->assertStringContainsString('src="data:image/png;base64,', $show->response()->getBody());

        $pdf = $this->asUser($this->customer)->get('customer/tickets/' . $tickets[0]['ticket_code'] . '/pdf');
        $pdf->assertOK();
        $pdf->assertHeader('Content-Type', 'application/pdf');
        $this->assertStringStartsWith('%PDF', $pdf->response()->getBody());

        $receipt = $this->asUser($this->customer)->get('customer/bookings/' . $booking['booking_code'] . '/receipt');
        $receipt->assertOK();
        $receipt->assertHeader('Content-Type', 'application/pdf');
        $this->assertStringStartsWith('%PDF', $receipt->response()->getBody());
    }

    public function testCustomerCannotOpenAnotherCustomersTicket(): void
    {
        $booking = $this->book(1);
        $payment = $this->pay($booking);
        $this->asUser($this->customer)->post('customer/payments/' . $payment['payment_reference'] . '/simulate');

        $code  = $this->db->table('e_tickets')->get()->getRow('ticket_code');
        $other = $this->makeUser('customer');

        $this->expectException(\CodeIgniter\Exceptions\PageNotFoundException::class);
        $this->asUser($other)->get('customer/tickets/' . $code);
    }

    public function testWebhookEndpointVerifiesSignature(): void
    {
        $booking = $this->book(1);
        $payment = $this->pay($booking);

        $payload = [
            'reference' => $payment['payment_reference'],
            'status'    => 'paid',
            'amount'    => number_format((float) $payment['amount'], 2, '.', ''),
        ];

        $bad = $this->withHeaders(['X-Payment-Signature' => 'salah'])->withBodyFormat('json')->post('webhooks/payment', $payload);
        $bad->assertStatus(401);
        $this->assertSame('pending', $this->bookingRow((int) $booking['id'])['status']);

        $good = $this->withHeaders(['X-Payment-Signature' => PaymentService::sign($payload)])->withBodyFormat('json')->post('webhooks/payment', $payload);
        $good->assertStatus(200);
        $this->assertSame('paid', $this->bookingRow((int) $booking['id'])['status']);

        $again = $this->withHeaders(['X-Payment-Signature' => PaymentService::sign($payload)])->withBodyFormat('json')->post('webhooks/payment', $payload);
        $again->assertStatus(200);
        $this->assertSame('duplicate', json_decode($again->getJSON(), true)['status']);
        $this->assertSame(1, $this->db->table('e_tickets')->countAllResults());
    }

    public function testOrganizerCanRefundOwnEventBooking(): void
    {
        $booking = $this->book(2);
        $payment = $this->pay($booking);
        $this->asUser($this->customer)->post('customer/payments/' . $payment['payment_reference'] . '/simulate');

        $manage = $this->asUser($this->organizer)->get('admin/bookings/' . $booking['booking_code']);
        $manage->assertOK();
        $manage->assertSee('Proses refund');

        $this->asUser($this->organizer)->post('admin/bookings/' . $booking['booking_code'] . '/refund')->assertRedirect();

        $this->assertSame('refunded', $this->bookingRow((int) $booking['id'])['status']);
        $this->assertSame(0, (int) $this->ticketRow((int) $this->ticket['id'])['sold_qty']);
    }

    public function testOtherOrganizerCannotSeeBooking(): void
    {
        $booking = $this->book(1);
        $other   = $this->makeUser('organizer');

        $this->expectException(\CodeIgniter\Exceptions\PageNotFoundException::class);
        $this->asUser($other)->get('admin/bookings/' . $booking['booking_code']);
    }

    public function testReportsExportPdfAndExcel(): void
    {
        $booking = $this->book(1);
        $payment = $this->pay($booking);
        $this->asUser($this->customer)->post('customer/payments/' . $payment['payment_reference'] . '/simulate');

        foreach (['events', 'sales', 'payments', 'revenue', 'categories', 'attendees', 'attendance'] as $type) {
            $this->asUser($this->organizer)->get('admin/reports/' . $type)->assertOK();
        }

        $pdf = $this->asUser($this->organizer)->get('admin/reports/sales/pdf');
        $this->assertStringStartsWith('%PDF', $pdf->response()->getBody());

        $xlsx = $this->asUser($this->organizer)->get('admin/reports/sales/excel');
        $xlsx->assertOK();
        $this->assertStringStartsWith('PK', $xlsx->response()->getBody());
    }
}
