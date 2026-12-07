<?php

namespace App\Controllers;

use App\Models\BookingModel;
use App\Models\EventModel;
use App\Models\PaymentModel;
use App\Services\BookingService;
use App\Services\ExportService;
use App\Services\PaymentService;
use App\Services\TicketService;

class BookingController extends BaseController
{
    public function index()
    {
        $user    = current_user();
        $booking = new BookingModel();
        $status  = (string) $this->request->getGet('status');

        $builder = $booking->baseQuery()
            ->where('bookings.user_id', $user['id'])
            ->orderBy('bookings.created_at', 'DESC');

        if (in_array($status, ['pending', 'paid', 'expired', 'cancelled', 'refunded'], true)) {
            $builder->where('bookings.status', $status);
        }

        return $this->render('bookings/index', [
            'title'    => 'Riwayat Pemesanan',
            'bookings' => $builder->get()->getResultArray(),
            'status'   => $status,
        ]);
    }

    public function checkoutRedirect()
    {
        return redirect()->to('/events');
    }

    /**
     * Langkah 2: ringkasan pilihan tiket dan form data peserta. Belum ada stok yang direservasi.
     */
    public function checkout()
    {
        $eventId    = (int) $this->request->getPost('event_id');
        $quantities = $this->quantitiesFromRequest();
        $event      = (new EventModel())->findWithRelations($eventId);

        if ($event === null) {
            return redirect()->to('/events')->with('error', 'Acara tidak ditemukan.');
        }

        if ($quantities === []) {
            return redirect()->to('/events/' . $event['slug'])->with('error', 'Pilih jumlah tiket terlebih dahulu.');
        }

        try {
            $lines = (new BookingService())->preview($eventId, $quantities);
        } catch (\RuntimeException $e) {
            return redirect()->to('/events/' . $event['slug'])->with('error', $e->getMessage());
        }

        return $this->renderCheckout($event, $lines);
    }

    /**
     * Langkah 3: membuat booking dan mereservasi stok.
     */
    public function store()
    {
        $user       = current_user();
        $eventId    = (int) $this->request->getPost('event_id');
        $quantities = $this->quantitiesFromRequest();
        $attendees  = (array) $this->request->getPost('attendees');
        $event      = (new EventModel())->findWithRelations($eventId);

        if ($event === null) {
            return redirect()->to('/events')->with('error', 'Acara tidak ditemukan.');
        }

        if ($this->request->getPost('agree') !== '1') {
            return $this->checkoutError($event, $quantities, 'Centang persetujuan syarat pemesanan terlebih dahulu.');
        }

        try {
            $booking = (new BookingService())->create((int) $user['id'], $eventId, $quantities, $attendees);
        } catch (\RuntimeException $e) {
            return $this->checkoutError($event, $quantities, $e->getMessage());
        }

        return redirect()->to('/customer/bookings/' . $booking['booking_code'])
            ->with('success', 'Booking berhasil dibuat dan tiket sudah dikunci untuk Anda. Selesaikan pembayaran sebelum ' . tanggal_waktu_id($booking['expired_at']) . ' WIB.');
    }

    public function show(string $code)
    {
        $user    = current_user();
        $booking = (new BookingService())->findForUser($code, (int) $user['id']);

        if ($booking === null) {
            throw \CodeIgniter\Exceptions\PageNotFoundException::forPageNotFound('Booking tidak ditemukan.');
        }

        return $this->render('bookings/show', [
            'title'          => 'Detail Booking',
            'booking'        => $booking,
            'payments'       => (new PaymentService())->forBooking((int) $booking['id']),
            'eTickets'       => (new TicketService())->forBooking((int) $booking['id']),
            'paymentMethods' => tiketin_config()->activePaymentMethods(),
        ]);
    }

    /**
     * Bukti transaksi (FR-044) dalam format PDF untuk booking yang sudah dibayar.
     */
    public function receipt(string $code)
    {
        $user    = current_user();
        $booking = (new BookingService())->findForUser($code, (int) $user['id']);

        if ($booking === null) {
            throw \CodeIgniter\Exceptions\PageNotFoundException::forPageNotFound('Booking tidak ditemukan.');
        }

        return self::receiptPdf($booking);
    }

    /**
     * Dipakai juga oleh halaman pengelola.
     */
    public static function receiptPdf(array $booking)
    {
        if (! in_array($booking['status'], ['paid', 'refunded'], true)) {
            return redirect()->back()->with('error', 'Bukti transaksi tersedia setelah pembayaran lunas.');
        }

        $booking['items'] ??= (new BookingModel())->items((int) $booking['id']);

        $payment = (new PaymentModel())
            ->where('booking_id', $booking['id'])
            ->whereIn('payment_status', ['paid', 'refunded'])
            ->orderBy('id', 'DESC')
            ->first();

        return (new ExportService())->pdf('bookings/receipt', [
            'booking' => $booking,
            'payment' => $payment,
            'tickets' => (new TicketService())->forBooking((int) $booking['id']),
            'config'  => tiketin_config(),
        ], 'bukti-transaksi-' . $booking['booking_code']);
    }

    public function cancel(string $code)
    {
        $user    = current_user();
        $booking = (new BookingModel())->where('booking_code', $code)->where('user_id', $user['id'])->first();

        if ($booking === null) {
            throw \CodeIgniter\Exceptions\PageNotFoundException::forPageNotFound('Booking tidak ditemukan.');
        }

        if (! (new BookingService())->cancel((int) $booking['id'], 'cancelled')) {
            return redirect()->back()->with('error', 'Hanya booking dengan status menunggu pembayaran yang bisa dibatalkan.');
        }

        return redirect()->to('/customer/bookings/' . $code)->with('success', 'Booking dibatalkan dan stok tiket dikembalikan.');
    }

    /**
     * @return array<int, int> [ticket_category_id => quantity]
     */
    protected function quantitiesFromRequest(): array
    {
        $quantities = [];

        foreach ((array) $this->request->getPost('quantity') as $ticketId => $qty) {
            $qty = (int) $qty;

            if ($qty > 0 && (int) $ticketId > 0) {
                $quantities[(int) $ticketId] = $qty;
            }
        }

        return $quantities;
    }

    protected function checkoutError(array $event, array $quantities, string $message)
    {
        try {
            $lines = (new BookingService())->preview((int) $event['id'], $quantities);
        } catch (\RuntimeException $e) {
            return redirect()->to('/events/' . $event['slug'])->with('error', $message);
        }

        return $this->renderCheckout($event, $lines, $message);
    }

    protected function renderCheckout(array $event, array $lines, ?string $error = null)
    {
        $conf   = tiketin_config();
        $totals = BookingService::calculateTotal(
            array_map(static fn ($line) => ['price' => $line['ticket']['price'], 'quantity' => $line['quantity']], $lines),
            (float) $conf->adminFee
        );

        $response = $this->render('bookings/checkout', [
            'title'         => 'Checkout',
            'event'         => $event,
            'lines'         => $lines,
            'totals'        => $totals,
            'user'          => current_user(),
            'expiryMinutes' => $conf->bookingExpiryMinutes,
            'attendees'     => (array) $this->request->getPost('attendees'),
            'checkoutError' => $error,
        ]);

        if ($error !== null) {
            $this->response->setStatusCode(422);
        }

        return $response;
    }
}
